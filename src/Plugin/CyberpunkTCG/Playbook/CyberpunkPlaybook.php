<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Contract\PlaybookInterface;
use App\Core\Deck\Playbook\PlaybookRefusal;
use App\Core\Deck\Playbook\PlaybookRefused;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;

/**
 * The book of Cyberpunk TCG over the API (cyberpunk E17/4.2, `document/playbook/README.md#api`): the playbook of a
 * list, one matchup and one position at a time, a play across the lists, and since E18/4.2 its plans
 * ({@see ServedPlans}), its answer to a hand ({@see HandQuestion}) and what cards open ({@see PlayPools}). Every weight is served as its file holds
 * it: nothing is added up or ranked. What a chain brings and costs is said beside, when its weight carries its sums
 * ({@see ChainLabel}).
 */
final readonly class CyberpunkPlaybook implements PlaybookInterface
{
    /** What a list answers about a play, beside {@see PlayWeight}: `weighed` and `unwritten`. */
    private const string DISCARDED = 'discarded';

    private const string NO_ACCESS = 'no_access';

    private const array QUESTION = ['opponent', 'position'];

    private const array HAND = ['opponent', 'position', 'hand', 'board', 'faceUp'];

    public function __construct(private BookReader $book, private CyberpunkCampaignLists $lists)
    {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function playbook(string $list, array $question): array
    {
        $playbook = $this->book->playbook($list);
        $head = [
            'deck' => $playbook['deck'],
            'library' => $playbook['library'],
            'points' => $playbook['points'],
            'matchups' => $playbook['matchups'],
            'discarded' => array_map(self::addressed(...), $playbook['discarded']),
        ];
        if ([] === $question) {
            return $head;
        }
        [$opponent, $position] = self::asked($question, array_column($playbook['matchups'], 'signature'));
        $at = static fn (array $row): array => ['cards' => $row['cards'], 'links' => $row['links']]
            + array_column($row['matchups'], null, 'signature')[$opponent][$position];

        return $head + [
            'opponent' => $opponent,
            'position' => $position,
            'plays' => array_map(static fn (array $play): array => self::addressed(
                self::labelled($at($play), $playbook['points']),
            ), $playbook['plays']),
            'starts' => array_map($at, $playbook['starts']),
        ];
    }

    public function play(string $play): array
    {
        $library = $this->book->library();
        $found = array_find($library['plays'], static fn (array $of): bool => PlayAddress::of($of) === $play)
            ?? throw new PlaybookRefused(PlaybookRefusal::UnknownPlay, \sprintf(
                'Aucun play « %s » dans la bibliothèque. Un play se désigne par son `id`, que son playbook donne.',
                $play,
            ));
        $rows = [];
        foreach ($this->book->playbooks($library) as $playbook) {
            $rows[] = $playbook['deck'] + self::answer($found, $playbook);
        }

        return [
            'play' => self::addressed($found),
            'library' => $library['fingerprint'],
            'lists' => $rows,
            'withoutPlaybook' => array_values(array_diff($this->lists->tracked(), array_column($rows, 'list'))),
        ];
    }

    public function plans(string $list, array $question): array
    {
        return ServedPlans::of($this->book->playbook($list), $question);
    }

    /** What `cyberpunk:playbook:hand --format=json` writes, and its refusals. */
    public function hand(string $list, array $question): array
    {
        $playbook = $this->book->playbook($list);
        $texts = array_filter($question, \is_string(...));
        if ($texts !== $question || [] !== array_diff(array_keys($question), self::HAND)) {
            throw new PlaybookRefused(PlaybookRefusal::InvalidQuestion, \sprintf(
                'Se demandent, chacun une fois : `%s` ; les cartes se séparent par une virgule.',
                implode('`, `', self::HAND),
            ));
        }
        $hand = new HandQuestion(
            $playbook,
            $texts['opponent'] ?? null,
            $texts['position'] ?? '',
            HandQuestion::slugs($texts['hand'] ?? ''),
            isset($texts['board']) ? HandQuestion::slugs($texts['board']) : null,
            HandQuestion::slugs($texts['faceUp'] ?? ''),
        );
        $faults = $hand->faults();
        if ([] !== $faults) {
            throw new PlaybookRefused(
                PlaybookRefusal::InvalidQuestion,
                'La main est refusée. '.implode('. ', $hand->deck()).'.',
                violations: array_map(static fn (string $fault): array => ['message' => $fault], $faults),
            );
        }

        return $hand->answer()->data();
    }

    /** The plays of the pools these cards complete; those they approach are counted, and asked by their cards. */
    public function plays(array $question): array
    {
        $cards = \is_string($question['cards'] ?? null) ? HandQuestion::slugs($question['cards']) : [];
        if (['cards'] !== array_keys($question) || [] === $cards) {
            throw new PlaybookRefused(
                PlaybookRefusal::InvalidQuestion,
                'Seul `cards` se demande : une carte au moins, par son slug, séparées par une virgule.',
            );
        }
        $index = $this->book->index();
        ['complete' => $complete, 'approached' => $approached] = (new PlayPools($index))->of($cards);

        return [
            'library' => $index['library'],
            'cards' => PlayIndex::pool($cards),
            'withoutPlay' => array_values(array_diff(PlayIndex::pool($cards), array_column($index['cards'], 'card'))),
            'complete' => array_map(static fn (array $pool): array => [
                'cards' => $pool['cards'],
                'plays' => array_map(self::addressed(...), $pool['plays']),
            ], $complete),
            'approached' => array_map(static fn (array $pool): array => [
                'cards' => $pool['cards'],
                'missing' => $pool['missing'],
                'count' => \count($pool['plays']),
            ], $approached),
        ];
    }

    /**
     * What this list answers: it is asked whether the play is set aside before its absence is read as a missing card.
     *
     * @param array<string, mixed> $play     of the library
     * @param array<string, mixed> $playbook
     *
     * @return array<string, mixed>
     */
    private static function answer(array $play, array $playbook): array
    {
        if ('discarded' === $play['lifecycle']['state']) {
            return [
                'answer' => self::DISCARDED,
                'for' => DiscardedPlays::EVERY_DECK,
                'reason' => $play['lifecycle']['reason'],
            ];
        }
        $name = ComboLinks::name($play);
        $same = static fn (array $row): bool => ComboLinks::name($row) === $name;
        $aside = array_find($playbook['discarded'], $same);
        if (null !== $aside) {
            return ['answer' => self::DISCARDED, 'for' => 'list', 'reason' => $aside['reason']];
        }
        $weighed = array_find($playbook['plays'], $same);
        if (null === $weighed) {
            return ['answer' => self::NO_ACCESS];
        }
        $written = array_any($weighed['matchups'], static fn (array $matchup): bool => array_any(
            CampaignCombos::POSITIONS,
            static fn (string $position): bool => PlayWeight::UNWRITTEN !== $matchup[$position],
        ));

        return [
            'answer' => $written ? 'weighed' : PlayWeight::UNWRITTEN['answer'],
            'matchups' => array_map(static fn (array $matchup): array => array_map(
                static fn (array|string $of): array|string => \is_array($of)
                    ? self::labelled($of, $playbook['points'])
                    : $of,
                $matchup,
            ), $weighed['matchups']),
        ];
    }

    /**
     * @param array<string, mixed> $answer of a play, in one matchup and one position
     * @param array<string, int>   $points
     *
     * @return array<string, mixed> with its label, when it has one
     */
    private static function labelled(array $answer, array $points): array
    {
        $label = ChainLabel::of($answer, $points);

        return null === $label ? $answer : $answer + ['label' => $label];
    }

    /**
     * @param array<array-key, mixed> $question
     * @param list<string>            $signatures those this playbook was weighed against
     *
     * @return array{string, string} the signature and the position
     *
     * @throws PlaybookRefused
     */
    private static function asked(array $question, array $signatures): array
    {
        $opponent = $question['opponent'] ?? null;
        $position = $question['position'] ?? null;
        $fault = match (true) {
            [] !== array_diff(array_keys($question), self::QUESTION) => 'Seuls `opponent` et `position` se demandent.',
            !\in_array($position, CampaignCombos::POSITIONS, true) => \sprintf(
                '`position` est l\'une de : %s ; elle va avec `opponent`.',
                implode(', ', CampaignCombos::POSITIONS),
            ),
            !\in_array($opponent, $signatures, true) => \sprintf(
                '`opponent` est une signature que cette liste a affrontée : %s ; elle va avec `position`.',
                implode(', ', $signatures),
            ),
            default => null,
        };

        return null === $fault
            ? [$opponent, $position]
            : throw new PlaybookRefused(PlaybookRefusal::InvalidQuestion, $fault);
    }

    /**
     * @param array<string, mixed> $play
     *
     * @return array<string, mixed> with what names it in an address
     */
    private static function addressed(array $play): array
    {
        return ['id' => PlayAddress::of($play)] + $play;
    }
}
