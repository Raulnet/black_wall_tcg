<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\Payable;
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

        return new PendingOptionalCost(
            $item,
            $cost,
            $this->payable($board, $seatIndex, $item, $cost),
            $this->playsItsSource($board, $item),
        );
    }

    /**
     * **420.3 — la capacité de cet item JOUE-t-elle sa propre source ?** ({@see PendingOptionalCost}
     * `#elle-joue-sa-source`) : un pas de Limited Play posé sur la source (« *play me* »).
     */
    private function playsItsSource(Boardgame $board, ChainItem $item): bool
    {
        $card = $board->findCard($item->sourceInstanceId());

        if ($item->sourceAbilityIndex === null || $card === null) {
            return false;
        }

        $effect = $this->effects->compileAbility(
            $item->borrowedCardId ?? $card->cardId,
            $item->sourceAbilityIndex,
            $item->sourceAbilitySection,
        )->effect;

        foreach ($effect === null ? [] : $effect->steps as $step) {
            if ($step->onSource && $step->isLimitedPlay()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Le coût optionnel que la capacité de cet item porte, ou `null` quand elle n'en porte aucun.
     *
     * `null` couvre aussi un item qui n'est **pas** une capacité (une carte jouée) et une source
     * introuvable — trois absences que rien ne distingue ici, parce que l'appelant en tire la même
     * conséquence : il n'y a pas de question à poser.
     */
    public function costOf(Boardgame $board, ChainItem $item): ?ActivationCosts
    {
        // 821.1.c — une capacité SYNTHÉTISÉE n'a aucun rang à compiler, et son coût ne se lit pas
        // sur sa source mais sur l'Equipment désigné. La branche est en tête parce que les deux
        // conditions s'excluent : un `sourceKeyword` exclut un `sourceAbilityIndex`.
        //
        // 821.1.c.4 / 357.2 — `WeaponmasterEquip` rend un `CardCost` et **jamais** un coût non
        // standard : il refuse déjà un `[Equip]` qui en porte un, et la 821.1.c.6 fait payer le
        // coût sans activer la capacité. L'envelopper ici est donc exact, pas un élargissement.
        $weaponmastered = $this->weaponmaster->costOf($board, $item);

        if ($weaponmastered !== null) {
            return new ActivationCosts($weaponmastered);
        }

        if ($item->sourceAbilityIndex === null) {
            return null;
        }

        $card = $board->findCard($item->sourceInstanceId());

        if ($card === null) {
            return null;
        }

        return $this->effects->compileAbility(
            // 479.3 (task-149) — le TEXTE d'une capacité empruntée (`ChainItem` `#la-capacite-empruntee`).
            $item->borrowedCardId ?? $card->cardId,
            $item->sourceAbilityIndex,
            $item->sourceAbilitySection,
        )->optionalBaseCost;
    }

    /**
     * <a id="a-qui-la-question"></a>
     * **412.1 — à QUEL siège la question du « *you may* » est posée** (383.3.a).
     *
     * ```
     * 412.1. Game Actions may be the responsibility of up to one player. The player that performs
     *        the Game Action is responsible for it.
     * ```
     *
     * Le contrôleur, **sauf** quand ce que le coût débloque est accompli par le siège du FAIT :
     * « *When a player plays a unit here, **THEY** may pay [1] to [Buff] it* » (`Valley of Idols`)
     * est une capacité d'un Battlefield, dont le contrôleur est qui le TIENT (190.2) — et le fait
     * vient d'en face une fois sur deux. Poser la question au contrôleur ferait payer le mauvais
     * pool et décider le mauvais joueur, silencieusement.
     *
     * **Ce qui décide est le pas que le coût DÉBLOQUE et jamais le coût lui-même** : la 383.3.a ne
     * dit rien du responsable, c'est la 412.1 qui le nomme sur l'ACTION
     * ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#le-siege-du-fait-accomplit`). Un item
     * qu'aucun fait n'a fait partir retombe sur son contrôleur, la stance d'`actingSeat()`.
     */
    public function askedSeat(Boardgame $board, ChainItem $item): int
    {
        if ($item->sourceAbilityIndex === null || $item->identity->seat === null) {
            return $item->controllerIndex;
        }

        $card = $board->findCard($item->sourceInstanceId());

        if ($card === null) {
            return $item->controllerIndex;
        }

        $effect = $this->effects->compileAbility(
            // 479.3 (task-149) — le TEXTE d'une capacité empruntée (`ChainItem` `#la-capacite-empruntee`).
            $item->borrowedCardId ?? $card->cardId,
            $item->sourceAbilityIndex,
            $item->sourceAbilitySection,
        )->effect;

        foreach ($effect === null ? [] : $effect->steps as $step) {
            if ($step->byPlayerOfEvent) {
                return $item->identity->seat;
            }
        }

        return $item->controllerIndex;
    }

    /**
     * **358.2 — ce coût est-il payable MAINTENANT, dans ses trois colonnes ?**
     *
     * ```
     * 358.2. … a player cannot pay a cost they cannot afford.
     * ```
     *
     * Voir {@see PendingOptionalCost} `#trois-colonnes-un-booleen` : ce prédicat décide de ce qui
     * est **offert**, jamais de ce qui se produit, et les trois colonnes de la 356.7 y répondent
     * ensemble — la 358.2 les demande toutes, et ce moteur ne sait pas défaire un paiement à
     * moitié fait ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#deux-familles`).
     */
    public function payable(Boardgame $board, int $seatIndex, ChainItem $item, ActivationCosts $cost): bool
    {
        return $this->poolCovers($board, $seatIndex, $cost->resources)
            && $this->sourceCanPay($board, $item, $cost->nonStandard)
            // 730.2 — l'XP est marqué sur le JOUEUR (729.1), donc c'est lui qu'on interroge et
            // jamais la source. `0` ne demande rien et passe.
            && $board->player($seatIndex)->xp() >= $cost->xp
            // 383.3.a + 383.3.b — « *you may discard 1 to …* » (`RiftboundEffectCompiler`
            // `#you-may-discard`) : dire oui promet la défausse qui suit, donc une main trop petite
            // ne se voit pas offrir « payer » — une offre doit être vraie.
            && $board->player($seatIndex)->hand->count() >= $this->discardDue($board, $item);
    }

    /** Les cartes qu'un oui fera défausser (`#you-may-discard`), `0` pour tout autre coût optionnel. */
    private function discardDue(Boardgame $board, ChainItem $item): int
    {
        $card = $item->sourceAbilityIndex === null ? null : $board->findCard($item->sourceInstanceId());

        if ($card === null) {
            return 0;
        }

        $baseCost = $this->effects->compileAbility(
            $item->borrowedCardId ?? $card->cardId,
            (int) $item->sourceAbilityIndex,
            $item->sourceAbilitySection,
        )->baseCost;

        // 441.3.a (task-197) — « *you may [Burn 1] to …* » ne défausse rien : un Burn se paie toujours
        // (441.4, Burn Out compris), donc seule la défausse borne l'offre.
        return $baseCost === null || $baseCost->steps[0]->effect !== ExecutableEffect::Discard
            ? 0
            : (int) $baseCost->steps[0]->amount;
    }

    /**
     * **445.1** — le Rune Pool porte-t-il déjà ce que ce coût demande ?
     */
    public function poolCovers(Boardgame $board, int $seatIndex, CardCost $cost): bool
    {
        $player = $board->player($seatIndex);
        // 377.2.b — un coût de base (383.3.b) n'est ni un jeu ni une activation : aucune poche
        // d'ACTION ne l'admet, une poche de MOMENT le peut ({@see Payable} `#trois-formes`). La
        // MÊME question que `PlayCard::payOptionalBaseCost()` pose avant de payer, sans quoi
        // l'offre porterait « payer » sur un pool que le paiement refuserait.
        $for = Payable::other($board->showdown() !== null);

        // `CardCost` `#un-seul-lecteur` — la MÊME arithmétique que celle du paiement
        // (`PlayCard::payOptionalBaseCost()`), et c'est elle seule qui compte l'universel (163.2.b)
        // en renfort de la couleur demandée. Depuis la task-126 un coût optionnel peut porter un
        // `[A]` (135.2.e.5), que la lecture du seul domaine ne voyait pas — l'offre aurait alors
        // porté « payer » sur un pool que le paiement refuse.
        return $cost->coveredBy($player->spendableEnergy($for), $player->spendablePower($for));
    }

    /**
     * **357.2 — la SOURCE peut-elle payer avec elle-même ?**
     *
     * Les mêmes trois questions que `RiftboundActivations` `#completable` pose avant d'offrir une
     * capacité activée, et que `PlayCard::assertNonStandardCostsPayable()` double à l'exécution :
     * la 415.4 pour un épuisement, la 702.2.b.1 pour un compteur absent, et rien pour un `kill`
     * qu'un objet du Board peut toujours subir (429.1.a.1).
     *
     * **Une source introuvable ne peut rien payer**, et c'est le seul cas que les deux autres
     * lecteurs n'ont pas : la 383.3 pose l'item toute seule, donc une source morte entre le
     * déclenchement et la question laisse un coût que personne ne portera — le contrôleur décline,
     * ce qui est la seule sortie que la 383.3.a lui laisse de toute façon.
     *
     * @param list<ActivationCost> $costs
     */
    private function sourceCanPay(Boardgame $board, ChainItem $item, array $costs): bool
    {
        if ($costs === []) {
            return true;
        }

        $source = $board->findCard($item->sourceInstanceId());

        if ($source === null) {
            return false;
        }

        foreach ($costs as $cost) {
            $payable = match ($cost) {
                // 415.4 / 415.1.b — un objet déjà épuisé ne peut pas l'être une seconde fois.
                ActivationCost::Exhaust => !$source->isExhausted(),
                // 702.2.b.1 — « *A buff cannot be spent from a Unit that does not have a buff.* »
                ActivationCost::SpendBuff => $source->isBuffed(),
                // 429.1.a.1 — rien n'empêche un objet du Board de mourir.
                ActivationCost::Kill => true,
                // 428.2 — rien n'empêche un objet du Board d'être banni.
                ActivationCost::Banish => true,
                // 443.1.a.1 — « *will do nothing* » sur un objet qui n'est pas Empowered.
                ActivationCost::Disempower => $source->isEmpowered(),
            };

            if (!$payable) {
                return false;
            }
        }

        return true;
    }
}
