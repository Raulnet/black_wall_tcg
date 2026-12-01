<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Battle\AttackBans;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackRights;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackStep;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackTargetSource;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleApplier;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleEffects;
use App\Plugin\OnePieceCardGame\Game\Battle\BlockApplier;
use App\Plugin\OnePieceCardGame\Game\Battle\BlockSource;
use App\Plugin\OnePieceCardGame\Game\Battle\BlockStep;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterApplier;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterEvents;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterSource;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterStep;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterValues;
use App\Plugin\OnePieceCardGame\Game\Battle\DamageReplacementSource;
use App\Plugin\OnePieceCardGame\Game\Battle\DamageStep;
use App\Plugin\OnePieceCardGame\Game\Battle\DeclareAttackSource;
use App\Plugin\OnePieceCardGame\Game\Battle\DefenderChoices;
use App\Plugin\OnePieceCardGame\Game\Battle\EndOfBattle;
use App\Plugin\OnePieceCardGame\Game\Battle\LeaderDamage;
use App\Plugin\OnePieceCardGame\Game\Battle\TriggerApplier;
use App\Plugin\OnePieceCardGame\Game\Battle\TriggerSource;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivateEffectSource;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivationApplier;
use App\Plugin\OnePieceCardGame\Game\Cost\CostApplier;
use App\Plugin\OnePieceCardGame\Game\Cost\CostGestures;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostStage;
use App\Plugin\OnePieceCardGame\Game\Cost\CostTargetSource;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\End\ConcessionApplier;
use App\Plugin\OnePieceCardGame\Game\End\CountedGestures;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurnsReset;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurnsResetSource;
use App\Plugin\OnePieceCardGame\Game\End\RuleProcessing;
use App\Plugin\OnePieceCardGame\Game\Fact\ComposedFactApplier;
use App\Plugin\OnePieceCardGame\Game\GiveDon\GiveDonApplier;
use App\Plugin\OnePieceCardGame\Game\GiveDon\GiveDonSource;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Play\DiscardCharacterSource;
use App\Plugin\OnePieceCardGame\Game\Play\EventMainCost;
use App\Plugin\OnePieceCardGame\Game\Play\PaymentGestures;
use App\Plugin\OnePieceCardGame\Game\Play\PaySource;
use App\Plugin\OnePieceCardGame\Game\Play\Placement;
use App\Plugin\OnePieceCardGame\Game\Play\PlayableCards;
use App\Plugin\OnePieceCardGame\Game\Play\PlayApplier;
use App\Plugin\OnePieceCardGame\Game\Play\PlayCardSource;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Procedure\Advance;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSources;
use App\Plugin\OnePieceCardGame\Game\Resolve\ChoiceSource;
use App\Plugin\OnePieceCardGame\Game\Resolve\DamageEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\DonReturnedEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectAnswerApplier;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectOrder;
use App\Plugin\OnePieceCardGame\Game\Resolve\EndOfBattleEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\EventActivations;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\LeaderAttackEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\OrderApplier;
use App\Plugin\OnePieceCardGame\Game\Resolve\OrderSource;
use App\Plugin\OnePieceCardGame\Game\Resolve\ReplacementAnswer;
use App\Plugin\OnePieceCardGame\Game\Resolve\ReplacementSource;
use App\Plugin\OnePieceCardGame\Game\Resolve\ReplacementTargetSource;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolveEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolvingEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\RestedEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\TargetSource;
use App\Plugin\OnePieceCardGame\Game\Resolve\TriggerAftermath;
use App\Plugin\OnePieceCardGame\Game\Resolve\ZoneEvents;
use App\Plugin\OnePieceCardGame\Game\Setup\DeckCheck;
use App\Plugin\OnePieceCardGame\Game\Setup\FirstOrSecondSource;
use App\Plugin\OnePieceCardGame\Game\Setup\LifeAndFirstTurn;
use App\Plugin\OnePieceCardGame\Game\Setup\MulliganSource;
use App\Plugin\OnePieceCardGame\Game\Setup\OpeningHands;
use App\Plugin\OnePieceCardGame\Game\Setup\SetupApplier;
use App\Plugin\OnePieceCardGame\Game\Setup\ShuffleAndDesignate;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use App\Plugin\OnePieceCardGame\Game\Turn\DonPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\DrawPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\EndMainPhaseSource;
use App\Plugin\OnePieceCardGame\Game\Turn\EndPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\MainRequest;
use App\Plugin\OnePieceCardGame\Game\Turn\RefreshPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\TurnApplier;
use App\Plugin\OnePieceCardGame\Game\Turn\TurnEffects;

/**
 * The rules the Draft knows, composed — the one list a rule fiche adds to: its `FactApplier`, its `Procedure`s, its
 * `LegalActionSource`s. No service container (the Draft has no `services.yaml` entry): plain construction.
 *
 * Written today: the setup (5.2.1), the turn (6.2 → 6.6), and in its Main phase playing a card with its payment (6.5.3,
 * 2.7), giving DON!! (6.5.5) and the battle with no effect (7.1) beside the end of the phase (6.5.2.1); the rule
 * processing and its two defeats (9.1, 9.2.1), run by `Advance` before every step; conceding (1.2.3); the effect
 * executor (8.6, fiche 3.2): the `[Jouée]` window, three verbs, and every other effect skipped with its cause; the
 * effect keywords of the decks (10.1, fiche 3.3): [Bloqueur], [Initiative], [Déclenchement], [Exil], [Imblocable],
 * [Double attaque] and [Initiative : Personnage]; the
 * costs of effects and the activation (8.3, 6.5.4, fiche 3.4): `[Activation : Principale]`, an Event's `[Principale]`,
 * the cost of an `[Jouée]`, paid through the buffer; the Counter step (7.1.3, fiche 3.5): a Character's Counter, an
 * Event's `[Contre]`, and the effects of an attack (7.1.1.3); the K.O. and its windows (10.2.17, fiche 3.6.4) and
 * `give_don` by an effect (6.5.5.1).
 */
#[Draft]
final class DraftRules
{
    /**
     * @param Draws $draws where the game draws: its seed (`SeededDraws`, every game but one), or the declaration of a
     *                     game without a seed (`Declared/DeclaredDraws`, one-piece E5/5.4, ADR 0495)
     */
    public static function referee(
        PrintedCards $cards,
        CompiledTexts $texts = new ArtefactFiles(),
        Draws $draws = new SeededDraws(),
    ): Referee {
        $readers = Readers::of($cards, $texts, $draws);
        $playable = new PlayableCards($cards, $texts);
        [$rested, $activations] = [new RestedEvents($texts, $cards), new EventActivations($texts)];
        [$battle, $rights] = self::battle($texts, $readers, $rested, $activations);
        $resolving = new ResolvingEffects($texts);
        $plan = new CostPlan($cards, $readers->filters);
        $returned = new DonReturnedEvents($texts);
        $zones = new ZoneEvents($texts, $readers->filters, $rested);
        $costs = new CostApplier($plan, $returned, $zones, $readers->knockOut);
        $check = new EffectCheck($conditions = $readers->conditions, new EffectActivation($texts));
        $head = new HeadCondition($conditions);
        $interference = new Interference($texts, new KoGuards($texts, $conditions, $readers->filters));
        $activated = new ActivatedEffects($texts, $check, $interference, $plan, $head);
        [$values, $events, $choices] = self::defence($cards, $texts, $readers, $activated, $plan);
        $mains = new EventMainCost($texts, $cards, $readers->cost, $activated, $plan);
        $stage = new CostStage($resolving, $events, $mains);
        $played = new PlayEffects($texts, new PlayedEvents($texts, $cards, $readers->filters), $activations);
        $resolve = self::executor($resolving, $check, $interference, $stage, $plan, $readers, $returned, $zones);
        $steps = self::procedures($cards, $texts, $readers, $resolve, $battle, $choices, $zones, $draws);

        return new Referee(
            new CountedGestures(new ComposedFactApplier(
                new SetupApplier($draws),
                new TurnApplier(),
                new GiveDonApplier(),
                self::playing($playable, $readers->cost, $played, $mains, $costs),
                new BattleApplier($rights),
                new ConcessionApplier(),
                new IdleTurnsReset(),
                self::effectAnswers($resolving, $stage, $costs, $readers, $zones),
                new ActivationApplier($activated, $costs),
                new BlockApplier($choices, $battle),
                new TriggerApplier($texts, $zones),
                new CounterApplier($values, $events, $costs, $activations),
                new OrderApplier($order = new EffectOrder($texts)),
            )),
            new Advance(new RuleProcessing(), $steps),
            new LegalActionSources([
                new FirstOrSecondSource(), new MulliganSource(), new EndMainPhaseSource(), new IdleTurnsResetSource(),
                new GiveDonSource(),
                new PlayCardSource($playable, $readers->cost, $mains), new PaySource(), new DiscardCharacterSource(),
                ...self::effectSources($resolving, $readers, $stage, $head),
                new OrderSource($order),
                ...self::costSources($activated, $stage, $plan),
                ...self::battleSources($rights, $choices, $values, $events, new TriggerSource($texts, $head)),
            ]),
            new PaymentGestures($readers->cost, new CostGestures($stage, $plan), $mains),
        );
    }

    /** 8.6 — the executor, one instruction per step (`Resolve/ResolveEffects`). */
    private static function executor(
        ResolvingEffects $resolving,
        EffectCheck $check,
        Interference $interference,
        CostStage $stage,
        CostPlan $plan,
        Readers $readers,
        DonReturnedEvents $returned,
        ZoneEvents $zones,
    ): ResolveEffects {
        return new ResolveEffects(
            $resolving,
            $check,
            $interference,
            $readers->conditions,
            $stage,
            $plan,
            $readers->verbs,
            $returned,
            $zones,
        );
    }

    /**
     * The effects of a battle (7.1.1.3, 7.1.2, 7.1.5) and who may attack what (7.1.1).
     *
     * @return array{0: BattleEffects, 1: AttackRights}
     */
    private static function battle(
        CompiledTexts $texts,
        Readers $readers,
        RestedEvents $rested,
        EventActivations $activations,
    ): array {
        $battle = new BattleEffects(
            $texts,
            $rested,
            $activations,
            new LeaderAttackEvents($texts, $readers->filters),
            new EndOfBattleEvents($texts, $readers->filters),
        );

        return [$battle, new AttackRights($readers->keywords, new AttackBans($texts, $readers->filters))];
    }

    /**
     * The imposed steps, in the order `Advance` tries them: the setup, the executor, the turn, the battle.
     *
     * @return list<Procedure>
     */
    private static function procedures(
        PrintedCards $cards,
        CompiledTexts $texts,
        Readers $readers,
        ResolveEffects $resolve,
        BattleEffects $battle,
        DefenderChoices $choices,
        ZoneEvents $zones,
        Draws $draws,
    ): array {
        $effects = new TurnEffects($texts);

        return [
            new ShuffleAndDesignate($draws), new OpeningHands(), new LifeAndFirstTurn($cards),
            $resolve,
            new TriggerAftermath(),
            new RefreshPhase($effects), new DrawPhase(), new DonPhase($effects), new MainRequest(),
            new AttackStep($battle), new BlockStep($choices), new CounterStep($choices),
            new DamageStep(
                $readers->power,
                new LeaderDamage($choices),
                $readers->keywords,
                $readers->knockOut,
                $readers->damages,
                $zones,
                new DamageEvents($texts),
            ),
            new EndOfBattle($battle),
            new EndPhase($effects),
        ];
    }

    /** 6.5.3, 2.7 — playing a card from the hand, an Event's `[Principale]` owing its cost with it (ADR 0255). */
    private static function playing(
        PlayableCards $playable,
        CurrentCost $cost,
        PlayEffects $played,
        EventMainCost $mains,
        CostApplier $costs,
    ): PlayApplier {
        return new PlayApplier($playable, $cost, new Placement($played), $played, $mains, $costs);
    }

    /**
     * 7.1.2, 7.1.3 — what the attacked seat may answer: the two readings of the Counter step (fiche 3.5) — a
     * Character's Counter, an Event's `[Contre]` — and the choices of a defender they feed.
     *
     * @return array{0: CounterValues, 1: CounterEvents, 2: DefenderChoices}
     */
    private static function defence(
        PrintedCards $cards,
        CompiledTexts $texts,
        Readers $readers,
        ActivatedEffects $activated,
        CostPlan $plan,
    ): array {
        $values = new CounterValues($cards, $texts);
        $events = new CounterEvents($texts, $cards, $readers->cost, $activated, $plan);

        return [$values, $events, new DefenderChoices($readers->keywords, $texts, $values, $events)];
    }

    /**
     * 7.1 — the sources of a battle: declaring an attack and aiming it, blocking, a `[Déclenchement]`, countering.
     *
     * @return list<LegalActionSource>
     */
    private static function battleSources(
        AttackRights $rights,
        DefenderChoices $choices,
        CounterValues $values,
        CounterEvents $events,
        TriggerSource $trigger,
    ): array {
        return [new DeclareAttackSource($rights), new AttackTargetSource($rights), new BlockSource($choices),
            $trigger, new CounterSource($values, $events)];
    }

    /**
     * 8.4.4, 8.1.2, 8.1.3.4.1 — what an effect that resolves asks: its targets, its « vous pouvez », the branch of an
     * alternative, and the replacement of a K.O. (fiche 3.6.5).
     *
     * @return list<LegalActionSource>
     */
    private static function effectSources(
        ResolvingEffects $resolving,
        Readers $readers,
        CostStage $stage,
        HeadCondition $head,
    ): array {
        return [new TargetSource($resolving, $readers->verbs), new ChoiceSource($resolving, $stage, $head),
            new ReplacementSource($readers->replacements), new ReplacementTargetSource($readers->replacements),
            new DamageReplacementSource($readers->damages)];
    }

    /** 8.4.4, 8.1.2, 8.3.1.4, 8.1.3.4 — the answers to an effect that asks, and to a K.O. awaiting its replacement. */
    private static function effectAnswers(
        ResolvingEffects $resolving,
        CostStage $stage,
        CostApplier $costs,
        Readers $readers,
        ZoneEvents $zones,
    ): EffectAnswerApplier {
        $replacing = new ReplacementAnswer($readers->replacements, $readers->knockOut);

        return new EffectAnswerApplier(
            $resolving,
            $stage,
            $costs,
            $readers->verbs,
            $replacing,
            $readers->damages,
            $zones,
        );
    }

    /**
     * 6.5.4.1, 8.4.4 — the two sources of fiche 3.4: activating an effect, and choosing the cards a cost takes.
     *
     * @return list<LegalActionSource>
     */
    private static function costSources(ActivatedEffects $activated, CostStage $stage, CostPlan $plan): array
    {
        return [new ActivateEffectSource($activated), new CostTargetSource($stage, $plan)];
    }

    /**
     * 5.2.1.1 — the origin of a game: the two lists presented, each checked against 5.1.2 (`DeckRefused` otherwise),
     * their identities assigned, the seed — `null` for a game whose draws are declared (ADR 0495) —, and the version of
     * the CardAst artefacts of their cards (ADR 0366). No step of the setup is applied: `Referee::start()` does that.
     */
    public static function origin(
        PrintedCards $cards,
        ?int $seed,
        string $list0,
        string $list1,
        ArtefactFiles $artefacts = new ArtefactFiles(),
    ): GameState {
        $check = new DeckCheck($cards);
        $deck0 = $check->read($list0);
        $deck1 = $check->read($list1);
        $version = $artefacts->version([$deck0->leader, ...$deck0->deck, $deck1->leader, ...$deck1->deck]);

        return NewGameState::from($seed, $version, $deck0->leader, $deck0->deck, $deck1->leader, $deck1->deck);
    }
}
