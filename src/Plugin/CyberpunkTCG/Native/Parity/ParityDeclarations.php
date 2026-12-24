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
 * - `a-reacted-attack` — `baseline` always ends the React Step at once (`end_react_step` had 1 400 occurrences, no
 *   `react_call_legend`, `react_play_program` nor `react_activate`), so the three reactions had none (cyberpunk
 *   E11/4.1). Seat 0 (YYR) sells a Mandibular Upgrade, plays a Secondhand Bombus and attacks the Gig area with it on
 *   its second turn (power 0: it steals nothing, 11.12); seat 1 (gig control GGY) holds Take Control ({Quick}, 2 $€$)
 *   and a Peace Offering (no {Quick} line: never offered, the offer being compared to the byte), reacts by playing Take
 *   Control on the attacker (a rival Unit, chosen), then calls Kerry Eurodyne as a reaction (1 $€$, paid by herself);
 *   the React Step reopened after the call offers no `react_call_legend` (11.14.2, one call a turn). On its next turn
 *   seat 1 rolls in a Gig: Kerry, face up, hears the roll and may reroll it — declined, a reroll being a draw of
 *   chance no declaration gives (ADR 0692).
 * - `a-reacted-activation` — the same attack, twice, against Relic Smasher YYY (cyberpunk E11/4.1): the first React
 *   Step finds River Ward face down and offers no `react_activate` (a face-down Legend has no active line); seat 1 calls
 *   her on its turn (1 $€$, paid by Muamar Reyes, she stays ready), and the second React Step offers
 *   `react_activate:s1-l2,l0` ({Quick} {Spend}, FAQ A219), taken: she is spent, and the Gear her line plays (a
 *   Mandibular Upgrade in hand, offered) is not chosen — `choose_no_target`, the choice made of nothing (10.31.1) —,
 *   the React Step reopened then offers no `react_activate` again (spent). No shuffle is drawn anywhere: a declared
 *   game gives no chance but the rolls in (ADR 0692), which is why the attacker is a Secondhand Bombus, when the
 *   {Attack} lines of other lists bottom-deck the rest in a random order.
 * - `a-nocturne-chosen-twice` — no measured game nor fixture plays a Nocturne OP55 N1, so the `use` instruction of
 *   its third option had no occurrence (cyberpunk E11/4.1). Seat 0 (Hanako Control BBG) sells a Floor It then a Peace
 *   Offering, plays a first Nocturne (3 $€$) on its second turn and chooses o2 — « A friendly Legend may use
 *   {Go Solo} for -2 $:$ this turn » —, applied to Hanako Arasaka (s0-l2): the `use` instruction resolves, the
 *   effect expiring at the end of the turn. On its third turn a second Nocturne chooses o0 (« Draw 2 ») : no `use`
 *   resolves, the options being discriminated by the offer compared to the byte.
 * - `an-order-of-replacements` — no measured game nor fixture meets two replacements of one action, so
 *   `ask_replacement_order` had no occurrence (cyberpunk E11/4.1). Seat 0 (OLA RRG Jackie) plays a Maelstrom Zealots
 *   and equips it with its two Deadman Transmitters; seat 1 (ola RRY) defeats it with a Bonnie and Clyde: two
 *   mandatory replacements wait, the affected player chooses their order (10.28.1, FAQ A72 — two Deadman Transmitters
 *   on one piece), `apply_replacement:r0` defeats the first instead and the Zealots survives. Read on execution, not
 *   on the inventory: a Deadman Transmitter (mandatory) and Jackie Welles face up (optional, « may pay 1 $:$ ») do
 *   NOT wait together — 10.28 meets the mandatory ones first, the optional ones only when there is none —, which the
 *   second Bonnie and Clyde proves here: Jackie, called face up on seat 0's third turn, sees her replacement never
 *   met while the remaining Deadman Transmitter covers the same defeat, and no order is asked (one replacement).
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
            'decks' => ['gig control GGY', 'Hanako Control BBG'],
            'declaration' => [
                'rolls' => [[7, 7], [9, 14]],
                'answers' => [['keep_hand'], ['go_second', 'keep_hand']],
            ],
        ],
        'both-seats-mulligan' => [
            'decks' => ['Hanako Control BBG', 'gig control GGY'],
            'declaration' => [
                'rolls' => [[18, 4]],
                'legends' => [[], ['s1-l2']],
                'mulligans' => [['s0-m10', 's0-m03'], []],
                'answers' => [['go_first', 'use_mulligan'], ['use_mulligan']],
            ],
        ],
        'a-reacted-attack' => [
            'decks' => ['YYR', 'gig control GGY'],
            'declaration' => [
                'rolls' => [[18, 4]],
                'decks' => [
                    ['s0-m17', 's0-m01', 's0-m02', 's0-m03', 's0-m04', 's0-m05'],
                    ['s1-m37', 's1-m31', 's1-m34', 's1-m28', 's1-m16', 's1-m19'],
                ],
                'answers' => [
                    [
                        'go_first', 'keep_hand', 'roll_gig:s0-d4', 'sell_for_turn:s0-m17', 'play_unit:s0-m01',
                        'pass_turn', 'roll_gig:s0-d6', 'attack:s0-m01,s1-gig', 'pass_turn',
                    ],
                    [
                        'keep_hand', 'roll_gig:s1-d4', 'sell_for_turn:s1-m16', 'pass_turn',
                        'react_play_program:s1-m37', 'choose_targets:s0-m01', 'react_call_legend:s1-l2',
                        'end_react_step', 'roll_gig:s1-d6', 'decline_effect', 'pass_turn',
                    ],
                ],
                'gigs' => [[2, 3], [3, 4]],
            ],
        ],
        'a-reacted-activation' => [
            'decks' => ['YYR', 'Relic Smasher YYY'],
            'declaration' => [
                'rolls' => [[18, 4]],
                'decks' => [
                    ['s0-m17', 's0-m01', 's0-m02', 's0-m03', 's0-m04', 's0-m05'],
                    ['s1-m19', 's1-m01', 's1-m02', 's1-m03', 's1-m04', 's1-m05'],
                ],
                'answers' => [
                    [
                        'go_first', 'keep_hand', 'roll_gig:s0-d4', 'sell_for_turn:s0-m17', 'play_unit:s0-m01',
                        'pass_turn', 'roll_gig:s0-d6', 'attack:s0-m01,s1-gig', 'pass_turn',
                        'roll_gig:s0-d8', 'attack:s0-m01,s1-gig', 'pass_turn',
                    ],
                    [
                        'keep_hand', 'roll_gig:s1-d4', 'pass_turn', 'end_react_step',
                        'roll_gig:s1-d6', 'call_legend:s1-l2', 'pass_turn',
                        'react_activate:s1-l2,l0', 'choose_no_target', 'end_react_step',
                        'roll_gig:s1-d8', 'pass_turn',
                    ],
                ],
                'gigs' => [[2, 3, 5], [3, 4, 5]],
            ],
        ],
        'a-nocturne-chosen-twice' => [
            'decks' => ['Hanako Control BBG', 'gig control GGY'],
            'declaration' => [
                'rolls' => [[18, 4]],
                'decks' => [
                    ['s0-m12', 's0-m14', 's0-m28', 's0-m29', 's0-m17', 's0-m01'],
                    [],
                ],
                'answers' => [
                    [
                        'go_first', 'keep_hand', 'roll_gig:s0-d4', 'sell_for_turn:s0-m12', 'pass_turn',
                        'roll_gig:s0-d6', 'sell_for_turn:s0-m14', 'play_program:s0-m28', 'choose_option:o2',
                        'apply_effect', 'choose_targets:s0-l2', 'pass_turn',
                        'roll_gig:s0-d8', 'sell_for_turn:s0-m17', 'play_program:s0-m29', 'choose_option:o0',
                        'pass_turn',
                    ],
                    [
                        'keep_hand', 'roll_gig:s1-d4', 'pass_turn', 'roll_gig:s1-d6', 'pass_turn',
                        'roll_gig:s1-d8', 'pass_turn',
                    ],
                ],
                'gigs' => [[2, 3, 5], [3, 4, 5]],
            ],
        ],
        'an-order-of-replacements' => [
            'decks' => ['OLA RRG Jackie', 'ola RRY'],
            'declaration' => [
                'rolls' => [[18, 4]],
                'decks' => [
                    [
                        's0-m15', 's0-m16', 's0-m01', 's0-m17', 's0-m18', 's0-m19',
                        's0-m02', 's0-m03', 's0-m04', 's0-m05',
                    ],
                    [
                        's1-m32', 's1-m33', 's1-m01', 's1-m02', 's1-m03',
                        's1-m04', 's1-m05', 's1-m06', 's1-m07', 's1-m08',
                    ],
                ],
                'answers' => [
                    [
                        'go_first', 'keep_hand', 'roll_gig:s0-d4', 'sell_for_turn:s0-m15', 'pass_turn',
                        'roll_gig:s0-d6', 'sell_for_turn:s0-m16', 'play_unit:s0-m01', 'pass_turn',
                        'roll_gig:s0-d8', 'sell_for_turn:s0-m17',
                        'play_gear:s0-m18,s0-m01', 'play_gear:s0-m19,s0-m01', 'pass_turn',
                        'apply_replacement:r0',
                        'roll_gig:s0-d10', 'call_legend:s0-l1', 'pass_turn',
                        'roll_gig:s0-d12', 'pass_turn',
                    ],
                    [
                        'keep_hand', 'roll_gig:s1-d4', 'pass_turn',
                        'roll_gig:s1-d6', 'pass_turn',
                        'roll_gig:s1-d8', 'play_program:s1-m32', 'choose_targets:s0-m01', 'pass_turn',
                        'roll_gig:s1-d10', 'play_program:s1-m33', 'choose_targets:s0-m01', 'pass_turn',
                    ],
                ],
                'gigs' => [[2, 3, 4, 5, 6], [3, 4, 5, 6]],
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
            'decks' => ['gig control GGY', 'Hanako Control BBG'],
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
