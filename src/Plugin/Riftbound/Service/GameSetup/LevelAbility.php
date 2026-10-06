<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\LevelGrant;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **824 — la Level Ability, lue une seule fois pour tous ceux qui la consultent.**
 *
 * ```
 * 824.1.     Level is a Dependent Keyword.
 * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
 * 824.1.b.2. The [Text] here is the Dependent Ability.
 * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be
 *            Active on the card with Level.
 * 824.1.c.1. If the controller of the card with Level changes, then the Dependent Ability will be
 *            rendered Active or Inactive based on the new controller's XP.
 * ```
 *
 * <a id="la-seconde-dependent-ability"></a>
 * ## La SECONDE Dependent Ability de ce moteur, et elle suit `EmpoweredAbility` mot pour mot
 *
 * La 828 et la 824 écrivent la **même** phrase à un mot près — « *While I have the Empowered
 * status, this card gains "[Text]"* » contre « *While you have [N] or more XP, this card gains
 * "[Text]"* ». Ce qui change est la **condition** (un statut de l'objet contre une ressource du
 * joueur) ; tout le reste est identique, donc cette classe reprend la forme d'`EmpoweredAbility` :
 * une question de routage qui ne lève jamais (`isDependentAbility()`), un lecteur de `[Text]` qui
 * refuse par son nom (`grantsIn()`), et **aucune dépendance** — trois consommateurs l'appellent,
 * dont deux ne peuvent pas passer par le compilateur (`EmpoweredAbility` `#un-seul-lecteur`).
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertStaticAbility()` | accepte la carte, ou refuse **par le nom** de ce que le `[Text]` demande |
 * | `RiftboundPrintedCharacteristics::levelGrants()` | rend les accords au `LayersResolver` et au `KeywordsResolver` |
 *
 * <a id="ce-qui-la-distingue"></a>
 * ## Ce qu'elle rend porte SA CONDITION, là où `EmpoweredAbility` n'en rend aucune
 *
 * La 828.1.c se lit sur l'objet (`CardInstance::isEmpowered()`), donc le résolveur la vérifie
 * **lui-même** avant d'appeler et l'accord voyage nu. La 824.1.c se lit sur le **joueur**, avec un
 * seuil **écrit sur la carte** : deux nœuds d'une même carte n'ont pas le même N (`Master Yi,
 * Tempered` porte 6 et 11), donc la condition est une propriété de **chaque accord** et pas de la
 * carte. `LevelGrant` l'enveloppe pour cette seule raison.
 *
 * <a id="deux-niveaux-sont-deux-noeuds"></a>
 * ## Deux niveaux sur une même carte sont deux nœuds INDÉPENDANTS, jamais « le plus haut »
 *
 * `Master Yi, Unstoppable` porte 3/6/11/16 et `Concentrate` 6/11. Chacun est vrai ou faux seul, et
 * la grammaire **désucre en bandes disjointes** quand les niveaux se remplacent (`xp >= 3 et
 * xp < 6`) : c'est elle qui décide s'ils s'empilent, pas ce lecteur. Prendre « le plus haut »
 * ici écraserait une décision que l'artefact a déjà prise.
 *
 * <a id="ce-qui-nentre-pas"></a>
 * ## Ce que le `[Text]` peut être, et ce qui est refusé — mesuré sur les 19 cartes du corpus
 *
 * | Forme du `[Text]` | Servie ? |
 * |---|---|
 * | `modifier` arithmétique, `might`, `self`, montant **constant** (477.3) | oui |
 * | `modifier` de couche Ability, `grant_keyword`, `self` (477.2) | selon la **famille** — `GrantableKeywords` décide |
 * | `modifier` sur `each` (« *Your units have +1 [M]* », `Wuju Master`) | oui depuis la task-186 — `#une-population-sous-un-niveau` |
 * | une INSTRUCTION sur un SORT (`Combat Experience`, `Skyward Strike`) | oui depuis la task-180 — `#un-sort-lit-son-niveau` |
 * | `triggered` (`Wuju Apprentice`) | oui depuis la task-180 — `#une-declenchee-sous-un-niveau` |
 * | `activated` qui n'ajoute que des ressources (`Honeyfruit`) | oui depuis la task-180 — `RiftboundActivatedAdds` `#un-add-de-niveau` |
 * | `replacement`, toute autre `activated`, `restrict_permission` | non, chacune par sa SORTE (`static:level:{kind}`) |
 *
 * **Une capacité GAGNÉE sous condition est un mécanisme à part**, et c'est ce que le hors-périmètre
 * de la task-64 nomme : la 824.1.b.2 autorise n'importe quel `[Text]`, mais un `replacement` ou un
 * `activated` qui n'existe qu'au-dessus d'un seuil demanderait que l'offre et les écoutes se
 * réévaluent à chaque changement d'XP — ce qu'aucun de leurs producteurs ne sait faire.
 *
 * @see EmpoweredAbility     828 — l'autre Dependent Ability, conditionnée à un statut
 * @see ContinuousGrantShape ce que les deux partagent : la forme du nœud
 * @see XpConditionShape     la condition, partagée avec la passive de coût
 * @see LevelGrant           ce qu'elle rend
 */
final class LevelAbility
{
    /**
     * Le préfixe de refus de cette famille (`ContinuousGrantShape` `#le-prefixe`) —
     * **`static:level:…`**, jamais `static` tout court : `unsupported_ability: static` compte les
     * passives de la 363, et un niveau que ce moteur ne sait pas appliquer se lit à part, avec le
     * travail qu'il demande.
     */
    public const PREFIX = 'static:level:';

    /** 824.1.b.1 — « *this card gains* » : le seul sujet qu'une Dependent Ability puisse avoir. */
    private const SELF = 'self';

    /**
     * **824.1.b.1 — cette capacité est-elle la Level Ability de sa carte ?**
     *
     * Deux étages : un nœud `static` (363), et une condition qui **lit l'XP** — la signature que
     * le désucrage laisse (`XpConditionShape` `#la-grammaire-a-desucre`), zéro artefact ne portant
     * `keywordId: level`.
     *
     * Elle répond `true` même sur une forme que `grantsIn()` refusera ensuite, la stance
     * d'`EmpoweredAbility::isDependentAbility()` : c'est ce qui garantit qu'un Level se compte sous
     * `static:level:*` et non sous la passive amie, où personne ne le chercherait.
     *
     * @param array<string, mixed> $ability
     */
    public static function isDependentAbility(array $ability): bool
    {
        return ($ability['kind'] ?? null) === 'static'
            && XpConditionShape::isXpCondition($ability['condition'] ?? null);
    }

    /**
     * **Ce que le `[Text]` accorde, et sous quel seuil**, ou un refus qui nomme ce qu'il
     * demanderait d'autre.
     *
     * La condition est lue **une fois** et partagée par tous les pas d'une `sequence` : la 824.1.b
     * fait de « *Starting from the Keyword to the end of the clause* » **une** Level Ability, donc
     * ses deux moitiés (« *+1 [M] and [Deflect]* ») s'activent et s'éteignent ensemble.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<LevelGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function grantsIn(array $ability): array
    {
        $condition = XpConditionShape::predicateFor($ability['condition'] ?? null, self::PREFIX.'condition:');
        $grants = [];

        foreach (ContinuousGrantShape::stepsOf($ability['modifier'] ?? null, self::PREFIX) as $step) {
            ContinuousGrantShape::assertIsModifier($step, self::PREFIX);

            // 824.1.b.1 — « *this card gains* », mot pour mot la 828.1.b.1. Un `each` est une
            // passive AMIE, lue par `friendlyGrantsIn()` (`#une-population-sous-un-niveau`) : les
            // appelants l'aiguillent avant d'arriver ici, et toute autre portée garde son refus.
            $target = $step['target'] ?? null;
            $determiner = is_array($target) ? ($target['determiner'] ?? null) : null;

            if ($determiner !== self::SELF) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedAbility,
                    self::PREFIX.'target:'.(is_string($determiner) ? $determiner : 'none'),
                );
            }

            $grants[] = new LevelGrant($condition, ContinuousGrantShape::grantOf($step, self::PREFIX));
        }

        return $grants;
    }

    /**
     * <a id="une-population-sous-un-niveau"></a>
     * **824.1.b.1 + 363 — le `[Text]` est une passive qui vise une POPULATION amie** (`Wuju Master`,
     * task-186 : « *[Level 6][>] Your units have +1 [M]* »), et non sa source.
     *
     * La 824.1.b.1 fait gagner le `[Text]` à la carte ; ce `[Text]` est ici « *Your units have* » —
     * une passive amie (363, 740.1.a) que `PassiveAbility` lit déjà. Elle est donc lue par CE
     * lecteur, la condition d'XP retirée, puis remise sur chaque accord ({@see FriendlyGrant}
     * `#sous-un-niveau`) : aucune seconde lecture de la population, aucun état stocké.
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

        $determiner = is_array($modifier['target'] ?? null) ? ($modifier['target']['determiner'] ?? null) : null;

        return $determiner === self::EACH;
    }

    /**
     * Les accords de la population amie de ce `[Level N]` (`#une-population-sous-un-niveau`), chacun
     * sous le seuil ; un accord qui portait déjà sa propre condition refuse par son nom (deux
     * conditions à composer, zéro occupant).
     *
     * @param array<string, mixed> $ability
     *
     * @return list<FriendlyGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function friendlyGrantsIn(array $ability, PrintedCharacteristics $printed): array
    {
        $condition = self::conditionOf($ability);
        $unconditioned = $ability;
        $unconditioned['condition'] = null;
        $grants = [];

        try {
            $friendly = PassiveAbility::friendlyGrantsIn($unconditioned, $printed);
        } catch (EffectNotCompilable $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                self::PREFIX.substr($refusal->detail, \strlen(PassiveAbility::PREFIX)),
            );
        }

        foreach ($friendly as $grant) {
            if ($grant->condition !== null || $grant->whileSourceMighty) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.'condition:doubled');
            }

            $grants[] = $grant->underCondition($condition);
        }

        return $grants;
    }

    /** « *Your units* » — le déterminant d'une population (`#une-population-sous-un-niveau`). */
    private const EACH = 'each';

    /**
     * <a id="un-niveau-qui-interdit"></a>
     * **824 + 054.1 — ce que le `[Level N]` de cette carte RETIRE**, et le miroir exact de
     * `grantsIn()` sur l'autre question.
     *
     * `Master Yi, Unstoppable` (unl-059-219, et son alternate `059a`) écrit « *[Level 16] I can't
     * be chosen by enemy spells and abilities* » : un droit retiré (757) sous un seuil d'XP. Les
     * deux lectures se croisaient jusqu'ici sans se rencontrer — l'aiguillage du compilateur
     * demande `LevelAbility::isDependentAbility()` **avant** `PassiveAbility::isRestriction()`, et
     * cette classe ne connaissait que des accords : la carte se refusait sous
     * `static:level:operation:restrict_permission`.
     *
     * **Rien n'est stocké, comme pour un accord de niveau** (`LevelGrant` `#derive-jamais-stocke`) :
     * la condition d'XP est relue à chaque question par {@see PermissionRestrictions}, donc l'XP
     * peut baisser (730.2) ou la carte changer de contrôleur (824.1.c.1) sans qu'aucun chemin
     * n'ait à retirer quoi que ce soit.
     *
     * **La forme est lue par `PassiveAbility` et jamais recopiée** (`#sous-une-condition-donnee`) ;
     * seul le **nom** du refus est re-préfixé, pour qu'un chantier de niveau se compte sous
     * `static:level:*` comme les six autres.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveRestriction>
     *
     * @throws EffectNotCompilable
     */
    public static function restrictionsIn(array $ability): array
    {
        $condition = XpConditionShape::predicateFor($ability['condition'] ?? null, self::PREFIX.'condition:');

        try {
            return PassiveAbility::restrictionsUnder($ability, $condition);
        } catch (EffectNotCompilable $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                self::PREFIX.substr($refusal->detail, \strlen(PassiveAbility::PREFIX)),
            );
        }
    }

    /**
     * <a id="le-seuil"></a>
     * **824.1.c — le seuil de CETTE Level Ability**, lu par le lecteur partagé (`XpConditionShape`).
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function conditionOf(array $ability): BoardPredicate
    {
        return XpConditionShape::predicateFor($ability['condition'] ?? null, self::PREFIX.'condition:');
    }

    /**
     * <a id="une-declenchee-sous-un-niveau"></a>
     * **824.1.b.1 / 383.2.c.1 — le déclenchement NICHÉ sous le `[Level N]`**, ou `null` quand le
     * `[Text]` n'en est pas un (`Wuju Apprentice`, unl-040-219, « *[Level 6][>] When you play me,
     * draw 1* »).
     *
     * La forme de `LegionAbility::triggeredIn()` mot pour mot : la Dependent Ability inactive n'a pas
     * d'oreille (383.2.c.1), donc le seuil se pose sur le `TriggerListener` comme sa condition
     * (`#la-condition`) — lu par le détecteur à l'instant du fait, sur le contrôleur de la source
     * (824.1.c, 824.1.c.1). Le rang reste celui de la capacité englobante, un `static` ne portant
     * qu'un `modifier`.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>|null
     */
    public static function triggeredIn(array $ability): ?array
    {
        if (!self::isDependentAbility($ability)) {
            return null;
        }

        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'triggered' ? $modifier : null;
    }

    /**
     * **824.1.b.1 / 429.2 — la capacité activée d'`[Add]` NICHÉE sous le `[Level N]`**, ou `null`
     * (`Honeyfruit`, unl-049-219, « *[Level 6][>] [>>][Reaction][>] [E]: [Add] [1][A]* »).
     *
     * Elle n'est rendue que si le `[Text]` EST une capacité activée ; c'est
     * {@see RiftboundActivatedAdds} qui dit si elle n'ajoute que des ressources, et le compilateur
     * qui refuse le reste par son nom (`static:level:activated`).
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
     * <a id="un-sort-lit-son-niveau"></a>
     * **824.1.b.1 sur un SORT — le `[Text]` est une INSTRUCTION, et il rejoint l'effet du sort**
     * (⚖️ n°1 de la task-180, option A, tranché par Raulnet le 2026-10-05).
     *
     * ```
     * 824.1.c. As long as the controlling player has [N] XP, then the Dependent Ability will be
     *          Active on the card with Level
     * 158.2.   If a later part of a spell applies a Replacement Effect that alters earlier parts of
     *          the spell, apply those replacement effects as appropriate.
     * ```
     *
     * Un sort n'est jamais sur le Board : « *this card gains [Text]* » y veut dire que l'effet du sort
     * gagne une instruction. La forme est celle de `LegionAbility::insteadOnASpell()` — la capacité
     * `static` est retirée et son `[Text]` rejoint le `spell_effect` en dernier rang, les rangs des
     * autres capacités ne bougeant pas. Deux formes, et ce qui les sépare est ce que la grammaire
     * ÉCRIT (schéma 2.168), jamais une ressemblance :
     *
     * | Le `[Text]` | Devient | Lu quand |
     * |---|---|---|
     * | `replacesPrevious` (« *Give it +3 [M] this turn instead* », `Combat Experience`) | un `conditional` à `replacesPrevious` : le NOMBRE du pas d'avant se choisit à l'exécution (`#fusionner` du compilateur) | à la résolution |
     * | une instruction neuve (« *[Stun] an enemy unit* », `Skyward Strike`) | un pas GARDÉ par le seuil (`EffectStep::$activeWhile`) | sa cible n'est demandée que si le seuil tient au choix (355.8), et le pas ne s'exécute que s'il tient encore à la résolution (359.3.e.6) |
     *
     * Toute autre forme (une déclenchée, une activée, un remplacement d'entrée) n'est pas une
     * instruction : les capacités sont rendues telles quelles, et leurs refus avec.
     *
     * @param array<int|string, mixed> $abilities
     *
     * @return array<int|string, mixed>
     */
    public static function instructionsOnASpell(array $abilities): array
    {
        $spell = null;

        foreach ($abilities as $index => $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'spell_effect') {
                $spell = $spell === null ? $index : false;
            }
        }

        if ($spell === null || $spell === false || !is_array($abilities[$spell]['effect'] ?? null)) {
            return $abilities;
        }

        $effect = $abilities[$spell]['effect'];
        $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [$effect];
        $moved = false;

        foreach ($abilities as $index => $ability) {
            if (!is_array($ability) || !self::isDependentAbility($ability)) {
                continue;
            }

            $text = $ability['modifier'] ?? null;

            if (!is_array($text) || !in_array($text['kind'] ?? null, self::INSTRUCTION_KINDS, true)) {
                continue;
            }

            if (($text['replacesPrevious'] ?? false) === true) {
                unset($text['replacesPrevious']);
                $steps[] = [
                    'kind' => 'conditional',
                    'condition' => $ability['condition'],
                    'then' => $text,
                    'else' => null,
                    'replacesPrevious' => true,
                ];
            } else {
                $steps[] = ['kind' => self::GATED, 'condition' => $ability['condition'], 'then' => $text];
            }

            unset($abilities[$index]);
            $moved = true;
        }

        if ($moved) {
            $abilities[$spell]['effect'] = ['kind' => 'sequence', 'steps' => $steps];
        }

        return $abilities;
    }

    /**
     * Le nœud INTERNE qu'`instructionsOnASpell()` écrit pour une instruction neuve sous un seuil
     * (`#un-sort-lit-son-niveau`). Aucun artefact ne le porte — il n'existe qu'entre cette réécriture
     * et `RiftboundEffectCompiler::flattenInto()`, d'où le préfixe qu'aucun `kind` du schéma n'a.
     */
    public const GATED = '_level_gated';

    /** Les formes de `[Text]` qu'un sort exécute comme une instruction (`#un-sort-lit-son-niveau`). */
    private const INSTRUCTION_KINDS = ['action', 'modifier', 'sequence'];
}
