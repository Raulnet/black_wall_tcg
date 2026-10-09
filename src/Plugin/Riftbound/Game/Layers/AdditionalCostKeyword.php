<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Les mots-clefs qui renchérissent ce qui DÉSIGNE leur porteur** — Deflect (809), le seul du
 * règlement, et la SIXIÈME famille de `GrantableKeyword`.
 *
 * ```
 * 809.1.     Deflect is a Passive Ability keyword.
 * 809.1.b.   It is formatted as "Deflect [X]".
 * 809.1.b.2. The X is referred to as the Deflect Value.
 * 809.1.b.3. If X is omitted, it is presumed to be 1.
 * 809.1.c.   It is functionally short for "Spells and abilities an opponent controls that target
 *            [me/this] cost an amount of Power equal to [Deflect Value] more to play as an
 *            additional cost for each time they choose [me/this]."
 * 809.1.d.   It is an effect that imposes a Mandatory Additional Cost on Spells and Abilities that
 *            choose the Game Object that has this ability.
 * 809.2.     If a Game Object has Deflect, or has been granted Deflect, and is granted Deflect by
 *            an additional source, the Deflect Value of all granted Deflect keywords is summed.
 * 809.3.     Deflect, and whether or not a Game Object has Deflect, is a characteristic of the
 *            permanent and may be checked or referenced by other Game Effects.
 * ```
 *
 * <a id="pourquoi-elle-entre"></a>
 * ## `AdditionalCost` `#pourquoi-pas-grantable` disait le contraire, et il avait raison de moitié
 *
 * Le docblock d'`AdditionalCost` range `[Accelerate]` hors des familles accordables sur une phrase
 * de règle qui lui appartient — la 805.3, « *Accelerate has no function while on the board* » — et
 * ajoutait « *comme `grant_keyword:deflect` l'est aujourd'hui* ». C'est cette dernière moitié qui
 * était fausse : la 809 n'écrit **aucune** phrase de ce genre. Elle écrit l'inverse, deux fois —
 * la 809.2 parle d'un Deflect « *granted … by an additional source* », et la 809.3 en fait une
 * **caractéristique du permanent**, mot pour mot ce que la 810.3 dit de Ganking et la 816.3 de
 * Temporary. Un mot-clef qui n'existe que hors du Board ne peut pas être accordé à un Game Object ;
 * celui-ci ne vit **que** sur le Board.
 *
 * Ce qui la distingue des cinq autres n'est donc pas qu'elle serait moins accordable, c'est son
 * **lecteur** : le Total Cost (356.2.a.2) et non le résolveur de Might ni une liste de gestes.
 *
 * | Famille | Ce que le mot-clef change | Qui l'applique |
 * |---|---|---|
 * | `MightKeyword` (807, 814) | une **caractéristique** — la Might, donc la 142.4.b, donc qui meurt | `LayersResolver` |
 * | `MoveKeyword` (810) | une **permission de Move** — les Destinations de la 144.4 | `StandardMove` |
 * | `PlayKeyword` (822) | une **permission de pose** — les Locations de la 355.2 | `AmbushPermission` |
 * | `AssignmentKeyword` (815) | l'**ordre d'assignation** des dégâts — 467.2.c | `CombatProcess::assign()` |
 * | `TriggeredKeyword` (816…) | **rien** — il fait PARTIR une capacité (383) | `RiftboundTriggerDetector` |
 * | `AdditionalCostKeyword` (809) | le **prix de ce qui le désigne** — 356.2.a.2 | `RiftboundDeflectCost` |
 *
 * <a id="elle-porte-un-x"></a>
 * ## Elle porte un X, et c'est la SECONDE famille dans ce cas — 809.2 contre 810.2
 *
 * « *the Deflect Value of all granted Deflect keywords is **summed*** » : la 809.2 dit de Deflect
 * exactement ce que la 807.2 dit d'Assault, là où la 810.2, la 815.2 et la 816.2 disent
 * « *redundant* ». Le montant d'un accord de cette famille est donc un **X** et non le `0` des
 * familles redondantes — c'est ce que `GrantableKeywords::carriesAValue()` répond, et c'est la
 * seule chose que les trois gardes de cohérence du dossier (`ActiveEffect` `#coherence`,
 * `ContinuousGrant` `#coherence`, `ContinuousGrantShape`) avaient à apprendre.
 *
 * **Un X omis vaut 1** (809.1.b.3), résolu à la lecture comme celui de la 807.1.b.3 : le résolveur
 * ne connaît que des entiers, jamais « le mot-clef est là sans valeur ».
 *
 * <a id="pas-lue-par-le-resolveur-de-might"></a>
 * ## Le résolveur de Might ne la voit pas, et il n'a pas eu une ligne à changer
 *
 * `LayersResolver::abilityLayer()` boucle sur `MightKeyword::cases()` et compare par `===`, donc un
 * `AdditionalCostKeyword` accordé **ne peut pas** entrer dans une somme de Might : c'est le type
 * qui l'interdit, pas un contrôle (⚖️ n°1 de la task-28, option B). C'est la sixième vérification
 * de cette propriété, et la première sur une famille qui porte pourtant un X.
 *
 * @see GrantableKeywords                le registre des familles
 * @see LayersResolver::deflectValueOf() le seul lecteur de la valeur (809.2)
 * @see \App\Plugin\Riftbound\Service\GameSetup\RiftboundDeflectCost le surcoût qu'elle impose (809.1.c)
 */
enum AdditionalCostKeyword: string implements GrantableKeyword
{
    /** 809 — « *… cost an amount of Power equal to [Deflect Value] more to play* » (809.1.c). */
    case Deflect = 'deflect';

    public function rule(): string
    {
        return match ($this) {
            self::Deflect => '809',
        };
    }
}
