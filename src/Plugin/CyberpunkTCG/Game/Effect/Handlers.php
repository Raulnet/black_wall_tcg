<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\AddHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\AdjustHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\AttackTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\BottomDeckHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CallTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CompareCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DefeatedTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DefeatHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DiscardHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DrawHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\GiveHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\LookAtHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\MoveHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\OrientHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PlayTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PowerHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RerollHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\ReturnHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RevealHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SearchHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SetHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\StealHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\SwapHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\TrashHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;

/**
 * <a id="le-registre-des-gestionnaires"></a>
 * The register of the handlers — cyberpunk E8/2.12: one {@see VerbHandler} per verb, one {@see ConditionHandler} per
 * test, one {@see TriggerHandler} per trigger keyword. **What the engine executes is what is registered here**:
 * `Coverage\EngineCapabilities::declared()` is `capabilities()` of `standard()`, so a fiche that adds a verb adds its
 * handler to `standard()` and the register of the engine follows (`make cyberpunk-engine-coverage`).
 *
 * The genre `triggered` is declared once a trigger is; `activated`, `static`, `replacement` wait for their fiches
 * (2.14, 2.15, 2.17). **A line is executed only if every node of it is read**: its capabilities declared (the
 * register's verdict, `Coverage\EngineCoverage`) and every form of them read (`unread()`, `null`) — a guard test sweeps
 * the corpus so that the two never part.
 *
 * What the executor reads itself, beside the handlers: the links `then`, `also`, `if_you_do`, `otherwise`, `instead`
 * (10.2) — `after` is not read —; the modalities `may` (asked, 2.1.1) and `must` — `can`, `cannot`, `only` are not
 * read —; an instruction's own condition (10.3.3). A cost, a cost change, `{Quick}`, a `choice`, a `delayed` node are
 * not read yet.
 *
 * **The durations a verb may give** are those whose end the engine takes ([`Lasting::ENDED`](Lasting.php#les-durees),
 * E8/2.15): declared with the verbs, so that a line giving another one stays skipped, its cause `duration`.
 */
final readonly class Handlers
{
    private const array LINKS = [null, 'then', 'also', 'if_you_do', 'otherwise', 'instead'];
    private const array MODALITIES = [null, 'may', 'must'];

    /**
     * @param array<string, VerbHandler>      $verbs
     * @param array<string, ConditionHandler> $conditions
     * @param array<string, TriggerHandler>   $triggers
     */
    private function __construct(private array $verbs, private array $conditions, private array $triggers)
    {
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
        ], [new CompareCondition()], [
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

        return array_filter([
            'genre' => [] === $this->triggers ? [] : [LineGenre::Triggered->value],
            'trigger' => $sorted($this->triggers),
            'verb' => $sorted($this->verbs),
            'condition' => $sorted($this->conditions),
            'duration' => [] === $this->verbs ? [] : array_map(
                static fn (EffectDuration $duration): string => $duration->value,
                Lasting::ENDED,
            ),
        ], static fn (array $values): bool => [] !== $values);
    }

    public function verb(string $verb): VerbHandler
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
            return 'no ability';
        }
        if (null !== $ability->cost || [] !== $ability->costChanges || $ability->quick) {
            return 'a cost or {Quick}';
        }
        foreach ($ability->triggers as $trigger) {
            if (null === $trigger->keyword || null === $this->trigger($trigger->keyword)) {
                return sprintf('the trigger « %s »', $trigger->text ?? $trigger->keyword ?? '?');
            }
        }
        $unread = null === $ability->condition ? null : $this->conditionUnread($ability->condition);
        foreach ($ability->effects as $effect) {
            $unread ??= $this->instructionUnread($effect);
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
        if (EffectKind::Instruction !== $effect->kind) {
            return sprintf('the node « %s »', $effect->kind->value);
        }
        if (!\in_array($effect->link, self::LINKS, true) || !\in_array($effect->modality, self::MODALITIES, true)) {
            return sprintf('« %s »: its link or its modality', $effect->text);
        }
        if ('instead' === $effect->link && 'may' === $effect->modality) {
            // E8/2.15: « You may defeat 2 instead » asks before the instruction it replaces, which the executor does
            // not — the one line that prints it is a Program's (Bonnie and Clyde, the fiche 2.17)
            return sprintf('« %s »: a « may … instead »', $effect->text);
        }
        if (null === $effect->verb || !isset($this->verbs[$effect->verb])) {
            return sprintf('the verb « %s »', $effect->verb ?? '?');
        }
        $condition = $effect->fields['condition'] ?? null;
        $unread = \is_array($condition) ? $this->conditionUnread(self::node($condition)) : null;

        return $unread ?? $this->verbs[$effect->verb]->unread($effect);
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
