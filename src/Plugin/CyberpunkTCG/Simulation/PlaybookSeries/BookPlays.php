<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboKey;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;

/**
 * The plays of the book a campaign can name (cyberpunk E17/4.3): those of the tracked library,
 * `Resources/Plays/library.json` (`document/playbook/README.md#bibliotheque`), each with its intention, that a list has
 * access to ({@see DeckAccess}).
 *
 * <a id="a-brancher"></a>
 * **`cyberpunk:playbook:derive` writes the library** (E17/4.1); without it {@see all()} refuses, and says so. A play is
 * named with all its links (ADR 0950), which the library says since `1.2`: a chain that has none, of an older library, is
 * refused.
 *
 * <a id="ordre"></a>
 * **By whole pools, the most played first** (`document/playbook/README.md#nommer-parcours`): {@see byPool()} reads what the
 * playbook of a list says each play was played, whatever it was against. A pool that was not comes after, and equals keep
 * the order of the library.
 *
 * Left out: a play discarded for every deck.
 *
 * @phpstan-import-type Intention from PlayIndex
 * @phpstan-type Play array{
 *     cards: list<string>,
 *     links: list<array{from: int, to: int, form: string}>,
 *     intention: Intention|null,
 * }
 */
final readonly class BookPlays
{
    public function __construct(private string $projectDir, private DeckAccess $access)
    {
    }

    /**
     * @return list<Play>
     *
     * @throws \InvalidArgumentException no library, or one that cannot be named
     */
    public function all(): array
    {
        $file = $this->projectDir.'/'.BookFiles::LIBRARY;
        if (!is_file($file)) {
            throw new \InvalidArgumentException(
                'La bibliothèque des plays n\'existe pas encore (Resources/Plays/library.json) : la seconde passe en '
                .'nomme les plays. `make cyberpunk-playbook-derive` l\'écrit depuis la première.',
            );
        }
        /** @var array{plays: list<array<string, mixed>>} $library */
        $library = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        $plays = [];
        foreach ($library['plays'] as $play) {
            if ('discarded' === $play['lifecycle']['state']) {
                continue;
            }
            $plays[] = [
                'cards' => $play['cards'],
                'links' => $play['links'] ?? throw new \InvalidArgumentException(\sprintf(
                    'La bibliothèque ne dit pas les liens de « %s » : sans eux, une campagne ne peut pas le nommer.',
                    implode(' → ', $play['cards']),
                )),
                'intention' => PlayIndex::intention($play),
            ];
        }

        return $plays;
    }

    /**
     * @param list<Play> $plays
     * @param string     $list  the text of a deck list
     *
     * @return list<Play> those it has every card of
     */
    public function accessible(array $plays, string $list): array
    {
        return array_values(array_filter(
            $plays,
            fn (array $play): bool => [] === $this->access->missing($play['cards'], $list),
        ));
    }

    /**
     * @param list<Play> $plays in the order of the library
     * @param string     $deck  the list whose playbook says what was played; without one, nothing was
     *
     * @return list<list<Play>> its pools, the most played first
     */
    public function byPool(array $plays, string $deck): array
    {
        $file = $this->projectDir.'/'.BookFiles::playbook($deck);
        /** @var array{plays: list<array<string, mixed>>} $playbook */
        $playbook = is_file($file)
            ? json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR)
            : ['plays' => []];
        $games = [];
        foreach ($playbook['plays'] as $play) {
            $games[ComboLinks::name($play)] = self::games($play);
        }
        $pools = $played = [];
        foreach ($plays as $play) {
            $pool = ComboKey::of(PlayIndex::pool($play['cards']));
            $pools[$pool][] = $play;
            $played[$pool] = ($played[$pool] ?? 0) + ($games[ComboLinks::name($play)] ?? 0);
        }
        arsort($played);

        return array_map(static fn (string $pool): array => $pools[$pool], array_keys($played));
    }

    /**
     * The games a play was played in, every matchup and both positions together. A counter of one card is counted form
     * by form, two of which may be of the same game: its most frequent one says it.
     *
     * @param array<string, mixed> $play of a playbook
     */
    private static function games(array $play): int
    {
        $games = 0;
        foreach ($play['matchups'] as $matchup) {
            foreach (['first', 'second'] as $position) {
                $weight = $matchup[$position];
                $games += $weight['games'] ?? max([0, ...array_column($weight['counters'] ?? [], 'games')]);
            }
        }

        return $games;
    }
}
