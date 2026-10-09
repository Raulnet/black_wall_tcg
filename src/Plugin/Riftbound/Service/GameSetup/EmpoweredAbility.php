<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\CostModifier;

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
 * <a id="lenveloppe"></a>
 * ## L'enveloppe : un `[Text]` de toute nature, lu par le lecteur de SA nature
 *
 * La 828.1.b.1 autorise n'importe quel `[Text]` (« *this card gains '[Text]'* »), et le modèle est
 * celui du Level (`LevelAbility` `#ce-qui-nentre-pas`) : la condition de la 828.1.c ne réécrit pas la
 * capacité, elle se pose DESSUS, et chaque nature garde son lecteur — un accord continu (`grantsIn()`),
 * un déclenchement niché (`triggeredIn()`), une remise ou un surcoût (`costModifiersIn()`, task-195 :
 * la condition `is_empowered` sur la source est celle que `CostModifierShape` lit déjà au nom de la
 * 131.4, donc la remise est relue à chaque calcul). Les natures qu'aucun lecteur ne sert encore — un
 * `replacement`, une `activated`, une population (`each`), un `restrict_permission` — refusent par
 * leur sorte (`static:empowered:{kind}`), chacune avec le travail qu'elle demande.
 *
 * @see ContinuousGrant ce qu'elle rend
 * @see RiftboundEffectCompiler `#dependent-ability`
 */
final class EmpoweredAbility
{
    /** Le `conditionId` du vocabulaire fermé de `namedConditions` que la 441.1.a fonde. */
    public const CONDITION = 'is_empowered';

    /**
     * Le préfixe de refus de cette famille (`ContinuousGrantShape` `#le-prefixe`) —
     * **`static:empowered:…`**, jamais `static` tout court : `unsupported_ability: static` compte
     * les passives de la 363, et les Dependent Abilities que ce moteur ne sait pas appliquer se
     * lisent à part, avec le travail que chacune demande.
     */
    private const PREFIX = 'static:empowered:';

    /** 828.1.b.1 — « *this card* » : le seul sujet qu'une Dependent Ability puisse avoir. */
    private const SELF = 'self';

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
     * <a id="une-activee-sous-lenveloppe"></a>
     * **828.1.b.1 / 828.1.c — une capacité ACTIVÉE sous l'enveloppe** (`Defender of Tomorrow`, task-200),
     * ou `null` si le `[Text]` n'en est pas une.
     *
     * « *[Empowered][>] [1], [E]: Ready 2 gear.* » : la carte GAGNE une activée tant qu'elle est
     * Empowered (828.1.b.1), et elle n'existe pas autrement (828.1.c) — l'offre ne la propose donc
     * que sur une source Empowered (`RiftboundActivations::activationsOf()`), et rien ne la grise.
     * Comme le déclenchement niché, elle garde le RANG de sa capacité englobante : c'est l'adresse
     * que l'item de Chain porte (`RiftboundEffectCompiler::compileAt()`).
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>|null
     */
    public static function activatedIn(array $ability): ?array
    {
        if (!self::isDependentAbility($ability)) {
            return null;
        }

        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'activated' ? $modifier : null;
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
     * **828.1.b.1 / 356.4 — la REMISE (ou le surcoût) que le `[Text]` écrit** (`#lenveloppe`), sous la
     * condition de la 828.1.c, ou un refus préfixé `static:empowered:` qui garde le détail du lecteur
     * de coût.
     *
     * « *[Empowered][>] Your spells cost [1][A] less, to a minimum of [1]* » (`Applied Researchers`) :
     * la condition de la capacité est `is_empowered` sur la source, que `CostModifierShape` lit comme
     * toute condition de passive de coût (131.4, `SourceConditionShape`) et que `CostResolver` relit à
     * chaque calcul sur la source — un objet qui perd l'Empowered (442) perd la remise sans qu'aucun
     * chemin n'ait à la retirer. Le plancher de la 356.4.e est celui de CETTE remise (`minimumEnergy`).
     *
     * @param array<string, mixed> $ability
     *
     * @return list<CostModifier>
     *
     * @throws EffectNotCompilable
     */
    public static function costModifiersIn(array $ability, PrintedCharacteristics $printed): array
    {
        try {
            return CostModifierShape::modifiersIn($ability, $printed);
        } catch (EffectNotCompilable $refusal) {
            throw new EffectNotCompilable(
                $refusal->refusal,
                self::PREFIX.ltrim(substr($refusal->detail, \strlen(CostModifierShape::PREFIX)), ':'),
            );
        }
    }

    /**
     * <a id="une-population-sous-lenveloppe"></a>
     * **828.1.b.1 + 363 — le `[Text]` vise-t-il une POPULATION ?** (task-199, `Aurok General` : « *[Empowered][>]
     * Your units that are [Empowered] have +2 [M] (including me)* »)
     *
     * La 828.1.b.1 fait gagner un `[Text]` à la carte, et ce `[Text]`-là est une passive de la 363 qui touche
     * d'AUTRES objets : « *this card gains* » porte sur la capacité, pas sur ses cibles. Elle se lit donc par le
     * lecteur de la passive amie (`PassiveAbility::friendlyGrantsIn()`), la condition de la 828.1.c étant
     * celle que la capacité porte déjà (`is_empowered` sur la source, lue en `SubjectHasState` et relue à
     * chaque calcul) — le chemin de `LevelAbility::targetsAPopulation()` mot pour mot, sous l'autre Dependent
     * Ability. Un `[Text]` qui vise `self` garde `grantsIn()`.
     *
     * @param array<string, mixed> $ability
     */
    public static function targetsAPopulation(array $ability): bool
    {
        if (!self::isDependentAbility($ability)) {
            return false;
        }

        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier) || ($modifier['kind'] ?? null) !== 'modifier') {
            return false;
        }

        $target = $modifier['target'] ?? null;

        return is_array($target) && ($target['determiner'] ?? null) === 'each';
    }

    /**
     * <a id="deux-populations-sous-lenveloppe"></a>
     * **828.1.b.1 + 363 / 369.1 — le `[Text]` ne parle-t-il QUE d'objets qui ne sont pas la source ?** (task-207,
     * `Mel, Newly Awakened` : « *[Empowered][>] Your spells and abilities can't be countered. If a spell or ability
     * you control would give -[M] to a unit it chooses, it gives an additional -1 [M].* »)
     *
     * Chaque pas est soit une RESTRICTION de population (`restrict_permission` sur `each` — lue par la passive qui
     * interdit, {@see PassiveAbility::restrictionsIn()}), soit un AMPLIFICATEUR de -[M] ({@see
     * MightReductionAmplifierShape}). La 828.1.b.1 fait gagner le `[Text]` à la carte et ces deux phrases-là
     * portent sur d'autres objets — le chemin de `#une-population-sous-lenveloppe`, sous les deux lecteurs qui
     * manquaient. Un seul pas d'une autre nature et la capacité garde son lecteur (`grantsIn()`) et son refus.
     *
     * @param array<string, mixed> $ability
     */
    public static function readsPopulations(array $ability): bool
    {
        if (!self::isDependentAbility($ability)) {
            return false;
        }

        $steps = self::stepsOf($ability);

        foreach ($steps as $step) {
            $isRestriction = ($step['kind'] ?? null) === 'modifier'
                && ($step['operation'] ?? null) === 'restrict_permission'
                && (($step['target'] ?? null)['determiner'] ?? null) === 'each';

            if (!$isRestriction && !MightReductionAmplifierShape::reads($step)) {
                return false;
            }
        }

        return $steps !== [];
    }

    /**
     * `#deux-populations-sous-lenveloppe` — les restrictions, sous la condition de la 828.1.c que la capacité
     * porte déjà (`is_empowered` sur la source, relue à chaque question).
     *
     * @param array<string, mixed> $ability
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\PassiveRestriction>
     *
     * @throws EffectNotCompilable
     */
    public static function restrictionsIn(array $ability, PrintedCharacteristics $printed): array
    {
        $restrictions = [];

        foreach (self::stepsOf($ability) as $step) {
            if (MightReductionAmplifierShape::reads($step)) {
                continue;
            }

            try {
                $restrictions = [...$restrictions, ...PassiveAbility::restrictionsIn(
                    ['kind' => 'static', 'condition' => $ability['condition'] ?? null, 'modifier' => $step],
                    $printed,
                )];
            } catch (EffectNotCompilable $refusal) {
                throw new EffectNotCompilable(
                    $refusal->refusal,
                    self::PREFIX.ltrim(substr($refusal->detail, \strlen(PassiveAbility::PREFIX)), ':'),
                );
            }
        }

        return $restrictions;
    }

    /**
     * `#deux-populations-sous-lenveloppe` — les amplificateurs, actifs sous le statut (828.1.c).
     *
     * @param array<string, mixed> $ability
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\MightReductionAmplifier>
     *
     * @throws EffectNotCompilable
     */
    public static function amplifiersIn(array $ability): array
    {
        $amplifiers = [];

        foreach (self::stepsOf($ability) as $step) {
            if (MightReductionAmplifierShape::reads($step)) {
                $amplifiers[] = MightReductionAmplifierShape::read($step, self::PREFIX, requiresEmpowered: true);
            }
        }

        return $amplifiers;
    }

    /**
     * Les pas du `[Text]` : ceux d'une `sequence`, ou le `modifier` seul.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<array<string, mixed>>
     */
    private static function stepsOf(array $ability): array
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $steps = ($modifier['kind'] ?? null) === 'sequence'
            ? (is_array($modifier['steps'] ?? null) ? $modifier['steps'] : [])
            : [$modifier];

        return array_values(array_filter($steps, is_array(...)));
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
     * | `restrict_permission`, `stat_grant_amplifier`, `replacement`, `activated`, `cost_modifier` | 8 | chacune par son lecteur — les deux premiers par `#deux-populations-sous-lenveloppe` (task-207) |
     * | un `modifier` sur `each` (« *Your units that are Empowered have +2 [M]* ») | 3 | par la passive amie (`#une-population-sous-lenveloppe`, task-199) |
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
        $grants = [];

        foreach (ContinuousGrantShape::stepsOf($ability['modifier'] ?? null, self::PREFIX) as $step) {
            ContinuousGrantShape::assertIsModifier($step, self::PREFIX);

            // 828.1.b.1 — « *this card gains* » : une Dependent Ability ne cible pas, elle
            // s'applique à sa source. Un `each` demanderait de balayer le plateau à chaque lecture
            // de Might — ce que la task-43 tranche 2 a écrit pour la 363, sous une AUTRE règle : la
            // 828.1.b.1 dit « this card » et rien d'autre, donc l'y admettre ici serait appliquer
            // à des objets qu'aucune phrase ne nomme.
            $target = $step['target'] ?? null;
            $determiner = is_array($target) ? ($target['determiner'] ?? null) : null;

            if ($determiner !== self::SELF) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedAbility,
                    self::PREFIX.'target:'.(is_string($determiner) ? $determiner : 'none'),
                );
            }

            $grants[] = ContinuousGrantShape::grantOf($step, self::PREFIX);
        }

        return $grants;
    }
}
