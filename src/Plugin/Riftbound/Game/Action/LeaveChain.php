<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **359.3.d / 829.1.b.1 — la carte quitte la Chain**, et la zone qui la reçoit dépend du coût pour
 * lequel elle a été jouée.
 *
 * <a id="la-sortie"></a>
 * ```
 * 359.3.d.   Place the card in the Trash of the owning player.
 * 425.1.a.   A card or ability that is Countered does nothing and is cleared from the chain.
 * 425.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.
 * 829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
 * 829.1.b.1. This is a delayed replacement effect. If the spell would leave the Chain after
 *            becoming a Finalized Chain Item, and that departure is not instructed by its own
 *            execution, it is banished instead.
 * ```
 *
 * <a id="un-seul-site"></a>
 * ## Une classe plutôt qu'une méthode privée, et c'est la 425 qui l'a demandé
 *
 * Ce corps vivait dans `PlayCard::leavesChain()` jusqu'à la task-72, et son docblock promettait
 * « *UN SEUL site, et c'est ce qui rend le remplacement de la 829.1.b.1 exact* ». La 425.1.a.1 a
 * un **second** appelant à ce même geste — un sort **contré** est « *cleared from the chain* » et
 * « *placed in the trash* » —, et `EffectExecutor` ne peut pas appeler `PlayCard` : c'est
 * `PlayCard` qui dépend de lui (`PlayCard::__construct`). La promesse d'un site unique était donc
 * soit tenue par une extraction, soit rompue par une seconde écriture.
 *
 * **Le remplacement du Flow s'applique aux DEUX appelants, et c'est la règle qui le veut** : la
 * 829.1.b.1 dit « *if the spell would leave the Chain* » sans nommer la cause, et écarte seulement
 * ce que « *its own execution* » a ordonné. Un contre n'est l'exécution de personne d'autre que le
 * sort qui contre, donc un `[Flow]` contré est **banni** et non mis au Trash.
 *
 * **Les deux réserves de la 829.1.b.1 restent vraies** :
 *
 * - « *after becoming a Finalized Chain Item* » — une REPRISE (444.2.a → 358.5) défait un item
 *   **Pending** et passe par `PlayCard::originZone()`, qui rend la carte à la zone d'où elle
 *   venait ; ce site ne la voit jamais. La 425.1 vise elle aussi ce qui est **sur** la Chain, et
 *   `Counter` ne retient qu'un item Finalized ;
 * - « *not instructed by its own execution* » — **aucun occupant mesuré** : les 15 sorts à
 *   `[Flow]` du corpus ne se déplacent pas eux-mêmes.
 *
 * **Le propriétaire, pas le contrôleur**, dans les deux branches : la 359.3.d le dit du Trash
 * (« *the **owning** player* ») et rien ne distingue le Bannissement là-dessus.
 *
 * <a id="deja-partie"></a>
 * ## Une carte qui n'est plus sur la Chain est un FAIT, et il a un occupant depuis la task-94
 *
 * ```
 * 427.2. When a card is Banished it is placed directly into the Banishment zone from its origin.
 * ```
 *
 * « *Directly … from its origin* », et l'origine d'un « *Banish this* » (`Arcane Shift`,
 * sfd-200-221) **est la Chain** : le pas s'exécute au milieu de la résolution, la carte part, et
 * ce site n'a plus rien à déplacer quand la 359.3.d arrive. Ce `null` dit « cet item n'a plus de
 * carte », exactement comme un item d'ABILITÉ n'en a jamais eu — il n'y a rien à réparer, et lever
 * ici aurait fait planter la seule carte du corpus qui écrive ce texte.
 *
 * **Ce n'est PAS une seconde façon d'écrire la 829.1.b.1** (⚖️ n°2, option A) : le Flow marque
 * l'item et change la DESTINATION d'une sortie qui a bien lieu ; ici la sortie a déjà eu lieu, par
 * une Game Action que la carte a ordonnée — c'est la réserve « *not instructed by its own
 * execution* » de la même règle, lue à l'endroit.
 */
final readonly class LeaveChain
{
    public function __construct(
        // 359.3.d / 425.1.a.1 (task-202) — le point de passage d'un changement de zone : la sortie de
        // la Chain y passe comme les six autres ({@see ZoneTransfer} `#vers-le-trash`), pour qu'un
        // Replacement du Trash se lise en un seul point.
        private ZoneTransfer $zones = new ZoneTransfer(),
    ) {
    }

    public function perform(Boardgame $game, ChainItem $item): ?CardInstance
    {
        // 392 — un item RETARDÉ n'a posé aucune carte sur la Chain, donc il n'en retire aucune :
        // `sourceInstanceId()` lève plutôt que de chercher la chaîne vide dans la zone
        // ({@see ChainItem} `#la-source-garantie`).
        // 427.2 — un `null` dit que la carte est DÉJÀ partie, bannie par son propre texte
        // (`#deja-partie`). L'appelant en tire une inaction, jamais une erreur.
        $card = $game->chain()->zone->remove($item->sourceInstanceId());

        if ($card === null) {
            return null;
        }

        $owner = $game->player($card->ownerIndex());

        // 186.1 / 124.1 (task-202) — par le point de passage, comme toute autre arrivée : la Chain n'est
        // pas sur le Board (108.1), donc rien n'y est crié, et un TOKEN qui atteint le Trash y cesse
        // d'exister (186.1) — la ligne que ce site écrivait lui-même jusqu'à la task-202, sans elle.
        $to = $item->alternateCost === AlternatePlayCost::Flow ? ZoneId::Banishment : ZoneId::Trash;

        $this->zones->into($game, $card, $to, $to === ZoneId::Banishment ? $owner->banishment : $owner->trash);

        return $card;
    }
}
