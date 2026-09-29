<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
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
    public function __construct(
        private PrintedCharacteristics $printed,
        /**
         * <a id="le-retarde-dabord"></a>
         * **390.3 — les Replacements RETARDÉS que le plateau porte** (schéma 1.38), rejoués depuis
         * leur recette. `null` sur un plateau monté à la main, qui n'en inscrit aucun — la stance
         * de {@see \App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities}.
         */
        private ?DelayedAbilityReader $delayed = null,
    ) {
    }

    /**
     * **370.1.c — le Replacement qui s'applique à la mort de cet objet, ou `null`.**
     *
     * L'objet n'est pas encore mort quand cette question est posée, et c'est tout ce que la règle
     * demande : le point d'interception unique ({@see \App\Plugin\Riftbound\Game\Action\Kill}
     * `#linterception`) la pose avant d'annoncer quoi que ce soit.
     */
    public function applicableFor(Boardgame $game, CardInstance $dying): ?ApplicableDeathReplacement
    {
        // <a id="le-retarde-dabord"></a>
        // 390.3 — les entrées RETARDÉES sont consultées AVANT les passives, et c'est une
        // **convention nommée** plutôt qu'une règle : la 370.2 laisse le contrôleur choisir quand
        // plusieurs s'appliquent, et **aucun plateau du corpus ne cumule les deux** (mesuré — une
        // seule passive de mort compile, `Zhonya's Hourglass`, et les deux entrantes de la 390.3
        // ne sont dans aucune liste avec elle). Elles passent d'abord parce qu'elles sont les plus
        // spécifiques : une entrée retardée NOMME son objet, une passive en décrit une population.
        $delayed = $this->delayedFor($game, $dying);

        if ($delayed !== null) {
            return $delayed;
        }

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            foreach ($this->printed->deathReplacements($source->cardId) as $replacement) {
                if ($this->reaches($game, $replacement, $source, $sourceLocation, $dying)) {
                    // 370.2 — un seul par événement.
                    return new ApplicableDeathReplacement(
                        $source,
                        $replacement,
                        controllerIndex: $source->controllerIndex(),
                    );
                }
            }
        }

        return null;
    }

    /**
     * **390.3 — une entrée RETARDÉE remplace-t-elle la mort de cet objet ?** (`#le-retarde-dabord`)
     *
     * Elle NOMME son objet (359.3.e.14) : la comparaison est une égalité d'instance, jamais une
     * population. Le contrôleur de l'entrée n'entre pas dans la question — « *Choose a friendly
     * unit* » a déjà été résolu à l'étape 2, et une unité qui change de contrôleur (189) garde le
     * Replacement que le sort a posé sur elle.
     */
    private function delayedFor(Boardgame $game, CardInstance $dying): ?ApplicableDeathReplacement
    {
        if ($this->delayed === null) {
            return null;
        }

        foreach ($game->delayedAbilities() as $entry) {
            if ($entry->boundToInstanceId !== $dying->instanceId) {
                continue;
            }

            $instruction = $this->delayed->read($entry);

            if ($instruction === null || $instruction->replacement === []) {
                continue;
            }

            // 370.2 — un seul par événement, donc la première entrée trouvée gagne.
            return new ApplicableDeathReplacement(
                null,
                // 371.2 (task-160) — le coût d'un Replacement retardé OPTIONNEL (`Unlicensed Armory`).
                new DeathReplacement($instruction->replacement, optionalCost: $instruction->replacementCost),
                $entry->id,
                // 374 / 740.1.a — le siège dont la résolution a posé l'entrée.
                $entry->controllerIndex,
            );
        }

        return null;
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

        // 423.1.a / 414.1 / 704 — les états binaires que le plateau STOCKE, lus par le MÊME
        // prédicat qu'une candidate de ciblage (task-76) : deux lectures d'un même fait imprimé
        // auraient divergé au premier état ajouté.
        foreach ($replacement->states as $state) {
            if (!$state->admits($dying)) {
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
