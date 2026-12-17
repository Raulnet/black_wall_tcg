<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

/**
 * <a id="les-parties-declarees"></a>
 * The declared games of the harness of parity — cyberpunk E11/3.1: what the 81 measured games and the fixtures never
 * play, written here so that its line of the register is compared at least once (« zero occurrences compared is not a
 * parity »). Each is a game without a seed: the titles of its two lists (the first line `# …` of a
 * `Resources/Decks/*.txt`) and its declaration (`Declared\Declaration::fromArray()`), played by `DeclaredGame` until
 * it has no answer left for the seat asked, exactly as a fixture is ({@see ParityGames::declarations()}).
 *
 * It lives beside the harness and not in `tests/js/e2e/fixtures/`: those load a screen, these only feed the register.
 *
 * - `go-second-after-a-tie` — `baseline` always goes first (ADR 0663) and every fixture declares `go_first`, so
 *   `action:go_second` had no occurrence; a declared throw also re-rolls a tie (7.5.1, ADR 0670), which the measured
 *   games reach only from their seed. The first throw ties (7, 7), the second names seat 1 (9, 14), which goes second:
 *   seat 0 is asked its mulligan first.
 * - `both-seats-mulligan` — `baseline` always keeps its hand (ADR 0663) and every fixture declares `keep_hand`, so
 *   `action:use_mulligan` and `setup_step:mulligan_redraw` had no occurrence (cyberpunk E11/3.2). Seat 0 goes first
 *   and both seats use their mulligan (7.9.3), the first player first: one redraw per seat. The deck of seat 0 after
 *   its mulligan has a declared top (`mulligans`), seat 1's follows its list, and the Legends of seat 1 a declared top
 *   (`legends`): the orders a declaration names by cards (`Declared\PileOrder`) are read on both phases of a shuffle.
 * - `an-empty-deck-loses` — no measured game nor fixture draws from an empty deck (8.6.4.1, 1.14: `baseline` wins by
 *   its Gigs long before), so the loss of `draw` had no occurrence (cyberpunk E11/3.3). Both seats roll their six Gigs
 *   in and pass every turn, nobody attacking: overtime begins after two turns begun with both fixer areas empty (8.17,
 *   nobody with seven Gigs, 1.11.2), and the game goes on until seat 0, which draws first, finds its deck empty on
 *   turn 69. Its answers are written by {@see emptyDeck()}, a list of seventy being no clearer spelled out.
 */
final class ParityDeclarations
{
    /** The six Gig dice of a seat, in the order a fixture rolls them in (8.6.5.2). */
    private const array DICE = ['d4', 'd6', 'd8', 'd10', 'd12', 'd20'];

    /** 7.9.1: six cards of a forty-card deck in the opening hand, so thirty-four turns of draws for each seat. */
    private const int TURNS_EACH = 34;

    /** @var array<string, array{decks: list<string>, declaration: array<string, mixed>}> */
    public const array GAMES = [
        'go-second-after-a-tie' => [
            'decks' => ['gig control', 'Hanako Control'],
            'declaration' => [
                'rolls' => [[7, 7], [9, 14]],
                'answers' => [['keep_hand'], ['go_second', 'keep_hand']],
            ],
        ],
        'both-seats-mulligan' => [
            'decks' => ['Hanako Control', 'gig control'],
            'declaration' => [
                'rolls' => [[18, 4]],
                'legends' => [[], ['s1-l2']],
                'mulligans' => [['s0-m10', 's0-m03'], []],
                'answers' => [['go_first', 'use_mulligan'], ['use_mulligan']],
            ],
        ],
    ];

    /**
     * Every declared game, the literal ones then those whose answers are written by a loop.
     *
     * @return array<string, array{decks: list<string>, declaration: array<string, mixed>}>
     */
    public static function games(): array
    {
        return [...self::GAMES, 'an-empty-deck-loses' => self::emptyDeck()];
    }

    /** @return array{decks: list<string>, declaration: array<string, mixed>} */
    private static function emptyDeck(): array
    {
        return [
            'decks' => ['gig control', 'Hanako Control'],
            'declaration' => [
                'rolls' => [[14, 9]],
                'answers' => [
                    ['go_first', 'keep_hand', ...self::turns(0)],
                    ['keep_hand', ...self::turns(1)],
                ],
                'gigs' => [[3, 5, 7, 9, 11, 20], [2, 4, 6, 8, 10, 12]],
            ],
        ];
    }

    /**
     * A seat's turns: a Gig rolled in while its fixer area holds one (8.6.5.1), then the turn passed (8.9).
     *
     * @return list<string>
     */
    private static function turns(int $seat): array
    {
        $answers = [];
        for ($turn = 0; $turn < self::TURNS_EACH; ++$turn) {
            if (isset(self::DICE[$turn])) {
                $answers[] = sprintf('roll_gig:s%d-%s', $seat, self::DICE[$turn]);
            }
            $answers[] = 'pass_turn';
        }

        return $answers;
    }
}
