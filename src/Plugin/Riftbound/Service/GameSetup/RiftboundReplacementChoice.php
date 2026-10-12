<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Action\AppliedMoveCosts;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Replacement\KillingReplacementView;
use App\Plugin\Riftbound\Game\Play\CardCost;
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
 * ## Deux verbes, l'instance de l'objet qui allait mourir, et les taps de la 445.2.c
 *
 * `replace:accept:{instance}` et `replace:decline:{instance}` — la forme de `rescost:` (383.3.a.3),
 * sous un préfixe à lui parce que la question n'est posée par AUCUNE résolution : elle est posée
 * avant le pas rejoué ({@see \App\Plugin\Riftbound\Game\Replacement\ReplacementChoices}
 * `#rejouer-le-pas`). Le budget est le Rune Pool, jamais les sources : le contrôleur tape ses runes
 * pendant l'attente (445.2.c, les `add:` que la même offre porte), et `accept` n'est offert que quand
 * le pool couvre le coût ET que la source peut s'épuiser (415) — une offre doit être vraie.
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
        // 445.2.c — la base MARQUÉE (`undoable`), celle que l'attente de paiement lit aussi
        // (`RiftboundSeatOffer` `#annulation-offerte`) : un seul écrivain des taps offerts.
        private RiftboundSeatOffer $seatOffer,
        // 372 (task-175) — les Replacements parmi lesquels on choisit se servent en CANDIDATES
        // (`#lordre-des-remplacements`), décrites comme toute carte désignable.
        private RiftboundHandView $hands,
        // 204.4 (task-229) — la taxe d'un Move par effet, recalculée de la clef de la question
        // (`ReplacementSite` `#le-site-dune-taxe`) : rien du coût n'est stocké.
        private AppliedMoveCosts $taxes,
    ) {
    }

    /**
     * <a id="lordre-des-remplacements"></a>
     * **372 (task-175) — la question d'ORDRE : laquelle de ces candidates s'applique.** La même
     * question que la 371.2.a (`replacementChoices`, ⚖️ n°1 option A) avec N réponses au lieu de deux :
     * une candidate par Replacement (`choice:{rang}:{clef}`, le rang {@see self::ORDER_RANK}) — sa source
     * quand elle est sur le Board, l'entrée retardée sinon —, plus `decline` quand tous sont optionnels.
     * Un optionnel n'est servi que quand le pool le couvre (les taps de la 445.2.c restent offerts), la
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
     * <a id="une-reponse-par-unite"></a>
     * **204.3 dans 371.2 (task-229) — appliquer EN TUANT cette unité** : un coût de Kill laisse au contrôleur le choix
     * de l'unité (`ReplacementCost` `#tuer-une-unite-amie`), donc `accept` se sert une fois par unité que le coût
     * peut tuer — aucune unité, aucun `accept` (`#une-offre-doit-etre-vraie`).
     */
    public static function acceptKillingActionId(string $instanceId, string $victimInstanceId): string
    {
        return sprintf('%s:accept:%s:%s', self::PREFIX, $instanceId, $victimInstanceId);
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
            $required->site->servesNoCost() ? $required->sourceInstanceId : null,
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
        // `ReplacementSite` `#le-site-dune-taxe` (task-229) — rien ne pourrait payer la taxe : le Move tombe sans
        // question (204.4.c, `#une-offre-doit-etre-vraie`).
        if ($required->site === ReplacementSite::AppliedCost) {
            $tax = $required->cost?->resources;

            return $tax !== null && $this->couldEverPayCost($board, $tax, $required->seatIndex) ? null : false;
        }

        // `#la-creation-dun-jeton` (task-209) — rien à payer : appliquer est toujours possible, donc on demande.
        if ($required->site->servesNoCost()) {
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
     * **371.2.a / 445.2.c — les gestes offerts au siège attendu**, ou `null` quand aucune question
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
        if ($question->site->servesNoCost()) {
            return ['question' => $question, 'actions' => [
                $this->action(self::acceptActionId($question->instanceId), '371.2.a'),
                $this->action(self::declineActionId($question->instanceId), '371.2.b'),
            ]];
        }

        $base = $this->seatOffer->of($board, $question->seatIndex)['base'];
        $actions = $this->turnActions->forPayment($base);

        // <a id="la-taxe-dun-move"></a>
        // 204.4.b / 204.4.c (task-229) — la taxe d'un Move par effet : les taps (445.2.c), `accept` quand le pool la
        // couvre, `decline` toujours (le Move tombe, le reste du pas continue).
        if ($question->site === ReplacementSite::AppliedCost) {
            $tax = $this->taxOf($board, $question);

            if ($tax !== null && $this->poolCovers($board, $tax, $question->seatIndex)) {
                $actions[] = $this->action(self::acceptActionId($question->instanceId), '204.4.b');
            }

            $actions[] = $this->action(self::declineActionId($question->instanceId), '204.4.c');

            return ['question' => $question, 'actions' => $actions];
        }

        $ordered = $this->ordered($board, $question->instanceId);

        if ($ordered !== []) {
            return ['question' => $question, 'actions' => [...$actions, ...$this->orderActions($board, $question, $ordered)]];
        }

        $applicable = $this->applicable($board, $question->instanceId);

        if ($applicable?->replacement->optionalCost?->killsAFriendlyUnit === true) {
            // `#une-reponse-par-unite` — une réponse par unité que le coût peut tuer, si le reste du coût est couvert.
            $actions = [...$actions, ...$this->killingAccepts($board, $question, $applicable)];
        } elseif ($this->covered($board, $question)) {
            $actions[] = $this->action(self::acceptActionId($question->instanceId), '371.2.a');
        }

        $actions[] = $this->action(self::declineActionId($question->instanceId), '371.2.a');

        return ['question' => $question, 'actions' => $actions];
    }

    /**
     * `#une-reponse-par-unite` — les `accept` d'un Replacement payé par un Kill : un par unité, décrite comme toute
     * carte désignable (le panneau la montre), `[]` quand le pool ne couvre pas le reste du coût.
     *
     * @return list<array<string, mixed>>
     */
    private function killingAccepts(Boardgame $board, ReplacementQuestion $question, ApplicableDeathReplacement $applicable): array
    {
        if (!$this->honoured($board, $applicable, $question->seatIndex)) {
            return [];
        }

        $accepts = [];

        foreach ($this->victims($board, $applicable, $question->instanceId) as $victim) {
            $described = $this->hands->describe([$victim])[0];
            $accepts[] = [
                ...$this->action(self::acceptKillingActionId($question->instanceId, $victim->instanceId), '371.2.a'),
                'instanceId' => $victim->instanceId,
                'cardId' => (string) $described['cardId'],
                'name' => (string) $described['name'],
                'kills' => $victim->instanceId,
            ];
        }

        return $accepts;
    }

    /**
     * `DeathReplacements` `#les-unites-a-tuer` — les unités que le coût de ce Replacement peut tuer.
     *
     * @return list<CardInstance>
     */
    private function victims(Boardgame $board, ApplicableDeathReplacement $applicable, string $instanceId): array
    {
        $dying = $board->findCard($instanceId);

        return $dying === null ? [] : $this->replacements->killCostVictims($board, $applicable, $dying);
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
            fn (ApplicableDeathReplacement $applicable): bool => $this->honoured($board, $applicable, $question->seatIndex)
                && $this->hasVictim($board, $applicable, $question->instanceId),
        ));
        $actions = [];

        $position = 0;

        foreach ($offered as $applicable) {
            $described = $this->hands->describe([$this->candidateOf($board, $applicable)])[0];
            $candidate = [
                'type' => AwaitingKind::Choice->value,
                'rule' => '372',
                'stepIndex' => self::ORDER_RANK,
                'instanceId' => $applicable->key(),
                'cardId' => (string) $described['cardId'],
                'name' => (string) $described['name'],
            ];

            // `#une-reponse-par-unite` (task-229) — un Replacement payé par un Kill se sert une fois par unité à tuer.
            $kills = $applicable->replacement->optionalCost?->killsAFriendlyUnit === true
                ? array_map(static fn (CardInstance $victim): string => $victim->instanceId, $this->victims($board, $applicable, $question->instanceId))
                : [null];

            foreach ($kills as $victim) {
                $actions[] = [
                    'id' => RiftboundChoiceActions::actionId(self::ORDER_RANK, $applicable->key().($victim === null ? '' : '>'.$victim)),
                    ...$candidate,
                    ...($victim === null ? [] : ['kills' => $victim]),
                    'position' => $position++,
                ];
            }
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
     * aucune (393) — la carte qui l'a posée, sous la clef de l'entrée (le panneau la rend en face).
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
        $kills = null;

        foreach ($outstanding['actions'] as $action) {
            $chosen = $action['id'] === $actionId && ($action['rule'] ?? null) === '372' ? (string) $action['instanceId'] : $chosen;
            $kills = $action['id'] === $actionId && is_string($action['kills'] ?? null) ? $action['kills'] : $kills;
        }

        // 372 — la clef du Replacement retenu ; 371.2.a — oui ou non ; schéma 1.105 — l'unité qu'un coût de Kill
        // tue (`ReplacementChoices` `#lunite-tuee`).
        $applies = $chosen ?? ($kills !== null || $actionId === self::acceptActionId($question->instanceId));
        $applies = $kills === null ? $applies : ['applies' => $chosen ?? true, 'kills' => $kills];
        $board->replacementChoices()->answer($applies);

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: $question->site === ReplacementSite::AppliedCost ? '204.4.c' : ($chosen === null ? '371.2.a' : '372'),
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: ['instanceId' => $question->instanceId, 'applies' => $applies],
        );
    }

    /** La règle que la question ouverte cite : la 204.4.c sur une taxe, la 372 sur une question d'ordre, la 371.2.a sinon. */
    public function rule(Boardgame $board): string
    {
        $question = $board->replacementChoices()->question();

        if ($question?->site === ReplacementSite::AppliedCost) {
            return '204.4.c';
        }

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
        if ($question !== null && $question->site->servesNoCost()) {
            return ['replacement' => [
                'instanceId' => $question->instanceId,
                'sourceInstanceId' => $question->sourceInstanceId,
                'cost' => null,
                'site' => $question->site->value,
            ]];
        }

        // `#la-taxe-dun-move` — l'unité, sa destination, la source qui taxe et la taxe.
        if ($question !== null && $question->site === ReplacementSite::AppliedCost) {
            $tax = $this->taxOf($board, $question);

            return ['replacement' => [
                'instanceId' => $question->instanceId,
                'sourceInstanceId' => $question->sourceInstanceId,
                'cost' => $tax === null ? null : [
                    'energy' => $tax->energy,
                    'power' => $tax->power,
                    'domains' => $tax->domains,
                    'anyPower' => $tax->anyPower,
                    'exhaustsSource' => false,
                    'killsAFriendlyUnit' => false,
                ],
                'site' => $question->site->value,
                'destination' => AppliedMoveCosts::destinationOf($question->instanceId)?->id(),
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
                    'killsAFriendlyUnit' => $cost->killsAFriendlyUnit,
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

        if ($question->site === ReplacementSite::AppliedCost) {
            $tax = $this->taxOf($board, $question);

            return $tax === null ? null : new ReplacementCost($tax);
        }

        foreach ($this->ordered($board, $question->instanceId) as $applicable) {
            if ($applicable->replacement->optionalCost !== null) {
                return $applicable->replacement->optionalCost;
            }
        }

        return $this->applicable($board, $question->instanceId)?->replacement->optionalCost;
    }

    /**
     * **Ce que la politique d'un Replacement payé par un Kill voit** (`KillsWeakestFriendlyUnitPolicy`, task-229) :
     * les `accept` servis, chacun avec la Might courante de son unité ; `null` quand la question ouverte n'en est pas un.
     */
    public function killingView(Boardgame $board): ?KillingReplacementView
    {
        $outstanding = $this->outstanding($board);
        $question = $outstanding['question'] ?? null;
        $applicable = $question === null ? null : $this->applicable($board, $question->instanceId);

        if ($outstanding === null || $question === null
            || $applicable?->replacement->optionalCost?->killsAFriendlyUnit !== true
        ) {
            return null;
        }

        $kills = [];

        foreach ($outstanding['actions'] as $action) {
            $victim = is_string($action['kills'] ?? null) ? $board->findCard($action['kills']) : null;

            if ($victim !== null) {
                $kills[] = [
                    'actionId' => (string) $action['id'],
                    'instanceId' => $victim->instanceId,
                    'might' => $this->replacements->mightOf($board, $victim) ?? 0,
                ];
            }
        }

        return new KillingReplacementView($question->seatIndex, $question->instanceId, $kills, self::declineActionId($question->instanceId));
    }

    private function covered(Boardgame $board, ReplacementQuestion $question): bool
    {
        $applicable = $this->applicable($board, $question->instanceId);

        return $applicable !== null && $applicable->replacement->optionalCost !== null
            && $this->honoured($board, $applicable, $question->seatIndex);
    }

    /** 445.1 / 415 — le pool couvre-t-il MAINTENANT ce Replacement (vrai pour un obligatoire) ? */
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

    /** `#une-reponse-par-unite` — un coût de Kill a-t-il une unité à tuer pour la mort de cette instance ? */
    private function hasVictim(Boardgame $board, ApplicableDeathReplacement $applicable, string $instanceId): bool
    {
        return $applicable->replacement->optionalCost?->killsAFriendlyUnit !== true
            || $this->victims($board, $applicable, $instanceId) !== [];
    }

    /** `#la-taxe-dun-move` — la taxe que la question ouverte attend, recalculée de sa clef (`AppliedMoveCosts` `#la-clef`). */
    private function taxOf(Boardgame $board, ReplacementQuestion $question): ?CardCost
    {
        $destination = AppliedMoveCosts::destinationOf($question->instanceId);

        return $destination === null ? null : ($this->taxes->taxOn($board, $question->seatIndex, $destination)['cost'] ?? null);
    }

    /** 445.1 — le pool de ce siège couvre-t-il MAINTENANT ce coût ? */
    private function poolCovers(Boardgame $board, CardCost $cost, int $seatIndex): bool
    {
        $player = $board->player($seatIndex);
        $for = Payable::other($board->showdown() !== null);

        return $cost->coveredBy($player->spendableEnergy($for), $player->spendablePower($for));
    }

    /** `#une-offre-doit-etre-vraie` — ce coût pourrait-il être payé, runes à taper comprises ? */
    private function couldEverPayCost(Boardgame $board, CardCost $cost, int $seatIndex): bool
    {
        $player = $board->player($seatIndex);
        $for = Payable::other($board->showdown() !== null);

        return $this->solver->isPayable(
            $cost,
            $this->sources->on($this->baseView->of($board, $seatIndex)),
            $player->spendableEnergy($for),
            $player->spendablePower($for),
        );
    }

    /**
     * **Le tap qu'un siège CPU fait pour couvrir la taxe ouverte** (`#tape-puis-pose`, task-229), ou `null` quand le
     * pool la couvre déjà ou que rien ne pourrait la couvrir : la première source de l'option que la politique de
     * paiement du profil retient, la stance de `RiftboundAdvanceSession::payPending()` `#une-rune-par-pas`.
     */
    public function taxTap(Boardgame $board, \App\Plugin\Riftbound\Game\Decision\Payment\PaymentPolicy $payment): ?string
    {
        $question = $board->replacementChoices()->question();
        $tax = $question === null || $question->site !== ReplacementSite::AppliedCost ? null : $this->taxOf($board, $question);

        if ($question === null || $tax === null || $this->poolCovers($board, $tax, $question->seatIndex)) {
            return null;
        }

        $player = $board->player($question->seatIndex);
        $for = Payable::other($board->showdown() !== null);
        $options = $this->solver->options(
            $tax,
            $this->sources->on($this->baseView->of($board, $question->seatIndex)),
            $player->spendableEnergy($for),
            $player->spendablePower($for),
        );
        $source = $options === [] ? null : ($payment->choose($options)->sources[0] ?? null);

        return $source === null ? null : RiftboundTurnActions::actionId($source->mode->value, $source->instanceId);
    }

    private function couldPay(Boardgame $board, ReplacementChoiceRequired $required): bool
    {
        $applicable = $this->applicable($board, $required->instanceId);

        return $applicable !== null && $required->cost !== null && $this->couldEverPay($board, $applicable, $required->seatIndex)
            && $this->hasVictim($board, $applicable, $required->instanceId);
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
            fn (ApplicableDeathReplacement $applicable): bool => $this->couldEverPay($board, $applicable, $seatIndex)
                && $this->hasVictim($board, $applicable, $instanceId),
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
