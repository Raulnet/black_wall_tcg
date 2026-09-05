<?php

namespace App\Plugin\Riftbound\Ast\Segmentation;

final readonly class AbilitySegment
{
    /**
     * @param string|null $normalizedFrom `LongFormNormalizer::PROVENANCE` quand la ligne dont ce
     *                                    segment est tiré a été RÉÉCRITE dans la forme courte d'un
     *                                    mot-clef, `null` autrement. C'est une **provenance** et
     *                                    non un contenu : le segment porte le texte réécrit, et
     *                                    seul ce champ dit que la carte imprimait autre chose —
     *                                    sans quoi un lecteur ne pourrait pas distinguer
     *                                    `Minefield` de `Kennen, Storm of Shuriken`, dont les
     *                                    nœuds sont identiques par construction.
     */
    public function __construct(
        public int                $index,
        public AbilitySegmentKind $kind,
        public ?string            $term = null,
        public ?string            $trailer = null,
        public ?string            $text = null,
        public ?string            $reminderText = null,
        public ?string            $normalizedFrom = null,
    ) {
    }
}
