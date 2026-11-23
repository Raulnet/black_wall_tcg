<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * 8.4.4 — « Choose a cost and reveal 1 card from the top of your opponent's deck. If the revealed card has the chosen
 * cost, … » (ADR 0327): the instruction `choose` of a VALUE (`chosen: cost`), no card. The player of the effect
 * announces a cost from 0 to 10 — a `choice` request of eleven answers, « Choisir ce nombre » (`choose_value=n`) —, the
 * fact `respond_to_effect` carries it (`v{n}`), and the resolution keeps it (`ResolvingEffect::$chosen`) for the
 * condition that names it (« has the chosen cost », `DesignatedConditions`). Nothing else happens at that instruction.
 *
 * <a id="la-demande-d-un-nombre"></a>
 * **The request of a number** is written like the others: the offer enumerates the eleven values, each an action whose
 * identifier carries its value (`ChoiceSource`); the answer is judged against that offer, recorded as its fact, and
 * replayed by judging it again against the offer of the state it was given in — the same bytes. A policy answers it
 * like any offer, from its own chance (`not_for_nothing:kind` draws a value: the same seed gives the same one). Any
 * other value named (`chosen` other than `cost`) stays a gap.
 */
#[Draft]
final class ChosenValues
{
    public const string COST = 'cost';
    /** ADR 0327 — the costs a player may announce. */
    public const int LEAST = 0;
    public const int MOST = 10;

    private const array READ = ['id', 'resolved', 'source', 'link', 'verb', 'chosen'];

    /** Whether the instruction is the `choose` of a value. */
    public static function handles(Node $instruction): bool
    {
        return FieldVerbForms::CHOOSE === $instruction->string('verb') && null !== $instruction->string('chosen');
    }

    public static function gap(Node $instruction): ?string
    {
        $chosen = (string) $instruction->string('chosen');
        $plain = [] === array_diff($instruction->filled(), self::READ) && self::COST === $chosen;

        return $plain ? null : sprintf('`choose` d\'une valeur (`%s`)', $chosen);
    }

    /** Whether the resolution stands at the `choose` of a value not announced yet. */
    public static function awaiting(ResolvingEffect $current, ?Node $instruction): bool
    {
        return null !== $instruction && self::handles($instruction)
            && !array_key_exists((string) $instruction->id(), $current->chosen);
    }

    /** @return list<int> the values the player may announce */
    public static function values(): array
    {
        return range(self::LEAST, self::MOST);
    }

    /** The option of the fact that announces `$value`. */
    public static function option(int $value): string
    {
        return sprintf('v%d', $value);
    }

    /** The resolution once the fact's value is announced — or a refusal for a value not offered. */
    public static function announced(ResolvingEffect $current, Node $instruction, Fact $fact): ResolvingEffect
    {
        $value = 1 === preg_match('/^v(\d+)$/', (string) $fact->option, $match) ? (int) $match[1] : -1;
        if ([] !== $fact->cards || !in_array($value, self::values(), true)) {
            throw new \DomainException('A cost is announced from 0 to 10 (8.4.4, ADR 0327).');
        }

        return $current->choosing((string) $instruction->id(), $value);
    }
}
