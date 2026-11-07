<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Context;

use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * **Ce qu'un siège lit en partie, à côté de sa vue** — la colonne `PlayGame` de la guideline §2.1
 * (`docs/guideline-ia-coach.md#21-playgame-et-analysegame`) : « *la vue du siège, sa decklist, la decklist
 * adverse si la case est cochée, la Connaissance, la Projection* ». Rien d'autre.
 *
 * <a id="sans-la-vue"></a>
 * ## La vue n'y est pas
 *
 * La vue du siège reste la vue par genre d'attente que la politique reçoit déjà ; le contexte porte le reste.
 * Il ne tient ni `Boardgame`, ni `Player`, ni `Zone`, ni graine : il se construit depuis des compositions, sans
 * snapshot (sa fabrique depuis un snapshot est la task 3.1).
 *
 * <a id="partie"></a>
 * ## Un contexte de partie refuse `full_state`
 *
 * {@see InformationBoxes} ne retient pas s'il est né de `forPlay` ou de `forAnalysis`
 * (`InformationBoxes.php#deux-chemins`) : c'est ce contexte, qui sait qu'il joue, qui refuse un ensemble
 * contenant `full_state` (guideline §2.2, « *jamais cochable en partie* »).
 *
 * <a id="absent"></a>
 * ## La decklist adverse est absente, jamais vide ni nulle
 *
 * RFT-IA-003. La case `opponent_decklist` et la composition adverse vont ensemble : fournir l'une sans l'autre
 * est refusé à la construction, et {@see self::opponentDecklist()} lève {@see InformationNotChecked} en nommant
 * la case quand elle n'est pas cochée — un accesseur qui refuse plutôt qu'une propriété nullable (⚖️ n°3) ;
 * {@see self::has()} se demande avant de lire.
 */
final readonly class PlayGameContext
{
    private ?RiftboundDeckComposition $opponentDecklist;

    public function __construct(
        public int $seatIndex,
        public InformationBoxes $boxes,
        public RiftboundDeckComposition $ownDecklist,
        public Knowledge $knowledge,
        public Projection $projection,
        ?RiftboundDeckComposition $opponentDecklist = null,
    ) {
        if ($boxes->has(InformationBox::FullState)) {
            throw InformationBoxesException::notCheckableInPlay(InformationBox::FullState);
        }

        $checked = $boxes->has(InformationBox::OpponentDecklist);
        if ($checked !== ($opponentDecklist !== null)) {
            throw new \InvalidArgumentException(sprintf(
                $checked
                    ? 'Information box "%s" is checked: the opponent decklist must be given.'
                    : 'Information box "%s" is not checked: the opponent decklist must not be given.',
                InformationBox::OpponentDecklist->value,
            ));
        }

        $this->opponentDecklist = $opponentDecklist;
    }

    public function has(InformationBox $box): bool
    {
        return $this->boxes->has($box);
    }

    /** La decklist adverse, seulement cochée (`#absent`). */
    public function opponentDecklist(): RiftboundDeckComposition
    {
        return $this->opponentDecklist ?? throw InformationNotChecked::box(InformationBox::OpponentDecklist);
    }
}
