<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Action\Burn;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\Disempower;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\Empower;
use App\Plugin\Riftbound\Game\Action\ExpireTurn;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\LeaveChain;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\PlaceInZone;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\Recall;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Combat\CombatTaskId;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayDestinations;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Tests\Plugin\Riftbound\Game\Effect\DeclaredAffectedObjects;

/**
 * Runs a `GameScenario` the way the simulator does — **`RiftboundGameSetup` and the turn engine,
 * no database, no session, no snapshot**. It is the one-shot 110 → 117 path, continued past rule
 * 118 by walking the turn.
 *
 * <a id="why-writable"></a>
 * **Why this test is writable at all: `Boardgame::randomizerFor()`.** Randomness here is per
 * *named operation* rather than one stream consumed in order, so a scenario never has to account
 * for how much of it a step used. Shuffling one player's deck cannot shift the other's, a
 * two-card Mulligan (417.5) cannot shift the Channel Phase that follows it, and adding a step to
 * a future slice cannot re-deal the steps before it. Under a single stream, every scenario in
 * this family would have to be rewritten each time the engine consumed one more random number,
 * and the family would have been abandoned instead.
 *
 * **A run ends at the first question the scenario does not answer.** The engine performs every
 * Outstanding Task by itself — nobody decides those (`docs/getdesign.md` §12.12) — and stops when
 * `awaitedSeat()` names a seat for which no intent remains. A scenario's intent list is therefore
 * its own boundary: one `pass` covers the first turn and the forced part of the second, because
 * that is exactly how far the rules get without asking again.
 */
final class GameScenarioRunner
{
    /**
     * A turn is eight positions and asks for one decision, so anything past this is a position
     * that never advances rather than a long game. Failing loudly beats a test suite that hangs.
     */
    private const MAX_STEPS = 300;

    private const MATCH_ID = 'm-scenario';

    /** Rule 353 — the intent that plays a card, as a scenario spells it. */
    private const PLAY = 'play';

    /**
     * **420.1.a — the zone a `play` intent takes its card FROM**, declared and never guessed.
     *
     * <a id="origine-declaree"></a>
     * `play()` takes `hand->cards()[0]`, which was the only origin this engine had. Rule 420.1.a
     * gives it a second one — the Chosen Champion, played straight out of the Champion Zone
     * (108.3.d) — and a scenario says which one it means: absent is the hand, `champion_zone` is
     * the Champion Zone. Deriving it (« the hand is empty, so it must be the champion ») would make
     * a scenario silently play a different card the day a draw changes, which is exactly what this
     * family exists to catch.
     */
    private const FROM = 'from';

    /**
     * Rule 351.2 — the same intent for a **Spell**, which is a different game entirely.
     *
     * 337.2 makes a Unit resolve on finalization; a Spell lingers (359.3) and 359.3.c opens the
     * Reactions window. Two intents rather than one field on `play`, because what a scenario
     * declares is what it is about, and "this one opens a window" is the whole subject here.
     */
    private const PLAY_SPELL = 'spell';

    /**
     * Rule 354 alone — the card goes on the Chain and **stays Pending**, because nothing paid.
     *
     * <a id="pose"></a>
     * Two intents rather than a flag on `play`, for the reason `#kind` gives about the kind: what a
     * scenario declares is what it is about. `play` is « this card ends up somewhere » ; `pose` is
     * « this card is waiting for its cost » (445, 354.2), which is the only state in which the
     * withdrawal of 445.2.a has anything to undo. No rune is tapped here — that is the whole point.
     */
    private const POSE = 'pose';

    /**
     * Rules 445.2.a → 358.5 — the controller gives up on paying, and the play is **undone**.
     *
     * <a id="reprise"></a>
     * It names no card, and it is the one intent of this family that should not: 337.1 says *the*
     * oldest Pending item, so there is exactly one thing a seat can withdraw. Declaring it would be
     * declaring a rule rather than a decision — the opposite of `#origine-declaree`, where two
     * origins really did exist and the scenario had to choose.
     */
    private const UNPLAY = 'unplay';

    /**
     * Rule 144 — le Standard Move, la seule Game Action de ce moteur qui ne touche pas la Chain.
     *
     * Un intent à part et pas un `play` avec une Location, parce que ce n'est pas le même geste :
     * la 353 fait *entrer* une carte, la 144 *déplace* un objet déjà là. Elle porte sa destination
     * dans `location`, seul intent de cette famille à en avoir une — la 144.4 en offre plusieurs
     * là où la 355.2 n'en offre qu'une.
     */
    private const MOVE = 'move';

    /**
     * **377 / 402.1** — activer une capacité de la source **nommée**, à son rang **déclaré**.
     *
     * <a id="activation-declaree"></a>
     * ## Trois choses déclarées, et chacune pour la raison de `#cout-declare`
     *
     * Elle nomme sa source (`instance`), le rang de sa capacité (`ability`) et son coût (`energy`),
     * là où `play` prend la première carte de la main. Les trois viennent du même endroit — le
     * **corpus**, que ce chemin ne lit pas :
     *
     * | Ce que le scénario déclare | Ce que la partie réelle lit | Règle |
     * |---|---|---|
     * | quelle source | l'offre, qui balaie le Board | 380 |
     * | quel rang | l'artefact, qui numérote les « : » | 377.1 |
     * | quel coût | l'artefact, avant le « : » | 404.1.a |
     *
     * **Ce qui reste honnête à éprouver est la STRUCTURE** : l'item posé sans qu'aucune carte ne
     * bouge (377.3.a.1), la fenêtre de la 407.4 qui s'ouvre comme celle d'un sort, et la résolution
     * qui ne met rien au Trash (407.5). Ce que ça ne peut pas éprouver est l'**offre** — quelles
     * capacités le corpus rend activables —, et cette moitié vit dans `GameSessionActivateTest`,
     * qui a une base de données.
     */
    private const ACTIVATE = 'activate';

    /**
     * Le Might que le scénario déclare (142.4.b) — la seule chose que ce chemin lise du corpus et
     * ne puisse pas lire, exactement comme un Total Cost (`#cout-declare`).
     *
     * Réassigné par `run()` et lu par les deux fabriques, parce que le Cleanup du moteur de tour et
     * celui du Process of Play doivent parler du même plateau.
     *
     * **C'est le RÉSOLVEUR qui est rangé ici depuis la task-23 (tranche 0)**, et la déclaration du
     * scénario n'est plus que sa source (`PrintedCharacteristics` `#couche-zero`). Le scénario
     * traverse donc le même `LayersResolver` que la partie réelle, ce qui est ce qui rend cette
     * famille utile le jour où une couche s'applique : un runner qui aurait gardé la map nue
     * n'aurait jamais vu un `[Assault 2]` ni un `+2 [M] this turn`.
     */
    private UnitMight $might;

    /**
     * **318-324 — le Cleanup, UNE instance pour tout le scénario** (sous-tranche 5.1.1 de la
     * task-19).
     *
     * Il est mémorisé parce que la garde de la 322.1 vit sur l'objet (`Cleanup::$running`) : deux
     * instances ne se verraient pas l'une l'autre, et un Cleanup rendu Outstanding *pendant* un
     * autre repartirait de zéro au lieu d'être absorbé. Le conteneur donne déjà un service partagé ;
     * ce champ est ce qui fait dire la même chose à ce chemin sans base de données.
     *
     * Remis à `null` par `run()` avec le Might, parce qu'ils décrivent le même plateau.
     */
    /**
     * Le lecteur des mots-clefs de permission (810), construit sur la **même**
     * `DeclaredCharacteristics` que le Might.
     *
     * <a id="une-seule-declaration"></a>
     * **Une seule source déclarée pour les deux lecteurs**, et c'est ce qui empêche un scénario de
     * déclarer un `[Ganking]` que le Move verrait et que rien d'autre ne verrait. C'est la raison
     * qui a fait de `DeclaredCharacteristics` un pluriel (`#pluriel`) : ce qu'un scénario déclare
     * est ce que la CARTE imprime, pas ce qu'un lecteur en fait.
     */
    private KeywordsResolver $keywords;

    /**
     * 054.1 / 363 — les passives qui retirent un droit. Un scénario n'en DÉCLARE aucune
     * ({@see DeclaredCharacteristics}), donc ce résolveur répond toujours « rien n'est interdit » —
     * il est monté quand même parce que `StandardMove` ne doit pas avoir deux constructeurs, l'un
     * pour la partie réelle et l'autre pour un plateau monté à la main.
     */
    private PermissionRestrictions $restrictions;

    /** 355.2.b / 144.4 (task-93) — les passives qui ACCORDENT un droit, lues du même décrivant. */
    private PermissionGrants $grants;

    /** 355.2.b (task-93) — les Locations qu'une passive rend valides. */
    private PlayPermissions $playPermissions;

    private ?Cleanup $cleanup = null;

    /**
     * **429.1.a.1** — la cible que le sort en cours **tuera** en résolvant, ou `null`.
     *
     * <a id="kill-declare"></a>
     * ## Une Kill Instruction déclarée, pour la raison qui fait déclarer un Total Cost
     *
     * Ce que résout un sort vient de son artefact CardAst, que ce chemin **ne peut pas lire**
     * (`#cout-declare`) : c'est pourquoi `resolveChain()` résout d'ordinaire avec un effet `null` et
     * n'éprouve que la *structure* d'une résolution. Un scénario qui veut voir un Kill actif doit
     * donc le déclarer, exactement comme il déclare un Might (142.4.b) et une Energy (356).
     *
     * **Ce que ça reste honnête d'éprouver** : la 429.2 (la carte va au Trash de son propriétaire,
     * directement, sans Move) et la 429.1.a.1.b (la mort est annoncée avant). **Ce que ça ne peut
     * pas éprouver** : le Deathknell qui l'entend — le détecteur lit le corpus, donc cette moitié
     * appartient à `GameSessionTargetTest`, qui a une base de données.
     *
     * Il est remis à `null` par `resolveChain()`, sans quoi un second sort du même scénario tuerait
     * une cible que personne ne lui a donnée.
     */
    private ?string $declaredKill = null;

    /**
     * **740.2.a / 359.3.e.14** — la cible d'un « *give a friendly unit +1 [M] this turn, then an
     * additional +1 [M] this turn if it is **alone*** », ou `null`.
     *
     * <a id="grant-declare"></a>
     * ## Le même aveu que `#kill-declare`, pour la première carte à CONDITION du corpus
     *
     * `En Garde` (ogn-046-298) est la seule carte que la task-35 fasse entrer, et ce chemin ne peut
     * pas lire son artefact (`#cout-declare`). L'effet est donc **reconstruit à la main**, dans la
     * forme exacte que `RiftboundEffectCompiler` produit — un `modifier` qui cible au rang 0, puis
     * un `conditional` dont le sujet ET la branche sont **liés** à ce rang (359.3.e.14).
     *
     * **Ce que ça reste honnête d'éprouver, et c'est ce qu'aucun test unitaire ne voit** : la
     * condition est évaluée **au rang**, pendant une vraie résolution, sur un plateau qu'un vrai
     * tour a construit — et les deux branches se lisent dans la Might finale, que le `LayersResolver`
     * recalcule à la lecture. **Ce que ça ne peut pas éprouver** : que l'artefact d'`En Garde` porte
     * bien cette forme, ce qui appartient à `RiftboundEffectCompilerTest`, qui a le corpus.
     *
     * Remis à `null` par `resolveChain()`, comme la Kill déclarée et pour la même raison.
     */
    private ?string $declaredGrant = null;

    public function run(GameScenario $scenario): ScenarioRun
    {
        [$deckOne, $deckTwo] = ($scenario->decks)();
        $printed = new DeclaredCharacteristics(
            $scenario->might,
            $scenario->keywords,
            $scenario->mightBonus,
            // 828 — aucun scénario ne déclare de Dependent Ability : le statut Empowered n'a pas de
            // geste sur ce chemin (827 est une capacité ACTIVÉE, et l'offre lit le corpus).
            [],
            $scenario->friendlyGrants,
        );
        $this->might = new LayersResolver($printed);
        $this->keywords = new KeywordsResolver($printed);
        $this->restrictions = new PermissionRestrictions($printed);
        $this->grants = new PermissionGrants($printed);
        $this->playPermissions = new PlayPermissions($printed, $this->grants, $this->restrictions);
        // Le Cleanup lit ce Might : le garder d'un scénario à l'autre le ferait juger sur le
        // plateau précédent.
        $this->cleanup = null;

        $game = $this->gameSetup()->setUp(
            self::MATCH_ID,
            $scenario->seed,
            $deckOne,
            $deckTwo,
            mulliganPolicies: ($scenario->mulligans)(),
        )->game;

        // Ce que le moteur ne sait pas encore produire, posé une fois avant la marche — voir
        // `GameScenario::$board`. Jamais un pas, jamais une décision.
        if ($scenario->board !== null) {
            ($scenario->board)($game);
        }

        return new ScenarioRun(
            $this->walk($game, $scenario->intents),
            $this->factsOf($game),
            json_encode($game, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @param list<array{seat: int, action: string}> $intents
     *
     * @return list<string>
     */
    private function walk(Boardgame $game, array $intents): array
    {
        $engine = $this->engine();
        $steps = [];

        while (true) {
            if (count($steps) >= self::MAX_STEPS) {
                throw new \RuntimeException(
                    sprintf('A scenario took %d steps without ever waiting on a seat.', self::MAX_STEPS),
                );
            }

            if ($game->isGameOver()) {
                break;
            }

            // Read before the step runs: 317.3 hands the turn over inside the Expiration Step, so
            // asking afterwards would file the last step of a turn under the next one.
            $turn = $game->turnNumber();

            // 339.1/340 — read BEFORE the turn's tasks, exactly as `RiftboundAdvanceSession` does
            // and for the same reason (336): while a Chain exists the FEPR process holds the floor
            // and `outstanding()` answers nothing. Without this the walk would stop dead at the end
            // of a Reactions window, with everyone passed and nobody left to ask.
            if ($this->chain()->readyToResolve($game)) {
                $steps[] = self::identify($turn, $this->resolveChain($game));

                continue;
            }

            // 335 — un Showdown ou un Combat gèle le tour, donc ses Steps passent avant les tâches
            // de la phase, exactement comme dans `RiftboundAdvanceSession::advance()`. Les deux
            // marches doivent lire dans le même ordre, sinon un scénario ne prouverait plus rien
            // d'une vraie partie.
            $combatTask = $this->combat()->outstanding($game);
            if ($combatTask !== null) {
                $steps[] = self::identify($turn, $this->combatStep($game, $combatTask));

                continue;
            }

            $task = $engine->outstanding($game);
            if ($task !== null) {
                $steps[] = self::identify($turn, $engine->perform($game, $task));

                continue;
            }

            $awaited = $engine->awaitedSeat($game);
            if ($awaited === null) {
                // Rule 118: nothing has begun. A scenario that named no Mulligan policy stops
                // here, with no steps at all, and that is the correct report rather than an error.
                break;
            }

            $intent = array_shift($intents);
            if ($intent === null) {
                break;
            }

            $steps[] = self::identify($turn, $this->decide($engine, $game, $intent));
        }

        return $steps;
    }

    /**
     * The decisions a turn offers, and the seam every later slice hooks into: ordering triggers or
     * choosing a target each add an arm here, and the `default` refuses loudly rather than letting
     * a scenario declare an intent nothing carries out.
     *
     * @param array{seat: int, action: string, energy?: int, kills?: string, from?: string, instance?: string, ability?: int, pays?: list<string>} $intent
     */
    private function decide(RiftboundTurnEngine $engine, Boardgame $game, array $intent): TurnTaskOutcome
    {
        return match ($intent['action']) {
            RiftboundTurnEngine::PASS => $engine->pass($game, $intent['seat']),
            self::PLAY => $this->play($game, $intent, ChainItemKind::Permanent),
            self::PLAY_SPELL => $this->play($game, $intent, ChainItemKind::Spell),
            self::POSE => $this->pose($game, $intent),
            self::UNPLAY => $this->withdraw($game, $intent),
            self::MOVE => $this->standardMove($game, $intent),
            self::ACTIVATE => $this->activate($game, $intent),
            // 338.1.b — the other half of the Reactions window, and the one that closes it.
            ChainProcess::PASS_PRIORITY => $this->passPriority($game, $intent['seat']),
            // 347.2 — la troisième passe du moteur, et la seule qui compte pour fermer un Showdown.
            RiftboundTurnActions::PASS_FOCUS => $this->passFocus($game, $intent['seat']),
            default => throw new \RuntimeException(sprintf(
                'No scenario intent carries out "%s"; a turn offers rules 305, 353, 144, 338.1, 347 and 445.2.a.',
                $intent['action'],
            )),
        };
    }

    /**
     * **144 / 455** — le Standard Move de l'unité **nommée** vers la Location déclarée.
     *
     * <a id="unite-nommee"></a>
     * **C'est le seul intent de cette famille qui nomme sa carte, et le seul qui le doive.** Les
     * autres prennent la première de la main (`play()` `#cout-declare`) parce que ce que le scénario
     * éprouve est le *processus* ; ici la carte fait partie du geste — la 144 donne le Standard Move
     * aux **Units** seules, et `StandardMove` ne peut pas vérifier ce type sans lire le corpus
     * (`StandardMove` `#pas-le-type`). Un chemin sans base de données doit donc dire quelle unité il
     * bouge, exactement comme il déclare un Might.
     *
     * **La première rédaction ne le nommait pas, et le scénario a fait marcher une rune sur un
     * battlefield** — sans erreur, sans refus, et avec un identifiant de pas qui le disait en toutes
     * lettres. C'est le genre de faute que seule cette famille attrape : le chemin de session est
     * protégé par `RiftboundMoveView`, qui lit le type ; celui-ci ne l'est par rien.
     *
     * L'identifiant produit est celui de la vraie action (`RiftboundTurnActions::moveActionId()`) et
     * non une orthographe locale, pour que la suite de pas d'un scénario reste comparable à celle
     * d'une partie.
     *
     * @param array{seat: int, action: string, unit?: string, location?: string} $intent
     */
    private function standardMove(Boardgame $game, array $intent): TurnTaskOutcome
    {
        $seat = $intent['seat'];
        $instanceId = $intent['unit'] ?? throw new \RuntimeException(
            'Rule 144: a move intent must name the Unit it moves (`unit`) — see `#unite-nommee`.',
        );
        $destination = PlayLocation::fromId($intent['location'] ?? PlayLocation::BASE);

        (new StandardMove($this->cleanup(), $this->keywords, $this->restrictions, $this->grants))->perform($game, $seat, $instanceId, $destination);

        return new TurnTaskOutcome(
            actionId: sprintf('%s:%s:%s', self::MOVE, $instanceId, $destination->id()),
            rule: '144',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /**
     * **465-468 — un Step de Combat**, que personne ne décide.
     *
     * Il rend l'identifiant du `CombatTaskId` tel quel, comme le fait `RiftboundAdvanceSession` :
     * la suite de pas d'un scénario doit rester comparable à celle d'une vraie partie.
     */
    private function combatStep(Boardgame $game, CombatTaskId $task): TurnTaskOutcome
    {
        $phase = $game->currentPhase();
        $step = $game->currentStep();
        $detail = $this->combat()->perform($game, $task);

        return new TurnTaskOutcome(
            actionId: $task->value,
            rule: $task->rule(),
            seatIndex: $game->turnPlayerIndex(),
            phase: $phase,
            step: $step,
            detail: $detail,
        );
    }

    /**
     * **347.2** — le siège qui a le Focus passe, et la fenêtre avance ou se ferme.
     *
     * C'est une **décision** et elle vit ici, à côté des deux autres passes : un scénario qui ne la
     * déclarerait pas serait un scénario dont le Showdown se fermerait tout seul.
     */
    private function passFocus(Boardgame $game, int $seat): TurnTaskOutcome
    {
        $this->combat()->passFocus($game, $seat);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::PASS_FOCUS,
            rule: '347.2',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /** Le Combat (465-468), avec le Might que le scénario a déclaré — même contrat que `cleanup()`. */
    private function combat(): CombatProcess
    {
        return new CombatProcess($this->cleanup(), $this->might, $this->restrictions);
    }

    /**
     * **338.1.b / 339** — the seat holding Priority passes, and the window moves on.
     *
     * It is a *decision* and lives here rather than beside `readyToResolve()` above: 339 makes
     * passing a thing a player does, and a scenario that did not declare it would be a scenario
     * whose Reactions window resolved itself.
     */
    /**
     * L'effet que la résolution exécutera — celui qu'un scénario a déclaré, ou `null`
     * (`#sans-effet`).
     *
     * Les deux déclarations s'excluent : un scénario qui poserait les deux décrirait une carte que
     * le corpus n'a pas, et la lever ici vaut mieux que résoudre l'une des deux en silence.
     */
    private function declaredEffect(?string $kill, ?string $grant): ?CompiledEffect
    {
        if ($kill !== null && $grant !== null) {
            throw new \RuntimeException('A scenario declares a Kill or a grant, never both.');
        }

        if ($kill !== null) {
            return new CompiledEffect([new EffectStep(ExecutableEffect::Kill, targetInstanceId: $kill)]);
        }

        if ($grant === null) {
            return null;
        }

        // 479.4 — « *give a friendly unit +1 [M] this turn* », le pas qui POSE la liaison.
        $bonus = new ModifierInstruction(
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            EffectDuration::ThisTurn,
        );

        return new CompiledEffect([
            new EffectStep($bonus, 1, requirement: new TargetRequirement(['unit'], TargetController::Friendly)),
            // 740.2.a — « *then an additional +1 [M] this turn if it is the only unit you control
            // there* » : le sujet de la condition et la cible de la branche sont la MÊME liaison.
            new EffectStep(new ConditionalInstruction(
                new UnitIsAlone($this->might),
                [new EffectStep($bonus, 1, boundToStep: 0)],
                subjectStep: 0,
            )),
        ]);
    }

    private function passPriority(Boardgame $game, int $seat): TurnTaskOutcome
    {
        $this->chain()->passPriority($game, $seat);

        return new TurnTaskOutcome(
            actionId: ChainProcess::PASS_PRIORITY,
            rule: '338.1.b',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /**
     * **340 / 359.3.d** — the newest Finalized item resolves, and nobody was asked.
     *
     * <a id="sans-effet"></a>
     * **The effect is `null`, and that is `#cout-declare` again rather than a shortcut.** What a
     * spell executes comes from its CardAst artifact, which this path deliberately cannot read. So
     * a scenario asserts the *structure* of a resolution — the item leaves the Chain, the card
     * reaches the Trash of its owner (359.3.d), the window below it reopens (340.4) — and the
     * corpus reading is held up by `GameSessionPlaySpellTest`, which has a database.
     */
    private function resolveChain(Boardgame $game): TurnTaskOutcome
    {
        $item = $game->topChainItem() ?? throw new \RuntimeException('Rule 340.1: nothing to resolve.');

        // `#kill-declare` / `#grant-declare` — un effet déclaré, ou `#sans-effet` comme d'habitude.
        $kill = $this->declaredKill;
        $grant = $this->declaredGrant;
        $this->declaredKill = null;
        $this->declaredGrant = null;

        $this->playCard()->resolveTopItem(
            $game,
            $this->declaredEffect($kill, $grant),
            // 355.15 — la table des cibles figées, clefée par le RANG du pas. Elle ne porte que le
            // rang 0 : c'est de lui que le `conditional` et sa branche sont liés (359.3.e.14).
            $grant === null ? [] : [0 => $grant],
        );

        // <a id="deux-resolutions"></a>
        // **407.5 / 359.3.d — deux identifiants, comme sur le chemin de session.** Une capacité
        // résout « *just like a Spell* » et sa carte source ne bouge pourtant pas (377.3.a.1), donc
        // le pas ne dit pas la même chose : `RiftboundPlayCardAction::resolve()` distingue déjà les
        // deux, et un scénario qui ne les distinguerait pas ne pourrait pas voir qu'une activation
        // s'est résolue **sans** envoyer de carte au Trash.
        $isAbility = $item->sourceAbilityIndex !== null;

        return new TurnTaskOutcome(
            actionId: $isAbility ? 'chain:resolve_ability' : 'chain:resolve',
            rule: $isAbility ? '407.5' : '359.3.d',
            seatIndex: $item->controllerIndex,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /**
     * Rule 353 — the seat plays the first card of its hand, for the Energy the scenario declares.
     *
     * <a id="cout-declare"></a>
     * **The cost is declared and not looked up, and that is the price of running without a
     * database.** A Total Cost comes from the corpus (`CardCost` `#source`), which this path has no
     * access to on purpose — it is the simulator's path. What a scenario asserts is therefore the
     * *process*: the card leaves the hand, the runes are spent, the unit enters the Board, and the
     * Chain is empty again. The corpus reading itself is held up by the session tests, which have a
     * database, and by `RiftboundPlayableCardsTest`.
     *
     * Only exhaust sources are built, and one line of the fixture is why: a `CardInstance` carries
     * no Domain, so nothing here could say what colour a Recycle produces (164.2.b.1). A vanilla
     * unit of the corpus costs pure Energy, so nothing is lost.
     *
     * <a id="kind"></a>
     * **The kind is declared too, and it is the one thing a scenario cannot afford to get wrong.**
     * 337.2 resolves a Permanent on finalization — one step, no window; 359.3 makes a Spell linger
     * and 359.3.c opens the window. Reading it from the corpus is what the session path does
     * (`RiftboundPlayableCards::kindOf()`); here the scenario says which game it is playing.
     *
     * **`isReaction` follows the kind and not the state of the board**, exactly as
     * `RiftboundPlayCardAction::play()` does: a Spell played while a Chain exists is only legal
     * because the card carries `[Reaction]` (338.1.a.2), and a scenario that derived the flag from
     * "a Chain exists" would make `PlayCard::assertTiming()` unable to refuse anything.
     *
     * <a id="ou-elle-entre"></a>
     * **355.2 — `location` est optionnel, et son absence veut dire la Base.** L'intent le porte
     * depuis que la règle a un producteur : une unité choisit sa Location à l'étape 2, donc un
     * scénario qui veut la voir doit pouvoir la déclarer. Un sort n'en a pas — la 355.2 dit « *For
     * Units* » — et son identifiant de pas n'en porte donc aucune, exactement comme
     * `RiftboundTurnActions` `#deux-formes` le décide côté session.
     *
     * <a id="origine"></a>
     * **420.1.a — la zone d'origine est DÉCLARÉE** (`from`, voir `#origine-declaree`), et le refus
     * qui l'accompagne est le même dans les deux cas : une zone vide n'a aucune carte à jouer.
     *
     * @param array{seat: int, action: string, energy?: int, kills?: string, grants?: string, location?: string, from?: string, ambushes?: bool} $intent
     */
    private function play(Boardgame $game, array $intent, ChainItemKind $kind): TurnTaskOutcome
    {
        $seat = $intent['seat'];
        $player = $game->player($seat);
        $origin = ($intent[self::FROM] ?? null) === ZoneId::ChampionZone->value
            ? $player->championZone
            : $player->hand;
        $card = $origin->cards()[0] ?? throw new \RuntimeException(sprintf(
            'Rule 420.1.a: the %s of seat %d holds no card to play.',
            $origin->id->value,
            $seat,
        ));

        $cost = new CardCost($intent['energy'] ?? 0, 0);
        $ready = [];
        foreach ($player->base->cards() as $rune) {
            if (!$rune->isExhausted()) {
                // 164.2.a — every Basic Rune adds 1 Energy when exhausted, without printing it.
                $ready[] = $rune->instanceId;
            }
        }

        if ($player->energy() + count($ready) < $cost->energy) {
            throw new \RuntimeException(sprintf('Rule 358.2: seat %d cannot pay %d Energy.', $seat, $cost->energy));
        }

        $isSpell = $kind === ChainItemKind::Spell;
        // 429.1.a.1 — voir `#kill-declare` : la Kill Instruction est déclarée puisque l'artefact ne
        // peut pas l'être. Elle attend la résolution, jamais la finalisation.
        $this->declaredKill = $intent['kills'] ?? null;
        // 740.2.a — voir `#grant-declare` : le `conditional` d'`En Garde`, avec la cible que le
        // scénario nomme puisque l'artefact ne peut pas l'être.
        $this->declaredGrant = $intent['grants'] ?? null;

        // 355.2 — voir `#ou-elle-entre`. Un sort n'entre nulle part, donc il garde la Base, qui est
        // pour lui la valeur qui ne veut rien dire plutôt qu'un choix.
        $location = $isSpell ? null : PlayLocation::fromId($intent['location'] ?? PlayLocation::BASE);

        $play = $this->playCard();
        $play->begin(
            $game,
            $seat,
            $card->instanceId,
            $kind,
            $location ?? PlayLocation::base(),
            isReaction: $isSpell,
            // 822.1.a — déclaré par le scénario comme le Might et le coût le sont (`#cout-declare`) :
            // `PlayCard` ne lit aucun corpus, donc c'est l'appelant qui dit si la carte porte
            // `[Ambush]`. Un scénario qui ment ici ne se ment qu'à lui-même — la permission est
            // vérifiée par `AmbushPermission`, qui ne lit que le plateau.
            ambushes: (bool) ($intent['ambushes'] ?? false),
        );
        $this->tapForCost($game, $seat, $cost, $ready);
        $play->complete($game, $seat, $cost, (bool) ($intent['ambushes'] ?? false));

        return new TurnTaskOutcome(
            actionId: $location === null
                ? sprintf('%s:%s', self::PLAY, $card->instanceId)
                : sprintf('%s:%s:%s', self::PLAY, $card->instanceId, $location->id()),
            // Two rules and not one, because the step did two different things: 359.2.c put a Unit
            // on the Board, while a Spell has arrived NOWHERE — it lingers, Finalized, and 359.3.c
            // opens the window that the next step answers.
            rule: $isSpell ? '359.3' : '359.2.c',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /**
     * **445.2.c — le runner tape ses runes lui-même**, entre l'annonce et le paiement.
     *
     * <a id="tape-lui-meme"></a>
     * `PlayCard::complete()` activait ces capacités à sa place jusqu'à la sous-tranche 5.1.3 de la
     * task-19 ; depuis, payer est un retrait du Rune Pool et rien d'autre (445.1), donc quelqu'un
     * doit l'avoir rempli. Dans une vraie partie c'est le joueur ou la politique CPU ; ici c'est ce
     * runner, qui a le droit d'appeler `Game/` directement (`#cout-declare`).
     *
     * **Entre `begin()` et `complete()`, et pas avant** : c'est là que `pay()` les activait, donc
     * les Cleanups que la 319.6 rend Outstanding tombent au même endroit et la suite de pas d'un
     * scénario ne bouge pas. Le `Cleanup` est le **même** que celui de `playCard()`, ce que la garde
     * de la 322.1 exige (`Cleanup::$running` vit sur l'instance).
     *
     * @param list<string> $ready les runes prêtes de la Base, dans son ordre
     */
    private function tapForCost(Boardgame $game, int $seat, CardCost $cost, array $ready): void
    {
        $adds = new AddAbilities($this->cleanup());

        foreach ($ready as $instanceId) {
            if ($game->player($seat)->energy() >= $cost->energy) {
                return;
            }

            $adds->exhaust($game, $seat, $instanceId, AddAbility::ruleGrantedRuneEnergy());
        }
    }

    /**
     * **Rule 354 alone** — the card leaves its zone for the Chain, and the step ends there.
     *
     * See `#pose`. Nothing is tapped and `complete()` is never called, so the item stays Pending
     * (354.2) and the state stays Closed (354.1): that is what a player who puts a card down before
     * preparing a rune produces, and the only state 445.2.a can undo.
     *
     * @param array{seat: int, action: string, location?: string, from?: string} $intent
     */
    private function pose(Boardgame $game, array $intent): TurnTaskOutcome
    {
        $seat = $intent['seat'];
        $player = $game->player($seat);
        $origin = ($intent[self::FROM] ?? null) === ZoneId::ChampionZone->value
            ? $player->championZone
            : $player->hand;
        $card = $origin->cards()[0] ?? throw new \RuntimeException(sprintf(
            'Rule 420.1.a: the %s of seat %d holds no card to play.',
            $origin->id->value,
            $seat,
        ));

        $location = PlayLocation::fromId($intent['location'] ?? PlayLocation::BASE);
        $this->playCard()->begin($game, $seat, $card->instanceId, ChainItemKind::Permanent, $location);

        return new TurnTaskOutcome(
            actionId: sprintf('%s:%s:%s', self::PLAY, $card->instanceId, $location->id()),
            // 354 et pas 359.2.c : rien n'est arrivé nulle part, la carte attend son coût.
            rule: '354',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /**
     * **377 / 402.1 → 405 — activer, et payer dans le même pas.**
     *
     * Le pendant de `play()` pour la seconde porte du Process of Play (400), et il tient en deux
     * appels parce que c'est exactement ce que la partie réelle fait quand le pool couvre : poser
     * l'item (402.1), puis `complete()` le finalise (407.2) et la 407.4 ouvre la fenêtre.
     *
     * **Aucune carte ne bouge**, ni à l'aller ni à la résolution, et c'est ce que le scénario
     * constate depuis l'état plutôt que depuis l'appel — voir `#activation-declaree`.
     *
     * @param array{seat: int, action: string, instance?: string, ability?: int, energy?: int, pays?: list<string>} $intent
     */
    private function activate(Boardgame $game, array $intent): TurnTaskOutcome
    {
        $seat = $intent['seat'];
        $instanceId = $intent['instance'] ?? throw new \RuntimeException(
            'Rule 380: an activation names the source it comes from.',
        );
        $abilityIndex = $intent['ability'] ?? 0;

        $play = $this->playCard();
        $play->activate($game, $seat, $instanceId, $abilityIndex);
        $play->complete(
            $game,
            $seat,
            new CardCost($intent['energy'] ?? 0, 0),
            // 357.2 — le scénario DÉCLARE ses coûts non standard, comme il déclare son Energy et
            // pour la même raison (`#activation-declaree`) : ils viennent de l'artefact, que ce
            // chemin ne lit pas. Ils sont nommés par leur identifiant fermé, jamais par une forme
            // libre — `ActivationCost::from()` lève sur un mot inconnu.
            nonStandardCosts: array_map(
                static fn (string $cost): ActivationCost => ActivationCost::from($cost),
                $intent['pays'] ?? [],
            ),
        );

        return new TurnTaskOutcome(
            actionId: sprintf('%s:%s:%d', self::ACTIVATE, $instanceId, $abilityIndex),
            // 407.2 et pas 377 : ce que ce pas a fait est finaliser, l'item étant déjà déclaré.
            rule: '407.2',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    /**
     * **Rules 445.2.a → 358.5** — the play is undone and the card goes back where it came from.
     *
     * See `#reprise` for why no card is named. **No rune comes back here**, and that is a property
     * of this family rather than a gap: undoing a tap needs to know what a card added, so it lives
     * in the session layer (`RiftboundPaymentAction` `#runes`) and this runner has no corpus
     * (`#cout-declare`). A scenario that posed without tapping has nothing to give back anyway.
     *
     * @param array{seat: int, action: string} $intent
     */
    private function withdraw(Boardgame $game, array $intent): TurnTaskOutcome
    {
        $seat = $intent['seat'];
        $pending = $game->chain()->oldestPending() ?? throw new \RuntimeException(
            'Rule 358.5: nothing is Pending, so no play can be undone.',
        );

        $this->playCard()->withdraw($game, $seat, $pending->sourceInstanceId());

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::unplayActionId($pending->sourceInstanceId()),
            rule: '445.2.a',
            seatIndex: $seat,
            phase: $game->currentPhase(),
            step: $game->currentStep(),
        );
    }

    private function playCard(): PlayCard
    {
        return new PlayCard(
            $this->chain(),
            $this->cleanup(),
            new EffectExecutor(
                new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
                new Channel(),
                // 441 (task-79) — le Burn, qui porte lui-même son Burn Out (441.4).
                new Burn(new ZoneTransfer(), new BurnOut(new Recycle(new ZoneTransfer()))),
                new Kill(new ZoneTransfer()),
                new Buff(),
                new Attach(),
                new Empower(),
                new Stun(),
                // 426 (task-72) — le contre, huitième collaborateur : il retire un Chain Item et
                // en fait sortir la carte par le site unique de la 359.3.d.
                new Counter(new LeaveChain(), $this->restrictions),
                // 430.1 (task-51) — la même instance de `Cleanup` mémorisée que `cleanup()`, la
                // stance de `AddAbilities` `#menage`.
                new AddAbilities($this->cleanup()),
                // 124.1 / 421 (task-53) — le *bounce* et le Move d'EFFET. `StandardMove` est
                // la MÊME instance que le geste discrétionnaire de la 144, ce que le ⚖️ n°1
                // impose (`StandardMove` `#la-meme-machinerie`).
                new ReturnToHand(new ZoneTransfer()),
                new StandardMove($this->cleanup(), $this->keywords, $this->restrictions, $this->grants),
                // 440 (task-55) — le geste qui PRODUIT un Game Object, seul de
                // ce constructeur à ne déplacer aucune carte.
                new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())),
                // 355.10.d (task-56) — un `each` affecte ce qu'un scénario DÉCLARE, et aucun n'en
                // déclare : ce chemin ne lit pas le corpus (`#cout-declare`), donc il ne peut pas
                // dire qu'une carte est une « unité ». L'ensemble vide fait ce que le texte dit —
                // rien, sans erreur (`DeclaredAffectedObjects` `#vide-par-defaut`).
                new DeclaredAffectedObjects(),
                new Ready($this->restrictions),
                // 355.2.a (task-88) — où une carte jouée PAR UN EFFET peut entrer.
                new PlayDestinations(new DeclaredCharacteristics(), $this->playPermissions),
                // 479.4.b (task-92) — la MÊME instance de résolveur que le reste du scénario : une
                // seconde lecture de « la Might de cette unité » aurait pu diverger de la première.
                $this->might,
                // 428 (task-94) — le Bannissement, la seizième Game Action.
                new Banish(new ZoneTransfer()),
                // 423.1 (task-99) — la défausse, dix-septième collaborateur : la 425.3.a lui donne une
                // forme qui ne demande rien, celle d'une carte DÉSIGNÉE dans une main révélée.
                new Discard(new ZoneTransfer()),
                // 417 (task-99) — le recyclage, dix-huitième collaborateur : la 425.4.a donne à une
                // CARTE une façon de le demander (« *Then recycle the rest* »).
                new Recycle(new ZoneTransfer()),
                new PlaceInZone(new ZoneTransfer()),
                // 456-460 (task-130) — le Recall, que la 189 fait demander par une carte.
                new Recall(new ZoneTransfer()),
            ),
            // 359.3.d / 426.1.a.1 — le site unique de la sortie de Chain (`LeaveChain`).
            new LeaveChain(),
            new Discard(new ZoneTransfer()),
            new AmbushPermission(),
            // 355.2.b (task-93) — les Locations qu'une PASSIVE rend valides. Rien n'est DÉCLARÉ
            // ici, donc aucune ne l'est : le scénario offre alors *moins* que la carte, jamais
            // plus ({@see PlayPermissions} `#un-seul-lecteur`).
            $this->playPermissions,
            // 357.2 (task-29, tranche 2) — les deux gestes qu'un coût non standard emprunte.
            new Kill(new ZoneTransfer()),
            new Buff(),
            // 356 (task-59) — l'étape 3 en entier. Rien n'est DÉCLARÉ ici, donc le résolveur ne
            // trouve aucun modificateur et rend l'imprimé plus les coûts additionnels : le Total
            // Cost que ce chemin calculait déjà (`CostResolver` `#un-seul-site`).
            new CostResolver(new DeclaredCharacteristics(), new DeclaredAffectedObjects(), new NoDelayedAbilities(), new LayersResolver(new DeclaredCharacteristics())),
            // 417 / 437.1 (task-61) — le geste d'une prédiction, jamais atteint ici : aucun
            // scénario ne suspend sur un `predict`.
            new Recycle(new ZoneTransfer()),
            // 414.1 (task-99) — la pioche d'une carte NOMMÉE, celle qu'un « *reveal one from among
            // them and draw it* » vient de désigner (425.4.a).
            new Draw(),
            // 359.2.c/d (task-85) — ce que le JEU écrit de l'état d'entrée. Aucun scénario n'en
            // déclare, donc chaque carte entre sous le défaut de la règle
            // (`DeclaredCharacteristics::entryStateOf()`).
            new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities()),
            // 355.2.a (task-88) — où une carte jouée PAR UN EFFET peut entrer.
            new PlayDestinations(new DeclaredCharacteristics(), $this->playPermissions),
            // 443 (task-102) — le statut Empowered qu'un coût non standard retire.
            new Disempower(),
            // 445.1 (task-134) — l'arithmétique du paiement, extraite pour la partager avec la Game
            // Action Hide (422.2), qui paie du même pool sans être un acte de jeu (811.1.c.1).
            new RunePoolPayment(),
            // 425 / 437.1 (task-136) — la population d'un lot regardé et le geste d'un « *Put 1
            // into your hand* » (124). Aucun scénario de ce fichier ne les exerce.
            new PoolCandidates(new DeclaredCharacteristics()),
            new PlaceInZone(new ZoneTransfer()),
        );
    }

    private function chain(): ChainProcess
    {
        return new ChainProcess();
    }

    /**
     * Le Cleanup (318-324), avec le Might que le scénario a déclaré.
     *
     * **Mémorisé depuis la sous-tranche 5.1.1 de la task-19**, et c'est ce que le conteneur donne
     * déjà en vrai : la garde de la 322.1 (« un Cleanup rendu Outstanding pendant un Cleanup est un
     * tour de boucle de plus ») vit sur `Cleanup::$running`, donc deux instances ne se verraient
     * pas l'une l'autre.
     */
    private function cleanup(): Cleanup
    {
        return $this->cleanup ??= new Cleanup($this->might, new Kill(new ZoneTransfer()));
    }

    /**
     * The identifier of one step: **the turn, the seat, the position, and what happened there**.
     *
     * The position is spelled out even though the task identifier already implies it, because a
     * skipped position is exactly what this family exists to catch and `pass` is the one step whose
     * identifier says nothing about where it was taken (`RiftboundTurnEngine::PASS` is deliberately
     * not `main:pass` — 305 ends "the current phase or step", whichever it is).
     */
    private static function identify(int $turn, TurnTaskOutcome $outcome): string
    {
        $step = $outcome->step;

        return sprintf(
            'T%d s%d [%s%s] %s',
            $turn,
            $outcome->seatIndex,
            $outcome->phase->value,
            $step === null ? '' : '/'.$step->value,
            $outcome->actionId,
        );
    }

    /**
     * The final state, as the facts a reader checks first — see `ScenarioRun` for why this exists
     * next to the serialized payload rather than instead of it.
     *
     * @return array<string, mixed>
     */
    private function factsOf(Boardgame $game): array
    {
        return [
            'turn' => $game->turnNumber(),
            'turnPlayer' => $game->turnPlayerIndex(),
            'firstPlayer' => $game->firstPlayerIndex(),
            'phase' => $game->currentPhase()->value,
            'step' => $game->currentStep()?->value,
            'gameOver' => $game->isGameOver(),
            'winner' => $game->winnerIndex(),
            'battlefields' => array_map(
                static fn (Battlefield $battlefield): array => [
                    'card' => $battlefield->card->cardId,
                    'controller' => $battlefield->controllerIndex(),
                    // 466.2.c.1 / 463 — les trois faits qu'un Move produit et qu'aucun compte de
                    // zone ne révèle : qui conteste, et ce que la co-présence a mis en Staged. Ils
                    // sont ici plutôt que dans un scénario particulier parce qu'ils sont l'état du
                    // plateau, au même titre que le contrôleur.
                    'contestedBy' => $battlefield->contestedBy(),
                    'units' => $battlefield->units->count(),
                    'combatStaged' => $battlefield->combatIsStaged(),
                ],
                $game->battlefields(),
            ),
            // 475-482 — combien d'effets s'appliquent encore. Un COMPTE et non la liste : ce qu'un
            // scénario observe est qu'un `this turn` a cessé (317.2.c) ou qu'un `permanent` est
            // resté, et le contenu de l'effet appartient au payload comme le reste.
            'activeEffects' => count($game->activeEffects()),
            // 142.4.b / 475-482 — la Might COURANTE de chaque unité de Base, par instance.
            //
            // C'est le seul fait par lequel un scénario puisse voir une **couche** s'appliquer puis
            // tomber : les comptes de zone ne bougent pas quand un `+2 [M] this turn` expire, et
            // `damage` ne dit que l'autre moitié de la 142.4.b. Une carte sans Might déclaré n'y
            // figure pas — `null` veut dire « ce n'est pas une Unit » (`UnitMight` `#null`), donc
            // l'inscrire ferait d'une rune une unité à Might inconnue.
            'might' => $this->mightFactsOf($game),
            // 718 / 719.5 — à QUOI chaque carte du Board est attachée, `null` quand elle ne l'est
            // pas et absente quand elle n'est sur aucune zone de Board.
            //
            // Un scénario d'attache a besoin des DEUX moitiés que ni `might` ni les comptes de zone
            // ne donnent : que le lien existe (le Might Bonus, lui, se lit dans `might`, mais un
            // bonus de 0 le rendrait invisible) et surtout qu'il a été COUPÉ. La 719.5 dit
            // « *remaining in their current zones* », donc un gear détaché ne change ni de zone ni
            // de compte — l'état d'après un détachement ressemble trait pour trait à l'état
            // d'avant, sauf ici.
            'attachedTo' => $this->attachmentFactsOf($game),
            // 709 — combien de fois une Might a franchi 5 vers le haut pendant la marche.
            //
            // C'est le SEUL fait de ce runner qui ne décrive pas l'état final mais ce qui s'est
            // produit en chemin, et il n'y a pas d'autre endroit où le mettre : un franchissement
            // ne laisse aucune trace sur le plateau — la 709 décrit un changement, et l'état
            // d'après ressemble à un état où rien ne s'est passé.
            //
            // La file est lisible ici parce que **rien ne la draine sur ce chemin** : le détecteur
            // vit dans `Service/` et demande une base de données (`#cout-declare`), donc un
            // scénario ne pose jamais l'item que l'événement provoquerait. On COMPTE sans
            // consommer (`Boardgame::pendingEvents()` `#lire-n-est-pas-consommer`), pour la raison
            // qui vaut partout ailleurs dans cette méthode : lire des faits ne doit rien changer.
            'becameMighty' => count(array_filter(
                $game->pendingEvents(),
                static fn (EmittedEvent $event): bool => $event->event === GameEvent::BecameMighty,
            )),
            // 702.2.b — combien de compteurs de Buff ont RÉELLEMENT été dépensés.
            //
            // Le second fait de chemin de ce runner, lu de la même file et pour la même raison :
            // le plateau d'après ne distingue pas « le compteur a été dépensé » de « il n'y en a
            // jamais eu », et la 702.2.b.1 fait de la seconde dépense un no-op qu'aucun booléen ne
            // raconte. Compter les CRIS est la seule façon de voir qu'un geste a été suivi d'effet
            // exactement une fois (`GameEvent::BuffSpent` `#pas-si-nu`).
            'buffSpent' => count(array_filter(
                $game->pendingEvents(),
                static fn (EmittedEvent $event): bool => $event->event === GameEvent::BuffSpent,
            )),
            'seats' => [
                0 => self::seatFactsOf($game, 0),
                1 => self::seatFactsOf($game, 1),
            ],
        ];
    }

    /**
     * La Might courante des unités de Base des deux sièges, clefée par `instanceId`.
     *
     * Les Battlefields ne sont pas balayés, et ce n'est pas un oubli : aucun scénario de la famille
     * ne pose de couche sur une unité qui s'y trouve, et les y chercher rendrait la clef ambiguë
     * (deux sièges y rangent leurs unités au même endroit, 141.1.a.1). Le jour où un scénario en
     * aura besoin, il ajoutera la boucle plutôt qu'une seconde table.
     *
     * @return array<string, int>
     */
    private function mightFactsOf(Boardgame $game): array
    {
        $might = [];

        foreach ($game->players() as $player) {
            foreach ($player->base->cards() as $card) {
                $value = $this->might->of($game, $card);

                if ($value !== null) {
                    $might[$card->instanceId] = $value;
                }
            }
        }

        return $might;
    }

    /**
     * 718 / 719 — le lien d'attache de chaque carte des zones de **Board**, par `instanceId`.
     *
     * Les deux Locations de la 141.1.a.1 sont balayées — les Bases et les Battlefields —, à la
     * différence de `mightFactsOf()` qui s'arrête aux Bases : ici la clef est l'`instanceId` d'une
     * carte et pas celui d'une unité, donc rien n'est ambigu quand deux sièges rangent leurs
     * cartes au même endroit.
     *
     * **Seuls les liens RÉELS y figurent**, et c'est ce qui garde le fait lisible : inscrire
     * `null` pour tout ce qui traîne sur un Board écrirait sept runes par scénario dans les
     * vingt-sept qui ne parlent pas d'attache, pour dire à chaque fois qu'il ne se passe rien.
     * C'est la discipline de `seatFactsOf()` appliquée ici — « *zone sizes rather than zone
     * contents* » : on nomme ce qui a bougé.
     *
     * **La 719.5 reste lisible, et par la COMBINAISON de deux faits** — c'est même ce qui la rend
     * plus forte qu'une table complète. Un gear dont l'unité meurt sort d'ici (le lien est coupé)
     * **et** reste dans le compte de `base` (« *remaining in their current zones* ») ; un gear qui
     * serait parti au Trash sortirait d'ici **aussi** mais ferait bouger `base` et `trash`. Les
     * deux issues se distinguent donc, et un détachement qui « rangerait » le gear quelque part
     * rougirait sur le compte plutôt que de passer pour un détachement propre.
     *
     * @return array<string, string>
     */
    private function attachmentFactsOf(Boardgame $game): array
    {
        $attached = [];

        // Les DEUX Locations de la 141.1.a.1, à la différence de `mightFactsOf()` qui s'arrête aux
        // Bases : la clef est ici l'`instanceId` d'une carte quelconque et non celui d'une unité,
        // donc rien n'est ambigu quand deux sièges rangent leurs cartes au même Battlefield.
        $zones = [];
        foreach ($game->players() as $player) {
            $zones[] = $player->base;
        }
        foreach ($game->battlefields() as $battlefield) {
            $zones[] = $battlefield->units;
        }

        foreach ($zones as $zone) {
            foreach ($zone->cards() as $card) {
                $topMostId = $card->attachedToInstanceId();

                if ($topMostId !== null) {
                    $attached[$card->instanceId] = $topMostId;
                }
            }
        }

        return $attached;
    }

    /**
     * Zone sizes rather than zone contents: what a turn does to a seat is move a known number of
     * cards between known zones, and the order inside them is the payload's business.
     *
     * `mulliganed` and `channelled` are in here because they are the two facts of the state that
     * no count can reveal — rule 117 answered by keeping moves nothing, and 487.7's extra Rune is
     * granted once per game on a flag rather than on a turn number.
     *
     * @return array<string, mixed>
     */
    private static function seatFactsOf(Boardgame $game, int $seat): array
    {
        $player = $game->player($seat);

        return [
            'points' => $player->points(),
            'hand' => $player->hand->count(),
            'mainDeck' => $player->mainDeck->count(),
            'runeDeck' => $player->runeDeck->count(),
            'base' => $player->base->count(),
            // 359.2.c — a Unit enters the Board **exhausted**, and 164.2.a exhausts what paid for
            // it: a count of the Base alone cannot tell a played unit from a channelled rune.
            'exhausted' => count(array_filter(
                $player->base->cards(),
                static fn (CardInstance $card): bool => $card->isExhausted(),
            )),
            'trash' => $player->trash->count(),
            // 418.1.b — les dégâts marqués sur la Base. Le Cleanup les lit (142.4.b) et
            // l'Ending Special Cleanup les efface (317.2.b), donc c'est le seul fait par lequel
            // un scénario puisse voir la différence entre « soigné » et « jamais blessé ».
            'damage' => array_sum(array_map(
                static fn (CardInstance $card): int => $card->damage(),
                $player->base->cards(),
            )),
            'energy' => $player->energy(),
            'power' => $player->powerPool(),
            'mulliganed' => $game->hasMulliganed($seat),
            'channelled' => $game->hasChannelled($seat),
        ];
    }

    private function gameSetup(): RiftboundGameSetup
    {
        return new RiftboundGameSetup(
            new RiftboundDeckCompositionBuilder(),
            new MulliganViewFactory(),
            new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
            new Draw(),
        );
    }

    private function engine(): RiftboundTurnEngine
    {
        $cleanup = $this->cleanup();

        return new RiftboundTurnEngine(
            new ReadyAll(new Ready($this->restrictions)),
            new ScoreHolds(),
            new Channel(),
            new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
            new ExpireTurn($cleanup),
            $cleanup,
        );
    }
}
