<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;

/**
 * **383.3.a — le SEUL lecteur du coût optionnel d'une capacité déclenchée** (task-52, tranche 1).
 *
 * ```
 * 383.3.a.   If a Triggered Ability says "you may" or something similar as the first part of its
 *            Effect, the controller of the Ability chooses whether or not to perform the Triggered
 *            Ability during finalization.
 * 383.3.a.2. If the controller chooses not to perform the Triggered Ability, it is removed from the
 *            chain and is considered to have not triggered.
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Pourquoi une classe plutôt que trois lectures
 *
 * Ce fait est demandé à **trois** endroits qui doivent répondre la même chose à l'octet près :
 *
 * | Qui demande | Pour quoi |
 * |---|---|
 * | {@see RiftboundSeatOffer::of()} | énumérer les deux gestes de la 383.3.a |
 * | {@see RiftboundPlayCardAction::remainingCost()} | servir le reste-à-payer que l'attente `pay` porte |
 * | {@see RiftboundPaymentAction} | exécuter le geste que le siège a envoyé |
 *
 * Trois lectures du même plateau divergeraient sur la question qu'un joueur remarque — un geste
 * offert et refusé. C'est `RiftboundSessionProjection` `#jamais-deux-listes` appliqué à un
 * prédicat, exactement comme `AddAbility::stillInPool()` l'a été à la task-33.
 *
 * <a id="recompile"></a>
 * ## Le coût est RECOMPILÉ et jamais relu du snapshot
 *
 * C'est une fonction pure du `cardId` et du rang de la capacité, l'argument que
 * `RiftboundPlayCardAction::resolve()` donne déjà pour l'effet. Ce que le plateau porte est le seul
 * morceau qu'aucun calcul ne retrouve — **que le moteur doit s'arrêter**, c'est-à-dire la
 * suspension ({@see SuspensionStage::OptionalCost}).
 */
final readonly class RiftboundOptionalBaseCost
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        // 821.1.c — la SECONDE source de ce genre d'arrêt, et elle ne change ni la forme servie ni
        // les deux gestes offerts : « une source de plus n'est pas un genre de plus »
        // (`.agent/routing.md`). Ce qu'elle apporte est un prix composé ailleurs
        // ({@see WeaponmasterEquip}), parce qu'il se lit sur une AUTRE carte que la source.
        private WeaponmasterEquip $weaponmaster,
    ) {
    }

    /**
     * La question ouverte pour ce siège, ou `null` — ce qui couvre trois situations d'un coup :
     * aucune suspension, une suspension d'une autre sorte, ou celle d'un autre siège.
     *
     * **Une suspension déjà RÉPONDUE rend `null`** : le siège a payé, il n'a plus rien à décider et
     * le moteur n'a plus qu'à finaliser. C'est la lecture qu'`awaitedSeat()` fait déjà de son côté
     * (`isAnswered()` y rend `null` pour la même raison).
     */
    public function pendingOn(Boardgame $board, int $seatIndex): ?PendingOptionalCost
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null
            || $suspended->stage !== SuspensionStage::OptionalCost
            || $suspended->isAnswered()
            || $suspended->seatIndex !== $seatIndex
        ) {
            return null;
        }

        $item = $board->chain()->oldestPending();

        if ($item === null || $item->instanceId !== $suspended->instanceId) {
            // Le plateau porte un arrêt dont l'item n'est plus le plus ancien Pending : c'est du
            // code moteur qui a perdu le fil, pas une partie légale. Bruyant plutôt que poli, comme
            // partout où deux lectures doivent s'accorder.
            throw new \LogicException(sprintf(
                'Rule 383.3.a: chain item "%s" is suspended on an optional cost but is not the oldest Pending item.',
                $suspended->instanceId,
            ));
        }

        $cost = $this->costOf($board, $item)
            ?? throw new \LogicException(sprintf(
                'Rule 383.3.a: chain item "%s" is suspended on an optional cost its ability does not carry.',
                $item->instanceId,
            ));

        return new PendingOptionalCost($item, $cost, $this->poolCovers($board, $seatIndex, $cost));
    }

    /**
     * Le coût optionnel que la capacité de cet item porte, ou `null` quand elle n'en porte aucun.
     *
     * `null` couvre aussi un item qui n'est **pas** une capacité (une carte jouée) et une source
     * introuvable — trois absences que rien ne distingue ici, parce que l'appelant en tire la même
     * conséquence : il n'y a pas de question à poser.
     */
    public function costOf(Boardgame $board, ChainItem $item): ?CardCost
    {
        // 821.1.c — une capacité SYNTHÉTISÉE n'a aucun rang à compiler, et son coût ne se lit pas
        // sur sa source mais sur l'Equipment désigné. La branche est en tête parce que les deux
        // conditions s'excluent : un `sourceKeyword` exclut un `sourceAbilityIndex`.
        $weaponmastered = $this->weaponmaster->costOf($board, $item);

        if ($weaponmastered !== null) {
            return $weaponmastered;
        }

        if ($item->sourceAbilityIndex === null) {
            return null;
        }

        $card = $board->findCard($item->instanceId);

        if ($card === null) {
            return null;
        }

        return $this->effects->compileAbility(
            $card->cardId,
            $item->sourceAbilityIndex,
            $item->sourceAbilitySection,
        )->optionalBaseCost;
    }

    /**
     * **444.1** — le Rune Pool porte-t-il déjà ce que ce coût demande ?
     *
     * Voir {@see PendingOptionalCost} `#couvert-nest-pas-paye` : ce prédicat décide de ce qui est
     * **offert**, jamais de ce qui se produit.
     */
    public function poolCovers(Boardgame $board, int $seatIndex, CardCost $cost): bool
    {
        $player = $board->player($seatIndex);

        if ($player->energy() < $cost->energy) {
            return false;
        }

        $domain = $cost->powerDomain();

        return $domain === null || ($player->powerPool()[$domain] ?? 0) >= $cost->power;
    }
}
