<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * One game the harness replays (cyberpunk E11/1.6) — a measured game (`measured`, its seed, its two lists, the twelve
 * characters of its fingerprint that `document/engine/measure.md` publishes), a game of `random` (`random`, the
 * same but its fingerprint, `null`: nothing publishes it) or a fixture game (`fixtures`, its
 * declaration, its recorded points by rank): what the harness needs to play it as the PHP plays it, and to prove it
 * played THAT game.
 */
final readonly class ParityGame
{
    /**
     * @param \Closure(GameState, Offer, FactLog): (array{0: string, 1: string}|null) $answerer what the seat asked
     *                                                                 answers, the action and who decided it; `null`
     *                                                                 ends a fixture game (its declaration has no more)
     * @param array{decks: list<array{name: string, list: string}>, seed: int}|null $play the body of `play`
     * @param array<int, string>                                    $points rank => the state recorded there, JSON
     * @param list<array{name: string, list: string}>|null           $decks  its two lists, what `origin` reads; `null`
     *                                                                 for a game posed from a state
     * @param string|null                                           $behaviour the behaviour its two seats answer by,
     *                                                                 what `decide` reads; `null` for a declared or
     *                                                                 a posed game
     */
    public function __construct(
        public string $name,
        public string $kind,
        public GameState $origin,
        public Referee $referee,
        public ?Declaration $declaration,
        public \Closure $answerer,
        public ?array $play = null,
        public ?string $fingerprint = null,
        public array $points = [],
        public ?array $decks = null,
        public ?string $behaviour = null,
    ) {
    }
}
