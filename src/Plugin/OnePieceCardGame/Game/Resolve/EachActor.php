<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * <a id="chacun"></a>
 * **Two actors, each on their own cards** (`Instruction.eachActor`, schema 1.10, ADR 0353) — « Then, you and your
 * opponent trash cards from your hands until you each have 5 cards in your hands »: the instruction is performed
 * TWICE, once by each player, each on their own cards — « your » being the performer's own (`OWN_SIDE`, read by
 * `Actor::transposed()`), the `until` read for the performer. The player whose turn it is goes first, then the other:
 * the official FAQ (`qa_op05`: « First, the player whose turn it is and who activated this [Main] effect
 * chooses cards in their own hand and trashes them. Then, their opponent chooses cards in their own hand and trashes
 * them. »).
 *
 * The first performer is written in the resolution when the instruction arrives (`starting()`, a decision
 * `{id}.first{seat}`), each pass designates under a target of its own (`{target}.p{seat}`), and the resolution stays
 * at the instruction until both have performed it (`performed()`, `{id}.done`). The performer who is not the effect's
 * player is its opponent, with no transposition of the owners: `Actor#l-acteur` asks them and applies for them.
 */
#[Draft]
final class EachActor
{
    /** The mark of an instruction performed by the opponent on their own side: « your » is theirs, not transposed. */
    public const string OWN_SIDE = '_ownSide';
    private const string PERFORMER = '_performer';
    private const string FIRST = '.first';
    private const string DONE = '.done';
    private const array ACTORS = ['opponent_player', 'self_player']; // sorted

    public static function handles(Node $instruction): bool
    {
        return true === ($instruction->data['eachActor'] ?? false);
    }

    /** What keeps the two actors from being read, or null; the instruction itself is read as the effect player's. */
    public static function gap(Node $instruction): ?string
    {
        $actor = $instruction->node('actor');
        $categories = $actor?->strings('categories') ?? [];
        sort($categories);
        $plain = [] === array_diff($actor?->filled() ?? [], ['id', 'resolved', 'source', 'categories']);

        return self::ACTORS === $categories && $plain
            ? null
            : 'acteurs d\'une instruction `eachActor` hors de « you and your opponent »';
    }

    /** The instruction as the effect's player alone performs it: what `EffectCheck` reads. */
    public static function alone(Node $instruction): Node
    {
        $data = $instruction->data;
        unset($data['actor'], $data['eachActor']);

        return new Node($data);
    }

    /** The resolution with the first performer written — the turn player —, when the instruction arrives, or null. */
    public static function starting(GameState $state, ResolvingEffect $current, Node $instruction): ?ResolvingEffect
    {
        if (!self::handles($instruction) || null !== self::first($current, $instruction)) {
            return null;
        }
        $first = $state->activeSeat ?? $current->effect->seat;

        return $current->deciding($instruction->id() . self::FIRST . $first, true);
    }

    /** Whether the first performer already performed the instruction: its « si » was read when it arrived (4.10.1). */
    public static function begun(ResolvingEffect $current, Node $instruction): bool
    {
        return true === ($current->decisions[$instruction->id() . self::DONE] ?? null);
    }

    /** The instruction as its next performer performs it — or the instruction itself, before its order is written. */
    public static function applying(ResolvingEffect $current, Node $instruction): Node
    {
        $first = self::handles($instruction) ? self::first($current, $instruction) : null;
        if (null === $first) {
            return $instruction;
        }
        $seat = self::begun($current, $instruction) ? 1 - $first : $first;
        $data = self::alone($instruction)->data;
        $data[self::PERFORMER] = $seat;
        if (is_array($data['target'] ?? null)) {
            $data['target']['id'] = $data['target']['id'] . '.p' . $seat;
        }
        if ($seat !== $current->effect->seat) { // Actor#l-acteur, owners kept: « your » is the performer's own
            $data['actor'] = ['categories' => ['opponent_player']];
            $data[self::OWN_SIDE] = true;
        }

        return new Node($data);
    }

    /**
     * The resolution once `$applied` (an `applying()` instruction) is performed: its first performer done — and null
     * when the second one is, the instruction then over.
     */
    public static function performed(ResolvingEffect $current, Node $applied): ?ResolvingEffect
    {
        if (!isset($applied->data[self::PERFORMER]) || self::begun($current, $applied)) {
            return null;
        }

        return $current->deciding($applied->id() . self::DONE, true);
    }

    /** The seat that performs first, written by `starting()`, or null. */
    private static function first(ResolvingEffect $current, Node $instruction): ?int
    {
        foreach ([0, 1] as $seat) {
            if (true === ($current->decisions[$instruction->id() . self::FIRST . $seat] ?? null)) {
                return $seat;
            }
        }

        return null;
    }
}
