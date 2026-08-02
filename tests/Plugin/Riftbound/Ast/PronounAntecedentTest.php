<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Regression guard for **pronoun antecedents**: what "it", "they" and "that battlefield"
 * are pointed at, and — the part that keeps being wrong — what they are NOT pointed at.
 *
 * Two mechanisms answer these pronouns and they meet in the same slots, so they are tested
 * together: the enclosing trigger's **event parameters**, and a **binding** established
 * earlier in the same effect. Where both could answer, the effect's own binding wins — a
 * pronoun binds to the nearest antecedent.
 *
 * The recurring lesson, and the reason every test here asserts a value rather than an
 * absence: one sentence can hold several pronouns meaning different things, so "which
 * antecedent" is decided by the **slot** each one sits in. `fromAmong` can only be a pool,
 * `source` can only be a player, `location` can only be a place, and a plain `reference` is
 * the object. Three separate bugs came from a pass that knew only one of those.
 *
 * "When you buff a friendly unit, … ready **it**." — "it" is the buffed unit. `unit_buffed`
 * declares that unit as a parameter in `EventDictionary.json`, and until this was wired the
 * pronoun stayed a dangling `target_binding` pointing at nothing: structurally valid, and
 * meaningless. The dictionary had always declared these parameters; nothing read them.
 *
 * **The four guards are the substance of this test, not the fill.** A naive "any dangling
 * reference means the event's object" fills 16 abilities, and 7 of those fills are wrong —
 * each guard below was found by reading the changed artifacts, never by the count, which
 * moved the right way the whole time:
 *
 * 1. **not inside a `location`** — "When you [Stun] an enemy unit at a battlefield, move me
 *    to **that battlefield**" (Vex, Mocking) would have made the destination *be* the stunned
 *    unit. An event's object is what an effect acts on, never where it acts.
 * 2. **the event must declare an object** — `conquered` carries a player and a battlefield,
 *    nothing a pronoun points at. Filling from it would invent a participant.
 * 3. **the trigger's subject must be a player** — "When **I** attack, … play an Equipment …
 *    and attach **it**" (Rell, Magnetic): the object of `gains_attacker_designation` is the
 *    attacker, i.e. the source itself, while "it" is the Equipment just played. Where the
 *    subject is an object, the trigger-subject fill has already offered it, and whatever is
 *    still dangling means something else.
 * 4. **the slot decides which parameter** — "When a player plays a unit here, **they** may
 *    pay [E]1 to [Buff] **it**" (Valley of Idols) has two pronouns in one sentence and they
 *    are not the same thing: `card_played` answers the first with its `controller` and the
 *    second with its `card`. Filling both from the object made the played *unit* pay the
 *    energy. The "who" slots are listed in `SequenceEffectParser::ACTOR_SLOTS`, chosen from
 *    what the corpus actually puts in them (`owner` holds a player role 95% of the time,
 *    `by`/`chooser`/`payer` always).
 *
 *    A pronoun binds to the NEAREST antecedent, so an actor fill also backs off when the
 *    effect introduces a binding of its own: "choose an opponent. **They** reveal their hand"
 *    (Mindsplitter) is the chosen opponent, not `card_played`'s controller, which is *you*.
 *
 * A fifth trap sat one layer up, in `EventParameterIndex`: filtering candidate parameters on
 * **type** `card` alone silently refused every event that declares its object as a
 * `game_object` named `object` — `chosen`, `unit_readied` and `move_completed` among them.
 * The dictionary was not missing those objects; the index was rejecting them. Both halves of
 * that are covered below, so neither the type nor the name can be dropped again.
 *
 * Assembled from the real corpus text through the production `AstAssemblerFactory`.
 */
final class PronounAntecedentTest extends TestCase
{
    private static ?AstAssembler $assembler = null;

    /** @var array<string, array{rulesText: string, isSpell: bool}> */
    private static array $cards = [];

    public static function setUpBeforeClass(): void
    {
        $root = \dirname(__DIR__, 4);
        self::$assembler = AstAssemblerFactory::create($root . '/src/Plugin/Riftbound/Resources/Knowledge');

        $raw = json_decode(
            (string) file_get_contents($root . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            true,
        );
        foreach ($raw['cards'] ?? $raw as $card) {
            $id = $card['id'] ?? null;
            if ($id === null) {
                continue;
            }

            $cardTypeIds = array_column($card['classification']['cardTypes'] ?? [], 'id');
            self::$cards[$id] = [
                'rulesText' => $card['rules']['text'] ?? '',
                'isSpell' => \in_array('spell', $cardTypeIds, true),
            ];
        }
    }

    /**
     * `Mistfall` — "When you buff a friendly unit, you may pay … to ready **it**." The
     * reference case: a player subject, and an event whose object is a separate unit.
     */
    public function test_a_pronoun_resolves_to_the_event_object(): void
    {
        $references = $this->referencesOf('ogn-152-298');

        self::assertContains(
            ['role' => 'event_param', 'eventParam' => 'unit'],
            $references,
            '"ready it" means the unit the trigger just saw buffed.',
        );
        self::assertNotContains(['role' => 'target_binding', 'targetBindingId' => null], $references);
    }

    /**
     * `Valley of Idols` (unl-218-219) — "When a player plays a unit here, they may pay [E]1 to
     * [Buff] **it**." Listed for several sessions in the handoff's known-gaps section as
     * carrying two ambiguous dangling pronouns; the object one is now resolved.
     */
    public function test_the_any_player_trigger_resolves_its_object_pronoun(): void
    {
        self::assertContains(
            ['role' => 'event_param', 'eventParam' => 'card'],
            $this->referencesOf('unl-218-219'),
        );
    }

    /**
     * The object declared as a `game_object` named `object` rather than typed `card`.
     * `Pirate's Haven`: "When you ready a friendly unit, give **it** +1 Might" — `unit_readied`
     * carried its antecedent all along, and the index refused it for two sessions.
     */
    public function test_an_object_named_parameter_is_accepted_whatever_its_type(): void
    {
        self::assertContains(
            ['role' => 'event_param', 'eventParam' => 'object'],
            $this->referencesOf('ogn-143-298'),
        );
    }

    /**
     * Guard 4 — `Valley of Idols` again, read from the other end: the same sentence whose
     * "it" resolves to the played card has a "they" that must resolve to the player who
     * played it. One sentence, one event, two parameters, and the slot is what tells them
     * apart. Asserting the *value* rather than its absence is deliberate: an earlier version
     * of this test only demanded that the object never land here, which a fill of the wrong
     * player would have satisfied just as well.
     */
    public function test_an_actor_slot_takes_the_events_player(): void
    {
        $actors = $this->sourcesOf('unl-218-219');

        self::assertNotSame([], $actors, 'Valley of Idols should build a payer source.');
        foreach ($actors as $actor) {
            self::assertSame(
                ['role' => 'event_param', 'eventParam' => 'controller'],
                $actor,
                'The payer is the player who played the unit, not the unit.',
            );
        }
    }

    /**
     * `The Dreaming Tree`: "When a player chooses a friendly unit here …, **they** draw 1."
     * The drawer is `chosen`'s `chooser`. The same event declares an `object` — the chosen
     * unit — and picking it here would have made the unit draw a card, which is the exact
     * failure this pass exists to avoid.
     */
    public function test_the_actor_is_not_the_object_of_the_same_event(): void
    {
        self::assertSame(
            [['role' => 'event_param', 'eventParam' => 'chooser']],
            $this->sourcesOf('ogn-292-298'),
        );
    }

    /**
     * `Mindsplitter`: "When you play me, choose an opponent. **They** reveal their hand."
     * `card_played` declares a `controller`, and it is the wrong player — "they" is the
     * opponent just chosen, whose binding sits in the same tree. The nearest antecedent wins,
     * so nothing is filled and the gap stays visible in `report-gaps`.
     */
    public function test_a_binding_in_the_effect_outranks_the_events_player(): void
    {
        foreach ($this->sourcesOf('ogn-192-298') as $actor) {
            self::assertNotSame('event_param', $actor['role'] ?? null);
        }
    }

    /**
     * "Choose an opponent. **They** reveal **their** hand. Choose a card from it, and they
     * discard that card." — Mindsplitter and Sabotage, the only two corpus cards that chain a
     * player Choose and an object Choose in one sequence. (Twelve further printings say
     * "choose an opponent" with a single Choose and were already served correctly.)
     *
     * Two Choose steps, so the sequence's "exactly one antecedent" rule used to give up and
     * leave the pronouns dangling. The two choices are not of the same KIND, though: one
     * picks a player and one picks a card, and counted separately each side has exactly one
     * candidate.
     *
     * The player-ness is recorded while parsing because the built step cannot carry it — the
     * schema models players as ReferenceNode roles, not filtered targets, so "an opponent"
     * leaves an empty filter that is indistinguishable from a filter that failed to parse.
     * Sabotage has one of each ("a non-unit card" also parses to nothing), which is why
     * guessing from the empty filter would be wrong in exactly the population that matters.
     */
    public function test_a_player_choose_is_the_antecedent_of_the_actor_slots(): void
    {
        $actors = $this->sourcesOf('ogn-156-298');

        self::assertNotSame([], $actors, 'Sabotage should build a reveal source.');
        foreach ($actors as $actor) {
            self::assertSame('target_binding', $actor['role'] ?? null);
            self::assertNotNull(
                $actor['targetBindingId'] ?? null,
                'The revealer is the chosen opponent, whose binding sits in the same sequence.',
            );
        }
    }

    /**
     * The other half, and the one that cost four cards their (wrong) fill: a player Choose
     * must NOT become the antecedent of an object pronoun.
     *
     * `Call to Battle`: "Move a unit you control to a battlefield you control. Then, choose an
     * opponent. They move a unit they control to **the same battlefield**." That battlefield
     * is the one from the first sentence; before the split it resolved to the chosen opponent,
     * which is not a place. The honest answer is no antecedent at all — the count of dangling
     * references went UP when this was fixed, which is why it is asserted here rather than
     * trusted to a report.
     */
    public function test_a_player_choose_is_never_the_antecedent_of_an_object(): void
    {
        $ast = $this->assemble('unl-101-219');
        $chosen = null;
        $locations = [];

        $walk = static function ($node, ?string $key = null) use (&$walk, &$chosen, &$locations): void {
            if (!is_array($node)) {
                return;
            }

            if (($node['kind'] ?? null) === 'choose' && is_string($node['target']['bindingId'] ?? null)) {
                $chosen = $node['target']['bindingId'];
            }

            if ($key === 'location' && isset($node['reference']['targetBindingId'])) {
                $locations[] = $node['reference']['targetBindingId'];
            }

            foreach ($node as $childKey => $child) {
                $walk($child, is_string($childKey) ? $childKey : $key);
            }
        };
        $walk($ast['abilities'] ?? []);

        self::assertNotNull($chosen, 'Call to Battle should choose an opponent.');
        foreach ($locations as $location) {
            self::assertNotSame($chosen, $location, 'A battlefield is not the chosen opponent.');
        }
    }

    /**
     * "Look at the top 3 cards of your Main Deck. You may reveal a unit from among **them**
     * and draw **it**. Recycle **the rest**." (Ivern, and nine more printings.)
     *
     * ONE sequence, TWO object antecedents: "them" and "the rest" are the three-card pool,
     * "it" is the single card taken out of it. The model carried one antecedent per sequence,
     * so the pool won every slot and all ten cards read "draw the top 3 cards" — structurally
     * valid, silently wrong, and invisible to every report: these references were never
     * dangling, they were confidently filled with the wrong thing. Hence a test.
     *
     * The selection has no binding of its own in this shape (it is an action's target, not a
     * Choose), so one is minted for it under a stable name.
     */
    public function test_a_pool_and_its_selection_are_different_antecedents(): void
    {
        $ast = $this->assemble('unl-051-219');
        $pools = [];
        $draws = [];

        $walk = static function ($node, ?string $key = null) use (&$walk, &$pools, &$draws): void {
            if (!is_array($node)) {
                return;
            }

            if (isset($node['fromAmong']['targetBindingId'])) {
                $pools[] = $node['fromAmong']['targetBindingId'];
            }

            if (($node['effectId'] ?? null) === 'draw' && isset($node['target']['reference']['targetBindingId'])) {
                $draws[] = $node['target']['reference']['targetBindingId'];
            }

            foreach ($node as $childKey => $child) {
                $walk($child, is_string($childKey) ? $childKey : $key);
            }
        };
        $walk($ast['abilities'] ?? []);

        self::assertSame(['reveal_target_1', 'reveal_target_1'], $pools, '"them" and "the rest" are the pool.');
        self::assertSame(['pool_selection_1'], $draws, '"it" is the card revealed out of the pool.');
    }

    /**
     * The same split where the selection DOES have a binding already: "You may choose a card
     * from among **them** and draw **it**. Put **the rest** into your trash." (Lightning Rush.)
     *
     * Descending into the optional to find that Choose was tried once on its own and reverted
     * — it fixed "it" and broke "them" and "the rest", because finding a Choose there
     * pre-empts the fallback the pool slots relied on. It is only safe now that the pool pass
     * claims those slots first, so this test guards the ORDER of the two passes, not just
     * their existence.
     */
    public function test_an_optional_choose_answers_it_without_stealing_the_pool(): void
    {
        $ast = $this->assemble('ven-156-166');
        $pools = [];
        $draws = [];

        $walk = static function ($node) use (&$walk, &$pools, &$draws): void {
            if (!is_array($node)) {
                return;
            }

            if (isset($node['fromAmong']['targetBindingId'])) {
                $pools[] = $node['fromAmong']['targetBindingId'];
            }

            if (($node['effectId'] ?? null) === 'draw' && isset($node['target']['reference']['targetBindingId'])) {
                $draws[] = $node['target']['reference']['targetBindingId'];
            }

            foreach ($node as $child) {
                $walk($child);
            }
        };
        $walk($ast['abilities'] ?? []);

        self::assertSame(['reveal_target_1', 'reveal_target_1'], $pools);
        self::assertSame(['cost_gated_choice_1'], $draws);
    }

    /**
     * Every reference sitting directly under a `source` key.
     *
     * @return list<array<string, mixed>>
     */
    private function sourcesOf(string $cardId): array
    {
        $found = [];
        $walk = static function ($node) use (&$walk, &$found): void {
            if (!is_array($node)) {
                return;
            }

            foreach ($node as $key => $child) {
                if ($key === 'source' && is_array($child) && isset($child['role'])) {
                    $found[] = $child;
                }

                $walk($child);
            }
        };
        $walk($this->assemble($cardId)['abilities'] ?? []);

        return $found;
    }

    /** Guard 1 — `Vex, Mocking`: a destination is a place, never the event's object. */
    public function test_a_location_reference_is_never_filled(): void
    {
        $ast = $this->assemble('unl-055-219');
        $locations = [];
        $walk = static function ($node) use (&$walk, &$locations): void {
            if (!is_array($node)) {
                return;
            }

            if (isset($node['location']) && is_array($node['location'])) {
                $locations[] = $node['location']['reference'] ?? null;
            }

            foreach ($node as $child) {
                $walk($child);
            }
        };
        $walk($ast['abilities'] ?? []);

        self::assertNotSame([], $locations, 'Vex, Mocking should build a destination location.');
        foreach ($locations as $reference) {
            self::assertNotSame('event_param', $reference['role'] ?? null);
        }
    }

    /**
     * Guard 2 — `Veiled Temple`: `conquered` declares a player and a battlefield and no
     * object, so its pronoun has to stay unresolved rather than borrow a participant the
     * event does not carry.
     */
    public function test_an_event_without_a_declared_object_fills_nothing(): void
    {
        foreach ($this->referencesOf('sfd-221-221') as $reference) {
            self::assertNotSame('event_param', $reference['role'] ?? null);
        }
    }

    /**
     * Guard 3 — `Rell, Magnetic`: "When **I** attack" binds the source as the trigger
     * subject, and the object of `gains_attacker_designation` is that same source. "attach
     * it" means the Equipment just played.
     */
    public function test_a_trigger_whose_subject_is_the_source_fills_nothing(): void
    {
        foreach ($this->referencesOf('sfd-024-221') as $reference) {
            self::assertNotSame('event_param', $reference['role'] ?? null);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function referencesOf(string $cardId): array
    {
        $found = [];
        $walk = static function ($node) use (&$walk, &$found): void {
            if (!is_array($node)) {
                return;
            }

            if (in_array($node['role'] ?? null, ['event_param', 'target_binding'], true)) {
                $found[] = $node;
            }

            foreach ($node as $child) {
                $walk($child);
            }
        };

        $walk($this->assemble($cardId)['abilities'] ?? []);

        return $found;
    }

    /**
     * @return array<string, mixed>
     */
    private function assemble(string $cardId): array
    {
        self::assertArrayHasKey($cardId, self::$cards, "Card {$cardId} not found in normalized corpus.");
        $card = self::$cards[$cardId];

        return self::$assembler->assemble($cardId, $card['rulesText'], $card['isSpell']);
    }
}
