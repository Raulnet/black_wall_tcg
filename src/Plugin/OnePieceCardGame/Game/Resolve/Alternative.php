<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * 8.4.4 — AN ALTERNATIVE (`choices`): « reveal up to 1 [Monkey.D.Luffy] or up to 1 card with a type including … », an
 * instruction with no verb whose branches are lists of instructions (`document/ast/instruction.md`). « Effectuez l'un
 * des choix » is a choice « au moment indiqué durant la résolution de l'effet »: when the resolution reaches the
 * alternative, its player is asked WHICH BRANCH (a `choice` request, `choose_option=n`, the n-th branch in printed
 * order), then the branch applies in place of the alternative. « Choose one: • … • … » is the same choice, written
 * with the verb `choose` (8.4.4 « choisissez »): the player of the effect chooses one of WHOLE effects printed as
 * bullets, each a branch.
 *
 * <a id="qui-choisit"></a>
 * **« Your opponent chooses one: »** (`actor` the opponent, 8.4.4 « choisissez »): the opponent of the effect's player
 * is asked which branch (`chooser()`); the branch chosen is still performed by the effect's player, each « your » of
 * it being theirs — the text names who CHOOSES, not who performs.
 *
 * <a id="la-branche-choisie"></a>
 * **The branch chosen is a decision of the resolution** (`ResolvingEffect::$decisions`): the id of its first
 * instruction marked applied — no new key in the state. **A branch is ONE instruction**: what a branch of several
 * would need (where the resolution stands inside it) is not written, and `EffectCheck` names it as a gap. What the
 * branch designated is also kept under the alternative's own id, so that an anaphora to the alternative (« … and add
 * IT to your hand », `refersTo` the alternative) reads the card the branch chose.
 */
#[Draft]
final class Alternative
{
    /** The verb of « choose one: », whose branches are the bullets. */
    public const string CHOOSE = 'choose';

    /** Whether `$instruction` is an alternative: no verb or `choose`, branches. */
    public static function is(Node $instruction): bool
    {
        $verb = $instruction->string('verb');

        return in_array($verb, [null, self::CHOOSE], true) && [] !== self::branches($instruction);
    }

    /**
     * The branches of an alternative, each a list of instructions, in printed order.
     *
     * @return list<list<Node>>
     */
    public static function branches(Node $instruction): array
    {
        $branches = [];
        foreach ((array) ($instruction->data['choices'] ?? []) as $branch) {
            $branches[] = (new Node(['branch' => is_array($branch) ? $branch : []]))->nodes('branch');
        }

        return $branches;
    }

    /** The index of the branch chosen in the resolution, or null when none is yet. */
    public static function chosen(ResolvingEffect $current, Node $instruction): ?int
    {
        foreach (self::branches($instruction) as $index => $branch) {
            $first = $branch[0] ?? null;
            if (null !== $first && true === ($current->decisions[(string) $first->id()] ?? null)) {
                return $index;
            }
        }

        return null;
    }

    /** Whether the resolution stands at `$instruction`, an alternative whose branch its player is to choose now. */
    public static function awaiting(ResolvingEffect $current, Node $instruction): bool
    {
        $optional = true === ($instruction->data['optional'] ?? false);
        $decided = !$optional || true === ($current->decisions[(string) $instruction->id()] ?? null);

        return self::is($instruction) && $decided && null === self::chosen($current, $instruction);
    }

    /**
     * [Qui choisit](#qui-choisit) — the seat asked which branch: the opponent of the effect's player when the
     * alternative names them (« Your opponent chooses one: »), else the effect's player.
     */
    public static function chooser(ResolvingEffect $current, Node $instruction): int
    {
        return VerbForms::opponentActs($instruction) ? 1 - $current->effect->seat : $current->effect->seat;
    }

    /** The instruction that applies for `$instruction`: the chosen branch's, or `$instruction` itself. */
    public static function applying(ResolvingEffect $current, Node $instruction): Node
    {
        $index = self::is($instruction) ? self::chosen($current, $instruction) : null;

        return null === $index ? $instruction : self::branches($instruction)[$index][0];
    }
}
