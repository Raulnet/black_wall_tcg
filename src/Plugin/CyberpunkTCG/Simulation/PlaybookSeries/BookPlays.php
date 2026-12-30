<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;

/**
 * The plays of the book a campaign can name (cyberpunk E17/4.3): those of the tracked library, `Resources/Plays/library.json`
 * (`document/playbook/README.md#bibliotheque`), that a list has access to ({@see DeckAccess}), in the order of the library.
 *
 * <a id="a-brancher"></a>
 * **The library is not written yet.** {@see \App\Plugin\CyberpunkTCG\Playbook\PlayLibrary} derives it and E17/4.1 writes its
 * file; until then {@see all()} refuses, and says so. A play is named with all its links (ADR 0950), which the library says
 * since `1.2`: a chain that has none, of an older library, is refused.
 *
 * Left out: a play discarded for every deck, and a counter of a single card, which cannot be named.
 *
 * @phpstan-type Play array{cards: list<string>, links: list<array{from: int, to: int, form: string}>}
 */
final readonly class BookPlays
{
    private const string LIBRARY = '/src/Plugin/CyberpunkTCG/Resources/Plays/library.json';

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
        $file = $this->projectDir.self::LIBRARY;
        if (!is_file($file)) {
            throw new \InvalidArgumentException(
                'La bibliothèque des plays n\'existe pas encore (Resources/Plays/library.json) : la seconde passe attend '
                .'la fiche E17/4.1, qui l\'écrit.',
            );
        }
        /** @var array{plays: list<array<string, mixed>>} $library */
        $library = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        $plays = [];
        foreach ($library['plays'] as $play) {
            if ('discarded' === $play['lifecycle']['state'] || \count($play['cards']) < 2) {
                continue;
            }
            $plays[] = [
                'cards' => $play['cards'],
                'links' => $play['links'] ?? throw new \InvalidArgumentException(\sprintf(
                    'La bibliothèque ne dit pas les liens de « %s » : sans eux, une campagne ne peut pas le nommer.',
                    implode(' → ', $play['cards']),
                )),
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
}
