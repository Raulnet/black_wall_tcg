<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Les mots-clefs qui SONT une capacité déclenchée** — la CINQUIÈME famille de
 * `GrantableKeyword`, et la première dont le mot-clef ne modifie rien du tout : il **déclenche**.
 *
 * ```
 * 816.1.   Temporary is a Triggered Ability keyword.
 * 816.1.a. It is present on Permanents.
 * 816.1.b. It is functionally short for "At the start of this permanent's controller's Beginning
 *          Phase, before scoring, kill this."
 * 816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
 * 816.2.   Multiple instances of Temporary are redundant.
 * 816.3.   Temporary, and whether or not a permanent has Temporary, is a characteristic of the
 *          permanent and may be checked or referenced by other Game Effects.
 * ```
 *
 * <a id="nommee-par-sa-nature"></a>
 * ## Elle est nommée par sa NATURE et jamais par son effet — et c'est le règlement qui la nomme
 *
 * Les quatre familles précédentes portent le nom de ce que le mot-clef **change** : une Might
 * (`MightKeyword`), une permission de Move (`MoveKeyword`), une permission de pose (`PlayKeyword`),
 * un ordre d'assignation (`AssignmentKeyword`). Celle-ci ne pouvait pas suivre cette règle : ce que
 * `[Temporary]` change n'est aucun de ces axes — c'est une **capacité déclenchée** que la 816.1.b
 * écrit en toutes lettres, donc un item sur la Chain et non une caractéristique altérée.
 *
 * Le nom vient donc de la 816.1 elle-même, et il n'est pas inventé pour l'occasion : le règlement
 * range ses vingt-cinq mots-clefs en natures, et **six** portent celle-ci — Deathknell (808),
 * Temporary (816), Vision (817), Quick-Draw (819), Weaponmaster (821) et Hunt (823). Un nom tiré de
 * l'effet (`KillKeyword`, `ExpiryKeyword`) aurait été exact de Temporary et faux des cinq autres au
 * jour où elles entreront.
 *
 * | Famille | Ce que le mot-clef change | Qui l'applique |
 * |---|---|---|
 * | `MightKeyword` (807, 814) | une **caractéristique** — la Might, donc la 142.4.b, donc qui meurt | `LayersResolver` |
 * | `MoveKeyword` (810) | une **permission de Move** — les Destinations de la 144.4 | `StandardMove` |
 * | `PlayKeyword` (822) | une **permission de pose** — les Locations de la 355.2 | `AmbushPermission` |
 * | `AssignmentKeyword` (815) | l'**ordre d'assignation** des dégâts — 465.2.c | `CombatProcess::assign()` |
 * | `TriggeredKeyword` (816) | **rien** — il fait PARTIR une capacité (383) | `RiftboundTriggerDetector` |
 *
 * <a id="redondant"></a>
 * ## Redondante, donc sans montant — la 816.2 comme la 810.2 et la 815.2
 *
 * « *Multiple instances of Temporary are redundant* » : deux sources ne tuent pas deux fois, elles
 * font partir **une** capacité. La famille ne porte donc aucun `X`, et c'est le type qui l'interdit
 * plutôt qu'une garde — `GrantableKeyword` `#pas-de-predicat`. `ActiveEffect` `#coherence` en tire
 * la conséquence arithmétique : un accord de cette famille porte un `amount` de **0**, et tout
 * autre montant lève à la relecture.
 *
 * <a id="pas-lue-par-le-resolveur-de-might"></a>
 * ## Le résolveur de Might ne la voit pas, et il n'a pas eu une ligne à changer
 *
 * `LayersResolver::abilityLayer()` boucle sur `MightKeyword::cases()` et compare par `===`, donc un
 * `TriggeredKeyword` accordé **ne peut pas** entrer dans une somme de Might : c'est le type qui
 * l'interdit, pas un contrôle (⚖️ n°1 de la task-28, option B). C'est la cinquième vérification de
 * cette propriété, et la première sur une famille qui ne modifie aucune caractéristique.
 *
 * <a id="qui-la-lit"></a>
 * ## Qui la lit — `KeywordsResolver`, et lui seul
 *
 * La 816.3 en fait une **caractéristique** (« *checked or referenced by other Game Effects* »),
 * donc elle se lit sur toutes les sources d'un mot-clef : l'imprimé (`PrintedCharacteristics`), un
 * accord à durée de la couche Ability (`Boardgame::activeEffectsOn()`) et un accord continu d'un
 * `[Empowered] >` (`PrintedCharacteristics::empoweredGrants()`). C'est exactement ce que
 * `KeywordsResolver::has()` fait déjà pour les deux familles de permission, et c'est pourquoi elle
 * n'a gagné qu'un nom dans son union de types.
 *
 * **Le déclenchement, lui, est SYNTHÉTISÉ par le moteur** (⚖️ n°1 de la task-57) : un `[Temporary]`
 * accordé par `Fading Memories` ou porté par un token Sprite n'a **aucune capacité dans un
 * artefact**, donc le détecteur la fabrique depuis la caractéristique au lieu de la lire — voir
 * `RiftboundTriggerDetector` `#temporary-synthetise`.
 *
 * @see GrantableKeywords              le registre des familles
 * @see KeywordsResolver::has()        le seul lecteur de la caractéristique (816.3)
 * @see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector le détecteur qui la synthétise
 */
enum TriggeredKeyword: string implements GrantableKeyword
{
    /** 816 — « *At the start of … Beginning Phase, before scoring, kill this* » (816.1.b). */
    case Temporary = 'temporary';

    public function rule(): string
    {
        return match ($this) {
            self::Temporary => '816',
        };
    }
}
