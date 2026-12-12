<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\PersistentForms;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\StealFilter;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;

/**
 * <a id="interdire"></a>
 * A prohibition, a permission or an obligation given for a while — cyberpunk E8/2.23.2, 10.23, FAQ A58, A294: the
 * handler **chosen by the modality** (`cannot`, `can`, or `must` with a duration — `Effect\Handlers::of()`), whatever
 * the verb, since the instruction does not perform its verb: it writes an effect with a duration (`effects.lasting`,
 * its `amount` `null`, the node at `at` saying what it forbids) naming the pieces its role designates — chosen (« a
 * rival Unit »), referred (« It »), or none for a class (« rival Units »), read at each reading. It outlives its source
 * (FAQ A58, A294) and ends by `Effect\Lasting`; [`Restrictions`](../Restriction/Restrictions.php#le-lecteur) reads it.
 *
 * The forms read, each with its reader:
 *
 * - `attack` `cannot` — « A rival Unit can't attack until your next turn »: `AttackPermits::forbidding()`;
 * - `attack` `can` — « It can attack rival Units this turn », « … spent rival Units the turn it's played »:
 *   `AttackPermits::grants()`, the Lag lifted against a spent rival Unit (FAQ A304);
 * - `attack` `can`, `bound` — « The next time this Unit attacks this turn, it may attack ready Units »:
 *   `AttackPermits::grants()`, ended by that attack (`Effect\Lasting::attacked()`, ADR 0543);
 * - `attack` `must`, `next_turn` — « A rival Unit must attack next turn if it can »: `Request\Turn\PassRules` (FAQ
 *   A92, A93);
 * - `ready` `cannot` — « a rival Unit can't ready until your next turn »: `Turn\StartPhaseSteps`, `OrientHandler`;
 * - `defeat` `cannot`, passive, in a fight — « A friendly Unit can't be defeated in a fight this turn »: `Turn\Fight`
 *   (11.4.2.3.4);
 * - `defeat` `cannot`, its actor the Unit « the next time » awaits — « it doesn't defeat the opposing friendly Unit »
 *   ([a bound](../EffectNodes.php#une-borne), ADR 0702): `Turn\Fight`, ended by that Unit's next fight
 *   (`Effect\Lasting::fought()`);
 * - `steal` `cannot` — « rival Units can't steal friendly Gigs with value higher than their power »: `StealRules`,
 *   `AttackReading`, `StealHandler`.
 *
 * No piece designated, nothing is written and nothing is bound (FAQ A184: « you will do as much as you can »).
 */
final readonly class RestrictionHandler implements VerbHandler
{
    private const array KEYS = ['kind', 'verb', 'text', 'modality', 'link', 'condition', 'actor', 'target', 'duration',
        'passive', 'inFight', 'bound'];

    private const array WHILE_IN_FORCE = ['this_turn', 'until_your_next_turn'];

    /** Whether the node is one this handler takes instead of its verb's: a modality it gives for a while. */
    public static function applies(Effect $node): bool
    {
        return \in_array($node->modality, ['can', 'cannot'], true)
            || ('must' === $node->modality && isset($node->fields['duration']));
    }

    public function verb(): string
    {
        return 'restriction';
    }

    public function unread(Effect $node): ?string
    {
        $extra = array_diff(array_keys($node->fields), self::KEYS);
        $role = self::role($node);
        $piece = Designated::role($node, $role);
        if ([] !== $extra || !self::designates($piece, $node)) {
            return sprintf('« %s »: its link or its modality', $node->text);
        }

        return self::formRead($node) ? null : sprintf('« %s »: its link or its modality', $node->text);
    }

    public function roles(Effect $node): array
    {
        $role = self::role($node);

        return null === TargetSpan::of(Designated::role($node, $role)) ? [] : [$role];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $role = self::role($node);
        $piece = Designated::role($node, $role) ?? [];
        $class = null === TargetSpan::of($piece) && !isset($piece['ref']);
        $cards = $class ? [] : (new Designated($context))->cards($context, self::piece($node), $at, $role);
        $duration = self::nextAttack($node->fields) || self::spares($node->fields)
            ? EffectDuration::NextTimeThisTurn
            : EffectDuration::from((string) ($node->fields['duration'] ?? ''));
        if (!$class && [] === $cards) {
            return new Resolved($context->state, null);
        }
        $effect = $context->effect();
        $lasting = new LastingEffect(
            $effect->source,
            $effect->controller,
            $effect->line,
            $at,
            $cards,
            null,
            $duration,
            null,
            $context->state->turn,
        );
        $effects = $context->state->effects;

        return new Resolved(
            $context->state->withEffects($effects->withLasting([...$effects->lasting, $lasting])),
            new Binding($at, $cards),
            ['restricted' => [
                'cards' => $cards,
                'verb' => $node->verb,
                'modality' => $node->modality,
                'duration' => $duration->value,
            ]],
        );
    }

    /**
     * E8/2.23.2, ADR 0543: « The next time this Unit attacks this turn, it may attack ready Units » — « it » is the
     * actor of its `bound` event, « this Unit », read in its place.
     */
    private static function piece(Effect $node): Effect
    {
        $actor = $node->fields['bound']['event']['actor'] ?? null;
        if (!self::nextAttack($node->fields) || !\is_array($actor)) {
            return $node;
        }

        return new Effect(
            $node->kind,
            $node->text,
            $node->verb,
            $node->modality,
            $node->link,
            $node->effects,
            $node->options,
            $node->trigger,
            ['actor' => $actor] + $node->fields,
        );
    }

    /**
     * A permission bound to the next attack of « this Unit » this turn (ADR 0543): `bound`, its timing
     * `next_time_this_turn`, its event that Unit's `attack`.
     *
     * @param array<string, mixed> $fields
     */
    public static function nextAttack(array $fields): bool
    {
        $bound = $fields['bound'] ?? null;
        $event = \is_array($bound) ? ($bound['event'] ?? null) : null;

        return \is_array($event) && 'next_time_this_turn' === ($bound['timing'] ?? null)
            && ['attack'] === ($event['verbs'] ?? null) && 'this' === ($event['actor']['ref'] ?? null)
            && [] === array_diff(array_keys($event), ['kind', 'verbs', 'actor', 'text']);
    }

    /**
     * E8/2.23.3, ADR 0702: « it doesn't defeat the opposing friendly Unit » — no duration of its own, its actor the
     * Unit the created trigger awaits (`effects.N.trigger.event.actor`), what it does not defeat « the opposing » Unit.
     *
     * @param array<string, mixed> $fields
     */
    public static function spares(array $fields): bool
    {
        $at = $fields['actor']['antecedent']['at'] ?? null;

        return !isset($fields['duration'])
            && 'it' === ($fields['actor']['ref'] ?? null)
            && \is_string($at) && 1 === preg_match('/^effects\.\d+\.trigger\.event\.actor$/', $at)
            && 'opposing' === ($fields['target']['ref'] ?? null);
    }

    /** The role naming the pieces it is about: the one defeated for a passive « can't be defeated », else the actor. */
    public static function role(Effect $node): string
    {
        return true === ($node->fields['passive'] ?? null) ? 'target' : 'actor';
    }

    private static function formRead(Effect $node): bool
    {
        $fields = $node->fields;
        $duration = $fields['duration'] ?? null;
        $target = $fields['target'] ?? null;
        $lasting = \in_array($duration, self::WHILE_IN_FORCE, true);

        return match ($node->verb . ':' . $node->modality) {
            'attack:cannot', 'ready:cannot' => $lasting && null === $target,
            'attack:must' => 'next_turn' === $duration && null === $target,
            'attack:can' => self::permission($duration, $target)
                || (null === $duration && self::nextAttack($fields) && self::readyUnits($target)),
            'defeat:cannot' => ('this_turn' === $duration && true === ($fields['inFight'] ?? null))
                || self::spares($fields),
            'steal:cannot' => $lasting && null === StealFilter::unread($node),
            default => false,
        };
    }

    /** « may attack ready Units »: rival ones by rule (9.3.2.1, `allegianceByRule`, FAQ Q277). */
    private static function readyUnits(mixed $target): bool
    {
        return \is_array($target) && ['unit'] === ($target['types'] ?? null)
            && ['ready'] === ($target['states'] ?? null)
            && 'rival' === ($target['allegianceByRule']['allegiance'] ?? null)
            && [] === array_diff(array_keys($target), ['types', 'states', 'allegianceByRule', 'text']);
    }

    /** « can attack rival Units this turn », « can attack spent rival Units the turn it's played » (FAQ A304). */
    private static function permission(mixed $duration, mixed $target): bool
    {
        $rivalUnits = \is_array($target) && ['unit'] === ($target['types'] ?? null)
            && 'rival' === ($target['allegiance'] ?? null);
        if (!$rivalUnits) {
            return false;
        }
        $states = $target['states'] ?? null;

        return ('this_turn' === $duration && null === $states && PersistentForms::rivalUnits($target))
            || ('turn_played' === $duration && ['spent'] === $states);
    }

    /**
     * The piece it is about: chosen (« a rival Unit »), referred to an earlier instruction (« It »), or a class of the
     * steal (« rival Units », « rival Legends »).
     *
     * @param array<string, mixed>|null $piece
     */
    private static function designates(?array $piece, Effect $node): bool
    {
        if (null === $piece) {
            return false;
        }
        if (isset($piece['ref'])) {
            return \in_array($piece['ref'], ['it', 'them'], true) && isset($piece['antecedent']);
        }
        if (null !== TargetSpan::of($piece)) {
            return 'a' === ($piece['quantifier'] ?? null) && ['unit'] === ($piece['types'] ?? null)
                && [] === array_diff(array_keys($piece), ['quantifier', 'allegiance', 'types', 'text']);
        }

        return 'steal' === $node->verb && null !== ($piece['allegiance'] ?? null)
            && [] === array_diff(array_keys($piece), ['allegiance', 'types', 'text']);
    }
}
