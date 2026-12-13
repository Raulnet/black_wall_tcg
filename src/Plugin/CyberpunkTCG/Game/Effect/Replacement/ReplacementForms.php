<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Replacement;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-formes"></a>
 * The forms of a replacement line the engine reads — cyberpunk E8/2.21, 10.24: **the event it waits for is written
 * with « would »** (`event.would`), either as the condition of its first instruction (« If this Unit would be defeated,
 * defeat its "DEADMAN TRANSMITTER" instead »: `effects.0.condition.event`) or as its one trigger written in words
 * (« When a rival Unit would steal a Gig, … »: `triggers.0.event`). That event is what the replacement replaces — not
 * a condition a handler checks, nor a trigger that becomes pending (10.25: it applies before the action, which then
 * does not happen).
 *
 * The events read: `defeat`, passive, of « this Unit » of a Gear's line (its holder) or of « a friendly / rival Unit »;
 * `steal` of « a Gig » by « a friendly / rival Unit ». **What replaces the action** is the last instruction of the line:
 * an instruction done there is the replacement applied — « defeat its "DEADMAN TRANSMITTER" instead », « defeat this
 * Legend instead » (`insteadOf: event`) — and « the Gig isn't stolen » (`modality: cannot`, the event's verb, passive)
 * is the action prevented, which needs no handler.
 */
final class ReplacementForms
{
    private const array EVENT_KEYS = ['kind', 'verbs', 'actor', 'target', 'passive', 'would', 'text'];

    /**
     * The event the line replaces and the place of its target, `null` when the line has none written with « would ».
     *
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    public static function event(AbilityLine $line): ?array
    {
        $ability = $line->ability;
        if (null === $ability) {
            return null;
        }
        $trigger = $ability->triggers[0] ?? null;
        if (null !== $trigger) {
            $event = $trigger->event ?? [];

            return 1 === \count($ability->triggers) && true === ($event['would'] ?? null) && 'when' === $trigger->timing
                ? ['triggers.0.event', $event] : null;
        }
        $condition = $ability->effects[0]->fields['condition'] ?? null;

        return self::would($condition) ? ['effects.0.condition.event', self::fields($condition['event'])] : null;
    }

    /** Whether a condition is a « would » event — read by the replacement, not by a condition handler. */
    public static function would(mixed $condition): bool
    {
        return \is_array($condition) && 'event' === ($condition['test'] ?? null)
            && \is_array($condition['event'] ?? null) && true === ($condition['event']['would'] ?? null);
    }

    /**
     * What of the event no matching reads, `null` when all of it is.
     *
     * @param array<string, mixed> $event
     */
    public static function eventUnread(array $event): ?string
    {
        $text = sprintf('the replaced event « %s »', (string) ($event['text'] ?? '?'));
        $verbs = $event['verbs'] ?? null;
        if ([] !== array_diff(array_keys($event), self::EVENT_KEYS) || !\is_array($verbs) || 1 !== \count($verbs)) {
            return $text;
        }
        $target = self::fields($event['target'] ?? null);
        $actor = self::fields($event['actor'] ?? null);
        $read = match ($verbs[0]) {
            'defeat' => true === ($event['passive'] ?? null) && [] === $actor && self::piece($target),
            'steal' => self::unit($actor) && ['gig'] === ($target['types'] ?? null) && !isset($target['ref'])
                && !isset($target['allegiance']),
            default => false,
        };

        return $read ? null : $text;
    }

    /** « the Gig isn't stolen »: the action of the event prevented — `cannot`, passive, the event's own verb. */
    public static function prevents(Effect $node, AbilityLine $line): bool
    {
        $event = self::event($line);

        return null !== $event && EffectKind::Instruction === $node->kind && 'cannot' === $node->modality
            && true === ($node->fields['passive'] ?? null) && \in_array($node->verb, (array) $event[1]['verbs'], true);
    }

    /** 10.26: a replacement is optional when one of its instructions is « may ». */
    public static function optional(AbilityLine $line): bool
    {
        foreach ($line->ability->effects ?? [] as $effect) {
            if ('may' === $effect->modality) {
                return true;
            }
        }

        return false;
    }

    /** The place of the instruction that replaces: the last one of the line — done there, the replacement applied. */
    public static function replacing(AbilityLine $line): string
    {
        return 'effects.' . max(0, \count($line->ability->effects ?? []) - 1);
    }

    /**
     * Whether `$action` is the event of the line whose piece `$self` (« this »: a Gear's holder) `$controller`
     * controls.
     *
     * @param array<string, mixed> $event
     */
    public static function meets(
        array $event,
        Action $action,
        int $controller,
        string $self,
        GameState $state,
        CharacteristicsReader $cards,
    ): bool {
        if (!\in_array($action->verb, (array) ($event['verbs'] ?? []), true)) {
            return false;
        }
        if ('steal' === $action->verb) {
            $actor = self::fields($event['actor'] ?? null);

            return null !== $action->actor && null !== $action->die
                && self::side($actor, $controller, $state->controllerOf($action->actor))
                && self::isUnit($state, $cards, $action->actor);
        }
        $target = self::fields($event['target'] ?? null);
        if ('this' === ($target['ref'] ?? null)) {
            return $action->card === $self;
        }

        return null !== $action->card && self::side($target, $controller, $action->seat)
            && self::isUnit($state, $cards, $action->card);
    }

    /** @param array<string, mixed> $target « this Unit » of a Gear's line, or « a friendly / rival Unit » */
    private static function piece(array $target): bool
    {
        if (isset($target['ref'])) {
            return 'this' === $target['ref'] && 'equipped_card' === ($target['designates'] ?? null);
        }

        return self::unit($target);
    }

    /** @param array<string, mixed> $node « a friendly Unit », « a rival Unit » */
    private static function unit(array $node): bool
    {
        return ['unit'] === ($node['types'] ?? null) && 'a' === ($node['quantifier'] ?? null)
            && \in_array($node['allegiance'] ?? null, ['friendly', 'rival'], true)
            && [] === array_diff(array_keys($node), ['quantifier', 'allegiance', 'types', 'text']);
    }

    /** @param array<string, mixed> $node */
    private static function side(array $node, int $controller, ?int $seat): bool
    {
        return null !== $seat && ('friendly' === ($node['allegiance'] ?? null)) === ($seat === $controller);
    }

    /** E8/2.23.9: whether the piece `$id` is a Unit where it stands — a Legend of the field also is (4.2.1). */
    private static function isUnit(GameState $state, CharacteristicsReader $cards, string $id): bool
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (null === $zone) {
                continue;
            }
            foreach ($seat->cards($zone) as $card) {
                if ($card->id === $id) {
                    return $cards->characteristics($card->card)->isUnitIn($zone);
                }
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private static function fields(mixed $node): array
    {
        $fields = [];
        foreach (\is_array($node) ? $node : [] as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }
}
