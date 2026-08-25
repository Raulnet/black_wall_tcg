<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Les mots-clefs qui ajoutent une LOCATION à la pose** — Ambush (822), le seul du règlement, et la
 * troisième famille de `GrantableKeyword`.
 *
 * ```
 * 822.1.   Ambush is a Passive Ability keyword.
 * 822.1.a. It is normally present on Units.
 * 822.1.b. It is functionally short for "I may be played to a battlefield where you control Units"
 *          and "I have [Reaction] as long as I'm being played to a battlefield where you control
 *          Units."
 * 822.1.c. It is a passive ability that adds options to locations that are valid for a Unit to be
 *          played to during the Make Relevant Choices step of Playing a Card.
 * 822.2.   Multiple instances of Ambush are redundant.
 * 822.4.   Ambush, and whether or not a unit has Ambush, is a characteristic of the Unit.
 * 355.2.b. Some Game Effects may grant players permission to play Units to locations that are not
 *          normally Valid. Such locations become Valid for the purposes of Playing the Unit.
 * ```
 *
 * <a id="deux-moities"></a>
 * ## La 822.1.b dit DEUX choses, et la seconde dépend de la première
 *
 * Une **permission de Location** (« *I may be played to a battlefield where you control Units* »)
 * et une **permission de timing** (« *I have [Reaction] **as long as** I'm being played to a
 * battlefield where you control Units* »). Le « *as long as* » est ce qui les lie : le `[Reaction]`
 * n'est pas une propriété de la carte, c'est une propriété du **couple carte + Location choisie**.
 *
 * C'est ce qui rend ce mot-clef différent de tous ceux écrits avant lui, et ce que le ⚖️ n°2 de la
 * task-28 (option A, Raulnet 2026-08-25) a tranché : `RiftboundEffectCompiler::isReaction()` gagne
 * le plateau et la Location plutôt qu'un second lecteur. La 338.1.a.2 le prévoyait déjà en toutes
 * lettres — « *one that **will have** Reaction when played under appropriate circumstances* » —, et
 * `.agent/moteur.md` avait écrit d'avance que ce cas « *s'ajouterait dans `isReaction()` et non dans
 * un second lecteur* » en pensant à la 811.6 (une carte cachée). Ambush arrive le premier.
 *
 * <a id="redondant"></a>
 * ## Redondant comme Ganking, cumulatif comme rien — 822.2
 *
 * « *Multiple instances of Ambush are redundant* » : deux sources n'en donnent pas deux fois la
 * Location. Il n'y a donc **aucun X**, et la famille le dit à la place d'un prédicat
 * (`GrantableKeyword` `#pas-de-predicat`) — le compilateur refuse un `[Ambush X]` imprimé comme
 * accordé, et `ActiveEffect` `#coherence` refuse de stocker un montant non nul.
 *
 * <a id="rien-ne-l-accorde"></a>
 * ## ⚠️ AUCUNE carte du corpus n'ACCORDE Ambush — mesuré, pas supposé
 *
 * Vingt-trois cartes l'**impriment** ; **zéro** nœud `grant_keyword:ambush` existe (un balayage des
 * 1 180 artefacts). La moitié « accordée » de cette famille est donc une **capacité sans
 * producteur**, écrite parce que le registre est ce qui empêche les lecteurs de diverger
 * (`GrantableKeywords` `#une-seule-liste`) et parce que `KeywordsResolver::has()` lit les deux
 * moitiés sans savoir laquelle existe. Si un jour une carte l'accorde, elle sera honorée sans
 * qu'on y pense ; en attendant, **aucun snapshot ne peut porter `keyword: "ambush"`**, ce qui est
 * pourquoi cette tranche ne monte pas le schéma.
 *
 * <a id="le-verbe"></a>
 * ## Écarté nommément : Ambush comme VERBE (822.1.d)
 *
 * « *Ambush can also appear as a verb on a card. In such a case, the verb is taken to mean "play
 * with the permissions of the Ambush keyword."* » La règle donne ses deux exemples et ils vont dans
 * des sens **opposés** — `Rengar, Trophy Hunter` **étend** la permission (« *even if you don't have
 * units there* »), et l'autre exemple la **restreint** (« *Opponents can only [Ambush] at any time
 * they could play cards with [Action]* »). Ce n'est donc pas une variante du mot-clef mais un texte
 * de carte qui le modifie, et rien de ce que ce moteur compile ne le produit.
 *
 * @see \App\Plugin\Riftbound\Game\Play\AmbushPermission le lecteur des deux moitiés de la 822.1.b
 * @see MoveKeyword                                     810 — l'autre famille redondante
 */
enum PlayKeyword: string implements GrantableKeyword
{
    /** 822 — « *I may be played to a battlefield where you control Units* ». */
    case Ambush = 'ambush';

    public function rule(): string
    {
        return match ($this) {
            self::Ambush => '822',
        };
    }
}
