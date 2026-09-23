<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **812 — la TROISIÈME Dependent Ability du corpus, et la première dont le `[Text]` soit
 * exclusivement une capacité DÉCLENCHÉE.**
 *
 * ```
 * 812.1.    Legion is a Dependent Keyword.
 * 812.1.b.1 Legion is functionally short for "If you have played another card this turn, this card
 *           gains [Text]."
 * 812.1.c   As long as a card different than the one with the Legion ability has been Finalized by
 *           you on the same turn then the Dependent Ability is Active on the card with Legion.
 * 812.2     All instances of Legion on cards a player controls are satisfied by that player playing
 *           a single card.
 * 812.3     Legion, and whether or not a card has Legion, is a characteristic of the card and may
 *           be checked or referenced by other Game Effects.
 * ```
 *
 * <a id="la-forme-dempowered"></a>
 * ## La forme est celle d'`[Empowered]`, la CONDITION ne l'est pas
 *
 * `[Empowered]` (828), `[Level N]` (824) et `[Legion]` (812) sont **une** forme de grammaire — un
 * nœud `static` dont le `modifier` porte le `[Text]` — et `KeywordAbilityResolver` les range par le
 * même `buildDependentAbility()`. Ce qui les sépare est ce que la condition INTERROGE, et c'est ce
 * qui décide de qui la lit :
 *
 * | Mot-clef | Condition | Qui répond | Relue quand |
 * |---|---|---|---|
 * | `[Empowered]` (828.1.c) | un **statut de l'objet** | `CardInstance::isEmpowered()` | à chaque détection |
 * | `[Level N]` (824.1.b) | une **ressource du joueur** | `PlayerXpAtLeast` | à chaque calcul de couche |
 * | `[Legion]` (812.1.c) | un **fait du TOUR** | le registre du tour (383.1.b) | à chaque détection |
 *
 * **Rien n'est stocké**, comme pour les deux autres : la condition se relit à l'instant où la
 * capacité pourrait partir ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#la-812-1-c`),
 * donc aucun `ActiveEffect` n'est posé et **aucun schéma ne monte pour la condition**. Ce qui monte
 * le schéma est autre chose : l'item que la capacité pose se **marque** (812.3,
 * {@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword::Legion}).
 *
 * <a id="ou-la-condition-se-lit"></a>
 * ## La condition se lit au DÉTECTEUR, et c'est un ⚖️ tranché (task-111, n°1, option A)
 *
 * ```
 * 383.2.c.1. An ability is only able to trigger while it is active.
 * ```
 *
 * Une Dependent Ability inactive **n'a pas d'oreille** : ce que la 812.1.c garde n'est pas
 * l'événement mais l'existence de la capacité. Le contrôle vit donc sur le `TriggerListener`
 * (`#dependante`) et se pose là où celui d'`[Empowered]` se pose déjà — une seule ligne dans
 * {@see RiftboundTriggerDetector::matches()}.
 *
 * L'autre option — poser l'item sur la Chain et le RETIRER à la résolution (383.3.a.2) — aurait
 * fait apparaître puis disparaître un item pour une capacité que la 812.1.c ne déclare **pas**
 * Active, c'est-à-dire qui n'a jamais dû partir (383.2).
 *
 * <a id="un-text-qui-nest-pas-une-declenchee"></a>
 * ## Un `[Text]` qui n'est pas une déclenchée garde le refus qu'il a déjà
 *
 * La 812.1.b.1 dit « *[Text]* » sans le borner, et le corpus en porte **trois** hors déclenchée,
 * mesurés carte par carte : un modificateur de coût (`Noxus Hopeful`, ogn-012-298), une activée
 * (`Darius, Decimator`, ogn-254-298 — `static:action`) et un « *you may* » (`Undying Legion`,
 * unl-025-219 — `static:optional:alternate_cost:legion`). Les trois restent routés par
 * {@see PassiveAbility} et gardent le nom de leur FORME : chacun **dit le travail** que sa forme
 * demande, là où un `static:legion:{forme}` ne dirait que le mot-clef qui l'enveloppe. **Le
 * premier ENTRE depuis la task-144** — sa condition est lue au registre du tour
 * ({@see TurnHistoryConditionShape}), et la forme `cost_modifier` était déjà écrite. C'est l'ordre des refus de `PassiveAbility`
 * `#lordre-des-refus` appliqué à cette famille — la ligne la plus fine compte la carte.
 *
 * @see EmpoweredAbility        828 — la même forme, une condition d'objet
 * @see LevelAbility            824 — la même forme, une condition de joueur
 * @see TriggerListener         `#dependante` — ce que la condition garde
 */
final class LegionAbility
{
    /**
     * Le `conditionId` du vocabulaire fermé que la 812.1.c fonde, et que la grammaire écrit depuis
     * `KeywordAbilityResolver` (`legion` y dispatche sur la forme du trailer).
     */
    public const CONDITION = 'has_played_card_this_turn';

    /**
     * L'identifiant du mot-clef lui-même (800, le Keyword Glossary), lu là où la grammaire l'écrit
     * **hors** de l'enveloppe dépendante : `permissiveKeywordIds` d'une capacité ACTIVÉE
     * ({@see RiftboundEffectCompiler} `#un-legion-nest-pas-permissif`). La 812.1 en fait un
     * Dependent Keyword, donc l'y lire comme une permission offrirait la capacité sans sa condition.
     */
    public const KEYWORD = 'legion';

    /** 812.1.b.1 — « *this card gains* » : le seul sujet qu'une Dependent Ability puisse avoir. */
    private const SELF = 'self';

    /**
     * **812.1.b.1 — cette capacité est-elle la Legion Ability de sa carte ?**
     *
     * Trois étages, la lecture d'`EmpoweredAbility::isDependentAbility()` mot pour mot : un nœud
     * `static` (363), une condition **nommée** `has_played_card_this_turn`, et un sujet qui est la
     * source — accepter la condition sans lire son `of` ferait honorer « *tant que CET AUTRE joueur
     * a joué une carte* » comme une condition sur soi.
     *
     * Elle répond `true` même sur une forme que `triggeredIn()` ne rendra pas : c'est l'appelant qui
     * décide quoi faire du `[Text]`, et les trois formes hors déclenchée gardent leur route
     * (`#un-text-qui-nest-pas-une-declenchee`).
     *
     * @param array<string, mixed> $ability
     */
    public static function isDependentAbility(array $ability): bool
    {
        if (($ability['kind'] ?? null) !== 'static') {
            return false;
        }

        $condition = $ability['condition'] ?? null;

        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'named') {
            return false;
        }

        if (($condition['conditionId'] ?? null) !== self::CONDITION) {
            return false;
        }

        $of = $condition['of'] ?? null;

        return is_array($of) && ($of['determiner'] ?? null) === self::SELF;
    }

    /**
     * **Le déclenchement NICHÉ sous le `[Legion]`**, ou `null` quand le `[Text]` n'en est pas un.
     *
     * Il est rendu **tel quel** pour que `assertTriggerable()` le lise comme n'importe quel autre :
     * un déclenchement sous un chevron n'a pas de règle d'écoute à lui, seulement une condition
     * d'activité de plus (812.1.c), et celle-ci vit sur le `TriggerListener`.
     *
     * **Il garde le RANG de sa capacité englobante** — un `static` ne porte qu'un `modifier`, donc
     * « la capacité 0 de cette carte » désigne sans ambiguïté le déclenchement qu'elle niche, et
     * `PendingTrigger`/`ChainItem` n'ont pas un second système d'adressage à porter
     * (`EmpoweredAbility` `#triggeredIn`). Mesuré : les **huit** `[Legion]` déclenchés du corpus
     * portent leur déclenchement directement sous `modifier`, aucun dans une `sequence`.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>|null
     */
    public static function triggeredIn(array $ability): ?array
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier) || ($modifier['kind'] ?? null) !== 'triggered') {
            return null;
        }

        return $modifier;
    }
}
