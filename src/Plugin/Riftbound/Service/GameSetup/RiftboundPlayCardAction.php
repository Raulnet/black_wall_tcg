<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * Jouer une carte, côté session — **ce qui résout le corpus et rien d'autre**.
 *
 * `PlayCard` est le Process of Play (353) comme fonction pure d'un plateau ; il reçoit un
 * `CardCost` et une `PaymentOption` et ne sait pas d'où ils viennent. Cette classe est le seul
 * endroit qui les résout, exactement comme `RiftboundApplySessionAction` résout déjà le domaine
 * d'une rune avant d'appeler `AddAbilities`. La frontière est la même parce que c'est la même :
 * sous `Game/`, aucun corpus.
 *
 * <a id="deux-commandes"></a>
 * ## Deux commandes, un ou deux pas
 *
 * | Commande | Ce qu'elle fait | Combien de pas |
 * |---|---|---|
 * | `play:{id}` avec une seule façon de payer | 354 → 359 → 337.2 → 340 : la carte finit sur le Board | **un** |
 * | `play:{id}` avec plusieurs | 354, 355, puis on s'arrête : l'item reste **Pending** et l'état est Closed | un, et la partie attend `pay` |
 * | `pay:{n}` | 357 → 359 → 337.2 → 340 | un |
 *
 * La première ligne est le cas normal et le seul que la découpe des pas justifie : **aucune fenêtre
 * d'opportunité ne s'ouvre** en jouant une unité (337.2, `ChainProcess` `#immediat`), donc rien ne
 * doit couper ce pas en deux. La seconde ligne n'est pas une fenêtre non plus — personne d'autre ne
 * peut agir, l'état est Closed et l'adversaire n'a pas Priority (312.1.b) — c'est une **Decision
 * Request** posée au joueur qui joue la carte, et la spec de la tranche la distingue explicitement
 * d'une fenêtre.
 */
final readonly class RiftboundPlayCardAction
{
    public function __construct(
        private RiftboundPlayableCards $playables,
        private RiftboundPaymentActions $paymentActions,
        private PlayCard $playCard,
    ) {
    }

    /**
     * 353 — le siège joue une carte de sa main.
     *
     * Rend `null` quand la partie s'arrête sur la 444 : l'item est Pending, le pas est écrit, et
     * c'est `pay()` qui finira. Un `TurnTaskOutcome` sinon, comme toute action discrétionnaire.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    public function play(Boardgame $board, int $seatIndex, string $instanceId, array $base): TurnTaskOutcome
    {
        $playable = $this->playables->find($board, $seatIndex, $base, $instanceId);

        if ($playable === null) {
            // La liste des actions légales a été construite par le même service quelques lignes
            // plus haut : si elle et lui cessent d'être d'accord, mieux vaut que ce soit bruyant.
            // 358.2 est le refus juste — ce qu'on ne peut pas payer, on ne peut pas le jouer.
            throw new TurnRuleViolationException(sprintf(
                'Rule 358.2: seat %d cannot play "%s" right now.',
                $seatIndex,
                $instanceId,
            ), '358.2', RefusalCode::CostNotPayable);
        }

        $this->playCard->begin(
            $board,
            $seatIndex,
            $playable->instanceId,
            $playable->kind,
            $playable->location(),
        );

        if ($playable->needsAPaymentDecision()) {
            // 444 — le joueur choisit. L'item reste Pending, l'état reste Closed (354.1), et
            // `awaitedSeat()` rend ce siège-ci par la 337.1 et non par Priority.
            return $this->outcome($board, $seatIndex, $playable, null, '353');
        }

        return $this->finish($board, $seatIndex, $playable, $playable->options[0]);
    }

    /**
     * 357 — le siège dit **comment** il paie, et la carte finit d'être jouée.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    public function pay(Boardgame $board, int $seatIndex, PaymentOption $option, array $base): TurnTaskOutcome
    {
        $playable = $this->playables->pending($board, $seatIndex, $base)
            ?? throw new TurnRuleViolationException(
                'Rule 337.1: there is no Pending Chain Item of yours to pay for.',
                '337.1',
                RefusalCode::NobodyIsAwaited,
            );

        return $this->finish($board, $seatIndex, $playable, $option);
    }

    /**
     * Les façons de payer que le siège doit départager, ou `[]` s'il n'a rien à payer.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<PaymentOption>
     */
    public function pendingOptions(Boardgame $board, int $seatIndex, array $base): array
    {
        $pending = $this->playables->pending($board, $seatIndex, $base);

        return $pending === null ? [] : $pending->options;
    }

    /**
     * @throws TurnRuleViolationException
     */
    private function finish(
        Boardgame $board,
        int $seatIndex,
        RiftboundPlayableCard $playable,
        PaymentOption $option,
    ): TurnTaskOutcome {
        $this->playCard->complete($board, $seatIndex, $playable->cost, $option);

        return $this->outcome($board, $seatIndex, $playable, $option, '359.2.c');
    }

    /**
     * Ce que le journal doit pouvoir raconter d'un pas de jeu de carte.
     *
     * Le Rune Pool **après** y figure pour la raison que `RiftboundApplySessionAction` donne déjà :
     * 166.3 dit qu'Energy et Power n'ont pas de marqueur physique, donc l'écrire est la seule façon
     * de relire une partie et de savoir ce qui était payable à ce moment-là.
     */
    private function outcome(
        Boardgame $board,
        int $seatIndex,
        RiftboundPlayableCard $playable,
        ?PaymentOption $option,
        string $rule,
    ): TurnTaskOutcome {
        $player = $board->player($seatIndex);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::playActionId($playable->instanceId),
            rule: $rule,
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'cardId' => $playable->cardId,
                'instanceId' => $playable->instanceId,
                'cost' => ['energy' => $playable->cost->energy, 'power' => $playable->cost->power],
                'location' => $playable->location()->id(),
                // `null` dit « le paiement n'est pas fait » et se distingue d'un paiement vide,
                // qui est celui d'une carte gratuite ou d'un pool qui suffisait déjà.
                'spent' => $option === null ? null : $this->paymentActions->spent($option),
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
            ],
        );
    }
}
