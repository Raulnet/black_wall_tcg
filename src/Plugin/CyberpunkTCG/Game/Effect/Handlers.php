<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Awaited;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\EventMatch;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\AddHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\AdjustHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\AttackTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\BecomesCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\BottomDeckHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CallHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CallTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\ChooseHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CombinedCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CompareCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\ControlCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\ControlMoreCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DefeatedTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DefeatHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DiscardHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DrawHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\EmptyCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\EquipHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\EventCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\GiveHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\HasCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\HaveHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\IgnoreHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\IsCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\LookAtHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\MoveHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\NamedCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\OrientHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PayHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PlayHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PlayTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PowerHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RerollHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RestrictionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\ReturnHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RevealHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SearchHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SellHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SetHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\StealHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SwapHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\TrashHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\UseHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\PersistentForms;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementForms;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;

/**
 * <a id="le-registre-des-gestionnaires"></a>
 * The register of the handlers — cyberpunk E8/2.12: one {@see VerbHandler} per verb, one {@see ConditionHandler} per
 * test, one {@see TriggerHandler} per trigger keyword. **What the engine executes is what is registered here**:
 * `Coverage\EngineCapabilities::declared()` is `capabilities()` of `standard()`, so a fiche that adds a verb adds its
 * handler to `standard()` and the register of the engine follows (`make cyberpunk-engine-coverage`).
 *
 * The genre `triggered` is declared once a trigger is; `activated` with the verbs (E8/2.19, its cost read by
 * [`cost()`](#un-cout-d-activation)); `persistent` with them (E8/2.20, its forms read by
 * [`persistentLine()`](#une-ligne-persistante)); `replacement` with them (E8/2.21, its « would » event read by
 * [`unread()`](#une-ligne-de-remplacement)). **A line
 * is executed only if every node of it is read**: its capabilities declared (the register's verdict,
 * `Coverage\EngineCoverage`) and every form of them read (`unread()`, `null`) — a guard test sweeps the corpus so
 * that the two never part.
 *
 * What the executor reads itself, beside the handlers: the links `then`, `also`, `if_you_do`, `otherwise`, `instead`
 * (10.2) — `after` only in « Bottom-deck it after you play it », its handler's (E8/2.23.5) —; the modalities `may`
 * (asked, 2.1.1) and `must` — `can`, `cannot` are not read here, a `can`, `cannot` or a `must` with a duration
 * choosing [its handler](#la-modalite), and `only` read in « Equip it only to … » alone —; an instruction's own
 * condition (10.3.3); the activation cost of an activated line (E8/2.19) and its cost change (E8/2.23.2); `{Quick}`
 * (E8/2.22).
 *
 * **The durations a verb may give** are those whose end the engine takes ([`Lasting::ENDED`](Lasting.php#les-durees),
 * E8/2.15): declared with the verbs, so that a line giving another one stays skipped, its cause `duration`.
 */
final readonly class Handlers
{
    private const array LINKS = [null, 'then', 'also', 'if_you_do', 'otherwise', 'instead'];
    private const array MODALITIES = [null, 'may', 'must'];

    /** E8/2.17, 10.31: « Choose one effect », « choose both instead », « A Rival chooses whether ». */
    private const array CHOICES = ['one', 'both', 'whether'];

    /** E8/2.17, 8.16.1: the moments a trigger an effect creates fires at, that the end of the turn takes. */
    public const array TIMINGS = ['end_of_this_turn', 'end_of_your_turn'];

    /**
     * <a id="les-mots-clefs"></a>
     * E8/2.22, 11.26 to 11.30: the effect keywords the engine applies, each by its rule — {Adrenaline} lifts Lag from
     * an attack (`Effect\Persistent\AttackPermits`), {Blocker} redirects an attack in the React Step
     * (`Turn\Block`), {Go Solo} plays a Legend as a ready Unit (`Turn\GoSolo`), {Quick} plays a Program or activates
     * an effect in the React Step (`Request\Turn\QuickRules`). A keyword line is executed when each of its keywords
     * is one of them.
     */
    public const array KEYWORDS = ['adrenaline', 'blocker', 'go_solo', 'quick'];

    /**
     * @param array<string, VerbHandler>      $verbs
     * @param array<string, ConditionHandler> $conditions
     * @param array<string, TriggerHandler>   $triggers
     */
    private function __construct(private array $verbs, private array $conditions, private array $triggers)
    {
    }

    /**
     * E8/2.20: the tests of a condition the engine checks — `compare` (2.12), `control`, `control_more`, `is`, `event`
     * looked back over this turn (E8/2.23.2), `has`, `named`, `empty`, `becomes` (E8/2.23.3), and
     * `all` / `any` joining them.
     *
     * @return list<ConditionHandler>
     */
    private static function conditions(): array
    {
        $leaves = [
            new CompareCondition(),
            new ControlCondition(),
            new ControlMoreCondition(),
            new IsCondition(),
            new EventCondition(), // E8/2.23.2: an event looked back over this turn
            new HasCondition(), // E8/2.23.3: « has {Go Solo} »
            new NamedCondition(), // E8/2.23.3: « is named "V" »
            new EmptyCondition(), // E8/2.23.3: « your fixer area is empty »
            new BecomesCondition(), // E8/2.23.3: « it becomes a min Gig »
        ];

        return [...$leaves, new CombinedCondition('all', $leaves), new CombinedCondition('any', $leaves)];
    }

    /** What the engine executes today. */
    public static function standard(): self
    {
        return self::of([
            new DrawHandler(),
            new DiscardHandler(),
            new TrashHandler(),
            new BottomDeckHandler(),
            new AddHandler(),
            new SearchHandler(),
            new LookAtHandler(),
            new RevealHandler(),
            new ReturnHandler(),
            new GiveHandler(),
            new PowerHandler('gain_power'),
            new PowerHandler('lose_power'),
            new DefeatHandler(),
            new OrientHandler('spend'),
            new OrientHandler('ready'),
            new AdjustHandler('adjust'),
            new AdjustHandler('increase'),
            new AdjustHandler('decrease'),
            new SetHandler(),
            new SwapHandler(),
            new RerollHandler(),
            new StealHandler(),
            new MoveHandler(),
            new PayHandler(),
            new CallHandler(),
            new PlayHandler(),
            new ChooseHandler(),
            new HaveHandler(),
            new IgnoreHandler(), // E8/2.23.3: « ignore the result »
            new UseHandler(), // E8/2.23.3: « may use {Go Solo} for -2 €$ this turn »
            new SellHandler(), // E8/2.23.5: « Sell the top card of your deck »
            new EquipHandler(), // E8/2.23.5: « Equip it only to another friendly Unit »
        ], self::conditions(), [
            new PlayTrigger(),
            new CallTrigger(),
            new AttackTrigger(),
            new DefeatedTrigger(),
        ]);
    }

    /**
     * @param list<VerbHandler>      $verbs
     * @param list<ConditionHandler> $conditions
     * @param list<TriggerHandler>   $triggers
     */
    public static function of(array $verbs, array $conditions, array $triggers): self
    {
        $byVerb = [];
        foreach ($verbs as $handler) {
            $byVerb[$handler->verb()] = $handler;
        }
        $byTest = [];
        foreach ($conditions as $handler) {
            $byTest[$handler->test()] = $handler;
        }
        $byKeyword = [];
        foreach ($triggers as $handler) {
            $byKeyword[$handler->keyword()] = $handler;
        }

        return new self($byVerb, $byTest, $byKeyword);
    }

    /** @return array<string, list<string>> by dimension, what `Coverage\EngineCapabilities` declares */
    public function capabilities(): array
    {
        $sorted = static function (array $names): array {
            $names = array_map('strval', array_keys($names));
            sort($names);

            return $names;
        };

        $genres = [] === $this->triggers ? [] : [LineGenre::Triggered->value];
        if ([] !== $this->verbs) {
            // E8/2.17: a Program's text resolves when played (4.14), the options of a choice with its line (10.31)
            array_push($genres, LineGenre::ChoiceOptions->value, LineGenre::ProgramEffect->value);
            $genres[] = LineGenre::Activated->value; // E8/2.19: 8.14, 10.18 — its cost read by `cost()`
            $genres[] = LineGenre::Persistent->value; // E8/2.20: 10.22 — its forms read by `persistentLine()`
            $genres[] = LineGenre::Replacement->value; // E8/2.21: 10.24 — its « would » read by `replacementLine()`
            $genres[] = LineGenre::Keyword->value; // E8/2.22: 11.26 — [its keywords](#les-mots-clefs)
        }

        return array_filter([
            'genre' => $genres,
            // E8/2.18: the triggers written in words, and the events the engine emits for them
            'trigger' => [] === $this->triggers ? [] : self::sortedList([
                ...array_keys($this->triggers),
                ...EventMatch::EVENTS,
                ...EventMatch::MOMENTS,
            ]),
            // E8/2.23.3: and the verbs a condition looks for among the instructions done (« If you trash them »)
            'event' => [] === $this->triggers ? [] : self::sortedList([...Occurrence::VERBS, ...EventCondition::DONE]),
            'keyword' => [] === $this->verbs ? [] : self::KEYWORDS,
            'node' => [] === $this->verbs ? [] : ['choice', 'delayed'],
            // E8/2.23.2: `attack` is only ever given for a while — « can't », « can », « must » —, read by the handler
            // the modality chooses ([`handler()`](#la-modalite)); `cost`, an activation's cost change, by `cost()`
            'verb' => [] === $this->verbs ? [] : self::sortedList([...$sorted($this->verbs), 'attack', 'cost']),
            'condition' => $sorted($this->conditions),
            // E8/2.23.2: and the moments within a duration a power applies at, read by `Card\CurrentPower` (10.23)
            'duration' => [] === $this->verbs ? [] : [
                ...array_map(static fn (EffectDuration $duration): string => $duration->value, Lasting::ENDED),
                ...array_map(static fn (EffectWhile $while): string => $while->value, EffectWhile::cases()),
            ],
        ], static fn (array $values): bool => [] !== $values);
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private static function sortedList(array $names): array
    {
        sort($names);

        return array_values(array_unique($names));
    }

    /**
     * <a id="la-modalite"></a>
     * E8/2.23.2, 10.23: the handler of an instruction — the one its modality chooses when it gives a prohibition, a
     * permission or an obligation for a while ([`RestrictionHandler`](Handler/RestrictionHandler.php#interdire)), the
     * one of its verb otherwise.
     */
    public function handler(Effect $node): VerbHandler
    {
        return RestrictionHandler::applies($node) && [] !== $this->verbs
            ? new RestrictionHandler()
            : $this->verb((string) $node->verb);
    }

    private function verb(string $verb): VerbHandler
    {
        return $this->verbs[$verb] ?? throw new \LogicException(sprintf('No handler executes the verb « %s ».', $verb));
    }

    public function condition(string $test): ConditionHandler
    {
        return $this->conditions[$test] ?? throw new \LogicException(sprintf('No handler checks « %s ».', $test));
    }

    public function trigger(string $keyword): ?TriggerHandler
    {
        return $this->triggers[$keyword] ?? null;
    }

    /** What of this line no handler reads, named — `null` when every node of it is read. */
    public function unread(AbilityLine $line): ?string
    {
        $ability = $line->ability;
        if (null === $ability) {
            // E8/2.17: the options of a choice are read with the line whose choice they fill (`ofLine`)
            $read = LineGenre::Keyword === $line->genre && [] === array_diff($line->keywords, self::KEYWORDS);

            return $read || (LineGenre::ChoiceOptions === $line->genre && null !== $line->ofLine) ? null : 'no ability';
        }
        if ($ability->quick && !\in_array($line->genre, [LineGenre::ProgramEffect, LineGenre::Activated], true)) {
            return '{Quick}'; // E8/2.22, 11.30.1: a Program played, or an effect activated, as a reaction
        }
        if (LineGenre::Persistent === $line->genre) {
            return $this->persistentUnread($line);
        }
        if (LineGenre::Replacement === $line->genre) {
            return $this->replacementUnread($line);
        }
        $unread = self::cost($line);
        if (null !== $unread) {
            return $unread;
        }
        foreach ($ability->triggers as $trigger) {
            if (null === $trigger->keyword) {
                $unread = [] === $this->triggers ? 'no trigger' : EventMatch::unread($trigger); // E8/2.18
                if (null !== $unread) {
                    return $unread;
                }
            } elseif (null === $this->trigger($trigger->keyword)) {
                return sprintf('the trigger « %s »', $trigger->text ?? $trigger->keyword);
            }
        }
        $unread = null === $ability->condition ? null : $this->conditionUnread($ability->condition);
        foreach ($ability->effects as $effect) {
            $unread ??= $this->instructionUnread($effect);
        }

        return $unread;
    }

    /**
     * <a id="un-cout-d-activation"></a>
     * E8/2.19, 10.19, 11.19, 11.20: the activation cost of an activated line, read when it is `{Spend}` (the card
     * itself, `spend: true`) with or without `N €$` (`eddies`) — every activated line of the corpus prints one of
     * these — a Gear's inherited `{Spend}` its holder (`spends: equipped_card_and_gear`, ADR 0559, E8/2.23.1), and a
     * cost change of the activation (« This effect costs -1 €$ … », E8/2.23.2) a form
     * [`ActivationCost`](ActivationCost.php#le-cout-d-une-activation) reads. A cost on another genre is named unread.
     */
    private static function cost(AbilityLine $line): ?string
    {
        $ability = $line->ability;
        if (null === $ability || (null === $ability->cost && LineGenre::Activated !== $line->genre)) {
            return null;
        }
        $cost = $ability->cost ?? [];
        $eddies = $cost['eddies'] ?? null;
        // E8/2.23.1, ADR 0559: a Gear's inherited {Spend} spends its holder (`Turn\ActivateAnEffect::spender()`)
        $spends = !isset($cost['spends'])
            || ('equipped_card_and_gear' === $cost['spends'] && 'equipped_card' === $line->bearer?->by);
        $read = LineGenre::Activated === $line->genre && true === ($cost['spend'] ?? null)
            && (null === $eddies || (\is_int($eddies) && $eddies >= 0))
            && $spends && [] === array_filter(
                $ability->costChanges,
                static fn (Effect $change): bool => null !== ActivationCost::unread($change),
            );

        return $read ? null : sprintf('the activation cost « %s »', $cost['text'] ?? '?');
    }

    /**
     * <a id="une-ligne-persistante"></a>
     * E8/2.20, 10.22: a persistent line a reader consults — every cost change read by
     * [`ProgramCost`](ProgramCost.php#le-cout-d-un-program) (« Play this Unit for -1 €$ for each … », paid, never
     * resolved, 11.1.2.1) and every instruction a form of
     * [`PersistentForms`](Persistent/PersistentForms.php#les-formes),
     * each condition read by a handler. Its verbs and durations are those forms, not verbs a handler resolves: the
     * register does not ask them of the verbs (`Coverage\EngineCoverage`).
     */
    public function persistentLine(AbilityLine $line): bool
    {
        return LineGenre::Persistent === $line->genre && null !== $line->ability
            && null === $this->persistentUnread($line);
    }

    /**
     * <a id="une-ligne-de-remplacement"></a>
     * E8/2.21, 10.24: a replacement line the engine reads —
     * [its « would » event](Replacement/ReplacementForms.php#les-formes) one it meets (a condition `event` or a
     * trigger written in words, read by the replacement and never by a condition handler nor heard as an event), and
     * each instruction read by its handler, `insteadOf: event` (« … instead ») being the replacement's, or « the Gig
     * isn't stolen », the action prevented. The register does not ask `condition:event` of it
     * (`Coverage\EngineCoverage`).
     */
    private function replacementUnread(AbilityLine $line): ?string
    {
        $ability = $line->ability ?? throw new \LogicException('A replacement line carries an ability.');
        $event = ReplacementForms::event($line);
        $headed = null !== $ability->cost || [] !== $ability->costChanges || null !== $ability->condition;
        if (null === $event || $headed) {
            return 'a replacement of another form';
        }
        $unread = ReplacementForms::eventUnread($event[1]);
        foreach ($ability->effects as $effect) {
            if (ReplacementForms::prevents($effect, $line)) {
                $linked = \in_array($effect->link, self::LINKS, true);
                $unread ??= $linked ? null : sprintf('« %s »: its link', $effect->text);
                continue;
            }
            $fields = $effect->fields;
            if (ReplacementForms::would($fields['condition'] ?? null)) {
                unset($fields['condition']);
            }
            if ('event' === ($fields['insteadOf'] ?? null)) {
                unset($fields['insteadOf']);
            }
            $read = new Effect(
                $effect->kind,
                $effect->text,
                $effect->verb,
                $effect->modality,
                $effect->link,
                $effect->effects,
                $effect->options,
                $effect->trigger,
                $fields,
            );
            $unread ??= $this->instructionUnread($read);
        }

        return $unread;
    }

    private function persistentUnread(AbilityLine $line): ?string
    {
        $ability = $line->ability ?? throw new \LogicException('A persistent line carries an ability.');
        $empty = [] === $ability->effects && [] === $ability->costChanges;
        if ([] !== $ability->triggers || null !== $ability->cost || $empty) {
            return 'a persistent line of another form';
        }
        $unread = null === $ability->condition ? null : $this->conditionUnread($ability->condition);
        foreach ([...$ability->costChanges, ...$ability->effects] as $index => $node) {
            $cost = $index < \count($ability->costChanges);
            $unread ??= $cost ? ProgramCost::unread($node) : PersistentForms::unread($node);
            $condition = $node->fields['condition'] ?? null;
            $unread ??= \is_array($condition) ? $this->conditionUnread(self::node($condition)) : null;
        }

        return $unread;
    }

    /** @param array<string, mixed> $condition */
    public function conditionUnread(array $condition): ?string
    {
        $test = $condition['test'] ?? null;
        if (!\is_string($test) || !isset($this->conditions[$test])) {
            return sprintf('the condition « %s »', \is_string($test) ? $test : '?');
        }

        return $this->conditions[$test]->unread($condition);
    }

    private function instructionUnread(Effect $effect): ?string
    {
        if (EffectKind::Instruction === $effect->kind && RestrictionHandler::applies($effect)) { // E8/2.23.2
            $condition = $effect->fields['condition'] ?? null;
            $unread = \in_array($effect->link, self::LINKS, true) ? null : sprintf('« %s »: its link', $effect->text);
            $unread ??= \is_array($condition) ? $this->conditionUnread(self::node($condition)) : null;

            return $unread ?? (new RestrictionHandler())->unread($effect);
        }
        $linked = \in_array($effect->link, self::LINKS, true) || BottomDeckHandler::afterPlay($effect); // E8/2.23.5
        $modal = \in_array($effect->modality, self::MODALITIES, true) || EquipHandler::narrows($effect);
        if (!$linked || !$modal) {
            return sprintf('« %s »: its link or its modality', $effect->text);
        }
        if (EffectKind::Choice === $effect->kind) {
            return $this->choiceUnread($effect);
        }
        if (EffectKind::Delayed === $effect->kind) {
            return $this->delayedUnread($effect);
        }
        if (EffectKind::Instruction !== $effect->kind) {
            return sprintf('the node « %s »', $effect->kind->value);
        }
        if (null === $effect->verb || !isset($this->verbs[$effect->verb])) {
            return sprintf('the verb « %s »', $effect->verb ?? '?');
        }
        $condition = $effect->fields['condition'] ?? null;
        $unread = \is_array($condition) ? $this->conditionUnread(self::node($condition)) : null;
        $unread ??= $this->verbs[$effect->verb]->unread($effect);
        foreach (GivenEffects::is($effect) ? $effect->options : [] as $option) { // E8/2.23.2: « these effects »
            foreach ($option as $given) {
                $unread ??= $this->instructionUnread($given);
            }
        }

        return $unread;
    }

    /** E8/2.17, 10.31: a choice of the modes read, its chooser a player, each option read in full. */
    private function choiceUnread(Effect $choice): ?string
    {
        if (!\in_array($choice->fields['mode'] ?? null, self::CHOICES, true)) {
            return sprintf('« %s »: its mode', $choice->text);
        }
        $condition = $choice->fields['condition'] ?? null;
        $unread = \is_array($condition) ? $this->conditionUnread(self::node($condition)) : null;
        foreach ($choice->options as $option) {
            foreach ($option as $effect) {
                $unread ??= $this->instructionUnread($effect);
            }
        }

        return $unread;
    }

    /**
     * E8/2.17, 8.16.1: a trigger an effect creates at a moment of the turn the end of the turn takes, its condition
     * checked when it is created (`checkedAt: resolution`) — or, an event since the resolution, when it fires
     * (E8/2.23.3, [`EventCondition`](Handler/EventCondition.php#depuis-la-resolution)) —, its effects read in full.
     * « The next time … this turn » waits for an event ([`Awaited`](Event/Awaited.php#la-prochaine-fois), E8/2.23.3).
     */
    private function delayedUnread(Effect $delayed): ?string
    {
        $trigger = $delayed->trigger;
        $timed = null !== $trigger && \in_array($trigger->timing, self::TIMINGS, true) && null === $trigger->event;
        if (!$timed && (null === $trigger || null !== Awaited::unread($trigger))) {
            return sprintf('« %s »: its moment', $delayed->text);
        }
        $condition = $delayed->fields['condition'] ?? null;
        $fires = \is_array($condition) && null !== EventCondition::since($condition);
        if (\is_array($condition) && 'resolution' !== ($condition['checkedAt'] ?? null) && !$fires) {
            return sprintf('« %s »: a condition checked when it fires', $delayed->text);
        }
        $unread = \is_array($condition) ? $this->conditionUnread(self::node($condition)) : null;
        foreach ($delayed->effects as $effect) {
            $unread ??= $this->instructionUnread($effect);
        }

        return $unread;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function node(array $node): array
    {
        $fields = [];
        foreach ($node as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }
}
