<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Un mot-clef que ce moteur lit IMPRIMÉ et jamais ACCORDÉ** — task-149.
 *
 * ```
 * 811.5. Cards with Hidden … (le mot-clef est une caractéristique imprimée de la carte)
 * ```
 *
 * <a id="pas-un-grantable"></a>
 * ## Pourquoi ce n'est pas une famille de {@see GrantableKeywords}
 *
 * Un mot-clef du registre peut être **accordé** (479.3), donc il a un lecteur continu — c'est ce
 * que `PassiveAbility` `#un-accord-sans-lecteur` vérifie. `[Hidden]` n'en a aucun : le compilateur
 * l'ignore (811.3, ADR 0006) et ce qu'il autorise est lu sur l'**état** d'une carte (la Facedown
 * Zone, 811.1.b). L'ajouter au registre rendrait accordable un mot que rien n'applique.
 *
 * Ce qui le lit est une **population** : « *play a card with [Hidden] from your hand here* »
 * (`Ava Achiever`, ogn-107-298) filtre les cartes de la main par ce qu'elles IMPRIMENT
 * ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement} `#le-dixieme`).
 */
enum PrintedOnlyKeyword: string
{
    /** 811 — Hidden. */
    case Hidden = 'hidden';

    /**
     * 808 / 308.1.a (task-201) — Reaction : un mot-clef de TIMING, qu'aucune famille n'accorde. Son lecteur
     * est une remise ou un surcoût filtré (« *cards with [Reaction] cost [A] more* », `Mystic Vortex`), qui
     * ajoute ce que la règle donne sans l'imprimer (`CostResolver` `#porter-un-mot-clef`).
     */
    case Reaction = 'reaction';
}
