<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * **Ce que `BeliefService::extend()` doit savoir d'une Connaissance pour la prolonger d'un pas sans relire
 * l'historique** (task 3.8, guideline §3.1 — « *incrémental en partie, recalcul depuis l'historique en analyse* »).
 *
 * Trois choses, et chacune derrière sa case, comme les champs de {@see Knowledge} (RFT-IA-003) :
 *
 * - le siège et le rang du dernier pas vu — un pas de plus vient après lui, jamais à son rang ni avant ;
 * - sa propre decklist, seulement si `own_decklist` est cochée — les probabilités de pioche la relisent à chaque pas ;
 * - le relevé des cartes adverses vues ({@see SeenTally}), seulement si `seen_cards_count` est cochée — le seul des
 *   trois niveaux qui dépende de tout l'historique et non du dernier pas.
 *
 * Tout le reste se relit du pas lui-même : les faits publics sont ceux du dernier masque, les probabilités se
 * recalculent de ce masque et du relevé. Ce n'est pas un état du jeu : la trace ne vit que dans la Connaissance,
 * qu'aucun snapshot ne porte.
 */
final readonly class BeliefTrail
{
    public function __construct(
        public int $seatIndex,
        public int $lastRank,
        public ?RiftboundDeckComposition $ownDecklist = null,
        public ?SeenTally $seenTally = null,
    ) {
        if (!\in_array($seatIndex, [0, 1], true)) {
            throw new \InvalidArgumentException(sprintf('A Duel has seats 0 and 1, not %d.', $seatIndex));
        }
        if (null !== $seenTally && $seenTally->opponentSeat !== 1 - $seatIndex) {
            throw new \InvalidArgumentException(sprintf(
                'The seen-cards tally of seat %d counts seat %d, not its opponent.',
                $seatIndex,
                $seenTally->opponentSeat,
            ));
        }
    }
}
