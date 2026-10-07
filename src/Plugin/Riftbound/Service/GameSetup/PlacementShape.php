<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\CardPlacement;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Play\TargetZone;

/**
 * **La forme d'un nœud qui CHANGE UNE CARTE DE ZONE**, ou un refus qui la nomme (108, 124 —
 * task-129).
 *
 * <a id="deux-verbes-un-geste"></a>
 * ## Deux verbes du corpus, un seul geste — et c'est la FORME qui aiguille
 *
 * Le corpus écrit le même changement de zone sous deux `effectId` :
 *
 * | Ce que la carte imprime | `effectId` | `fromZone` | `toZone` |
 * |---|---|---|---|
 * | « *return a spell from your trash to your hand* » | `return` | `trash` | `hand` |
 * | « *put a card from your hand on the top or bottom of your Main Deck* » | `place_in_zone` | `hand` | `main_deck` + `position` |
 * | « *put it in your trash* » | `place_in_zone` | — | `trash` |
 * | « *its owner places it on the top or bottom of their Main Deck* » | `place_in_zone` | — | `main_deck` + `position` |
 *
 * `return` reste le ***bounce*** de la 124 quand il n'a **aucune** origine hors Board : un objet du
 * Board repart en main, sa destination est écrite dans la règle et jamais choisie
 * ({@see \App\Plugin\Riftbound\Game\Action\ReturnToHand}). Dès qu'un `fromZone` nomme le Trash ou
 * une main, ce n'est plus un objet du Board qui bouge mais une **carte** que la 355.9.a fait
 * désigner dans une zone — la famille que le règlement illustre mot pour mot (« *"Recycle a unit
 * from your trash" targets a unit card in your trash* ») —, donc c'est un
 * {@see ExecutableEffect::PlaceInZone} (⚖️ n°1 de la task-129, option A).
 *
 * **L'aiguillage se fait sur la FORME et jamais sur le verbe** : le règlement ne définit ni
 * « return » ni « put », et `EffectDictionary.json` les classe tous les deux `MOVE_ZONE`. Lire le
 * mot ferait de deux écritures d'un même fait deux mécaniques.
 *
 * <a id="le-dessus-ou-le-dessous-est-un-mode"></a>
 * ## « *on the top or bottom* » est un CHOIX DE MODE (355.3)
 *
 * ```
 * 108.2.  A player's Main Deck … is an ordered zone.
 * 355.3.  For Spells and Abilities with a bulleted list of modes to choose from, make the
 *         appropriate choices now.
 * 355.15. These choices cannot be changed after this step.
 * ```
 *
 * Le Main Deck est **ordonné**, donc « le dessus ou le dessous » ne nomme pas une zone mais deux
 * **destinations**, et c'est le contrôleur qui tranche (⚖️ n°2, option A). Ce qui porte la question
 * est l'arrêt déjà écrit — `SuspensionStage::Mode` (schéma 1.30) —, avec un **second producteur**
 * de {@see \App\Plugin\Riftbound\Game\Effect\ModeQuestion} : celui de la task-58 lit un nœud
 * `choice` de l'artefact, celui-ci **SYNTHÉTISE** deux branches depuis un `position:
 * top_or_bottom` ({@see self::splitEnds()}). C'est la stance de la task-88 pour
 * `SuspensionStage::Location` — un arrêt, deux énumérateurs — et **aucun schéma ne monte** :
 * l'identifiant reste `mode:{rang}:{k}`, la politique CPU reste `first_mode`, le navigateur ne
 * distingue rien.
 *
 * **Le rang 0 est le DESSUS**, donc `first_mode` prend le dessus — un aveu, et la mesure le
 * publie. **Une destination écrite seule ne demande rien** : « *on the top of* » nu (aucun occupant
 * au corpus) est une question à réponse unique, et elle ne se pose pas.
 */
final readonly class PlacementShape
{
    /** 108.2.a — le Main Deck est ordonné, donc son `position` décide de la destination. */
    private const MAIN_DECK = 'main_deck';

    /** 355.3 — la forme que le compilateur scinde en deux modes (`#le-dessus-ou-le-dessous-est-un-mode`). */
    public const BOTH_ENDS = 'top_or_bottom';

    private function __construct(
        public PlacementDestination $destination,
        /**
         * 355.9.a — la zone hors Board où la carte est DÉSIGNÉE, `null` quand l'objet vient du
         * Board ou d'un pas antérieur. Elle voyage jusqu'à `TargetRequirement::$zone` (task-88).
         */
        public ?TargetZone $origin,
        /**
         * 108.3.e / 355.9.a (task-160) — « *from your Champion Zone OR THE BOARD* » (`Swift Scout`) :
         * l'origine s'élargit au Board ({@see TargetRequirement} `#la-zone-ou-le-board`).
         */
        public bool $originAlsoOnBoard = false,
        /**
         * <a id="tous-les-trashes"></a>
         * **108.2.a / 127.1 (task-198) — « *Return up to 2 units FROM TRASHES to their owners' hands* »**
         * (`Shadows of the Past`) : une origine `trash` sans propriétaire nomme le Trash de CHAQUE
         * joueur (108.2.a : « *Each player has their own Trash* ») — la population de
         * {@see \App\Plugin\Riftbound\Game\Play\TargetRequirement} `#toutes-les-zones`, que le
         * recyclage de la task-156 lit déjà. Chaque carte rejoint la zone de SON propriétaire
         * ({@see \App\Plugin\Riftbound\Game\Action\PlaceInZone} `#le-proprietaire-et-jamais-le-controleur`).
         */
        public bool $originEveryOwner = false,
    ) {
    }

    /**
     * <a id="depuis-un-lot"></a>
     * **124 / 424 — la destination d'un « *Put 1 into your hand* » dont la carte se DÉSIGNE dans un
     * lot regardé** (`Stacked Deck`, ogn-183-298, task-136).
     *
     * Le nœud n'a ni `target` ni `fromAmong` — c'est ce que `read()` refuse sous
     * `place_in_zone:pool_selection` —, et ce qui l'autorise ici est le **contexte** : l'idiome qui
     * appelle a vérifié qu'un regard du même texte vient d'ouvrir un lot
     * ({@see RiftboundEffectCompiler} `#choisir-dans-un-lot`). La zone d'arrivée, elle, se lit par
     * le MÊME lecteur que partout.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    public static function readFromPool(array $node, string $effectId): CardPlacement
    {
        return new CardPlacement(self::destinationOf($node, $effectId));
    }

    /**
     * **La forme de ce nœud, ou `null` si ce n'est pas un changement de zone par instruction.**
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $node, ExecutableEffect $effect, string $effectId): ?self
    {
        // 124 — SEUL un `return` change de handler, et seulement avec une origine hors Board
        // (`#deux-verbes-un-geste`) : les trois autres effets qui consomment un `fromZone` — le
        // `play` de la 419.3, la défausse de la 422.1 et la révélation d'une main (424.3.a) —
        // gardent le leur, et leurs refus avec. Un `return` sans origine reste le *bounce* de la
        // task-53, et son `fromZone` de Battlefield garde le refus de la 73.
        $origin = $effect === ExecutableEffect::PlaceInZone || $effect === ExecutableEffect::Return
            ? self::originOf($node, $effectId)
            : null;

        if ($effect !== ExecutableEffect::PlaceInZone && $origin === null) {
            return null;
        }

        // 424.4.a / 436.1 — « *Look at the top 3. **Put 1 into your hand** and recycle the rest* »
        // (`Stacked Deck`, ogn-183-298) ne désigne RIEN : son nœud n'a ni `target` ni clause
        // `fromAmong`, donc rien ne dit que la carte vient du lot que le `predict` a fait regarder.
        // La composition de la 99 (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#reveler-une-main-un-regard`) lit une LIAISON ;
        // ici il n'y en a aucune, et en inventer une ferait prendre une carte que la carte ne nomme
        // pas. C'est le régime de `play:pool_selection` (task-88), sous son propre nom.
        if (($node['target'] ?? null) === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':pool_selection',
            );
        }

        // 124 — le dictionnaire donne un `amount` facultatif à `place_in_zone` (« *put 2 cards* »),
        // et aucune carte du corpus ne l'écrit : l'accepter ferait déplacer UNE carte en prétendant
        // avoir suivi la carte, la 355.15 rangeant UNE cible par rang. Refusé par son nom plutôt
        // qu'ignoré (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`).
        if (($node['amount'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':amount',
            );
        }

        return new self(
            self::destinationOf($node, $effectId),
            $origin,
            self::alsoOnBoard($node, $effectId, $origin),
            $origin === TargetZone::Trash && self::hasNoOwner($node['fromZone']),
        );
    }

    /**
     * **355.3 — scinde un « *top or bottom* » en DEUX branches**, ou rend le nœud inchangé.
     *
     * Le retour est un nœud `choice` SYNTHÉTIQUE que {@see RiftboundEffectCompiler::retainedMode()}
     * lit comme n'importe quel autre : les labels, le rang figé dans `ChainItem::$choices`, le
     * refus nommé si une branche ne compile pas et la 355.10.d.2 quand il n'en reste qu'une sont
     * gratuits (`#le-dessus-ou-le-dessous-est-un-mode`). Les branches portent `top` puis `bottom`,
     * donc elles ne se re-scindent jamais.
     *
     * **DEUX formes sont refusées par leur nom**, zéro occupant chacune au corpus : un effet qui
     * poserait la question **deux fois** (rien ne dirait si les deux cartes vont au même bout), et
     * un « *top or bottom* » niché sous un `choice` déjà écrit — la branche retenue prendrait la
     * place du nœud, donc les rangs dépendraient de deux réponses, ce que `choice:nested` refuse
     * déjà pour la même raison (`CompiledEffect` `#par-rang`).
     *
     * @throws EffectNotCompilable
     */
    public static function splitEnds(mixed $node): mixed
    {
        $ends = self::countBothEnds($node);

        if ($ends === 0) {
            return $node;
        }

        if ($ends > 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                'place_in_zone:position:several',
            );
        }

        if (is_array($node) && ($node['kind'] ?? null) === 'choice') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                'place_in_zone:position:in_mode',
            );
        }

        return [
            'kind' => 'choice',
            // Les deux branches du texte, dans l'ordre que la 108.2.a nomme : le dessus d'abord.
            'modes' => [self::withEnd($node, 'top'), self::withEnd($node, 'bottom')],
            'modeRestriction' => null,
        ];
    }

    /**
     * 108 — la zone d'arrivée que le nœud nomme.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function destinationOf(array $node, string $effectId): PlacementDestination
    {
        $to = $node['toZone'] ?? null;

        if (!is_array($to)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId . ':to:none');
        }

        $zoneId = is_string($to['zoneId'] ?? null) ? $to['zoneId'] : 'malformed';
        self::assertOwner($to, $effectId, 'to:' . $zoneId);

        // 127.1 — la 108.2 fait du Main Deck une zone ORDONNÉE, donc son `position` est la moitié
        // de la destination ({@see PlacementDestination} `#quatre-valeurs-et-pas-trois`).
        if ($zoneId === self::MAIN_DECK) {
            return match ($to['position'] ?? null) {
                'top' => PlacementDestination::DeckTop,
                'bottom' => PlacementDestination::DeckBottom,
                // `top_or_bottom` n'arrive ici que si le scindage n'a pas eu lieu — il est refusé
                // par son propre nom en amont, donc ce bras nomme une forme et jamais un oubli.
                default => throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    $effectId . ':to:main_deck:position:' . (is_string($to['position'] ?? null) ? $to['position'] : 'none'),
                ),
            };
        }

        return match ($zoneId) {
            'hand' => PlacementDestination::Hand,
            'trash' => PlacementDestination::Trash,
            // 108.3.c.1 (task-159) — `Hallowed Tomb`, la zone vérifiée vide à l'exécution.
            'champion_zone' => PlacementDestination::ChampionZone,
            default => throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':to:' . $zoneId,
            ),
        };
    }

    /**
     * 355.9.a — la zone hors Board d'où la carte est désignée, `null` quand le nœud n'en nomme
     * aucune.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function originOf(array $node, string $effectId): ?TargetZone
    {
        $from = $node['fromZone'] ?? null;

        if (!is_array($from)) {
            return null;
        }

        $zoneId = is_string($from['zoneId'] ?? null) ? $from['zoneId'] : 'malformed';
        $zone = TargetZone::tryFrom($zoneId);

        if ($zone === null) {
            // Un `battlefield` tombe ici, et c'est ce qui laisse le *bounce* de la 53 à
            // `assertOriginShape()` : celui-là refuse déjà `return:from:battlefield` par son nom.
            return null;
        }

        // 740.1.a — « *your trash* », « *your hand* » : la zone est celle du contrôleur, et aucune
        // carte du corpus n'en désigne une autre. Un rôle de plus serait une population que rien
        // n'a mesurée. 108.2.a (task-198) — « *from trashes* » : un Trash SANS propriétaire est
        // celui de chaque joueur (`#tous-les-trashes`) ; toute autre zone sans propriétaire garde
        // son refus.
        if ($zone !== TargetZone::Trash || !self::hasNoOwner($from)) {
            self::assertOwner($from, $effectId, 'from:' . $zoneId);
        }

        return $zone;
    }

    /**
     * 108.2.a — la clause de zone ne nomme AUCUN propriétaire (« *from trashes* »).
     *
     * @param array<string, mixed> $clause
     */
    private static function hasNoOwner(array $clause): bool
    {
        return ($clause['owner'] ?? null) === null;
    }

    /**
     * **108.3.e / 107.1.d — « *from your Champion Zone OR THE BOARD* »** (task-160, `Swift Scout`) :
     * la grammaire écrit la seconde origine en `alsoZoneIds`. Seul `board` derrière la Champion
     * Zone se lit — deux zones publiques d'où une unité peut partir vers la main ; toute autre union
     * est refusée par son nom plutôt qu'ignorée (une origine perdue offrirait moins que la carte en
     * se taisant).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function alsoOnBoard(array $node, string $effectId, ?TargetZone $origin): bool
    {
        $also = is_array($node['fromZone'] ?? null) ? ($node['fromZone']['alsoZoneIds'] ?? null) : null;

        if ($also === null || $also === []) {
            return false;
        }

        if ($also !== ['board'] || $origin !== TargetZone::ChampionZone) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':from:' . ($origin === null ? 'none' : $origin->value) . ':also:'
                    . implode('+', array_map(strval(...), (array) $also)),
            );
        }

        return true;
    }

    /**
     * **127.1 — la zone nommée appartient-elle à quelqu'un que ce moteur sait lire ?**
     *
     * Deux rôles passent, et ils désignent le **même** joueur au moment où l'instruction
     * s'exécute : `controller` (« *your hand* ») et `owner_of_binding` (« *their Main Deck* »,
     * `Keeper's Verdict`). Ce qui décide vraiment de la zone d'arrivée est le **PROPRIÉTAIRE de la
     * carte** et jamais ce rôle ({@see \App\Plugin\Riftbound\Game\Action\PlaceInZone}
     * `#le-proprietaire-et-jamais-le-controleur`) : la 127.1 en fait une propriété qu'aucun
     * changement de zone ne déplace, donc une carte ne va jamais dans la main ni le deck d'un
     * autre. Le rôle est **vérifié** plutôt que lu, pour que le jour où une carte en écrirait un
     * troisième la forme soit refusée au lieu d'être ignorée.
     *
     * @param array<string, mixed> $clause
     *
     * @throws EffectNotCompilable
     */
    private static function assertOwner(array $clause, string $effectId, string $where): void
    {
        $owner = is_array($clause['owner'] ?? null) ? $clause['owner'] : [];
        $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'none';

        if ($role === 'controller' || $role === 'owner_of_binding') {
            return;
        }

        throw new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedEffect,
            $effectId . ':' . $where . ':owner:' . $role,
        );
    }

    /** Combien de `position: top_or_bottom` cet arbre porte. */
    private static function countBothEnds(mixed $node): int
    {
        if (!is_array($node)) {
            return 0;
        }

        $found = (($node['toZone']['position'] ?? null) === self::BOTH_ENDS) ? 1 : 0;

        foreach ($node as $key => $value) {
            if ($key !== 'toZone' && is_array($value)) {
                $found += self::countBothEnds($value);
            }
        }

        return $found;
    }

    /** Le même arbre, avec l'unique `top_or_bottom` remplacé par le bout nommé. */
    private static function withEnd(mixed $node, string $end): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['toZone']['position'] ?? null) === self::BOTH_ENDS) {
            $node['toZone']['position'] = $end;

            return $node;
        }

        foreach ($node as $key => $value) {
            if ($key !== 'toZone' && is_array($value)) {
                $node[$key] = self::withEnd($value, $end);
            }
        }

        return $node;
    }
}
