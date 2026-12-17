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
 */
final class ParityDeclarations
{
    /** @var array<string, array{decks: list<string>, declaration: array<string, mixed>}> */
    public const array GAMES = [
        'go-second-after-a-tie' => [
            'decks' => ['gig control', 'Hanako Control'],
            'declaration' => [
                'rolls' => [[7, 7], [9, 14]],
                'answers' => [['keep_hand'], ['go_second', 'keep_hand']],
            ],
        ],
    ];
}
