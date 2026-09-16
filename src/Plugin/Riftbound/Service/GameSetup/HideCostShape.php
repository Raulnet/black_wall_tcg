<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **« *You may pay [1] to hide a card with [Hidden] instead of [A]* »** (421.2.a, 356.1) — le coût
 * qu'une carte du Board écrit **à la place** de celui que la 811.1.b donne au Hide.
 *
 * ```
 * 421.2.a.   The Hidden keyword allows a player to pay a cost to Hide a card any time they have a
 *            Hidden card in their hand or Champion Zone and meet the prerequisites.
 * 811.1.b.   … you may pay [A] to hide this facedown at a battlefield you control …
 * 002.       (Card text supersedes rules text.)
 * 135.2.e.5. [A] — Power of any Domain.
 * ```
 *
 * <a id="un-cout-alternatif-et-pas-une-remise"></a>
 * ## C'est un coût ALTERNATIF, et la forme le prouve
 *
 * « *instead of [A]* » change **deux** composantes en sens opposés : l'Energy monte de zéro à un,
 * le Power universel tombe de un à zéro. Un {@see \App\Plugin\Riftbound\Game\Play\CostModifier}
 * porte **une** direction (356.3 **ou** 356.4) et ne saurait donc pas l'écrire sans être posé deux
 * fois, dont une en surcoût — ce qu'aucune carte ne dit. C'est la forme du `[Flow]` (829.1.c.1,
 * « *le coût du Flow REMPLACE l'imprimé* »), et c'est la 002 qui l'autorise : le texte de carte
 * supplante le texte de règle.
 *
 * <a id="rien-nest-stocke"></a>
 * **Rien n'est stocké** : le coût se relit de l'artefact à chaque question (131.4, la stance de
 * `CostModifier` `#derive-jamais-stocke`), donc une `Swift Scout` qui meurt entre l'offre et le
 * geste fait **remonter** le prix au `[A]` de la règle. **Aucun schéma ne monte.**
 *
 * <a id="le-filtre-est-lu"></a>
 * ## Le filtre `[Hidden]` est LU, et il n'ajoute rien
 *
 * Le nœud décrit « *a card **with [Hidden]*** », c'est-à-dire exactement la population que la
 * 421.2.a rend cachable — la seule que l'offre énumère. Le lire est donc une **vérification** et
 * jamais un critère de plus : un filtre qui dirait autre chose (un type, un tag) décrirait une
 * population que ce lecteur ne sait pas restreindre, et il est refusé par son nom.
 *
 * <a id="une-seule-source"></a>
 * **UNE seule carte du corpus l'écrit**, en trois impressions (`ogn-263-298`, `ogn-263-307`,
 * `ogn-263-307-star`), et le lecteur ne s'en sert pas pour se borner : deux sources qui écriraient
 * deux coûts différents lèveraient (`#deux-sources-levent`), parce que la 370.2 et l'ordre de la
 * 476 feraient choisir le contrôleur et qu'aucun site ne pose cette question.
 */
final class HideCostShape
{
    /** Le préfixe de refus de cette famille. */
    public const PREFIX = 'static:hide_cost:';

    /** 811 — le mot-clef que le filtre du nœud doit nommer, et le seul. */
    private const HIDDEN = 'hidden';

    /**
     * Cette capacité écrit-elle le coût d'un Hide ? — sinon, l'appelant garde sa route habituelle.
     *
     * Elle ne LÈVE pas, la stance d'{@see OptionalPlayShape::isOptionalPlay()} : « ce lecteur a-t-il
     * quelque chose à dire » et « la forme est-elle lisible » sont deux questions.
     *
     * @param array<string, mixed> $ability
     */
    public static function isHideCost(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier) || ($modifier['kind'] ?? null) !== 'cost_gated') {
            return false;
        }

        $then = is_array($modifier['then'] ?? null) ? $modifier['then'] : [];

        return ($then['kind'] ?? null) === 'action' && ($then['effectId'] ?? null) === 'hide';
    }

    /**
     * **Le coût que cette carte écrit à la place du `[A]`**, ou un refus qui nomme le chantier.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function costIn(array $ability): CardCost
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        if (($modifier['optional'] ?? null) !== true) {
            // 002 — « *You **may** pay* ». Un coût imposé remplacerait le `[A]` sans laisser le
            // choix, ce que la carte n'écrit pas. Zéro occupant.
            throw self::refuse('not_optional');
        }

        // 363 — un « *While …* » conditionnerait le remplacement, et rien ne relit une condition
        // au site du coût d'un Hide. Zéro occupant.
        if (($ability['condition'] ?? null) !== null) {
            $id = is_array($ability['condition']) ? ($ability['condition']['conditionId'] ?? null) : null;

            throw self::refuse('condition:'.(is_string($id) ? $id : 'shape'));
        }

        self::assertTargetsAHiddenCard(is_array($modifier['then'] ?? null) ? $modifier['then'] : []);

        return self::resourceCost(is_array($modifier['cost'] ?? null) ? $modifier['cost'] : []);
    }

    /**
     * 421.2.a — « *a card **with [Hidden]*** », la population que l'offre énumère déjà
     * (`#le-filtre-est-lu`).
     *
     * @param array<string, mixed> $then
     *
     * @throws EffectNotCompilable
     */
    private static function assertTargetsAHiddenCard(array $then): void
    {
        $target = is_array($then['target'] ?? null) ? $then['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (($filter['hasKeywordIds'] ?? null) !== [self::HIDDEN]) {
            throw self::refuse('target:keyword');
        }

        foreach (['cardTypeIds', 'tags', 'lacksTags', 'namedConditions', 'statComparisons'] as $field) {
            $value = $filter[$field] ?? null;

            if ($value !== null && $value !== []) {
                // Un critère de plus décrirait une population que ce lecteur ne sait pas
                // restreindre — l'ignorer remiserait un Hide que la carte n'autorise pas.
                throw self::refuse('target:filter:'.$field);
            }
        }

        foreach (['controller', 'excludes', 'hasNamedTag', 'zone'] as $field) {
            if (($filter[$field] ?? $target[$field] ?? null) !== null) {
                throw self::refuse('target:filter:'.$field);
            }
        }
    }

    /**
     * **357.1 — l'Energy et le Power, et rien d'autre.**
     *
     * Un coût NON STANDARD (357.2) est refusé par son nom : ce que le Hide paie est retiré d'un
     * Rune Pool (444.1), et rien de son chemin ne sait épuiser une source ni recycler une carte.
     * Zéro occupant — le seul nœud du corpus écrit `{resource: energy, amount: 1}`.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private static function resourceCost(array $cost): CardCost
    {
        if (($cost['kind'] ?? null) !== 'resource') {
            throw self::refuse('cost:'.(is_string($cost['kind'] ?? null) ? $cost['kind'] : 'shape'));
        }

        $amount = $cost['amount'] ?? null;

        if (!is_int($amount) || $amount < 0) {
            throw self::refuse('cost:amount');
        }

        $resource = $cost['resource'] ?? null;
        $domain = $cost['domain'] ?? null;

        if ($resource === 'energy') {
            if ($domain !== null) {
                // 163.1 — l'Energy n'a pas de domaine. Un domaine écrit ici serait une donnée que
                // personne ne sait dépenser.
                throw self::refuse('cost:energy:domain');
            }

            return new CardCost($amount, 0);
        }

        if ($resource === 'power') {
            // 135.2.e.5 — un Power SANS domaine est un `[A]` (la lecture de la task-63), donc il
            // remplace le `[A]` de la règle par lui-même : lisible, et zéro occupant.
            if ($domain === null) {
                return new CardCost(0, 0, [], $amount);
            }

            if (!is_string($domain) || $domain === '') {
                throw self::refuse('cost:power_domain_empty');
            }

            return new CardCost(0, $amount, [$domain]);
        }

        throw self::refuse('cost:resource:'.(is_string($resource) ? $resource : 'none'));
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.$detail);
    }
}
