<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * ADR 0309 — the « si » at the HEAD of an effect, read as a VIEW and never as a refusal: « un effet dont le « si » est
 * faux peut être activé, son coût se paie, et rien ne se passe pour la clause que le « si » gouverne ».
 *
 * <a id="une-lecture"></a>
 * **The rule refuses nothing here.** An effect the player activates (`[Activate: Main]`, an Event's `[Main]` or
 * `[Counter]`, a `[Trigger]`) whose head « si » is false is offered; activated, its cost is paid and its `[Once Per
 * Turn]` retained (10.2.13.1). An automatic effect is activated (8.1.3.1), its optional cost asked. The executor reads
 * the « si » as the condition of its clause when that clause arrives (4.10.1), on the state the cost produced (ADR
 * 0264). What this class gives is what an offer tells a policy: that the effect would apply NOTHING now
 * (`LegalAction::$idle`) — a reading, which a CPU policy may decline to pay for (ADR 0065), never a rule.
 *
 * <a id="en-tete"></a>
 * **At the head** is the condition the artefact writes on the FIRST instruction (`instructions[0].condition`), after
 * the cost when there is one (« You may rest this Character: If your Leader has … »). A « si » that opens a later
 * clause (« Draw 1 card. Then, if … », « …, and if … ») sits on a later instruction, `link` `then` or `and`: it stays
 * the condition of that clause (4.10.1, ADR 0259), and the effect is not idle. A head « si » that fails blocks its
 * clause and the next (4.10.1, 4.10.2), and no effect `EffectCheck` lets through has more: such an effect applies
 * nothing.
 *
 * <a id="avant-le-cout"></a>
 * **Read on the state of the offer, before any cost**: a cost that would make the « si » true (« trash 1 card: If you
 * have 10 or more cards in your trash », the tenth card trashed) is not seen — the view says « idle » where the executor, reading after the cost, would apply the clause.
 * That is the imprecision of a view, named; the rule is the executor's.
 *
 * <a id="faux-ou-illisible"></a>
 * **False is not unreadable**: a condition `Conditions` does not read (`Conditions::gap()`) is never false here — the
 * effect stays what `EffectCheck` makes of it.
 */
#[Draft]
final readonly class HeadCondition
{
    public function __construct(private Conditions $conditions)
    {
    }

    /** The condition at the head of `$effect`, or null. */
    public static function of(CompiledEffect $effect): ?Node
    {
        return ($effect->instructions()[0] ?? null)?->node('condition');
    }

    /** Whether the head « si » of `$effect` of `$cardId` is readable and FALSE now, for the seat `$seat`. */
    public function fails(GameState $state, int $seat, string $cardId, CompiledEffect $effect): bool
    {
        $condition = self::of($effect);
        if (null === $condition || null !== $this->conditions->gap($condition)) {
            return false;
        }

        return !$this->conditions->holds($state, $seat, $condition, $cardId);
    }
}
