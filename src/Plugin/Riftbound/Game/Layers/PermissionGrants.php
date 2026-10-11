<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\TargetTag;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« Une passive du Board accorde-t-elle ce droit ? »** (363, 355.2.b, 144.4) — le lecteur UNIQUE
 * des passives qui ACCORDENT un droit, et le miroir de {@see PermissionRestrictions}.
 *
 * ```
 * 355.2.b. Some Game Effects may grant players permission to play Units to locations that are not
 *          normally Valid. Such locations become Valid for the purposes of Playing the Unit.
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * 144.4.   The Destinations where Units can Move to with their Standard Move are restricted…
 * ```
 *
 * <a id="deux-questions"></a>
 * ## DEUX questions, un seul balayage — et c'est ce qui les garde d'accord
 *
 * | Méthode | Ce qu'elle demande | Qui la lit |
 * |---|---|---|
 * | `grants()` | « une passive accorde-t-elle ce droit à CET OBJET du Board ? » | `StandardMove::destinations()` (144.4) |
 * | `grantsToPlayedUnit()` | « … à une UNITÉ que ce siège s'apprête à jouer ? » | `PlayPermissions` (355.2.b) |
 *
 * La seconde existe parce qu'une carte qu'on joue n'est **pas** un Game Object (401, 108.7) : elle
 * est en main, elle n'a aucune Location, et aucun `CardInstance` du Board ne la représente. Les
 * deux traversent le **même** `reaches()`, donc les clauses de `PassiveGrant` ne peuvent pas être
 * lues de deux façons (`#un-seul-predicat` de `PermissionRestrictions`, appliqué à un accord).
 *
 * <a id="les-deux-boards"></a>
 * ## Le balayage porte sur les DEUX Boards, et une carte de LIEU est une source
 *
 * Même collecte que {@see PermissionRestrictions::sources()}, et pour la même raison : `Baron Pit`
 * (unl-t01) ouvre sa case à **toutes** les unités, et elle **EST** le lieu — ni à une Base, ni à
 * une Legend Zone, ni dans la garnison d'un lieu. Son « *here* » se résout donc à son propre
 * index, ce que `Boardgame::locationOf()` ne saurait pas rendre (il ne cherche que les occupants).
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est mémorisé d'un appel à l'autre
 *
 * La question se repose à chaque fois : une source qui meurt cesse d'accorder sans qu'aucun chemin
 * n'ait à retirer quoi que ce soit (363). C'est ce qui fait qu'**aucun schéma ne monte**.
 *
 * @see PassiveGrant      ce qu'une passive accorde, et à qui
 * @see GrantedPermission le vocabulaire fermé des droits qu'un lecteur honore
 */
final readonly class PermissionGrants
{
    public function __construct(private PrintedCharacteristics $printed)
    {
    }

    /**
     * **363 — une passive vivante accorde-t-elle ce droit à cet objet du Board ?**
     *
     * `$atSourceLocation` borne les SOURCES à une Location donnée, et c'est le « *here* » de
     * {@see GrantedPermission::impliesSourceLocation()} : pour `move_here_from_anywhere`, la
     * Location de la source **est** la destination dont on demande si elle est ouverte. Ne pas
     * confondre avec `PassiveGrant::$atSourceLocation`, qui borne l'OBJET visé.
     */
    public function grants(
        Boardgame $game,
        CardInstance $object,
        GrantedPermission $permission,
        ?string $atSourceLocation = null,
    ): bool {
        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            if ($atSourceLocation !== null && $sourceLocation !== $atSourceLocation) {
                continue;
            }

            foreach ($this->printed->permissionGrants($source->cardId) as $grant) {
                if ($grant->permission !== $permission) {
                    continue;
                }

                if ($this->reaches($game, $grant, $source, $sourceLocation, $object)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * **819 / 366.2.a — cette carte, jouée depuis cette zone, a-t-elle `[Quick-Draw]` par une
     * passive vivante ?** (task-165, `QuickDrawGrantShape` `#un-mot-clef-lu-en-main`)
     *
     * Trois conditions, toutes de la carte de `Jax, Unmatched` : la carte part de la MAIN, elle porte
     * le tag `Equipment` (133.8.a), et une passive AMIE l'accorde. Le seul lecteur des deux sites qui
     * en ont besoin — l'offre (819.1.b) et le détecteur (819.1.d).
     */
    /**
     * <a id="la-borne"></a>
     * **442.1.b / 442.1.c.1 — combien de fois cet objet peut-il être Empowered ?** Un sans
     * permission (442.1.b) ; la plus haute borne des accords `be_empowered_again` qui l'atteignent
     * sinon (« *Such an effect ignores this restriction* »), sans limite pour un accord sans borne.
     * Lue par la Game Action (`Empower` `#sous-permission`) et par l'offre de `[Empower]`
     * (827.1.c.1), au même compte.
     */
    public function empowermentBound(Boardgame $game, CardInstance $object): int
    {
        $bound = 1;

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            foreach ($this->printed->permissionGrants($source->cardId) as $grant) {
                if ($grant->permission !== GrantedPermission::MultipleEmpowerments
                    || !$this->reaches($game, $grant, $source, $sourceLocation, $object)
                ) {
                    continue;
                }

                $bound = max($bound, $grant->times ?? PHP_INT_MAX);
            }
        }

        return $bound;
    }

    public function grantsQuickDraw(Boardgame $game, int $seatIndex, CardInstance $card, ?ZoneId $origin): bool
    {
        return $origin === ZoneId::Hand
            && in_array(TargetTag::Equipment->value, $this->printed->tagsOf($card), true)
            && $this->grantsToPlayedUnit($game, $seatIndex, GrantedPermission::QuickDrawInHand);
    }

    /**
     * <a id="action-en-main"></a>
     * **806.4 — une passive vivante accorde-t-elle `[Action]` à cette carte de la MAIN ?** (task-222, `Jarvan IV`) :
     * la forme de `grantsToPlayedUnit()`, et la carte doit être dans la population de l'accord — ses types et son
     * mot-clef (830.3 : `[Deploy]` est une caractéristique de la carte), lus à l'imprimé puisqu'une carte en main n'est
     * pas un objet qu'un accord viserait (401). 806.4.a/b : la condition ne dépend que de ce que la carte imprime,
     * donc elle ne peut pas cesser d'être vraie entre le jeu et l'étape 5 tant que la source reste au Board.
     */
    public function grantsAction(Boardgame $game, int $seatIndex, CardInstance $card): bool
    {
        return $this->grantsInHand($game, $seatIndex, $card, GrantedPermission::ActionInHand);
    }

    /**
     * <a id="reaction-en-main"></a>
     * **813.4 — une passive vivante accorde-t-elle `[Reaction]` à cette carte de la MAIN ?** (task-223, `Kai'Sa,
     * Rebel`) : la lecture de `#action-en-main`, et la condition de l'accord relue sur sa SOURCE à cette question — la
     * carte n'a `[Reaction]` que « *unless and until those circumstances are true* » (813.4).
     */
    public function grantsReaction(Boardgame $game, int $seatIndex, CardInstance $card): bool
    {
        return $this->grantsInHand($game, $seatIndex, $card, GrantedPermission::ReactionInHand);
    }

    private function grantsInHand(Boardgame $game, int $seatIndex, CardInstance $card, GrantedPermission $permission): bool
    {
        foreach ($this->sources($game) as [$source]) {
            foreach ($this->printed->permissionGrants($source->cardId) as $grant) {
                if ($grant->permission !== $permission
                    || ($grant->friendlyOnly !== null && ($source->controllerIndex() === $seatIndex) !== $grant->friendlyOnly)
                    || ($grant->condition !== null
                        && !$grant->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId, EventFacts::none()))
                ) {
                    continue;
                }

                $population = $grant->population;
                $types = $this->printed->cardTypesOf($card);

                if ($population !== null
                    && ($population->cardTypeIds !== [] && array_intersect($population->cardTypeIds, $types) === []
                        || ($population->keyword !== null && !$this->printed->hasKeyword($card, $population->keyword)))
                ) {
                    continue;
                }

                return true;
            }
        }

        return false;
    }

    /**
     * **355.2.b — une passive vivante accorde-t-elle ce droit à une UNITÉ que ce siège joue ?**
     *
     * Trois clauses de `PassiveGrant` ne se posent pas ici, et chacune pour une raison de règle :
     *
     * - `$sourceOnly` — « *I can be played…* » se lit sur l'artefact de la carte jouée, pas sur le
     *   Board (`PassiveGrant` `#lobjet-peut-etre-en-MAIN`) ; une source du Board qui ne vise
     *   qu'elle-même ne parle donc pas de la carte en main ;
     * - `$atSourceLocation` — « *here* » (359.3.f.1) désigne une Location, et une carte en main n'en
     *   a aucune (108.7). L'accord ne s'applique pas : le moteur offre **moins** que la carte, ce
     *   qui est le côté sûr, et **aucune carte du corpus n'écrit cette forme** ;
     * - `$excludesSource` — « *Other* » : une carte en main n'est jamais l'instance de la source.
     */
    public function grantsToPlayedUnit(Boardgame $game, int $seatIndex, GrantedPermission $permission): bool
    {
        foreach ($this->sources($game) as [$source]) {
            foreach ($this->printed->permissionGrants($source->cardId) as $grant) {
                if ($grant->permission !== $permission || $grant->sourceOnly || $grant->atSourceLocation) {
                    continue;
                }

                if ($grant->condition !== null
                    && !$grant->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId, EventFacts::none())
                ) {
                    continue;
                }

                // 740.1.a — le camp, lu relativement à la source. `null` dit « la carte n'en nomme
                // aucun » et n'écarte donc personne.
                if ($grant->friendlyOnly !== null
                    && ($source->controllerIndex() === $seatIndex) !== $grant->friendlyOnly
                ) {
                    continue;
                }

                return true;
            }
        }

        return false;
    }

    /**
     * **107.3.b / 107.3.b.1 — l'occupation maximale de la Facedown Zone de ce Battlefield**
     * (task-159), DÉRIVÉE à chaque question : une carte, plus une par passive vivante qui accorde
     * `hide_additional_card_here` depuis cette Location (`Bandle Tree`, {@see GrantedPermission}
     * `#une-carte-cachee-de-plus`). Rien n'est stocké — une source qui quitte le Board cesse
     * d'ajouter sans qu'aucun chemin ait à la retirer.
     *
     * 190.6.d — le « *you* » est le contrôleur de la SOURCE : un Battlefield sans contrôleur
     * n'accorde rien, ce qui ne change aucune issue puisque personne n'y cache (107.3.c).
     */
    public function maximumOccupancy(Boardgame $game, int $battlefieldIndex): int
    {
        $location = ZoneId::Battlefield->value.':'.$battlefieldIndex;
        $occupancy = 1;

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            if ($sourceLocation !== $location || $this->controllerOf($game, $source) === null) {
                continue;
            }

            foreach ($this->printed->permissionGrants($source->cardId) as $grant) {
                // 363 (task-227) — « *WHILE you or an ally control this battlefield, that player may hide an additional
                // card here* » (`Bushwhack Trap`) : le « *While …* » relu à chaque question, relativement à la source —
                // la stance de `reaches()`.
                if ($grant->permission === GrantedPermission::HideAdditionalCardHere
                    && ($grant->condition === null || $grant->condition->isSatisfiedBy(
                        $game,
                        (int) $this->controllerOf($game, $source),
                        $source->instanceId,
                        EventFacts::none(),
                    ))
                ) {
                    ++$occupancy;
                }
            }
        }

        return $occupancy;
    }

    /** 190.2 — le contrôleur d'un objet du Board, celui d'un Battlefield se lisant sur le lieu. */
    private function controllerOf(Boardgame $game, CardInstance $source): ?int
    {
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $source->instanceId) {
                return $battlefield->controllerIndex();
            }
        }

        return $source->controllerIndex();
    }

    /**
     * **Cet accord-là atteint-il cet objet-ci ?** — les clauses de `PassiveGrant`, évaluées sur le
     * plateau, dans l'ordre de {@see PermissionRestrictions::reaches()} mot pour mot.
     */
    private function reaches(
        Boardgame $game,
        PassiveGrant $grant,
        CardInstance $source,
        ?string $sourceLocation,
        CardInstance $object,
    ): bool {
        if ($grant->sourceOnly && $source->instanceId !== $object->instanceId) {
            return false;
        }

        if ($grant->excludesSource && $source->instanceId === $object->instanceId) {
            return false;
        }

        // 363 — le « *While …* », relu à chaque question et évalué relativement à la SOURCE.
        if ($grant->condition !== null
            && !$grant->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId, EventFacts::none())
        ) {
            return false;
        }

        // 740.1.a — le camp, lu dans les deux sens. `null` n'écarte personne (`Baron Pit`).
        if ($grant->friendlyOnly !== null
            && ($source->controllerIndex() === $object->controllerIndex()) !== $grant->friendlyOnly
        ) {
            return false;
        }

        // 141.1 — « *Units* », lu à la couche 0 : `null` veut dire « ce n'est pas une Unit ».
        if ($grant->unitsOnly && $this->printed->mightOf($object) === null) {
            return false;
        }

        if (!$grant->atSourceLocation) {
            return true;
        }

        return $sourceLocation !== null && $sourceLocation === $game->locationOf($object->instanceId);
    }

    /**
     * **107 — les objets du Board qui peuvent porter une passive**, avec la Location de chacun
     * (`#les-deux-boards`).
     *
     * @return list<array{0: CardInstance, 1: string|null}>
     */
    private function sources(Boardgame $game): array
    {
        $sources = [];

        foreach ($game->players() as $seatIndex => $player) {
            foreach ($player->base->cards() as $object) {
                $sources[] = [$object, ZoneId::Base->value.':'.$seatIndex];
            }

            // 107.4 — une Legend est sur le Board et n'est à aucune des deux Locations de la
            // 141.1.a.1, donc son « *here* » ne trouve rien : `null` est un aveu et pas un défaut.
            foreach ($player->legendZone->cards() as $object) {
                $sources[] = [$object, null];
            }
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            $location = ZoneId::Battlefield->value.':'.$index;

            $sources[] = [$battlefield->card, $location];

            foreach ($battlefield->units->cards() as $unit) {
                $sources[] = [$unit, $location];
            }
        }

        return $sources;
    }
}
