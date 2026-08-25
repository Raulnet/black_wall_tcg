<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le Standard Move** (règle 144) — la capacité inhérente qu'a toute Unit de changer de Location,
 * et la première Game Action de ce moteur qui déplace un objet **sur** le plateau plutôt qu'entre
 * des zones.
 *
 * ```
 * 144.   Units have the Inherent Ability to perform a Standard Move.
 * 144.2. Exhausting the Unit is the Cost for this action.
 * 144.4. The Destinations where Units can Move to with their Standard Move are restricted:
 * 446.   Moving is a Limited Action.
 * 446.3. Moving is instantaneous.
 * 453.   When a Move action is complete, perform a Cleanup.
 * ```
 *
 * <a id="pas-la-chain"></a>
 * ## Il ne touche jamais la Chain, et la règle le dit deux fois
 *
 * « *Moving is instantaneous* » (446.3), « *There is no state for Permanents between locations* »
 * (446.3.a), « *Moving does not use the Chain, nor is it able to be Reacted to* » (446.3.c). Un
 * Move n'a donc **pas de FEPR** : pas de Pending Item, pas de fenêtre de Reactions, pas de
 * résolution. C'est ce qui en fait un pas et un seul, et ce qui rend le critère de découpe de la
 * task-02 trivial ici — *un pas se termine là où une fenêtre d'opportunité s'ouvre*, et celle-ci
 * ne s'ouvre qu'au Cleanup qui suit, quand la 323.13 fait commencer un Combat.
 *
 * <a id="tout-arrive-au-cleanup"></a>
 * ## Tout ce qui compte arrive APRÈS, au Cleanup
 *
 * Cette classe ne fait que trois choses — épuiser, déplacer, appliquer Contested — puis appelle la
 * 453. Le reste du jeu de position est **constaté** par le Cleanup qui suit, et c'est la
 * répartition du règlement, pas une paresse : le staging d'un Showdown (323.8) ou d'un Combat
 * (323.9), le retrait d'un Contested devenu sans objet (323.11), la perte de contrôle d'un
 * Battlefield vidé (323.6) sont tous des **constats**, et le point fixe de la 322 les enchaîne
 * jusqu'à ce que le plateau soit cohérent. Un Move qui les ferait lui-même les ferait une fois
 * pour son propre battlefield, là où le Cleanup les fait pour tous.
 *
 * <a id="pas-le-type"></a>
 * ## Il ne vérifie PAS que la carte est une Unit, et c'est une frontière, pas un trou
 *
 * La 144 donne le Standard Move aux **Units** et à elles seules — une rune de la Base n'en a pas,
 * un Gear non plus (148.1.a.1 le range à la Base « *unless an effect specifies otherwise* »). Or
 * « cette carte est-elle une unité » est une classification du **corpus** (140), et `Game/` ne lit
 * jamais de base de données : c'est la même frontière que le Total Cost (`CardCost` `#source`) et
 * que le `ChainItemKind` que `PlayCard` reçoit tout fait.
 *
 * Le garde vit donc une couche plus haut, dans `RiftboundMoveView`, qui demande le type
 * positivement. **Ce n'est pas théorique** : le premier jet du scénario rejouable a fait marcher
 * une rune sur un battlefield, parce que son chemin n'a pas de base et n'était donc protégé par
 * rien. Un appelant qui court sans corpus doit nommer l'unité qu'il bouge, exactement comme il
 * déclare un Might (`DeclaredCharacteristics`, lu par le `LayersResolver`).
 *
 * <a id="ecarte"></a>
 * ## Écarté nommément
 *
 * - **144.3 — le Move simultané de plusieurs Units.** « *Players may perform multiple Units'
 *   standard move simultaneously. This is treated as one game action performed on multiple
 *   Units.* » Une unité par action ici, ce qui est **moins** que la règle et jamais faux : chaque
 *   Move séparé est légal, il coûte simplement un Cleanup de plus. La différence devient
 *   observable le jour où un déclenchement compte les Moves, ou quand la 465.2 fera d'une arrivée
 *   groupée un Combat plutôt que deux — ce qui le débloque est un identifiant d'action portant
 *   plusieurs instances, pas une règle qui manque ;
 * - **144.4.c — Ganking**, le seul Move Battlefield → Battlefield. Le mot-clef (810) n'est pas
 *   compilé, donc `destinations()` ne l'offre jamais : le moteur offre moins que la règle, ce qui
 *   est sûr, plutôt que d'offrir un déplacement qu'aucune carte n'autorise ;
 * - **447.2.a / 447.2.b / 449.2 — les Invalid Destinations des modes à plus de deux joueurs.**
 *   Hors périmètre par `GameMode` : en Duel, « deux autres joueurs » n'existe pas. Ce n'est pas un
 *   oubli mais une condition vide, et `GameMode::Duel1v1` est ce qui la garde vide ;
 * - **454-458 — les Recalls.** Un Recall n'est **pas** un Move (456) et arrive par un Cleanup
 *   (323.7, 457.1) ou par le Combat (466.1.a.2), jamais par cette classe.
 */
final class StandardMove
{
    public function __construct(
        private readonly Cleanup $cleanup,
    ) {
    }

    /**
     * 144.1 — le Standard Move est-il légalement timé pour ce siège **en ce moment** ?
     *
     * ```
     * 144.1.a. This action can be done any time during a player's Main Phase.
     * 144.1.b. This action cannot be performed during a Closed State.
     * 144.1.c. This action cannot be performed during a Showdown or Combat.
     * ```
     *
     * Les trois conditions se lisent d'un état et d'une phase, donc `TurnState::NeutralOpen` en dit
     * exactement deux (309.2 pour l'Open, 308.2 pour le Neutral) et la troisième est la phase. La
     * 144.1.c est **déjà** couverte par le Neutral et le restera : la 308.1 fait d'un Showdown ou
     * d'un Combat en cours un Showdown State, donc les deux formulations ne peuvent pas diverger.
     */
    public function isLegallyTimed(Boardgame $game, int $seatIndex): bool
    {
        return $game->currentPhase() === Phase::Main
            && $game->turnPlayerIndex() === $seatIndex
            && $game->mainPhaseIsOpen()
            && $game->turnState()->isNeutral()
            && !$game->turnState()->isClosed();
    }

    /**
     * **144.4** — où cette unité peut aller, dans l'ordre stable que l'énumération d'actions lit.
     *
     * ```
     * 144.4.a. Units may move from their Base to a Battlefield.
     * 144.4.b. Units may move from a Battlefield to their Base.
     * ```
     *
     * **Une liste vide n'est pas une erreur** : une unité épuisée n'a pas de quoi payer la 144.2 et
     * n'a donc aucune destination, ce qui est la façon dont le coût se lit ici plutôt qu'un refus
     * de plus. `origin()` répond `null` pour une carte qui n'est ni à une Base ni à un
     * Battlefield — une unité sur la Chain, au Trash — et le Move ne la concerne pas.
     *
     * @return list<PlayLocation>
     */
    public function destinations(Boardgame $game, int $seatIndex, CardInstance $unit): array
    {
        // 144.1 — le moment fait partie de la question, et il est demandé ICI plutôt que seulement
        // chez l'appelant : `RiftboundMoveView` le demande aussi, mais pour s'épargner une requête
        // de corpus. Deux gardes dont une seule serait la règle laisserait un troisième appelant
        // offrir un Move en pleine Draw Phase sans qu'aucun test ne le voie.
        if (!$this->isLegallyTimed($game, $seatIndex)) {
            return [];
        }

        if ($unit->isExhausted() || $unit->controllerIndex() !== $seatIndex) {
            return [];
        }

        $origin = $this->origin($game, $unit);
        if ($origin === null) {
            return [];
        }

        // 144.4.b — d'un Battlefield vers sa Base, et rien d'autre : le Battlefield → Battlefield
        // est le privilège de Ganking (144.4.c), écarté ci-dessus.
        if (!$origin->isBase()) {
            return [PlayLocation::base()];
        }

        // 144.4.a — de sa Base vers n'importe quel Battlefield.
        $destinations = [];
        foreach ($game->battlefields() as $index => $battlefield) {
            if ($this->isValidDestination($game, $seatIndex, $battlefield)) {
                $destinations[] = PlayLocation::battlefield($index);
            }
        }

        return $destinations;
    }

    /**
     * Effectue le Move : le coût (144.2), le déplacement (447), Contested (450), le Cleanup (453).
     *
     * L'ordre est celui du règlement et il compte à un endroit : **Contested s'applique après le
     * déplacement**, parce que la 190.3.a le conditionne à la présence (« *when a Unit … Moves or
     * otherwise becomes present there* »). L'inverse contesterait un battlefield au nom d'une unité
     * qui n'y est pas encore.
     *
     * @return list<string> les instanceId déplacés — un seul aujourd'hui (`#ecarte`, 144.3), mais
     *                      rendu en liste parce que c'est ce que la règle décrit et ce qu'un
     *                      journal doit pouvoir porter sans changer de forme
     *
     * @throws TurnRuleViolationException
     */
    public function perform(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        PlayLocation $destination,
    ): array {
        if (!$this->isLegallyTimed($game, $seatIndex)) {
            throw new TurnRuleViolationException(
                sprintf('Seat %d cannot perform a Standard Move right now.', $seatIndex),
                '144.1',
                RefusalCode::WrongTurnPosition,
            );
        }

        $unit = $game->findCard($instanceId);
        if ($unit === null || $this->origin($game, $unit) === null) {
            throw new TurnRuleViolationException(
                sprintf('"%s" is not a Permanent on the Board, so nothing can Move it.', $instanceId),
                '446.1',
                RefusalCode::CardNotOnBoard,
            );
        }

        if (!$this->offers($this->destinations($game, $seatIndex, $unit), $destination)) {
            throw new TurnRuleViolationException(
                sprintf('"%s" is not a valid Destination for this Standard Move.', $destination->id()),
                '144.4',
                RefusalCode::IllegalLocation,
            );
        }

        // 144.2 — le Coût, payé avant le déplacement comme tout coût (444).
        $unit->setExhausted(true);

        $this->relocate($game, $unit, $destination);

        // 450 — « *The Destination becomes Contested if it is an Uncontested Battlefield not
        // controlled by the controller of the Unit or Units that moved.* » La 190.3.a.1 ajoute la
        // garde « pas déjà Contested », et les deux vivent dans `Battlefield::applyContested()`.
        if ($destination->battlefieldIndex !== null) {
            $game->battlefieldAt($destination->battlefieldIndex)->applyContested($seatIndex);
        }

        // 453 / 319.8 — et c'est lui qui fait tout le reste (`#tout-arrive-au-cleanup`).
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::MoveCompleted);

        return [$instanceId];
    }

    /**
     * D'où part cette carte : sa Base, ou le Battlefield où elle se trouve — `null` si elle n'est
     * sur aucune des deux Locations de la 141.1.a.1.
     */
    public function origin(Boardgame $game, CardInstance $unit): ?PlayLocation
    {
        if ($game->player($unit->controllerIndex())->base->contains($unit->instanceId)) {
            return PlayLocation::base();
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->units->contains($unit->instanceId)) {
                return PlayLocation::battlefield($index);
            }
        }

        return null;
    }

    /**
     * 447.2 — ce Battlefield est-il une Destination valide pour ce siège ?
     *
     * En Duel, **toutes** les restrictions de la 447.2 portent sur des modes à plus de deux joueurs
     * (447.2.a, 447.2.b) ou sur trois joueurs présents (449.2) : la réponse est donc toujours
     * `true`, et c'est une condition vide plutôt qu'un contrôle manquant. La méthode existe pour
     * que la 447.2 ait un site le jour où un `GameMode` en ouvre un — et pour que ce site soit
     * évident, plutôt qu'à retrouver dans une boucle.
     */
    private function isValidDestination(Boardgame $game, int $seatIndex, Battlefield $battlefield): bool
    {
        return $game->mode->playerCount() === 2;
    }

    /** @param list<PlayLocation> $destinations */
    private function offers(array $destinations, PlayLocation $wanted): bool
    {
        foreach ($destinations as $destination) {
            if ($destination->id() === $wanted->id()) {
                return true;
            }
        }

        return false;
    }

    /**
     * 446.3.a — « *There is no state for Permanents between locations.* » Le retrait et l'ajout
     * sont donc un seul geste, et surtout **pas** un passage par une zone intermédiaire.
     *
     * `CardInstance::moveTo()` n'efface aucun dégât ici, et c'est la 124.1 qui le veut : Base et
     * Battlefield sont toutes deux **sur le Board** (107.1, 107.2), donc l'objet ne franchit pas la
     * frontière qui en ferait un nouvel objet. Une unité blessée reste blessée en changeant de
     * Location — ce qui est exactement ce que la 458.1 réaffirme pour les Recalls.
     */
    private function relocate(Boardgame $game, CardInstance $unit, PlayLocation $destination): void
    {
        $this->zoneHolding($game, $unit)?->remove($unit->instanceId);

        if ($destination->battlefieldIndex === null) {
            $unit->moveTo(ZoneId::Base);
            $game->player($unit->controllerIndex())->base->add($unit);

            return;
        }

        $unit->moveTo(ZoneId::Battlefield);
        $game->battlefieldAt($destination->battlefieldIndex)->units->add($unit);
    }

    private function zoneHolding(Boardgame $game, CardInstance $unit): ?Zone
    {
        foreach ($game->allZones() as $zone) {
            if ($zone->contains($unit->instanceId)) {
                return $zone;
            }
        }

        return null;
    }
}
