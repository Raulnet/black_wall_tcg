<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\LevelGrant;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;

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
 * | `modifier` sur `each` (« *Your units have +1 [M]* », `Wuju Master`) | non — `static:level:target:each` |
 * | `replacement`, `activated`, `action`, `triggered`, `restrict_permission` | non, chacune par sa SORTE (`static:level:{kind}`) |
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

            // 824.1.b.1 — « *this card gains* », mot pour mot la 828.1.b.1. Un `each` demanderait
            // de balayer le plateau à chaque lecture de Might SOUS une condition de joueur, ce que
            // `FriendlyGrant` ne sait pas porter — les trois `Wuju Master` du corpus tombent ici,
            // et c'est le résultat attendu.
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
}
