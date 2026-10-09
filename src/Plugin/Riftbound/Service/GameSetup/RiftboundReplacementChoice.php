<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\ApplicableDeathReplacement;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacements;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementCost;
use App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use App\Plugin\Riftbound\Game\ZoneId;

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
        // 372 (task-175) — les Replacements parmi lesquels on choisit se servent en CANDIDATES
        // (`#lordre-des-remplacements`), décrites comme toute carte désignable.
        private RiftboundHandView $hands,
    ) {
    }

    /**
     * <a id="lordre-des-remplacements"></a>
     * **372 (task-175) — la question d'ORDRE : laquelle de ces candidates s'applique.** La même
     * question que la 371.2.a (`replacementChoices`, ⚖️ n°1 option A) avec N réponses au lieu de deux :
     * une candidate par Replacement (`choice:{rang}:{clef}`, le rang {@see self::ORDER_RANK}) — sa source
     * quand elle est sur le Board, l'entrée retardée sinon —, plus `decline` quand tous sont optionnels.
     * Un optionnel n'est servi que quand le pool le couvre (les taps de la 444.2.c restent offerts), la
     * stance d'`accept`.
     */
    public const ORDER_RANK = 0;

    /**
     * `decided_by` d'un siège CPU qui applique la PREMIÈRE candidate servie d'une question d'ordre sans
     * « décliner » possible — un aveu nommé (ADR 0065), l'ordre de lecture et non un choix.
     */
    public const ORDER_POLICY = 'first_served_replacement';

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
        $decided = $this->decisionWithoutQuestion($board, $required);

        if ($decided !== null) {
            $board->replacementChoices()->decide($required->instanceId, $decided);

            return false;
        }

        $board->replacementChoices()->ask(new ReplacementQuestion(
            $required->instanceId,
            $required->seatIndex,
            $replayActionId,
            $replaySeat,
            $required->site,
            $required->site === ReplacementSite::TokenCreation ? $required->sourceInstanceId : null,
        ));

        return true;
    }

    /**
     * **La décision que le moteur retient SANS question** (`#une-offre-doit-etre-vraie`), ou `null`
     * quand il faut demander : `false` quand rien ne pourrait payer ; sur une question d'ordre (372),
     * la clef du seul Replacement applicable quand il est obligatoire (une réponse unique ne se pose
     * pas), `false` quand aucun ne l'est.
     */
    public function decisionWithoutQuestion(Boardgame $board, ReplacementChoiceRequired $required): bool|string|null
    {
        // `#la-creation-dun-jeton` (task-209) — rien à payer : appliquer est toujours possible, donc on demande.
        if ($required->site === ReplacementSite::TokenCreation) {
            return null;
        }

        if ($required->options === []) {
            return $this->couldPay($board, $required) ? null : false;
        }

        $possible = $this->possibleOrder($board, $required->instanceId, $required->seatIndex);

        if ($possible === []) {
            return false;
        }

        if (count($possible) === 1 && $possible[0]->replacement->optionalCost === null) {
            return $possible[0]->key();
        }

        return null;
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

        // <a id="la-creation-dun-jeton"></a>
        // 371.2.a (task-209) — la SECONDE sorte de question (`ReplacementSite` `#deux-sites`) : un jeton qui allait
        // naître, et un Replacement sans coût (`Zilean, Time Mage`). Rien à payer, donc aucun tap offert, et les
        // deux réponses le sont toujours — une offre vraie dans les deux sens.
        if ($question->site === ReplacementSite::TokenCreation) {
            return ['question' => $question, 'actions' => [
                $this->action(self::acceptActionId($question->instanceId), '371.2.a'),
                $this->action(self::declineActionId($question->instanceId), '371.2.b'),
            ]];
        }

        $base = $this->seatOffer->of($board, $question->seatIndex)['base'];
        $actions = $this->turnActions->forPayment($base);
        $ordered = $this->ordered($board, $question->instanceId);

        if ($ordered !== []) {
            return ['question' => $question, 'actions' => [...$actions, ...$this->orderActions($board, $question, $ordered)]];
        }

        if ($this->covered($board, $question)) {
            $actions[] = $this->action(self::acceptActionId($question->instanceId), '371.2.a');
        }

        $actions[] = $this->action(self::declineActionId($question->instanceId), '371.2.a');

        return ['question' => $question, 'actions' => $actions];
    }

    /**
     * `#lordre-des-remplacements` — une candidate par Replacement que le pool peut honorer maintenant,
     * puis `decline` quand aucun n'est obligatoire.
     *
     * @param list<ApplicableDeathReplacement> $ordered
     *
     * @return list<array<string, mixed>>
     */
    private function orderActions(Boardgame $board, ReplacementQuestion $question, array $ordered): array
    {
        $offered = array_values(array_filter(
            $ordered,
            fn (ApplicableDeathReplacement $applicable): bool => $this->honoured($board, $applicable, $question->seatIndex),
        ));
        $actions = [];

        foreach ($offered as $position => $applicable) {
            $described = $this->hands->describe([$this->candidateOf($board, $applicable)])[0];
            $actions[] = [
                'id' => RiftboundChoiceActions::actionId(self::ORDER_RANK, $applicable->key()),
                'type' => AwaitingKind::Choice->value,
                'rule' => '372',
                'stepIndex' => self::ORDER_RANK,
                'instanceId' => $applicable->key(),
                'cardId' => (string) $described['cardId'],
                'name' => (string) $described['name'],
                'position' => $position,
            ];
        }

        $mandatory = array_filter(
            $ordered,
            static fn (ApplicableDeathReplacement $applicable): bool => $applicable->replacement->optionalCost === null,
        );

        if ($mandatory === []) {
            $actions[] = $this->action(self::declineActionId($question->instanceId), '371.2.b');
        }

        return $actions;
    }

    /**
     * La carte qu'une candidate montre : la source sur le Board, ou — pour une entrée retardée, qui n'en a
     * aucune (392) — la carte qui l'a posée, sous la clef de l'entrée (le panneau la rend en face).
     */
    private function candidateOf(Boardgame $board, ApplicableDeathReplacement $applicable): CardInstance
    {
        if ($applicable->delayedId === null && $applicable->source !== null) {
            return $applicable->source;
        }

        $cardId = null;

        foreach ($board->delayedAbilities() as $entry) {
            $cardId = $entry->id === $applicable->delayedId ? $entry->address->cardId : $cardId;
        }

        return new CardInstance($applicable->key(), (string) $cardId, (int) $applicable->controllerIndex, (int) $applicable->controllerIndex, ZoneId::Base);
    }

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
        $chosen = null;

        foreach ($outstanding['actions'] as $action) {
            $chosen = $action['id'] === $actionId && ($action['rule'] ?? null) === '372' ? (string) $action['instanceId'] : $chosen;
        }

        // 372 — la clef du Replacement retenu ; 371.2.a — oui ou non.
        $applies = $chosen ?? $actionId === self::acceptActionId($question->instanceId);
        $board->replacementChoices()->answer($applies);

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: $chosen === null ? '371.2.a' : '372',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: ['instanceId' => $question->instanceId, 'applies' => $applies],
        );
    }

    /** La règle que la question ouverte cite : la 372 sur une question d'ordre, la 371.2.a sinon. */
    public function rule(Boardgame $board): string
    {
        $question = $board->replacementChoices()->question();

        return $question !== null && $this->ordered($board, $question->instanceId) !== [] ? '372' : '371.2.a';
    }

    /**
     * Ce que l'attente SERT : l'objet, la source et le coût d'un Replacement optionnel (371.2.a) ; sur
     * une question d'ORDRE (372), le rang et les candidates — la forme de toute désignation, que
     * `designate.js` marque sur le plateau ou rend en faces (`#lordre-des-remplacements`).
     *
     * @return array<string, mixed>
     */
    public function detail(Boardgame $board): array
    {
        $question = $board->replacementChoices()->question();
        $ordered = $question === null ? [] : $this->ordered($board, $question->instanceId);

        if ($question !== null && $ordered !== []) {
            $candidates = array_values(array_filter(
                $this->outstanding($board)['actions'] ?? [],
                static fn (array $action): bool => ($action['rule'] ?? null) === '372',
            ));

            return [
                'replacement' => ['instanceId' => $question->instanceId, 'sourceInstanceId' => null, 'cost' => null],
                'stepIndex' => self::ORDER_RANK,
                'candidates' => array_map(
                    static fn (array $action): array => [
                        'instanceId' => $action['instanceId'],
                        'cardId' => $action['cardId'],
                        'name' => $action['name'],
                    ],
                    $candidates,
                ),
            ];
        }

        // `#la-creation-dun-jeton` — le jeton qui allait naître, la source qui le copie, et aucun coût.
        if ($question !== null && $question->site === ReplacementSite::TokenCreation) {
            return ['replacement' => [
                'instanceId' => $question->instanceId,
                'sourceInstanceId' => $question->sourceInstanceId,
                'cost' => null,
                'site' => $question->site->value,
            ]];
        }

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

    /**
     * 371.2.a — le coût que la politique CPU lit ; sur une question d'ordre, celui du premier optionnel
     * servi (`RiftboundAdvanceSession` `#lordre-des-remplacements`).
     */
    public function cost(Boardgame $board): ?ReplacementCost
    {
        $question = $board->replacementChoices()->question();

        if ($question === null) {
            return null;
        }

        foreach ($this->ordered($board, $question->instanceId) as $applicable) {
            if ($applicable->replacement->optionalCost !== null) {
                return $applicable->replacement->optionalCost;
            }
        }

        return $this->applicable($board, $question->instanceId)?->replacement->optionalCost;
    }

    private function covered(Boardgame $board, ReplacementQuestion $question): bool
    {
        $applicable = $this->applicable($board, $question->instanceId);

        return $applicable !== null && $applicable->replacement->optionalCost !== null
            && $this->honoured($board, $applicable, $question->seatIndex);
    }

    /** 444.1 / 414 — le pool couvre-t-il MAINTENANT ce Replacement (vrai pour un obligatoire) ? */
    private function honoured(Boardgame $board, ApplicableDeathReplacement $applicable, int $seatIndex): bool
    {
        $cost = $applicable->replacement->optionalCost;

        if ($cost === null) {
            return true;
        }

        $player = $board->player($seatIndex);
        $for = Payable::other($board->showdown() !== null);

        return $applicable->sourceReady()
            && $cost->resources->coveredBy($player->spendableEnergy($for), $player->spendablePower($for));
    }

    private function couldPay(Boardgame $board, ReplacementChoiceRequired $required): bool
    {
        $applicable = $this->applicable($board, $required->instanceId);

        return $applicable !== null && $required->cost !== null && $this->couldEverPay($board, $applicable, $required->seatIndex);
    }

    /** `#une-offre-doit-etre-vraie` — ce Replacement pourrait-il être payé, runes à taper comprises ? */
    private function couldEverPay(Boardgame $board, ApplicableDeathReplacement $applicable, int $seatIndex): bool
    {
        $cost = $applicable->replacement->optionalCost;

        if ($cost === null) {
            return true;
        }

        $player = $board->player($seatIndex);
        $for = Payable::other($board->showdown() !== null);

        return $applicable->sourceReady() && $this->solver->isPayable(
            $cost->resources,
            $this->sources->on($this->baseView->of($board, $seatIndex)),
            $player->spendableEnergy($for),
            $player->spendablePower($for),
        );
    }

    /**
     * 372 — les Replacements que la question d'ordre pourrait appliquer : les obligatoires, et les
     * optionnels que le siège pourrait payer.
     *
     * @return list<ApplicableDeathReplacement>
     */
    private function possibleOrder(Boardgame $board, string $instanceId, int $seatIndex): array
    {
        return array_values(array_filter(
            $this->ordered($board, $instanceId),
            fn (ApplicableDeathReplacement $applicable): bool => $this->couldEverPay($board, $applicable, $seatIndex),
        ));
    }

    /**
     * 372 — les Replacements que le contrôleur de cet objet ordonne, ou `[]` (`DeathReplacements`
     * `#lordre-des-remplacements`).
     *
     * @return list<ApplicableDeathReplacement>
     */
    private function ordered(Boardgame $board, string $instanceId): array
    {
        $card = $board->findCard($instanceId);

        return $card === null ? [] : $this->replacements->choiceFor($board, $card)['ordered'];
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
