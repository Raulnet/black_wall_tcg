<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\Location\LocationView;
use App\Plugin\Riftbound\Game\Decision\Naming\NamingView;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\OptionalDrawView;
use App\Plugin\Riftbound\Game\Decision\Split\SplitView;
use App\Plugin\Riftbound\Game\Decision\Target\TargetView;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Play\ActivationCostComponent;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardAdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\FormProvenance;
use App\Plugin\Riftbound\Game\Play\NewChoicesSettlement;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\WithdrawnPlay;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use App\Plugin\Riftbound\Game\ZoneId;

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
 * | `play:{id}` quand le Rune Pool couvre le coût | 354 → 359 → 337.2 → 340 : la carte finit sur le Board | **un** |
 * | `play:{id}` quand il ne le couvre pas | 354, 355, puis on s'arrête : l'item reste **Pending** et l'état est Closed | un, et la partie attend `pay` |
 *
 * La première ligne est le cas normal et le seul que la découpe des pas justifie : **aucune fenêtre
 * d'opportunité ne s'ouvre** en jouant une unité (337.2, `ChainProcess` `#immediat`), donc rien ne
 * doit couper ce pas en deux. La seconde ligne n'est pas une fenêtre non plus — personne d'autre ne
 * peut agir, l'état est Closed et l'adversaire n'a pas Priority (312.1.b) — c'est un **DEVOIR**
 * (337.1) que son contrôleur doit à la 445, et il y répond en tapant ses runes (445.2.c).
 *
 * <a id="pool-et-pas-le-nombre"></a>
 * **Le critère de la première ligne a changé en sous-tranche 5.1.3, et c'était un rang de paiement
 * sous un autre nom.** Il valait « une seule façon de payer », donc une carte à 1 Energy devant une
 * seule rune prête était jouée **en épuisant cette rune** sans que le joueur l'ait cliquée. C'est un
 * choix pré-fait par le serveur, ce que le ⚖️ de 5.1 refuse (« *rien n'est énuméré, rien n'est
 * choisi pour lui* ») et ce que `RiftboundPaymentAction` `#pool-seul` écrivait déjà pour le tap. Les
 * deux portes appliquent désormais le même critère — **le pool couvre** (`RiftboundPlayableCard`
 * `#pool-couvre`).
 *
 * <a id="reaction"></a>
 * ## Le même `play()` dans la fenêtre de Reactions, et c'est le point
 *
 * Depuis la task-12, une carte `[Reaction]` jouée pendant un Closed State passe par **cette
 * méthode-ci**, sans branche : la 338.1.a.4 le dit mot pour mot — « *The Card or Activated Ability
 * will be added to the chain as a Pending Item, **following the steps of playing a card*** ». Le
 * tableau ci-dessus vaut donc tel quel dans la fenêtre, paiement compris (445 y pose la même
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
        private PlayCard $playCard,
        private ChainProcess $chain,
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetChoice $targets,
        private RiftboundTargetActions $targetActions,
        private RiftboundDiscardChoice $discardChoice,
        private RiftboundPredictChoice $predictChoice,
        private RiftboundChoiceActions $choiceActions,
        // 403.2 (task-29, tranche 2) — l'item pendant peut être une capacité (`#carte-ou-capacite`).
        private RiftboundActivations $activations,
        private RiftboundActivateAction $activateAction,
        // <a id="onze-dependances"></a>
        // **383.3.a (task-52) — la ONZIÈME, au-delà des dix de `.agent/conventions.md`**, et c'est
        // écrit plutôt que découpé pour la raison que ce seuil énonce lui-même : il signale une
        // classe qui **accumule des responsabilités**, or celle-ci n'en a qu'une — finir le Process
        // of Play d'un item Pending — et son compte suit mécaniquement le nombre de **natures**
        // qu'un tel item peut avoir. La 402.1 en a donné une seconde (une capacité activée,
        // `#carte-ou-capacite`), la 383.3.a en donne une troisième : une déclenchée dont le
        // contrôleur doit décider.
        //
        // **Ce n'est PAS une seconde lecture du compilateur** que `$effects` porte déjà : c'est le
        // lecteur UNIQUE d'un fait que l'offre, la projection et l'exécution doivent lire pareil
        // ({@see RiftboundOptionalBaseCost} `#un-seul-lecteur`). Le recalculer ici avec `$effects`
        // ferait exactement la divergence que cette classe-là existe pour empêcher.
        private RiftboundOptionalBaseCost $optionalCosts,
        // 417.6 — le troisième énumérateur du genre `choice` (task-102), à côté des deux autres et
        // pour la même raison : `privateZoneChoice()` doit rester le point de lecture unique.
        private RiftboundActivationCostChoice $activationCostChoice,
        // 355.3 (task-58) — la DOUZIÈME, et le raisonnement de `#onze-dependances` vaut mot pour
        // mot : c'est une **nature de plus** qu'un item Pending peut avoir — un sort ou une
        // capacité à puces dont le contrôleur n'a pas encore dit ce qu'elle fait —, et le lecteur
        // est UNIQUE pour que l'offre, la projection et l'exécution lisent le même mode.
        private RiftboundModeChoice $modes,
        private RiftboundModeActions $modeActions,
        // 821.1.c.5 (task-63) — la QUATORZIÈME, et elle ne lit pas un coût : `$optionalCosts` le
        // fait déjà, par elle. Ce qu'elle répond ici est l'autre moitié de la question — « cet
        // item est-il une capacité de la 821 qui a DÉSIGNÉ son Equipment ? » —, sans quoi un coût
        // introuvable et « aucun coût » se liraient pareil, et un Equipment impayable s'attacherait
        // gratuitement.
        private WeaponmasterEquip $weaponmaster,
        // 451.1 (task-73) — la QUINZIÈME, et le raisonnement de `#onze-dependances` vaut encore :
        // ce n'est pas une responsabilité de plus mais un **arrêt** de plus qu'une résolution peut
        // porter, dont l'offre, la projection et l'exécution doivent lire la MÊME liste de cases.
        // Elle ne lit pas le Board elle-même — `EffectExecutor::destinationsForStep()` est le
        // lecteur unique ({@see RiftboundLocationChoice} `#un-seul-lecteur`).
        private RiftboundLocationChoice $locations,
        // 383.3.a.3 — le HUITIÈME arrêt, et le seul dont la question n'énumère RIEN : payer ou
        // renoncer, deux gestes composés ({@see RiftboundResolutionCost}).
        private RiftboundResolutionCost $resolutionCosts,
        // 355.14.e (task-145) — le DIXIÈME arrêt, et le raisonnement de `#onze-dependances` vaut
        // encore : un arrêt de plus qu'une résolution peut porter, lu par un lecteur UNIQUE
        // ({@see RiftboundSplitChoice} `#pourquoi`).
        private RiftboundSplitChoice $splits,
        // 412.1 / 355.10.e (task-154) — le ONZIÈME arrêt, lu par un lecteur UNIQUE
        // ({@see RiftboundEachSeatChoice} `#un-seul-lecteur`), le raisonnement de
        // `#onze-dependances` mot pour mot.
        private RiftboundEachSeatChoice $eachSeatChoice,
        // 762 / 763 (task-204) — le DIX-SEPTIÈME arrêt, lu par un lecteur UNIQUE
        // ({@see RiftboundNamingChoice} `#un-seul-lecteur`), le raisonnement de `#onze-dependances`.
        private RiftboundNamingChoice $naming,
        // 832.1.c.2 (task-224) — le DIX-HUITIÈME arrêt, celui de `[Show Off]`, lu par un lecteur UNIQUE
        // ({@see RiftboundShowOffChoice} `#deux-parts`), le raisonnement de `#onze-dependances` mot pour mot.
        private RiftboundShowOffChoice $showOffs,
    ) {
    }

    /**
     * <a id="offre-de-show-off"></a>
     * **832.1.c — les réponses offertes à un `[Show Off]` ouvert**, `[]` quand aucun n'est attendu.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string|null, cardId: string|null, name: string|null, zone: string|null}>
     */
    public function pendingShowOffs(Boardgame $board): array
    {
        return $this->showOffs->outstanding($board)['actions'] ?? [];
    }

    /**
     * La question servie par `awaiting.detail` ({@see RiftboundShowOffChoice::detail()}) : la part de la main au seul
     * siège attendu (108.7), celle du Board aux deux (107.1.d).
     *
     * @return array{stepIndex: int, sourceInstanceId: string, candidates: list<array{instanceId: string, cardId: string, name: string, zone: string}>}|null
     */
    public function showOffDetail(Boardgame $board, bool $seesTheHand): ?array
    {
        $outstanding = $this->showOffs->outstanding($board);

        return $outstanding === null ? null : $this->showOffs->detail($outstanding, $seesTheHand);
    }

    /**
     * <a id="montrer"></a>
     * **832.1.c / 832.1.d.1 — le siège montre un objet, ou décline**, et l'étape 2 reprend (`#apres-une-reponse`) :
     * l'instance suivante (832.2), puis le cri d'un permanent (`PlayCard` `#le-cri-attend-le-montre`), puis les
     * modes, les cibles, le coût qui désigne et le pool, dans l'ordre de la 355.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseShowOff(Boardgame $board, int $seatIndex, string $actionId, array $base): TurnTaskOutcome
    {
        $outstanding = $this->showOffs->outstanding($board)
            ?? throw new TurnRuleViolationException(
                'Rule 832.1.c.2: no chain item is waiting for a Show Off decision.',
                '832.1.c.2',
                RefusalCode::NobodyIsAwaited,
            );

        $shown = $this->showOffs->instanceFor($actionId, $outstanding['actions']);
        $card = $shown === null ? null : $board->findCard($shown);
        $rank = $outstanding['suspended']->stepIndex;
        $item = $this->playCard->answerShowOff(
            $board,
            $seatIndex,
            $card === null ? null : $this->showOffs->noteOf($board, $card),
        );

        $outcome = new TurnTaskOutcome(
            actionId: $actionId,
            rule: $shown === null ? '832.1.c.2' : '832.1.c',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $item->instanceId,
                'stepIndex' => $rank,
                // 832.1.d.1 — la note figée, en clair : le journal la relit sans recomposer l'offre.
                'shownOff' => $item->shownOffAt($rank)?->jsonSerialize(),
            ],
        );

        if ($this->opensTheNextShowOff($board, $item)) {
            return $outcome;
        }

        // 355.5 — la décision prise, les cibles qu'elle fait exister deviennent lisibles (`ShownOffBranchShape`), et
        // celles qui n'ont qu'une candidate sont posées sans qu'on demande (355.10.d.2).
        $this->targets->resolveObviousChoices($board, $item, $this->playables->pendingDeflectBudget($board));

        return $this->continueAfterAnswer($board, $seatIndex, $base, $outcome, SuspensionStage::ShowOff);
    }

    /**
     * 832.2 — l'instance suivante de `[Show Off]` pose sa question ; sinon, la décision est complète et le cri d'un
     * PERMANENT part (`PlayCard` `#le-cri-attend-le-montre`). `true` quand une question est ouverte.
     */
    private function opensTheNextShowOff(Boardgame $board, ChainItem $item): bool
    {
        $card = $item->instanceId === null ? null : $board->findCard($item->instanceId);
        $count = $card === null ? 0 : count($this->showOffs->instancesOf($card->cardId));

        for ($rank = 0; $rank < $count; ++$rank) {
            if (!$item->hasDecidedShowOff($rank)) {
                $this->playCard->openShowOff($board, $item, $rank);

                return true;
            }
        }

        if ($item->kind->resolvesOnFinalize()) {
            $this->playCard->announcePermanentPlayed($board, $item);
        }

        return false;
    }

    /**
     * <a id="offre-de-nommage"></a>
     * **762 / 763 — les valeurs offertes à un nommage ouvert**, `[]` quand aucun n'est attendu.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, value: string, label: string}>
     */
    public function pendingNamings(Boardgame $board): array
    {
        return $this->namingChoice($board)['actions'] ?? [];
    }

    /**
     * La question servie par `awaiting.detail` ({@see RiftboundNamingChoice::detail()}).
     *
     * @return array{stepIndex: int, sourceInstanceId: string, vocabulary: string, rule: string, options: list<array{rank: int, value: string, label: string}>}|null
     */
    public function pendingNamingDetail(Boardgame $board): ?array
    {
        $outstanding = $this->namingChoice($board);

        return $outstanding === null ? null : $this->naming->detail($outstanding);
    }

    /** Les mêmes valeurs, dans la forme qu'une politique CPU consulte (`NamingView`). */
    public function namingViewFor(Boardgame $board): ?NamingView
    {
        $outstanding = $this->namingChoice($board);

        return $outstanding === null ? null : $this->naming->viewFor($outstanding, $board);
    }

    /**
     * **762 / 763 — le siège NOMME une valeur**, et la source s'en souvient (`PlayCard::name()`). Un pas
     * et une décision consignée ; la reprise est le pas suivant du moteur.
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseName(Boardgame $board, int $seatIndex, string $actionId): TurnTaskOutcome
    {
        $outstanding = $this->namingChoice($board)
            ?? throw new TurnRuleViolationException(
                'Rule 762: no resolution is waiting for a value to be named.',
                '762',
                RefusalCode::NobodyIsAwaited,
            );

        $value = $this->naming->valueFor($actionId, $outstanding['actions']);
        [, , $compilation] = $this->resolving($board);
        $choice = $this->playCard->name(
            $board,
            $seatIndex,
            $compilation->effect ?? throw new \LogicException('Rule 762: a suspended resolution has no compiled effect.'),
            $value,
        );

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: $choice->vocabulary->rule(),
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $outstanding['suspended']->instanceId,
                'stepIndex' => $outstanding['suspended']->stepIndex,
                // La valeur nommée, en clair : le journal la relit sans recomposer l'énumération.
                'named' => $choice->jsonSerialize(),
            ],
        );
    }

    /**
     * `#offre-de-nommage` — l'arrêt ouvert, lu AVANT `resolving()` (qui recompile) pour ne rien payer
     * quand aucun nommage n'est attendu.
     *
     * @return array{suspended: SuspendedResolution, vocabulary: \App\Plugin\Riftbound\Game\Effect\NamingVocabulary, actions: list<array{id: string, type: string, rule: string, stepIndex: int, value: string, label: string}>}|null
     */
    private function namingChoice(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForAName()) {
            return null;
        }

        [$item, , $compilation] = $this->resolving($board);

        return $compilation->effect === null ? null : $this->naming->outstanding($board, $compilation->effect, $item);
    }

    /**
     * <a id="offre-de-split"></a>
     * **355.14.e — les parts offertes d'une répartition ouverte**, `[]` quand aucune n'est attendue.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, splitInstanceId: string, amount: int}>
     */
    public function pendingSplits(Boardgame $board): array
    {
        return $this->splits->outstanding($board)['actions'] ?? [];
    }

    /**
     * La question servie par `awaiting.detail` ({@see RiftboundSplitChoice::detail()}).
     *
     * @return array{stepIndex: int, sourceInstanceId: string, remaining: int, candidates: list<array{instanceId: string, cardId: string, name: string|null, min: int, max: int}>}|null
     */
    public function pendingSplitDetail(Boardgame $board): ?array
    {
        return $this->splits->detail($board);
    }

    /** Les mêmes parts, dans la forme qu'une politique CPU consulte (`SplitView`). */
    public function splitViewFor(Boardgame $board): ?SplitView
    {
        $outstanding = $this->splits->outstanding($board);

        return $outstanding === null ? null : $this->splits->viewFor($outstanding, $board);
    }

    /**
     * **355.14.e — le siège donne sa part à UNE cible**, et la dernière reçoit le reste
     * (`PlayCard` `#repartir`). Un pas et une décision consignée ; la reprise est le pas suivant du
     * moteur.
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseSplit(Boardgame $board, int $seatIndex, string $actionId): TurnTaskOutcome
    {
        $outstanding = $this->splits->outstanding($board)
            ?? throw new TurnRuleViolationException(
                'Rule 355.14.e: no resolution is waiting for damage to be split.',
                '355.14.e',
                RefusalCode::NobodyIsAwaited,
            );

        [$instanceId, $amount] = $this->splits->assignmentFor($actionId, $outstanding['actions']);
        [$item, , $compilation] = $this->resolving($board);

        $this->playCard->assignSplit(
            $board,
            $seatIndex,
            $item,
            $compilation->effect ?? throw new \LogicException(
                'Rule 355.14.e: a suspended resolution has no compiled effect to resume.',
            ),
            $this->targets->designationsOn($item),
            $instanceId,
            $amount,
        );

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: '355.14.e',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $outstanding['suspended']->instanceId,
                'stepIndex' => $outstanding['suspended']->stepIndex,
                'target' => $instanceId,
                'amount' => $amount,
            ],
        );
    }

    /**
     * <a id="offre-de-cout-en-resolution"></a>
     * **383.3.a.3 — les deux gestes offerts par une résolution arrêtée sur un coût**, dans la forme
     * que l'offre du moteur et `session_decisions.alternatives` portent toutes les deux.
     *
     * Rend `[]` quand aucun coût n'est attendu, ce qui est la réponse et non un manque.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int}>
     */
    public function pendingResolutionCosts(Boardgame $board): array
    {
        return $this->resolutionCostChoice($board)['actions'] ?? [];
    }

    /**
     * **383.3.a.3 — la QUESTION posée**, dans la forme que `awaiting.detail` sert :
     * `{stepIndex, sourceInstanceId, cost}`.
     *
     * **`cost` est le reste-à-payer de la 445 au caractère près** — `{energy, power}`, plus
     * `paidWith` quand il s'applique — parce que c'est le même reste, lu par le même code : un
     * client qui sait afficher un coût optionnel de la 383.3.a sait afficher celui-ci sans une
     * ligne. Une sixième forme aurait été une sixième chose à tenir d'accord.
     *
     * **Rien n'est masqué** (166.3) : l'Energy et le Power sont de l'Information Publique, donc ce
     * `detail` est servi aux deux sièges comme celui de la 451.1 et à l'inverse de la 423.1.a.
     *
     * **`cost` est ABSENT pour un « *you may* » NU** (383.3.a.3, task-83) — pas `null`, pas
     * `{energy: 0}` : il n'y a rien à payer, et « on a regardé et il ne reste rien à payer » serait
     * un fait fabriqué (`.agent/routing.md`, « *une ABSENCE et un VIDE ne disent pas la même
     * chose* »). C'est la seule clef que cette forme change ; le `stepIndex` et la source restent.
     *
     * @return array{stepIndex: int, sourceInstanceId: string, cost?: array{energy: int, power: array<string, int>, paidWith?: list<string>}, memberInstanceId?: string}|null
     */
    public function pendingResolutionCostDetail(Boardgame $board): ?array
    {
        $outstanding = $this->resolutionCostChoice($board);

        if ($outstanding === null) {
            return null;
        }

        $suspended = $outstanding['suspended'];
        $cost = $outstanding['cost'];

        $detail = [
            'stepIndex' => $suspended->stepIndex,
            'sourceInstanceId' => $suspended->sourceInstanceId(),
        ];

        if ($cost !== null) {
            $detail['cost'] = $this->remainingOptionalCost($board, $suspended->seatIndex, $cost);
        }

        // task-151 — le MEMBRE qu'un « *for each … you may* » demande (`RiftboundResolutionCost`
        // `#un-membre-a-la-fois`) : ABSENT partout ailleurs, parce que la question n'y porte sur
        // aucun objet de plus que la source.
        if (isset($outstanding['member'])) {
            $detail['memberInstanceId'] = $outstanding['member'];
        }

        return $detail;
    }

    /**
     * **383.3.a.3** — le siège paie ou renonce, et la question se referme.
     *
     * Un pas et une décision consignée : la réponse **ne reprend pas** la résolution, c'est
     * `resumeResolution()` qui le fera au pas suivant — répondre est un geste de joueur, reprendre
     * est un pas du moteur. Payer exécute en revanche ce que le coût débloque, au rang du
     * `cost_gated` lui-même ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
     * `#le-then-dun-cout`).
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function decideResolutionCost(Boardgame $board, int $seatIndex, string $actionId): TurnTaskOutcome
    {
        $outstanding = $this->resolutionCostChoice($board)
            ?? throw new TurnRuleViolationException(
                'Rule 383.3.a.3: no resolution is waiting for a cost to be decided.',
                '383.3.a.3',
                RefusalCode::NobodyIsAwaited,
            );

        $suspended = $outstanding['suspended'];
        $verb = $this->resolutionCosts->verbFor($actionId, $outstanding['actions'])
            ?? throw new SessionActionRefusedException(
                sprintf('"%s" is not a legal answer to this cost right now.', $actionId),
                '383.3.a.3',
                RefusalCode::ActionNotOffered->value,
            );

        if ($verb === 'decline') {
            [$declined, , $declinedCompilation] = $this->resolving($board);
            // task-145 — un « *unless* » décliné fait SUBIR son instruction, qui lit les cibles
            // figées de l'item (`PlayCard` `#refuser-le-prix`).
            $this->playCard->declineResolutionCost(
                $board,
                $seatIndex,
                $declinedCompilation->effect,
                $this->targets->chosenOn($declined),
            );

            return new TurnTaskOutcome(
                actionId: $actionId,
                // La règle du GESTE : la 359.3.e.6 dit ce que devient l'instruction déclinée.
                rule: '359.3.e.6',
                seatIndex: $seatIndex,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: [
                    'instanceId' => $suspended->instanceId,
                    'stepIndex' => $suspended->stepIndex,
                    // 359.3.e.6 — le pas dit que l'instruction a été IGNORÉE, ce qu'aucune lecture
                    // d'après ne retrouverait : la carte a résolu, et rien ne dit qu'un morceau de
                    // son texte n'a pas été exécuté.
                    'skipped' => true,
                ],
            );
        }

        [$item, , $compilation] = $this->resolving($board);

        // 204.3.a (task-158) — « *Pay any amount of [A]* » : la réponse nomme X
        // (`RiftboundResolutionCost` `#un-montant-choisi`).
        if ($verb === 'amount') {
            $this->playCard->payChosenAmount(
                $board,
                $seatIndex,
                $compilation->effect ?? throw new \LogicException(
                    'Rule 204.3.a: a suspended resolution has no compiled effect to resume.',
                ),
                $this->targets->chosenOn($item),
                (int) RiftboundResolutionCost::amountOf($actionId),
            );
        } else {
            $this->playCard->acceptResolutionCost(
                $board,
                $seatIndex,
                $compilation->effect ?? throw new \LogicException(
                    'Rule 383.3.a.3: a suspended resolution has no compiled effect to resume.',
                ),
                $this->targets->chosenOn($item),
                $outstanding['cost'],
            );
        }

        $player = $board->player($seatIndex);

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: '383.3.a.3',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                // 166.3 — Energy et Power n'ont aucun marqueur physique : les écrire est la seule
                // façon de relire une partie et de savoir ce que ce geste a coûté. Sur un « you
                // may » NU les deux nombres sont inchangés, ce qui est un fait et non un manque.
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
            ],
        );
    }

    /**
     * **383.3.a.3 — le coût lui-même**, dans la forme qu'une politique CPU consulte.
     *
     * `null` quand aucun coût n'attend — **et c'est aussi la réponse d'un « *you may* » NU**, dont
     * la question est la même sans rien à payer (383.3.a.3, task-83). Un `ActivationCosts` vide se
     * lirait « ce coût ne demande rien » ; l'absence est la réponse, comme partout dans ce dossier.
     * La politique lit donc les deux formes par le **même** appel, et c'est ce qui la garde unique
     * ({@see \App\Plugin\Riftbound\Game\Decision\OptionalCost\OptionalCostPolicy}).
     */
    public function resolutionCostOf(Boardgame $board): ?ActivationCosts
    {
        return $this->resolutionCostChoice($board)['cost'] ?? null;
    }

    /**
     * <a id="une-pioche-optionnelle"></a>
     * **383.3.a.3 / 414 — la question ouverte est-elle un « *you may draw N* » NU du siège qui répond ?** (task-232) La
     * vue que `DrawsUnlessItBurnsOutPolicy` lit — la pioche et le Main Deck de ce siège maintenant —, ou `null` pour
     * toute autre question (un coût à payer, une autre instruction, un pas accompli par un autre siège).
     */
    public function optionalDrawOf(Boardgame $board): ?OptionalDrawView
    {
        $outstanding = $this->resolutionCostChoice($board);

        if ($outstanding === null || $outstanding['cost'] !== null || isset($outstanding['member'])) {
            return null;
        }

        $suspended = $outstanding['suspended'];
        [, , $compilation] = $this->resolving($board);
        $step = $compilation->effect?->steps[$suspended->stepIndex] ?? null;

        if ($step === null || $step->effect !== ExecutableEffect::Draw || !$step->isOptional()
            || $step->performedByAnotherSeat() || $step->byEachSeat || $step->amount === null || $step->amount < 1
        ) {
            return null;
        }

        return new OptionalDrawView($step->amount, $board->player($suspended->seatIndex)->mainDeck->count());
    }

    /**
     * **La question de coût en résolution ouverte**, ou `null` — le point de lecture UNIQUE des
     * trois méthodes ci-dessus, la stance de `locationChoice()` `#une-seule-lecture-des-cases`.
     *
     * @return array{suspended: SuspendedResolution, cost: ActivationCosts|null, member?: string, actions: list<array{id: string, type: string, rule: string, stepIndex: int}>}|null
     */
    private function resolutionCostChoice(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        // Lu AVANT `resolving()`, qui lève quand la Chain est vide : la très grande majorité des
        // pas n'a aucune résolution suspendue, et recompiler une source pour l'apprendre ferait
        // payer une requête de corpus à chaque appel de la projection.
        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForACost()) {
            return null;
        }

        [, , $compilation] = $this->resolving($board);

        if ($compilation->effect === null) {
            return null;
        }

        return $this->resolutionCosts->outstanding($board, $compilation->effect);
    }

    /**
     * <a id="offre-de-location"></a>
     * **451.1 — les cases offertes par la résolution suspendue**, dans la forme que l'offre du
     * moteur et `session_decisions.alternatives` portent toutes les deux.
     *
     * Rend `[]` quand aucune destination n'est attendue, ce qui est la réponse et non un manque.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}>
     */
    public function pendingLocations(Boardgame $board): array
    {
        return $this->locationChoice($board)['actions'] ?? [];
    }

    /**
     * **451.1 — la QUESTION posée**, dans la forme que `awaiting.detail` sert (⚖️ n°2 de la
     * task-73) : `{stepIndex, source, locations[]}`.
     *
     * **`source` désigne l'item qui RÉSOUT**, exactement comme pour une défausse : une résolution
     * suspendue peut être celle d'une **capacité**, dont la source est restée sur le plateau
     * (`ChainItem` `#zone`).
     *
     * **Rien n'est masqué** : le Board est de l'Information Publique (107.1.d), donc ce `detail`
     * est servi aux deux sièges là où celui de la 423.1.a et celui de la 437.1 sont omis.
     *
     * @return array{stepIndex: int, sourceInstanceId: string, locations: list<array{id: string, index: int|null, name: string|null}>}|null
     */
    public function pendingLocationDetail(Boardgame $board): ?array
    {
        $outstanding = $this->locationChoice($board);

        if ($outstanding === null) {
            return null;
        }

        return [
            'stepIndex' => $outstanding['suspended']->stepIndex,
            'sourceInstanceId' => $outstanding['suspended']->sourceInstanceId(),
            'locations' => $this->locations->locationsOf($outstanding['actions']),
        ];
    }

    /**
     * Les mêmes cases, dans la forme qu'une politique CPU consulte (`LocationView`).
     *
     * Rend `null` quand aucune destination n'est attendue, plutôt qu'une vue vide que son propre
     * constructeur refuserait (`LocationView` `#jamais-vide`).
     */
    public function locationViewFor(Boardgame $board): ?LocationView
    {
        $outstanding = $this->locationChoice($board);

        return $outstanding === null ? null : $this->locations->viewFor($outstanding);
    }

    /**
     * **451.1** — le siège nomme la case, l'unité s'y rend, et la question se referme.
     *
     * Un pas et une décision consignée, comme un choix de cible ou une défausse : la réponse **ne
     * reprend pas** la résolution, c'est `resumeResolution()` qui le fera au pas suivant. Répondre
     * est un geste de joueur, reprendre est un pas du moteur.
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseLocation(Boardgame $board, int $seatIndex, string $actionId): TurnTaskOutcome
    {
        $outstanding = $this->locationChoice($board)
            ?? throw new TurnRuleViolationException(
                'Rule 451.1: no resolution is waiting for a Destination to be named.',
                '451.1',
                RefusalCode::NobodyIsAwaited,
            );

        $suspended = $outstanding['suspended'];
        $destination = $this->locations->locationFor($actionId, $outstanding['actions']);

        [$item, , $compilation] = $this->resolving($board);

        $this->playCard->moveToLocation(
            $board,
            $seatIndex,
            $compilation->effect ?? throw new \LogicException(
                'Rule 451.1: a suspended resolution has no compiled effect to resume.',
            ),
            $this->targets->chosenOn($item),
            $destination,
            $this->targets->designationsOn($item),
        );

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: '451.1',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                // L'item, parce qu'une case nommée seule ne dit pas *quel texte* l'a demandée —
                // même raison que pour une cible, et un journal relu plus tard n'a pas le plateau.
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                // La case retenue, en vocabulaire de `PlayLocation` : c'est ce que le journal doit
                // pouvoir relire sans recomposer un identifiant d'action.
                'location' => $destination->id(),
            ],
        );
    }

    /**
     * <a id="une-seule-lecture-des-cases"></a>
     * **La question de destination ouverte**, ou `null` — le point de lecture UNIQUE des quatre
     * méthodes ci-dessus.
     *
     * L'offre, la question servie, la vue CPU et la réponse doivent descendre du même appel, sans
     * quoi l'écran verrait des cases que `POST /action` refuserait
     * (`#jamais-deux-listes`). C'est la stance de `privateZoneChoice()`.
     *
     * Il **recompile** la source par `resolving()`, comme la reprise elle-même : une compilation
     * est une fonction pure d'un `cardId` et des choix figés (355.15), donc la relire rend le même
     * effet et ne peut pas se désynchroniser d'un état stocké.
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, locationId: string, index: int|null, name: string|null}>}|null
     */
    private function locationChoice(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        // Lu AVANT `resolving()`, qui lève quand la Chain est vide : la très grande majorité des
        // pas n'a aucune résolution suspendue, et recompiler une source pour l'apprendre ferait
        // payer une requête de corpus à chaque appel de la projection.
        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForALocation()) {
            return null;
        }

        [$item, , $compilation] = $this->resolving($board);

        if ($compilation->effect === null) {
            return null;
        }

        $targets = $this->targets->chosenOn($item);
        $played = $compilation->effect->steps[$suspended->stepIndex] ?? null;

        // `PlayCard` `#chaque-carte-bannie` (task-220) — la carte dont la case est demandée est celle que le rang joue,
        // la lecture que `PlayCard` fait déjà pour vérifier la réponse : sans elle, la question n'avait aucune case à
        // servir dès qu'une carte bannie en offrait plusieurs (`Chronobreak`, « *the same location or their base* »).
        if ($played?->play?->eachBanishedWithTheSource === true || PlayCard::playsEachDesignated($played)) {
            $targets[$suspended->stepIndex] = (string) $item->choice(PlayCard::banishedPlayingKey($suspended->stepIndex));
        }

        return $this->locations->outstanding(
            $board,
            $compilation->effect,
            // 393 (task-228) — un item RETARDÉ n'a pas de source : la case d'un token n'en lit aucune.
            $item->instanceId,
            $targets,
        );
    }

    /**
     * <a id="offre-de-mode"></a>
     * **355.3 — les modes offerts sur l'item Pending**, dans la forme que `legalActions` et
     * `session_decisions.alternatives` portent toutes les deux.
     *
     * Rend `[]` quand aucun mode n'est attendu, ce qui est la réponse et non un manque : c'est elle
     * que la projection lit pour savoir si l'attente est `choice`, `target` ou `pay`.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, rank: int, steps: list<string>}>
     */
    public function pendingModes(Boardgame $board): array
    {
        return $this->modes->outstanding($board)['actions'] ?? [];
    }

    /**
     * <a id="detail-de-mode"></a>
     * **355.3 — la QUESTION posée**, servie aux DEUX sièges (`RiftboundModeChoice`
     * `#rien-a-masquer`).
     *
     * Trois clefs, toujours les trois : `stepIndex` (à quel nœud on répond), la source qui demande
     * et `modes` (les branches, chacune avec son `rank` et les identifiants d'instruction qu'elle
     * exécuterait). **Aucune entrée ne porte d'`id`** : le navigateur compose
     * `mode:{stepIndex}:{rank}`, et `POST /action` vérifie l'appartenance à l'offre — la discipline
     * de la tranche 7a pour la sixième fois.
     *
     * La source est rendue en **identifiant d'instance** et décrite par la projection, exactement
     * comme celle d'une cible (`#detail-de-cible`) : décrire une carte demande le corpus, et ce
     * service ne le lit que pour compiler.
     *
     * @return array{stepIndex: int, sourceInstanceId: string, modes: list<array{rank: int, steps: list<string>, selectable?: false, reason?: string}>}|null
     */
    public function modeDetail(Boardgame $board): ?array
    {
        $outstanding = $this->modes->outstanding($board);

        if ($outstanding === null) {
            return null;
        }

        return [
            'stepIndex' => $outstanding['stepIndex'],
            'sourceInstanceId' => $outstanding['item']->sourceInstanceId(),
            // 355.3 (task-227) — `RiftboundModeChoice` `#un-mode-garde-reste-servi`.
            'modes' => $this->modeActions->offeredModes($outstanding['actions'], $outstanding['unselectable'] ?? []),
        ];
    }

    /**
     * **355.3 — le siège dit QUEL mode il prend**, et le rang est figé (355.15).
     *
     * Un pas et une décision consignée, comme un choix de cible. La réponse **ne finalise pas**
     * l'item : `pendingAbility()` le fera au pas suivant, et c'est la même séparation que la 7b —
     * répondre est un geste de joueur, avancer est un pas du moteur.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseMode(Boardgame $board, int $seatIndex, string $actionId, array $base): TurnTaskOutcome
    {
        // 752.1 (task-175) — sous l'arrêt `new_choices`, la réponse refait le MODE d'un item finalisé.
        $subject = $this->targets->newChoicesSubject($board);

        if ($subject !== null) {
            return $this->chooseNewMode($board, $seatIndex, $actionId, $subject['item'], $subject['former']);
        }

        $outstanding = $this->modes->outstanding($board)
            ?? throw new TurnRuleViolationException(
                'Rule 355.3: no chain item is waiting for a mode to be chosen.',
                '355.3',
                RefusalCode::NobodyIsAwaited,
            );

        $item = $outstanding['item'];

        if ($outstanding['seat'] !== $seatIndex) {
            // 355.3 — « *make the appropriate choices* » s'adresse au contrôleur de l'item (337.1),
            // ou au siège que le texte nomme (task-148), et une liste peut être contournée alors
            // qu'une règle non (la stance d'`assertSatisfiable`).
            throw new TurnRuleViolationException(
                sprintf('Rule 355.3: seat %d is not asked for this mode.', $seatIndex),
                '355.3',
                RefusalCode::NotYourSeat,
            );
        }

        $rank = $this->modeActions->rankFor($actionId, $outstanding['actions'], $outstanding['unselectable'] ?? []);

        $this->modes->record($board, $item, $outstanding['stepIndex'], $rank);

        // 355.5 — le mode figé, les cibles de la BRANCHE deviennent lisibles, et celles qui n'ont
        // qu'une candidate sont posées sans qu'on demande (355.10.d.2).
        $this->targets->resolveObviousChoices($board, $item, $this->playables->pendingDeflectBudget($board));

        $outcome = new TurnTaskOutcome(
            actionId: RiftboundModeActions::actionId($outstanding['stepIndex'], $rank),
            rule: '355.3',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $item->instanceId,
                'stepIndex' => $outstanding['stepIndex'],
                'mode' => $rank,
            ],
        );

        return $this->continueAfterAnswer($board, $seatIndex, $base, $outcome, SuspensionStage::Mode);
    }

    /**
     * 353 — le siège joue une carte, de sa main ou de sa Champion Zone (420.1.a).
     *
     * Rend `null` quand la partie s'arrête sur la 445 : l'item est Pending, le pas est écrit, et
     * c'est `pay()` qui finira. Un `TurnTaskOutcome` sinon, comme toute action discrétionnaire.
     *
     * <a id="ou"></a>
     * **`$destination` est la moitié 355.2 de l'étape 2**, lue dans l'identifiant d'action et non
     * décidée ici (`RiftboundTurnActions` `#deux-formes`). `null` veut dire « l'action n'en nommait
     * aucune » — un sort, ou un appelant qui n'en a pas — et la carte prend alors la Location par
     * défaut de son offre, la Base. Une Location que la 355.2.a n'accorde pas est refusée deux fois :
     * par l'appartenance à `legalActions`, puis par `PlayCard::assertLocation()` `#deux-gardes`.
     *
     * <a id="declare"></a>
     * **`$additionalCost` est l'autre moitié de l'étape 2** (356.2.b.1), lue dans l'identifiant
     * comme la Location et jamais décidée ici. `null` veut dire « la forme nue », qui est toujours
     * légale (805.2 : le coût est *optionnel*). Un identifiant qui nomme un coût que l'offre ne
     * porte pas est refusé deux fois — par l'appartenance à la liste, puis par
     * `PlayCard::assertDeclaredCosts()` `#offerts`.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<string> $provenances
     *
     * @throws TurnRuleViolationException
     */
    public function play(
        Boardgame $board,
        int $seatIndex,
        string $instanceId,
        array $base,
        ?string $destination = null,
        ?string $additionalCost = null,
        // 356.2.b.1 / 356.1.a (task-206) — la provenance que l'identifiant écrit (`RiftboundTurnActions`
        // `#la-provenance`), relue ici et VÉRIFIÉE à l'étape 2 par `PlayCard::begin()`.
        array $provenances = [],
    ): TurnTaskOutcome {
        $playable = $this->playables->find($board, $seatIndex, $base, $instanceId, $provenances);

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

        // 355.2 — l'étape 2, faite à l'annonce. La chaîne vient de l'identifiant d'action et son
        // vocabulaire est fermé : `fromId()` refuse tout ce qui ne nomme pas une Location, ce qui
        // évite qu'un `battlefield:99` fabriqué à la main entre comme « quelque chose ».
        $location = $destination === null
            ? $playable->defaultLocation()
            : PlayLocation::fromId($destination);

        // 356.2.b.1 — la seconde moitié de l'étape 2, lue de l'identifiant (`#declare`). Le
        // vocabulaire est fermé : `tryFrom()` rend `null` sur un mot qu'aucun coût ne nomme, et
        // `assertDeclaredCosts()` refuse ensuite un coût que la carte n'offre pas.
        // 820.1.c.2 (task-206) — une COMBINAISON d'instances de `[Repeat]` déclare `[Repeat]` (`AdditionalCost`
        // `#les-combinaisons`), et sa clef suit la carte jusqu'au paiement.
        $declared = $additionalCost === null ? null : AdditionalCost::ofForm($additionalCost);
        $playable = $playable->withDeclared($declared, $declared === null ? null : $additionalCost);

        // 355.8 — posée AVANT la 354 : la carte ne peut pas être mise sur la Chain si une de ses
        // instructions n'a aucune cible légale (`RiftboundTargetChoice` `#aucune`). Le filtre de
        // `find()` l'a déjà écartée, donc ce refus n'est atteignable que par qui contourne la
        // liste — et il doit alors citer la 355.8 et non le coût.
        //
        // **Elle est posée APRÈS la déclaration de l'étape 2 depuis la task-42 (tranche 2)**, et
        // l'ordre compte : le budget de la 809.1.c se mesure sur le coût **total** (356.2), donc un
        // `[Accelerate]` déclaré rétrécit ce qu'un Deflect laisse payable. La lire avant aurait rendu
        // ce filet plus permissif que l'offre, c'est-à-dire inutile là où il sert.
        $budget = $this->playables->budgetFor($board, $seatIndex, $base, $playable);
        // 811.1.d — le filet lit la MÊME borne que l'offre, sans quoi il serait plus permissif
        // qu'elle, c'est-à-dire inutile là où il sert (`RiftboundTargetView`
        // `#la-borne-dune-carte-cachee`). L'item n'existe pas encore, donc la borne se lit sur la
        // Location que l'action vient de nommer — celle que la 811.1.d.1 a forcée.
        $this->targets->assertSatisfiable(
            $board,
            $seatIndex,
            $playable->cardId,
            $budget,
            $playable->fromFacedown && $location->battlefieldIndex !== null
                ? RiftboundCardLocator::at(ZoneId::Battlefield, $location->battlefieldIndex)
                : null,
        );

        $item = $this->playCard->begin(
            $board,
            $seatIndex,
            $playable->instanceId,
            $playable->kind,
            $location,
            // 338.1.a.2 / 813.1.c.1 — la permission de la carte, et jamais l'état du plateau. Lire
            // « une Chain existe » ici rendrait TOUTE carte légalement timée en Closed State, ce
            // qui est exactement le refus que `PlayCard::assertTiming()` doit pouvoir prononcer.
            // En Neutral Open la valeur ne change rien : la 338.1.a.2 ne s'y applique pas.
            $playable->isReaction,
            // 822.1.b / 355.2.b — la permission de Location que le mot-clef ajoute, portée par la
            // carte offerte comme `isReaction` juste au-dessus et pour la même raison : `PlayCard`
            // est une fonction pure d'un plateau et ne lit aucun corpus (`#pas-le-type` du Move dit
            // la même frontière). C'est aussi ce qui évite de la ranger dans le `ChainItem`, donc
            // une montée de schéma pour un booléen que seul le pas courant regarde.
            $playable->carriesAmbush,
            // 149.2 / 359.2.d — la même frontière une troisième fois : ce que la CARTE est arrive
            // en argument, jamais lu d'un corpus depuis `Game/`. Ici il sert le refus de la 149.2
            // (« *only … to a player's Base* ») ; à `complete()` il servira la 359.2.d
            // (« *enters the Board Ready* »). Un seul fait, deux règles.
            $playable->isNonUnitGear(),
            // 356.2.b.1 — ce que ce siège déclare, et ce que la CARTE offre. Les deux, parce que
            // `Game/` ne lit aucun corpus : le second est le fait d'artefact qui rend le refus de
            // `assertDeclaredCosts()` `#offerts` possible sans une lecture depuis le moteur.
            $declared === null ? [] : [$declared],
            // 355.2.b (task-206) — à CETTE Location, plus le coût qu'un lieu y offre (`#le-cout-dun-lieu`).
            $playable->declarableCostsAt($location),
            // 829.1.c.1 — POUR QUOI la carte est jouée, et 420.1.a — d'où elle a le DROIT de
            // partir. Les deux viennent de l'offre, jamais d'une relecture du Trash : une carte y
            // est jouable parce qu'un texte l'autorise, et le seul endroit qui ait lu ce texte est
            // celui qui l'a énumérée (`RiftboundPlayableCards` `#troisieme-origine`).
            $playable->alternateCost,
            // 356.1.a (task-206) — un coût que le tour OUVRE se paie depuis la main, pas depuis le Trash.
            $playable->alternateCost?->playsFromTheTrash() === true,
            // 811.1.b / 420.1.a — la CINQUIÈME origine, ouverte par l'offre et par elle seule : une
            // carte n'est jamais jouable parce qu'elle est face cachée, c'est un texte de mot-clef
            // qui l'autorise et le seul endroit qui l'ait lu est celui qui l'a énumérée
            // ({@see RiftboundPlayableCards} `#cinquieme-origine`).
            fromFacedown: $playable->fromFacedown,
            // 420.1.a / 428 (task-210) — la QUATRIÈME origine, ouverte cette fois par l'OFFRE : une permission posée
            // sur la carte bannie, lue par celui qui l'a énumérée ({@see RiftboundPlayableCards} `#le-bannissement-ouvert`).
            fromBanishment: $playable->fromBanishment,
            // 356.4.f.1 — cette carte écrit-elle un coût additionnel OPTIONNEL ? C'est ce qui
            // décide si le fait `additional_cost_paid` est posé (schéma 1.53) : lu de l'offre comme
            // `carriesAmbush` et `isNonUnitGear`, parce que `Game/` ne lit aucun corpus (§7.3).
            carriesOptionalAdditionalCost: $playable->cardAdditional?->optional === true,
            // 356.2.b.1 / 356.1.a (task-206) — la provenance DÉCLARÉE par l'identifiant, et celle que l'offre
            // portait pour cette forme : `begin()` vérifie qu'elles sont la même ({@see FormProvenance}
            // `#verifiee-a-letape-2`).
            provenances: array_map(FormProvenance::fromId(...), $provenances),
            offeredProvenances: $playable->provenancesFor($playable->declaredKey(), $location->id()),
            // 355.2.b (task-206) — « *they play it to THIS battlefield* » : le coût offert par un lieu impose sa
            // Location ({@see \App\Plugin\Riftbound\Game\Play\OfferedAdditionalCost} `#la-location-imposee`).
            imposesTheSourceLocation: $declared === AdditionalCost::Offered,
            // 820.1.c.2 / 820.3 (task-206) — les instances de `[Repeat]` que la forme déclare (`#les-combinaisons`).
            repeatInstances: $additionalCost === null ? null : AdditionalCost::instancesOfForm($additionalCost),
            // 204.2 (task-220) — le X que la forme déclare (`AdditionalCost` `#un-montant-par-forme`).
            chosenAmount: $additionalCost === null ? null : AdditionalCost::amountOfForm($additionalCost),
            // 832.1.c.2 (task-224) — le cri d'un permanent attend la décision (`PlayCard` `#le-cri-attend-le-montre`).
            carriesShowOff: $this->showOffs->instancesOf($playable->cardId) !== [],
            // 355.10.c / 420.4.a (task-230) — le cri attend l'objet du coût (`PlayCard` `#le-cri-attend-lobjet-du-cout`).
            criesAfterItsCostObject: $this->showOffs->instancesOf($playable->cardId) === []
                && self::paysACostThatDesignates($playable->cardAdditional, $declared),
        );

        // <a id="show-off-avant-tout"></a>
        // **355.1 / 832.1.c.2 (task-224) — « *As you play this, you may …* » vient AVANT les modes et les cibles** :
        // la question de `[Show Off]` s'ouvre ici, TOUJOURS (`SuspensionStage` `#show-off`), et rien d'autre de
        // l'étape 2 ne se lit tant qu'elle n'a pas répondu — sa réponse décide de ce que les instructions liées
        // désigneront (`ShownOffBranchShape`).
        if ($this->showOffs->instancesOf($playable->cardId) !== []) {
            $this->playCard->openShowOff($board, $item, 0);

            return $this->outcome($board, $seatIndex, $playable, false, '353', $playable->locations() === [] ? null : $location->id(), $item->origin);
        }

        // **Étape 2, moitié cibles (355.5)** — les choix qui n'en sont pas sont posés tout de
        // suite ; le premier vrai choix arrête le pas ici, AVANT le Total Cost (356) et le
        // paiement (357), ce qui est l'ordre du Process of Play (`RiftboundTargetChoice`
        // `#ou-dans-l-ordre`).
        $this->targets->resolveObviousChoices($board, $item, $budget);

        // Ce que l'identifiant d'action portait, et que le journal doit reproduire mot pour mot :
        // `null` pour une carte qui n'entre nulle part, sinon la Location retenue. Sans ce filtre,
        // `action_id` porterait une destination pour un sort et ne figurerait dans aucune des
        // `alternatives` qu'on lui a présentées.
        $offered = $playable->locations() === [] ? null : $location->id();

        // 355.10.d.2 — **une question à réponse unique ne se pose pas**, et l'offre de modes en a
        // une depuis la task-96 : un mode dont la 355.8 ne satisfait aucune cible n'est pas offert
        // (`RiftboundModeChoice` `#un-mode-injouable-nest-pas-offert`), donc une carte à deux
        // branches dont une seule est jouable n'a plus rien à demander. Les cibles de la branche
        // retenue deviennent lisibles dans la foulée, comme après une réponse de mode.
        if ($this->modes->resolveObviousMode($board)) {
            $this->targets->resolveObviousChoices($board, $item, $budget);
        }

        // **Étape 2, moitié modes (355.3)** — et elle vient AVANT celle des cibles, parce qu'un
        // mode décide quelles instructions existent (`RiftboundModeChoice` `#avant-la-cible`). Le
        // pas s'arrête ici sans qu'aucun arrêt ne soit posé : un item Pending attend déjà son
        // contrôleur par la 337.1, donc rien ne le finaliserait tout seul
        // (`#modes-sans-arret`).
        $mode = $this->modes->outstanding($board);

        if ($mode !== null) {
            // 355.3 — une question posée à un AUTRE siège que le contrôleur ouvre un arrêt, parce
            // que la 337.1 ne fait attendre QUE le contrôleur (`#un-mode-a-un-autre-siege`).
            if ($mode['seat'] !== $item->controllerIndex) {
                $this->playCard->openMode($board, $item, $mode['stepIndex'], $mode['seat']);
            }

            return $this->outcome($board, $seatIndex, $playable, false, '353', $offered, $item->origin);
        }

        if ($this->targets->outstanding($board, $budget) !== null) {
            return $this->outcome($board, $seatIndex, $playable, false, '353', $offered, $item->origin);
        }

        // 357.2 — un coût additionnel qui DÉSIGNE s'ouvre ici, entre l'étape 2 et le pool : il pose
        // une question (423.1.a, « *the player … chooses which card(s)* »), donc il faut y répondre
        // avant qu'un pas puisse payer quoi que ce soit (`#le-cout-additionnel-designe`).
        if ($this->openAdditionalCost($board, $playable)) {
            return $this->outcome($board, $seatIndex, $playable, false, '417.3', $offered, $item->origin);
        }

        if (!$this->playables->poolCoversPending($board, $seatIndex, $playable)) {
            // 445 — le joueur paie, en tapant ses runes (445.2.c). L'item reste Pending, l'état
            // reste Closed (354.1), et `awaitedSeat()` rend ce siège-ci par la 337.1 et non par
            // Priority. Ce qu'il RESTE à payer se lit dans `awaiting.detail` (`remainingCost()`),
            // jamais une liste de façons de payer.
            return $this->outcome($board, $seatIndex, $playable, false, '353', $offered, $item->origin);
        }

        return $this->finish($board, $seatIndex, $playable);
    }

    /**
     * **355.5 / 355.8** — le siège dit **quoi** il vise, et le Process of Play reprend.
     *
     * <a id="apres-la-cible"></a>
     * ## Ce qui suit un choix de cible, et pourquoi ce n'est pas toujours la même chose
     *
     * Trois issues, dans l'ordre du Process of Play :
     *
     * | Après ce choix | Ce qui se passe | Règle |
     * |---|---|---|
     * | une autre instruction cible | le pas s'arrête, l'attente reste `target` | 355.5 |
     * | le Rune Pool ne couvre pas le coût | le pas s'arrête, l'attente devient `pay` | 445 |
     * | sinon | la carte finit d'être jouée dans ce pas-ci | 357 → 359 |
     *
     * La troisième ligne est ce qui garde le découpage honnête : le critère de la task-02 est
     * qu'**un pas se termine là où une fenêtre d'opportunité s'ouvre**, et choisir une cible n'en
     * ouvre aucune — personne d'autre ne peut agir, l'état est Closed (354.1) et l'adversaire n'a
     * pas Priority (312.1.b). C'est une Decision Request, exactement comme la 445.
     *
     * <a id="quel-outcome"></a>
     * ## Les trois issues rendent le MÊME `actionId`, et c'est une correction
     *
     * La première écriture rendait celui de `finish()` — `play:{id}` — quand le choix achevait le
     * jeu de la carte, et le journal devenait incohérent : `session_decisions` aurait porté
     * `action_id = play:…` en face d'`alternatives = [target:…, target:…]`, c'est-à-dire une
     * décision prise **hors** de l'ensemble qu'on lui présentait. Une mesure qui compte « laquelle
     * a-t-il choisie » n'aurait trouvé la réponse dans aucune de ses colonnes.
     *
     * Ce qui a été fait ensuite n'est pas perdu pour autant : `detail.played` porte ce que
     * `finish()` avait à dire. Un pas raconte ce qu'il a fait, une **décision** nomme ce qui a été
     * choisi, et les deux ne sont pas la même chose — c'est déjà la distinction que
     * `.agent/database.md` tient entre un snapshot et une ligne de journal.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseTarget(Boardgame $board, int $seatIndex, string $actionId, array $base): TurnTaskOutcome
    {
        // 751 (task-162) — sous l'arrêt `new_choices`, la réponse refait une cible d'un item FINALISÉ.
        $subject = $this->targets->newChoicesSubject($board);

        if ($subject !== null) {
            return $this->chooseNewTarget($board, $seatIndex, $actionId, $subject['item'], $subject['former']);
        }

        // 355.11.b (task-175) — sous l'arrêt `subset`, la réponse rechoisit une cible d'origine.
        $resolving = $this->targets->subsetSubject($board);

        if ($resolving !== null) {
            return $this->chooseSubsetTarget($board, $seatIndex, $actionId, $resolving);
        }

        $outstanding = $this->targets->outstanding($board, $this->playables->pendingDeflectBudget($board))
            ?? throw new TurnRuleViolationException(
                'Rule 355.8: there is no target left to choose.',
                '355.8',
                RefusalCode::NobodyIsAwaited,
            );

        $item = $outstanding['item'];

        if ($item->controllerIndex !== $seatIndex) {
            // Doublon volontaire du contrôle de siège de `RiftboundApplySessionAction` : la 337.1
            // fait des choix de la 355 un devoir de CE contrôleur, et une liste peut être
            // contournée là où une règle ne le peut pas.
            throw new TurnRuleViolationException(sprintf(
                'Rule 337.1: seat %d is finishing playing a card, not seat %d.',
                $item->controllerIndex,
                $seatIndex,
            ), '337.1', RefusalCode::NotYourSeat);
        }

        // <a id="sarreter-est-une-reponse"></a>
        // **355.13 — « *including zero* »** : sur une clause « *up to N* », l'offre porte une
        // réponse de plus qui ne désigne rien ({@see RiftboundTargetActions} `#done`). Elle
        // REFERME le rang avec les cibles déjà retenues, et la suite du Process of Play est la
        // même qu'après une désignation — d'où l'appartenance vérifiée d'abord, contre la MÊME
        // offre : rien ne devient « accepté parce que bien formé ».
        if (RiftboundTargetActions::isDone($actionId, $outstanding['stepIndex'])
            && $this->offers($actionId, $outstanding['actions'])
        ) {
            $this->targets->recordDone($item, $outstanding['stepIndex']);
            $this->targets->resolveObviousChoices(
                $board,
                $item,
                $this->playables->pendingDeflectBudget($board),
            );

            return $this->continueAfterAnswer(
                $board,
                $seatIndex,
                $base,
                $this->doneOutcome($board, $seatIndex, $item->instanceId, $outstanding['stepIndex']),
                SuspensionStage::Target,
            );
        }

        $instanceId = $this->targetActions->instanceFor($actionId, $outstanding['actions']);
        $this->targets->record($item, $outstanding['stepIndex'], $instanceId);

        // Les instructions suivantes peuvent n'avoir qu'une cible : la 355.10.d.2 en fait un choix
        // qu'on ne demande pas (`RiftboundTargetChoice` `#une-reponse`). Le budget est relu ICI et
        // pas gardé du pas précédent : le choix qu'on vient de poser renchérit les suivants
        // (809.1.c), et une capacité n'en a aucun (`RiftboundPlayableCards` `#pas-pour-une-capacite`).
        $this->targets->resolveObviousChoices(
            $board,
            $item,
            $this->playables->pendingDeflectBudget($board),
        );

        $outcome = $this->targetOutcome($board, $seatIndex, $item->instanceId, $outstanding['stepIndex'], $instanceId);

        return $this->continueAfterAnswer($board, $seatIndex, $base, $outcome, SuspensionStage::Target);
    }

    /**
     * **La suite du Process of Play d'un sort, pour son CONTRÔLEUR**, après qu'un autre siège a
     * répondu (`#un-mode-a-un-autre-siege`) : les cibles, le coût qui désigne, puis le pool.
     */
    private function continueForTheController(Boardgame $board, int $controller, TurnTaskOutcome $outcome): TurnTaskOutcome
    {
        $playable = $this->playables->pendingForItsController($board);

        if ($playable === null
            || $this->targets->outstanding($board, $this->playables->pendingDeflectBudget($board)) !== null
            || $this->openAdditionalCost($board, $playable)
            || !$this->playables->poolCoversPending($board, $controller, $playable)
        ) {
            return $outcome;
        }

        $played = $this->finish($board, $controller, $playable);

        return new TurnTaskOutcome(
            actionId: $outcome->actionId,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            phase: $played->phase,
            step: $played->step,
            detail: [...$outcome->detail, 'played' => $played->detail],
        );
    }

    /**
     * <a id="apres-une-reponse"></a>
     * **Ce que le Process of Play fait APRÈS qu'un choix de l'étape 2 a été posé** — un mode
     * (355.3) ou une cible (355.5), et le même chemin pour les deux.
     *
     * Extraite de `chooseTarget()` par la task-58 **sans qu'une ligne de son corps ne change** :
     * répondre à l'une ou à l'autre laisse l'item exactement dans le même état — un Pending dont il
     * reste peut-être un choix, peut-être un coût, peut-être rien. Deux copies de ce tail auraient
     * fini par diverger sur la question qui compte : quand la carte est-elle finie de jouer.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function continueAfterAnswer(
        Boardgame $board,
        int $seatIndex,
        array $base,
        TurnTaskOutcome $outcome,
        SuspensionStage $answered,
    ): TurnTaskOutcome {
        // <a id="declenchee-ou-jouee"></a>
        // **355.5.b — une capacité DÉCLENCHÉE ne s'enchaîne sur rien** (task-40, tranche 3).
        // Personne ne l'a jouée : il n'y a ni Location à relire, ni Rune Pool à consulter, ni carte
        // à finir de poser. La réponse **referme l'arrêt**, et le pas suivant du moteur reprend là
        // où `pendingAbility()` s'était interrompu — la cible d'après, le coût de base, ou la
        // finalisation. Lu AVANT les deux branches ci-dessous parce qu'elles supposent toutes deux
        // que quelqu'un est en train de jouer quelque chose : `playables->pending()` LÈVERAIT ici
        // (« *stopped being playable mid-choice* »), le défaut que `#trois-fois-le-meme-defaut`
        // décrit et qui se présente pour la quatrième fois sur ce chemin.
        if ($board->suspendedResolution()?->stage === $answered) {
            // <a id="un-mode-a-un-autre-siege"></a>
            // 355.3 / 337.1 — un SORT dont l'adversaire vient de trancher le mode (task-148) :
            // l'arrêt n'existait que pour lui donner la parole, donc il se REFERME, et le Process
            // of Play reprend chez le CONTRÔLEUR là où la 337.1 l'attend.
            $pending = $board->chain()->oldestPending();

            if ($answered === SuspensionStage::Mode && $pending !== null && $pending->awaitsItsController()) {
                $board->clearSuspendedResolution();

                return $this->continueForTheController($board, $pending->controllerIndex, $outcome);
            }

            $board->answerSuspendedResolution();

            return $outcome;
        }

        // <a id="carte-ou-capacite"></a>
        // **403.2 — l'item pendant est une CARTE ou une CAPACITÉ**, et depuis la task-29 il faut le
        // demander avant de le relire. C'est la troisième fois que le même défaut se présente sur
        // ce chemin (`RiftboundTargetChoice` `#deux-compilations`, `RiftboundSessionProjection`
        // `#deux-endroits-ou-chercher`), et il ne s'annonce pas de la même façon partout : ici il
        // LEVAIT — `pending()` ne connaît que la main, donc une activation qui cible faisait
        // « *stopped being playable mid-choice* » au moment où le joueur désignait.
        $activation = $this->activations->pendingOn($board, $seatIndex, $base);

        if ($activation !== null) {
            if ($this->targets->outstanding($board) !== null || !$activation->coveredByPool()) {
                return $outcome;
            }

            $played = $this->activateAction->pay($board, $seatIndex, $activation);

            return new TurnTaskOutcome(
                actionId: $outcome->actionId,
                rule: $outcome->rule,
                seatIndex: $outcome->seatIndex,
                phase: $played->phase,
                step: $played->step,
                detail: [...$outcome->detail, 'played' => $played->detail],
            );
        }

        $playable = $this->playables->pending($board, $seatIndex, $base)
            ?? throw new \LogicException('Rule 337.1: the Pending Chain Item stopped being playable mid-choice.');

        // 820.2 (task-206) — une exécution répétée a SON mode (`RiftboundEffectCompiler` `#un-mode-par-execution`) :
        // une réponse unique se pose, une vraie question arrête le pas, avant les cibles (355.3 puis 355.5).
        $item = $board->chain()->oldestPending();

        if ($item !== null && $this->modes->resolveObviousMode($board)) {
            $this->targets->resolveObviousChoices($board, $item, $this->playables->pendingDeflectBudget($board));
        }

        if ($this->modes->outstanding($board) !== null) {
            return $outcome;
        }

        if ($this->targets->outstanding($board, $this->playables->pendingDeflectBudget($board)) !== null) {
            return $outcome;
        }

        // 357.2 — les cibles sont toutes choisies, donc le coût additionnel qui DÉSIGNE peut
        // demander à son tour (`#le-cout-additionnel-designe`). Il est lu AVANT le pool pour la
        // raison qui l'y met dans `play()` : une question se pose avant qu'un pas paie.
        if ($this->openAdditionalCost($board, $playable)) {
            return $outcome;
        }

        if (!$this->playables->poolCoversPending($board, $seatIndex, $playable)) {
            return $outcome;
        }

        // Rien d'autre à décider : le Rune Pool couvre déjà le coût, donc le pas va jusqu'au bout —
        // voir `#apres-la-cible`. Le pas rend quand même l'identifiant du CHOIX (`#quel-outcome`),
        // et range ce que le jeu de la carte a produit à côté.
        $played = $this->finish($board, $seatIndex, $playable);

        return new TurnTaskOutcome(
            actionId: $outcome->actionId,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            phase: $played->phase,
            step: $played->step,
            detail: [...$outcome->detail, 'played' => $played->detail],
        );
    }

    /**
     * **355.8** — ce que le siège attendu doit trancher, dans la forme que `legalActions` et
     * `session_decisions.alternatives` portent toutes les deux.
     *
     * Rend `[]` quand aucune cible n'est attendue, ce qui est la réponse et non un manque : c'est
     * elle que la projection lit pour savoir si l'attente est `target` ou `pay`.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}>
     */
    public function pendingTargets(Boardgame $board): array
    {
        // 809.1.c — l'offre servie doit être celle que `POST /action` vérifie : sans budget, une
        // cible à Deflect serait écartée ici et acceptée là, c'est-à-dire une offre fausse dans les
        // deux sens à la fois (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`).
        return $this->targets->outstanding($board, $this->playables->pendingDeflectBudget($board))['actions'] ?? [];
    }

    /**
     * <a id="detail-de-cible"></a>
     * **355.8 — la QUESTION posée, dans la forme que `awaiting.detail` sert** (tranche 7a de la
     * task-19, ⚖️ n°1 tranché par Raulnet le 2026-08-21).
     *
     * `pendingTargets()` ci-dessus rend l'**offre** — des actions, avec leur identifiant. Celle-ci
     * rend ce que l'attente doit **dire** : quelle instruction attend (`stepIndex`), de quelle
     * carte elle vient (`sourceInstanceId`), et parmi quels objets on choisit (`candidates`, des
     * descriptions dont l'identifiant d'action est absent — `RiftboundTargetActions`
     * `#candidates`).
     *
     * **Les deux descendent du MÊME appel**, et c'est la seule chose à ne pas défaire : une
     * seconde énumération finirait par servir à l'écran des candidates que `POST /action`
     * refuserait, et le refus se lirait comme une règle du jeu.
     *
     * <a id="la-source-est-sur-la-chain"></a>
     * **`sourceInstanceId` et pas la carte décrite** : décrire demande le corpus (un nom, une
     * illustration), ce que cette classe ne fait nulle part — `RiftboundHandView` le fait, et la
     * projection les assemble, exactement comme pour le Chosen Champion. L'instance suffit ici, et
     * elle désigne toujours une carte de la **zone de la Chain** (328) : `requirementsOf()` rend
     * `[]` quand l'item n'y a pas de carton, donc une capacité déclenchée n'atteint jamais cette
     * méthode (`RiftboundEffectCompiler` `#cible-capacite` refuse d'ailleurs qu'elle cible).
     *
     * Rend `null` quand aucune cible n'est attendue — la même réponse que `pendingTargets()` rend
     * par `[]`, et pour le même lecteur : la projection.
     *
     * <a id="cible-privee"></a>
     * **`private` voyage avec le reste depuis la task-88** : la 420.3 fait désigner une carte dans
     * une ZONE (355.9.a), et l'une des deux est une main (108.7). C'est la seule attente `target`
     * dont le `detail` se taise devant un siège, et c'est la projection qui le décide
     * ({@see RiftboundTargetChoice} `#privee`).
     *
     * <a id="detail-de-joueur"></a>
     * **`players` est la TROISIÈME forme, et elle est EXCLUSIVE de `candidates`** (355.9.a) : une
     * contrainte décrit un objet ou un joueur, jamais les deux ({@see TargetRequirement}
     * `#le-huitieme`), donc l'une des deux listes est toujours vide et la projection sert celle qui
     * ne l'est pas.
     *
     * @return array{stepIndex: int, remaining: int|null, sourceInstanceId: string|null, sourceCardId: string|null, private: bool, candidates: list<array{instanceId: string, cardId: string, name: string, location: string}>, players: list<array{index: int}>}|null
     */
    public function pendingTargetDetail(Boardgame $board): ?array
    {
        $outstanding = $this->targets->outstanding($board, $this->playables->pendingDeflectBudget($board));

        if ($outstanding === null) {
            return null;
        }

        return [
            'stepIndex' => $outstanding['stepIndex'],
            // 355.13 — combien d'objets ce rang peut encore recevoir, `null` sur une clause à cible
            // unique : la clef est alors ABSENTE du `detail` servi, parce que « il en reste une »
            // et « il en faut exactement une » ne sont pas la même phrase.
            'remaining' => $outstanding['remaining'],
            'sourceInstanceId' => $outstanding['item']->instanceId,
            // 393 — une capacité RETARDÉE n'a aucune instance à décrire, et sa recette porte le
            // `cardId` de la carte qui l'a créée : c'est tout ce que la projection peut en dire.
            'sourceCardId' => $outstanding['item']->delayedAddress?->cardId,
            'private' => $outstanding['private'],
            'candidates' => $this->targetActions->candidatesOf($outstanding['actions']),
            // 355.9.a — voir `#detail-de-joueur`.
            'players' => $this->targetActions->playersOf($outstanding['actions']),
        ];
    }

    /**
     * **108.7 — les candidates de la cible en attente sont-elles une MAIN ?**
     *
     * Le seul lecteur est la projection, qui masque le `detail` pour l'autre siège
     * (`#cible-privee`). `false` quand rien n'attend : il n'y a rien à cacher.
     */
    public function pendingTargetIsPrivate(Boardgame $board): bool
    {
        return $this->pendingTargetDetail($board)['private'] ?? false;
    }

    /**
     * Les mêmes cibles, dans la forme masquée qu'une politique CPU consulte (`TargetView`).
     *
     * Un relais vers `RiftboundTargetActions`, et il vaut sa méthode : cette classe est le seul
     * endroit qui traduise une cible pour un décideur, et l'exposer ici évite à
     * `RiftboundAdvanceSession` d'injecter l'énumérateur pour cette seule ligne — il est déjà à dix
     * dépendances, le plafond de `.agent/conventions.md`.
     *
     * Rend `null` quand aucune cible n'est attendue, plutôt qu'une `TargetView` vide que son propre
     * constructeur refuserait (355.8).
     */
    public function targetViewFor(Boardgame $board, int $seatIndex, bool $scored = false): ?TargetView
    {
        $actions = $this->pendingTargets($board);

        if ($actions === []) {
            return null;
        }

        return new TargetView(
            $seatIndex,
            $actions[0]['stepIndex'],
            // Le plateau n'entre que si le profil NOTE — `RiftboundTargetActions::offered()`
            // `#scored-on` dit ce que lire coûte, et une politique d'aveu ne le paie pas.
            $this->targetActions->offered($actions, $scored ? $board : null, $seatIndex),
        );
    }

    /**
     * **357 / 445.1 — le coût est retiré du Rune Pool, et la carte finit d'être jouée.**
     *
     * Elle ne prend plus de `PaymentOption` depuis la sous-tranche 5.1.3 : le paiement n'a qu'une
     * implémentation, celle qui lit le pool (`PlayCard` `#depuis-le-pool`). L'appelant a la
     * responsabilité d'avoir constaté que le pool couvre — `RiftboundPaymentAction` `#pool-seul` le
     * fait après chaque tap —, et `PlayCard::complete()` le revérifie derrière lui (358.2).
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    public function pay(Boardgame $board, int $seatIndex, array $base): TurnTaskOutcome
    {
        $playable = $this->playables->pending($board, $seatIndex, $base)
            ?? throw new TurnRuleViolationException(
                'Rule 337.1: there is no Pending Chain Item of yours to pay for.',
                '337.1',
                RefusalCode::NobodyIsAwaited,
            );

        return $this->finish($board, $seatIndex, $playable);
    }

    /**
     * <a id="le-cout-additionnel-designe"></a>
     * **357.2 / 423 — le coût additionnel de la CARTE pose sa question**, ou rien à demander.
     *
     * ```
     * 357.2.   In addition, pay any non-standard Cost summed in step 3 in any order.
     * 423.1.a. The player performing the discard chooses which card(s) are discarded …
     * ```
     *
     * **Le MÊME arrêt que celui d'une capacité activée** ({@see SuspensionStage::ActivationCost},
     * schéma 1.44) : la question est la même, au même moment du Process of Play, et ce qui change
     * est seulement où le coût se lit — le texte d'une capacité (404.1.a) ou la carte elle-même
     * (356.2). L'ADR 0061 ne l'excluait pas : il parle d'« un item Pending ».
     *
     * **Il est ouvert APRÈS les cibles et AVANT le pool**, l'ordre exact de
     * `RiftboundActivateAction` `#le-recyclage-sarrete` : rien ne pose deux arrêts à la fois, et la
     * 355.8 se règle à l'étape 2 quand la 357.2 se paie à l'étape 4.
     *
     * **Il ne s'ouvre qu'une fois**, sans qu'aucun marqueur ne le dise : la réponse est refermée
     * par un pas du MOTEUR ({@see RiftboundPaymentAction::completeActivationCost()}
     * `#une-carte-aussi`), qui achève la carte dans la foulée — donc aucun chemin ne repasse ici.
     *
     * **⚠️ Une carte jouée PENDANT une résolution (420.3) ne passe pas par ici** et son coût
     * additionnel n'est donc pas demandé : `LimitedPlay` appelle `PlayCard::begin()`/`complete()`
     * en direct. **Zéro occupant** — aucune des cartes que la 420.3 fait jouer n'écrit de coût
     * additionnel lisible —, et l'écart est nommé plutôt que supposé impossible.
     */
    private function openAdditionalCost(Boardgame $board, RiftboundPlayableCard $playable): bool
    {
        $cost = $playable->declaredAdditionalCost() ?? ($playable->cardAdditional?->optional === false
            ? $playable->cardAdditional
            : null);
        // 204.2 / 357.2 (task-219) — ou ce que la remise DÉCLARÉE fait désigner (`AdditionalCostShape`
        // `#une-remise-qui-se-paie`), lu sur la source que la forme nomme.
        $costs = $cost !== null ? $cost->costs : ($playable->declared === AdditionalCost::Discount
            ? $this->discountCostsOf($board, $playable->provenancesFor(AdditionalCost::Discount->value))
            : null);

        if ($costs === null || $costs->questionCount() < 1 || $board->hasOpenQuestion()) {
            return false;
        }

        $item = $board->chain()->oldestPending();

        if ($item === null) {
            return false;
        }

        // 355.13 (task-156) — un Kill « *any number* » pose une question par candidate du moment ;
        // sans candidate, il n'y a rien à demander et le coût est payé à zéro mort.
        $questions = $this->activationCostChoice->openingQuestions($board, $item->controllerIndex, $costs, $item->sourceInstanceId());

        if ($questions === 0) {
            return false;
        }

        $this->playCard->openActivationCost($board, $item, $costs, $questions);

        return true;
    }

    /**
     * `AdditionalCostShape` `#une-remise-qui-se-paie` (task-219) — ce que la remise déclarée fait désigner, lu sur la
     * source que la forme nomme, ou `null`.
     *
     * @param list<FormProvenance> $provenances
     */
    private function discountCostsOf(Boardgame $board, array $provenances): ?ActivationCosts
    {
        foreach ($provenances as $provenance) {
            $source = $provenance->sourceInstanceId === null ? null : $board->findCard($provenance->sourceInstanceId);

            if ($source !== null) {
                return $this->effects->offeredDiscountCostsOf($source->cardId);
            }
        }

        return null;
    }

    /**
     * **445.2.a → 358.5 — le siège renonce à payer, et l'acte de jouer est défait.**
     *
     * <a id="rien-a-resoudre"></a>
     * **La seule méthode de cette classe qui ne résolve RIEN du corpus**, et c'est ce qui la rend
     * lisible : défaire une pose ne demande ni coût, ni Location, ni artefact — la carte revient
     * d'où l'item dit qu'elle vient (`ChainItem` `#origin`). Elle passe quand même par ici plutôt
     * que d'appeler `PlayCard` en direct, parce que cette classe est le seul propriétaire du Process
     * of Play côté session : deux détenteurs feraient deux façons de le conduire.
     *
     * **Ce qu'elle ne fait pas non plus est de rendre les runes** — ça vit dans
     * `RiftboundPaymentAction` `#runes`, qui a la vue de Base et donc le corpus.
     *
     * @throws TurnRuleViolationException
     */
    public function withdraw(Boardgame $board, int $seatIndex, string $instanceId): WithdrawnPlay
    {
        return $this->playCard->withdraw($board, $seatIndex, $instanceId);
    }

    /**
     * **383.3.a — le contrôleur PAIE le coût optionnel**, donc la capacité se finalise.
     *
     * Elle passe par ici plutôt que d'appeler `PlayCard` en direct, pour la raison de
     * `withdraw()` : cette classe est le seul propriétaire du Process of Play côté session, et un
     * second détenteur ferait deux façons de le conduire.
     *
     * **Le coût arrive en ARGUMENT et n'est pas relu ici**, ce qui est la stance du surcoût de
     * `[Deflect]` (356.2.a.2) : son montant est écrit sur la CARTE et non par la règle, donc
     * `Game/` — qui ne lit pas le corpus (§7.3) — ne peut pas le connaître. Le seul lecteur est
     * {@see RiftboundOptionalBaseCost} `#un-seul-lecteur`.
     *
     * @throws TurnRuleViolationException
     */
    public function payOptionalBaseCost(Boardgame $board, int $seatIndex, ActivationCosts $cost): void
    {
        $this->playCard->payOptionalBaseCost($board, $seatIndex, $cost);
    }

    /**
     * **383.3.a.2 — le contrôleur DÉCLINE**, et la capacité quitte la Chain sans avoir déclenché.
     *
     * **Ce n'est PAS une reprise** ({@see PlayCard} `#pas-une-reprise`) : la 445.2.a défait l'acte
     * de *jouer* une carte que quelqu'un a jouée (358.5), là où personne n'a joué une capacité
     * déclenchée — la 383.3 l'a posée toute seule. Rendre `WithdrawnPlay` ici ferait chercher à
     * l'appelant une carte à rendre à une main où elle n'a jamais été.
     *
     * @return ChainItem l'item retiré, pour que le pas puisse le nommer
     *
     * @throws TurnRuleViolationException
     */
    public function declineOptionalBaseCost(Boardgame $board, int $seatIndex): ChainItem
    {
        return $this->playCard->declineOptionalBaseCost($board, $seatIndex);
    }

    /**
     * **445.2.c — les façons d'ACHEVER ce paiement**, surcoût de la 809.1.c compris.
     *
     * Elle passe par ici plutôt que d'appeler `RiftboundPlayableCards` en direct, pour la raison de
     * `withdraw()` : cette classe est le seul propriétaire du Process of Play côté session, et un
     * second détenteur ferait deux façons de le conduire. Le calcul, lui, vit là où le solveur est
     * (`RiftboundPlayableCards` `#le-meme-solveur`) — c'est la **même** énumération que l'offre,
     * posée une étape plus tard.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<PaymentOption>
     */
    public function pendingPaymentOptions(Boardgame $board, int $seatIndex, array $base): array
    {
        return $this->playables->pendingPaymentOptions($board, $seatIndex, $base);
    }

    /**
     * **445 — ce qu'il RESTE à payer**, ou `null` quand aucun item Pending n'attend ce siège.
     *
     * <a id="reste-a-payer"></a>
     * ## La forme est fermée aujourd'hui et ouverte demain
     *
     * `{energy, power}` — le Total Cost moins le Rune Pool, borné à 0, les domaines à 0 **absents**.
     * Les deux clefs sont toujours là quand un item est Pending : un `detail` sans `power` se lirait
     * comme « rien de connu » là où `{}` dit « plus rien de dû ».
     *
     * **Elle ne nomme ni rune ni option**, et c'est ce qui la laisse grandir : la 357.2 fait payer
     * « *any non-standard Cost … in any order* », donc un `discard` ou un `kill` de coût additionnel
     * entrera **à côté** de ces deux clefs, dans le même objet, sans réécrire ce que ce moteur sert.
     * Le contraire — servir des façons de payer — serait le rang que la sous-tranche 5.1.3 retire.
     *
     * **Le coût vient d'un seul site** (`RiftboundPlayableCards` `#un-seul-site`) et jamais d'une
     * relecture du coût imprimé ici : la 356 le rendra modifiable (remises, coûts additionnels), et
     * une seconde lecture divergerait ce jour-là sans que rien ne le dise.
     *
     * <a id="la-quatrieme-clef"></a>
     * **ET UNE QUATRIÈME CLEF DEPUIS LA TASK-42 (tranche 2) — `anyPower`** (809.1.c.1). Elle est
     * **absente** quand rien ne taxe, comme `paidWith` et pour la même raison : la question « combien
     * de Power SANS domaine reste-t-il dû » ne se pose que si une cible à `[Deflect]` a été choisie.
     *
     * **Elle n'entre PAS dans `power`**, et ce n'est pas un choix de forme : les clefs de `power`
     * sont le vocabulaire fermé des **domaines**, et « n'importe lequel » n'en est pas un. Y écrire
     * `any` ferait passer un non-domaine pour un domaine — un écran qui dessine une icône par
     * couleur n'en aurait aucune, et un lecteur qui somme les valeurs compterait juste par accident.
     * C'est le refus que `CardCost` `#domaine` oppose déjà à « l'un **ou** l'autre ».
     *
     * @return array{energy: int, power: array<string, int>, powerOneOf?: array{domains: list<string>, amount: int}, anyPower?: int, paidWith?: list<string>}|null
     */
    public function remainingCost(Boardgame $board, int $seatIndex): ?array
    {
        // <a id="la-seconde-question"></a>
        // **383.3.a — l'attente `pay` a une SECONDE question depuis la task-52**, et elle se lit en
        // premier : un « *you may* » suspend un item Pending que `pendingCost()` ne décrit pas —
        // celui-ci lit le coût d'une CARTE jouée ou d'une capacité ACTIVÉE (404.1.a), et une
        // déclenchée n'est ni l'un ni l'autre. Sans cette branche le `detail` vaudrait `null`, ce
        // que le contrat de ce genre-là interdit (`#reste-a-payer` : les deux clefs sont toujours
        // là quand un item est Pending).
        $optional = $this->optionalCosts->pendingOn($board, $seatIndex);

        if ($optional !== null) {
            return $this->remainingOptionalCost($board, $seatIndex, $optional->cost);
        }

        $cost = $this->playables->pendingCost($board, $seatIndex);

        if ($cost === null) {
            return null;
        }

        $item = $board->chain()->oldestPending();
        // 809.1.c — le surcoût des cibles DÉJÀ choisies, qui n'est pas dans `pendingCost()` : celui-ci
        // rend le Total Cost de la 356.2.b (l'imprimé plus ce qui a été DÉCLARÉ), et un Mandatory ne
        // se déclare pas (`AdditionalCost` `#pourquoi-pas-grantable`).
        $cost = $cost->withAnyPower(
            $item === null ? 0 : $this->targets->committedSurchargeOn($board, $item),
        );

        $player = $board->player($seatIndex);
        $nonStandard = $this->playables->pendingNonStandardCosts($board, $seatIndex);
        // 377.2.b — **le reste-à-payer est servi APRÈS les poches applicables** (task-104) : une
        // poche qui n'admet pas ce paiement n'est PAS comptée, donc l'attente ne promet jamais une
        // Energy que le geste ne pourra pas dépenser — et ne redemande pas ce qu'une poche couvre
        // déjà. C'est le même pool que `PlayCard::assertCovers()` lira.
        $payable = $this->playables->pendingPayable($board, $seatIndex);
        $poolEnergy = $player->spendableEnergy($payable);
        $poolPower = $player->spendablePower($payable);
        // 163.2 / `CardCost` `#domaine` — un coût illisible n'est jamais offert, donc jamais
        // Pending. `powerDomains()` lève plutôt que de deviner, et c'est ce qu'on veut ici.
        $domains = $cost->powerDomains();
        $domain = count($domains) === 1 ? $domains[0] : null;
        $held = 0;
        foreach ($domains as $each) {
            $held += $poolPower[$each] ?? 0;
        }
        $duePower = $domains === [] ? 0 : $cost->power - $held;

        $remaining = [
            'energy' => max(0, $cost->energy - $poolEnergy),
            'power' => $domain !== null && $duePower > 0 ? [$domain => $duePower] : [],
            // <a id="la-clef-annoncee"></a>
            // **357.2 — la troisième clef, et la sous-tranche 5.1.3 l'avait annoncée mot pour mot** :
            // « *la 357.2 posera un `discard` ou un `kill` de coût additionnel **à côté** de ces
            // deux clefs, sans réécrire ce qui est servi* ». C'est ce qui arrive, à un détail près
            // que la mesure a imposé — ce n'est pas un coût **additionnel** (356.2) mais le coût de
            // base d'une capacité (404.1.a), et les deux clefs existantes n'ont pas bougé d'un
            // caractère.
            //
            // **Elle est ABSENTE quand il n'y en a aucun**, et jamais `[]` : un tableau vide se
            // lirait « on a regardé et il n'y a rien à payer d'autre », ce qui est une réponse ;
            // la question ne se pose pas pour une carte, dont le coût n'a que des ressources. C'est
            // la stance du `detail` de la 423.1.a, appliquée à une clef plutôt qu'à un siège.
            //
            // **Ce sont des identifiants du moteur et jamais une phrase** (`ActivationCost`), comme
            // partout dans ce payload : l'écran imprime le mot, il ne le traduit pas.
        ];

        // <a id="la-cinquieme-clef"></a>
        // **135.2.e.6.c — `powerOneOf`, le Power d'une carte BI-DOMAINE** (task-163) : `{domains,
        // amount}`, payable dans l'un OU l'autre (`CardCost` `#lun-ou-lautre`). Il n'entre pas dans
        // `power` pour la raison de `#la-quatrieme-clef` : `{mind: 1, order: 1}` s'y lirait « un de
        // chaque », le double de ce qui est dû. ABSENTE quand elle ne s'applique pas.
        if ($domain === null && $duePower > 0) {
            $remaining['powerOneOf'] = ['domains' => $domains, 'amount' => $duePower];
        }

        // 809.1.c.1 — voir `#la-quatrieme-clef`. Le reste dû se compte sur ce que le pool porte
        // ENCORE une fois la part qui nomme un domaine servie, exactement comme le paiement le
        // prend (`PlayCard::payAnyPower()` `#apres-le-domaine`).
        $due = $cost->anyPower - max(0, array_sum($poolPower) - $cost->power);

        if ($due > 0) {
            $remaining['anyPower'] = $due;
        }

        if ($nonStandard !== []) {
            $remaining['paidWith'] = $nonStandard;
        }

        return $remaining;
    }

    /**
     * **340.1** — ce moteur sait-il exécuter tout ce que cette carte fait ?
     *
     * Le refus que la carte mérite quand elle est en main, payable, et que c'est le **moteur** qui
     * ne suit pas — voir `RefusalCode::EffectNotExecutable` `#tout-ou-rien` pour pourquoi c'est un
     * refus en amont plutôt qu'une résolution partielle.
     *
     * **Muet quand la carte n'est à AUCUNE des deux origines** de la 420.1.a : ce n'est alors pas la
     * question posée, et `PlayCard::fromOrigin()` y répond mieux (`RefusalCode::NotInHand`). Une
     * classe qui refuserait ici deux choses à la fois rendrait le premier code faux la moitié du
     * temps.
     *
     * <a id="deux-origines"></a>
     * **Les deux origines et pas la seule main** (sous-tranche 5.1.4 de la task-19) : ne lire que la
     * main ferait passer un Chosen Champion non compilable **en silence** par ce garde, ce qui est
     * exactement ce qu'il existe pour empêcher. C'est le seul autre site que `PlayCard` qui nommait
     * une zone d'origine.
     *
     * @throws TurnRuleViolationException
     */
    public function assertExecutable(Boardgame $board, int $seatIndex, string $instanceId): void
    {
        $player = $board->player($seatIndex);
        $card = $player->hand->find($instanceId) ?? $player->championZone->find($instanceId);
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
     * **423.1.a** — ce que le siège attendu doit désigner, dans la forme que `session_decisions.
     * alternatives` porte et contre laquelle `POST /action` vérifie.
     *
     * Rend `[]` quand aucune défausse n'est attendue, ce qui est la réponse et non un manque :
     * c'est elle que la projection lit pour savoir si l'attente est `choice`.
     *
     * @return list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>
     */
    public function pendingChoices(Boardgame $board): array
    {
        return $this->privateZoneChoice($board)['actions'] ?? [];
    }

    /**
     * <a id="deux-zones-privees"></a>
     * **La question de zone PRIVÉE qui est ouverte**, quelle que soit la zone — ou `null`.
     *
     * ```
     * 423.1.a. The player … chooses which cards to send to their Trash …
     * 437.1.   … looking at a single card from the top of the Main Deck …
     * ```
     *
     * **Les deux ne peuvent pas être ouvertes ensemble** : une résolution porte UN arrêt (schéma
     * 1.15) et son `stage` en nomme la sorte, donc les deux énumérateurs s'excluent par
     * construction ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#predict`). Ce
     * `??` n'est donc pas une préférence mais une **union**, et l'ordre n'y décide rien.
     *
     * **Un seul point de lecture pour les quatre méthodes qui suivent** : l'offre, la question
     * servie, la vue CPU et la réponse doivent descendre du même appel, sans quoi l'écran verrait
     * des candidates que `POST /action` refuserait (`#jamais-deux-listes`).
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>}|null
     */
    private function privateZoneChoice(Boardgame $board): ?array
    {
        return $this->discardChoice->outstanding($board)
            ?? $this->predictChoice->outstanding($board, $this->suspendedEffect($board))
            // 417.6 / 423 — le TROISIÈME énumérateur, et le seul dont la zone ne soit pas décidée
            // par l'arrêt : elle se dérive de la composante impayée du coût
            // ({@see RiftboundActivationCostChoice} `#la-composante`), donc il sert tantôt un Trash
            // public (108.2.d), tantôt une MAIN privée (108.7). Il est ici et pas ailleurs pour la
            // raison qui a mis les deux autres ici : les quatre méthodes qui suivent doivent
            // descendre du même appel (`#jamais-deux-listes`). Le nom de la méthode ment donc d'un
            // cran depuis la task-102, et le mot juste est « la zone dont on désigne un
            // occupant » — renommer aurait touché quatre appelants pour un mot.
            ?? $this->activationCostChoice->outstanding($board)
            // 412.1 — le QUATRIÈME : un objet du Board que le siège attendu contrôle (task-154).
            ?? $this->eachSeatChoice->outstanding($board, $this->eachSeatEffect($board));
    }

    /**
     * **412.1 — l'effet dont la résolution attend que chaque siège désigne**, ou `null` — la garde
     * de `suspendedEffect()` : recompiler n'a lieu que sous cet arrêt-là.
     */
    private function eachSeatEffect(Boardgame $board): ?CompiledEffect
    {
        if ($board->suspendedResolution()?->stage->asksEachSeatToChoose() !== true) {
            return null;
        }

        [, , $compilation] = $this->resolving($board);

        return $compilation->effect;
    }

    /**
     * <a id="la-zone-decide-du-geste"></a>
     * **417.6 / 423 — payer une désignation de COÛT, dans la zone que la composante nomme.**
     *
     * Le seul aiguillage de ce fichier qui ne se lise pas sur l'arrêt : deux composantes d'un même
     * coût désignent dans deux zones, donc c'est le COÛT recompilé qui décide
     * ({@see RiftboundActivationCostChoice} `#la-composante`). Le MÊME lecteur a énuméré les
     * candidates, ce qui est ce qui empêche l'offre et la réponse de diverger.
     *
     * **Une composante absente LÈVE** plutôt que de retomber sur une défausse de résolution : un
     * arrêt de coût ouvert sans coût à payer serait un plateau qu'aucun chemin ne produit, et un
     * repli silencieux y défausserait une carte que personne n'a demandée. C'est la stance du
     * `default` de `performEngineStep()`.
     */
    private function payActivationCost(
        Boardgame $board,
        int $seatIndex,
        SuspendedResolution $suspended,
        string $instanceId,
    ): CardInstance {
        return match ($this->activationCostChoice->componentFor($board, $suspended)) {
            ActivationCostComponent::Discard => $this->playCard->discardForCost($board, $seatIndex, $instanceId),
            ActivationCostComponent::Recycle => $this->playCard->recycleForCost($board, $seatIndex, $instanceId),
            ActivationCostComponent::Kill => $this->playCard->killForCost(
                $board,
                $seatIndex,
                $instanceId,
                // 356.4.f (task-156) — « *for each killed this way* » : la mort compte pour la remise.
                // 356.4.b / 206 (task-185) — ou la remise lit le coût de l'objet tué.
                countsTowardDiscount: $this->activationCostChoice->recordsTheKill($board, $suspended),
                // 355.2.b / 822.3.a (task-185) — `ChainItem` `#le-lieu-du-tue`.
                notesItsLocation: $this->activationCostChoice->notesTheKilledLocation($board, $suspended),
            ),
            ActivationCostComponent::SpendBuff => $this->playCard->spendBuffForCost(
                $board,
                $seatIndex,
                $instanceId,
                // 356.4.f / 702.2.b (task-160) — « *for each buff you spend* » : le buff compte.
                countsTowardDiscount: $this->activationCostChoice->killsAnyNumber($board, $suspended),
            ),
            ActivationCostComponent::Exhaust => $this->playCard->exhaustForCost($board, $seatIndex, $instanceId),
            ActivationCostComponent::Return => $this->playCard->returnForCost($board, $seatIndex, $instanceId),
            ActivationCostComponent::Banish => $this->playCard->banishForCost($board, $seatIndex, $instanceId),
            null => throw new \LogicException(
                'Rule 417.3: an activation cost is waiting, but its cost names no component to pay.',
            ),
        };
    }

    /**
     * <a id="leffet-qui-attend"></a>
     * **L'effet dont la résolution est suspendue sur une PRÉDICTION**, ou `null`.
     *
     * Il est lu parce que la 437.1 a désormais **deux** sources et que l'arrêt ne les distingue
     * pas : un `[Predict N]` fait recycler, un « *you may reveal one from among them* » (425.4.a)
     * fait prendre — et c'est le PAS qui le dit ({@see RiftboundPredictChoice}
     * `#parmi-ce-quon-regarde`).
     *
     * **Lu AVANT `resolving()`**, la garde de `resolutionCostChoice()` mot pour mot : recompiler
     * une source à chaque appel de la projection ferait payer une requête de corpus pour une
     * question qui ne se pose presque jamais.
     */
    private function suspendedEffect(Boardgame $board): ?CompiledEffect
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || !$suspended->stage->asksForACardOnTopOfTheDeck()) {
            return null;
        }

        [, , $compilation] = $this->resolving($board);

        return $compilation->effect;
    }

    /**
     * <a id="detail-de-defausse"></a>
     * **423.1.a — la QUESTION posée**, dans la forme que `awaiting.detail` sert (⚖️ n°1 de la
     * tranche 7, appliqué tel quel par la 7b).
     *
     * `pendingChoices()` ci-dessus rend l'**offre** — des actions, avec leur identifiant. Celle-ci
     * rend ce que l'attente doit **dire** : quelle instruction attend (`stepIndex`), quel item la
     * pose (`sourceInstanceId`), et parmi quelles cartes on choisit (`candidates`, des descriptions
     * dont l'identifiant d'action est absent — `RiftboundChoiceActions` `#candidates`).
     *
     * **Les deux descendent du MÊME appel**, exactement comme pour une cible : une seconde
     * énumération finirait par servir à l'écran des candidates que `POST /action` refuserait.
     *
     * **`sourceInstanceId` désigne l'item qui RÉSOUT**, ce qui n'est pas la même chose que pour la
     * 355.8 : une carte qui cible attend Pending dans la zone de la Chain (328), une résolution
     * suspendue peut être celle d'une **capacité**, dont la source est restée sur le plateau
     * (`ChainItem` `#zone`). La projection cherche donc la carte des deux côtés, là où
     * `targetDetail()` n'a qu'un endroit à regarder.
     *
     * @return array{stepIndex: int, sourceInstanceId: string, remaining: int, candidates: list<array{instanceId: string, cardId: string, name: string}>}|null
     */
    public function pendingChoiceDetail(Boardgame $board): ?array
    {
        $outstanding = $this->privateZoneChoice($board);

        if ($outstanding === null) {
            return null;
        }

        return [
            'stepIndex' => $outstanding['suspended']->stepIndex,
            'sourceInstanceId' => $outstanding['suspended']->sourceInstanceId(),
            'remaining' => $outstanding['suspended']->remaining,
            'candidates' => $this->choiceActions->candidatesOf($outstanding['actions']),
        ];
    }

    /**
     * Les mêmes cartes, dans la forme masquée qu'une politique CPU consulte (`ChoiceView`).
     *
     * Un relais, et il vaut sa méthode pour la raison de `targetViewFor()` : cette classe est le
     * seul endroit qui traduise une offre pour un décideur, et l'exposer ici évite à
     * `RiftboundAdvanceSession` d'injecter l'énumérateur pour cette seule ligne.
     *
     * Rend `null` quand aucune défausse n'est attendue, plutôt qu'une `ChoiceView` vide que son
     * propre constructeur refuserait (423.4).
     */
    public function choiceViewFor(Boardgame $board, bool $scored = false): ?ChoiceView
    {
        $outstanding = $this->privateZoneChoice($board);

        if ($outstanding === null) {
            return null;
        }

        return new ChoiceView(
            $outstanding['suspended']->seatIndex,
            $outstanding['suspended']->stepIndex,
            $outstanding['suspended']->remaining,
            $this->choiceActions->offered(
                $outstanding['actions'],
                $scored ? $board : null,
                $outstanding['suspended']->seatIndex,
            ),
        );
    }

    /**
     * **423.1.a** — le siège désigne la carte qu'il défausse, et elle part au Trash.
     *
     * Un pas et une décision consignée, comme un choix de cible : la réponse **ne reprend pas** la
     * résolution (`PlayCard` `#une-carte-a-la-fois`), c'est `resumeResolution()` qui le fera au pas
     * suivant. Répondre est un geste de joueur, reprendre est un pas du moteur, et les enchaîner
     * ferait exécuter la suite d'un texte de carte dans un `POST /action`.
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function chooseDiscard(Boardgame $board, int $seatIndex, string $actionId): TurnTaskOutcome
    {
        $outstanding = $this->privateZoneChoice($board)
            ?? throw new TurnRuleViolationException(
                'Rule 423.1.a: no resolution is waiting for a card to be discarded.',
                '423.1.a',
                RefusalCode::NobodyIsAwaited,
            );

        $suspended = $outstanding['suspended'];

        // 437.1.a — « *any number of them* » : la sortie d'une prédiction est une réponse de la MÊME
        // offre, pas un geste de plus (`RiftboundChoiceActions` `#keep`). Elle est traitée AVANT
        // `instanceFor()`, qui ne saurait rendre l'instance de personne.
        $pool = ($this->suspendedEffect($board)->steps ?? [])[$suspended->stepIndex] ?? null;
        $selectsFromPool = $pool?->poolSelectionStep() !== null && $suspended->stage->asksForACardOnTopOfTheDeck();

        // 370.1.b (task-189) — un REGARD avant une révélation, lu avant les trois autres lectures de la
        // même question parce qu'il s'ouvre sur un rang qui les porte (`RiftboundPredictChoice` `#le-regard`).
        $looking = $suspended->stage->asksForACardOnTopOfTheDeck()
            && LookBeforeReveal::isOpen($board->topChainItem(), $suspended->stepIndex);

        if ($looking && $actionId === RiftboundChoiceActions::keepActionId($suspended->stepIndex)) {
            $this->playCard->keepLooked($board, $seatIndex);

            return new TurnTaskOutcome(
                actionId: $actionId,
                rule: '370.1.b',
                seatIndex: $seatIndex,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: [
                    'instanceId' => $suspended->instanceId,
                    'stepIndex' => $suspended->stepIndex,
                    'kept' => 1,
                    'remaining' => 0,
                ],
            );
        }

        if ($actionId === RiftboundChoiceActions::keepActionId($suspended->stepIndex)
            && $suspended->stage->asksForACardOnTopOfTheDeck()
        ) {
            // 425 / 355.13 — « *You may play one* » décliné : rien n'est pris, et « *the rest* »
            // est tout le lot (task-136). C'est la MÊME entrée d'offre que le « je garde tout »
            // d'une prédiction, et un geste différent — le discriminant vit sur le PAS.
            return $selectsFromPool
                ? $this->takeNothingFromPool($board, $seatIndex, $suspended)
                : $this->keepPredicted($board, $seatIndex, $suspended);
        }

        // 412.1 — « *each player MAY return a unit* » décliné (`RiftboundEachSeatChoice` `#decliner`) :
        // la MÊME sortie sans instance, le discriminant vit sur l'arrêt.
        if ($actionId === RiftboundChoiceActions::keepActionId($suspended->stepIndex)
            && $suspended->stage->asksEachSeatToChoose()
        ) {
            return $this->declineForEachSeat($board, $seatIndex, $suspended);
        }

        if ($actionId === RiftboundChoiceActions::keepActionId($suspended->stepIndex)
            && $this->activationCostChoice->killsAnyNumber($board, $suspended)
        ) {
            return $this->stopKillingForCost($board, $seatIndex, $suspended);
        }

        $instanceId = $this->choiceActions->instanceFor($actionId, $outstanding['actions']);

        // <a id="la-meme-question-trois-gestes"></a>
        // 425.4.a — la TROISIÈME lecture de la même question, et le geste change encore : ce qu'on
        // désigne parmi les cartes REGARDÉES est révélé (425.1.a.1) puis pioché (414.1), là où un
        // `[Predict N]` recycle. Le discriminant vit sur le PAS et jamais sur l'arrêt, parce que
        // c'est la carte qui décide ({@see RiftboundPredictChoice} `#parmi-ce-quon-regarde`).
        $takes = $this->suspendedEffect($board)?->steps[$suspended->stepIndex] ?? null;

        // 417 — la MÊME question, un autre geste : ce qu'on désigne au dessus du Main Deck est
        // recyclé (437.1) et non défaussé (423). Les deux gardent leur refus inter-sièges, repris
        // par le geste lui-même : une liste peut être contournée, une règle non
        // (`RiftboundTargetChoice` `#marque`, même stance).
        $card = match (true) {
            // 370.1.b (task-189) — la carte REGARDÉE est recyclée (`PlayCard` `#regarder-avant-de-reveler`).
            $looking => $this->playCard->recycleLooked($board, $seatIndex, $instanceId, $takes),
            // 425 / 437.1 — la SEPTIÈME lecture de la même question (task-136), et le geste change
            // encore : ce qu'on désigne dans un LOT est joué (420.3) ou mis en main (124), là où un
            // `[Predict N]` recycle et où un « *reveal one from among them* » pioche.
            $selectsFromPool => $this->takeFromPool($board, $seatIndex, $suspended, $instanceId),
            $takes?->revealsFromAmongTheTop() === true => $this->takeRevealed(
                $board,
                $seatIndex,
                $suspended->stepIndex,
                $instanceId,
            ),
            $suspended->stage->asksForACardOnTopOfTheDeck() => $this->playCard->recyclePredicted($board, $seatIndex, $instanceId),
            // 412.1 — la CINQUIÈME lecture de la même question (task-154) : ce que le siège désigne
            // parmi SES objets meurt avec ceux des autres une fois le dernier passé.
            $suspended->stage->asksEachSeatToChoose() => $this->designateForEachSeat($board, $seatIndex, $suspended, $instanceId),
            // 417.6 (task-156) — « *recycle 3 from your trash* » (`PlayCard` `#recycler-du-trash`).
            $suspended->stage->asksForACardInTrash() => $this->playCard->recycleFromTrash($board, $seatIndex, $instanceId),
            // 417.5.a (task-175) — la rune désignée passe sous le Rune Deck (`PlayCard` `#lordre-des-runes`).
            $suspended->stage->asksForARuneOrder() => $this->playCard->orderRecycledRune($board, $seatIndex, $instanceId),
            // 417.6 / 423 — la QUATRIÈME lecture de la même question : ce qu'on désigne paie un
            // COÛT (417.3), donc avant que l'item soit finalisé et non pendant une résolution. Le
            // geste dépend de la ZONE, et la zone se dérive de la composante impayée
            // ({@see RiftboundActivationCostChoice} `#la-composante`) : c'est le MÊME lecteur que
            // celui qui a énuméré les candidates, donc l'offre et la réponse ne peuvent pas
            // diverger (`#jamais-deux-listes`). Une réponse mal aiguillée est refusée par le
            // RETRAIT lui-même — une carte du Trash n'est pas dans la main.
            $suspended->stage->paysAnActivationCost() => $this->payActivationCost(
                $board,
                $seatIndex,
                $suspended,
                $instanceId,
            ),
            default => $this->discardInResolution($board, $seatIndex, $suspended->stepIndex, $instanceId),
        };

        // 423.5 — ce qu'il reste à désigner APRÈS ce pas. Lu dans une variable plutôt qu'en ligne :
        // répondre **décrémente** la suspension sans l'effacer (c'est la reprise qui l'efface), et
        // l'écrire ainsi le dit au lieu de le supposer.
        $stillDue = $board->suspendedResolution();

        return new TurnTaskOutcome(
            actionId: RiftboundChoiceActions::actionId($suspended->stepIndex, $instanceId),
            rule: (string) AwaitingKind::Choice->rule(),
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                // L'item, parce qu'une carte défaussée seule ne dit pas *quel texte* l'a demandée —
                // même raison que pour une cible, et un journal relu plus tard n'a pas le plateau.
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                'discardedInstanceId' => $instanceId,
                // Le `cardId` **et** l'instance : c'est le seul geste de ce moteur dont l'objet
                // quitte une zone privée, donc un journal qui ne porterait que l'instance ne dirait
                // pas *quelle carte* a été jetée sans relire un snapshot.
                'discardedCardId' => $card->cardId,
                // Ce qu'il reste à désigner APRÈS ce pas : « Discard 2 » pose deux questions, et
                // une ligne qui ne le dirait pas les rendrait indiscernables.
                'remaining' => $stillDue === null ? 0 : $stillDue->remaining,
            ],
        );
    }

    /**
     * <a id="assez-de-morts"></a>
     * **355.13 — « *any number* » : le contrôleur s'arrête, et l'arrêt se referme** (task-156,
     * `Commander Ledros`). L'entrée `keep` de la 437.1.a, sur l'arrêt de la 1.44 : rien n'est désigné,
     * les morts déjà inscrites sur l'item restent comptées (`ChainItem` `#tues-pour-payer`).
     *
     * @throws TurnRuleViolationException 337.1 — ce n'est pas ce siège qu'on attend
     */
    private function stopKillingForCost(Boardgame $board, int $seatIndex, SuspendedResolution $suspended): TurnTaskOutcome
    {
        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(
                sprintf('Rule 337.1: seat %d is not the one paying this cost.', $seatIndex),
                '337.1',
                RefusalCode::NotYourSeat,
            );
        }

        $board->keepTheRestOfTheSuspendedResolution();

        return new TurnTaskOutcome(
            actionId: RiftboundChoiceActions::keepActionId($suspended->stepIndex),
            rule: '355.13',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                'killed' => $board->chain()->oldestPending()?->killedForAdditionalCost() ?? 0,
                // 702.2.b (task-160) — les buffs dépensés pour payer, le jumeau de `killed`.
                'spent' => $board->chain()->oldestPending()?->buffsSpentForAdditionalCost() ?? 0,
            ],
        );
    }

    /**
     * <a id="la-defausse-est-figee"></a>
     * **423.1.a / 355.15 — la carte défaussée est PRISE, et le rang la retient** (task-144).
     *
     * ```
     * 359.3.e.13. A spell or ability that moves something to a different zone as a cost or effect
     *             can "look back" at its characteristics before it changes zones.
     * ```
     *
     * « *Discard 1. Deal **its** Energy cost as damage* » (`Get Excited!`) nomme la carte que la
     * réponse vient de prendre : sans qu'elle soit figée quelque part, le pas lié n'aurait aucun
     * objet à relire. Elle l'est au rang de la question, par le même `record()` que la carte
     * révélée de `#reveler-puis-prendre` — la table de la 355.15 est la seule mémoire qu'une
     * instruction liée ait (359.3.e.14). « *Discard X* » en fige X, un ordinal chacune.
     *
     * **Aucun `chosen` n'est crié** (355.8) : la finalisation est passée, et la 423.1.a nomme un
     * joueur qui « *chooses* », jamais une cible.
     */
    private function discardInResolution(
        Boardgame $board,
        int $seatIndex,
        int $stepIndex,
        string $instanceId,
    ): CardInstance {
        // L'item est lu sur la Chain et non RECOMPILÉ (`resolving()`) : ce geste ne relit aucun
        // texte, et une défausse demandée par une carte que le corpus a cessé de compiler doit
        // pouvoir se faire — c'est ce qu'elle faisait avant de retenir son choix.
        $item = $board->topChainItem()
            ?? throw new \LogicException('Rule 423.1.a: a discard in resolution has no Chain item to record on.');

        $card = $this->playCard->discard($board, $seatIndex, $instanceId);

        $this->targets->record($item, $stepIndex, $card->instanceId);

        return $card;
    }

    /**
     * <a id="reveler-puis-prendre"></a>
     * **425.1.a.1 / 414.1 — la carte désignée est PRÉSENTÉE, puis PRISE**, et le rang la retient.
     *
     * ```
     * 425.1.a.2. Cards remain in the zone they are being Revealed from.
     * 414.1.     Drawing a card takes a single card from a zone and adds it to the player's Hand.
     * ```
     *
     * **Deux gestes et deux cris**, dans l'ordre du texte de la carte : « *reveal … and draw it* ».
     * Les recopier dans l'autre sens ferait entendre à une écoutante de « *when you reveal* » une
     * carte déjà en main, c'est-à-dire pas là où la 425.1.a.2 la laisse.
     *
     * **Le rang RETIENT la carte prise** (355.15), et c'est ce qui permet au pas suivant de savoir
     * combien il reste à recycler sans qu'aucun champ de `Boardgame` ne bouge
     * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#recycler-le-reste`, ⚖️ n°3 de
     * la task-99). Le rang écrit est celui de la question, jamais un autre : le pas de recyclage
     * n'a aucune contrainte de cible, donc `targetRequirements()` ne le demandera jamais à l'étape 2
     * du Process of Play.
     */
    private function takeRevealed(Boardgame $board, int $seatIndex, int $stepIndex, string $instanceId): CardInstance
    {
        [$item] = $this->resolving($board);

        $card = $this->playCard->takeRevealed($board, $seatIndex, $instanceId);

        $this->targets->record($item, $stepIndex + 1, $card->instanceId);

        return $card;
    }

    /**
     * <a id="prendre-dans-un-lot"></a>
     * **425 / 420.3 / 124 — la carte du lot est DÉSIGNÉE**, et le geste appartient à la réponse.
     *
     * Un relais vers {@see \App\Plugin\Riftbound\Game\Play\PlayCard::takeFromPool()}, qui porte
     * la règle : ce qui vit ici est ce qui vit dans cette classe pour toutes les autres réponses —
     * l'item qui résout et la table de cibles figées.
     */
    private function takeFromPool(
        Boardgame $board,
        int $seatIndex,
        SuspendedResolution $suspended,
        string $instanceId,
    ): CardInstance {
        [$item] = $this->resolving($board);
        $effect = $this->suspendedEffect($board) ?? throw new \LogicException(
            'Rule 340.1: the resolving effect vanished between two reads of the same board.',
        );

        // `PoolSelection` `#le-lot-dun-autre` (task-161) — le lot peut être au dessus du deck d'en face.
        $pool = ($effect->steps[$suspended->stepIndex] ?? null)?->poolSelectionStep()?->fromPool;
        $deck = $pool?->deckOf($board, $suspended->seatIndex) ?? $suspended->seatIndex;

        $card = $board->player($deck)->mainDeck->find($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 437.1: "%s" is not among the cards being looked at.', $instanceId),
                '437.1',
                RefusalCode::ActionNotOffered,
            );

        $this->playCard->takeFromPool(
            $board,
            $seatIndex,
            $item,
            $effect,
            $this->targets->chosenOn($item),
            $instanceId,
        );

        return $card;
    }

    /**
     * **355.13 / 437.1.a — « aucune »**, la réponse que « *You may play one* » autorise.
     *
     * Le jumeau de `keepPredicted()` pour la source de la task-136, et la ligne de journal est la
     * même : ce qu'on a renoncé à prendre est dans `alternatives`, donc « il n'avait rien à jouer »
     * et « il a choisi de ne rien jouer » se distinguent après coup.
     */
    private function takeNothingFromPool(
        Boardgame $board,
        int $seatIndex,
        SuspendedResolution $suspended,
    ): TurnTaskOutcome {
        [$item] = $this->resolving($board);

        $this->playCard->takeFromPool(
            $board,
            $seatIndex,
            $item,
            $this->suspendedEffect($board) ?? throw new \LogicException(
                'Rule 340.1: the resolving effect vanished between two reads of the same board.',
            ),
            $this->targets->chosenOn($item),
            null,
        );

        return new TurnTaskOutcome(
            actionId: RiftboundChoiceActions::keepActionId($suspended->stepIndex),
            rule: '437.1.a',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                'kept' => 0,
                'remaining' => 0,
            ],
        );
    }

    /**
     * **437.1.a — « je garde le reste »**, la seule réponse de ce moteur qui ne désigne rien.
     *
     * Un pas et une décision consignée comme n'importe quelle autre réponse : c'est ce qui rend
     * l'aveu MESURABLE — les cartes offertes sont dans `alternatives`, donc « il n'avait rien à
     * recycler » et « il a choisi de ne rien recycler » se distinguent après coup.
     */
    private function keepPredicted(
        Boardgame $board,
        int $seatIndex,
        SuspendedResolution $suspended,
    ): TurnTaskOutcome {
        $this->playCard->keepPredicted($board, $seatIndex);

        return new TurnTaskOutcome(
            actionId: RiftboundChoiceActions::keepActionId($suspended->stepIndex),
            rule: '437.1.a',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                // Ce qu'il a renoncé à recycler : sans ce nombre, un « keep » à une carte et un
                // « keep » à trois seraient la même ligne de journal.
                'kept' => $suspended->remaining,
                'remaining' => 0,
            ],
        );
    }

    /**
     * **420.3 / 340.1** — la résolution suspendue reprend, et c'est un pas du **moteur**.
     *
     * Rend `null` quand rien n'est à reprendre : soit aucune résolution n'est suspendue, soit il
     * reste une désignation due et c'est un siège qu'on attend.
     */
    /**
     * **337.3 / 383.3.b.1 — reste-t-il une capacité que le MOTEUR finalise seul ?**
     *
     * La sonde PURE que {@see RiftboundAdvanceSession::engineStepIsOutstanding()} lit, et qui
     * remplace le `oldestPending()?->awaitsItsController() === false` qu'elle portait en ligne. Ce
     * qu'elle ajoute est la seconde moitié de la 337.1 depuis la task-39 : un coût de base **non
     * payé** fait attendre le siège, donc le moteur n'a rien à faire tant qu'il l'est.
     *
     * **Elle ne touche pas au plateau**, ce que le docblock de la sonde exige de toutes : ouvrir la
     * question est le travail de `pendingAbility()`, ici on ne fait que constater qu'elle est
     * ouverte. C'est pour cette raison que la condition est relue là-bas plutôt que l'appel lui-même
     * (`ChainItem` `#devoir`).
     */
    /**
     * <a id="le-cout-dactivation-est-public"></a>
     * **108.2.d / 108.7 — le `detail` de cette attente de coût voyage-t-il aux DEUX sièges ?**
     *
     * Un coût d'activation désigne dans le Trash (417.6, public) ou dans la MAIN (423, privée),
     * donc le masquage ne se lit **pas** sur l'arrêt : il se lit sur la composante impayée du coût
     * ({@see RiftboundActivationCostChoice} `#le-masquage-suit-la-zone`). La projection passe par
     * ici plutôt que d'appeler l'énumérateur, pour la raison qui met déjà `pendingModes()` et
     * `pendingLocations()` sur cette classe : un seul point de lecture.
     */
    /**
     * <a id="le-lot-est-il-public"></a>
     * **425.1 / 108.2.a — les candidates d'un lot voyagent-elles aux DEUX sièges ?** (task-136)
     *
     * Ce qui décide n'est ni l'arrêt ni le siège mais ce que la carte a fait AVANT de demander : un
     * lot **révélé** est présenté « *to all players* » (425.1) et ses candidates sont publiques —
     * la stance de la main révélée (425.3.a, task-99) — ; un lot seulement **regardé** reste de
     * l'Information Privée (108.2.a) et se masque comme une prédiction. C'est la discipline de
     * `activationCostIsPublic()` juste en dessous : le masquage se lit sur la COMPOSANTE, jamais
     * sur le `case`.
     */
    public function poolSelectionIsPublic(Boardgame $board): bool
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || !$suspended->stage->asksForACardOnTopOfTheDeck()) {
            return false;
        }

        $pool = ($this->suspendedEffect($board)?->steps[$suspended->stepIndex] ?? null)?->poolSelectionStep();

        return $pool?->fromPool?->public === true;
    }

    public function activationCostIsPublic(Boardgame $board): bool
    {
        return $this->activationCostChoice->isPublic($board)
            // 107.1.d — « *each player kills one of their units* » désigne sur le Board, public
            // ({@see RiftboundEachSeatChoice} `#publique`).
            || ($board->suspendedResolution()?->stage->asksEachSeatToChoose() === true
                && $this->eachSeatChoice->isPublic($board, $this->eachSeatEffect($board)))
            // 108.2.d (task-156) — le Trash est public ({@see SuspensionStage} `#dans-son-trash`).
            || $board->suspendedResolution()?->stage->asksForACardInTrash() === true
            // 107.1.d (task-175) — les runes d'une Base (`PlayCard` `#lordre-des-runes`).
            || $board->suspendedResolution()?->stage->asksForARuneOrder() === true;
    }

    /**
     * **412.1 — la réponse d'un siège sous « *each player kills one of their units* »**, rendue
     * sous la forme d'une carte désignée comme les autres lectures de `chooseDiscard()`.
     */
    private function designateForEachSeat(
        Boardgame $board,
        int $seatIndex,
        SuspendedResolution $suspended,
        string $instanceId,
    ): CardInstance {
        $step = $this->eachSeatChoice->stepOf($this->eachSeatEffect($board), $suspended)
            ?? throw new \LogicException('Rule 412.1: the step each player designates for vanished.');
        $card = $board->findCard($instanceId)
            ?? throw new \LogicException('Rule 412.1: an offered object is nowhere to be found.');

        $this->playCard->designateForEachSeat($board, $seatIndex, $step, $instanceId);

        return $card;
    }

    /**
     * **412.1 — un siège décline sous « *each player MAY return a unit* »** (`Whirlwind`, task-155) :
     * une décision consignée comme les autres, les candidates restant dans `alternatives` — « il
     * n'avait rien à rendre » et « il a choisi de ne rien rendre » se distinguent après coup.
     */
    private function declineForEachSeat(Boardgame $board, int $seatIndex, SuspendedResolution $suspended): TurnTaskOutcome
    {
        $step = $this->eachSeatChoice->stepOf($this->eachSeatEffect($board), $suspended)
            ?? throw new \LogicException('Rule 412.1: the step each player designates for vanished.');

        $this->playCard->designateForEachSeat($board, $seatIndex, $step, '');

        return new TurnTaskOutcome(
            actionId: RiftboundChoiceActions::keepActionId($suspended->stepIndex),
            rule: '412.1',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $suspended->instanceId,
                'stepIndex' => $suspended->stepIndex,
                'remaining' => 0,
            ],
        );
    }

    /**
     * <a id="le-cout-dactivation-est-designe"></a>
     * **417.3 — un coût à désignations a-t-il reçu toutes ses réponses ?**
     *
     * La sonde du NEUVIÈME arrêt, et la seule des trois de cette classe qui porte sur un item
     * Pending d'une capacité **activée**. Elle est distincte de `finalizableAbility()` parce que
     * cet item-là **attend son contrôleur** (`ChainItem::awaitsItsController()` rend `true` pour
     * une activée), donc le moteur ne doit pas le finaliser : il doit refermer l'arrêt et laisser
     * le paiement de la 405 reprendre son cours
     * ({@see RiftboundPaymentAction::completeActivationCost()}).
     */
    public function activationCostIsAnswered(Boardgame $board): bool
    {
        $suspended = $board->suspendedResolution();

        return $suspended !== null
            && $suspended->stage->paysAnActivationCost()
            && $suspended->isAnswered();
    }

    /**
     * **417.3** — l'arrêt se referme, et le siège qui l'attendait est rendu.
     *
     * Refermer AVANT de payer, pour la raison qui fait déjà refermer `pendingAbility()` avant de
     * finaliser : un paiement qui lèverait laisserait sinon une question ouverte sur un item qui
     * n'existe plus.
     *
     * @throws \LogicException si rien de tel n'attend — la sonde a menti
     */
    public function closeActivationCost(Boardgame $board): int
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || !$suspended->stage->paysAnActivationCost() || !$suspended->isAnswered()) {
            throw new \LogicException('Rule 417.3: no answered recycle cost is waiting to be closed.');
        }

        $board->clearSuspendedResolution();

        return $suspended->seatIndex;
    }

    public function finalizableAbility(Boardgame $board): bool
    {
        $suspended = $board->suspendedResolution();

        // 383.3.b.1 / 355.5.b — les DEUX arrêts qui portent sur un item encore Pending font attendre
        // le siège, donc le moteur n'a rien à faire tant que la question est ouverte
        // ({@see SuspensionStage} `#deux-axes`). Le prédicat est lu sur l'arrêt et pas énuméré ici :
        // un quatrième `case` oublié dans une liste écrite en dur se lirait « finalisable ».
        if ($suspended !== null && $suspended->stage->onAPendingItem() && !$suspended->isAnswered()) {
            return false;
        }

        return $board->chain()->oldestPending()?->awaitsItsController() === false;
    }

    /**
     * <a id="un-sort-sans-question"></a>
     * **420.3.b / 358 (task-175) — un sort qu'une résolution a joué, qui n'a plus rien à demander et que
     * le pool couvre, se finalise sans pas de siège.** Un sort joué de la main se finit dans le geste qui
     * le pose ; un sort joué en résolution est posé par `PlayCard` (`#un-sort-joue-en-resolution`), qui
     * ne sait pas finir le Process of Play, et sans cible ni coût il ne restait aucune question pour le
     * faire avancer (mesuré : `Recruit the Vanguard` gardé par `Promising Future`, « *ignoring Energy
     * costs* »). Une question à réponse unique ne se pose pas : c'est un pas du MOTEUR. Sonde PURE.
     */
    public function limitedSpellIsFinishable(Boardgame $board): bool
    {
        $item = $board->chain()->oldestPending();
        $head = $board->suspendedResolution();

        if ($item === null || $head === null || $head->awaitsChainItem !== $item->instanceId || $item->kind !== ChainItemKind::Spell) {
            return false;
        }

        $playable = $this->playables->pendingForItsController($board);
        $cost = $playable?->declaredAdditionalCost() ?? ($playable?->cardAdditional?->optional === false ? $playable->cardAdditional : null);

        return $playable !== null
            && ($cost === null || $cost->questionCount() < 1)
            && $this->modes->outstanding($board) === null
            && $this->targets->outstanding($board, $this->playables->pendingDeflectBudget($board)) === null
            && $this->playables->poolCoversPending($board, $item->controllerIndex, $playable);
    }

    /** `#un-sort-sans-question` — le pas du moteur : l'étape 4 couverte, la carte finit d'être jouée. */
    public function finishLimitedSpell(Boardgame $board): TurnTaskOutcome
    {
        $item = $board->chain()->oldestPending();
        $playable = $this->playables->pendingForItsController($board);

        if ($item === null || $playable === null) {
            throw new \LogicException('Rule 358: no spell played in resolution is waiting to be finished.');
        }

        return $this->finish($board, $item->controllerIndex, $playable);
    }

    public function resumableResolution(Boardgame $board): bool
    {
        $suspended = $board->suspendedResolution();

        // 420.3 / 359.3 (task-161) — une frame PARQUÉE reprend quand le sort qu'elle a joué est SORTI
        // de la Chain, et pas avant (`Boardgame` `#une-question-ouverte`).
        if ($suspended?->isParked() === true) {
            return $board->parkedResolutionIsReleased();
        }

        // 383.3.b.1 / 355.5.b — un arrêt qui porte sur un item **Pending** ne REPREND rien : rien
        // n'a commencé à s'exécuter, et c'est `pendingAbility()` qui enchaîne
        // ({@see SuspensionStage} `#deux-axes`). Sans cette borne, `resumeResolution()` repartirait
        // au rang `stepIndex + 1` d'un effet que personne n'a lancé — elle ferait piocher le
        // marchand SANS que sa capacité soit sur la Chain, et sauterait le pas que la cible vient
        // d'armer.
        if ($suspended !== null && $suspended->stage->onAPendingItem()) {
            return false;
        }

        return $suspended?->isAnswered() === true;
    }

    /**
     * Reprend la résolution là où la question l'avait arrêtée.
     *
     * L'effet est **recompilé** exactement comme dans `resolve()`, et par le même chemin : c'est ce
     * qui garantit qu'une reprise exécute la suite du **même** texte, et non une seconde lecture
     * qui aurait pu diverger.
     */
    public function resumeResolution(Boardgame $board): TurnTaskOutcome
    {
        $suspended = $board->suspendedResolution()
            ?? throw new \LogicException('Rule 340.1: no resolution is suspended, so none can resume.');

        [$item, $card, $compilation] = $this->resolving($board);
        $chosen = $this->targets->designationsOn($item);

        $this->playCard->resumeResolution($board, $compilation->effect, $chosen);

        return new TurnTaskOutcome(
            actionId: 'chain:resume_resolution',
            rule: '420.3',
            seatIndex: $item->controllerIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                // 393 — la CARTE qui a créé l'attente quand l'item n'a aucune source.
                'cardId' => $card === null ? (string) $item->delayedAddress?->cardId : $card->cardId,
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                // Le rang d'où l'on repart, qui est ce qui distingue une reprise d'une résolution :
                // sans lui, deux pas `chain:resume_resolution` d'un même texte seraient identiques.
                'fromStep' => $suspended->stepIndex + 1,
            ],
        );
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
     *
     * <a id="cout-de-base"></a>
     * ## 383.3.b.1 — ET ELLE PEUT S'ARRÊTER POUR DEMANDER (task-39)
     *
     * Une capacité déclenchée qui porte un **coût de base** ne se finalise pas gratuitement : la
     * 383.3.b.1 exige qu'il soit payé *pour* la finaliser. Le pas se coupe donc en trois, dans
     * l'ordre où le contrôleur les traverse :
     *
     * | Ce que le plateau porte | Ce que fait ce pas |
     * |---|---|
     * | rien, et l'item porte un coût | **ouvrir** la question (423.1.a), l'item reste Pending |
     * | une question ouverte et sans réponse | `null` — c'est le SIÈGE qu'on attend, pas le moteur |
     * | une question à laquelle on a répondu | fermer, puis finaliser comme d'habitude |
     *
     * **Ouvrir est un pas de moteur et non une décision** : personne n'a choisi, la 383.3.b.1
     * impose, donc aucune ligne de `session_decisions` — le régime d'une tâche imposée
     * (`.agent/database.md`). Ce que le siège répond ensuite, lui, est une décision et se consigne.
     *
     * **Le coût est RECOMPILÉ depuis le corpus**, jamais relu du snapshot : c'est une fonction pure
     * du `cardId`, l'argument que `resolve()` donne déjà pour l'effet. Ce que le plateau porte est
     * le seul morceau qu'aucun calcul ne retrouve — combien de désignations restent dues.
     */
    public function pendingAbility(Boardgame $board): ?TurnTaskOutcome
    {
        $suspended = $board->suspendedResolution();
        $answered = null;

        if ($suspended !== null && $suspended->stage->onAPendingItem()) {
            // Le siège doit encore répondre : `awaitedSeat()` le rend, et le moteur n'a rien à faire.
            if (!$suspended->isAnswered()) {
                return null;
            }

            // 383.3.b.1 / 355.8 — répondu, donc finalisable. La question se referme AVANT la
            // finalisation : `finalize()` peut faire résoudre (337.2) et une résolution refuse de
            // se suspendre tant qu'une autre question est ouverte.
            $board->clearSuspendedResolution();
            $answered = $suspended->stage;
        }

        $item = $board->chain()->oldestPending();

        if ($item === null || $item->awaitsItsController()) {
            return null;
        }

        // 355 est l'étape **2** et la 357 l'étape **4** : la cible se choisit AVANT le coût, ce que
        // la 356.2.a.2 rend décisif le jour où `[Deflect]` posera un surcoût qui dépend de la cible
        // qu'on vient de désigner (`RiftboundTargetChoice` `#ou-dans-l-ordre`). Aucune capacité du
        // corpus ne porte les deux aujourd'hui ; l'ordre est écrit quand même, parce qu'il est celui
        // du règlement et non une commodité.
        // 355.3 AVANT 355.5, et c'est l'ordre du règlement plutôt qu'une commodité : un mode décide
        // **quelles instructions existent**, donc quelles cibles seront demandées. Lu dans l'autre
        // sens, ce moteur ferait désigner la cible d'une branche que personne n'a prise — et la
        // 355.15 la figerait (`RiftboundModeChoice` `#avant-la-cible`).
        if ($answered !== SuspensionStage::Mode) {
            $mode = $this->modeStep($board, $item);
            if ($mode !== null) {
                return $mode;
            }
        }

        $target = $this->targetStep($board, $item);
        if ($target !== null) {
            return $target;
        }

        if ($answered !== SuspensionStage::BaseCost) {
            // Rend un pas quand la 383.3.b.1 a quelque chose à dire — la question ouverte, ou la
            // capacité retirée faute de pouvoir payer —, `null` quand la capacité n'a pas de coût.
            $baseCost = $this->baseCostStep($board, $item, $answered);
            if ($baseCost !== null) {
                return $baseCost;
            }
        }

        // 383.3.a + 383.3.b — « *you may discard 1 to …* » (`RiftboundEffectCompiler`
        // `#you-may-discard`) : la défausse n'est ouverte qu'APRÈS le oui, donc une défausse
        // répondue dit que le oui a déjà été donné — on ne le redemande pas.
        if ($answered !== SuspensionStage::OptionalCost && $answered !== SuspensionStage::BaseCost) {
            // 383.3.a — le « *you may* » de tête. Il vient APRÈS le coût obligatoire, et l'ordre
            // n'arbitre jamais rien : un nœud `cost_gated` est optionnel **ou** obligatoire, donc
            // le compilateur n'en rend qu'un des deux ({@see EffectCompilation} `#cout-optionnel`).
            $optional = $this->optionalBaseCostStep($board, $item);
            if ($optional !== null) {
                return $optional;
            }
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
        [$item, $card, $compilation] = $this->resolving($board);
        $isAbility = $item->sourceAbilityIndex !== null;

        // 355.15 — les cibles figées à l'étape 2 arrivent d'ici et de nulle part ailleurs : elles
        // sont le seul morceau de cette résolution qu'aucun calcul ne retrouve.
        $chosen = $this->targets->designationsOn($item);

        $this->playCard->resolveTopItem($board, $compilation->effect, $chosen);

        // 355.15 — le JOURNAL porte une cible par rang et garde sa forme : `designationsOn()` est
        // ce que l'EXÉCUTION lit (`EffectExecutor` `#un-rang-n-objets`), et servir ses listes ici
        // changerait la forme d'un `detail` déjà consigné pour les 528 cartes à cible unique. Une
        // clause « *up to N* » y figure donc par sa PREMIÈRE désignation, ce qui est exact de ce
        // que la ligne dit — quel objet ce rang a nommé — et muet sur les suivantes.
        $chosen = $this->targets->chosenOn($item);

        // 420.3 / 423.1.a — la résolution s'est peut-être ARRÊTÉE pour demander (`PlayCard`
        // `#suspendue`). Rien de plus à faire ici : l'item est toujours sur la Chain, le pas est
        // écrit, et c'est `awaiting.kind: choice` qui prendra la suite. Le journal le dit dans le
        // même champ que le reste, plutôt que par un second identifiant d'action — un pas raconte
        // ce qu'il a fait, et ce qu'il a fait est « j'ai commencé à résoudre ».
        $suspendedAt = $board->suspendedResolution()?->stepIndex;
        $inert = $compilation->effect?->inertInstructions() ?? [];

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
                // 393 — la CARTE qui a créé l'attente quand l'item n'a aucune source.
                'cardId' => $card === null ? (string) $item->delayedAddress?->cardId : $card->cardId,
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                'steps' => $compilation->effect === null
                    ? []
                    : array_map(
                        // 108.2 — le label du PAS : une destination fait partie de l'instruction,
                        // donc de son nom ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep}
                        // `#le-label-dun-pas`). C'est ce qui rend « *sur le dessus* » et « *sur le
                        // dessous* » distinguables dans une remesure.
                        static fn ($step): string => $step->label(),
                        $compilation->effect->steps,
                    ),
                // 355.15 — ce que l'item visait au moment de résoudre. Absent quand rien n'était
                // ciblé, plutôt qu'une table vide qui se lirait comme « les cibles ont disparu ».
                ...($chosen === [] ? [] : ['targets' => $chosen]),
                // 420.3.c / 359.3.e.6 (task-203, lecture A) — l'instruction que cette carte imprime et qui ne fait
                // rien quand elle résout (`InertInstruction` `#la-lecture-litterale`) : « *play this from your
                // trash* » n'a rien offert, rien rejoué. Absent sur toute carte qui n'en porte pas.
                ...($inert === [] ? [] : ['inert_instruction' => $inert]),
                // 423.1.a — absent quand la résolution est allée jusqu'au bout, ce qui est le cas
                // ordinaire : présent, il dit à quel rang elle s'est arrêtée pour demander.
                ...($suspendedAt === null ? [] : ['suspendedAt' => $suspendedAt]),
            ],
        );
    }

    /**
     * L'item qui résout, sa carte source, et ce que le corpus en compile — les trois choses dont
     * `resolve()` et `resumeResolution()` ont besoin, lues **une seule fois**.
     *
     * Extraite parce que les deux doivent lire le même texte : une reprise qui recompilerait
     * autrement exécuterait la suite d'un autre effet que celui qui s'est suspendu, et rien ne le
     * dirait — le genre de divergence que ce dépôt refuse en partageant le lecteur plutôt qu'en le
     * recopiant.
     *
     * Une carte dont la compilation échoue **ici** est une contradiction et non un refus : la même
     * compilation a autorisé à la jouer quelques pas plus tôt (`RiftboundPlayableCards` `#jouable`),
     * donc c'est le corpus qui a bougé sous la partie — bruyant plutôt que poli.
     *
     * @return array{0: ChainItem, 1: CardInstance|null, 2: EffectCompilation} le deuxième vaut
     *         `null` pour une capacité RETARDÉE, qui n'a aucune source (393, {@see ChainItem}
     *         `#sans-source`)
     */
    private function resolving(Boardgame $board): array
    {
        $item = $board->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');

        // 401 / 328 — **c'est le `kind` qui décide et jamais `sourceAbilityIndex`**, ce que
        // `RiftboundChainView` `#source` énonce depuis la task-19 et que cette ligne lisait de
        // travers : le rang répond à « *laquelle* des capacités », pas à « est-ce une capacité ».
        // Les deux réponses coïncidaient tant qu'une capacité en portait toujours un ; une
        // capacité SYNTHÉTISÉE par un mot-clef n'en a aucun (816.1.b, `ChainItem`
        // `#capacite-synthetisee`), donc l'ancienne lecture serait allée chercher sa source dans
        // la zone de la Chain, où une capacité n'est jamais.
        $isAbility = $item->kind === ChainItemKind::Ability;

        // 383.3 / `ChainItem` `#zone` — la **source** d'une capacité ne quitte pas sa zone : elle
        // est sur le plateau, pas dans la zone de la Chain. La chercher là où un sort attend
        // rendrait `null` sur toute capacité qui résout.
        //
        // 393 — une capacité RETARDÉE n'a AUCUNE source, et c'est la règle qui l'écrit : le sort
        // qui l'a créée a fini de résoudre. `null` y est donc la réponse, jamais un défaut
        // ({@see ChainItem} `#sans-source`).
        $card = $item->delayedAddress !== null
            ? null
            : (($isAbility
                ? $board->findCard($item->sourceInstanceId())
                : $board->chain()->zone->find($item->sourceInstanceId()))
                ?? throw new \LogicException(sprintf(
                    'Rule %s: the source of chain item "%s" is nowhere to be found.',
                    $isAbility ? '383.3' : '328',
                    (string) $item->instanceId,
                )));

        // 816.1.b — la capacité que le mot-clef ÉCRIT : aucun artefact à ouvrir, aucun rang à
        // lire (`RiftboundEffectCompiler` `#capacite-de-mot-clef`), donc elle n'a pas d'adresse et
        // sa branche passe AVANT l'aiguillage ({@see ChainItem} `#ladresse`).
        //
        // 355.15 — pour toutes les autres, les choix figés de l'étape 2 voyagent avec l'item, donc
        // une carte MODALE recompile la BRANCHE retenue : l'adresse les porte.
        // 812 — la question est `synthesizesItsAbility()` : un `[Legion]` porte le mot-clef et
        // son RANG, donc il passe par l'adresse comme une déclenchée imprimée
        // ({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword} `#ecrite-sur-la-carte`).
        $compilation = $item->sourceKeyword?->synthesizesItsAbility() === true && $card !== null
            ? $this->effects->compileKeywordAbility($item->sourceKeyword, $card->cardId, $board, $card)
            : $this->effects->compileAt(
                $item->effectAddress($board) ?? throw new \LogicException(sprintf(
                    'Rule 340.1: chain item "%s" has no effect to resolve.',
                    (string) $item->instanceId,
                )),
                $item->delayedStepIndex,
            );

        if (!$compilation->isExecutable) {
            throw new \LogicException(sprintf(
                'Rule 340.1: "%s" was played but its effects are not executable (%s: %s).',
                $card === null ? $item->delayedAddress->cardId : $card->cardId,
                (string) $compilation->refusal?->value,
                (string) $compilation->detail,
            ));
        }

        return [$item, $card, $compilation];
    }

    /**
     * **383.3.b / 383.3.b.1 — le coût de base de CET item, s'il en a un**, et ce que ce moteur en
     * fait tout de suite.
     *
     * Rend `null` quand la capacité n'en porte aucun — le cas de toutes celles écrites avant la
     * task-39 —, et sinon un pas qui dit **laquelle des deux issues** s'est produite :
     *
     * | Issue | `actionId` | Ce que le plateau porte après |
     * |---|---|---|
     * | le coût est payable | `chain:await_base_cost` | l'item est encore Pending, une question est ouverte |
     * | la main ne peut pas le payer | `chain:base_cost_unpaid` | l'item a quitté la Chain, rien n'a résolu |
     *
     * **Un item-carte n'a pas de coût de base**, et la garde est le `sourceAbilityIndex` : la
     * 383.3.b ne parle que d'une Triggered Ability, et une carte paie son coût par la 445.
     *
     * **Une capacité ACTIVÉE n'y passe pas non plus** et le contrôle n'est pas ici : elle attend
     * son contrôleur (`ChainItem::awaitsItsController()`), donc l'appelant a déjà rendu `null`
     * avant d'arriver. Ses coûts non standard sont ceux de la 357.2 ({@see ActivationCost}), payés
     * par la source au moment où on la déclare.
     */
    /**
     * <a id="modes-sans-arret"></a>
     * **355.3 — ouvrir la question du mode pour une CAPACITÉ**, et pour une capacité seulement.
     *
     * Un **sort** n'en a pas besoin : son item Pending attend déjà son contrôleur par la 337.1
     * (`awaitsItsController()`), donc le moteur ne finalise rien et la projection lit l'offre. Une
     * **capacité** déclenchée, elle, est finalisée par le moteur (383.3) — sans arrêt, elle serait
     * finalisée avec un mode que personne n'a choisi, et la résolution exécuterait le premier.
     * D'où la même garde de forme que `targetStep()` : `sourceAbilityIndex === null` sort.
     *
     * **AUCUNE carte du corpus n'y tombe aujourd'hui**, et c'est mesuré carte par carte : SEPT des
     * onze nœuds `choice` du corpus vivent dans une capacité — `Udyr, Wildman` (ogn-157-298) et les
     * trois `Unforgiven` (ogn-259-298, ogn-305-298, ogn-305-star-298) en activée, `Qiyana,
     * Victorious` (ogn-155-298), `Royal Entourage` (sfd-039-221) et `Buhru Captain` (sfd-091-221)
     * en déclenchée — et les sept sont refusées, **chacune par un mode différent** :
     * `choice:restriction:unrecorded` pour Udyr, `choice:mode:1:unsupported_effect:move:from:base`
     * pour les trois Unforgiven, `:channel.target`, `:ready:no_target` et `:optional:draw` pour les
     * trois autres. L'unique occupant réel de la 355.3 est un SORT (`Mesmerize`, ven-052-166), qui
     * ne passe pas par ici. La branche est écrite parce que sans elle la 383.3 finaliserait en
     * silence, ce qui est le défaut que ce dossier refuse — pas parce qu'une carte l'atteint.
     */
    private function modeStep(Boardgame $board, ChainItem $item): ?TurnTaskOutcome
    {
        if ($item->sourceAbilityIndex === null && $item->sourceKeyword === null) {
            return null;
        }

        $outstanding = $this->modes->outstanding($board);

        if ($outstanding === null || $outstanding['item'] !== $item) {
            return null;
        }

        $this->playCard->openMode($board, $item, $outstanding['stepIndex'], $outstanding['seat']);

        return $this->abilityOutcome($board, $item, 'chain:await_mode', '355.3', $outstanding['stepIndex']);
    }

    /**
     * <a id="cible-declenchee"></a>
     * **355.5.b / 355.8 — la CIBLE que cette capacité déclenchée doit encore désigner**, ou `null`
     * quand elle n'en doit aucune (task-40, tranche 3).
     *
     * Le pendant de `baseCostStep()` à l'étape 2 du Process of Play, et il rend **trois** réponses
     * là où le coût en rendait deux :
     *
     * | Ce que la dérivation trouve | Ce que ce pas fait |
     * |---|---|
     * | rien à choisir | `null` — la capacité se finalise comme n'importe quelle autre |
     * | un rang, avec des candidates | **ouvrir** la question (355.8), l'item reste Pending |
     * | un rang, **sans** candidate | **retirer** l'item (383.3.a.2, `PlayCard` `#retiree`) |
     *
     * **`resolveObviousChoices()` court d'abord**, et ce n'est pas une optimisation : la 355.10.d.2
     * dit qu'une cible unique *reste* une cible mais n'est pas un choix, donc la poser sans insérer
     * de pas est ce que la règle demande — le même arbitrage que la 445 quand le pool couvre. Sans
     * elle, `Inviolus Vox` demanderait à son contrôleur de désigner la seule unité amie du plateau.
     *
     * <a id="pas-une-carte"></a>
     * **Il ne vise QUE les items de capacité**, et la garde est la même que celle de
     * `baseCostStep()` : une carte choisit ses cibles à l'étape 2 de **son** process, où son
     * contrôleur les lui demande déjà (`awaitsItsController()` rend `true`, donc `pendingAbility()`
     * a rendu `null` avant d'arriver ici). Une seconde ouverture sur ce chemin poserait la même
     * question deux fois.
     */
    private function targetStep(Boardgame $board, ChainItem $item): ?TurnTaskOutcome
    {
        // 401 / 328 — **c'est le `kind` qui décide et jamais `sourceAbilityIndex`**, la correction
        // que `resolving()` `#deux-compilations` a déjà faite : une capacité SYNTHÉTISÉE par un
        // mot-clef (816.1.b, 819.1.c, 821.1.c) n'a aucun rang, donc l'ancienne lecture la traitait
        // comme une carte et ne lui demandait jamais sa cible — l'attache résolvait alors en visant
        // `null` (359.3.e.6), sans erreur et sans trace.
        if ($item->kind !== ChainItemKind::Ability) {
            return null;
        }

        // 355.10.d.2 — ce qui n'est pas un choix est posé sans qu'on demande.
        $this->targets->resolveObviousChoices($board, $item);

        $outstanding = $this->targets->outstanding($board);

        if ($outstanding === null || $outstanding['item'] !== $item) {
            return null;
        }

        $stepIndex = $outstanding['stepIndex'];

        if ($outstanding['actions'] === []) {
            // 355.8 — « *valid choices must be made for all targets* », et aucune ne peut l'être.
            $this->playCard->withdrawPendingAbility($board, $item);

            return $this->abilityOutcome($board, $item, 'chain:no_legal_target', '355.8', $stepIndex);
        }

        $this->playCard->openTriggeredTarget($board, $item, $stepIndex);

        return $this->abilityOutcome($board, $item, 'chain:await_target', '355.5.b', $stepIndex);
    }

    /**
     * Le pas que les deux issues de `targetStep()` rendent, dans la forme de `baseCostStep()`.
     *
     * **Aucune ligne de `session_decisions`** : ouvrir une question — ou constater qu'il n'y a rien
     * à demander — est une tâche imposée et non une décision, donc personne n'a choisi et
     * `alternatives` serait vide (`.agent/database.md`). Ce que le siège répond ensuite, lui, se
     * consigne.
     */
    private function abilityOutcome(
        Boardgame $board,
        ChainItem $item,
        string $actionId,
        string $rule,
        int $stepIndex,
    ): TurnTaskOutcome {
        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: $rule,
            seatIndex: $item->controllerIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                'stepIndex' => $stepIndex,
            ],
        );
    }

    private function baseCostStep(Boardgame $board, ChainItem $item, ?SuspensionStage $answered = null): ?TurnTaskOutcome
    {
        if ($item->sourceAbilityIndex === null) {
            return null;
        }

        $card = $board->findCard($item->sourceInstanceId());
        if ($card === null) {
            return null;
        }

        $compilation = $this->effects->compileAbility(
            // 479.3 (task-149) — le TEXTE d'une capacité empruntée (`ChainItem` `#la-capacite-empruntee`).
            $item->borrowedCardId ?? $card->cardId,
            $item->sourceAbilityIndex,
            $item->sourceAbilitySection,
        );

        if ($compilation->baseCost === null) {
            return null;
        }

        // 383.3.a — `RiftboundEffectCompiler` `#you-may-discard` : le oui/non d'abord, la défausse
        // ensuite. Tant que le contrôleur n'a pas dit oui, le coût de base attend.
        if ($compilation->optionalBaseCost !== null && $answered !== SuspensionStage::OptionalCost) {
            return null;
        }

        // 383.3.b / 417.3 — « *Recycle me* » (`Ekko, Recurrent`) ne pose aucune question : payé,
        // la capacité se finalise dans ce MÊME pas (`null`) ; impayable, elle est retirée.
        $first = $compilation->baseCost->steps[0];
        if ($first->effect === ExecutableEffect::Recycle) {
            if ($this->playCard->payRecycledSourceBaseCost($board, $item)) {
                return null;
            }

            return new TurnTaskOutcome(
                actionId: 'chain:base_cost_unpaid',
                rule: '417.3',
                seatIndex: $item->controllerIndex,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: [
                    'cardId' => $card->cardId,
                    'instanceId' => $item->instanceId,
                    'abilityIndex' => $item->sourceAbilityIndex,
                    'due' => 1,
                ],
            );
        }

        // 204.1.c / 383.3.b.1 (task-212) — « *exhaust me to …* » (`Titanic Shrine`) ne pose aucune question : payé, la
        // capacité se finalise dans ce MÊME pas ; impayable (déjà épuisée, 415.1.c), elle est retirée
        // (`PlayCard` `#epuiser-la-source`).
        if ($first->effect === ExecutableEffect::Exhaust) {
            if ($this->playCard->payExhaustedSourceBaseCost($board, $item)) {
                return null;
            }

            return new TurnTaskOutcome(
                actionId: 'chain:base_cost_unpaid',
                rule: '383.3.b.1',
                seatIndex: $item->controllerIndex,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: [
                    'cardId' => $card->cardId,
                    'instanceId' => $item->instanceId,
                    'abilityIndex' => $item->sourceAbilityIndex,
                    'due' => 1,
                ],
            );
        }

        // 383.3.b.1 (task-228) — « *kill this to …* » (`Dockside Lock-Up`, `RiftboundEffectCompiler` `#tuer-la-source`) ne
        // pose aucune question : payé, la capacité se finalise dans ce MÊME pas ; impayable (la source a quitté le Board),
        // elle est retirée (`PlayCard` `#tuer-la-source`).
        if ($first->effect === ExecutableEffect::Kill) {
            if ($this->playCard->payKilledSourceBaseCost($board, $item)) {
                return null;
            }

            return new TurnTaskOutcome(
                actionId: 'chain:base_cost_unpaid',
                rule: '383.3.b.1',
                seatIndex: $item->controllerIndex,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: [
                    'cardId' => $card->cardId,
                    'instanceId' => $item->instanceId,
                    'abilityIndex' => $item->sourceAbilityIndex,
                    'due' => 1,
                ],
            );
        }

        // 441.3.a (task-197) — « *you may [Burn 1] to …* » (`RiftboundEffectCompiler` `#you-may-burn`) : rien à
        // désigner, rien d'impayable (441.4) — payé dans ce MÊME pas, et la capacité se finalise.
        if ($first->effect === ExecutableEffect::Burn) {
            $this->playCard->payBurnedBaseCost($board, $item, (int) $first->amount);

            return null;
        }

        $due = (int) $compilation->baseCost->steps[0]->amount;
        $opened = $this->playCard->openBaseCost($board, $item, $compilation->baseCost);

        return new TurnTaskOutcome(
            actionId: $opened ? 'chain:await_base_cost' : 'chain:base_cost_unpaid',
            rule: '383.3.b.1',
            seatIndex: $item->controllerIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'cardId' => $card->cardId,
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                // Ce que la capacité demande, et non ce que la main peut donner : c'est le second
                // qui décide de l'issue, et le premier qui explique pourquoi (423.5).
                'due' => $due,
            ],
        );
    }

    /**
     * **383.3.a — ce qu'il reste à payer d'un coût OPTIONNEL**, dans la forme exacte de la 445.
     *
     * Les deux premières clefs sont les mêmes et portent la même chose : ce que le pool ne couvre
     * pas encore. `anyPower` reste **absente** — un coût optionnel du corpus n'a aucun surcoût de
     * `[Deflect]`, la 356.2.a.2 taxant qui CIBLE et non qui paie un « you may ».
     *
     * <a id="paidwith-optionnel"></a>
     * **`paidWith` ENTRE ICI DEPUIS LA TASK-81**, et c'est la même clef que la 445 sert déjà : la
     * 383.3.a accepte les trois colonnes de la 356.7 (`RiftboundEffectCompiler` `#you-may`), donc
     * un « *you may exhaust me to …* » a bien quelque chose à publier là. Elle porte des
     * **identifiants** et jamais des phrases — `exhaust`, `kill`, `spend_buff`, `xp:{n}` — et reste
     * **ABSENTE** quand rien ne s'applique, jamais `[]` : c'est la stance de tout ce payload
     * (`.agent/routing.md`, « une absence et un vide ne disent pas la même chose »).
     *
     * **Le nombre servi n'y est PAS un reste-à-payer**, à la différence des deux clefs de
     * ressources, et c'est ce qui interdit de les lire pareil : on n'épuise pas une source « à
     * moitié ». Ce que `paidWith` dit est *ce qu'il faudra faire*, pas *ce qui manque encore* —
     * exactement ce que la 445 y met déjà pour une capacité activée.
     *
     * **Aucune clef ne dit que c'est optionnel**, et c'est délibéré : ce que l'attente doit dire
     * est ce qui reste dû, jamais une façon d'y répondre (`#reste-a-payer`). Le choix se lit dans
     * l'**offre**, où `basecost:decline:` figure à côté des `add:` — c'est là qu'un client va
     * chercher ce qu'il peut faire, et y répondre deux fois serait deux vérités à tenir d'accord.
     *
     * @return array{energy: int, power: array<string, int>, paidWith?: list<string>}
     */
    private function remainingOptionalCost(Boardgame $board, int $seatIndex, ActivationCosts $cost): array
    {
        $player = $board->player($seatIndex);
        // 377.2.b — un coût de base n'est ni un jeu ni une activation, donc seules les poches de
        // MOMENT l'admettent ({@see Payable} `#trois-formes`). La MÊME question que
        // `RiftboundOptionalBaseCost::poolCovers()` et `PlayCard::payOptionalBaseCost()` posent.
        $for = Payable::other($board->showdown() !== null);
        $resources = $cost->resources;
        $domain = $resources->powerDomain();
        $duePower = $domain === null ? 0 : $resources->power - (int) ($player->spendablePower($for)[$domain] ?? 0);

        $paidWith = $cost->paidWith();

        $remaining = [
            'energy' => (int) max(0, $resources->energy - $player->spendableEnergy($for)),
            'power' => $domain !== null && $duePower > 0 ? [$domain => $duePower] : [],
        ];

        // 135.2.e.5 — le `[A]` d'un coût COMPOSITE (task-126, `Power Nexus`), compté sur ce que le
        // pool porte ENCORE une fois la part qui nomme un domaine servie — exactement l'ordre que
        // `PlayCard::payAnyPower()` `#apres-le-domaine` applique en dépensant. **ABSENTE quand rien
        // ne s'applique**, jamais `0` : c'est la stance de la clef `power` juste au-dessus.
        $dueAnyPower = $resources->anyPower
            - max(0, array_sum($player->spendablePower($for)) - $resources->power);

        if ($dueAnyPower > 0) {
            $remaining['anyPower'] = $dueAnyPower;
        }

        if ($paidWith !== []) {
            $remaining['paidWith'] = $paidWith;
        }

        return $remaining;
    }

    /**
     * <a id="ouvrir-le-you-may"></a>
     * **383.3.a — ouvrir la question, et rien d'autre.**
     *
     * Rend `null` quand la capacité ne porte aucun coût optionnel, et un pas quand la question
     * vient d'être posée. **Il n'y a pas de troisième issue**, à la différence de `baseCostStep()`
     * qui peut retirer la capacité sur-le-champ : un coût optionnel impayable **maintenant** n'est
     * pas un refus, le contrôleur pouvant taper ses runes pendant l'attente (445.2.c) puis décider
     * ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#toujours-ouvert`).
     *
     * **Ouvrir est un pas de MOTEUR et non une décision** : personne n'a choisi, la 383.3.a impose
     * seulement qu'on demande — donc aucune ligne de `session_decisions`, le régime d'une tâche
     * imposée. Ce que le siège répond ensuite, lui, est une décision et se consigne.
     */
    private function optionalBaseCostStep(Boardgame $board, ChainItem $item): ?TurnTaskOutcome
    {
        $cost = $this->optionalCosts->costOf($board, $item);

        if ($cost === null) {
            // 821.1.c.5 — « *If the Equip cost can't be paid … it stays in its current location* ».
            // La capacité de la 821 a DÉSIGNÉ un Equipment dont le coût n'est pas payable : la
            // seule réponse possible serait de décliner, donc la question ne se pose pas
            // (`WeaponmasterEquip` `#ce-qui-nest-pas-payable`) et l'item est retiré comme il l'est
            // quand un « *you may* » est décliné (383.3.a.2). Rien ne s'attache, l'unité reste
            // posée. Pour tout autre item, `null` veut dire « aucun coût optionnel », et le moteur
            // finalise — la lecture d'avant cette tranche, inchangée.
            if ($this->weaponmaster->chosenEquipmentOf($board, $item) !== null) {
                $this->playCard->withdrawPendingAbility($board, $item);

                return $this->abilityOutcome($board, $item, 'chain:cost_not_payable', '821.1.c.5', 0);
            }

            return null;
        }

        $this->playCard->openOptionalBaseCost($board, $item, $this->optionalCosts->askedSeat($board, $item));

        $paidWith = $cost->paidWith();

        return new TurnTaskOutcome(
            actionId: 'chain:await_optional_cost',
            rule: '383.3.a',
            seatIndex: $item->controllerIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                // Ce que la capacité DEMANDE, et non ce que le pool peut donner : le second décide
                // de ce qui est offert, le premier explique pourquoi on demande (383.3.a).
                'energy' => $cost->resources->energy,
                'power' => $cost->resources->power,
                'domain' => $cost->resources->powerDomain(),
                // 357.2 / 730.2 — les deux autres colonnes de la 356.7, en identifiants et jamais
                // en phrases, ABSENTES quand la capacité n'en demande aucune : sans elles, le
                // journal d'un « *you may exhaust me* » aurait lu « coût zéro ».
                ...($paidWith === [] ? [] : ['paidWith' => $paidWith]),
            ],
        );
    }

    /**
     * @throws TurnRuleViolationException
     */
    private function finish(
        Boardgame $board,
        int $seatIndex,
        RiftboundPlayableCard $playable,
    ): TurnTaskOutcome {
        // **Lue AVANT `complete()`**, et l'ordre est la moitié de la ligne : finaliser un permanent
        // le fait quitter la Chain (359.2), donc l'item — et le choix de la 355.2 qu'il porte —
        // n'existe plus après. C'est la seule source qui vaille pour les deux autres appelants
        // (`pay()`, `chooseTarget()`), dont l'action ne nomme aucune Location.
        $destination = $this->recordedLocation($board, $playable);
        // 420.1.a — lue au MÊME endroit et pour la même raison que la Location juste au-dessus :
        // finaliser un permanent le fait quitter la Chain (359.2), donc l'item et l'origine qu'il
        // porte n'existent plus après `complete()`.
        $origin = $board->chain()->oldestPending()?->origin;

        // 356.2.a.2 / 809.1.c — lu au MÊME endroit et pour la même raison que les deux au-dessus :
        // il se calcule sur les cibles que l'item porte, et l'item n'existe plus après `complete()`.
        // C'est du corpus (`RiftboundDeflectCost` `#qui`), donc `Game/` le reçoit au lieu d'aller le
        // chercher — comme `carriesAmbush` et `isNonUnitGear` juste à côté.
        $item = $board->chain()->oldestPending();
        $deflect = $item === null ? 0 : $this->targets->committedSurchargeOn($board, $item);

        $this->playCard->complete(
            $board,
            $seatIndex,
            // 356 — l'ENTRÉE du calcul et jamais sa sortie ({@see RiftboundPlayableCard}
            // `#lentree-du-calcul`) : `complete()` rechiffre le Total Cost au site unique.
            $playable->costToRecompute(),
            $playable->carriesAmbush,
            isNonUnitGear: $playable->isNonUnitGear(),
            deflectSurcharge: $deflect,
            // 820.1.c — le montant que la CARTE écrit pour le coût DÉCLARÉ, lu de l'offre et jamais
            // du corpus : c'est la même frontière que `carriesAmbush` et `isNonUnitGear` juste
            // au-dessus ({@see \App\Plugin\Riftbound\Game\Play\AdditionalCost} `#qui-ecrit-le-montant`).
            writtenAdditional: $playable->writtenCostFor($playable->declaredKey()),
            // 356.2.b.1 — le coût additionnel DÉCLARÉ, lu de l'offre et jamais du corpus
            // ({@see RiftboundPlayableCard} `#le-cout-additionnel-a-payer`).
            cardAdditional: $playable->additionalCostToRecompute(),
            // 730.2 — l'XP que ce Play dépense, qui ne passe par aucun `CardCost` (163).
            xpCost: $playable->additionalXpCost(),
            // 377.2.b — CE que ce paiement paie, pour que les poches fléchées comptent ou non. Lu
            // de l'offre comme les trois champs au-dessus, et pour la même raison : les
            // classifications sont du corpus, que `Game/` ne lit pas (§7.3).
            payable: $this->playables->playingPayable($board, $playable->card),
            // 420.3.b (task-161) — les termes d'une résolution parquée (`RiftboundPlayableCards`
            // `#les-termes-dune-frame`), `null` pour toute carte jouée par son contrôleur.
            limitedCost: $playable->limitedCost,
        );

        // 359.2.c contre 359.2.d — la règle CITÉE suit la carte, comme la règle d'un `play:` suit
        // sa fenêtre (353 / 338.1.a / 347.1). Le journal doit dire par quel alinéa cette carte est
        // entrée, sinon un Gear entré prêt se lirait sous la règle qui fait entrer une unité
        // épuisée.
        //
        // **Et une TROISIÈME règle depuis la task-42** : une unité accélérée entre prête par un
        // **remplacement** (805.6) et non par la 359.2.c, qui décrit ce qu'il remplace. Citer la
        // 359.2.c pour elle dirait « entrée épuisée » d'une unité qui ne l'est pas.
        $rule = match (true) {
            $playable->isNonUnitGear() => '359.2.d',
            $playable->declared?->entersReady() === true => '805.6',
            default => '359.2.c',
        };

        return $this->outcome($board, $seatIndex, $playable, true, $rule, $destination, $origin);
    }

    /**
     * 355.15 — la Location que l'étape 2 a figée sur le Pending Chain Item, telle qu'elle s'écrit
     * dans un identifiant d'action.
     *
     * `null` pour une carte qui n'entre nulle part : `PlayCard::begin()` inscrit un `location` sur
     * **tout** item, un sort compris (la Base y est la valeur qui ne veut rien dire), donc lire le
     * choix ne suffit pas — c'est l'offre qui dit si la question se posait (`RiftboundPlayableCards`
     * `#pour-les-unites`).
     */
    private function recordedLocation(Boardgame $board, RiftboundPlayableCard $playable): ?string
    {
        if ($playable->locations() === []) {
            return null;
        }

        $choice = $board->chain()->oldestPending()?->choice('location');

        return is_string($choice) ? $choice : $playable->defaultLocation()->id();
    }

    /**
     * Ce que le journal doit pouvoir raconter d'un pas de jeu de carte.
     *
     * Le Rune Pool **après** y figure pour la raison que `RiftboundApplySessionAction` donne déjà :
     * 166.3 dit qu'Energy et Power n'ont pas de marqueur physique, donc l'écrire est la seule façon
     * de relire une partie et de savoir ce qui était payable à ce moment-là.
     */
    /**
     * Ce que le journal doit pouvoir raconter d'un choix de cible — le rang visé et l'objet, qui
     * sont les deux moitiés de l'identifiant.
     */
    private function targetOutcome(
        Boardgame $board,
        int $seatIndex,
        ?string $itemInstanceId,
        int $stepIndex,
        string $targetInstanceId,
    ): TurnTaskOutcome {
        return new TurnTaskOutcome(
            actionId: RiftboundTargetActions::actionId($stepIndex, $targetInstanceId),
            rule: '355.8',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                // L'item, parce qu'une cible seule ne dit pas *pour quelle carte* elle a été
                // choisie — et un journal relu des mois plus tard n'a pas le plateau sous les yeux.
                'instanceId' => $itemInstanceId,
                'stepIndex' => $stepIndex,
                'targetInstanceId' => $targetInstanceId,
            ],
        );
    }

    /**
     * <a id="refaire-une-cible"></a>
     * **751 / 753 / 754 — le nouveau contrôleur refait une cible** (`RiftboundTargetChoice` `#nouveaux-choix`),
     * l'ancienne comprise (753). La suite est {@see self::settleNewChoices()}.
     *
     * @param array<string, mixed> $former
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function chooseNewTarget(
        Boardgame $board,
        int $seatIndex,
        string $actionId,
        ChainItem $item,
        array $former,
    ): TurnTaskOutcome {
        $outstanding = $this->targets->outstanding($board)
            ?? throw new \LogicException('Rule 751: the new choices question vanished.');

        if ($item->controllerIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 751: seat %d makes the new choices, not seat %d.',
                $item->controllerIndex,
                $seatIndex,
            ), '751', RefusalCode::NotYourSeat);
        }

        $stepIndex = $outstanding['stepIndex'];
        $outcome = $this->doneOutcome($board, $seatIndex, $item->instanceId, $stepIndex);

        if (RiftboundTargetActions::isDone($actionId, $stepIndex) && $this->offers($actionId, $outstanding['actions'])) {
            $this->targets->recordDone($item, $stepIndex);
        } else {
            $instanceId = $this->targetActions->instanceFor($actionId, $outstanding['actions']);
            $this->targets->record($item, $stepIndex, $instanceId);
            $outcome = $this->targetOutcome($board, $seatIndex, $item->instanceId, $stepIndex, $instanceId);
        }

        $this->settleNewChoices($board, $item, $former);

        return $outcome;
    }

    /**
     * **753 / 753.2 / 754 — ce qui reste après une réponse aux nouveaux choix** : une question, ou la résolution
     * qui a demandé reprend — toutes les cibles crient `chosen` quand les choix sont refaits (754, « *even if it
     * previously targeted the same Game Object* »), aucune quand l'instruction est niée (753.2).
     *
     * @param array<string, mixed> $former
     */
    private function settleNewChoices(Boardgame $board, ChainItem $item, array $former): void
    {
        $settled = $this->targets->settle($board, $item, $former);

        if ($settled === NewChoicesSettlement::Asking) {
            return;
        }

        if ($settled === NewChoicesSettlement::Made) {
            PlayCard::announceNewTargets($board, $item);
        }

        $board->answerSuspendedResolution();
    }

    /**
     * **752.1 / 753 — le nouveau contrôleur refait le MODE** (`RiftboundModeChoice` `#refaire-le-mode`) :
     * le rang est posé, puis les cibles du mode se refont par la question de cible (`#nouveaux-choix`).
     *
     * @param array<string, mixed> $former
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function chooseNewMode(Boardgame $board, int $seatIndex, string $actionId, ChainItem $item, array $former): TurnTaskOutcome
    {
        $outstanding = $this->modes->outstanding($board)
            ?? throw new TurnRuleViolationException('Rule 752.1: no mode is waiting to be remade.', '752.1', RefusalCode::NobodyIsAwaited);

        if ($outstanding['seat'] !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf('Rule 751: seat %d makes the new choices, not seat %d.', $outstanding['seat'], $seatIndex), '751', RefusalCode::NotYourSeat);
        }

        $rank = $this->modeActions->rankFor($actionId, $outstanding['actions']);
        $item->choose(RiftboundEffectCompiler::MODE_CHOICE_KEY . $outstanding['stepIndex'], $rank);

        $this->settleNewChoices($board, $item, $former);

        return new TurnTaskOutcome(
            actionId: RiftboundModeActions::actionId($outstanding['stepIndex'], $rank),
            rule: '752.1',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: ['instanceId' => $item->instanceId, 'stepIndex' => $outstanding['stepIndex'], 'mode' => $rank],
        );
    }

    /**
     * **355.11.b — le contrôleur garde une cible d'origine dans le sous-ensemble, ou s'arrête**
     * (`RiftboundTargetChoice` `#le-sous-ensemble`). La question se referme quand plus rien ne tient ;
     * la reprise rejoue le rang sur le sous-ensemble (`PlayCard` `#le-sous-ensemble`).
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function chooseSubsetTarget(Boardgame $board, int $seatIndex, string $actionId, ChainItem $item): TurnTaskOutcome
    {
        $outstanding = $this->targets->outstanding($board)
            ?? throw new \LogicException('Rule 355.11.b: the subset question vanished.');
        $stepIndex = $outstanding['stepIndex'];

        if ($item->controllerIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 355.11.b: seat %d chooses the subset, not seat %d.',
                $item->controllerIndex,
                $seatIndex,
            ), '355.11.b', RefusalCode::NotYourSeat);
        }

        if (RiftboundTargetActions::isDone($actionId, $stepIndex) && !$this->offers($actionId, $outstanding['actions'])) {
            // 355.11.b.1 (task-225) — `RiftboundTargetChoice` `#le-maximum` : une cible d'origine tient encore. Le code est
            // celui de toute réponse que l'offre ne porte pas : un code neuf demanderait sa phrase au plateau (zéro JS).
            throw new TurnRuleViolationException(sprintf(
                'Rule 355.11.b.1: a subset must include every original target that can still join it (%d left).',
                count($outstanding['actions']),
            ), '355.11.b.1', RefusalCode::ActionNotOffered);
        }

        if (RiftboundTargetActions::isDone($actionId, $stepIndex) && $this->offers($actionId, $outstanding['actions'])) {
            $this->targets->recordDone($item, $stepIndex);
            $outcome = $this->doneOutcome($board, $seatIndex, $item->instanceId, $stepIndex);
        } else {
            $instanceId = $this->targetActions->instanceFor($actionId, $outstanding['actions']);
            $this->targets->record($item, $stepIndex, $instanceId);
            $outcome = $this->targetOutcome($board, $seatIndex, $item->instanceId, $stepIndex, $instanceId);
        }

        if (!$this->targets->settleSubset($board, $item, $stepIndex)) {
            $board->answerSuspendedResolution();
        }

        return $outcome;
    }

    /**
     * **355.13 — ce que le journal raconte d'un renoncement** (`#sarreter-est-une-reponse`).
     *
     * Le jumeau de `targetOutcome()` à une clef près : `targetInstanceId` est **ABSENTE** plutôt
     * que `null`, parce qu'il n'y a pas d'objet à nommer — la règle du `detail` de
     * `.agent/routing.md` appliquée à une ligne de journal. La règle citée est la **355.13** et non
     * la 355.8 : ce qui a été décidé est de ne pas désigner, et la 355.8 parle de désigner.
     */
    private function doneOutcome(
        Boardgame $board,
        int $seatIndex,
        ?string $itemInstanceId,
        int $stepIndex,
    ): TurnTaskOutcome {
        return new TurnTaskOutcome(
            actionId: RiftboundTargetActions::doneId($stepIndex),
            rule: '355.13',
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $itemInstanceId,
                'stepIndex' => $stepIndex,
            ],
        );
    }

    /**
     * **L'identifiant appartient-il à cette offre ?** — la stance d'`instanceFor()`, pour une
     * réponse qui ne désigne aucun objet et n'a donc rien à rendre.
     *
     * @param list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}> $actions
     */
    private function offers(string $actionId, array $actions): bool
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return true;
            }
        }

        return false;
    }

    private function outcome(
        Boardgame $board,
        int $seatIndex,
        RiftboundPlayableCard $playable,
        bool $paid,
        string $rule,
        ?string $destination,
        ?ZoneId $origin,
    ): TurnTaskOutcome {
        $player = $board->player($seatIndex);
        $declared = $playable->declared;

        return new TurnTaskOutcome(
            // 356.2.b.1 — l'identifiant consigné porte la forme DÉCLARÉE, sans quoi `action_id` ne
            // figurerait dans aucune des `alternatives` qu'on a présentées : l'offre en énumère
            // deux par Location depuis la task-42, et les confondre rendrait une décision
            // introuvable dans l'ensemble parmi lequel elle a été prise (`#quel-outcome`).
            actionId: RiftboundTurnActions::playActionId(
                $playable->instanceId,
                $destination,
                $destination === null ? null : $declared?->value,
            ),
            rule: $rule,
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'cardId' => $playable->cardId,
                'instanceId' => $playable->instanceId,
                // **356 — le TOTAL, et pas l'imprimé.** Ce champ dit ce que la carte a coûté, donc
                // il doit compter ce que l'étape 2 a déclaré : sans coût additionnel les deux
                // coïncident, et une partie jouée avant la task-42 se relit à l'octet près.
                'cost' => [
                    'energy' => $playable->totalCost()->energy,
                    'power' => $playable->totalCost()->power,
                ],
                // 355.2 — où la carte est entrée. `null` pour un sort, qui n'entre nulle part : la
                // Base qui s'y écrivait avant décrivait un endroit où il n'est jamais allé.
                'location' => $destination,
                // 420.1.a — **d'où** elle est partie (`hand` / `champion_zone`), ce que le nom de
                // la carte ne dit pas : la 103.3.a.3 fait de toute copie au main deck un Chosen
                // Champion elle aussi, donc « il a joué son champion » et « il a joué une copie de
                // son champion » sont deux pas indiscernables sans ce champ. C'est aussi ce que la
                // reprise (445.2.a → 358.5) relira.
                'origin' => $origin?->value,
                // **445.1 — payé ou non, et rien de plus.** Ce champ portait les runes que le
                // paiement consommait (`spent`) ; depuis la sous-tranche 5.1.3 un paiement ne
                // consomme que du Rune Pool, et *quelles* runes l'avaient rempli se lit sur les
                // taps eux-mêmes — chacun est un pas journalisé qui nomme la carte qu'il paie
                // (`detail.paysFor`). Le garder aurait fabriqué une liste toujours vide.
                'paid' => $paid,
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
                // **356.2.b.1 — ce que l'étape 2 a DÉCLARÉ**, et la clef est ABSENTE quand rien ne
                // l'a été. Un `[]` se lirait « on a regardé et il n'y avait rien à déclarer », ce
                // qui est une réponse — et une réponse fausse pour les 1 141 cartes qui n'offrent
                // aucun coût additionnel. C'est la stance du `paidWith` de la 357.2
                // (`.agent/routing.md`) et du `scores` de la task-31, appliquée à une troisième
                // clef. Elle porte l'identifiant du moteur et jamais une phrase.
                ...($declared === null ? [] : ['additionalCosts' => [$declared->value]]),
            ],
        );
    }

    /**
     * `PlayCard` `#le-cri-attend-lobjet-du-cout` (task-230) — ce play PAIERA-t-il un coût de carte qui désigne un objet
     * (un Kill, un Exhaust, un renvoi en main, 355.10.c) ? Obligatoire (356.2.a.1) ou déclaré (356.2.b.1) : un coût
     * optionnel que l'étape 2 n'a pas déclaré ne désigne rien.
     */
    private static function paysACostThatDesignates(?CardAdditionalCost $cost, ?AdditionalCost $declared): bool
    {
        if ($cost === null || ($cost->optional && $declared !== AdditionalCost::Card)) {
            return false;
        }

        return $cost->costs->kill !== null || $cost->costs->exhaust !== null || $cost->costs->returned !== null;
    }
}
