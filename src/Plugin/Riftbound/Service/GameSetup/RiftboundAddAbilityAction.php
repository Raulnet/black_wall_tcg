<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * Activer une capacité `[Add]` du plateau, côté session — **ce qui résout le corpus et rien
 * d'autre**, exactement comme `RiftboundPlayCardAction` le fait pour la 353.
 *
 * Cette moitié vivait dans `RiftboundApplySessionAction`, qui portait déjà les deux chemins (117 et
 * 411.1) et a gagné celui de la 353 : elle en est sortie **entière**, sans une ligne de règle
 * changée. Ce qu'elle garde est la frontière que `AddAbilities` impose — ce moteur-là est une
 * fonction pure d'un plateau et ne connaît aucun corpus, donc le montant ajouté et le domaine d'une
 * rune sont des **arguments**, résolus ici par la même vue qui a construit la liste des actions
 * légales.
 *
 * **Ce que la carte donne est résolu par la VUE, pas ici et pas dans le moteur.** La refaire
 * autrement serait la seule façon sûre de la faire différemment.
 */
final readonly class RiftboundAddAbilityAction
{
    public function __construct(
        private AddAbilities $abilities,
        private RiftboundBaseView $baseView,
    ) {
    }

    /**
     * L'une des deux capacités de la 164.2, ou l'annulation de l'une d'elles.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>, permanents?: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    public function perform(Boardgame $board, int $seat, string $verb, string $instanceId, array $base): TurnTaskOutcome
    {
        $card = $this->cardFor($base, $instanceId);

        if ($card === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 107.1.c: no card "%s" answers on this board.', $instanceId),
                '107.1.c',
                RefusalCode::CardNotOnBoard,
            );
        }

        $outcome = match (true) {
            // `RiftboundTurnActions` `#un-add-a-montant` (task-171) — `amount:{X}`, payé puis ajouté.
            str_starts_with($verb, RiftboundTurnActions::AMOUNT_VERB . ':') => $this->abilities->exhaustPaying(
                $board,
                $seat,
                $instanceId,
                (int) substr($verb, strlen(RiftboundTurnActions::AMOUNT_VERB) + 1),
                $this->anyAmount($card),
            ),
            default => $this->byVerb($board, $seat, $verb, $instanceId, $card),
        };

        $player = $board->player($seat);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::actionId($verb, $instanceId),
            rule: $verb === 'exhaust' || $verb === 'ready' || str_starts_with($verb, RiftboundTurnActions::AMOUNT_VERB . ':')
                ? '429.2'
                : '164.2.b',
            seatIndex: $seat,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            // Ce que le journal doit pouvoir raconter : quelle carte, et ce que le Rune Pool vaut
            // après — 166.3 dit qu'Energy et Power n'ont pas de marqueur physique, donc l'écrire
            // est la seule façon de relire une partie et de savoir ce qui était payable.
            detail: [
                'cardId' => $outcome->cardId,
                'instanceId' => $outcome->instanceId,
                'adds' => $card['adds'] ?? null,
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
                'floating' => $board->isFloatingRune($seat, $instanceId),
            ],
        );
    }

    /**
     * Les quatre gestes d'une capacité qui ajoute sans rien payer (164.2, 430.2).
     *
     * @param array<string, mixed> $card
     *
     * @throws TurnRuleViolationException
     */
    private function byVerb(Boardgame $board, int $seat, string $verb, string $instanceId, array $card): CardInstance
    {
        return match ($verb) {
            'exhaust' => $this->abilities->exhaust($board, $seat, $instanceId, $this->adds($card)),
            'ready' => $this->abilities->readyBack($board, $seat, $instanceId, $this->adds($card)),
            'recycle' => $this->abilities->recycle($board, $seat, $instanceId, $this->domain($card)),
            'takeback' => $this->abilities->takeBack($board, $seat, $instanceId, $this->domain($card)),
            default => throw new TurnRuleViolationException(
                sprintf('"%s" is not something a card on the board can do.', $verb),
                '316.5.a',
                RefusalCode::UnknownAbilityVerb,
            ),
        };
    }

    /**
     * `RiftboundActivatedAdds` `#un-montant-choisi` — l'unité que le geste multiplie.
     *
     * @param array<string, mixed> $card
     *
     * @throws TurnRuleViolationException
     */
    private function anyAmount(array $card): AddAbility
    {
        $adds = is_array($card['addsAnyAmount'] ?? null) ? $card['addsAnyAmount'] : null;

        if ($adds === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 204.3.b: card "%s" cannot pay any amount to add.', $card['cardId'] ?? '?'),
                '204.3.b',
                RefusalCode::CardAddsNothing,
            );
        }

        return new AddAbility((string) $adds['resource'], isset($adds['domain']) ? (string) $adds['domain'] : null);
    }

    /**
     * Ce que la carte ajoute quand on l'épuise — la vue l'a déjà résolu, on ne le refait pas.
     *
     * Une carte sans capacité `[Add]` ne devrait jamais arriver ici : l'appelant a vérifié que
     * l'identifiant figurait dans une liste que la même vue a construite. Le refus existe pour le
     * cas où les deux cesseraient d'être d'accord, et il vaut mieux qu'il soit bruyant.
     *
     * @param array<string, mixed> $card
     *
     * @throws TurnRuleViolationException
     */
    private function adds(array $card): AddAbility
    {
        $adds = is_array($card['adds'] ?? null) ? $card['adds'] : null;

        if ($adds === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 429.2: card "%s" has no ability that adds resources.', $card['cardId'] ?? '?'),
                '429.2',
                RefusalCode::CardAddsNothing,
            );
        }

        return new AddAbility($adds['resource'], $adds['domain'], $adds['amount']);
    }

    /**
     * Le domaine d'une rune qu'on recycle (164.2.b.1).
     *
     * Une rune dont le corpus ne dit pas le domaine ne peut pas produire de Power ; refuser est la
     * seule réponse honnête, en inventer un ferait payer un coût dans une couleur que la carte n'a
     * pas.
     *
     * @param array<string, mixed> $card
     *
     * @throws TurnRuleViolationException
     */
    private function domain(array $card): string
    {
        $domain = $this->baseView->domainOf($card);

        if ($domain === null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 164.2.b.1: no Domain is known for rune "%s".', $card['cardId'] ?? '?'),
                '164.2.b.1',
                RefusalCode::RuneDomainUnknown,
            );
        }

        return $domain;
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>, permanents?: list<array<string, mixed>>} $base
     *
     * @return array<string, mixed>|null
     */
    private function cardFor(array $base, string $instanceId): ?array
    {
        foreach ([...$base['adds'], ...$base['runes'], ...$base['floating'], ...($base['permanents'] ?? [])] as $card) {
            if (($card['instanceId'] ?? null) === $instanceId) {
                return $card;
            }
        }

        return null;
    }
}
