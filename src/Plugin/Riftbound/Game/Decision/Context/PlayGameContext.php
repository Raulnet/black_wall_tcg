<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Context;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Exception\OfflineReadingAbsent;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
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
 *
 * <a id="precalcule"></a>
 * ## Ce que la chaîne offline a précalculé : lu, jamais retraduit
 *
 * Guideline §4 — la décision « *ne retraduit jamais l'AST en partie* » ; ⚖️ E3-6 : « *le contexte de jeu porte
 * l'index du deck et la classification lus, jamais l'AST* ». Le contexte porte donc trois lectures **déjà
 * construites** (task E3/1.4) et ne lit lui-même **aucun fichier** : jamais l'AST, jamais `Resources/Knowledge/`
 * ni `Resources/Decks/` lus en partie — celui qui le construit les a lus (la fabrique en partie, task 3.2).
 *
 * | Lecture | Ce qu'elle est | Sa version (task 1.17) |
 * |---|---|---|
 * | {@see self::deckIndex()} | l'index du deck **du siège** (`{slug}.index.json`) | `deckIndex()->version` |
 * | {@see self::playbook()} | le Playbook du siège, ses `DeckValues` et ses Plays épinglés | `playbook()->version` |
 * | {@see self::classification()} | la section `classification` de l'index général | `classification()->version` |
 *
 * La version de l'index est une `DeckIndexVersion`, celle de la classification la version que sa section déclare,
 * celle du Playbook l'empreinte de sa dérivation (`null` : un Playbook d'avant le champ). Le contexte les **porte**
 * sans les enregistrer ni nommer le type de la seconde (⚖️ E2-2 : seul `Playbook/Index/` le nomme, un test le
 * tient). La classification est **la même pour les deux sièges** : elle décrit des cartes, pas un état, et ne dépend
 * d'aucune case. C'est la seule lecture importée d'`Ast/`, et seulement d'`Ast/Index/Classification/` — un test lit
 * les `use` de ce dossier.
 *
 * <a id="optionnel"></a>
 * ## Optionnelles, et l'absence est dite
 *
 * Les trois sont des paramètres **optionnels en fin de constructeur** : aucun appelant de E1 ne change, et la fabrique
 * en partie rend aujourd'hui un contexte qui n'en porte aucune (3.2 les portera). Lire une lecture absente lève
 * {@see OfflineReadingAbsent} en la nommant, comme {@see self::opponentDecklist()} hors case ; `has…()` se demande
 * avant. Une section {@see ClassificationSection::absent()} (un index 1.2, sans version) est tenue pour **absente** :
 * `hasClassification()` dit faux, si bien qu'une classification portée a toujours sa version.
 */
final readonly class PlayGameContext
{
    private ?RiftboundDeckComposition $opponentDecklist;

    private ?ClassificationSection $classification;

    public function __construct(
        public int $seatIndex,
        public InformationBoxes $boxes,
        public RiftboundDeckComposition $ownDecklist,
        public Knowledge $knowledge,
        public Projection $projection,
        ?RiftboundDeckComposition $opponentDecklist = null,
        private ?DeckIndex $deckIndex = null,
        private ?DeckPlaybook $playbook = null,
        ?ClassificationSection $classification = null,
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
        $this->classification = $classification?->version === null ? null : $classification;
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

    public function hasDeckIndex(): bool
    {
        return $this->deckIndex !== null;
    }

    /** L'index du deck du siège, seulement porté (`#optionnel`). */
    public function deckIndex(): DeckIndex
    {
        return $this->deckIndex ?? throw OfflineReadingAbsent::reading(OfflineReadingAbsent::DECK_INDEX);
    }

    public function hasPlaybook(): bool
    {
        return $this->playbook !== null;
    }

    /** Le Playbook du siège, seulement porté (`#optionnel`). */
    public function playbook(): DeckPlaybook
    {
        return $this->playbook ?? throw OfflineReadingAbsent::reading(OfflineReadingAbsent::PLAYBOOK);
    }

    /** Faux aussi pour une section {@see ClassificationSection::absent()} (`#optionnel`). */
    public function hasClassification(): bool
    {
        return $this->classification !== null;
    }

    /** La section `classification` de l'index général, versionnée, seulement portée (`#optionnel`). */
    public function classification(): ClassificationSection
    {
        return $this->classification ?? throw OfflineReadingAbsent::reading(OfflineReadingAbsent::CLASSIFICATION);
    }
}
