<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * <a id="destination-alternative"></a>
 * **A destination that is an alternative of zones** (`ZoneRef.any` on `to`, `ZoneAlternatives#zone-alternative`) —
 * « Return up to 1 Character with a cost of 2 or less to the owner's hand or the bottom of their deck »: once the card
 * is designated, the player of the effect chooses the branch (the official FAQ, `qa_op04`: « The choice
 * is made by the player who activated this [When Attacking] effect »). The question is a `choice` request whose
 * answers are the branches, `o{n}` in printed order (`ActionKind::ChooseOption`, the answer of an alternative); the
 * branch chosen is kept as a decision of the instruction (`{id}.to{n}`), and the instruction then applies with that
 * branch as its `to` (`applying()`). Nothing designated, nothing is asked: there is nothing to send anywhere.
 */
#[Draft]
final class Destinations
{
    private const string BRANCH = '.to';

    /** Whether the resolution stands at `$instruction` with its card designated and its destination still to choose. */
    public static function awaiting(ResolvingEffect $current, Node $instruction): bool
    {
        if (!ZoneAlternatives::is($instruction, 'to') || null !== self::chosen($current, $instruction)) {
            return false;
        }
        $designated = $current->designated[Verbs::selector($instruction)] ?? null;

        return null !== $designated && [] !== $designated;
    }

    /** The answers: one per branch of the destination, in printed order. */
    public static function count(Node $instruction): int
    {
        return count(ZoneAlternatives::branches($instruction, 'to'));
    }

    /** The resolution once the fact answered `o{n}`, a branch of the destination. */
    public static function decided(ResolvingEffect $current, Node $instruction, Fact $fact): ResolvingEffect
    {
        $index = 1 === preg_match('/^o(\d+)$/', (string) $fact->option, $match) ? (int) $match[1] : -1;
        if ([] !== $fact->cards || $index < 0 || $index >= self::count($instruction)) {
            throw new \DomainException('A destination is answered by one of its zones (8.4.4).');
        }

        return $current->deciding($instruction->id() . self::BRANCH . $index, true);
    }

    /** The instruction as it applies: with the branch chosen as its `to`, or itself. */
    public static function applying(ResolvingEffect $current, Node $instruction): Node
    {
        $index = self::chosen($current, $instruction);

        return null === $index ? $instruction : ZoneAlternatives::branches($instruction, 'to')[$index];
    }

    private static function chosen(ResolvingEffect $current, Node $instruction): ?int
    {
        for ($index = 0; $index < self::count($instruction); ++$index) {
            if (true === ($current->decisions[$instruction->id() . self::BRANCH . $index] ?? null)) {
                return $index;
            }
        }

        return null;
    }
}
