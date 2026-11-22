<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The FORMS of the instructions that act on a card of the field, as the artefact writes them — and the gap for any
 * other form. What they designate is `FieldTargets`'; what they do is `FieldVerbs`'.
 *
 * <a id="les-formes"></a>
 * | instruction | form read | rule |
 * |---|---|---|
 * | `ko` | a Character of the field, no zone, no state | 10.2.1.2 |
 * | `rest`, `set_active` | a Leader, Character or Stage of the field, or the seat's DON!! of the cost area | 4.4.1 |
 * | `give_modifier` | a modifier `power_*` / `cost_*` of a fixed signed value, and its duration | 2.6.3, 2.7.6 |
 * | predicate `gains` | the same modifier, and / or effect keywords granted (`grants`), and its duration | 10.1 |
 * | `return` | a Character or a Stage of the field, `to` its owner's hand or the bottom of its owner's deck | 3.1.6 |
 *
 * <a id="la-duree"></a>
 * **The duration** of a modifier or a keyword granted is one of the three the Règles complètes make expire
 * (`State/EffectDuration`): any other is « durée sans règle », and an instruction of an automatic or activated effect
 * with NO duration is « durée absente » — nothing says when it ends. A modifier whose value is a `Count` is « valeur
 * calculée » here: an effect in progress by a Count is counted at each read, and none of the decks resolves one.
 */
#[Draft]
final class FieldVerbForms
{
    public const array VERBS = ['ko', 'rest', 'set_active', 'give_modifier', self::SET_VALUE, self::RETURN];
    public const string RETURN = 'return';
    public const string GAINS = 'gains';
    public const string BECOMES = 'becomes';
    public const string SET_VALUE = 'set_value';
    /** The predicates that act on a card of the field with no verb. */
    public const array PREDICATES = [self::GAINS, self::BECOMES];
    /**
     * 4.9.2, 4.9.2.1, 4.9.2.2 — the characteristics a resolved effect FIXES (`Instruction.value`, schema 1.7): a base
     * power or a base cost, the printed number replaced while the effect lasts (`Effect/DerivedValue`, the highest of
     * several). « Set the power to N » (4.12.1) and a counter are not read here.
     */
    public const array FIXED = ['base_power' => 'base_power', 'base_cost' => 'base_cost'];

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target'];

    /** `$instruction` is one of this class' (`VERBS`, or the predicate `gains` with no verb): its gap, or null. */
    public static function gap(Node $instruction): ?string
    {
        $verb = self::verb($instruction);
        $modifies = in_array($verb, ['give_modifier', self::GAINS], true);
        $sets = in_array($verb, [self::SET_VALUE, self::BECOMES], true);
        $read = match (true) {
            $modifies => [...self::INSTRUCTION, 'predicate', 'modifier', 'grants', 'duration'],
            $sets => [...self::INSTRUCTION, 'predicate', 'value', 'duration'],
            self::RETURN === $verb => [...self::INSTRUCTION, 'to'],
            default => self::INSTRUCTION,
        };
        $extra = array_values(array_diff($instruction->filled(), $read));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `%s`', implode('`, `', $extra), $verb);
        }
        $target = $instruction->node('target');
        if (null === $target) {
            return sprintf('`%s` sans cible', $verb);
        }
        $form = FieldTargets::gap($target, $verb) ?? match ($verb) {
            'ko' => self::characters($target),
            self::RETURN => self::returned($instruction, $target),
            default => null,
        };

        if (null !== $form || $sets) {
            return $form ?? self::fixed($instruction, $verb);
        }

        return $modifies ? self::modification($instruction, $verb) : null;
    }

    /** The verb, or `gains` for the predicate alone. */
    public static function verb(Node $instruction): string
    {
        return $instruction->string('verb') ?? (string) $instruction->string('predicate');
    }

    /**
     * The modifications the instruction gives, read: `[ModifiedValue value, signed amount]` for its modifier, then
     * each keyword granted, then the base it fixes (`[ModifiedValue value, number]`, 4.9.2).
     *
     * @return array{modifier: array{0: string, 1: int}|null, grants: list<string>, duration: EffectDuration,
     *     value: array{0: string, 1: int}|null}
     */
    public static function reading(Node $instruction): array
    {
        $modifier = $instruction->node('modifier');
        $kind = $modifier?->string('modifier');

        return [
            'modifier' => null === $kind ? null : [str_starts_with($kind, 'power') ? 'power' : 'cost',
                (int) $modifier->int('value')],
            'grants' => array_map(
                static fn (Node $grant): string => (string) $grant->string('keyword'),
                $instruction->nodes('grants'),
            ),
            'duration' => EffectDuration::from((string) $instruction->string('duration')),
            'value' => self::value($instruction),
        ];
    }

    /**
     * 4.9.2.1, 4.9.2.2 — the base fixed and its number (`Instruction.value`), or null.
     *
     * @return array{0: string, 1: int}|null
     */
    private static function value(Node $instruction): ?array
    {
        $value = $instruction->node('value');
        $fixed = self::FIXED[(string) $value?->string('characteristic')] ?? null;

        return null === $fixed || null === $value?->int('value') ? null : [$fixed, (int) $value->int('value')];
    }

    /** What keeps « … base power becomes N during this turn » from being applied, or null. */
    private static function fixed(Node $instruction, string $verb): ?string
    {
        $value = $instruction->node('value');
        $characteristic = (string) $value?->string('characteristic');
        $extra = array_diff($value?->filled() ?? [], ['characteristic', 'value']);
        if (null === self::value($instruction) || [] !== $extra) {
            return sprintf('valeur fixée `%s` sur `%s`', '' === $characteristic ? '?' : $characteristic, $verb);
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return sprintf('durée absente sur `%s`', $verb);
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }

    /** 10.2.1.2 — « mettre KO » takes a Character card from the Character area: only that category. */
    private static function characters(Node $target): ?string
    {
        $categories = $target->strings('categories');

        return null !== $target->string('refersTo') || ['character'] === $categories
            ? null
            : sprintf('cible `%s` de `ko`', implode('`, `', $categories));
    }

    /**
     * `return` (`FieldVerbs#renvoyer`) — a Character or a Stage of the field (a Leader never leaves its area), to its
     * OWNER's hand, or to the bottom of its owner's deck; any other destination is named.
     */
    public static function destination(Node $instruction): ?ZoneKind
    {
        $to = $instruction->node('to');
        $owners = 'owners' === $to?->string('owner') && null === $to->string('order')
            && [] === array_diff($to->filled(), ['zone', 'owner', 'position', 'source']);

        return match (true) {
            $owners && 'hand_zone' === $to->string('zone') && null === $to->string('position') => ZoneKind::Hand,
            $owners && 'deck_zone' === $to->string('zone') && 'bottom' === $to->string('position') => ZoneKind::Deck,
            default => null,
        };
    }

    private static function returned(Node $instruction, Node $target): ?string
    {
        $categories = $target->strings('categories');
        if (null === $target->string('refersTo') && !in_array($categories, [['character'], ['stage']], true)) {
            return sprintf('cible `%s` de `return`', implode('`, `', $categories));
        }
        $to = $instruction->node('to');

        return null !== self::destination($instruction) ? null : sprintf(
            '`return` vers `%s` `%s` `%s`',
            $to?->string('zone') ?? '?',
            $to?->string('position') ?? '-',
            $to?->string('order') ?? '-',
        );
    }

    private static function modification(Node $instruction, string $verb): ?string
    {
        $modifier = $instruction->node('modifier');
        $grants = $instruction->nodes('grants');
        if (null === $modifier && ([] === $grants || 'give_modifier' === $verb)) {
            return sprintf('`%s` sans modificateur', $verb);
        }
        if (null !== $modifier) {
            $kind = (string) $modifier->string('modifier');
            $extra = array_diff($modifier->filled(), ['id', 'resolved', 'source', 'modifier', 'value']);
            if (!in_array($kind, ['power_increase', 'power_decrease', 'cost_increase', 'cost_decrease'], true)
                || [] !== $extra) {
                return sprintf('modificateur `%s`', $kind);
            }
            if (null === $modifier->int('value')) {
                return 'valeur calculée d\'un modificateur (`Count`)';
            }
        }
        foreach ($grants as $grant) {
            $keyword = (string) $grant->string('keyword');
            $plain = [] === array_diff($grant->filled(), ['id', 'resolved', 'source', 'keyword']);
            if (null === EffectKeyword::tryFrom($keyword) || !$plain) {
                return sprintf('mot-clef accordé `%s`', $keyword);
            }
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return sprintf('durée absente sur `%s`', $verb);
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }
}
