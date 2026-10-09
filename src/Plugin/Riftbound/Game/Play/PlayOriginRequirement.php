<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **420.1.a — « *I cost [2] less to play from anywhere other than your hand* »** : la zone d'où la
 * carte PART, lue comme une condition de remise.
 *
 * ```
 * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * ```
 *
 * <a id="pas-un-boardpredicate"></a>
 * ## Pourquoi ce n'est PAS un {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate}
 *
 * Un prédicat de la task-84 pose sa question au **plateau** — « que contient-il, et combien ? »,
 * « cet objet est-il stunned ? ». Celle-ci n'a aucune réponse sur le plateau : elle porte sur
 * l'**acte de jeu en cours**, que seul le site du Total Cost connaît. Lui donner la signature d'un
 * prédicat aurait demandé un cinquième argument à {@see
 * \App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate::isSatisfiedBy()} pour une famille
 * qui ne lit rien de ce que les seize autres lisent.
 *
 * <a id="une-valeur-par-occupant"></a>
 * ## Une valeur, parce qu'une carte l'écrit
 *
 * `Void Drone` (sfd-010-221) est la seule du corpus, et son miroir — « *… only from your hand* » —
 * n'est écrit nulle part : une seconde valeur serait un chemin qu'aucune carte n'exerce, ce que
 * {@see \App\Plugin\Riftbound\Game\Effect\Condition\CountComparison} `#trois-et-pas-cinq` refuse
 * déjà pour les déterminants.
 *
 * <a id="une-origine-inconnue-repond-non"></a>
 * ## Une origine inconnue rend `false`, donc applique MOINS que la carte
 *
 * Le coût d'une **capacité** (821.1.c.2) n'a aucune origine de jeu, et un appelant qui n'en passe
 * pas ne doit pas hériter d'une remise. C'est la stance de `PrintedCharacteristics` `#null` : un
 * aveu qui produit une inaction, jamais une action.
 */
enum PlayOriginRequirement: string
{
    /** 420.1.a — « *from anywhere other than your hand* ». */
    case OtherThanHand = 'other_than_hand';

    /** 420.1.a / 829.1.b (task-201) — « *Spells with [Flow] you play FROM YOUR TRASH* » (`Stargazer`). */
    case FromTrash = 'from_trash';

    /** Cet acte de jeu satisfait-il la clause ? (`#une-origine-inconnue-repond-non`) */
    public function admits(?ZoneId $origin): bool
    {
        return match ($this) {
            self::OtherThanHand => $origin !== null && $origin !== ZoneId::Hand,
            self::FromTrash => $origin === ZoneId::Trash,
        };
    }
}
