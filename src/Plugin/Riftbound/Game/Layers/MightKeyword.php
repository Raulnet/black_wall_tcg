<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Combat\Showdown;

/**
 * **Les mots-clefs imprimés qui ajoutent du Might tant qu'une DÉSIGNATION tient** — Assault (807)
 * et Shield (814), les deux seuls du règlement, et le vocabulaire fermé que le résolveur applique.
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
 * Parce que **deux lecteurs** doivent s'accorder sur la même liste, et qu'ils vivent de part et
 * d'autre de la frontière `Game/` ↔ `Service/` : `LayersResolver` les **applique**, et
 * `RiftboundEffectCompiler` cesse de refuser une carte qui les porte (`#appliques`). Deux
 * littéraux auraient fini par diverger d'une lettre, et le symptôme aurait été une carte jouable
 * dont le `[Shield 2]` ne s'appliquerait jamais — exactement le mensonge silencieux que
 * `#tout-ou-rien` refuse.
 *
 * La dépendance pointe dans le bon sens : le compilateur est dans `Service/` et connaît `Game/`,
 * jamais l'inverse. C'est la même frontière que `PrintedCharacteristics` `#frontiere`.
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
 * `[Tank]` (815) est le faux frère à ne pas laisser entrer : il porte lui aussi sur un Combat,
 * mais il change **l'assignation** des dégâts (465.2.c) et non le Might. `[Deflect]` (809) taxe le
 * fait d'être choisi (356.2.a.2), `[Accelerate]` (805) est un coût additionnel (355.1.a). Aucun
 * n'est une caractéristique, tous restent refusés sous leur propre nom.
 *
 * @see LayersResolver              qui les applique (`#assault-et-shield`)
 * @see PrintedCharacteristics      d'où vient leur valeur X (`#mots-clefs`)
 */
enum MightKeyword: string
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
     */
    public const IMPLICIT_VALUE = 1;
}
