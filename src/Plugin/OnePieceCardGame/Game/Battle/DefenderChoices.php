<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * What the ATTACKED seat could choose during a battle — the three places where a request is posed only when there is
 * a real choice, empty today.
 *
 * <a id="reponse-unique"></a>
 * **A request with one answer is not posed.** Without [Bloqueur] the `block` request would offer « Ne pas bloquer »
 * alone; without a Counter the `counter` request « Ne pas contrer » alone; a Life card without [Déclenchement] the
 * `trigger` request « Ajouter à ma main » alone. None asks anything, so none is posed, and the step goes on. Each
 * method below says whether there is something to choose; the step poses its request when it says yes.
 *
 * - 7.1.2.1, 10.1.4.1 — `blockers()`: the attacked seat's cards whose [Bloqueur] may be activated. Fiche 3.3.
 * - 7.1.3.1 — `counters()`: the cards of its hand it may counter with (7.1.3.1.1, 7.1.3.1.2). Fiche 3.5.
 * - 10.1.5.1 — `hasTrigger()`: the Life card taken has a [Déclenchement] its owner may activate. Fiche 3.3.
 *
 * Hiding from the opponent that a [Déclenchement] was declined (10.1.5.2), when the `trigger` request is posed for
 * some Life cards only, is the work of the per-seat projection (E6), not of this class.
 */
#[Draft]
final readonly class DefenderChoices
{
    /** @return list<string> the attacked seat's cards that may block (7.1.2.1, 10.1.4.1). Fiche 3.3. */
    public function blockers(GameState $state): array
    {
        return [];
    }

    /** @return list<string> the attacked seat's cards it may counter with (7.1.3.1). Fiche 3.5. */
    public function counters(GameState $state): array
    {
        return [];
    }

    /** 10.1.5.1 — the Life card `$cardId` of `$seat`, being taken, has a [Déclenchement] to activate. Fiche 3.3. */
    public function hasTrigger(GameState $state, int $seat, string $cardId): bool
    {
        return false;
    }
}
