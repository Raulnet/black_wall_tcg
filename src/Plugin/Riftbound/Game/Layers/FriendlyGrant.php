<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Ce qu'une capacité continue accorde aux AUTRES objets amis** (363, 477.3, 740.1.a) — la
 * sixième entrée du `LayersResolver`, et la seconde source de tout ce moteur qui ait besoin du
 * **plateau** après le Might Bonus d'une carte attachée.
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 477.3.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 740.1.a.   A "friendly" object is an object controlled by the same player.
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
 *            Base.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities …
 *            words like "here," "my," or "its."
 * ```
 *
 * <a id="pourquoi-une-seconde-classe"></a>
 * ## Pourquoi elle n'est pas un `ContinuousGrant` de plus
 *
 * `ContinuousGrant` `#ce-quelle-ne-porte-pas` refuse une **cible** en toutes lettres, et pour une
 * raison de règle : la 828.1.b.1 dit « *this card gains* », donc l'accord d'une Dependent Ability
 * s'applique à sa source et un champ de cible y serait une seconde façon d'écrire « moi ». Une
 * passive amie dit le contraire — « *Other friendly units have +1 [M] here* » —, donc **qui** elle
 * vise est une donnée de la carte, et il fallait un endroit pour la ranger.
 *
 * Elle **enveloppe** l'accord au lieu de le remplacer : ce que le résolveur applique une fois la
 * question « cet objet-ci est-il visé ? » tranchée est exactement un `ContinuousGrant`, avec sa
 * couche, son opération et sa cohérence (`ContinuousGrant` `#coherence`). Deux classes, une
 * arithmétique.
 *
 * <a id="trois-predicats-et-pas-un-filtre"></a>
 * ## Trois booléens, et pas un filtre générique — chacun est une clause du corpus
 *
 * Le filtre d'un `target` d'artefact porte onze champs ; ce qui est lu ici en porte **trois**, et
 * les huit autres refusent la capacité **par leur nom** à la compilation (`PassiveAbility`
 * `#le-filtre`). Un filtre générique aurait demandé un évaluateur — la seconde famille de
 * prédicats que la task-35 a refusée nommément — et surtout il aurait été **vrai par défaut** :
 * un champ qu'on oublie de lire est un bonus appliqué à des objets que la carte ne vise pas,
 * c'est-à-dire le sens NON SÛR que `#en-garde-incomplet` distingue depuis la task-23.
 *
 * | Champ | La clause | Ce que le corpus écrit |
 * |---|---|---|
 * | `unitsOnly` | 141.1 — « *units* » | `filter.cardTypeIds: ["unit"]` |
 * | `excludesSource` | « *Other* » | `filter.excludes.role: "self"` |
 * | `atSourceLocation` | 359.3.f.1 / 141.1.a.1 — « *here* » | `filter.namedConditions: ["is_at_my_battlefield"]` |
 *
 * **« *friendly* » n'a pas de booléen**, et c'est délibéré : le résolveur ne balaie que les objets
 * du **contrôleur** de la carte dont il calcule la Might (`LayersResolver` `#chaque-ami`), donc la
 * 740.1.a est tenue par la **collecte** et non par un prédicat qu'un appelant pourrait oublier
 * d'interroger. Une passive qui viserait les objets d'en face (`controller: enemy`, deux cartes du
 * corpus) est refusée par son nom plutôt que servie par un quatrième booléen.
 *
 * @see ContinuousGrant ce qu'elle enveloppe
 * @see LayersResolver  `#chaque-ami`, qui décide si cet objet-ci est visé
 */
final readonly class FriendlyGrant
{
    public function __construct(
        public ContinuousGrant $grant,
        /** 141.1 — « *units* » : la cible doit être une Unit, ce que la couche 0 sait dire. */
        public bool $unitsOnly,
        /** « *Other* » — la source elle-même est hors de sa propre passive. */
        public bool $excludesSource,
        /** 359.3.f.1 / 141.1.a.1 — « *here* » : la MÊME Location que la source. */
        public bool $atSourceLocation,
    ) {
    }
}
