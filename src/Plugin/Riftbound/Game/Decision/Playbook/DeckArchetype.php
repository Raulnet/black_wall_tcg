<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

/**
 * The closed vocabulary of deck **plans** — what a deck does to win.
 *
 * <a id="axe-declare"></a>
 * **This axis is the one the derivation does not reach, and saying so is now a distinction rather
 * than a doctrine.** Since 2026-08-14 a playbook is *derived* from the deck's study and then
 * confronted (`.agent/roadmap.md` « Le cycle du plan ») — but that applies to the **chains**, which
 * are facts about two cards the index produces. An archetype is not such a fact: nothing measured
 * founds one today, so `RiftboundPlaybookDeriver` writes the aveu {@see DeckPlan::UNDERIVED}
 * instead of guessing. The day an analysis can found it (`DeckProfile` / `CardKnowledge`), it will
 * be derived like the rest; until then the honest states are "a human named it" and "nobody did".
 *
 * **`midrange` is deliberately absent, and that absence is the whole design.** It is not a fifth
 * plan beside these four: it is the word for a deck sitting *between* several of them, so it has
 * no meaning on its own. A deck declaring two of these cases is a midrange of those two —
 * `[aggro, combo]` and `[combo, control]` are both midranges, and calling them the same thing
 * would lose exactly what a playbook needs to know. `DeckPlan` composes them and names the result;
 * this enum only lists what can be composed.
 *
 * **An archetype is not a Domain pair.** A Riftbound deck is built on two Domains, and that shapes
 * it — its curve, its colours, what it can pay for — without deciding what it does to win. Two
 * decks of one plan can run different Domains, and two decks of one Domain pair can have different
 * plans. The Domains are already measured (`runeSplit`, `domainIds`); this axis is the other one,
 * and deriving either from the other would collapse two questions into one.
 *
 * **Never classified.** Step 4 of the deck-analysis roadmap holds the rule this obeys — an
 * archetype is a prior, not a verdict. No code here maps a deck to a case: refuting a named plan
 * against a measurement is welcome, inferring one from KPI is not, and the two are
 * `roadmap.md#etape-10-refuter`. That is why the derivation makes an aveu rather than a guess:
 * guessing here would be the inference this paragraph forbids, wearing a derivation's clothes.
 */
enum DeckArchetype: string
{
    /** Wins on speed: cheap threats early, a race the opponent must answer immediately. */
    case Aggro = 'aggro';

    /** Wins by answering: removal, permission and reach, taking the game long. */
    case Control = 'control';

    /** Wins by assembling named cards together — the plan `HoldsComboPiecesCriterion` measures. */
    case Combo = 'combo';

    /** Wins on the exchange rate: cheap answers and board position rather than raw speed or inevitability. */
    case Tempo = 'tempo';
}
