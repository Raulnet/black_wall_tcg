<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Combat\Showdown;

/**
 * **Les mots-clefs qui ajoutent du Might tant qu'une DÉSIGNATION tient** — Assault (807) et Shield
 * (814), les deux seuls du règlement, et le vocabulaire fermé que le résolveur applique.
 *
 * Ils sont **imprimés** sur une carte, ou **accordés** par un effet de la couche Ability depuis la
 * tranche 4 de la task-23 (`#imprime-ou-accorde`) ; la 807.2 ne fait aucune différence entre les
 * deux, et cette énumération non plus.
 *
 * ```
 * 807.1.   Assault is a keyword that grants a Unit bonus Might while it is an attacker.
 * 807.1.a. Assault is written as "Assault X".
 * 807.1.b. Assault means "While I am an attacker, I have +X [M]".
 * 807.2.   If an object has multiple instances of Assault, the values are summed.
 * 814.1.   Shield is a keyword that grants a Unit bonus Might while it is a defender.
 * ```
 *
 * <a id="pourquoi-un-enum"></a>
 * ## Pourquoi une énumération, et pas deux constantes de chaîne
 *
 * Parce que **plusieurs lecteurs** doivent s'accorder sur la même liste, et qu'ils vivent de part
 * et d'autre de la frontière `Game/` ↔ `Service/` : `LayersResolver` les **applique**, et
 * `RiftboundEffectCompiler` cesse de refuser une carte qui les porte (`#appliques`) — puis, depuis
 * la tranche 4, refuse d'en **accorder** un qu'elle ne nomme pas. Deux
 * littéraux auraient fini par diverger d'une lettre, et le symptôme aurait été une carte jouable
 * dont le `[Shield 2]` ne s'appliquerait jamais — exactement le mensonge silencieux que
 * `#tout-ou-rien` refuse.
 *
 * La dépendance pointe dans le bon sens : le compilateur est dans `Service/` et connaît `Game/`,
 * jamais l'inverse. C'est la même frontière que `PrintedCharacteristics` `#frontiere`.
 *
 * <a id="imprime-ou-accorde"></a>
 * ## La même liste borne l'IMPRIMÉ et l'ACCORDÉ, depuis la tranche 4
 *
 * ```
 * 477.2.b. Effects that use the words "give", "have", or "has" to describe keywords and abilities
 *          are Ability-Altering Effects.
 * 807.2.   If an object has multiple instances of Assault, the values are summed.
 * ```
 *
 * Un `[Assault 2]` **accordé** par un sort (477.2) et un `[Assault 2]` **imprimé** sur la carte
 * sont la même chose pour la 807.2, qui dit « *multiple instances* » sans distinguer leur origine —
 * le résolveur les somme donc (`LayersResolver` `#ability`). Ce qui suit de cette énumération est
 * qu'un troisième lecteur s'y ajoute : `RiftboundEffectCompiler::abilityModifier()` refuse
 * d'accorder un mot-clef qu'elle ne nomme pas (`grant_keyword:ganking`).
 *
 * **Ce qu'on peut imprimer est donc exactement ce qu'on peut accorder**, et pas par convention :
 * les trois lecteurs interrogent la même liste, donc ils ne peuvent pas diverger.
 *
 * <a id="pas-une-permission"></a>
 * ## Ils ne sont PAS des mots-clefs « ignorés », et la nuance décide de tout
 *
 * `RiftboundEffectCompiler::IGNORED_KEYWORDS` porte trois mots-clefs qu'on peut **ne pas
 * implémenter sans jamais rendre une résolution fausse** — ils n'ajoutent que des façons ou des
 * moments de jouer (`#permissifs`). Assault et Shield sont l'exact contraire : ils changent une
 * caractéristique, donc la 142.4.b, donc qui meurt. Les ranger dans la même liste aurait fait
 * entrer les cartes qui les portent **en les ignorant**, ce qui est pire qu'un refus.
 *
 * Ils sont donc **appliqués**, et c'est ce qui autorise le compilateur à les laisser passer.
 *
 * <a id="tank"></a>
 * ## Ce qui n'est PAS ici, et pourquoi chacun est une autre task
 *
 * `[Deflect]` (809) taxe le fait d'être choisi (356.2.a.2), `[Accelerate]` (805) est un coût
 * additionnel (355.1.a) : ni l'un ni l'autre n'est une caractéristique, et les deux restent refusés
 * sous leur propre nom.
 *
 * **`[Tank]` (815) N'EST PLUS le faux frère depuis la task-54 (2026-08-31).** Il porte bien sur un
 * Combat, et il change bien **l'assignation** des dégâts (465.2.c) et non le Might — ce qui reste
 * vrai, et c'est exactement pourquoi il n'a jamais pu rejoindre CETTE liste. Il est entré par sa
 * propre famille, `AssignmentKeyword`, sous le même `GrantableKeyword` : voir
 * `GrantableKeyword` `#une-interface-trois-familles` (devenue quatre familles) et
 * `AssignmentKeyword` `#troisieme-famille` pour ce qui l'applique et pourquoi ce n'est ni
 * `LayersResolver` ni `KeywordsResolver`.
 *
 * <a id="plus-la-seule-famille"></a>
 * ## Elle n'est plus la seule famille depuis la task-28, et elle n'a pas bougé d'une ligne
 *
 * `MoveKeyword` (810) l'a rejointe sous `GrantableKeyword`, et le ⚖️ n°1 de cette task (option B,
 * Raulnet 2026-08-25) a tranché qu'elles resteraient **deux énumérations**. La conséquence se lit
 * ici : cette liste continue de dire ce que le `LayersResolver` somme, et rien d'autre — un
 * `[Ganking]` accordé ne peut pas entrer dans une somme de Might, parce que `abilityLayer()`
 * compare par `===` contre `MightKeyword::cases()` et qu'aucun `MoveKeyword` n'y répond.
 *
 * La distinction que la 807.2 (« *the values are summed* ») et la 810.2 (« *are redundant* »)
 * portent est donc celle de la **famille** et jamais celle d'un prédicat — voir `GrantableKeyword`
 * `#pas-de-predicat` pour le raisonnement complet, et pourquoi c'est ce qui rend le type suffisant.
 *
 * @see LayersResolver              qui les applique (`#assault-et-shield`)
 * @see PrintedCharacteristics      d’où vient leur valeur X imprimée (`#mots-clefs`)
 * @see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler ce qu’il autorise à accorder
 */
enum MightKeyword: string implements GrantableKeyword
{
    /** 807 — « *While I am an attacker, I have +X [M]* ». */
    case Assault = 'assault';

    /** 814 — le miroir exact, côté défenseur. */
    case Shield = 'shield';

    /**
     * Le marqueur de `CardInstance::statusMarkers()` dont la présence rend ce mot-clef actif.
     *
     * **Le Cleanup en est le seul écrivain** (323.2, 464.2.c.3.a), donc « suis-je un attaquant ? »
     * n'est jamais une dérivation faite ici : c'est une lecture d'un fait que la 323.2 a posé, et
     * c'est ce qui rend la 807.1.d.1 (« *as long as the designation holds* ») vraie sans une ligne
     * — la désignation tombe, le bonus tombe avec elle, au même instant.
     */
    public function marker(): string
    {
        return match ($this) {
            self::Assault => Showdown::ATTACKER,
            self::Shield => Showdown::DEFENDER,
        };
    }

    /** La règle qui le définit — citée par le refus comme par le docblock, jamais recopiée. */
    public function rule(): string
    {
        return match ($this) {
            self::Assault => '807',
            self::Shield => '814',
        };
    }

    /**
     * **807.1.b.3 / 814.1.b.3 — un X omis vaut 1.**
     *
     * ```
     * 807.1.b.3. If no value is given for X, X is 1.
     * ```
     *
     * Douze cartes du corpus impriment `[Assault]` nu et quinze `[Shield]` nu, donc ce n'est pas
     * un cas de bord : c'est la moitié la plus fréquente de la lecture, et la faire tomber à 0
     * rendrait ces vingt-sept cartes jouables avec un mot-clef inerte.
     *
     * **La même règle vaut pour un mot-clef ACCORDÉ**, et dans la même proportion : quinze des
     * trente-six nœuds `grant_keyword` de Might du corpus n'écrivent aucune valeur. L'implicite y
     * est résolu par le compilateur (`RiftboundEffectCompiler::abilityModifier()` `#grant-keyword`),
     * à la même place que celui d'un imprimé — le résolveur ne connaît que des entiers.
     */
    public const IMPLICIT_VALUE = 1;
}
