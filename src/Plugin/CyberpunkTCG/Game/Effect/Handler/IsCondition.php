<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="is"></a>
 * « this Unit is spent », « it's equipped », « it's a Program », « a friendly d4 is a min Gig », « all friendly
 * Legends are face-up » — cyberpunk E8/2.20: what a piece IS now, read when the condition is checked (10.3.3).
 *
 * **The subject** is a card named — « this » (the source, a Gear's « this Unit » its holder), or a pronoun
 * (`it`, `that`) whose antecedent is « this » or an earlier instruction of the line (« Trash the top card of your
 * deck. If it's a Program », what that instruction acted on) — or pieces described, counted by {@see Counting}:
 * `a` one at least, `at_least` N, `all` every one (`whenNone` false: none is no « all »).
 * **The object** says what it is: its states (ready, spent, face-up, equipped…), its types, its tags. A named card is
 * none of them when it is nowhere (10.6.1); its tags are « one of them » (« an AI, DRONE, or VEHICLE », 3.13);
 * « the chosen type » (Misty, E8/2.23.1) is the card type a `choose` of the line chose.
 */
final readonly class IsCondition implements ConditionHandler
{
    private const array OBJECT = ['quantifier', 'text', 'states', 'types', 'tags'];
    private const array STATES = ['ready', 'spent', 'face_up', 'face_down', 'equipped', 'unequipped'];

    public function test(): string
    {
        return 'is';
    }

    public function unread(array $condition): ?string
    {
        $subject = $condition['subject'] ?? null;
        $object = $condition['object'] ?? null;
        if (\is_array($object) && isset($object['dice'])) {
            return null === self::shapes($condition) ? 'is: its shape' : null; // E8/2.23.3: « If it's a d20 »
        }
        if (\is_array($object) && self::chosenType($object) && \is_array($subject) && null !== self::named($subject)) {
            return null; // E8/2.23.1: « If it's the chosen type » (Misty), the card type a `choose` of the line chose
        }
        if (!\is_array($subject) || !\is_array($object)
            || [] !== array_diff(array_map('strval', array_keys($object)), self::OBJECT)) {
            return 'is: its object';
        }
        if (null !== self::named($subject)) {
            foreach ((array) ($object['states'] ?? []) as $state) {
                if (!\in_array($state, self::STATES, true)) {
                    return sprintf('is: the state « %s »', \is_string($state) ? $state : '?');
                }
            }

            return null;
        }
        if (!\in_array($subject['quantifier'] ?? null, ['a', 'all', 'at_least'], true)) {
            return 'is: its subject';
        }

        $alone = 'all' === $subject['quantifier'] ? Counting::unread(self::merged($subject, [])) : null;

        return null === $alone && null === Counting::unread(self::merged($subject, $object)) ? null : 'is: its subject';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $subject = (array) $condition['subject'];
        $object = (array) $condition['object'];
        $shapes = self::shapes($condition);
        if (null !== $shapes) {
            $dice = $context->bound($shapes[0])->dice ?? [];
            $other = array_filter($dice, static fn ($die): bool => !\in_array($die->shape->value, $shapes[1], true));

            return [] !== $dice && [] === $other;
        }
        if (self::chosenType($object)) {
            $type = self::chosen($context);
            if (null === $type) {
                return false; // 10.6.1: no type was chosen
            }
            $object = ['types' => [strtolower($type->value)]];
        }
        $named = self::named($subject);
        if (null !== $named) {
            $ids = $this->ids($context, $named, $subject);

            $not = array_filter($ids, fn (string $id): bool => !$this->is($context, $id, $object));

            return [] !== $ids && [] === $not;
        }
        $are = Counting::count($context, self::merged($subject, $object));
        if ('all' === $subject['quantifier']) {
            $all = Counting::count($context, self::merged($subject, []));

            return $all === $are && ($all > 0 || false !== ($condition['whenNone'] ?? true));
        }

        return match ($subject['quantifier']) {
            'at_least' => $are >= (int) ($subject['count'] ?? 1),
            default => $are >= 1,
        };
    }

    /**
     * « if 5 or more friendly Units and/or Legends are equipped, ready them »: the pieces described that are what the
     * object says — what a pronoun whose antecedent is the subject of the condition designates (E8/2.20).
     *
     * @param array<mixed> $condition
     *
     * @return list<string>
     */
    public static function described(Resolving $context, array $condition): array
    {
        $subject = (array) ($condition['subject'] ?? []);

        return 'is' !== ($condition['test'] ?? null) || null !== self::named($subject)
            ? []
            : Counting::pieces($context, self::merged($subject, (array) ($condition['object'] ?? [])));
    }

    /**
     * E8/2.23.3: « If it's a d20 » (Kerry Eurodyne) — the Gig a trigger bound (`it`, antecedent
     * `triggers.N.event.target`) is of one of these shapes (6.1.1): the place of the binding and the shapes, `null`
     * for another form.
     *
     * @param array<mixed> $condition
     *
     * @return array{0: string, 1: list<string>}|null
     */
    private static function shapes(array $condition): ?array
    {
        $subject = $condition['subject'] ?? null;
        $object = $condition['object'] ?? null;
        $at = \is_array($subject) && 'it' === ($subject['ref'] ?? null) ? ($subject['antecedent']['at'] ?? null) : null;
        $read = \is_string($at) && 1 === preg_match('/^triggers\.\d+\.event\.target$/', $at) && \is_array($object)
            && [] === array_diff(array_map('strval', array_keys($object)), ['quantifier', 'dice', 'text'])
            && \is_array($object['dice'] ?? null);

        return $read ? [$at, array_values(array_map('strval', $object['dice']))] : null;
    }

    /** @param array<mixed> $object « the chosen type »: `ref: chosen` of a card type */
    private static function chosenType(array $object): bool
    {
        return 'chosen' === ($object['ref'] ?? null) && ['card_type'] === ($object['types'] ?? null)
            && [] === array_diff(array_map('strval', array_keys($object)), ['ref', 'types', 'text']);
    }

    /** The card type the `choose` of the line chose (`Effect\Handler\ChooseHandler`), `null` when none was. */
    private static function chosen(Resolving $context): ?CardType
    {
        foreach ($context->ability->effects as $index => $effect) {
            $place = sprintf('effects.%d.target', $index);
            $option = 'choose' === $effect->verb ? $context->bound($place)?->option : null;
            if (null !== $option) {
                return CardType::cases()[$option] ?? null;
            }
        }

        return null;
    }

    /**
     * `this` for the source, `antecedent` for an earlier instruction's pieces, `null` for pieces described.
     *
     * @param array<mixed> $subject
     */
    private static function named(array $subject): ?string
    {
        $ref = $subject['ref'] ?? null;
        if ('this' === $ref) {
            return 'this';
        }
        if (!\in_array($ref, ['it', 'that'], true) || !\is_array($subject['antecedent'] ?? null)) {
            return null;
        }
        $antecedent = $subject['antecedent'];
        if ('this' === ($antecedent['ref'] ?? null)) {
            return 'this';
        }

        return str_starts_with((string) ($antecedent['at'] ?? ''), 'effects.') ? 'antecedent' : null;
    }

    /**
     * @param array<mixed> $subject
     *
     * @return list<string>
     */
    private function ids(Resolving $context, string $named, array $subject): array
    {
        if ('this' === $named) {
            $designates = $subject['designates'] ?? $subject['antecedent']['designates'] ?? null;
            if ('equipped_card' !== $designates) {
                return [$context->effect()->source->id];
            }
            $holder = Designated::holder($context);

            return null === $holder ? [] : [$holder];
        }
        $node = new Effect(EffectKind::Instruction, '', fields: ['target' => $subject]);
        $fields = [];
        foreach ($subject as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return Designated::referredBy($context, $node, $fields);
    }

    /** @param array<mixed> $object */
    private function is(Resolving $context, string $id, array $object): bool
    {
        foreach ($context->state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (null === $zone) {
                continue;
            }
            foreach ($seat->cards($zone) as $card) {
                if ($card->id === $id) {
                    return $this->typed($context, $card, $zone, $object)
                        && self::stated($card, $seat->cards($zone), (array) ($object['states'] ?? []));
                }
            }
        }

        return false;
    }

    /** @param array<mixed> $object */
    private function typed(Resolving $context, CardInstance $card, ZoneKind $zone, array $object): bool
    {
        $read = $context->cards->characteristics($card->card);
        foreach ((array) ($object['types'] ?? []) as $type) {
            $holds = match ($type) {
                'unit' => $read->isUnitIn($zone),
                'card' => true,
                default => CardType::tryFrom(ucfirst((string) $type)) === $read->type,
            };
            if (!$holds) {
                return false;
            }
        }

        $tags = array_map(
            static fn (mixed $tag): string => mb_strtolower((string) $tag),
            (array) ($object['tags'] ?? []),
        );

        // E8/2.23.1, 3.13: « an AI, DRONE, or VEHICLE » — one of the tags named, case aside
        return [] === $tags || [] !== array_intersect($tags, array_map('mb_strtolower', $read->tags));
    }

    /**
     * @param list<CardInstance> $area
     * @param array<mixed>       $states
     */
    private static function stated(CardInstance $card, array $area, array $states): bool
    {
        $equipped = [] !== array_filter($area, static fn (CardInstance $gear): bool => $gear->equippedTo === $card->id);
        foreach ($states as $state) {
            $holds = match ($state) {
                'ready' => Readiness::Ready === $card->readiness,
                'spent' => Readiness::Spent === $card->readiness,
                'face_up' => $card->faceUp,
                'face_down' => !$card->faceUp,
                'equipped' => $equipped,
                default => !$equipped,
            };
            if (!$holds) {
                return false;
            }
        }

        return true;
    }

    /**
     * The subject described, what the object says it is added to it.
     *
     * @param array<mixed> $subject
     * @param array<mixed> $object
     *
     * @return array<mixed>
     */
    private static function merged(array $subject, array $object): array
    {
        $merged = $subject;
        unset($merged['whenNone']);
        foreach (['states', 'types', 'tags'] as $key) {
            if (isset($object[$key])) {
                $merged[$key] = [...(array) ($merged[$key] ?? []), ...(array) $object[$key]];
            }
        }
        if (isset($merged['types'])) {
            $merged['types'] = array_values(array_unique((array) $merged['types']));
        }

        return $merged;
    }
}
