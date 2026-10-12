<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« Quelque chose remplace-t-il la mort de cet objet-ci ? »** (370.1.c) — le registre RELU des
 * Replacements de mort, et le seul lecteur du point d'interception.
 *
 * ```
 * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
 * 370.2.   A Replacement Effect can only be applied once to an event.
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * ```
 *
 * <a id="un-registre-relu"></a>
 * ## Un registre RELU, jamais posé — ⚖️ n°1 de la task-120 (option A, Raulnet 2026-09-14)
 *
 * L'autre forme possible était un {@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect} de sorte
 * « replacement » posé sur l'unité visée. Elle est refusée pour deux raisons qui ne sont pas des
 * goûts : ce serait **stocker ce qu'une passive relit** (363 — une source qui meurt cesse de
 * remplacer, sans qu'aucun chemin n'ait à retirer quoi que ce soit), et la task-90 a déjà rangé
 * ailleurs le Replacement **retardé**, dans `Boardgame::$delayedAbilities`. Deux endroits pour
 * deux formes du même fait, avec ce lecteur-ci pour les réconcilier, est exactement le partage de
 * {@see \App\Plugin\Riftbound\Game\Layers\PermissionRestrictions} `#un-seul-predicat`.
 *
 * <a id="les-deux-boards"></a>
 * ## Le balayage porte sur les DEUX Boards, et la carte d'un LIEU est une source
 *
 * Copie conforme de `PermissionRestrictions::sources()`, et pour la même raison : un Replacement
 * est écrit par l'adversaire aussi souvent que par soi (`Altar of Blood` est un **Battlefield**,
 * donc la carte du lieu lui-même). Le camp visé est lu sur le Replacement, jamais sur le balayage.
 *
 * <a id="le-premier-applicable"></a>
 * ## La 370.2 est tenue par un `return`, et l'ordre est celui du balayage
 *
 * « *can only be applied once to an event* » : le premier applicable gagne, et il n'y a donc jamais
 * deux Replacements sur une même mort.
 *
 * **La CASCADE que la 370.2 décrit est gratuite**, et son exemple est justement deux copies de
 * `Zhonya's Hourglass` : le Replacement retenu **tue sa propre source**, ce qui est une mort — donc
 * un nouvel événement, auquel la seconde copie applique le sien à son tour. Rien n'est écrit pour
 * ça ; c'est `Kill::byInstruction()` qui repasse par ce même point d'interception, et la règle
 * s'arrête d'elle-même quand il n'y a plus de source vivante.
 *
 * Ce que la règle laisserait au **contrôleur** quand plusieurs s'appliquent à la même mort n'a en
 * revanche **aucun occupant** : il faudrait deux sources exécutables sur un même plateau, et le
 * corpus n'en compile qu'une. Nommé ici plutôt que deviné le jour venu.
 */
final readonly class DeathReplacements
{
    /** 370.4 (task-169) — la Might courante, `#moins-de-might-que-moi`. */
    private LayersResolver $might;

    public function __construct(
        private PrintedCharacteristics $printed,
        /**
         * <a id="le-retarde-dabord"></a>
         * **391.3 — les Replacements RETARDÉS que le plateau porte** (schéma 1.38), rejoués depuis
         * leur recette. `null` sur un plateau monté à la main, qui n'en inscrit aucun — la stance
         * de {@see \App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities}.
         */
        private ?DelayedAbilityReader $delayed = null,
    ) {
        // Construit ici plutôt qu'injecté, la stance de `LayersResolver` envers `BoardPopulation` :
        // le résolveur ne lit que la couche 0 et les effets stockés, rien qui repasse par ici.
        $this->might = new LayersResolver($printed);
    }

    /**
     * **370.1.c — LE Replacement que la question oui/non de la 371.2.a porte, ou `null`** : le seul qui
     * s'applique, ou le premier de ceux que le contrôleur de l'objet ordonne ({@see self::choiceFor()}).
     */
    public function applicableFor(Boardgame $game, CardInstance $dying): ?ApplicableDeathReplacement
    {
        $choice = $this->choiceFor($game, $dying);

        return $choice['single'] ?? $choice['ordered'][0] ?? null;
    }

    /**
     * <a id="lordre-des-remplacements"></a>
     * **372 / 370.2 / 374 (task-175) — les Replacements qui s'appliquent à CETTE mort, et la question
     * qu'ils posent.**
     *
     * ```
     * 372. If more than one Replacement Effect applies to the same event being executed, then the
     *      controller of the object being acted on determines the order the Replacement Effects will apply.
     * ```
     *
     * Un optionnel dont la source ne peut pas s'épuiser n'est pas applicable (415) et sort d'abord. Parmi
     * ceux qui restent, **`ordered`** porte ceux que le contrôleur de l'objet peut faire appliquer — les
     * obligatoires, et les optionnels qu'il contrôle lui-même (374 : l'optionnel d'un autre siège se décide
     * par cet autre siège) — dès qu'ils sont deux ou plus : il en choisit UN, l'événement est remplacé, et
     * les autres ne s'y appliquent plus. Sinon **`single`** porte le seul, obligatoire ou optionnel, que le
     * chemin de la 371.2.a traite. **Un optionnel d'un autre siège n'entre dans l'ordre de personne**, et
     * c'est un écart NOMMÉ : il n'est offert que seul, moins que la carte (ADR 0006) — aucune carte jouable
     * du corpus ne pose un optionnel sur l'unité d'un autre.
     *
     * L'ordre servi est celui de la lecture : les entrées RETARDÉES d'abord (`#le-retarde-dabord`), puis les
     * passives du Board dans l'ordre des Locations.
     *
     * @return array{ordered: list<ApplicableDeathReplacement>, single: ApplicableDeathReplacement|null}
     */
    public function choiceFor(Boardgame $game, CardInstance $dying): array
    {
        $usable = array_values(array_filter(
            $this->allFor($game, $dying),
            static fn (ApplicableDeathReplacement $applicable): bool => $applicable->sourceReady(),
        ));
        $mine = array_values(array_filter(
            $usable,
            static fn (ApplicableDeathReplacement $applicable): bool => $applicable->replacement->optionalCost === null
                || $applicable->controllerIndex === $dying->controllerIndex(),
        ));

        if (count($mine) >= 2) {
            return ['ordered' => $mine, 'single' => null];
        }

        return ['ordered' => [], 'single' => $mine[0] ?? $usable[0] ?? null];
    }

    /**
     * **Tous les Replacements de mort qui atteignent cet objet**, retardés puis imprimés (`#le-retarde-dabord`).
     *
     * @return list<ApplicableDeathReplacement>
     */
    private function allFor(Boardgame $game, CardInstance $dying): array
    {
        // <a id="le-retarde-dabord"></a>
        // 391.3 — les entrées RETARDÉES sont LUES avant les passives : une entrée NOMME son objet, une
        // passive en décrit une population. C'est l'ordre SERVI de la question de la 372, jamais une
        // décision à la place du contrôleur de l'objet.
        $all = $this->delayedFor($game, $dying);

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            foreach ($this->printed->deathReplacements($source->cardId) as $rank => $replacement) {
                if ($this->reaches($game, $replacement, $source, $sourceLocation, $dying)) {
                    $all[] = new ApplicableDeathReplacement(
                        $source,
                        $replacement,
                        // 190.6.c (task-187) — « *ITS CONTROLLER may pay* » : le contrôleur de l'objet
                        // choisit et paie (`DeathReplacement` `#son-controleur-choisit`).
                        controllerIndex: $replacement->chosenByTheObjectsController
                            ? $dying->controllerIndex()
                            : $source->controllerIndex(),
                        printedIndex: $rank,
                    );
                }
            }
        }

        return $all;
    }

    /**
     * **391.3 — une entrée RETARDÉE remplace-t-elle la mort de cet objet ?** (`#le-retarde-dabord`)
     *
     * Elle NOMME son objet (359.3.e.14) : la comparaison est une égalité d'instance, jamais une
     * population. Le contrôleur de l'entrée n'entre pas dans la question — « *Choose a friendly
     * unit* » a déjà été résolu à l'étape 2, et une unité qui change de contrôleur (189) garde le
     * Replacement que le sort a posé sur elle.
     */
    /**
     * @return list<ApplicableDeathReplacement>
     */
    private function delayedFor(Boardgame $game, CardInstance $dying): array
    {
        if ($this->delayed === null) {
            return [];
        }

        $found = [];

        foreach ($game->delayedAbilities() as $entry) {
            if ($entry->boundToInstanceId !== $dying->instanceId) {
                continue;
            }

            $instruction = $this->delayed->read($entry);

            if ($instruction === null || $instruction->replacement === []) {
                continue;
            }

            // 372 (task-175) — TOUTES les entrées qui nomment l'objet : l'ordre est à son contrôleur.
            $found[] = new ApplicableDeathReplacement(
                null,
                // 371.2 (task-160) — le coût d'un Replacement retardé OPTIONNEL (`Unlicensed Armory`).
                new DeathReplacement($instruction->replacement, optionalCost: $instruction->replacementCost),
                $entry->id,
                // 374 / 740.1.a — le siège dont la résolution a posé l'entrée.
                $entry->controllerIndex,
            );
        }

        return $found;
    }

    /**
     * **Ce Replacement-là atteint-il cet objet-ci ?** — les trois clauses de `DeathReplacement`,
     * dans l'ordre de `PermissionRestrictions::reaches()` : la portée d'abord, le camp ensuite, la
     * Location en dernier parce qu'elle coûte une lecture de plus.
     */
    private function reaches(
        Boardgame $game,
        DeathReplacement $replacement,
        CardInstance $source,
        ?string $sourceLocation,
        CardInstance $dying,
    ): bool {
        // « *another unit you control* » — et la source ne se remplace jamais elle-même par elle-même.
        if ($replacement->excludesSource && $source->instanceId === $dying->instanceId) {
            return false;
        }

        // 370 (task-229) — « *if I would die* » : la source seule (`DeathReplacement` `#la-source-seule`).
        if ($replacement->sourceOnly && $source->instanceId !== $dying->instanceId) {
            return false;
        }

        // 371.1 (task-229) — « *Once each turn* » : appliqué à autant d'événements ce tour-ci, il ne s'applique plus
        // à un événement plus tard dans le même tour (`DeathReplacement` `#une-fois-par-tour`).
        if ($replacement->usesPerTurn !== null
            && $game->turnLedger()->abilityUses($source->instanceId, $replacement->abilityIndex) >= $replacement->usesPerTurn
        ) {
            return false;
        }

        // 141.1 — « *Units* », lu à la couche 0 : `null` veut dire « ce n'est pas une Unit ». Le
        // contrôle est structurel et pas décoratif — la carte qui porte le Replacement est un Gear
        // (`Zhonya's Hourglass`), donc sans lui elle remplacerait sa propre mort, indéfiniment.
        if ($replacement->unitsOnly && $this->printed->mightOf($dying) === null) {
            return false;
        }

        // 740.1.a — lu dans les deux sens ; `null` dit « la carte ne nomme aucun camp » et
        // n'écarte donc personne (`Altar of Blood`, qui vise « *a unit here* »).
        if ($replacement->friendlyOnly !== null
            && ($source->controllerIndex() === $dying->controllerIndex()) !== $replacement->friendlyOnly
        ) {
            return false;
        }

        // 424.1.a / 415.1 / 704 — les états binaires que le plateau STOCKE, lus par le MÊME
        // prédicat qu'une candidate de ciblage (task-76) : deux lectures d'un même fait imprimé
        // auraient divergé au premier état ajouté.
        foreach ($replacement->states as $state) {
            if (!$state->admits($dying)) {
                return false;
            }
        }

        // 740.2.c (task-187) — « *during combat* » (`DeathReplacement` `#en-combat`) : au Battlefield du
        // Combat courant et désigné, la lecture d'une cible (`TargetRequirement` `#en-combat`).
        if ($replacement->inCombat && !(new TargetRequirement(['unit'], inCombat: true))->admitsCombat($game, $dying)) {
            return false;
        }

        // <a id="moins-de-might-que-moi"></a>
        // 370.4 / 370.1.c (task-169) — « *if it has less Might than me* » (`Soraka, Wanderer`) : les
        // deux Might COURANTES, lues avant l'événement. Une source qui n'a plus de Might (elle n'est
        // plus une unité) n'est plus « plus forte » que personne.
        if ($replacement->belowSourceMight) {
            $mine = $this->might->of($game, $source);
            $its = $this->might->of($game, $dying);

            if ($mine === null || $its === null || $its >= $mine) {
                return false;
            }
        }

        if (!$replacement->atSourceLocation) {
            return true;
        }

        // 359.3.f.1 — « *a unit here* » : la MÊME Location que la source. `null` est un aveu et
        // n'atteint personne, la stance de `LayersResolver::reaches()`.
        return $sourceLocation !== null && $sourceLocation === $game->locationOf($dying->instanceId);
    }

    /** 475 — la Might COURANTE d'un objet, la lecture que `#moins-de-might-que-moi` fait déjà. */
    public function mightOf(Boardgame $game, CardInstance $card): ?int
    {
        return $this->might->of($game, $card);
    }

    /**
     * <a id="les-unites-a-tuer"></a>
     * **204.3 / 740.1.a — les unités que le coût d'un Replacement peut tuer** (task-229, `ReplacementCost`
     * `#tuer-une-unite-amie`) : celles que le contrôleur du Replacement contrôle sur le Board, hors la source et
     * hors l'objet qui allait mourir (⚖️ n°1 de la task-229, option A), dans l'ordre des Locations. Vide pour un
     * Replacement qui ne tue rien.
     *
     * @return list<CardInstance>
     */
    public function killCostVictims(Boardgame $game, ApplicableDeathReplacement $applicable, CardInstance $dying): array
    {
        $seat = $applicable->controllerIndex;

        if ($seat === null || $applicable->replacement->optionalCost?->killsAFriendlyUnit !== true) {
            return [];
        }

        $victims = [];

        foreach ($this->sources($game) as [$object]) {
            if ($object->controllerIndex() === $seat && $object->instanceId !== $dying->instanceId
                && $object->instanceId !== $applicable->source?->instanceId
                && $this->printed->mightOf($object) !== null
            ) {
                $victims[] = $object;
            }
        }

        return $victims;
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
            // 141.1.a.1 : son « *here* » ne trouve rien, ce qui applique MOINS que la carte.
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
