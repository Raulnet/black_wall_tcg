<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

/**
 * **De LAQUELLE des deux listes de capacités d'une carte cet item vient** (136, schéma CardAst
 * 2.151).
 *
 * ```
 * 135.4.   A card's printed Rules Text is Inactive while that card is Attached to another card.
 * 136.1.   Some cards have a separate section of text below the Rules Text. This is referred to as
 *          the Effect Text.
 * 136.2.b. Effect Text is inactive unless the card with the Effect Text is Attached to another card.
 * 136.2.c. The abilities in the Effect Text section of a card are appended to the Rules Text of the
 *          card to which the card with the Effect Text is Attached.
 * ```
 *
 * <a id="un-rang-ne-suffit-plus"></a>
 * ## Un rang seul avait cessé d'être une adresse, et le pipeline l'avait appris avant le moteur
 *
 * L'artefact porte **deux** listes de capacités depuis la 2.151 — `abilities` pour le Rules Text,
 * `effectTextAbilities` pour la section 136 — et les deux se numérotent à partir de zéro. Un
 * `sourceAbilityIndex` de `0` désigne donc deux capacités différentes de la même carte, et
 * `Sacred Shears` (sfd-172-221) en est l'exemple réel : son `abilities[0]` est son `[Equip]`, son
 * `effectTextAbilities[0]` est le déclenchement qui pioche. Résoudre l'un pour l'autre attacherait
 * un gear là où il faut piocher, sans erreur et sans trace.
 *
 * **C'est exactement la leçon que `DiagnosticNode::$section` a payée à la task-20**, et
 * `src/Plugin/Riftbound/CLAUDE.md` l'écrit en toutes lettres — « *an `abilityIndex` alone stopped
 * being an address* ». La couche de diagnostic l'a apprise le jour où la seconde liste est née ; le
 * moteur ne l'apprend qu'ici, parce qu'il n'atteignait pas la seconde liste avant la task-30.
 *
 * <a id="pourquoi-un-enum"></a>
 * ## Un enum et pas un booléen
 *
 * Deux valeurs aujourd'hui, et un booléen les dirait aussi bien — mais il ne les **nommerait** pas :
 * `sourceAbilityIsFromEffectText: false` se lit mal sur une carte qui n'a pas d'Effect Text du tout.
 * Et la 136.1 range la section par son NOM dans le règlement, donc le vocabulaire fermé est celui
 * du document. Le jour où un troisième emplacement de texte existerait, il s'ajoute ici et les
 * `match` exhaustifs le diront.
 */
enum AbilitySection: string
{
    /** Le Rules Text — `abilities[]`, la section que ce moteur lisait seule jusqu'à la task-30. */
    case RulesText = 'rules_text';

    /**
     * L'Effect Text (136) — `effectTextAbilities[]`, **actif seulement sous attachement** (136.2.b).
     *
     * Un item de cette section n'existe que parce qu'une carte attachée écoutait au moment du fait
     * (718.3) ; son `instanceId` reste celui de la carte qui **porte** le texte, jamais celui du
     * porteur — c'est le gear dont l'artefact contient la capacité, et c'est lui que la résolution
     * doit relire.
     */
    case EffectText = 'effect_text';

    /**
     * <a id="accordee"></a>
     * **477.2.a — une capacité ACCORDÉE, écrite entre guillemets dans le texte d'une autre carte**
     * (« *This turn, that unit has "When I conquer, you may move me to my base"* », `Relentless
     * Pursuit`, task-169, schéma 1.73). L'item porte l'`instanceId` de l'objet qui A la capacité —
     * sa source (383.4) — et le TEXTE se relit sur la carte qui l'a accordée (`borrowedCardId`) ; le
     * rang est celui du pas qui l'accorde dans l'effet de cette carte
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#accordee`).
     */
    case Granted = 'granted';
}
