<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Regression guard for the class of defect this pipeline keeps producing: a node that
 * **resolves cleanly and says the wrong thing**.
 *
 * Every card below used to come out of the generator with zero diagnostics, a structurally
 * valid AST, and a meaning its printed text does not have — either because a clause landed in
 * `_unparsedContext` and nothing downstream noticed, or because a word was folded onto a
 * canonical that belongs to a different concept. `report-unresolved` cannot see any of this;
 * `report-unparsed` sees only the first half. So the only durable protection is a test that
 * asserts a **value**, which is the same conclusion `PronounAntecedentTest` reached and the
 * reason this file mirrors its shape.
 *
 * Three failure modes recur here, and each is worth naming because the next one will look
 * like one of them:
 *
 *  - **A field existed and nothing filled it.** `enterExhausted`, `statComparisons`,
 *    `controllerRef`, `is_attached`, `is_attacker`, `DurationNode.kind='this_combat'` were all
 *    in the schema, unreachable, in some cases for want of a single Lexicon entry.
 *  - **A word looked like a verb because it IS one, elsewhere.** "recall it EXHAUSTED"
 *    canonicalises to the Action `exhaust`, so it became a second action with no target;
 *    "SPEND this Energy only…" canonicalises to `lose`, so it became `spend_buff` (rule
 *    702.2.b, losing a buff) with the restriction dropped.
 *  - **A clause was read at the wrong scope.** A sentence-final "this turn" belongs to the
 *    action only when the action consumed the rest of the sentence; the same words attached to
 *    a condition, a delay or a dropped sibling clause on nine other cards.
 *
 * Assembled from the real corpus text through the production `AstAssemblerFactory`, never
 * from a retyped paraphrase.
 */
final class SemanticCompletenessTest extends TestCase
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
     * `Vi, Hotheaded` — "Double my Might this turn."
     *
     * Rule 432.1 makes Doubling an increase of a named attribute on a named object, so a
     * double node that carries neither says nothing at all — which is exactly what every
     * corpus double node did: target null, attribute null, the whole clause in
     * `_unparsedContext`.
     */
    public function test_double_carries_its_object_attribute_and_window(): void
    {
        $node = $this->firstActionWithId('unl-030-219', 'double');

        self::assertSame('might', $node['attribute']);
        self::assertSame(['role' => 'self'], $node['target']['reference'] ?? null);
        self::assertSame(['kind' => 'this_turn', 'condition' => null], $node['duration'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Fiora, Peerless` — "double my Might THIS COMBAT."
     *
     * A combat is strictly shorter than a turn, and "this combat" had no Lexicon entry at all,
     * which made `ModifierGrantParser`'s own `this_combat` branch unreachable dead code.
     */
    public function test_this_combat_is_a_shorter_window_than_this_turn(): void
    {
        $node = $this->firstActionWithId('sfd-110-221', 'double');

        self::assertSame(['kind' => 'this_combat', 'condition' => null], $node['duration'] ?? null);
    }

    /**
     * `Fortified Position` — "It gains [Shield 2] THIS COMBAT."
     *
     * The same missing Lexicon entry, on the keyword-grant path: the grant was published with
     * `duration: permanent`, i.e. a Shield that never expires.
     */
    public function test_a_keyword_grant_expires_with_its_combat(): void
    {
        $grant = $this->firstNodeMatching(
            'ogn-279-298',
            static fn (array $n): bool => ($n['grantedKeywordId'] ?? null) === 'shield',
        );

        self::assertSame(['kind' => 'this_combat', 'condition' => null], $grant['duration'] ?? null);
    }

    /**
     * `Tryndamere, Barbarian` — "you SCORE 1 POINT."
     *
     * Only the "gain" spelling consumed the measure noun; "score" reached the generic verb map
     * and left "point" behind on all 20 corpus nodes.
     */
    public function test_score_consumes_its_measure_noun(): void
    {
        $node = $this->firstActionWithId('ogn-034-298', 'gain_point');

        self::assertSame(['kind' => 'constant', 'amount' => 1], $node['amount']);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Volibear, Furious` — "deal 5 damage SPLIT AMONG any number of enemy units here."
     *
     * Rule 715.3 names Splitting a property of the Deal action. Without it the node reads
     * "deal 5 to EACH enemy unit here" — the difference between 5 damage against a board and 5
     * damage per unit on it.
     */
    public function test_split_damage_is_divided_not_repeated(): void
    {
        $node = $this->firstActionWithId('ogn-041-298', 'deal_damage');

        self::assertSame('split', $node['distribution'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Highlander` — "Choose a friendly unit. THE NEXT TIME IT DIES THIS TURN, recall it
     * exhausted instead."
     *
     * The window clause used to be stripped to the comma and thrown away, leaving an
     * unconditional recall: a free Base return rather than a one-shot death replacement.
     * `DelayedEffectNode.boundTo` exists for precisely this — one already-chosen object, not a
     * filtered category — and the antecedent pass fills it.
     */
    public function test_a_next_time_window_becomes_a_delayed_ability(): void
    {
        $delayed = $this->firstNodeMatching(
            'ogs-020-024',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'delayed',
        );

        self::assertSame('permanent_killed', $delayed['eventId']);
        self::assertSame('this_turn', $delayed['scope']);
        self::assertSame('first', $delayed['quantifier']);
        self::assertNull($delayed['filter'], 'A specific chosen unit, not a category of future ones.');
        self::assertIsString(
            $delayed['boundTo']['targetBindingId'] ?? null,
            'The watched object is the unit the Choose step named.',
        );

        // …and the recall it delays arrives exhausted, in ONE action rather than two: the
        // Lexicon folds "exhausted" onto the Action `exhaust`, so the second-verb path used to
        // split this into a recall plus a targetless exhaust.
        $recall = $this->firstActionWithId('ogs-020-024', 'recall');
        self::assertTrue($recall['enterExhausted']);
        self::assertNull($this->findActionWithId('ogs-020-024', 'exhaust'));
    }

    /**
     * `Butcher of the Sands` — "[Add] [E]2. SPEND THIS ENERGY ONLY TO PLAY UNITS OR ACTIVATED
     * ABILITIES OF UNITS."
     *
     * "spend" and "lose" share one canonical, so this was published as `spend_buff` — rule
     * 702.2.b's losing-a-buff action — with the restriction in `_unparsedContext`.
     */
    public function test_a_restricted_add_records_what_its_resource_may_pay_for(): void
    {
        $modifier = $this->firstNodeMatching(
            'ven-141-166',
            static fn (array $n): bool => ($n['permissionId'] ?? null) === 'spend_added_resource',
        );

        self::assertSame('restrict_permission', $modifier['operation']);
        self::assertSame(['unit'], $modifier['permissionFilter']['cardTypeIds']);
        self::assertTrue($modifier['permissionFilter']['includesAbilities']);
        self::assertNull(
            $this->findActionWithId('ven-141-166', 'spend_buff'),
            'Spending a resource is not losing a buff.',
        );
    }

    /**
     * `Forgotten Monument` — "Players can't score HERE until their third turn."
     *
     * The location was dropped and the ability read as a game-wide scoring ban. The catalogue
     * already encoded "here" in the id three times over (`played_here`, `revealed_here`,
     * `move_here_from_anywhere`); only this entry was missing.
     */
    public function test_a_location_scoped_permission_keeps_its_location(): void
    {
        $modifier = $this->firstNodeMatching(
            'sfd-209-221',
            static fn (array $n): bool => ($n['operation'] ?? null) === 'restrict_permission',
        );

        self::assertSame('score_here', $modifier['permissionId']);
        self::assertSame(['kind' => 'until_turn', 'condition' => null, 'ordinal' => 3], $modifier['duration']);
    }

    /**
     * `Illaoi, Prophet of the Great Kraken` — "play a … Tentacle unit token FROM BILGEWATER."
     *
     * Recorded for a while as a deliberate discard on the reading that a token's region had
     * nowhere to go. Rule 187.10 says otherwise in as many words: "A 1 [M] Tentacle token is a
     * domainless unit token with 1 Might AND THE BILGEWATER TAG."
     */
    public function test_a_token_region_is_a_tag(): void
    {
        $token = $this->firstNodeMatching(
            'ven-182-166',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'create_token',
        );

        self::assertSame(['Tentacle', 'Bilgewater'], $token['token']['tags']);
    }

    /**
     * `Sanction` — "Choose one — / Empower a unit. Disempower it at end of turn. / Disempower a
     * unit that's [Empowered]. Empower it at end of turn."
     *
     * Newlines do not survive tokenization, so each of the four sentences became its own mode:
     * a four-way choice where the card offers two, with "Disempower it" as a mode whose "it"
     * was empowered in a *different* mode.
     */
    public function test_a_bulleted_option_keeps_its_second_sentence(): void
    {
        $choice = $this->firstNodeMatching(
            'ven-035-166',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'choice',
        );

        self::assertCount(2, $choice['modes'], 'The card offers two modes, not four.');
        foreach ($choice['modes'] as $mode) {
            self::assertSame('sequence', $mode['kind']);
            self::assertCount(2, $mode['steps'], 'Each mode is an action plus its end-of-turn undo.');
        }
    }

    /**
     * `Unforgiven` — "Move a friendly unit TO OR FROM ITS BASE."
     *
     * One clause, two directions, which a single toZone/fromZone pair cannot state. Rule 420
     * makes Base an ordinary Move endpoint, so these are two ordinary moves the player picks
     * between — a `choice`, not an exotic single node.
     */
    public function test_a_two_directional_move_offers_both_directions(): void
    {
        $choice = $this->firstNodeMatching(
            'ogn-259-298',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'choice',
        );

        self::assertCount(2, $choice['modes']);
        self::assertSame('base', $choice['modes'][0]['toZone']['zoneId'] ?? null);
        self::assertNull($choice['modes'][0]['fromZone']);
        self::assertSame('base', $choice['modes'][1]['fromZone']['zoneId'] ?? null);
        self::assertNull($choice['modes'][1]['toZone']);
    }

    /**
     * `Fox-Fire` — "Kill ANY NUMBER OF units at a battlefield WITH TOTAL MIGHT 4 OR LESS."
     *
     * "Total" over a plural selection is a sum across it, not a threshold on each member: four
     * 1 [M] units satisfy a total of 4 and a per-candidate reading admits none of them. The
     * singular spelling of the same words keeps `aggregation` null.
     */
    public function test_total_might_over_a_group_is_a_sum(): void
    {
        $group = $this->firstActionWithId('ogn-256-298', 'kill');
        $comparison = $group['target']['filter']['statComparisons'][0] ?? null;

        self::assertSame('less_than_or_equal', $comparison['operator'] ?? null);
        self::assertSame('sum', $comparison['left']['aggregation'] ?? null);
        self::assertSame(4, $comparison['right']['amount'] ?? null);

        // `?? null` is deliberately absent here: the value under test IS null, so a
        // null-coalescing default could never fail and the assertion would be decorative.
        $single = $this->firstActionWithId('ven-154-166', 'kill');
        $singleLeft = $single['target']['filter']['statComparisons'][0]['left'];
        self::assertArrayHasKey('aggregation', $singleLeft);
        self::assertNull(
            $singleLeft['aggregation'],
            '"less Might than it" compares one candidate, so there is nothing to sum.',
        );
    }

    /**
     * `Green Father` — "When you conquer or hold, … replace THAT BATTLEFIELD with a Brush
     * battlefield token."
     *
     * Two halves, both previously missing: the pronoun is a PLACE (and `conquered`/`held` each
     * declare a `battlefield` parameter, contrary to a long-standing note in
     * `docs/CARDAST.md`), and the replacement is a predefined token the node had no slot for
     * (rule 187.8).
     */
    public function test_a_replacement_names_both_what_leaves_and_what_arrives(): void
    {
        $node = $this->firstActionWithId('unl-195-219', 'replace');

        self::assertSame(
            ['role' => 'event_param', 'eventParam' => 'battlefield'],
            $node['target']['reference'] ?? null,
        );
        self::assertSame('Brush', $node['replacement']['name'] ?? null);
        self::assertSame(['battlefield'], $node['replacement']['cardTypeIds'] ?? null);
    }

    /**
     * `Irresistible Faefolk` — "When I move to a battlefield, you may move an enemy unit to
     * THAT BATTLEFIELD."
     *
     * A place pronoun must resolve to a place. This one was filled twice with the wrong thing
     * before it was filled with the right one: first the trigger subject (the moving unit),
     * then a freshly minted antecedent (the enemy unit). `move_completed` declares two
     * locations, so the index abstains and the trigger clause's own preposition decides.
     */
    public function test_a_move_destination_pronoun_means_the_destination(): void
    {
        $node = $this->firstActionWithId('unl-112-219', 'move');

        self::assertSame(
            ['role' => 'event_param', 'eventParam' => 'to_location'],
            $node['toZone']['location']['reference'] ?? null,
        );
    }

    /**
     * `Loose Cannon` — "draw 1 IF YOU HAVE ONE OR FEWER CARDS IN YOUR HAND."
     *
     * A trailing condition, where only a leading one was recognised, so the draw was
     * unconditional. Two independent gaps stacked: the sentence shape, and `NUMBER_WORDS`
     * lacking 'one' while two other sites in the same class special-cased it inline.
     */
    public function test_a_trailing_condition_still_gates_its_effect(): void
    {
        $conditional = $this->firstNodeMatching(
            'ogn-251-298',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'conditional',
        );

        self::assertSame('comparison', $conditional['condition']['kind']);
        self::assertSame('hand_size', $conditional['condition']['left']['stat']);
        self::assertSame('less_than_or_equal', $conditional['condition']['operator']);
        self::assertSame(1, $conditional['condition']['right']['amount']);
        self::assertSame('draw', $conditional['then']['effectId'] ?? null);
    }

    /**
     * `Production Surge` — "This costs [E]2 less IF YOU CONTROL A MECH."
     *
     * The counter-example to the test above, and the reason that branch has a guard: a cost
     * modifier already states its own condition and resolved correctly all along. Wrapping it
     * in a conditional would swap a working representation for a second one — a regression the
     * gap counter cannot see.
     */
    public function test_a_conditional_cost_reduction_is_left_as_a_cost_modifier(): void
    {
        $modifier = $this->firstNodeMatching(
            'sfd-076-221',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'cost_modifier',
        );

        self::assertSame('own_play_cost', $modifier['appliesTo']);
        self::assertSame(2, $modifier['reductionPerMatch']['amount']);
    }

    /**
     * `Star-Crossed` — "Return A FRIENDLY UNIT AND AN ENEMY UNIT to their owners' hands."
     *
     * Two selections for one verb. Nothing is both friendly and enemy, so they cannot be one
     * filter; the target parser correctly stopped at "and", which stranded the second half and
     * the shared destination behind it.
     */
    public function test_two_coordinated_targets_become_two_actions(): void
    {
        $returns = $this->actionsWithId('unl-128-219', 'return');

        self::assertCount(2, $returns);
        self::assertSame('friendly', $returns[0]['target']['filter']['controller']);
        self::assertSame('enemy', $returns[1]['target']['filter']['controller']);
        foreach ($returns as $return) {
            self::assertSame('hand', $return['toZone']['zoneId'] ?? null);
        }
    }

    /**
     * `Rell, Magnetic` — "play an Equipment …, and ATTACH IT TO ME."
     *
     * Rule 434.1.a: "Attaching affects TWO cards at once." The node named only the first.
     */
    public function test_an_attach_names_its_host(): void
    {
        $node = $this->firstActionWithId('sfd-024-221', 'attach');

        self::assertSame(['role' => 'self'], $node['attachTo']['reference'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Blind Fury` — "Each opponent reveals the top card of THEIR Main Deck."
     *
     * The reveal-from-top parser accepted only "your", on a comment asserting no other
     * possessive was evidenced. Two cards disagree, and both lost their entire target phrase
     * to that early return.
     */
    public function test_a_deck_can_be_revealed_from_by_its_own_owner(): void
    {
        $node = $this->firstActionWithId('ogn-025-298', 'reveal');

        self::assertSame('main_deck', $node['target']['zone']['zoneId'] ?? null);
        self::assertSame('top', $node['target']['zone']['position'] ?? null);
        self::assertSame('target_binding', $node['target']['zone']['owner']['role'] ?? null);
    }

    /**
     * `Teemo, Strategist` — "Deal 1 to an enemy unit here FOR EACH CARD WITH [HIDDEN], then
     * recycle them."
     *
     * The amount-scaling probe ran only BEFORE the target, and the corpus fixes no order: an
     * effect with no target writes the factor first, one with a target writes it last.
     */
    public function test_an_amount_scales_by_a_factor_written_after_its_target(): void
    {
        $node = $this->firstActionWithId('ogn-121-298', 'deal_damage');

        self::assertSame('binary', $node['amount']['kind']);
        self::assertSame('multiply', $node['amount']['op']);
        self::assertSame('count', $node['amount']['right']['kind']);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * @return array<string, mixed>
     */
    private function firstActionWithId(string $cardId, string $effectId): array
    {
        $node = $this->findActionWithId($cardId, $effectId);
        self::assertNotNull($node, "No '{$effectId}' action found on {$cardId}.");

        return $node;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findActionWithId(string $cardId, string $effectId): ?array
    {
        return $this->actionsWithId($cardId, $effectId)[0] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function actionsWithId(string $cardId, string $effectId): array
    {
        return $this->nodesMatching(
            $cardId,
            static fn (array $n): bool => ($n['kind'] ?? null) === 'action' && ($n['effectId'] ?? null) === $effectId,
        );
    }

    /**
     * @param callable(array<string, mixed>): bool $predicate
     *
     * @return array<string, mixed>
     */
    private function firstNodeMatching(string $cardId, callable $predicate): array
    {
        $found = $this->nodesMatching($cardId, $predicate);
        self::assertNotEmpty($found, "No matching node found on {$cardId}.");

        return $found[0];
    }

    /**
     * Depth-first, so "first" means first in reading order rather than first at some depth.
     *
     * @param callable(array<string, mixed>): bool $predicate
     *
     * @return list<array<string, mixed>>
     */
    private function nodesMatching(string $cardId, callable $predicate): array
    {
        $found = [];
        $walk = static function ($node) use (&$walk, $predicate, &$found): void {
            if (!is_array($node)) {
                return;
            }

            if ($predicate($node)) {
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
        self::assertArrayHasKey($cardId, self::$cards, "{$cardId} is not in the corpus.");

        return self::$assembler->assemble(
            $cardId,
            self::$cards[$cardId]['rulesText'],
            self::$cards[$cardId]['isSpell'],
        );
    }
}
