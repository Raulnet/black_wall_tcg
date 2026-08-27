<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\GrantableKeyword;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;

/**
 * **828 — l'Empowered Ability, lue une seule fois pour tous ceux qui la consultent.**
 *
 * ```
 * 828.1.     Empowered is a keyword that denotes a Dependent Ability.
 * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
 *            this card gains '[Text]'."
 * 828.1.c.   As long as the source has the Empowered status, the Dependent Ability will be active.
 * 828.1.d.   If the Dependent Ability is a Triggered Ability whose condition is "When I become
 *            Empowered", it will be active and trigger when its source becomes Empowered.
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Pourquoi une classe à part, alors que le compilateur lit déjà les artefacts
 *
 * Parce que **trois** consommateurs posent la même question à la même forme, et que deux d'entre
 * eux ne peuvent pas passer par le compilateur :
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::fromAbilities()` | accepte la carte, ou refuse **par le nom** de ce que le `[Text]` demande |
 * | `RiftboundPrintedCharacteristics::empoweredGrants()` | rend les accords au `LayersResolver` et au `KeywordsResolver` |
 * | `RiftboundEffectCompiler::listenersIn()` / `compileAbility()` | déballe le déclenchement niché (828.1.d) |
 *
 * Le second **ne peut pas** appeler le compilateur : celui-ci dépend d'`UnitMight`, qu'implémente
 * `LayersResolver`, qui dépend de `PrintedCharacteristics` — le cycle se refermerait sur le
 * conteneur. Écrire la lecture deux fois est ce que `#jamais-deux-listes` refuse, donc elle vit
 * ici, sans aucune dépendance, et les trois l'appellent. C'est `AddAbility::stillInPool()`
 * `#encore-la` une troisième fois : **une** fonction, plusieurs lecteurs.
 *
 * <a id="ce-nest-pas-un-effectstep"></a>
 * ## Elle ne produit pas d'`EffectStep`, et c'est ce qui la distingue d'`abilityModifier()`
 *
 * Le compilateur sait déjà lire un nœud `modifier` — mais il en fait un **pas de résolution**, avec
 * sa cible (355.8), sa durée (477.3) et sa liaison (359.3.e.14). Rien de tout cela n'existe ici :
 * une passive n'est pas jouée, ne cible rien (828.1.b.1, « *this card gains* ») et n'a pas de durée
 * (363, elle s'applique tant que sa source est là). Les deux lectures ne se recouvrent donc pas —
 * elles portent sur le même **nœud** et répondent à deux questions différentes, et c'est
 * précisément pourquoi celle-ci refuse tout ce que l'autre accepte : une durée, une cible, une
 * liaison.
 *
 * <a id="la-828-1-d-na-aucun-producteur"></a>
 * ## ⚠️ La 828.1.d est écrite au règlement et **le corpus n'en porte aucune**
 *
 * Mesuré le 2026-08-27 sur les 1 180 artefacts : les **dix** écoutantes de `became_empowered`
 * (task-41, tranche 1) portent toutes leur déclenchement **à la racine** de `abilities[]` et
 * jamais sous un `[Empowered] >`. Les cartes l'écrivent ainsi — `Tail-Cloaked Matriarch`
 * (ven-104-166) imprime « *When I become [Empowered], …* » sur sa propre ligne, pas après le
 * chevron —, donc leur capacité est active **en permanence** et la 828.1.d n'a rien à excepter.
 *
 * Ce que la règle prévoyait est réel et ne se produit pas ici : elle existe parce qu'une Dependent
 * Ability n'est active *que* pendant l'Empowered, donc un déclenchement sur « *je le deviens* »
 * arriverait trop tard. Aucune carte du corpus ne pose ce cas, et l'écrire d'avance aurait été une
 * branche que rien n'atteint. **Les NEUF déclenchements nichés que le corpus porte** écoutent tous
 * autre chose (`conquered`, `move_completed`, `permanent_killed`, les désignations), et pour eux
 * la condition de la 828.1.c s'applique sans exception : `TriggerListener::$requiresEmpowered`.
 *
 * @see ContinuousGrant ce qu'elle rend
 * @see RiftboundEffectCompiler `#dependent-ability`
 */
final class EmpoweredAbility
{
    /** Le `conditionId` du vocabulaire fermé de `namedConditions` que la 441.1.a fonde. */
    public const CONDITION = 'is_empowered';

    /** 828.1.b.1 — « *this card* » : le seul sujet qu'une Dependent Ability puisse avoir. */
    private const SELF = 'self';

    /** 363 — une passive n'a pas de durée, elle a une condition. Toute autre est refusée. */
    private const PERMANENT = 'permanent';

    private const MIGHT = 'might';

    /**
     * **828.1.b.1 — cette capacité est-elle l'Empowered Ability de sa carte ?**
     *
     * Trois étages vérifiés, et le troisième compte autant que les deux autres : une condition
     * **nommée** `is_empowered`, portée par un nœud `static` (363), et dont le sujet est la
     * **source**. C'est la lecture d'`isNotEmpoweredCondition()` (827.1.c.1) sans la négation — le
     * mot-clef d'activation demande « *pas encore* », la Dependent Ability demande « *maintenant* »
     * — et les deux vérifient le sujet pour la même raison : accepter la condition sans lire son
     * `of` ferait honorer « *tant que CETTE AUTRE unité est Empowered* » comme une condition sur
     * soi, c'est-à-dire appliquer un bonus que rien n'a mesuré.
     *
     * **Mesuré** : les 44 Dependent Abilities du corpus portent toutes exactement ce sujet
     * (`determiner: self`, `reference.role: self`, aucun filtre, aucune zone).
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
     * **828.1.d — le déclenchement NICHÉ**, ou `null` si le `[Text]` n'en est pas un.
     *
     * Il est rendu **tel quel** pour que `assertTriggerable()` le lise comme n'importe quel autre :
     * un déclenchement sous un chevron n'a pas de règle d'écoute à lui, seulement une condition
     * d'activité de plus (828.1.c), et celle-ci vit sur le `TriggerListener` et non dans une
     * seconde façon de lire un `trigger`.
     *
     * **Il garde le RANG de sa capacité englobante**, et c'est ce qui évite un second système
     * d'adressage : un `static` ne porte qu'un `modifier`, donc « la capacité 2 de cette carte »
     * désigne sans ambiguïté le déclenchement qu'elle niche. Mesuré : les neuf du corpus sont
     * **directement** sous `modifier`, aucun dans une `sequence` — et une `sequence` qui en
     * contiendrait un est refusée par son nom, faute d'un rang à lui donner.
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

    /**
     * **Ce que le `[Text]` ACCORDE**, ou un refus qui nomme ce qu'il demanderait d'autre.
     *
     * <a id="les-formes"></a>
     * ## Les deux formes servies, et les onze qui ne le sont pas
     *
     * Mesuré sur les 44 Dependent Abilities du corpus, `[Text]` par `[Text]` :
     *
     * | Forme | Nœuds | Servie ? |
     * |---|---|---|
     * | `modifier` arithmétique, `might`, `self`, montant **constant** (477.3) | 15 | oui |
     * | `modifier` de couche Ability, `grant_keyword`, `self` (477.2) | 22 | selon la **famille** — `GrantableKeywords` décide |
     * | `triggered` (828.1.d) | 9 | oui, par `triggeredIn()` |
     * | `restrict_permission`, `stat_grant_amplifier`, `replacement`, `activated`, `cost_modifier` | 8 | non, chacune par son nom |
     * | un `modifier` sur `each` (« *Your units that are Empowered have +2 [M]* ») | 3 | non — `static:empowered:target:each` |
     *
     * **`[Deflect]` est refusé par sa famille et non par un nom écrit ici** : `GrantableKeywords`
     * ne le connaît pas, donc le refus est `unsupported_keyword: grant_keyword:deflect` comme
     * partout ailleurs, et il tombera avec le lecteur du surcoût de la 356.2.a.2 — jamais par une
     * seconde liste tenue ici.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<ContinuousGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function grantsIn(array $ability): array
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier)) {
            throw self::refuse('shape');
        }

        $steps = ($modifier['kind'] ?? null) === 'sequence'
            ? ($modifier['steps'] ?? null)
            : [$modifier];

        if (!is_array($steps) || $steps === []) {
            throw self::refuse('sequence:shape');
        }

        $grants = [];

        foreach ($steps as $step) {
            if (!is_array($step)) {
                throw self::refuse('shape');
            }

            $grants[] = self::grant($step);
        }

        return $grants;
    }

    /**
     * Un pas du `[Text]`, rendu à sa couche — ou refusé par ce qu'il demanderait (`#les-formes`).
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function grant(array $step): ContinuousGrant
    {
        $kind = $step['kind'] ?? null;

        if ($kind !== 'modifier') {
            // 828.1.b.1 — le `[Text]` peut être n'importe quelle capacité, et ce moteur n'en
            // applique que deux couches. Le motif porte la SORTE et jamais la carte, la stance des
            // onze lignes de `conditional:` de la task-35.
            throw self::refuse(is_string($kind) ? $kind : 'shape');
        }

        // 828.1.b.1 — « *this card gains* » : une passive ne cible pas, elle s'applique à sa
        // source. Un `each` demanderait de balayer le plateau à chaque lecture de Might, ce qui
        // est le chantier de la task-43 et non celui-ci.
        $target = $step['target'] ?? null;
        $determiner = is_array($target) ? ($target['determiner'] ?? null) : null;

        if ($determiner !== self::SELF) {
            throw self::refuse('target:' . (is_string($determiner) ? $determiner : 'none'));
        }

        // 363 — une passive s'applique tant que sa source est sur le Board. Une durée est donc une
        // forme que la règle ne prévoit pas ici, et l'ignorer ferait expirer à la 317.2.c un effet
        // que rien n'a posé.
        $duration = $step['duration'] ?? null;
        $durationKind = is_array($duration) ? ($duration['kind'] ?? null) : null;

        if ($durationKind !== self::PERMANENT || ($duration['condition'] ?? null) !== null) {
            throw self::refuse('duration:' . (is_string($durationKind) ? $durationKind : 'none'));
        }

        $layer = EffectLayer::tryFrom(is_string($step['layer'] ?? null) ? $step['layer'] : 'malformed')
            ?? throw self::refuse('layer:' . (is_string($step['layer'] ?? null) ? $step['layer'] : 'malformed'));

        $operation = ModifierOperation::tryFrom(is_string($step['operation'] ?? null) ? $step['operation'] : 'malformed')
            ?? throw self::refuse('operation:' . (is_string($step['operation'] ?? null) ? $step['operation'] : 'malformed'));

        return match ($layer) {
            EffectLayer::Ability => self::abilityGrant($step, $operation),
            EffectLayer::Arithmetic => self::arithmeticGrant($step, $operation),
        };
    }

    /**
     * **477.2 — « *I have [Assault 2]* »**, la couche Ability d'une passive.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function abilityGrant(array $step, ModifierOperation $operation): ContinuousGrant
    {
        if ($operation !== ModifierOperation::GrantKeyword) {
            throw self::refuse('operation:' . $operation->value);
        }

        $granted = is_string($step['grantedKeywordId'] ?? null) ? $step['grantedKeywordId'] : 'none';

        // La famille décide, comme partout (`GrantableKeyword` `#pas-de-predicat`), et le refus est
        // celui du reste du dépôt — un mot-clef qu'aucune famille n'applique se refuse sous son
        // propre nom et non sous celui de la passive qui l'accorde.
        $keyword = GrantableKeywords::tryFrom($granted)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedKeyword,
                'grant_keyword:' . $granted,
            );

        return new ContinuousGrant(EffectLayer::Ability, $operation, $keyword, self::grantedValue($step, $keyword));
    }

    /**
     * **477.3 — « *I have +1 [M]* »**, la couche Arithmetic d'une passive.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function arithmeticGrant(array $step, ModifierOperation $operation): ContinuousGrant
    {
        // 477.3.a nomme trois attributs et ce résolveur n'en lit qu'un — la même borne que
        // `arithmeticModifier()`, et le même motif nommé.
        if (($step['attribute'] ?? null) !== self::MIGHT) {
            throw self::refuse('attribute:' . (is_string($step['attribute'] ?? null) ? $step['attribute'] : 'none'));
        }

        if ($operation === ModifierOperation::GrantKeyword) {
            throw self::refuse('operation:' . $operation->value);
        }

        $amount = $step['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

            throw self::refuse('amount:' . (is_string($kind) ? $kind : 'none'));
        }

        // 477.3.e — le signe est porté par l'opération et jamais par le montant
        // (`ModifierOperation` `#pas-un-signe`), donc un montant négatif est une forme que rien ne
        // lit plutôt qu'une baisse déguisée.
        if ($amount['amount'] < 0) {
            throw self::refuse('amount:negative');
        }

        return new ContinuousGrant(EffectLayer::Arithmetic, $operation, null, $amount['amount']);
    }

    /**
     * **807.1.b.3** — le X du mot-clef accordé, ou 1 quand la carte l'omet, ou 0 s'il est redondant.
     *
     * C'est la même résolution d'implicite que `grantedKeywordValue()` fait pour un pas de
     * résolution, et elle est refaite ici plutôt que partagée pour la raison de
     * `#ce-nest-pas-un-effectstep` : là-bas elle accompagne une cible et une durée, ici il n'y en a
     * pas. Ce que les deux ont en commun est la **règle**, et c'est elle qui est citée des deux
     * côtés.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function grantedValue(array $step, GrantableKeyword $keyword): int
    {
        $amount = $step['amount'] ?? null;

        // 810.2 / 822.2 — une famille redondante n'a pas de X, donc un `amount` y est une forme que
        // rien ne lit. Mesuré : aucun des 15 `grant_keyword` nus du corpus n'en porte.
        if (!$keyword instanceof MightKeyword) {
            if ($amount !== null) {
                throw self::refuse('grant_keyword:' . $keyword->value . ':valued');
            }

            return 0;
        }

        if ($amount === null) {
            // 807.1.b.3 — « *If no value is given for X, X is 1.* »
            return 1;
        }

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

            throw self::refuse('grant_keyword:amount:' . (is_string($kind) ? $kind : 'none'));
        }

        if ($amount['amount'] < 0) {
            throw self::refuse('grant_keyword:amount:negative');
        }

        return $amount['amount'];
    }

    /**
     * Le refus d'une Dependent Ability — **`static:empowered:…`**, jamais `static` tout court.
     *
     * Le préfixe est ce qui garde le rapport lisible : `unsupported_ability: static` continue de
     * compter les 146 passives que la task-43 ouvrira, et les Dependent Abilities que ce moteur ne
     * sait pas appliquer se lisent à part, avec le travail que chacune demande.
     */
    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedAbility,
            'static:empowered:' . $detail,
        );
    }
}
