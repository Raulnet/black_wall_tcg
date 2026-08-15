<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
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
 *
 * <a id="reaction"></a>
 * ## Le même `play()` dans la fenêtre de Reactions, et c'est le point
 *
 * Depuis la task-12, une carte `[Reaction]` jouée pendant un Closed State passe par **cette
 * méthode-ci**, sans branche : la 338.1.a.4 le dit mot pour mot — « *The Card or Activated Ability
 * will be added to the chain as a Pending Item, **following the steps of playing a card*** ». Le
 * tableau ci-dessus vaut donc tel quel dans la fenêtre, paiement compris (444 y pose la même
 * Decision Request), et la seule différence tient dans un booléen que la carte porte : `isReaction`,
 * lu par `PlayCard::assertTiming()` pour la 338.1.a.2.
 *
 * Ce qui change en revanche est ce qui suit la finalisation : la 338.1.a.7 renvoie à l'étape 1, donc
 * la 337.4 accorde Priority au contrôleur du **nouvel** item et une **seconde** fenêtre s'ouvre
 * au-dessus de la première. Rien ici ne l'organise — c'est `ChainProcess::finalize()` qui le fait,
 * et le compteur de passes de la 339.1 repart de zéro parce que `Chain::push()` le remet à zéro.
 */
final readonly class RiftboundPlayCardAction
{
    public function __construct(
        private RiftboundPlayableCards $playables,
        private RiftboundPaymentActions $paymentActions,
        private PlayCard $playCard,
        private ChainProcess $chain,
        private RiftboundEffectCompiler $effects,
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
            // 338.1.a.2 / 813.1.c.1 — la permission de la carte, et jamais l'état du plateau. Lire
            // « une Chain existe » ici rendrait TOUTE carte légalement timée en Closed State, ce
            // qui est exactement le refus que `PlayCard::assertTiming()` doit pouvoir prononcer.
            // En Neutral Open la valeur ne change rien : la 338.1.a.2 ne s'y applique pas.
            $playable->isReaction,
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
     * **340.1** — ce moteur sait-il exécuter tout ce que cette carte fait ?
     *
     * Le refus que la carte mérite quand elle est en main, payable, et que c'est le **moteur** qui
     * ne suit pas — voir `RefusalCode::EffectNotExecutable` `#tout-ou-rien` pour pourquoi c'est un
     * refus en amont plutôt qu'une résolution partielle.
     *
     * **Muet quand la carte n'est pas en main** : ce n'est alors pas la question posée, et la 354 y
     * répond mieux (`RefusalCode::NotInHand`). Une classe qui refuserait ici deux choses à la fois
     * rendrait le premier code faux la moitié du temps.
     *
     * @throws TurnRuleViolationException
     */
    public function assertExecutable(Boardgame $board, int $seatIndex, string $instanceId): void
    {
        $card = $board->player($seatIndex)->hand->find($instanceId);
        if ($card === null) {
            return;
        }

        $compilation = $this->effects->compile($card->cardId);
        if ($compilation->isExecutable) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 340.1: this engine cannot execute all of "%s" (%s: %s), so it will not play it at all.',
            $card->cardId,
            (string) $compilation->refusal?->value,
            (string) $compilation->detail,
        ), '340.1', RefusalCode::EffectNotExecutable);
    }

    /**
     * 339.1 — tous les joueurs ont-ils passé d'affilée, de sorte que la Chain doive résoudre ?
     *
     * Posée ici plutôt que sur `RiftboundTurnEngine` parce que c'est une question de la FEPR et non
     * du tour : le moteur de tour ne rend d'ailleurs aucune tâche tant que la Chain existe (336).
     */
    public function readyToResolve(Boardgame $board): bool
    {
        return $this->chain->readyToResolve($board);
    }

    /**
     * **338.1.b / 339** — le siège prioritaire passe dans la fenêtre de Reactions.
     *
     * Chaque passe est un pas et une décision consignée (`ChainProcess` `#pas`) : c'est ce qui rend
     * la fenêtre observable dans un replay plutôt que d'être une accalmie que rien n'enregistre.
     *
     * @throws TurnRuleViolationException 312.1 — ce siège ne détient pas Priority
     */
    public function passPriority(Boardgame $board, int $seatIndex): TurnTaskOutcome
    {
        $this->chain->passPriority($board, $seatIndex);

        return new TurnTaskOutcome(
            actionId: ChainProcess::PASS_PRIORITY,
            rule: '338.1.b',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: ['chainSize' => count($board->chain()->items())],
        );
    }

    /**
     * **337.1 / 383.3** — une capacité déclenchée en attente se finalise, et c'est **le moteur** qui
     * le fait.
     *
     * <a id="finalize-ability"></a>
     * Elle n'a aucune étape de jeu à accomplir (`RiftboundTurnEngine` `#capacite`), donc personne
     * n'est attendu ; la finaliser est une tâche imposée, sans ligne de journal, exactement comme
     * résoudre. Ce qui vient après, en revanche, n'est pas la même chose que pour une unité : la
     * **337.2 ne s'applique pas** — une capacité déclenchée n'est ni un Unit, ni un Gear, ni une
     * capacité qui Add — donc elle *lingers*, la 337.4 accorde Priority, et la fenêtre de la
     * 359.3.c s'ouvre. Une machine y répond `pass_always`, un humain y voit `chain:pass_priority`.
     *
     * Rend `null` quand il n'y a rien à finaliser : la question de la 337.4, pas une erreur.
     */
    public function pendingAbility(Boardgame $board): ?TurnTaskOutcome
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->awaitsItsController()) {
            return null;
        }

        $this->chain->finalize($board);

        return new TurnTaskOutcome(
            actionId: 'chain:finalize_ability',
            rule: '337.1',
            seatIndex: $item->controllerIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
            ],
        );
    }

    /**
     * **340 / 359.3.d** — l'item le plus récent résout, et ses effets s'exécutent.
     *
     * L'effet est **recompilé** depuis le corpus plutôt que relu d'un snapshot, pour la raison que
     * `RiftboundPlayableCards::pending()` donne déjà des `PaymentOption` : c'est une fonction pure
     * du `cardId`, donc la recalculer rend la même réponse et ne peut pas se désynchroniser d'un
     * état stocké. Ce qu'un snapshot doit porter, c'est ce qu'aucun calcul ne retrouve.
     *
     * Une carte dont la compilation échoue **ici** est une contradiction et non un refus : la même
     * compilation a autorisé à la jouer quelques pas plus tôt (`RiftboundPlayableCards` `#jouable`),
     * donc c'est le corpus qui a bougé sous la partie — bruyant plutôt que poli.
     */
    public function resolve(Boardgame $board): TurnTaskOutcome
    {
        $item = $board->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');

        $isAbility = $item->sourceAbilityIndex !== null;

        // 383.3 / `ChainItem` `#zone` — la **source** d'une capacité ne quitte pas sa zone : elle
        // est sur le plateau, pas dans la zone de la Chain. La chercher là où un sort attend
        // rendrait `null` sur toute capacité qui résout.
        $card = ($isAbility ? $board->findCard($item->instanceId) : $board->chain()->zone->find($item->instanceId))
            ?? throw new \LogicException(sprintf(
                'Rule %s: the source of chain item "%s" is nowhere to be found.',
                $isAbility ? '383.3' : '328',
                $item->instanceId,
            ));

        $compilation = $isAbility
            ? $this->effects->compileAbility($card->cardId, (int) $item->sourceAbilityIndex)
            : $this->effects->compile($card->cardId);

        if (!$compilation->isExecutable) {
            throw new \LogicException(sprintf(
                'Rule 340.1: "%s" was played but its effects are not executable (%s: %s).',
                $card->cardId,
                (string) $compilation->refusal?->value,
                (string) $compilation->detail,
            ));
        }

        $this->playCard->resolveTopItem($board, $compilation->effect);

        return new TurnTaskOutcome(
            // Deux identifiants et deux règles, parce que ce sont deux résolutions différentes :
            // un sort exécute puis va au Trash (359.3.d), une capacité exécute et sa source ne
            // bouge pas (383.3). Un journal qui les confondrait ferait chercher au Trash une carte
            // qui est restée sur le plateau.
            actionId: $isAbility ? 'chain:resolve_ability' : 'chain:resolve',
            rule: $isAbility ? '383.3' : '359.3.d',
            seatIndex: $item->controllerIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'cardId' => $card->cardId,
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                'steps' => $compilation->effect === null
                    ? []
                    : array_map(
                        static fn ($step): string => $step->effect->value,
                        $compilation->effect->steps,
                    ),
            ],
        );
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
     * Les mêmes façons de payer, dans la forme que `session_decisions.alternatives` porte.
     *
     * Un simple relais vers `RiftboundPaymentActions`, et il vaut sa méthode : cette classe est
     * déjà le seul endroit qui traduise un paiement pour un journal (`outcome()` y appelle
     * `spent()`), et l'exposer ici est ce qui évite à `RiftboundAdvanceSession` d'injecter
     * l'énumérateur pour cette seule ligne. Le chemin humain, lui, garde l'énumérateur — il en a
     * besoin dans l'autre sens (`optionFor()`, retrouver l'option qu'un identifiant désigne).
     *
     * @param list<PaymentOption> $options
     *
     * @return list<array<string, mixed>>
     */
    public function paymentActionsFor(array $options): array
    {
        return $this->paymentActions->forOptions($options);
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
