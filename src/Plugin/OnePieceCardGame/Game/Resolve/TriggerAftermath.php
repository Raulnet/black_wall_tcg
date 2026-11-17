<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 10.1.5.3 — « Après la fin du traitement de l'effet [Déclenchement] en cours, cette carte est placée dans la Défausse
 * de son propriétaire, sauf indication contraire »: an imposed step, right after the executor (`ResolveEffects`).
 *
 * <a id="apres-le-declenchement"></a>
 * A card held in no zone (`EffectResolution::$outside`) whose effects neither wait in the queue nor resolve any more —
 * executed to the end, skipped with their cause, or not activated — is placed on TOP of its owner's trash (3.5.2). The
 * « indication contraire » of the decks is « play this card » (`PlayByEffect`): the card leaves no zone for its owner's
 * Character area (`NoZone::released()`), so this step no longer finds it; an effect skipped or not activated plays
 * nothing, and its card goes to the trash like the others.
 */
#[Draft]
final readonly class TriggerAftermath implements Procedure
{
    public function rule(): string
    {
        return '10.1.5.3';
    }

    public function next(GameState $state): ?GameState
    {
        if (null !== $state->outcome) {
            return null;
        }
        foreach ($state->resolution->outside as $card) {
            if (!$this->processing($state, $card->id)) {
                return self::trashed(NoZone::released($state, $card->id), $card);
            }
        }

        return null;
    }

    /** An effect of `$cardId` still waits or resolves. */
    private function processing(GameState $state, string $cardId): bool
    {
        $current = $state->resolution->current;
        if (null !== $current && $current->effect->card === $cardId) {
            return true;
        }
        foreach ($state->resolution->queue as $queued) {
            if ($queued->card === $cardId) {
                return true;
            }
        }

        return false;
    }

    private static function trashed(GameState $state, CardInstance $card): GameState
    {
        $side = $state->seat(NoZone::seatOf($card));
        $trash = $side->zone(ZoneKind::Trash);

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Trash, [$card, ...$trash->cards])));
    }
}
