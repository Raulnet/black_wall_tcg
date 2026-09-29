<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\ApplicableDeathReplacement;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacements;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementCost;
use App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **371.2.a — la question d'un Replacement OPTIONNEL, posée à son contrôleur** (task-160, `The Boss`,
 * `Unlicensed Armory`) : appliquer, ou laisser mourir.
 *
 * ```
 * 371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
 *          Replacement Effect may choose to apply it to the event.
 * 374.     A Replacement Effect's controller is the player that controls the source …
 * ```
 *
 * <a id="deux-verbes"></a>
 * ## Deux verbes, l'instance de l'objet qui allait mourir, et les taps de la 444.2.c
 *
 * `replace:accept:{instance}` et `replace:decline:{instance}` — la forme de `rescost:` (383.3.a.3),
 * sous un préfixe à lui parce que la question n'est posée par AUCUNE résolution : elle est posée
 * avant le pas rejoué ({@see \App\Plugin\Riftbound\Game\Replacement\ReplacementChoices}
 * `#rejouer-le-pas`). Le budget est le Rune Pool, jamais les sources : le contrôleur tape ses runes
 * pendant l'attente (444.2.c, les `add:` que la même offre porte), et `accept` n'est offert que quand
 * le pool couvre le coût ET que la source peut s'épuiser (414) — une offre doit être vraie.
 *
 * <a id="une-offre-doit-etre-vraie"></a>
 * ## Une question sans réponse possible ne se pose pas
 *
 * Quand ni le pool ni les runes ne pourraient couvrir le coût, appliquer est impossible et décliner
 * est la seule issue : le moteur ne demande rien et retient `false` ({@see self::pose()}). Répondre
 * « non » à la place du joueur est ici constater qu'il n'a pas de « oui » ; répondre « oui » à sa
 * place n'arrive jamais (371.2.a).
 */
final readonly class RiftboundReplacementChoice
{
    public const PREFIX = 'replace';

    public function __construct(
        private DeathReplacements $replacements,
        private RiftboundBaseView $baseView,
        private RiftboundPaymentSources $sources,
        private PaymentSolver $solver,
        private RiftboundTurnActions $turnActions,
        // 444.2.c — la base MARQUÉE (`undoable`), celle que l'attente de paiement lit aussi
        // (`RiftboundSeatOffer` `#annulation-offerte`) : un seul écrivain des taps offerts.
        private RiftboundSeatOffer $seatOffer,
    ) {
    }

    public static function acceptActionId(string $instanceId): string
    {
        return sprintf('%s:accept:%s', self::PREFIX, $instanceId);
    }

    public static function declineActionId(string $instanceId): string
    {
        return sprintf('%s:decline:%s', self::PREFIX, $instanceId);
    }

    /**
     * **La question, ou la décision prise sans elle** (`#une-offre-doit-etre-vraie`) : `true` quand une
     * question est posée, `false` quand le moteur a retenu « décliné » parce que rien ne pourrait payer.
     */
    public function pose(
        Boardgame $board,
        ReplacementChoiceRequired $required,
        ?string $replayActionId,
        ?int $replaySeat,
    ): bool {
        if (!$this->couldPay($board, $required)) {
            $board->replacementChoices()->decide($required->instanceId, false);

            return false;
        }

        $board->replacementChoices()->ask(new ReplacementQuestion(
            $required->instanceId,
            $required->seatIndex,
            $replayActionId,
            $replaySeat,
        ));

        return true;
    }

    /**
     * **371.2.a / 444.2.c — les gestes offerts au siège attendu**, ou `null` quand aucune question
     * n'est ouverte : les taps de ses runes, `accept` si le pool couvre et que la source est prête,
     * `decline` toujours.
     *
     * @return array{question: ReplacementQuestion, actions: list<array<string, mixed>>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $question = $board->replacementChoices()->question();

        if ($question === null) {
            return null;
        }

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer->of($board, $question->seatIndex)['base'];
        $actions = $this->turnActions->forPayment($base);

        if ($this->covered($board, $question)) {
            $actions[] = $this->action(self::acceptActionId($question->instanceId), '371.2.a');
        }

        $actions[] = $this->action(self::declineActionId($question->instanceId), '371.2.a');

        return ['question' => $question, 'actions' => $actions];
    }

    /**
     * **371.2.a — le contrôleur tranche.** La décision est retenue et le pas sera rejoué
     * (`#rejouer-le-pas`) ; rien ne meurt ni ne se paie ici.
     *
     * @throws SessionActionRefusedException
     */
    public function answer(Boardgame $board, int $seatIndex, string $actionId): TurnTaskOutcome
    {
        $outstanding = $this->outstanding($board);
        $offered = array_column($outstanding['actions'] ?? [], 'id');

        if ($outstanding === null || !in_array($actionId, $offered, true)
            || $outstanding['question']->seatIndex !== $seatIndex
        ) {
            throw new SessionActionRefusedException(
                sprintf('"%s" is not a legal answer to this replacement right now.', $actionId),
                '371.2.a',
                RefusalCode::ActionNotOffered->value,
            );
        }

        $question = $outstanding['question'];
        $applies = $actionId === self::acceptActionId($question->instanceId);
        $board->replacementChoices()->answer($applies);

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: '371.2.a',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: ['instanceId' => $question->instanceId, 'applies' => $applies],
        );
    }

    /**
     * **Ce que l'attente DIT** — l'objet qui allait mourir, la source du Replacement et le coût. Rien
     * de privé : l'objet et la source sont sur le Board (107.1.d), le pool est public.
     *
     * @return array<string, mixed>
     */
    public function detail(Boardgame $board): array
    {
        $question = $board->replacementChoices()->question();
        $applicable = $question === null ? null : $this->applicable($board, $question->instanceId);
        $cost = $applicable?->replacement->optionalCost;

        return [
            'replacement' => [
                'instanceId' => $question?->instanceId,
                'sourceInstanceId' => $applicable?->source?->instanceId,
                'cost' => $cost === null ? null : [
                    'energy' => $cost->resources->energy,
                    'power' => $cost->resources->power,
                    'domains' => $cost->resources->domains,
                    'anyPower' => $cost->resources->anyPower,
                    'exhaustsSource' => $cost->exhaustsSource,
                ],
            ],
        ];
    }

    /** 371.2 — le coût du Replacement sur lequel la question est ouverte, `null` sans question. */
    public function cost(Boardgame $board): ?ReplacementCost
    {
        $question = $board->replacementChoices()->question();

        return $question === null ? null : $this->applicable($board, $question->instanceId)?->replacement->optionalCost;
    }

    /** 444.1 / 414 — le pool couvre-t-il MAINTENANT, et la source peut-elle s'épuiser ? */
    private function covered(Boardgame $board, ReplacementQuestion $question): bool
    {
        $applicable = $this->applicable($board, $question->instanceId);
        $cost = $applicable?->replacement->optionalCost;

        if ($applicable === null || $cost === null || !$this->sourceReady($applicable)) {
            return false;
        }

        $player = $board->player($question->seatIndex);
        $for = Payable::other($board->showdown() !== null);

        return $cost->resources->coveredBy($player->spendableEnergy($for), $player->spendablePower($for));
    }

    /** `#une-offre-doit-etre-vraie` — le pool, ou les runes que la 444.2.c laisse taper, suffiraient-ils ? */
    private function couldPay(Boardgame $board, ReplacementChoiceRequired $required): bool
    {
        $applicable = $this->applicable($board, $required->instanceId);

        if ($applicable === null || !$this->sourceReady($applicable)) {
            return false;
        }

        $player = $board->player($required->seatIndex);
        $for = Payable::other($board->showdown() !== null);

        return $this->solver->isPayable(
            $required->cost->resources,
            $this->sources->on($this->baseView->of($board, $required->seatIndex)),
            $player->spendableEnergy($for),
            $player->spendablePower($for),
        );
    }

    private function sourceReady(ApplicableDeathReplacement $applicable): bool
    {
        $cost = $applicable->replacement->optionalCost;

        return $cost === null || !$cost->exhaustsSource
            || ($applicable->source !== null && !$applicable->source->isExhausted());
    }

    private function applicable(Boardgame $board, string $instanceId): ?ApplicableDeathReplacement
    {
        $card = $board->findCard($instanceId);

        return $card === null ? null : $this->replacements->applicableFor($board, $card);
    }

    /** @return array{id: string, type: string, rule: string} */
    private function action(string $id, string $rule): array
    {
        return ['id' => $id, 'type' => AwaitingKind::Choice->value, 'rule' => $rule];
    }
}
