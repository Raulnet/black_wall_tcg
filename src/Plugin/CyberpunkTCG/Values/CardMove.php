<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * One line of a card's conversions (cyberpunk E16/2.2): a resource a step moves, whose, by how much and for how long.
 *
 * An amount the text does not give as a number is `null`, with the words that say it (`each`, `equalTo`, `of`): nothing
 * is estimated.
 *
 * @phpstan-import-type Move from Mark
 */
final class CardMove
{
    private const array OPPONENT = ['you' => 'rival', 'rival' => 'you'];

    /**
     * @param Move $move
     *
     * @return array<string, mixed>|null the line as the artifact writes it; `null` when the step has nothing to move
     */
    public static function of(CardStep $step, array $move): ?array
    {
        $amount = self::amount($step, $move['amount']);
        if (0 === $amount['amount']) {
            return null;
        }
        $attacks = $step->ability['attacks'] ?? null;
        $entersField = 'printed_power' === $move['amount'] && ['gear'] !== $step->facts['card'];
        if ($entersField && 'never' === $attacks['from']) {
            unset($move['value']);
        }

        return array_filter([
            'resource' => $move['resource'],
            'who' => self::who($step, $move['who']),
            'direction' => $move['direction'],
        ]) + $amount + array_filter([
            'lasts' => 'duration' === $move['lasts'] ? $step->instruction['duration'] ?? 'in_play' : $move['lasts'],
            'attacks' => $entersField ? $attacks['from'] : null,
            'attacksThisTurnIf' => $entersField ? $attacks['thisTurnIf'] ?? null : null,
            'value' => $move['value'] ?? null,
            'rate' => $move['rate'] ?? null,
            'contingent' => [
                ...self::ownContingencies($step, $move),
                ...($entersField ? $attacks['when'] ?? [] : []),
            ],
        ]);
    }

    private static function who(CardStep $step, string $who): string
    {
        return match ($who) {
            'you' => 'you',
            'actor' => $step->actorSide(),
            'opponent' => self::OPPONENT[$step->actorSide()] ?? 'any',
            // La carte dont la Power bouge : la cible d'un « give », l'acteur d'un « have » ou d'un « gain ».
            'body' => 'give' === $step->instruction['verb'] ? self::target($step) : $step->actorSide(),
            'target' => self::target($step),
            default => throw new \LogicException('No player is named '.$who),
        };
    }

    private static function target(CardStep $step): string
    {
        return $step->group('target')->side($step->actorSide());
    }

    /** @return array{amount: int|null, upTo?: true, each?: string, equalTo?: string, of?: string} */
    private static function amount(CardStep $step, string $kind): array
    {
        $node = $step->instruction;

        return match ($kind) {
            'one' => ['amount' => 1],
            'printed_cost' => ['amount' => (int) $node['printedCost']],
            'printed_power' => ['amount' => (int) $node['printedPower']],
            'activation_cost' => ['amount' => (int) $node['eddies']],
            'spent_legend' => ['amount' => $node['spend'] ? 1 : 0],
            'its_cost' => ['amount' => null, 'of' => 'cost of '.$step->group('target')->text()],
            'its_power' => ['amount' => null, 'of' => 'power of '.self::named($step)],
            'count' => self::counted($step),
            'power' => self::number($step, $node['power'] ?? $node['amount']),
            'amount' => isset($node['amount']['value']) ? self::number($step, $node['amount']) : self::counted($step),
            default => throw new \LogicException('No amount is named '.$kind),
        };
    }

    /** The cards whose Power moves; « 2 » alone names nothing, so the whole instruction is quoted. */
    private static function named(CardStep $step): string
    {
        $target = $step->group('target');
        $group = $target->exists() && 'attack' !== $step->instruction['verb'] ? $target : $step->group('actor');

        return ctype_digit($group->text()) ? '« '.$step->text.' »' : $group->text();
    }

    /** @return array{amount: int|null, upTo?: true, each?: string, of?: string} */
    private static function counted(CardStep $step): array
    {
        $target = $step->group('target');
        $count = $target->count();

        return ['amount' => $count]
            + ($target->upTo() ? ['upTo' => true] : [])
            + self::each($step)
            + (null === $count ? ['of' => $target->text()] : []);
    }

    /**
     * @param array<string, mixed> $printed
     *
     * @return array{amount: int|null, upTo?: true, each?: string, equalTo?: string}
     */
    private static function number(CardStep $step, array $printed): array
    {
        return ['amount' => isset($printed['value']) ? abs((int) $printed['value']) : null]
            + (true === ($printed['upTo'] ?? false) ? ['upTo' => true] : [])
            + self::each($step)
            + (isset($printed['equalTo']) ? ['equalTo' => $printed['equalTo']['text']] : []);
    }

    /** @return array{each?: string} */
    private static function each(CardStep $step): array
    {
        return isset($step->instruction['forEach']) ? ['each' => $step->instruction['forEach']['text']] : [];
    }

    /**
     * What the line depends on beyond what its step already says.
     *
     * @param Move $move
     *
     * @return list<array{kind: string, text: string}>
     */
    private static function ownContingencies(CardStep $step, array $move): array
    {
        $contingent = isset($move['if']) ? [['kind' => 'if', 'text' => $move['if']]] : [];
        $from = $step->facts['from'] ?? [];
        if (\count($from) > 1 && \in_array($move['resource'], $from, true)) {
            $contingent[] = ['kind' => 'from', 'text' => implode(' or ', $from)];
        }

        return $contingent;
    }
}
