<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * Everything a game without a seed is told instead of drawing it (one-piece E5/5.4, ADR 0493, ADR 0495): its draws,
 * by rank ({@see DeclaredDraws}), and the answers of each seat a policy would otherwise draw, by rank
 * (`Policy/DeclaredAnswers`). A value: it plays nothing, and it is held BESIDE the game, never in its state.
 *
 * <a id="les-rangs"></a>
 * **The ranks of the draws follow the game** (the relevé of fiche one-piece E5/5.4): 0 and 1 the decks of seat 0 and
 * seat 1 (5.2.1.2), 2 the seat asked first or second (5.2.1.4), then one shuffle per redraw (5.2.1.6.1), the first
 * player's first, then one per « shuffle your deck » of an effect, in the order they come. `setup()` writes the first
 * three; `thenShuffled()` appends the next.
 *
 * <a id="les-reponses"></a>
 * **The answers of a seat are identifiers of the offers it is asked**, in the order it is asked them — every
 * `choose()` of a CPU's answer counted, the `pay` of its payment and the reset of the turns passed at the limit
 * (ADR 0495, point 5) included. Never an index: an identifier reads in the offer, an index would depend on its order.
 */
#[Draft]
final readonly class Declaration
{
    /**
     * @param list<list<string>|int>                 $draws   by rank
     * @param array{0: list<string>, 1: list<string>} $answers by seat, then by rank
     */
    public function __construct(
        public array $draws = [],
        public array $answers = [[], []],
    ) {
    }

    /**
     * 5.2.1.2, 5.2.1.4 — the three draws of the setup.
     *
     * @param list<string> $deck0 the order of seat 0's deck, top first (a top alone is one, `DeclaredDraws#un-rang`)
     * @param list<string> $deck1 the order of seat 1's deck, top first
     * @param int          $asked the seat asked first or second (5.2.1.5)
     */
    public static function setup(array $deck0, array $deck1, int $asked): self
    {
        return new self([$deck0, $deck1, $asked]);
    }

    /**
     * The next draw is a shuffle, giving this order — a redraw (5.2.1.6.1) or an effect's « shuffle your deck ».
     *
     * @param list<string> $order top first
     */
    public function thenShuffled(array $order): self
    {
        return new self([...$this->draws, $order], $this->answers);
    }

    /**
     * The answers seat `$seat` gives next, after those already declared.
     *
     * @param list<string> $answers
     */
    public function answering(int $seat, array $answers): self
    {
        $all = $this->answers;
        $all[0 === $seat ? 0 : 1] = [...$all[0 === $seat ? 0 : 1], ...$answers];

        return new self($this->draws, $all);
    }
}
