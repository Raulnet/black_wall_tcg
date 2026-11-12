<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Combat\CombatTaskId;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainFallbackMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\TakesOfferedDiscount;
use App\Plugin\Riftbound\Game\Decision\Mode\ModeView;
use App\Plugin\Riftbound\Game\Decision\NamedPolicy;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DrawsUnlessItBurnsOutPolicy;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OfferedOrder;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OrderTriggersView;
use App\Plugin\Riftbound\Game\Decision\Replacement\AppliesOptionalEntryStatePolicy;
use App\Plugin\Riftbound\Game\Decision\Replacement\AppliesTokenCopiesPolicy;
use App\Plugin\Riftbound\Game\Decision\Replacement\EntryStateView;
use App\Plugin\Riftbound\Game\Decision\Replacement\KillsWeakestFriendlyUnitPolicy;
use App\Plugin\Riftbound\Game\Decision\Replacement\TokenCopiesView;
use App\Plugin\Riftbound\Game\Decision\Scoring\BestAfterStatePolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

/**
 * Faire avancer une partie **d'un pas**, et rendre la main.
 *
 * <a id="un-pas"></a>
 * **Un pas par appel, et c'est le protocole entier.** Cette méthode bouclait autrefois jusqu'à ce
 * que la partie attende un humain, si bien qu'une réponse portait plusieurs décisions déjà prises :
 * l'écran ne pouvait montrer que leur résultat cumulé, et le mulligan de la machine arrivait tout
 * fait. Le navigateur redemande maintenant, et **c'est lui qui rythme sans jamais décider** — il
 * ne choisit pas ce qui se passe, seulement quand le montrer.
 *
 * Ce qui rend ça possible sans inventer une seconde structure : **chaque pas écrit son propre
 * snapshot**. La suite des états d'une partie est donc déjà le flux que l'écran anime et que le
 * replay rejouera, ce qui est précisément l'`events[]` que `docs/getdesign.md` §12.12 réserve — et
 * refuse de voir dupliqué.
 *
 * **Trois natures de pas, dans l'ordre où les règles les posent** :
 *
 * | | Règle | Journalisé ? |
 * |---|---|---|
 * | un siège CPU doit son Mulligan | 117 | oui — quelqu'un a choisi |
 * | une tâche est imposée au moteur | 315-317 | **non** — personne n'a choisi |
 * | un siège CPU ACHÈVE le paiement d'un item Pending | 445.2.c | oui — **revenue** le 2026-08-29, voir `#inatteignable` |
 * | un siège CPU agit en Main Phase, ou finit sa phase | 411.1 / 305 | oui — voir `#joue` |
 * | un siège CPU tape une rune pour payer sa carte | 164.2 / 445.2.c | oui, `decided_by` = le **paiement** |
 *
 * La deuxième ligne est la seule décision de conception de cette classe : channeler deux runes
 * n'est pas une décision, `alternatives` y serait vide et `controller` mentirait. Ces pas-là
 * existent comme snapshots, et un snapshot est déjà un historique complet.
 *
 * <a id="joue"></a>
 * **Un siège CPU joue enfin des cartes** (⚖️ task-07, Raulnet, 2026-08-15) — et la phrase que ce
 * docblock portait, « un siège CPU ne joue aucune carte », a disparu avec son motif. Elle était
 * juste tant qu'aucune politique de Main Phase n'existait ; ce qu'elle protégeait — ne pas
 * fabriquer une stratégie que rien ne mesure — est désormais tenu par le **nom** de la politique
 * plutôt que par son absence (`FirstPlayThenFirstMovePolicy` `#aveu`).
 *
 * Deux effets qu'il valait la peine d'attendre : la politique de paiement `most_runes_ready`, écrite
 * une tranche trop tôt et jamais atteinte, a enfin un producteur (445 se pose dès qu'une machine
 * joue une carte payable de plusieurs façons) ; et un Move de machine ouvre des Combats, donc les
 * points de Conquer (471.1) deviennent une seconde source de fin de partie.
 *
 * **Le premier de ces deux effets a changé de FORME le 2026-08-17** (sous-tranche 5.1.1 de la
 * task-19) : `most_runes_ready` répond toujours, mais **avant** que la carte ne soit posée, et sa
 * réponse est une rune qu'on tape et non un rang à rejouer. La séquence entière vit dans
 * `RiftboundDiscretionaryAction` `#tape-puis-pose` ; `#inatteignable` dit ce que ça referme ici.
 *
 * <a id="inatteignable"></a>
 * ## Ce que la sous-tranche 5.1.3 a RETIRÉ, et pourquoi il reste un garde
 *
 * `payCard()` répondait à la 445 pour un siège CPU : elle demandait à `PaymentSolver` les façons de
 * payer et laissait `most_runes_ready` en désigner une par son rang. La sous-tranche 5.1.1 l'a
 * rendue inatteignable — une machine tape ses runes **avant** de poser sa carte, donc le pool
 * couvre au moment du `play:` et aucun item Pending ne lui survit —, et la 5.1.3 l'a retirée avec
 * l'identifiant `pay:{n}` lui-même, des deux côtés à la fois. L'ordre était le contrat de la
 * coupe : couper ici avant que la 5.1.2 ne donne au chemin **humain** sa façon de payer aurait
 * laissé un joueur sans réponse pendant deux commits.
 *
 * **La branche est REVENUE le 2026-08-29 (task-42, tranche 2), et son motif d'alors a cessé d'être
 * vrai.** Ce paragraphe disait « *la branche reste, et elle lève : un item Pending devant un siège
 * CPU serait du code moteur qui a perdu le fil* » — exact tant que le Total Cost se lisait à
 * l'annonce. La 356.2.a.2 le fait dépendre d'une **cible** (809.1.c), choisie à l'étape 2 du
 * Process of Play alors que le Total Cost est l'étape 3 : un siège qui tape avant d'annoncer ne
 * peut pas le connaître, et l'item lui reste sur les bras sans qu'aucune ligne n'ait perdu le fil.
 *
 * Ce qui la remplace n'est **pas** le `payCard()` retiré : ni rang `pay:{n}`, ni second
 * énumérateur. C'est le chemin **humain** de la 5.1.2, emprunté tel quel — même politique, même
 * `paymentActions()`, même `RiftboundPaymentAction`. Le détail vit sur `payPending()`
 * `#il-tape-apres-aussi`, et la levée y reste pour les deux cas qu'aucune règle n'explique
 * (`#et-il-leve-encore`).
 *
 * <a id="profil"></a>
 * **Un profil par siège, résolu UNE fois par pas.** `RiftboundSeatPolicyResolver` rend les cinq
 * politiques ensemble (`ResolvedSeatProfile` `#un-profil`) : les résoudre à chaque branche ferait
 * relire le playbook plusieurs fois dans le même pas, avec le risque que deux lectures ne rendent
 * pas le même plan.
 *
 * **Elle s'arrête net devant un humain, et ce n'est pas un échec** : c'est le résultat. `null` veut
 * dire « la partie attend quelqu'un, ou n'attend plus rien » — l'écran lit alors `awaiting` dans la
 * projection pour savoir laquelle des deux.
 */
final readonly class RiftboundAdvanceSession
{
    /** 204.3.a — l'aveu d'un montant choisi (`#payer-tout-ce-quil-peut`). */
    public const PAYS_ALL_IT_CAN = 'pays_all_it_can';

    /** 204.4.b / 204.4.c (task-229) — l'aveu de la taxe d'un Move par effet (`#la-taxe-dun-move`). */
    public const PAYS_APPLIED_COST_IT_COVERS = 'pays_applied_cost_it_covers';

    /**
     * La nature d'un pas que les règles imposent, par opposition aux valeurs d'`AwaitingKind` qui
     * nomment ce qu'on attend de **quelqu'un**. Aucune attente ne lui correspond, justement : rien
     * n'était attendu, la règle a agi.
     */
    public const TASK_KIND = 'turn_task';

    public function __construct(
        private RiftboundStateWriter $writer,
        private RiftboundTurnEngine $engine,
        private RiftboundCpuMulligan $cpuMulligan,
        private RiftboundSeatOffer $seatOffer,
        private DecisionJournal $decisions,
        private RiftboundPlayCardAction $playCard,
        private RiftboundTriggerDetector $triggers,
        private CombatProcess $combat,
        private RiftboundSeatPolicyResolver $policies,
        private RiftboundDiscretionaryAction $discretionaryAction,
        // ONZIÈME dépendance, et `.agent/conventions.md` en fixe dix — le dépassement est ponctuel
        // et justifié plutôt que résolu par un découpage artificiel : c'est l'ÉNUMÉRATEUR des
        // ordres de la 383.3.d, et un pas CPU doit lire la même liste que celle contre laquelle
        // `POST /action` vérifie (`#jamais-deux-listes`). L'inliner ici aurait produit la seconde
        // énumération que tout ce dossier refuse.
        private RiftboundOrderTriggersActions $orderActions,
        // DOUZIÈME, et pour la même raison que la onzième : c'est l'EXÉCUTEUR de la 445.2.c, celui
        // que `POST /action` traverse quand un humain tape sous une attente `pay`. Un siège CPU y
        // passe désormais aussi (`#il-tape-apres-aussi`), et lui écrire un second chemin ferait
        // exactement les deux façons de payer que `PlayCard::pay()` évite déjà en appelant le même
        // `AddAbilities` que le geste humain.
        private RiftboundPaymentAction $paymentAction,
        // TREIZIÈME, et pour la raison qui a justifié les deux précédentes : c'est l'EXÉCUTEUR de
        // la 338.1, celui que `POST /action` traverse quand un humain répond dans la fenêtre. Un
        // siège CPU y passe depuis la task-74, et lui écrire un second chemin aurait donné deux
        // façons de jouer une Reaction ({@see RiftboundReactionAction} `#un-seul-site`).
        private RiftboundReactionAction $reactionAction,
        // QUATORZIÈME, et pour la raison qui a justifié les trois précédentes : c'est l'EXÉCUTEUR
        // de la 347, celui que `POST /action` traverse quand un humain joue dans un Showdown. Un
        // siège CPU y passe depuis la task-115, et lui écrire un second chemin aurait donné deux
        // façons de jouer dans un Showdown ({@see RiftboundShowdownAction} `#un-seul-site`).
        private RiftboundShowdownAction $showdownAction,
        // QUINZIÈME et SEIZIÈME (task-160) — la question d'un Replacement OPTIONNEL (371.2.a) et le
        // chemin de `POST /action`, par lequel le geste d'un humain que la question a interrompu est
        // REJOUÉ (`ReplacementChoices` `#rejouer-le-pas`). Le dépassement est celui des cinq
        // précédentes : un second chemin pour rejouer un geste en ferait deux façons de le jouer.
        private RiftboundReplacementChoice $replacementChoice,
        private RiftboundApplySessionAction $gestures,
        // task-176 — le DIX-SEPTIÈME collaborateur, et le seul facultatif : la copie d'un pas pour
        // un profil qui regarde plus loin (`plays_everything`). `null` sur l'avance qui JOUE cette
        // copie (`riftbound.lookahead.advance_session`), sans quoi elle se regarderait elle-même.
        // Au-delà des dix de `.agent/conventions.md`, comme les seize d'avant : c'est l'arbitre.
        private ?RiftboundLookahead $lookahead = null,
        // E3/3.7 — le DIX-HUITIÈME, facultatif comme le précédent : l'arbitre d'une Main Phase sous `chain:{profil}`
        // (`#la-chaine`). Une FERMETURE et non le service, parce que sa vue projette l'état par
        // `RiftboundSessionProjection`, qui dépend de cette classe — l'injecter directement serait un cycle. `null`
        // sur l'avance qui joue les copies (`riftbound.lookahead.advance_session`) : un siège `chain:` y joue son
        // repli nommé, sans quoi une copie construirait elle-même des copies.
        #[AutowireServiceClosure(ChainMainPhaseArbiter::class)]
        private ?\Closure $chainArbiter = null,
    ) {
    }

    /**
     * <a id="un-pas-rejoue"></a>
     * **371.2.a (task-160) — un pas qui rencontre un Replacement OPTIONNEL sans décision est
     * ABANDONNÉ** : son plateau n'est jamais écrit, la session repart de l'état d'avant lui, et la
     * question est posée — ou, quand rien ne pourrait payer, « décliné » est retenu et le MÊME pas est
     * rejoué aussitôt ({@see RiftboundReplacementChoice} `#une-offre-doit-etre-vraie`). Rejouer est
     * exact parce qu'un pas est une fonction de l'état d'avant lui (`ReplacementChoices`
     * `#rejouer-le-pas`).
     *
     * <a id="une-partie-declaree"></a>
     * **`$declared` est le seul passage d'une partie de scénario** (task 3.10, {@see DeclaredPlay}) : la source de
     * pioche déclarée rendue à chaque reprise du plateau, et le profil d'un siège déclaré pris tel quel au lieu
     * d'être résolu depuis son `behaviour`. `null` — tout autre appelant — ne change rien au pas.
     */
    public function advance(GameSession $session, ?DeclaredPlay $declared = null): ?AdvancedStep
    {
        $latest = $this->writer->latest($session);
        if ($latest === null) {
            return null;
        }

        $board = Boardgame::fromArray($latest->getState(), $declared?->random);
        // Les morts « déclinées sans question » d'un essai précédent (`#une-offre-doit-etre-vraie`) :
        // chaque essai repart du même état, et sans elles le même pas rencontrerait la même mort.
        $declined = [];

        while (true) {
            try {
                return $this->advanceOn($session, $board, $declared);
            } catch (ReplacementChoiceRequired $required) {
                if (array_key_exists($required->instanceId, $declined)) {
                    throw new \LogicException(
                        'Rule 371.2.a: a replayed step met a replacement it had decided.',
                        0,
                        $required,
                    );
                }

                $board = Boardgame::fromArray($latest->getState(), $declared?->random);

                foreach ($declined as $instanceId => $decision) {
                    $board->replacementChoices()->decide($instanceId, $decision);
                }

                if ($this->replacementChoice->pose($board, $required, null, null)) {
                    return $this->askReplacement($session, $board, $required);
                }

                // 372 (task-175) — la décision retenue sans question : `false`, ou la clef du seul
                // Replacement obligatoire (`RiftboundReplacementChoice::decisionWithoutQuestion()`).
                $declined[$required->instanceId] = $board->replacementChoices()->consume($required->instanceId) ?? false;
            }
        }
    }

    /** 371.2.a — la question s'écrit comme un pas : un snapshot, aucune ligne de journal (personne n'a choisi). */
    private function askReplacement(
        GameSession $session,
        Boardgame $board,
        ReplacementChoiceRequired $required,
    ): AdvancedStep {
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: RiftboundReplacementChoice::PREFIX . ':ask:' . $required->instanceId,
            kind: 'turn_task',
            rule: '371.2.a',
            seatIndex: $required->seatIndex,
            detail: ['instanceId' => $required->instanceId, 'sourceInstanceId' => $required->sourceInstanceId],
        );
    }

    /**
     * **371.2.a — un siège CPU répond à la question d'un Replacement optionnel** (task-160), par la
     * politique du coût optionnel de son profil : la question est « veux-tu payer celui-ci ? »
     * (`#le-meme-aveu-a-un-autre-moment`), et `declines_optional_costs` DÉCLINE — un aveu nommé dans
     * `decided_by` (ADR 0065), le mécanisme et non la décision.
     */
    private function decideReplacement(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $outstanding = $this->replacementChoice->outstanding($board)
            ?? throw new \LogicException('Rule 371.2.a: a replacement step was entered with nothing to decide.');
        $question = $outstanding['question'];

        // `RiftboundReplacementChoice` `#la-creation-dun-jeton` (task-209) — la seconde sorte de question n'a rien à
        // payer : elle n'est pas « veux-tu payer celui-ci ? », donc pas la politique du coût optionnel, mais celle
        // de `Game/Decision/Replacement/` (`TokenCopiesPolicy` `#hors-policyfor`), un aveu nommé.
        if ($question->site->servesNoCost()) {
            return $this->decideTokenCopies($session, $board, $seat, $outstanding);
        }

        // `RiftboundReplacementChoice` `#la-taxe-dun-move` (task-229) — la taxe d'un Move par effet : un tap tant que le
        // pool ne la couvre pas (`#tape-puis-pose`), puis `accept` ; rien ne pourrait la couvrir, le Move tombe.
        if ($question->site === ReplacementSite::AppliedCost) {
            return $this->decideAppliedCost($session, $board, $seat, $profile, $outstanding);
        }
        $acceptId = RiftboundReplacementChoice::acceptActionId($question->instanceId);
        $offered = in_array($acceptId, array_column($outstanding['actions'], 'id'), true);
        $policy = $profile->optionalCost;
        $cost = $this->replacementChoice->cost($board);
        // <a id="lordre-des-remplacements"></a>
        // 372 (task-175) — la question d'ORDRE : la PREMIÈRE candidate servie (l'ordre de lecture, un
        // aveu nommé) — obligatoire, elle s'applique ; optionnelle, la politique du coût optionnel
        // décide de la payer ou de tout décliner. La politique qui choisit bien est celle de la 176.
        $candidates = array_values(array_filter(
            $outstanding['actions'],
            static fn (array $action): bool => ($action['rule'] ?? null) === '372',
        ));
        $declines = in_array(RiftboundReplacementChoice::declineActionId($question->instanceId), array_column($outstanding['actions'], 'id'), true);
        // 383.3.a / 371.2.a — la politique n'est consultée que si `accept` est offert, c'est-à-dire
        // PAYABLE (`OptionalCostPolicy::pays()`), et reçoit le vrai coût pour sujet.
        $pays = $cost !== null && $policy->pays(new ActivationCosts($cost->resources));
        $actionId = match (true) {
            $candidates !== [] && (!$declines || $pays) => (string) $candidates[0]['id'],
            $offered && $pays => $acceptId,
            default => RiftboundReplacementChoice::declineActionId($question->instanceId),
        };
        $decidedBy = $candidates !== [] && !$declines ? RiftboundReplacementChoice::ORDER_POLICY : $policy->name();

        // 204.3 dans 371.2 (task-229, ⚖️ n°4 en B) — un Replacement payé par un Kill : la question n'est pas « veux-tu
        // payer ce coût ? » mais « quelle unité tuer ? », et sa politique est un aveu nommé
        // (`KillsWeakestFriendlyUnitPolicy` `#laveu`, ADR 0065).
        $killing = $candidates === [] ? $this->replacementChoice->killingView($board) : null;
        if ($killing !== null) {
            $killer = new KillsWeakestFriendlyUnitPolicy();
            $actionId = $killer->choose($killing);
            $decidedBy = $killer->name();
        }

        // task-176 — un profil qui regarde plus loin répond à l'ordre (372) comme à l'optionnel (371.2).
        $ahead = $this->lookAhead($session, $board, $seat, $profile, $outstanding['actions']);
        $actionId = $ahead['id'] ?? $actionId;
        $decidedBy = $ahead['by'] ?? $decidedBy;

        $outcome = $this->replacementChoice->answer($board, $seat, $actionId);
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $outstanding['actions'],
            detail: [...$outcome->detail, ...($ahead['scores'] ?? [])],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * <a id="la-taxe-dun-move"></a>
     * **204.4.b / 204.4.c — un siège CPU répond à la taxe d'un Move par effet** (task-229, `Gravity Field`) : il PAIE
     * s'il couvre — un tap par pas par la politique de paiement de son profil (`#une-rune-par-pas`), puis `accept` —,
     * et sinon le Move tombe. Un AVEU nommé (ADR 0065, `PAYS_APPLIED_COST_IT_COVERS`) : ce que le Move rapporte n'est
     * pas pesé contre ce qu'il coûte.
     *
     * @param array{question: \App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion, actions: list<array<string, mixed>>} $outstanding
     */
    private function decideAppliedCost(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
        array $outstanding,
    ): AdvancedStep {
        $tap = $this->replacementChoice->taxTap($board, $profile->payment);

        if ($tap !== null) {
            /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
            $base = $this->seatOffer->of($board, $seat)['base'];
            $outcome = $this->paymentAction->perform($board, $seat, $tap, $base);
            $decidedBy = $profile->payment->name();
            $kind = AwaitingKind::Pay->value;
        } else {
            $question = $outstanding['question'];
            $accept = RiftboundReplacementChoice::acceptActionId($question->instanceId);
            $actionId = in_array($accept, array_column($outstanding['actions'], 'id'), true)
                ? $accept
                : RiftboundReplacementChoice::declineActionId($question->instanceId);
            $outcome = $this->replacementChoice->answer($board, $seat, $actionId);
            $decidedBy = self::PAYS_APPLIED_COST_IT_COVERS;
            $kind = AwaitingKind::Choice->value;
        }

        $snapshot = $this->writer->write($session, $board);
        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: $kind,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $outstanding['actions'],
            detail: $outcome->detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: $kind,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * **371.2.a — un siège CPU répond à la question de la création d'un jeton** (task-209,
     * `AppliesTokenCopiesPolicy` `#laveu`) : la vue, la politique, la ligne de journal.
     *
     * @param array{question: \App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion, actions: list<array<string, mixed>>} $outstanding
     */
    private function decideTokenCopies(GameSession $session, Boardgame $board, int $seat, array $outstanding): AdvancedStep
    {
        $question = $outstanding['question'];
        $accept = RiftboundReplacementChoice::acceptActionId($question->instanceId);
        $decline = RiftboundReplacementChoice::declineActionId($question->instanceId);

        // `ReplacementSite` `#le-site-dentree` (task-210) — la troisième sorte, sa politique à elle
        // (`AppliesOptionalEntryStatePolicy` `#laveu`).
        if ($question->site === ReplacementSite::BoardEntry) {
            $policy = new AppliesOptionalEntryStatePolicy();
            $actionId = $policy->choose(new EntryStateView($seat, $question->instanceId, $accept, $decline));
        } else {
            $policy = new AppliesTokenCopiesPolicy();
            $actionId = $policy->choose(new TokenCopiesView($seat, $question->instanceId, $question->sourceInstanceId, $accept, $decline));
        }

        $outcome = $this->replacementChoice->answer($board, $seat, $actionId);
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $policy->name(),
            alternatives: $outstanding['actions'],
            detail: $outcome->detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $policy->name(),
            detail: $outcome->detail,
        );
    }

    /**
     * **371.2.a — le geste d'un humain que la question a interrompu est REJOUÉ**, par le chemin de
     * `POST /action` et lui seul (`#un-pas-rejoue`) : la même validation, le même journal.
     */
    private function replayGesture(GameSession $session, Boardgame $board): ?AdvancedStep
    {
        $seat = $board->replacementChoices()->replaySeat() ?? 0;
        $snapshot = $this->gestures->replay($session);

        if ($snapshot === null) {
            return null;
        }

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: RiftboundReplacementChoice::PREFIX . ':replay',
            kind: 'turn_task',
            rule: '371.2.a',
            seatIndex: $seat,
        );
    }

    private function advanceOn(GameSession $session, Boardgame $board, ?DeclaredPlay $declared): ?AdvancedStep
    {
        // 371.2.a (task-160) — la question d'un Replacement optionnel, puis le geste à rejouer :
        // plus profonds que tout ce que le pas rejoué pourrait ouvrir (`#un-pas-rejoue`).
        $replacement = $board->replacementChoices()->question();
        if ($replacement !== null) {
            $seatRow = $this->cpuSeat($session, $replacement->seatIndex);

            return $seatRow === null
                ? null
                : $this->decideReplacement(
                    $session,
                    $board,
                    $replacement->seatIndex,
                    $this->profileOf($board, $replacement->seatIndex, $seatRow, $declared),
                );
        }

        if ($board->replacementChoices()->hasReplay()) {
            return $this->replayGesture($session, $board);
        }

        // 117 d'abord : rien du tour n'existe avant que le montage soit fini (118), et le moteur
        // le dit lui-même en ne rendant aucune tâche tant que la file n'est pas vide.
        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;
        if ($mulliganSeat !== null) {
            $seatRow = $this->cpuSeat($session, $mulliganSeat);

            return $seatRow === null ? null : $this->mulligan($session, $board, $mulliganSeat, $seatRow, $declared);
        }

        // Ce que le moteur ferait SEUL sur ce plateau, quels que soient les sièges. La question
        // est posée une fois (`#un-seul-lecteur`) et la réponse est dispatchée juste après : c'est
        // la même liste de sondes que `RiftboundSessionProjection::advanceable()` interroge, et
        // c'est ce qui garantit que `advance` et `advanceable` ne peuvent plus diverger.
        if ($this->engineStepIsOutstanding($board)) {
            return $this->performEngineStep($session, $board);
        }

        $awaited = $this->engine->awaitedSeat($board);
        if ($awaited === null) {
            // Partie finie (474). Il n'y a rien à faire et personne à attendre.
            return null;
        }

        $seatRow = $this->cpuSeat($session, $awaited);
        if ($seatRow === null) {
            // §45-46 — le **Smart Pass**, la seule chose qu'un siège humain laisse faire au moteur.
            // La condition entière vit dans `RiftboundSeatOffer` `#smart-pass` ; ici il ne reste que
            // la moitié qui regarde la session, exactement comme `advanceable()`.
            return $this->seatOffer->smartPasses($board, $awaited)
                ? $this->smartPass($session, $board, $awaited)
                : null;
        }

        $profile = $this->profileOf($board, $awaited, $seatRow, $declared);

        // L'ordre est celui de l'état de la Chain, le même que celui de la projection :
        // 445 (un item Pending, un devoir) avant 338.1 (la fenêtre) avant 411.1/305 (la Main Phase,
        // qui exige justement que la Chain soit vide).
        return match (true) {
            // 423.1.a — avant tout : une résolution suspendue est plus profonde qu'un item Pending
            // (`RiftboundTurnEngine` `#suspendue`).
            $this->playCard->pendingChoices($board) !== [] => $this->chooseDiscard($session, $board, $awaited, $profile),
            // 451.1 — la MÊME profondeur qu'une défausse, et le même ordre que la projection et
            // que le routeur d'actions : les deux arrêts s'excluent par construction
            // (`SuspensionStage` `#jamais-les-deux`).
            $this->playCard->pendingLocations($board) !== []
                => $this->chooseLocation($session, $board, $awaited, $profile),
            // 383.3.a.3 — la MÊME profondeur encore : une résolution arrêtée sur un coût, et le
            // même ordre que la projection et que le routeur d'actions.
            $this->playCard->pendingResolutionCosts($board) !== []
                => $this->decideResolutionCost($session, $board, $awaited, $profile),
            // 355.14.e (task-145) — la MÊME profondeur encore : une répartition à trancher.
            $this->playCard->pendingSplits($board) !== []
                => $this->chooseSplit($session, $board, $awaited, $profile),
            // 762 / 763 (task-204) — la MÊME profondeur : une valeur à nommer.
            $this->playCard->pendingNamings($board) !== []
                => $this->chooseName($session, $board, $awaited, $profile),
            // 832.1.c.2 (task-224) — l'arrêt de `[Show Off]`, sur l'item Pending, AVANT les modes et les cibles
            // (355.1) : la lecture de la projection et du routeur.
            $this->playCard->pendingShowOffs($board) !== []
                => $this->decideShowOff($session, $board, $awaited, $profile),
            // 383.3.d — après la suspension et AVANT la Chain, parce que ces capacités n'y sont pas
            // encore (`RiftboundTurnEngine` `#ordre-des-declenchements`). L'ordre de lecture est le
            // même que celui de la projection et que celui d'`awaitedSeat()`, sans quoi l'écran et
            // le moteur finiraient par ne pas attendre la même chose du même siège.
            $board->pendingTriggers()->awaitedSeat() !== null
                => $this->orderTriggers($session, $board, $awaited, $profile),
            // 355.3 avant 355.5 : les deux alinéas de l'étape 2, dans l'ordre du règlement — un
            // mode décide quelles instructions existent, donc quelles cibles seront demandées
            // (`RiftboundModeChoice` `#avant-la-cible`).
            $this->playCard->pendingModes($board) !== [] => $this->chooseMode($session, $board, $awaited, $profile),
            // 355.8 avant 445 : la 355 est l'étape 2 du Process of Play, la 357 l'étape 4
            // (`RiftboundTargetChoice` `#ou-dans-l-ordre`).
            $this->playCard->pendingTargets($board) !== [] => $this->chooseTarget($session, $board, $awaited, $profile),
            // 445.2.c — `#il-tape-apres-aussi` : un siège CPU tape ses runes AVANT de poser sa
            // carte, et depuis la 809.1.c ça ne suffit plus — le surcoût d'une cible naît à
            // l'étape 2, après l'annonce. Il achève donc son paiement comme un humain le fait
            // depuis la 5.1.2, avec la même politique et les mêmes Commands de la 164.2.
            $board->chain()->oldestPending() !== null => $this->payPending($session, $board, $awaited, $profile),
            !$board->chainIsEmpty() => $this->reactionWindow($session, $board, $awaited, $profile),
            // 347.2 — la fenêtre du Showdown, lue après la Chain pour la raison que la projection
            // donne : un Showdown Closed (310.4) est d'abord une fenêtre de Reactions.
            $board->showdown() !== null => $this->showdownWindow($session, $board, $awaited, $profile),
            default => $this->mainPhase($session, $board, $awaited, $profile),
        };
    }

    /**
     * <a id="un-seul-lecteur"></a>
     * **Reste-t-il un pas que le moteur ferait SEUL sur ce plateau ?**
     *
     * C'est la moitié de `advance()` qui ne regarde **aucun siège** — une résolution suspendue qui
     * reprend (420.3), une capacité déclenchée à finaliser (337.3), une Chain que tout le monde a
     * laissée résoudre (339.1/340), un Step de Showdown ou de Combat (335, 348), une tâche du tour
     * (315-317). Aucun de ces pas ne dépend de qui tient le siège : ils se produisent qu'on soit
     * humain ou machine.
     *
     * **Elle est publique pour une seule raison, et c'est un correctif** :
     * `RiftboundSessionProjection::advanceable()` recopiait cette liste de sondes, et la copie a
     * divergé **deux fois**. La première a été rattrapée en écrivant les deux lignes de Chain à la
     * main ; la seconde a été trouvée en partie réelle par Raulnet le 2026-08-24 — la tâche
     * `CombatTaskId::Close` de la 348.2 manquait, donc `projection.advance` valait `false` alors
     * que `advance()` aurait fermé le Showdown, et l'écran cessait de redemander sur un Showdown
     * que les deux sièges venaient de passer. Ni `RiftboundTurnEngine::outstanding()` (qui se tait
     * tant qu'un Showdown existe, 335) ni `awaitedSeat()` (personne ne détient plus le Focus après
     * la dernière passe, 348) ne pouvaient le dire.
     *
     * **Les deux ne peuvent donc plus diverger, par construction** : cette méthode décide *s'il
     * reste un pas*, {@see self::performEngineStep()} décide *lequel*, et un désaccord entre les
     * deux lève au lieu de retomber dans la branche des sièges. La projection lit la première et
     * n'ajoute que ce qui lui est propre — « le siège attendu répondra-t-il tout seul ? », une
     * question de `game_session_seats` et non de plateau.
     *
     * **Toutes les sondes sont PURES** — aucune ne touche au plateau —, ce qui est ce qui permet de
     * les poser deux fois dans la même requête. `pendingAbility()`, elle, finalise en répondant :
     * c'est pourquoi la sonde est ici la condition que cette méthode-là relit (`ChainItem`
     * `#devoir`) et non l'appel lui-même. La 117 reste dehors : un Mulligan dépend du siège qui le
     * doit, donc `advance()` comme `advanceable()` le lisent avant, chacune à sa façon.
     */
    public function engineStepIsOutstanding(Boardgame $board): bool
    {
        // 371.2.a (task-160) — une question de Replacement ouverte attend un SIÈGE, et un geste à
        // rejouer attend le MOTEUR (`#un-pas-rejoue`). Lues avant tout : le pas rejoué n'a pas eu lieu.
        if ($board->replacementChoices()->question() !== null) {
            return false;
        }

        if ($board->replacementChoices()->hasReplay()) {
            return true;
        }

        // 420.3 / 340.1 — **avant tout le reste** : une résolution suspendue dont toutes les
        // désignations ont été faites reprend, et c'est un pas du moteur. Elle est lue en premier
        // parce que rien d'autre ne se produit à l'intérieur d'une résolution (340.1) — la lire
        // après la Chain ferait finaliser une capacité au milieu d'un effet en cours d'exécution.
        if ($this->playCard->resumableResolution($board)) {
            return true;
        }

        // <a id="un-lot-nest-pas-un-pas"></a>
        // **383.3.d — un lot qui attend son ORDRE n'est PAS un pas du moteur**, et c'est un
        // correctif daté du 2026-09-05 (task-70).
        //
        // `RiftboundTurnEngine::awaitedSeat()` classe déjà ce lot **au-dessus de la Chain** et de
        // tout ce qui suit (`#ordre-des-declenchements`) ; cette méthode-ci, elle, ne le lisait
        // pas. Or `advance()` pose la question du MOTEUR avant celle du SIÈGE, donc un lot en
        // attente doublé d'une tâche de tour (315-317) faisait gagner la tâche — et son
        // `RiftboundTriggerDetector::detect()` LÈVE quand un lot pend, parce que drainer la file
        // par-dessus écraserait des déclenchements que rien ne pourrait reconstruire
        // (`Boardgame` `#transitoire`).
        //
        // **Le défaut est ANTÉRIEUR à cette task, et la task-70 n'a fait que L'ATTEINDRE** — la
        // distinction est mesurée plutôt que supposée, et elle a corrigé une première rédaction de
        // ce commentaire qui l'attribuait au Stun :
        //
        // - les lots réellement produits ne sont **pas** des Stun : `session_decisions` en compte
        //   **55**, tous sur `card_played` (`ogs-006-024` + `ogs-021-024`) sauf deux sur `held`.
        //   Aucun `gains_attacker_designation`, donc aucune des cinq « *when I attack, stun an
        //   enemy unit here* » que cette task fait compiler n'en produit un ;
        // - les mêmes deux appariements, sur le code d'AVANT la task-70, gèlent **zéro** fois
        //   (mesuré : 30 graines chacun). Ce que la task déplace est la **liste jouable** — sept
        //   cartes entrent, six sortent —, donc la suite des coups change et un lot en attente
        //   finit par coïncider avec une tâche de tour Outstanding, ce qu'aucune partie mesurée
        //   n'avait produit jusque-là (`.agent/plateau.md` : « *210 parties sur six appariements,
        //   aucune ligne `kind = 'order_triggers'`* »).
        //
        // La partie gelait donc à la première coïncidence — graine 25, `Vex Champion Deck` contre
        // lui-même —, et c'est le gel que `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel` demande de
        // ne jamais laisser passer pour une fin de partie.
        //
        // **`false` et non un pas de plus** : ce lot est la question d'un siège (383.3.d offre
        // l'ordre, il ne l'impose pas), donc `advance()` doit retomber sur sa branche de sièges,
        // qui la dispatche déjà (`orderTriggers()`). Un `true` ici aurait demandé une sixième
        // branche à `performEngineStep()` pour décider à la place du contrôleur.
        // 357 / 383.3.d (task-185) — un ordre à demander attend que la CARTE en cours de jeu soit finie
        // (`Boardgame` `#une-carte-en-cours-de-jeu`) : le paiement d'abord, la question ensuite.
        if ($board->pendingTriggers()->awaitedSeat() !== null && !$board->aCardIsBeingPlayed()) {
            return false;
        }

        // <a id="les-declenchements-en-attente"></a>
        // 321 / 383.3 (task-175) — des capacités parties PENDANT une résolution ont attendu qu'elle
        // finisse (`RiftboundTriggerDetector` `#pas-pendant-une-resolution`) ; elle a fini, aucun ordre
        // n'est à demander : le moteur les pose.
        if (!$board->pendingTriggers()->isEmpty() && !$board->resolutionInProgress() && !$board->aCardIsBeingPlayed()) {
            return true;
        }

        // 417.3 — un coût de recyclage entièrement DÉSIGNÉ se referme et l'activation continue.
        // Il est lu ici, avant la finalisation d'une déclenchée, parce que c'est l'arrêt le plus
        // profond des deux : un item Pending dont le coût vient d'être payé a le sol sur un item
        // Pending qui n'attend personne. Ce n'est PAS une décision — le contrôleur a déjà répondu
        // ({@see RiftboundPaymentAction::completeActivationCost()} `#le-cout-designe-est-paye`).
        if ($this->playCard->activationCostIsAnswered($board)) {
            return true;
        }

        // 420.3.b / 358 (task-175) — un sort joué en résolution sans rien à demander se finit seul
        // (`RiftboundPlayCardAction` `#un-sort-sans-question`).
        if ($this->playCard->limitedSpellIsFinishable($board)) {
            return true;
        }

        // 337.3 — une capacité déclenchée est Pending et n'attend personne (`#declenchements`),
        // et **son coût de base est payé** (383.3.b.1) : tant qu'il ne l'est pas, c'est le SIÈGE
        // qu'on attend et non le moteur (`RiftboundPlayCardAction` `#cout-de-base`).
        return $this->playCard->finalizableAbility($board)
            // 339.1/340 — tout le monde a passé, la Chain doit résoudre.
            || $this->playCard->readyToResolve($board)
            // 335 / 348 — un Showdown ou un Combat en cours gèle le tour, donc ses Steps ont le
            // sol. C'est la sonde qui manquait à la projection : la fermeture de la 348.2 arrive
            // quand plus personne ne tient le Focus, donc aucune autre question ne la voit.
            || $this->combat->outstanding($board) !== null
            // 315-317 — une tâche que les règles imposent au tour.
            || $this->engine->outstanding($board) !== null;
    }

    /**
     * Le pas que {@see self::engineStepIsOutstanding()} vient d'annoncer, accompli.
     *
     * L'ordre est celui du règlement et il **décide** ici, contrairement au booléen : ce qui a le
     * sol passe avant ce qui l'attend — la résolution (340.1) avant la Chain (337.3), la Chain
     * (336) avant le Showdown (335), le Showdown avant les tâches de la phase.
     *
     * **Le `throw` final n'est pas défensif, il est le contrat** : les deux méthodes lisent la
     * même liste de sondes, donc n'en trouver aucune ici voudrait dire qu'elles ont divergé.
     * Retomber en silence sur la branche des sièges est exactement le défaut que ce découpage
     * existe pour rendre impossible.
     */
    private function performEngineStep(GameSession $session, Boardgame $board): AdvancedStep
    {
        if ($this->playCard->resumableResolution($board)) {
            return $this->engineStep($session, $board, $this->playCard->resumeResolution($board));
        }

        if ($this->playCard->activationCostIsAnswered($board)) {
            return $this->engineStep($session, $board, $this->paymentAction->completeActivationCost($board));
        }

        if ($this->playCard->limitedSpellIsFinishable($board)) {
            return $this->engineStep($session, $board, $this->playCard->finishLimitedSpell($board));
        }

        if (!$board->pendingTriggers()->isEmpty() && !$board->resolutionInProgress() && !$board->aCardIsBeingPlayed()) {
            return $this->placeHeldTriggers($session, $board);
        }

        $finalized = $this->playCard->pendingAbility($board);
        if ($finalized !== null) {
            return $this->engineStep($session, $board, $finalized);
        }

        if ($this->playCard->readyToResolve($board)) {
            return $this->resolveChain($session, $board);
        }

        $combatTask = $this->combat->outstanding($board);
        if ($combatTask !== null) {
            return $this->combatStep($session, $board, $combatTask);
        }

        $task = $this->engine->outstanding($board);
        if ($task !== null) {
            return $this->task($session, $board, $task);
        }

        throw new \LogicException(
            'engineStepIsOutstanding() announced an engine step that no branch performs.',
        );
    }

    /** `#les-declenchements-en-attente` — le pas qui pose sur la Chain ce qu'une résolution a fait attendre. */
    private function placeHeldTriggers(GameSession $session, Boardgame $board): AdvancedStep
    {
        $placed = $this->triggers->place($board, $board->pendingTriggers());
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: 'chain:place_triggers',
            kind: 'turn_task',
            rule: '383.3',
            seatIndex: $board->turnPlayerIndex(),
            detail: ['triggered' => $placed],
        );
    }

    /**
     * Le profil de ce siège CPU — les cinq politiques et l'identité de son plan, d'une seule
     * lecture (`#profil`).
     *
     * <a id="ne-peut-pas-decider"></a>
     * ## Ce qu'un siège doit avoir pour décider, et ce dont dépend la réponse
     *
     * **Le comportement est exigé pour les cinq genres** : `.agent/database.md` veut qu'une partie
     * mesurée puisse nommer la stratégie qui l'a jouée, donc un siège CPU sans `behaviour` laisse
     * la partie en attente plutôt que de décider sous un nom inventé. L'attente se voit, un défaut
     * non.
     *
     * **Le deck, lui, n'est exigé que par la 117** ({@see self::deckOf()}), et la distinction s'est
     * payée : le refus vivait dans `RiftboundCpuMulligan`, donc il ne s'appliquait qu'au mulligan ;
     * l'avoir remonté ici tel quel a fait refuser de **passer Priority** à un siège sans liste, ce
     * qu'aucune règle ne demande. Un siège sans deck ne peut pas décrire sa propre main (117), mais
     * il peut parfaitement passer, payer ou répondre — et le résolveur sait déjà se replier sur une
     * politique nommée quand aucun playbook n'est lisible.
     *
     * @throws SessionActionRefusedException
     */
    private function profileOf(
        Boardgame $board,
        int $seat,
        GameSessionSeat $seatRow,
        ?DeclaredPlay $declared = null,
    ): ResolvedSeatProfile {
        // task 3.10 — un siège déclaré garde son unique profil (`#une-partie-declaree`).
        return $declared?->profileOf($seat) ?? $this->policies->resolve(
            $seatRow->getBehaviour() ?? $this->cannotDecide($seat, 'no behaviour'),
            $seatRow->getDeck(),
            $seat,
            // 115/487.7 — le playbook s'indexe dessus, donc il faut le connaître avant de résoudre.
            onThePlay: $seat === $board->firstPlayerIndex(),
            // E3/3.7 — la graine que le recours d'un siège `chain:` tire, hors du plateau
            // (`RiftboundSeatPolicyResolver` `#le-tirage`) ; ignorée par tout autre profil.
            seed: $board->rngSeed,
        );
    }

    /**
     * La liste de ce siège, exigée par la seule décision qui ne puisse pas s'en passer — voir
     * `#ne-peut-pas-decider`.
     *
     * @throws SessionActionRefusedException
     */
    private function deckOf(int $seat, GameSessionSeat $seatRow): Deck
    {
        return $seatRow->getDeck() ?? $this->cannotDecide($seat, 'no deck');
    }

    /**
     * Un seul site de refus pour les deux manques, parce que c'est un seul refus : ce siège ne peut
     * pas répondre, et la partie s'arrête là où elle est.
     *
     * @throws SessionActionRefusedException
     */
    private function cannotDecide(int $seat, string $missing): never
    {
        throw new SessionActionRefusedException(
            sprintf('Seat %d cannot decide: it has %s.', $seat, $missing),
            '117',
            RefusalCode::SeatCannotDecide->value,
        );
    }

    /**
     * **340 / 359.3.d** — la Chain résout, et le sort exécute enfin ses effets.
     *
     * **Aucune ligne de journal**, comme toute tâche imposée : personne n'a choisi de résoudre.
     * 339.1 l'a rendu obligatoire au moment où le dernier joueur a passé, et cette passe-là, elle,
     * est consignée.
     */
    private function resolveChain(GameSession $session, Boardgame $board): AdvancedStep
    {
        return $this->engineStep($session, $board, $this->playCard->resolve($board));
    }

    /**
     * Un pas que le moteur fait seul sur la Chain — **aucune ligne de journal**, comme toute tâche
     * imposée : personne n'a choisi de finaliser une capacité ni de résoudre.
     *
     * <a id="declenchements"></a>
     * **La détection tourne ici aussi, et c'est ce qui rend les chaînes de déclenchements
     * possibles** : une capacité qui résout peut produire un fait qu'une autre écoute. Aucune du
     * corpus d'aujourd'hui ne le fait — `draw` n'émet rien — et l'appel est écrit quand même,
     * parce qu'un pas qui n'en drainerait pas la file laisserait l'événement mourir en silence,
     * ce qui est précisément le défaut que cette tranche existe pour rendre impossible.
     */
    private function engineStep(GameSession $session, Boardgame $board, TurnTaskOutcome $outcome): AdvancedStep
    {
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: self::TASK_KIND,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            detail: [
                'phase' => $outcome->phase->value,
                'step' => $outcome->step?->value,
                ...$outcome->detail,
                ...($triggered === [] ? [] : ['triggered' => $triggered]),
            ],
        );
    }

    /**
     * **§45-46 / 338.1.b — le Smart Pass : le moteur passe pour un humain qui n'a rien à répondre.**
     *
     * <a id="smart-pass"></a>
     * **Aucune ligne de journal**, et c'est le contrat qui l'impose plutôt qu'une économie :
     * `alternatives` porterait un seul élément et `controller` dirait « Human » d'un geste que le
     * joueur n'a pas fait. `.agent/database.md` tranche exactement ce cas — « une tâche imposée par
     * les règles n'y figure pas » — donc le pas s'écrit comme une tâche : un snapshot, pas une
     * décision. C'est aussi ce qui garde la table lisible : y compter des passes que personne n'a
     * choisies fausserait toute mesure d'un comportement de siège.
     *
     * **Il passe par `engineStep()` et non par `reactionWindow()`**, alors que les deux appellent la
     * même règle. La différence n'est pas technique : `reactionWindow()` consigne une **décision** de
     * machine, celle-ci n'en consigne aucune, et confondre les deux ferait apparaître un
     * `decided_by` sur un siège humain.
     *
     * La fuite d'information du §47 — « il a continué tout de suite, donc il n'avait rien » — est
     * **sans objet ici** : ce moteur ne connaît que le solo contre un CPU, qui ne lit pas les
     * délais. Elle se rouvrira avec un PvP, et pas avant (`.agent/roadmap.md`).
     *
     * <a id="quelle-passe"></a>
     * ## Deux fenêtres, deux passes, et un `match` qui LÈVE plutôt qu'un défaut
     *
     * Depuis la task-24, `RiftboundSeatOffer::smartPasses()` `#deux-fenetres` répond `true` pour
     * **deux** fenêtres, et elles ne se referment pas du même geste : la 338.1.b rend Priority sur
     * la Chain (339), la 347.2 fait tourner le Focus — et c'est elle seule que la 347.2.a compte
     * pour fermer un Showdown. Les confondre serait une faute de règle
     * (`.agent/moteur.md` : « *`showdown:pass_focus` est une TROISIÈME passe* »), donc le plateau
     * dit laquelle : une Chain qui existe, ou un Showdown.
     *
     * **Le `default` LÈVE**, comme celui de {@see self::performEngineStep()} et pour le même motif :
     * `smartPasses()` et cette méthode lisent le même plateau, donc n'y trouver aucune fenêtre
     * voudrait dire qu'elles ont divergé. Un `default` silencieux passerait Priority que personne ne
     * détient (312.1.b), ou ferait tourner un Focus qui n'existe pas (313.5) — deux `LogicException`
     * plus loin, dans une classe qui ne saurait plus dire d'où l'appel vient.
     */
    private function smartPass(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        return $this->engineStep($session, $board, match (true) {
            // 336 — la Chain a le sol, même pendant un Showdown : c'est l'ordre de `advance()`.
            !$board->chainIsEmpty() => $this->playCard->passPriority($board, $seat),
            $board->showdown() !== null => $this->focusPass($board, $seat),
            default => throw new \LogicException(sprintf(
                'Rules 338.1/347.2: seat %d has no window to pass — neither a Chain nor a Showdown.',
                $seat,
            )),
        });
    }

    /**
     * **347.2 — passer le Focus, écrit comme une TÂCHE et non comme une décision.**
     *
     * <a id="focus-sans-journal"></a>
     * C'est le pendant exact de {@see self::showdownWindow()}, à la ligne de journal près, et cette
     * différence-là est tout le Smart Pass : `showdownWindow()` consigne ce qu'une **machine** a choisi
     * (`pass_focus_always`, avec les Actions qu'elle a déclinées), celle-ci ne consigne rien parce
     * que personne n'a choisi. Rendre un `TurnTaskOutcome` est ce qui le dit sans le promettre : le
     * pas repasse par `engineStep()`, comme une tâche du tour.
     *
     * **La phase et le Step sont lus AVANT la passe**, comme dans `showdownWindow()` : la dernière passe
     * ferme le Showdown (348) et un `currentStep()` relu après dirait où le tour se trouve
     * maintenant plutôt qu'où ce pas a eu lieu (`TurnTaskOutcome`).
     */
    private function focusPass(Boardgame $board, int $seat): TurnTaskOutcome
    {
        $phase = $board->currentPhase();
        $step = $board->currentStep();

        $this->combat->passFocus($board, $seat);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::PASS_FOCUS,
            rule: '347.2',
            seatIndex: $seat,
            phase: $phase,
            step: $step,
        );
    }

    /**
     * **338.1.b / 359.3.c** — un siège CPU dans la fenêtre de Reactions : il passe.
     *
     * La moitié « répondeur » de `AwaitingKind::Reaction`, écrite dans le commit qui ouvre la
     * fenêtre — sans elle, la première partie où un humain joue un sort contre une machine resterait
     * bloquée. `PassAlwaysPolicy` `#aveu` dit pourquoi son nom est un aveu et non une stratégie.
     *
     * **`alternatives` porte désormais ce que la fenêtre offrait vraiment**, cartes `[Reaction]`
     * comprises (338.1.a) — et la machine passe quand même. C'est le même aveu que la Main Phase
     * (`#ne-joue-pas`) : choisir *quelle* réponse jouer est une décision de profil d'IA, sans
     * `CardScorer` derrière elle. La différence avec l'état d'avant est que le journal peut enfin le
     * dire — « il pouvait répondre et n'a pas répondu » se lit, là où une liste à un élément faisait
     * passer une limite du moteur pour une absence d'option.
     */
    /**
     * **465-468 — un Step de Combat**, que personne n'a demandé.
     *
     * Aucune ligne de journal, comme toute tâche imposée : ouvrir un Combat, assigner des dégâts et
     * résoudre ne sont des décisions de personne (467.1, 468.2 : « *the following Tasks become
     * Outstanding* »). Ce qui EST une décision — passer le Focus — a son propre chemin ci-dessous et
     * sa propre ligne.
     *
     * <a id="un-combat-ne-drainait-rien"></a>
     * ## ⚠️ Ce pas ne DÉTECTAIT RIEN, et c'est un défaut plus vieux que la task-40
     *
     * Les cinq autres pas de cette classe drainent la file d'événements après leur travail ; celui-ci
     * ne le faisait pas, **depuis la task-06**. Un Combat émet pourtant : le Combat Cleanup de la
     * 468.1 crie un `permanent_killed` par unité qui meurt (808.1.d.2), et la file n'est jamais
     * sérialisée (`Boardgame` `#transitoire`) — donc ces cris étaient **perdus au snapshot suivant**,
     * en silence.
     *
     * **Ce que ça coûtait, mesuré** : un `[Deathknell]` sur une unité tuée **en Combat** ne partait
     * jamais, alors que le même Deathknell part quand la même unité meurt au Cleanup d'un autre pas.
     * `Watchful Sentry` (ogn-096-298) est la carte du corpus qui le montre — la seule écoutante de
     * `permanent_killed` réellement jouable —, et rien ne l'avait vu parce qu'aucun test ne la
     * faisait mourir **pendant** un Combat.
     *
     * **Personne ne l'avait cherché non plus**, et la raison est la même qu'à chaque défaut de
     * cette famille : ce pas n'avait rien à drainer tant que le Combat n'émettait rien de son cru.
     * La tranche 2 de la task-40 lui donne `combat_won` (468.3) et `conquered` (471.1), donc le
     * silence a cessé d'être inoffensif — et c'est en écrivant le test de la 2b qu'il s'est vu.
     * Corrigé ici, et la remesure publie ce que ça déplace (`.agent/mesures.md#duree-cpu-40-2`).
     */
    private function combatStep(GameSession $session, Boardgame $board, CombatTaskId $task): AdvancedStep
    {
        $phase = $board->currentPhase();
        $step = $board->currentStep();
        $detail = $this->combat->perform($board, $task);

        // 383.3 — ce que le Combat vient de crier (`#un-combat-ne-drainait-rien`).
        $triggered = $this->triggers->detect($board);

        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $task->value,
            kind: self::TASK_KIND,
            rule: $task->rule(),
            seatIndex: $board->turnPlayerIndex(),
            detail: $triggered === []
                ? ['phase' => $phase->value, 'step' => $step?->value, ...$detail]
                : ['phase' => $phase->value, 'step' => $step?->value, ...$detail, 'triggered' => $triggered],
        );
    }

    /**
     * **347 — la fenêtre d'un Showdown pour un siège CPU**, et la 347.2 quand sa politique n'y
     * répond pas.

     * <a id="elle-joue"></a>
     * ## Elle s'appelait `passFocus()`, et le nom était devenu faux
     *
     * Jusqu'à la task-115 elle ne savait faire qu'une chose — passer le Focus — parce que
     * {@see \App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy} `#deux-choix` ne
     * portait pas de vue et ne pouvait rendre qu'une réponse. Elle **répond** désormais : la
     * politique du profil choisit dans l'offre, et le siège joue. C'est mot pour mot ce que
     * `reactionWindow()` `#elle-repond` a fait pour la 338.1 à la task-74, dix plans plus tôt.
     *
     * <a id="le-chemin-de-lhumain"></a>
     * ## Il joue par le chemin de l'humain, et il n'y en a pas d'autre
     *
     * L'exécution passe par {@see RiftboundShowdownAction}, c'est-à-dire par le **même**
     * `assertLegalInShowdown()` et le même `PlayCard::play()` que `POST /action`. C'est la propriété
     * qui rend la mesure honnête : une politique qui inventerait un identifiant est refusée
     * bruyamment au lieu de jouer un coup qu'aucun joueur n'aurait pu jouer.
     *
     * <a id="aucun-pas-de-plus"></a>
     * **Jouer dans un Showdown n'ajoute AUCUN genre de pas** (347.1.a, « *will start a Chain as
     * normal* ») : la carte devient un item Pending, et ce qui suit est ce qui suit toujours une
     * carte posée — la 355.2 si elle entre quelque part, la 355.8 si elle cible, la 445 si le pool
     * ne couvre pas. Les trois sont lues **avant** cette branche par `advance()`, donc le pas
     * suivant y va tout seul et les politiques de Location, de cible et de paiement du profil
     * répondent. Rien à écrire pour ça, et c'est la preuve que le Process of Play n'a qu'une porte.
     *
     * <a id="passe"></a>
     * **`decided_by` ne peut pas mentir**, la stance de `reactionWindow()` `#passe` :
     * `only_legal_action` quand la fenêtre n'offrait que la passe — personne n'a rien décidé —, le
     * nom de la politique quand elle avait le choix, **y compris quand elle choisit de passer**.
     * Sur la paire de référence, 4 fenêtres sur 1 022 tombent du bon côté de cette ligne.
     */
    private function showdownWindow(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $offer = $this->seatOffer->of($board, $seat);
        $alternatives = $this->seatOffer->showdownActions($offer);

        $view = $this->showdownAction->view($board, $seat, $offer);
        $chosen = $profile->showdown->choose($view);

        // 430.2.a — un tap offert n'est pas une réponse (`RiftboundTurnActions`
        // `#un-tap-nest-pas-une-reponse`) : la passe seule reste « la seule action légale ».
        $decidedBy = count(RiftboundTurnActions::answersIn($alternatives)) === 1
            ? RiftboundTurnActions::FORCED
            : $profile->showdown->name();

        // `null` veut dire « rendre le Focus » et jamais « rien à faire » : la politique le
        // distingue à dessein ({@see \App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy::choose()}
        // `#null`), et c'est ici que la 347.2 reprend son nom. Elle passe par le MÊME exécuteur que
        // le reste, plutôt que d'appeler `CombatProcess::passFocus()` en direct : deux portes pour
        // un geste finiraient par diverger sur la 347.2.a.
        $outcome = $this->showdownAction->perform(
            $board,
            $seat,
            $chosen ?? RiftboundTurnActions::PASS_FOCUS,
            $offer,
        );

        // **Après l'action, avant le snapshot** (`RiftboundTriggerDetector` `#quand`) — jouer une
        // carte dans un Showdown émet comme n'importe quelle carte, et la file d'événements ne
        // survit pas à un snapshot. Une passe n'émet rien, et l'appel est écrit quand même pour la
        // raison de `reactionWindow()` : un pas qui ne draine pas laisse mourir en silence ce que
        // son travail émettra un jour.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $detail = [
            'phase' => $outcome->phase->value,
            'step' => $outcome->step?->value,
            ...$outcome->detail,
            // `#scores-au-journal` — la clef est ABSENTE quand la politique ne note pas. Aucune
            // politique de Showdown ne note aujourd'hui, et l'appel est écrit quand même : le jour
            // où le plan de jeu en produira une, le journal la portera sans une ligne de plus.
            ...$this->scoresOf($profile->showdown, []),
            ...($triggered === [] ? [] : ['triggered' => $triggered]),
        ];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Showdown->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Showdown->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $detail,
        );
    }

    /**
     * **338.1 — la fenêtre de Reactions d'un siège CPU**, et la 338.1.b quand sa politique n'y
     * répond pas.
     *
     * <a id="elle-repond"></a>
     * ## Elle s'appelait `passReaction()`, et le nom était devenu faux
     *
     * Jusqu'à la task-74 elle ne savait faire qu'une chose — passer — parce que
     * {@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy} `#deux-choix` ne portait pas
     * de vue et ne pouvait rendre qu'une réponse. Elle **répond** désormais : la politique du profil
     * choisit dans l'offre, et le siège joue.
     *
     * <a id="le-chemin-de-lhumain"></a>
     * ## Il joue par le chemin de l'humain, et il n'y en a pas d'autre
     *
     * L'exécution passe par {@see RiftboundReactionAction}, c'est-à-dire par le **même**
     * `assertLegalReaction()` et le même `PlayCard::play()` que `POST /action`. C'est la propriété
     * qui rend la mesure honnête : une politique qui inventerait un identifiant est refusée
     * bruyamment au lieu de jouer un coup qu'aucun joueur n'aurait pu jouer.
     *
     * <a id="aucun-pas-de-plus"></a>
     * **Jouer une Reaction n'ajoute AUCUN genre de pas** (338.1.a.4, « *following the steps of
     * playing a card* ») : la carte devient un item Pending, et ce qui suit est ce qui suit toujours
     * une carte posée — la 355.8 si elle cible, la 445 si le pool ne couvre pas. Les deux sont lues
     * **avant** cette branche par `advance()`, donc le pas suivant y va tout seul et les politiques
     * de cible et de paiement du profil répondent. Rien à écrire pour ça, et c'est la preuve que le
     * Process of Play n'a qu'une porte.
     *
     * <a id="passe"></a>
     * **`decided_by` ne peut pas mentir**, la stance de `mainPhase()` `#passe` : `only_legal_action`
     * quand la fenêtre n'offrait que la passe — personne n'a rien décidé —, le nom de la politique
     * quand elle avait le choix, **y compris quand elle choisit de passer**. Sur la paire de mesure,
     * 3 fenêtres sur 632 tombent du bon côté de cette ligne.
     */
    private function reactionWindow(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $offer = $this->seatOffer->of($board, $seat);
        $alternatives = $this->seatOffer->reactionActions($offer);

        // Le plateau n'entre dans la vue que si la politique NOTE (`#scores-au-journal`).
        $notes = $profile->reaction instanceof ScoringPolicy;
        $view = $this->reactionAction->view($seat, $offer, $notes ? $board : null);

        // 430.2.a — un tap offert n'est pas une réponse (`RiftboundTurnActions`
        // `#un-tap-nest-pas-une-reponse`) : ni le regard d'un pas plus loin ni le compte de
        // `only_legal_action` ne le voient.
        $answers = RiftboundTurnActions::answersIn($alternatives);
        $ahead = $this->lookAhead($session, $board, $seat, $profile, $answers);
        $chosen = $ahead === null
            ? $profile->reaction->choose($view)
            : ($ahead['id'] === ChainProcess::PASS_PRIORITY ? null : $ahead['id']);

        $decidedBy = match (true) {
            count($answers) === 1 => RiftboundTurnActions::FORCED,
            $ahead !== null => $ahead['by'],
            default => $profile->reaction->name(),
        };

        // `null` veut dire « rendre Priority » et jamais « rien à faire » : la politique le
        // distingue à dessein (`ReactionPolicy::choose()` `#null`), et c'est ici que la 338.1.b
        // reprend son nom.
        $outcome = $chosen === null
            ? $this->playCard->passPriority($board, $seat)
            : $this->reactionAction->perform($board, $seat, $chosen, $offer);

        // **Après l'action, avant le snapshot** (`RiftboundTriggerDetector` `#quand`) — jouer une
        // Reaction émet `card_played` comme n'importe quelle carte, et la file d'événements ne
        // survit pas à un snapshot. Une passe n'émet rien, et l'appel est écrit quand même pour la
        // raison de `discretionaryStep()` : un pas qui ne draine pas laisse mourir en silence ce
        // que son travail émettra un jour.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $detail = [
            'phase' => $outcome->phase->value,
            'step' => $outcome->step?->value,
            ...$outcome->detail,
            // `#scores-au-journal` — la clef est ABSENTE quand la politique ne note pas, jamais un
            // tableau vide : un `scores: {}` se lirait « on a évalué et tout valait zéro ».
            ...($ahead['scores'] ?? $this->scoresOf($profile->reaction, $view->candidates())),
            ...($triggered === [] ? [] : ['triggered' => $triggered]),
        ];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Reaction->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Reaction->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $detail,
        );
    }

    /**
     * **Rule 355.8, prise par un siège CPU** — la moitié « répondeur » de l'attente `target`, écrite
     * dans le commit qui ouvre l'attente comme le contrat des deux moitiés l'exige.
     *
     * <a id="premiere-decision-d-issue"></a>
     * **C'est la première décision de ce chantier qui change l'ISSUE d'une partie et pas seulement
     * sa longueur.** Passer, payer et finir une phase se répondent toutes par un geste dont
     * l'alternative ne modifie pas qui gagne ; viser telle unité plutôt que telle autre, si. C'est
     * aussi pourquoi le nom de la politique compte plus ici qu'ailleurs :
     * `FirstLegalTargetPolicy` `#aveu` avoue un choix arbitraire, ce qui rend l'écart imputable
     * quand un `CardScorer` viendra le mesurer.
     *
     * `alternatives` porte les cibles que la machine a **écartées**, ce qui est ce qui rend la
     * mesure lisible — « il avait trois unités devant lui et a pris la première » se lit, là où une
     * liste à un élément aurait confondu un choix avec une réponse imposée (la 355.10.d.2, que
     * `RiftboundTargetChoice` `#une-reponse` applique sans insérer de pas).
     */
    private function chooseTarget(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $offer = $this->seatOffer->of($board, $seat);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        $actions = $this->playCard->pendingTargets($board);
        $view = $this->playCard->targetViewFor($board, $seat, $profile->target instanceof ScoringPolicy)
            ?? throw new \LogicException('Rule 355.8: a target step was entered with nothing to choose.');

        $ahead = $this->lookAhead($session, $board, $seat, $profile, $actions);
        $decidedBy = $ahead['by'] ?? $profile->target->name();
        $outcome = $this->playCard->chooseTarget($board, $seat, $ahead['id'] ?? $profile->target->choose($view), $base);
        $scores = $ahead['scores'] ?? $this->scoresOf($profile->target, $view->candidates());

        // Le drain habituel : rien n'émet en choisissant une cible aujourd'hui, et un pas qui ne
        // draine pas la file laisse mourir en silence ce que son travail émettra un jour.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Target->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $actions,
            detail: [...$outcome->detail, ...$scores],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Target->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $triggered === []
                ? [...$outcome->detail, ...$scores]
                : [...$outcome->detail, ...$scores, 'triggered' => $triggered],
        );
    }

    /**
     * **355.3 — un siège CPU prend son mode**, et la ligne de journal le nomme.
     *
     * Une décision et non un pas de moteur, la distinction de `#l-ordre-est-une-decision` : la
     * 355.3 dit « *make the appropriate choices* », donc quelqu'un choisit — et `alternatives`
     * porte les modes déclinés, ce qui rend l'aveu de {@see FirstModePolicy} mesurable après coup.
     *
     * **Aucun `scores` n'est écrit**, et c'est la seconde politique du dossier dont on puisse le
     * dire par construction, après `offer_order` : un mode ne désigne aucun objet, donc les huit
     * lectures d'`ActionFeature` n'ont rien à y lire. La clef est **absente** plutôt que `{}`, la
     * stance du `detail` de la 423.1.a appliquée à une clef.
     */
    private function chooseMode(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $alternatives = $this->playCard->pendingModes($board);
        $detail = $this->playCard->modeDetail($board)
            ?? throw new \LogicException('Rule 355.3: a mode step was entered with nothing to choose.');

        // 355.3 (task-227) — un mode servi non sélectionnable n'est pas une réponse (`RiftboundModeChoice`
        // `#un-mode-garde-reste-servi`) : la politique ne choisit que parmi les offerts, et un seul offert n'est
        // pas une décision (`only_legal_action`).
        $selectable = array_values(array_filter(
            $detail['modes'],
            static fn (array $mode): bool => ($mode['selectable'] ?? true) !== false,
        ));

        if (count($selectable) === 1) {
            $ahead = [];
            $decidedBy = RiftboundTurnActions::FORCED;
            $actionId = RiftboundModeActions::actionId($detail['stepIndex'], $selectable[0]['rank']);
        } else {
            $view = new ModeView($seat, $detail['stepIndex'], $selectable);
            $ahead = $this->lookAhead($session, $board, $seat, $profile, $alternatives);
            $decidedBy = $ahead['by'] ?? $profile->mode->name();
            $actionId = $ahead['id'] ?? RiftboundModeActions::actionId($detail['stepIndex'], $profile->mode->choose($view));
        }

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer->of($board, $seat)['base'];

        $outcome = $this->playCard->chooseMode(
            $board,
            $seat,
            $actionId,
            $base,
        );

        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: [...$outcome->detail, ...($ahead['scores'] ?? [])],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * **Rule 423.1.a, prise par un siège CPU** — la moitié « répondeur » de l'attente `choice`,
     * écrite dans le commit qui ouvre l'attente comme le contrat des deux moitiés l'exige.
     *
     * <a id="jeter-la-mauvaise"></a>
     * **C'est la SECONDE décision de ce chantier qui change l'ISSUE d'une partie**, après le choix
     * de cible — et c'est celle où une machine se trompe le plus visiblement : jeter sa carte la
     * plus chère pour un « Discard 1 » est une faute qu'un joueur voit tout de suite.
     * `FirstCardInHandPolicy` `#aveu` avoue le choix arbitraire, ce qui rend l'écart imputable
     * quand un `CardScorer` viendra le mesurer.
     *
     * `alternatives` porte les cartes que la machine a **gardées**, ce qui est ce qui rend la
     * mesure lisible — et c'est le seul endroit du journal où ces identifiants-là sortent d'une
     * zone privée (108.7). Ils y sont légitimement : `session_decisions` consigne des cartes déjà
     * jouées ou déjà vues, et une main d'un pas passé n'est plus une information de jeu
     * (`.agent/database.md`).
     */
    private function chooseDiscard(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        // 437.1 — **une TROISIÈME question sous le même genre**, et c'est l'ARRÊT qui dit laquelle
        // ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#predict`). Le lire ici
        // plutôt que de le déduire des candidates évite la seconde dérivation que ce dossier refuse
        // partout : une carte est une carte, sa ZONE est ce qui change de question.
        $predicting = $board->suspendedResolution()?->stage->asksForACardOnTopOfTheDeck() === true;
        $policy = $predicting ? $profile->predict : $profile->choice;

        $alternatives = $this->playCard->pendingChoices($board);
        $view = $this->playCard->choiceViewFor($board, $policy instanceof ScoringPolicy)
            ?? throw new \LogicException('Rule 423.1.a: a discard step was entered with nothing to choose.');

        $ahead = $this->lookAhead($session, $board, $seat, $profile, $alternatives);
        $decidedBy = $ahead['by'] ?? $policy->name();
        $outcome = $this->playCard->chooseDiscard($board, $seat, $ahead['id'] ?? $policy->choose($view));
        $scores = $ahead['scores'] ?? $this->scoresOf($policy, $view->candidates());

        // 423.1.b — la défausse ÉMET (`GameEvent::CardDiscarded`), donc ce drain-là n'est pas
        // écrit d'avance : c'est le premier de ce moteur dont on sait qu'il a une file à vider.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: [...$outcome->detail, ...$scores],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $triggered === []
                ? [...$outcome->detail, ...$scores]
                : [...$outcome->detail, ...$scores, 'triggered' => $triggered],
        );
    }

    /**
     * <a id="nommer"></a>
     * **762 / 763 — un siège CPU NOMME une valeur** (task-204) : la politique du profil
     * (`most_read_name`, son aveu `first_offered_name` quand aucune lecture ne tranche) répond sur la
     * vue du service, et la décision est consignée comme une répartition l'est. **Aucun drain ici**,
     * pour la raison de `#ne-pas-drainer-ici` (321).
     */
    private function chooseName(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $policy = $profile->naming;
        $alternatives = $this->playCard->pendingNamings($board);
        $view = $this->playCard->namingViewFor($board)
            ?? throw new \LogicException('Rule 762: a naming step was entered with nothing to name.');
        $decidedBy = $policy->decidedBy($view);

        $outcome = $this->playCard->chooseName($board, $seat, $policy->choose($view));
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: $outcome->detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * <a id="montrer"></a>
     * **832.1.c.2 — un siège CPU décide de `[Show Off]`** (task-224) : c'est le « *you may* » NU de la 383.3.a.3 —
     * faire, ou ne pas faire, sans rien payer —, donc la MÊME politique et le même nom dans `decided_by`
     * (`OptionalCostPolicy::performs()`). L'aveu du profil (`declines_optional_costs`) décline ; une politique qui
     * accepterait montre le premier objet offert, dans l'ordre de l'offre (la main, puis le Board) — un aveu aussi,
     * aucune stratégie n'est écrite ici (ADR 0065). Un profil qui regarde plus loin remplace les deux (task-176).
     * **Aucun drain ici**, pour la raison de `#ne-pas-drainer-ici` (321).
     */
    private function decideShowOff(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $alternatives = $this->playCard->pendingShowOffs($board);
        $shows = array_values(array_filter($alternatives, static fn (array $alternative): bool => $alternative['instanceId'] !== null));
        $declines = array_values(array_filter($alternatives, static fn (array $alternative): bool => $alternative['instanceId'] === null));
        $decline = $declines[0]['id'] ?? throw new \LogicException('Rule 832.1.c.2: a Show Off step offers no way to decline.');

        $ahead = $this->lookAhead($session, $board, $seat, $profile, $alternatives);
        $decidedBy = $ahead['by'] ?? $profile->optionalCost->name();
        $actionId = $ahead['id'] ?? ($shows !== [] && $profile->optionalCost->performs() ? $shows[0]['id'] : $decline);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer->of($board, $seat)['base'];
        $outcome = $this->playCard->chooseShowOff($board, $seat, $actionId, $base);
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: [...$outcome->detail, ...($ahead['scores'] ?? [])],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * <a id="repartir"></a>
     * **355.14.e — un siège CPU répartit les dégâts d'un split** (task-145) : la politique du profil
     * (`first_legal_target`, l'aveu — 1 à chaque cible, le reste à la première) répond, et la
     * décision est consignée comme une destination l'est. Aucun score : aucune `ActionFeature` ne
     * lit un montant. **Aucun drain ici**, pour la raison de `#ne-pas-drainer-ici` (321).
     */
    private function chooseSplit(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $policy = $profile->split;
        $alternatives = $this->playCard->pendingSplits($board);
        $view = $this->playCard->splitViewFor($board)
            ?? throw new \LogicException('Rule 355.14.e: a split step was entered with nothing to assign.');

        $outcome = $this->playCard->chooseSplit($board, $seat, $policy->choose($view));
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $policy->name(),
            alternatives: $alternatives,
            detail: $outcome->detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $policy->name(),
            detail: $outcome->detail,
        );
    }

    /**
     * **Rule 451.1, prise par un siège CPU** — la moitié « répondeur » de la quatrième source du
     * genre `choice`, écrite dans le commit qui ouvre l'attente comme le contrat des deux moitiés
     * l'exige.
     *
     * <a id="lenvoyer-au-mauvais-endroit"></a>
     * **C'est la décision de ce chantier dont l'aveu coûte le plus cher, et c'est mesuré**
     * (task-73 T3) : `first_location` prend la première case offerte, donc la **Base** dès que
     * l'unité vient d'un Battlefield — c'est-à-dire l'exact contraire de ce que la carte qui a
     * ouvert le chantier veut faire (`Ride the Wind`, ogn-173-298 : bouger pour conquérir un lieu,
     * 452, ou pour ouvrir un Showdown, 453). `FirstLocationPolicy` `#pire-cas` l'avoue, ce qui rend
     * l'écart imputable le jour où un scoreur viendra le mesurer.
     *
     * `alternatives` porte les cases qu'il n'a **pas** prises, ce qui est ce qui rend la mesure
     * lisible — et rien n'y est privé, le Board étant public (107.1.d).
     *
     * **Aucun score n'est calculé**, à la différence d'une défausse ou d'une cible : aucune lecture
     * d'`ActionFeature` ne porte sur une case ({@see \App\Plugin\Riftbound\Game\Decision\Location\OfferedLocation}),
     * donc il n'y a ni `ScoringPolicy` à interroger ni requête de corpus à payer.
     */
    private function chooseLocation(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $policy = $profile->location;
        $alternatives = $this->playCard->pendingLocations($board);
        $view = $this->playCard->locationViewFor($board)
            ?? throw new \LogicException('Rule 451.1: a Destination step was entered with nothing to choose.');

        $ahead = $this->lookAhead($session, $board, $seat, $profile, $alternatives);
        $decidedBy = $ahead['by'] ?? $policy->name();
        $outcome = $this->playCard->chooseLocation($board, $seat, $ahead['id'] ?? $policy->choose($view));

        // <a id="ne-pas-drainer-ici"></a>
        // **321 — AUCUN drain de déclenchements ici, et c'est la règle qui l'interdit** : « *A
        // cleanup cannot occur during a Resolution* », or celle-ci n'est pas finie — l'item est
        // encore sur la Chain, arrêté au rang du `move`. La 455 fait bien crier le Move
        // (`GameEvent::MoveCompleted`) et rend un Cleanup Outstanding, mais c'est le pas de moteur
        // qui SUIT la reprise qui les videra.
        //
        // **Le drainer ici est un GEL, mesuré** : `detect()` pose les capacités déclenchées sur la
        // Chain, donc **au-dessus** de l'item suspendu. `topChainItem()` cesse alors de désigner
        // celui que la suspension nomme, la reprise résout le mauvais item, et la 451.1 se repose
        // au rang 0 du premier — indéfiniment. Une partie `Kennen Miracle Yt / Zed Look At The
        // Moves` y a bouclé sur 3 732 résolutions d'un seul `Ride the Wind`, la case alternant
        // `base` et `battlefield:0` (task-73 T3).
        //
        // **Ce n'est PAS l'écart de la défausse** (`chooseDiscard()` `#jeter-la-mauvaise`) : la
        // 423.1.b crie sans rien rendre Outstanding, donc rien n'y est posé sur la Chain.
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: [...$outcome->detail, ...($ahead['scores'] ?? [])],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * **383.3.a.3 — un siège CPU décide s'il paie un coût demandé EN RÉSOLUTION.**
     *
     * <a id="le-meme-aveu-a-un-autre-moment"></a>
     * ## `declines_optional_costs` répond ici AUSSI, et c'est le même aveu sous le même nom
     *
     * La question est la même — « veux-tu payer celui-ci ? » (383.3.a) — à un autre moment
     * (383.3.a.3), donc lui donner une seconde politique aurait produit deux noms dans
     * `session_decisions.decided_by` pour un seul comportement, et une mesure qui les compterait
     * séparément aurait cru voir deux stratégies. Ce qui change entre les deux moments est ce que
     * décliner PRODUIT, et c'est le moteur qui le porte, pas la politique
     * ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#pourquoi-pas-optionalcost`).
     *
     * **`covered` est lu avant d'appeler la politique**, comme pour la 383.3.a : quand rien ne peut
     * payer, décliner est la seule sortie offerte et il n'y a **pas de décision à prendre** — ce que
     * `alternatives` dit après coup, l'offre ne portant alors qu'une entrée.
     *
     * **Ce que ça coûte reste MESURABLE** : l'offre porte les deux réponses quand le coût est
     * payable, donc le journal distingue « il n'avait pas de quoi payer » de « il a choisi de ne
     * pas payer » — la stance de `DeclinesOptionalCostsPolicy` `#ce-quil-coute`.
     */
    private function decideResolutionCost(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $policy = $profile->optionalCost;
        $alternatives = $this->playCard->pendingResolutionCosts($board);
        $detail = $this->playCard->pendingResolutionCostDetail($board)
            ?? throw new \LogicException('Rule 383.3.a.3: a cost step was entered with nothing to decide.');

        // task-151 — un « *for each … you may* » demande pour un MEMBRE, et ses identifiants portent
        // son instance (`RiftboundResolutionCost` `#un-membre-a-la-fois`) ; partout ailleurs, la source.
        $instanceId = $detail['memberInstanceId'] ?? $detail['sourceInstanceId'];
        $acceptId = RiftboundResolutionCost::acceptActionId($instanceId);
        $offered = false;
        foreach ($alternatives as $alternative) {
            $offered = $offered || $alternative['id'] === $acceptId;
        }

        // 383.3.a.3 — deux formes, une question : un coût à peser, ou un « *you may* » NU dont le
        // `cost` est ABSENT (task-83). La politique répond aux deux, sous le même nom.
        $cost = $this->playCard->resolutionCostOf($board);
        $accepts = $cost === null ? $policy->performs() : $policy->pays($cost);
        $decidedBy = $policy->name();

        // <a id="une-pioche-optionnelle"></a>
        // 383.3.a.3 / 414.4.b (task-232, ⚖️ n°2 en C précisé, ADR 0158) — un « *you may draw N* » NU : accepter, sauf
        // si la pioche ferait un Burn Out (`DrawsUnlessItBurnsOutPolicy` `#le-premier-cas-de-ladr-0158`). Le DÉFAUT de
        // tout profil, avant l'aveu du coût optionnel ; un profil qui regarde plus loin le remplace plus bas.
        $draw = $cost === null ? $this->playCard->optionalDrawOf($board) : null;

        if ($draw !== null) {
            $drawing = new DrawsUnlessItBurnsOutPolicy();
            $accepts = $drawing->draws($draw);
            $decidedBy = $drawing->name();
        }

        $actionId = $offered && $accepts
            ? $acceptId
            : RiftboundResolutionCost::declineActionId($instanceId);

        // <a id="payer-tout-ce-quil-peut"></a>
        // 204.3.a (task-158, ⚖️ n°1 en A) — « *Pay any amount of [A]* » : le siège CPU paie le
        // PLUS GRAND X offert. C'est un AVEU et non une stratégie (ADR 0065) : aucun plan ne dit
        // encore combien garder, donc le journal nomme ce qui a répondu.
        $largest = null;
        foreach ($alternatives as $alternative) {
            $amount = RiftboundResolutionCost::amountOf($alternative['id']);
            $largest = $amount !== null && ($largest === null || $amount > $largest[0]) ? [$amount, $alternative['id']] : $largest;
        }

        if ($largest !== null) {
            $actionId = $largest[1];
            $decidedBy = self::PAYS_ALL_IT_CAN;
        }

        // task-176 — un profil qui regarde plus loin remplace les deux aveux ci-dessus.
        $ahead = $this->lookAhead($session, $board, $seat, $profile, $alternatives);
        $actionId = $ahead['id'] ?? $actionId;
        $decidedBy = $ahead['by'] ?? $decidedBy;

        $outcome = $this->playCard->decideResolutionCost($board, $seat, $actionId);

        // 321 — AUCUN drain ici, la stance de `chooseLocation()` `#ne-pas-drainer-ici` : la
        // résolution n'est pas finie, l'item est encore sur la Chain, et poser des déclenchements
        // au-dessus ferait résoudre le mauvais item à la reprise.
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: [...$outcome->detail, ...($ahead['scores'] ?? [])],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Choice->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $outcome->detail,
        );
    }

    /**
     * **383.3.d — un siège CPU ordonne ses déclenchements simultanés**, et les place.
     *
     * <a id="l-ordre-est-une-decision"></a>
     * ## Une ligne de journal, et pas un pas de moteur
     *
     * C'est la différence avec les pas de `performEngineStep()` : personne ne *choisit* de
     * channeler une rune, alors qu'ici la 383.3.d dit « *the player … **selects** the order* ». La
     * décision est donc consignée avec ses `alternatives` — les autres ordres offerts —, ce qui est
     * ce qui rend l'aveu **mesurable** : « il n'avait pas le choix » et « il a pris le premier » se
     * distinguent après coup, exactement ce que la task-12 avait donné à `pass_always`.
     *
     * **Aucun `scores` n'est écrit**, et c'est la seule des huit politiques dont on puisse le dire
     * par construction : un ordre ne désigne aucun objet, donc `ActionFeature` n'a rien à y lire
     * (`OfferedOrder`). La clef est **absente** plutôt que `{}`, la stance de
     * `.agent/database.md` — un tableau vide se lirait « on a évalué et tout valait zéro ».
     *
     * **Le placement peut en poser PLUSIEURS d'un coup**, et il n'y a pas de boucle ici pour ça :
     * `resume()` réordonne la tête, la place, puis continue tant que ce qui reste n'appelle aucune
     * question — donc le siège suivant est interrogé au pas d'après, ce que la 383.3.d.1 demande.
     */
    private function orderTriggers(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $offers = $this->orderActions->forBatch($board->pendingTriggers());
        $view = new OrderTriggersView($seat, array_map(
            static fn (array $offer): OfferedOrder => new OfferedOrder(
                $offer['id'],
                $offer['ranks'],
                $offer['rule'],
            ),
            $offers,
        ));

        $actionId = $profile->orderTriggers->choose($view);
        $triggered = $this->triggers->resume($board, $this->orderActions->ranksFor($actionId, $offers));

        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::OrderTriggers->value,
            rule: (string) AwaitingKind::OrderTriggers->rule(),
            actionId: $actionId,
            decidedBy: $profile->orderTriggers->name(),
            alternatives: $offers,
            detail: ['triggered' => $triggered],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $actionId,
            kind: AwaitingKind::OrderTriggers->value,
            rule: (string) AwaitingKind::OrderTriggers->rule(),
            seatIndex: $seat,
            decidedBy: $profile->orderTriggers->name(),
            detail: ['triggered' => $triggered],
        );
    }

    /**
     * Le siège s'il doit décider **sans qu'on le lui demande**, `null` si c'est à un humain de
     * répondre — ou si le siège n'existe pas, ce qui laisse la partie en attente plutôt que de la
     * faire décider par personne.
     */
    private function cpuSeat(GameSession $session, int $index): ?GameSessionSeat
    {
        $seat = $session->getSeat($index);

        return $seat === null || $seat->isHuman() ? null : $seat;
    }

    private function mulligan(
        GameSession $session,
        Boardgame $board,
        int $seat,
        GameSessionSeat $seatRow,
        ?DeclaredPlay $declared,
    ): AdvancedStep {
        $step = $this->cpuMulligan->decide(
            $board,
            $seat,
            $this->profileOf($board, $seat, $seatRow, $declared),
            // La 117 est la seule décision qui exige une liste : voir `#ne-peut-pas-decider`.
            $this->deckOf($seat, $seatRow),
        );
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            actionId: $step->actionId,
            decidedBy: $step->decidedBy,
            // Les alternatives de la main d'**avant** — `CpuMulliganStep` `#alternatives` dit
            // pourquoi elles sont énumérées là où cette main est encore intacte.
            alternatives: $step->alternatives,
            detail: $step->detail(),
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $step->actionId,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            seatIndex: $seat,
            decidedBy: $step->decidedBy,
            detail: $step->detail(),
        );
    }

    /**
     * Une tâche que les règles imposent — **aucune ligne de journal**.
     *
     * `decidedBy` reste nul, et c'est ce qui permet à un appelant de distinguer les deux natures de
     * pas sans connaître le vocabulaire de Riftbound : personne n'a répondu, parce qu'il n'y avait
     * rien à quoi répondre.
     */
    private function task(GameSession $session, Boardgame $board, TurnTaskId $task): AdvancedStep
    {
        $outcome = $this->engine->perform($board, $task);
        // **Après le travail de la tâche, avant son snapshot** (`RiftboundTriggerDetector`
        // `#quand`). Le Scoring Step est celui qui compte : c'est là que la 471.2 émet ses `held`,
        // et c'est le seul fait de ce moteur qui se produise tout seul, chaque tour, sans que
        // personne joue quoi que ce soit.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: self::TASK_KIND,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            detail: [
                // La phase où la tâche a eu lieu, et non celle où la partie se trouve maintenant :
                // « la Draw Phase a pioché Yasuo » plutôt que « la Main Phase a pioché Yasuo ».
                'phase' => $outcome->phase->value,
                'step' => $outcome->step?->value,
                ...$outcome->detail,
                // Narration, jamais une action rejouable : personne n'a décidé ce départ (§50).
                ...($triggered === [] ? [] : ['triggered' => $triggered]),
            ],
            endsTurn: $outcome->endsTurn,
        );
    }

    /**
     * **411.1 — la Main Phase d'un siège CPU**, et la 305 quand sa politique n'en veut plus.
     *
     * <a id="passe"></a>
     * ## `decided_by` a cessé de mentir deux fois, à deux tranches d'écart
     *
     * | Ce qui est écrit | Quand c'est vrai |
     * |---|---|
     * | `only_legal_action` | la phase n'offrait **qu'une** action — personne n'a rien décidé |
     * | le nom de la politique | elle en avait plusieurs, et la politique a choisi (y compris de passer) |
     *
     * La première ligne est celle de la task-03 : `only_legal_action` disait quelque chose de vrai
     * tant que passer était tout ce qu'une Main Phase offrait, et la 353 l'avait rendu faux — d'où
     * la condition qui la borne au cas où elle reste exacte. La seconde ligne est celle de la
     * task-07, et elle remplace `never_plays_a_card`, le nom d'aveu qui occupait cette place.
     *
     * **Ce nom-là a disparu et n'a pas de site restant**, ce qui est le critère : il avouait « la
     * machine ne joue jamais de carte », or elle en joue. Il aurait été faux de le garder pour les
     * tours où elle passe faute de carte jouable — passer *après avoir regardé* est une décision,
     * et c'est bien la politique qui l'a prise. Ce que le journal distingue désormais est « il n'y
     * avait rien d'autre » de « il a choisi », ce qu'un aveu global confondait.
     *
     * <a id="un-pas-par-action"></a>
     * **Un pas par action, et la phase se rouvre.** 316.5 ne donne aucune structure à la Main Phase :
     * la politique est rappelée après chaque action, donc elle prend tout ce qu'on lui offre avant
     * de passer. C'est aussi ce qui rend la découpe de la task-02 respectée sans effort — chaque
     * action est un pas, chaque pas son snapshot, et une fenêtre qui s'ouvre au milieu (445, ou le
     * Combat qu'un Move stage) est simplement le pas suivant.
     */
    private function mainPhase(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $offer = $this->seatOffer->of($board, $seat);
        $alternatives = $this->seatOffer->legalActions($offer);

        // Le plateau n'entre dans la vue que si la politique NOTE (`#scores-au-journal`) — ou si c'est la chaîne,
        // dont les options portent les `ActionFeature` de l'étage 4 (`#la-chaine`).
        $notes = $profile->mainPhase instanceof ScoringPolicy || $profile->mainPhase instanceof ChainMainPhasePolicy;
        $view = $this->discretionaryAction->view($seat, $offer, $notes ? $board : null);

        $chained = count($alternatives) === 1 ? null : $this->chained($session, $view, $profile);
        $chosen = $chained === null ? self::answering($profile)->choose($view) : $chained->chosen;

        // task-176 — les FORMES d'un même jeu (356.2.b : nue, `[Accelerate]`, `[Repeat]`, un coût écrit
        // par la carte, et chaque Location) sont des actions distinctes, notées sur l'état qu'elles
        // laissent quand le profil regarde plus loin ; la carte, elle, reste celle de la politique.
        $ahead = $chosen === null
            ? null
            : $this->lookAhead($session, $board, $seat, $profile, self::formsOf($alternatives, $chosen));
        $chosen = $ahead['id'] ?? $chosen;
        // 356.4.a (task-219) — la forme remisée du même geste, quand l'offre en porte une : un aveu nommé
        // ({@see TakesOfferedDiscount} `#aveu`), que le journal dit. Jamais sous la chaîne : sa trace nomme l'action
        // qu'elle a retenue, et en jouer une autre ferait mentir `detail.chain` (`#la-chaine`).
        $discounted = $chosen === null || $ahead !== null || $chained !== null
            ? null
            : TakesOfferedDiscount::formOf($view, $chosen);
        $chosen = $discounted ?? $chosen;
        $read = $chained->detail ?? self::fallbackDetail($profile);

        // 357.1.a / 445.2.c (`RiftboundDiscretionaryAction` `#tape-puis-pose`) — quand le Rune
        // Pool ne couvre pas encore la carte retenue, le pas de ce siège est le **tap** que la
        // politique de paiement nomme, et non la carte. Sous `deck_plan` le pas suivant rechoisit ;
        // sous `chain:` la décision engagée se lit dans le journal (3.7.1, `ChainMainPhaseArbiter`
        // `#decision-engagee`).
        $tap = $chosen === null
            ? null
            : $this->discretionaryAction->tapBefore($offer, $chosen, $profile->payment);

        if ($tap !== null) {
            return $this->discretionaryStep(
                $session,
                $board,
                $seat,
                $this->discretionaryAction->perform($board, $seat, $tap, $offer),
                $profile->payment->name(),
                $this->discretionaryAction->tapsAmong($alternatives),
                // Ce que le tap PAIE, sans quoi le journal montrerait une rune épuisée sans dire
                // pourquoi — et « il a tapé » et « il a tapé pour poser ceci » ne se lisent pas
                // pareil dans une mesure. Sous la chaîne, ce qu'elle a lu pour le retenir.
                [...$read, 'paysFor' => $chosen],
            );
        }

        $decidedBy = count($alternatives) === 1
            ? RiftboundTurnActions::FORCED
            : ($chained->decidedBy ?? $ahead['by'] ?? self::answering($profile)->name()
                . ($discounted === null ? '' : '+' . TakesOfferedDiscount::NAME));

        // `null` veut dire « finir la phase » et jamais « rien à faire » : la politique le distingue
        // à dessein (`MainPhasePolicy::choose()` `#null`), et c'est ici que la 305 reprend son nom.
        $outcome = $chosen === null
            ? $this->engine->pass($board, $seat)
            : $this->discretionaryAction->perform($board, $seat, $chosen, $offer);

        return $this->discretionaryStep(
            $session,
            $board,
            $seat,
            $outcome,
            $decidedBy,
            $alternatives,
            [...$read, ...($ahead['scores'] ?? $this->scoresOf($profile->mainPhase, $view->candidates()))],
        );
    }

    /**
     * <a id="la-chaine"></a>
     * **E3/3.7 — la Main Phase d'un siège `chain:{profil}`**, ou `null` pour tout autre profil.
     *
     * L'arbitre ({@see ChainMainPhaseArbiter}) construit la vue sur le snapshot que cette avance vient de lire, la
     * politique décide, et le journal reçoit `detail.chain` et `detail.versions` — sous la chaîne SEULEMENT (⚖️
     * E3-10) : une partie `deck_plan` n'en porte aucune clef. `null` aussi quand cette avance n'a pas d'arbitre (la
     * copie d'un pas) : le siège y joue son repli nommé ({@see self::answering()}).
     */
    private function chained(GameSession $session, MainPhaseView $view, ResolvedSeatProfile $profile): ?ChainTurn
    {
        $policy = $profile->mainPhase;
        if (!$policy instanceof ChainMainPhasePolicy || $profile->chain === null || $this->chainArbiter === null) {
            return null;
        }
        $snapshot = $this->writer->latest($session)
            ?? throw new \LogicException('A Main Phase is decided on a written state: the session has none.');
        $arbiter = ($this->chainArbiter)();
        \assert($arbiter instanceof ChainMainPhaseArbiter);

        return $arbiter->decide($session, $snapshot, $view, $policy, $profile->chain);
    }

    /**
     * La politique qui répond quand la chaîne ne décide pas elle-même : le repli nommé d'un siège `chain:` (une seule
     * action offerte, ou une avance sans arbitre), la Main Phase du profil sinon.
     */
    private static function answering(ResolvedSeatProfile $profile): MainPhasePolicy
    {
        return $profile->mainPhase instanceof ChainMainPhasePolicy && $profile->chain !== null
            ? $profile->chain->fallback
            : $profile->mainPhase;
    }

    /**
     * `#la-chaine` — le repli d'un siège `chain:` décidé à la RÉSOLUTION (un deck sans Playbook v2 ou sans index) :
     * sa raison, et rien d'autre — aucune vue n'a été construite, donc ni `chain` ni `versions`.
     *
     * @return array<string, string>
     */
    private static function fallbackDetail(ResolvedSeatProfile $profile): array
    {
        return $profile->mainPhase instanceof ChainFallbackMainPhasePolicy
            ? ['chain_fallback' => $profile->mainPhase->reason()]
            : [];
    }

    /**
     * <a id="regarder-un-pas-plus-loin"></a>
     * **task-176 — la réponse d'un profil qui regarde un pas plus loin**, ou `null` pour tout autre
     * profil, et quand moins de deux réponses restent à comparer.
     *
     * Chaque réponse offerte est jouée sur une copie ({@see RiftboundLookahead} `#le-meme-pas`), et la
     * politique du profil ({@see BestAfterStatePolicy}) garde celle dont l'état score le mieux. Le
     * journal porte son nom et `detail.scores`, une entrée par réponse — « s'arrêter » compris.
     *
     * @param list<array<string, mixed>> $alternatives
     *
     * @return array{id: string, by: string, scores: array{scores: array<string, array{score: float, decisive: ?string}>}}|null
     */
    private function lookAhead(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
        array $alternatives,
    ): ?array {
        $policy = $profile->lookahead;
        if ($policy === null || $this->lookahead === null) {
            return null;
        }

        $ids = [];
        foreach ($alternatives as $alternative) {
            // 144.3 (task-232) — un Move SIMULTANÉ n'est jamais joué par un siège CPU, même en regardant plus loin
            // (`MainPhaseActionKind::MoveGroup` `#le-cpu-ne-le-choisit-pas`, ADR 0065) : il reste une alternative du
            // journal, jamais une copie jouée.
            if (is_string($alternative['id'] ?? null) && RiftboundTurnActions::parseSimultaneousMove($alternative['id']) === null) {
                $ids[] = $alternative['id'];
            }
        }

        $view = $this->lookahead->view($session, $board, $seat, $ids);

        return $view === null
            ? null
            : ['id' => $policy->choose($view), 'by' => $policy->name(), 'scores' => [
                'scores' => $policy->explain($view->candidates),
            ]];
    }

    /**
     * Les `play:` offerts pour la MÊME instance que `$chosen` — ses formes (356.2.b) et ses Locations ;
     * vide si `$chosen` n'est pas un jeu.
     *
     * @param list<array<string, mixed>> $alternatives
     *
     * @return list<array<string, mixed>>
     */
    private static function formsOf(array $alternatives, string $chosen): array
    {
        $instance = null;
        foreach ($alternatives as $alternative) {
            if (($alternative['id'] ?? null) === $chosen && RiftboundTurnActions::parsePlay($chosen) !== null) {
                $instance = $alternative['instanceId'] ?? null;
            }
        }

        if (!is_string($instance)) {
            return [];
        }

        return array_values(array_filter(
            $alternatives,
            static fn (array $alternative): bool => ($alternative['instanceId'] ?? null) === $instance
                && is_string($alternative['id'] ?? null)
                && RiftboundTurnActions::parsePlay($alternative['id']) !== null,
        ));
    }

    /**
     * <a id="scores-au-journal"></a>
     * **⚖️ n°2 (Raulnet, 2026-08-25) — les scores de chaque alternative entrent dans
     * `session_decisions.detail`.**
     *
     * `.agent/ai.md` les promet depuis le premier jour (« *toutes les alternatives évaluées et leur
     * score* », « *quel modificateur a été déterminant* ») et `.agent/database.md` écrivait qu'elles
     * n'avaient « *pas de producteur* ». Elles en ont un, et il est ici — un seul site, pour les
     * trois genres notés.
     *
     * **La clef est ABSENTE quand la politique ne note pas**, jamais un tableau vide : un `scores: {}`
     * se lirait « on a évalué et tout valait zéro », ce qui est une réponse, et une réponse fausse.
     * C'est la stance du `detail` de la 423.1.a et du `paidWith` de la 357.2, appliquée une fois de
     * plus (`.agent/routing.md`).
     *
     * **Ce sont les MÊMES candidates que celles tendues à `choose()`**, donc le score consigné est
     * celui qui a décidé — {@see ScoringPolicy} `#pourquoi-pas-un-etat` dit pourquoi la politique ne
     * les mémorise pas, et pourquoi c'est l'appelant qui les repasse.
     *
     * @param list<\App\Plugin\Riftbound\Game\Decision\Scoring\ScoredCandidate> $candidates
     *
     * @return array<string, mixed>
     */
    private function scoresOf(NamedPolicy $policy, array $candidates): array
    {
        return $policy instanceof ScoringPolicy ? ['scores' => $policy->explain($candidates)] : [];
    }

    /**
     * **383.3.a — un siège CPU répond au « *you may* » d'une capacité déclenchée** (task-52).
     *
     * <a id="avant-les-runes"></a>
     * ## Pourquoi cette branche passe AVANT le paiement et pas après
     *
     * C'est l'ordre du Process of Play : la 383.3.a fait décider *pendant la finalisation*, et il
     * n'y a de coût à couvrir qu'une fois la réponse donnée. Taper d'abord épuiserait une rune pour
     * un coût que le pas suivant peut décliner — exactement le « tap pour rien » que
     * `FirstPlayThenFirstMovePolicy` `#sans-add` refuse déjà en Main Phase.
     *
     * <a id="le-nom-est-le-meme-des-deux-cotes"></a>
     * ## `decided_by` porte la politique dans les DEUX cas, et c'est un choix
     *
     * Quand le pool couvre, la question a deux réponses et la politique tranche. Quand il ne couvre
     * pas, `pay` n'est pas offert ({@see PendingOptionalCost} `#couvert-nest-pas-paye`) — mais les
     * **taps** de la 445.2.c le sont, donc ce n'est pas {@see RiftboundTurnActions::FORCED} : il
     * restait un geste à faire, celui de préparer une rune, et ce siège ne le fait pas **parce que
     * sa politique ne paie jamais**. Y écrire `only_legal_action` affirmerait qu'aucun choix
     * n'existait, ce qui serait faux ; y écrire le nom de la politique dit ce qui a réellement
     * répondu, et `alternatives` porte les taps qu'elle a déclinés — la distinction que la task-12
     * a donnée à `pass_always`.
     *
     * <a id="et-il-leve-aussi"></a>
     * **Et il LÈVE si l'action composée n'est pas offerte** : `assertLegalPayment()` interroge la
     * même liste que `POST /action`, donc une divergence entre ce que la politique répond et ce que
     * l'offre énumère se voit ici plutôt qu'à l'écran.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, pending?: ChainItem|null, optionalCost?: PendingOptionalCost|null} $offer
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     */
    private function answerOptionalCost(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
        array $offer,
        array $base,
        PendingOptionalCost $optionalCost,
    ): AdvancedStep {
        $pays = $optionalCost->covered && $profile->optionalCost->pays($optionalCost->cost);

        $payId = RiftboundTurnActions::payBaseCostActionId($optionalCost->item->sourceInstanceId());
        $declineId = RiftboundTurnActions::declineBaseCostActionId($optionalCost->item->sourceInstanceId());
        // task-176 — seulement quand le pool couvre : sinon décliner est la seule réponse offerte.
        $ahead = $optionalCost->covered
            ? $this->lookAhead($session, $board, $seat, $profile, [['id' => $payId], ['id' => $declineId]])
            : null;
        $actionId = $ahead['id'] ?? ($pays ? $payId : $declineId);
        $decidedBy = $ahead['by'] ?? $profile->optionalCost->name();

        $this->seatOffer->assertLegalPayment($actionId, $offer);

        $outcome = $this->paymentAction->perform($board, $seat, $actionId, $base);

        // Le drain habituel — et il compte ici plus qu'ailleurs : décliner RETIRE la capacité de la
        // Chain (383.3.a.2), et payer la finalise, donc les deux issues peuvent faire repartir un
        // Cleanup dont les cris ne doivent pas mourir avec le pas.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $detail = [
            ...$outcome->detail,
            ...($ahead['scores'] ?? []),
            ...($triggered === [] ? [] : ['triggered' => $triggered]),
        ];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Pay->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $this->seatOffer->paymentActions($offer),
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Pay->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $detail,
        );
    }

    /**
     * **445.2.c — un siège CPU achève le paiement d'un item Pending**, par le geste d'un humain.
     *
     * <a id="il-tape-apres-aussi"></a>
     * ## L'invariant que cette branche remplace, et pourquoi il a cessé d'être vrai
     *
     * Ce `match` levait ici depuis la sous-tranche 5.1.1, sous un motif qui était **mesuré** :
     * « *un siège CPU tape ses runes AVANT de poser sa carte, donc le pool couvre au `play:` et il
     * ne laisse aucun item Pending derrière lui* » — 553 lignes `kind: pay` tombées à zéro
     * (`.agent/mesures.md#duree-cpu-16`). C'était exact tant que le Total Cost se lisait à
     * l'annonce.
     *
     * **La 356.2.a.2 le rend faux, et pas par un défaut de la politique** : le surcoût de
     * `[Deflect]` dépend d'une cible choisie à l'étape **2** du Process of Play (355), alors que le
     * Total Cost est l'étape 3 et le paiement l'étape 4. Un siège qui tape avant d'annoncer ne peut
     * donc pas le connaître — pas « ne le calcule pas », **ne peut pas** : la cible n'existe pas
     * encore. Prépayer le pire cas aurait fait taper des runes pour rien
     * (`FirstPlayThenFirstMovePolicy` `#sans-add`), et restreindre l'offre de cibles au pool aurait
     * retiré à un HUMAIN une cible que la 445.2.c lui laisse payer (`DeflectBudget` `#pourquoi`).
     *
     * Reste ce que la règle décrit : « *Players may activate abilities that Add resources … **at
     * any time that they are instructed to Pay resources*** ». C'est le chemin que la 5.1.2 a
     * ouvert pour un humain, et le siège CPU l'emprunte **tel quel** — même politique
     * (`most_runes_ready`), même énumération (`paymentActions()`), même exécuteur.
     *
     * <a id="une-rune-par-pas"></a>
     * ## Une rune par pas, et rien n'est mémorisé
     *
     * La stance de `RiftboundDiscretionaryAction` `#un-tap-a-la-fois`, à un moment près : chaque
     * avance re-solve le reste dû, la politique rechoisit, et le pas est la **première source** de
     * l'option retenue. Le pool grossit d'un tap au suivant jusqu'à ce que
     * `RiftboundPlayCardAction` finisse la pose — donc la suite est finie, `PaymentSolver` ne
     * rendant que des options réellement payables par les sources restantes.
     *
     * <a id="et-il-leve-encore"></a>
     * **Et il LÈVE encore, sur ce qu'aucune règle n'explique** : une option vide dit « le pool
     * couvre », donc l'item n'aurait pas dû rester Pending ; une liste vide dit qu'aucune source ne
     * peut plus payer, ce que l'offre de cibles refuse d'énumérer (⚖️ n°2). Les deux sont du code
     * moteur qui a perdu le fil, pas un joueur qui hésite — et tomber dans la branche suivante
     * offrirait une passe de Priority que personne ne détient (312.1.b).
     */
    private function payPending(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ResolvedSeatProfile $profile,
    ): AdvancedStep {
        $offer = $this->seatOffer->of($board, $seat);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        // 383.3.a — la question passe AVANT les runes, et l'ordre est celui du Process of Play :
        // tant que le contrôleur n'a pas dit s'il paie, il n'y a pas de coût à couvrir. Taper
        // d'abord ferait épuiser une rune pour un coût que le pas suivant peut décliner.
        $optionalCost = $offer['optionalCost'] ?? null;
        if ($optionalCost !== null) {
            return $this->answerOptionalCost(
                $session,
                $board,
                $seat,
                $profile,
                $offer,
                $base,
                $optionalCost,
            );
        }

        $options = $this->playCard->pendingPaymentOptions($board, $seat, $base);
        $source = $options === [] ? null : ($profile->payment->choose($options)->sources[0] ?? null);

        if ($source === null) {
            throw new \LogicException(sprintf(
                'Rule 445: seat %d is a CPU seat and left a Pending Chain Item nothing can pay.',
                $seat,
            ));
        }

        $actionId = RiftboundTurnActions::actionId($source->mode->value, $source->instanceId);
        // L'appartenance, comme sur le chemin humain : c'est la MÊME liste que la projection sert
        // et que `POST /action` contrôle, donc une divergence se voit ici plutôt qu'à l'écran.
        $this->seatOffer->assertLegalPayment($actionId, $offer);

        $outcome = $this->paymentAction->perform($board, $seat, $actionId, $base);

        // Le drain habituel : un tap n'émet rien aujourd'hui, et un pas qui ne draine pas la file
        // laisse mourir en silence ce que son travail émettra un jour. Mais la pose que ce tap
        // ACHÈVE, elle, émet — `card_played` part quand `complete()` finit le Process of Play.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $detail = [
            ...$outcome->detail,
            ...($triggered === [] ? [] : ['triggered' => $triggered]),
        ];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Pay->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $profile->payment->name(),
            alternatives: $this->seatOffer->paymentActions($offer),
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Pay->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $profile->payment->name(),
            detail: $detail,
        );
    }

    /**
     * Le pas d'une action de Main Phase — **l'unique écrivain des deux branches ci-dessus**.
     *
     * <a id="un-tap-au-journal"></a>
     * ## Taper une rune et poser une carte s'écrivent pareil, et c'est le point
     *
     * Les deux sont des actions discrétionnaires de la même phase (411.1), prises par le même siège,
     * exécutées par le même service et consignées dans la même table. Ce qui les distingue tient en
     * deux champs — la politique qui a répondu (`decided_by`) et ce parmi quoi elle a choisi — et
     * les faire passer par deux écrivains aurait fini par leur donner deux formes de journal pour
     * un même genre d'attente.
     *
     * Ce que le journal dit d'un tap, et qu'il ne pouvait pas dire avant la sous-tranche 5.1.1 :
     *
     * | Champ | Un tap | Une carte posée |
     * |---|---|---|
     * | `kind` | `discretionary` (411.1) | `discretionary` |
     * | `rule` | 430.2 (épuiser) ou 164.2.b (recycler) | 353 puis 359.2.c |
     * | `decided_by` | `most_runes_ready` — c'est elle qui a nommé la rune | `first_play_then_first_move` |
     * | `alternatives` | les autres `add:` offerts | toute la Main Phase |
     * | `detail.paysFor` | l'action de jeu pour laquelle on tape | absent |
     *
     * **`rule` est celle du geste et non celle du paiement**, et c'est délibéré : `RiftboundAddAbilityAction`
     * écrit déjà `430.2` pour un épuisement — parce qu'un Gear l'épuise aussi (`AddAbilities`), là
     * où la 164.2.a ne parle que des runes — et un tap de machine doit porter le **même** mot qu'un
     * tap de joueur. `PaymentMode` le demande depuis la task-03 : « *un journal de partie n'ait pas
     * deux mots pour le même geste selon qu'il a été fait à la main ou en payant une carte* ».
     *
     * @param list<array<string, mixed>> $alternatives
     * @param array<string, mixed>       $extra        ce que ce pas ajoute au détail du journal
     */
    private function discretionaryStep(
        GameSession $session,
        Boardgame $board,
        int $seat,
        TurnTaskOutcome $outcome,
        string $decidedBy,
        array $alternatives,
        array $extra = [],
    ): AdvancedStep {
        // **Après l'action, avant le snapshot** (`RiftboundTriggerDetector` `#quand`) — même raison
        // que sur le chemin humain : jouer une carte émet `card_played`, et la file d'événements ne
        // survit pas à un snapshot.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $detail = [
            'phase' => $outcome->phase->value,
            'step' => $outcome->step?->value,
            ...$outcome->detail,
            ...$extra,
            ...($triggered === [] ? [] : ['triggered' => $triggered]),
        ];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $detail,
        );
    }
}
