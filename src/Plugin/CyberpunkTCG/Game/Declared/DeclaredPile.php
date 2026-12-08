<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What a declared order fixes — cyberpunk E8/2.4. A declaration NAMES its pile (« the deck of seat 1 », « the
 * Legends of seat 0 », « the deck of seat 0 after its mulligan ») and never the rank of its draw: the engine
 * translates it ([`DeclaredSetupDraws`](DeclaredSetupDraws.php)), so a change in the order of the shuffles breaks no
 * declaration.
 *
 * The value is the key of the declaration that carries it.
 */
enum DeclaredPile: string
{
    /** 7.6.1: the main deck, shuffled before the game. */
    case Deck = 'decks';
    /** 7.7.1: the three Legends, shuffled with the same method. */
    case Legends = 'legends';
    /** 7.9.3.2: the deck again, the opening hand returned into it, shuffled by the method of 7.6. */
    case Mulligan = 'mulligans';

    public function rule(): string
    {
        return match ($this) {
            self::Deck => '7.6.1',
            self::Legends => '7.7.1',
            self::Mulligan => '7.9.3.2',
        };
    }

    /** The area whose cards the pile orders: a mulligan reorders the main deck. */
    public function zone(): ZoneKind
    {
        return self::Legends === $this ? ZoneKind::Legends : ZoneKind::Deck;
    }

    public function label(int $seat): string
    {
        return match ($this) {
            self::Deck => sprintf('the main deck of seat %d', $seat),
            self::Legends => sprintf('the Legends of seat %d', $seat),
            self::Mulligan => sprintf('the main deck of seat %d after its mulligan', $seat),
        };
    }
}
