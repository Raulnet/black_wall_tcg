<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Draws;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The draws of a game without a seed (one-piece E5/5.4, ADR 0493, ADR 0495): declared, rank by rank, where the rank
 * is the counter the state carries (`GameState::$draws`, [the rank](../Draws.php#rang)) — the declaration lives
 * BESIDE the state, never in it, and a state taken back by a rewind meets its draw again at the same rank.
 *
 * <a id="un-rang"></a>
 * **A rank declares what the draw it stands for gives** ({@see Declaration}):
 *
 * - a shuffle (3.2.4) — the deck of a seat at the setup (5.2.1.2), at a redraw (5.2.1.6.1), at an effect's « then
 *   shuffle your deck » — is declared by an ORDER of card numbers, top first: the cards named go on top in that order,
 *   the first copy left of each number first (two copies of a number are not told apart), and the cards not named
 *   keep their order beneath them. A full order names them all; a top alone is still an order, fixed by the
 *   declaration, never drawn;
 * - a pick (5.2.1.4, who chooses first or second) is declared by the integer it gives.
 *
 * A rank past the declaration THROWS `Undeclared` (ADR 0495, point 2: no fallback on chance); a number that is not
 * among the cards shuffled, a pick out of its range, or a rank of the other kind THROWS `DeclarationRefused`.
 */
#[Draft]
final readonly class DeclaredDraws implements Draws
{
    /** @param list<list<string>|int> $draws by rank */
    public function __construct(private array $draws)
    {
    }

    public function shuffle(GameState $state, array $cards): array
    {
        $order = $this->declared($state);
        if (!is_array($order)) {
            $message = sprintf('Rank %d declares a pick; the game shuffles a deck.', $state->draws);

            throw new DeclarationRefused($message, '3.2.4');
        }

        return [$state->withDraws($state->draws + 1), self::ordered($cards, $order, $state->draws)];
    }

    public function between(GameState $state, int $min, int $max): array
    {
        $pick = $this->declared($state);
        if (!is_int($pick) || $pick < $min || $pick > $max) {
            throw new DeclarationRefused(sprintf(
                'Rank %d declares %s; the game picks an integer in [%d, %d].',
                $state->draws,
                is_int($pick) ? (string) $pick : 'an order',
                $min,
                $max,
            ), '5.2.1.4');
        }

        return [$state->withDraws($state->draws + 1), $pick];
    }

    /** @return list<string>|int */
    private function declared(GameState $state): array|int
    {
        return $this->draws[$state->draws] ?? throw Undeclared::draw($state->draws);
    }

    /**
     * [Above](#un-rang) — the cards named on top, in their order, the others beneath in theirs.
     *
     * @param list<CardInstance> $cards
     * @param list<string>       $order
     *
     * @return list<CardInstance>
     */
    private static function ordered(array $cards, array $order, int $rank): array
    {
        $top = [];
        foreach ($order as $number) {
            $found = null;
            foreach ($cards as $index => $card) {
                if ($card->cardNumber === $number) {
                    $found = $index;
                    break;
                }
            }
            if (null === $found) {
                throw new DeclarationRefused(sprintf(
                    'Rank %d puts "%s" in the order of a deck with no copy of it left.',
                    $rank,
                    $number,
                ), '3.2.4');
            }
            $top[] = $cards[$found];
            unset($cards[$found]);
        }

        return [...$top, ...array_values($cards)];
    }
}
