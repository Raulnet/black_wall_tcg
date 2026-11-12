<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;

/**
 * **Une vue construite, et le budget de copies que sa construction a dépensé** (E3/3.5.1) — ce que
 * {@see ChainViewFactory::counted()} rend à l'arbitre. La vue va à la politique, qui ne lit aucun compte ; le budget
 * reste côté arbitre, qui le trace (`ChainMainPhaseArbiter#budget-atteint`).
 */
final readonly class ChainBuild
{
    public function __construct(
        public ChainView $view,
        public CopyBudget $copies,
    ) {
    }
}
