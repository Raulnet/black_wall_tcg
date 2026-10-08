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
     *
     * **Schema 2.161 moved WHERE the bound is written, not WHETHER it is.** The clause said the
     * same thing as "Use only to play …" (`Lux, Crownguard` prints both), so it is normalized
     * onto `useRestriction.purposes` and the `restrict_permission` step is gone — see
     * {@see \App\Tests\Plugin\Riftbound\Ast\SpendRestrictionNormalizationTest}. What this
     * assertion has always been about is that the ability names what its Energy may pay for,
     * and that "spend" was not read as losing a buff; both still hold.
     */
    public function test_a_restricted_add_records_what_its_resource_may_pay_for(): void
    {
        $ability = $this->firstNodeMatching(
            'ven-141-166',
            static fn (array $n): bool => ($n['useRestriction']['purposes'] ?? null) !== null,
        );

        self::assertSame(
            [
                ['action' => 'play', 'cardTypeIds' => ['unit']],
                ['action' => 'activate_ability', 'cardTypeIds' => ['unit']],
            ],
            $ability['useRestriction']['purposes'],
        );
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
     * `Vi, Destructive` — "**Recycle 1 from your trash**: Give me +1 Might this turn."
     *
     * Le coût prenait sa carte nulle part : `target.zone` à `null`, et le mot « trash » absent
     * de l'artefact entier. Zéro diagnostic, zéro `_unparsedContext` — les trois rapports
     * restaient à zéro pendant que la clause perdait la seule chose qu'elle exige.
     *
     * Mesuré au moment de la découverte : **0 des 76 nœuds de coût du corpus** portait sa zone
     * d'origine. Trouvé non par un rapport mais par l'index inversé de l'étape 12, qui ne
     * pouvait relier cette carte à aucun des 102 fournisseurs de trash — alors qu'elle est
     * l'exemple que le dossier donne de l'axe Cost-enabling.
     *
     * Les trois formes du corpus sont couvertes ici : le nombre nu, le nombre suivi d'un nom
     * (`Last Rites`, « Recycle 2 CARDS from your trash ») et le groupe nominal
     * (`Assembly Rig`, « Recycle A UNIT from your trash »).
     */
    public function test_a_cost_names_the_zone_it_takes_from(): void
    {
        $expected = ['zoneId' => 'trash', 'owner' => ['role' => 'controller']];

        foreach (['ven-167-166', 'ogn-099-298', 'sfd-150-221', 'sfd-019-221'] as $cardId) {
            $cost = $this->firstCostOfKind($cardId, 'recycle');

            self::assertSame($expected, $cost['target']['zone'] ?? null, $cardId);
        }
    }

    /**
     * Le pendant négatif, et il compte autant : un `recycle` **sans** complément de zone n'en
     * gagne pas un par défaut.
     *
     * `Ekko, Recurrent` recycle *me* — la carte elle-même, où qu'elle soit. Lui prêter « your
     * trash » ferait dire au coût qu'il exige une trash garnie, ce qu'il n'exige pas, et
     * l'index compterait un demandeur de plus sur une pile qui n'y est pour rien.
     */
    public function test_a_cost_without_a_zone_phrase_stays_without_a_zone(): void
    {
        $cost = $this->firstCostOfKind('ogn-110-298', 'recycle');

        self::assertNull($cost['target']['zone'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    private function firstCostOfKind(string $cardId, string $kind): array
    {
        $costs = $this->nodesMatching(
            $cardId,
            static fn (array $n): bool => ($n['kind'] ?? null) === $kind && \array_key_exists('target', $n),
        );

        self::assertNotEmpty($costs, "No '{$kind}' cost found on {$cardId}.");

        return $costs[0];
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
     * `Rebuttal` — "gain control of it AND YOU MAY MAKE NEW CHOICES FOR IT."
     *
     * `make_new_choices` was built and reachable all along; the "and"-split simply refused a
     * second conjunct that opened with "you may" instead of a verb, so the clause that is the
     * whole reason to play the card sat in the gain_control node's `_unparsedContext`.
     */
    public function test_a_second_conjunct_may_open_with_its_own_you_may(): void
    {
        $abilities = $this->assemble('ven-152-166')['abilities'];
        $node = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'make_new_choices')[0] ?? null;
        $chosen = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose')[0] ?? null;

        // The binding's NAME comes from a counter that advances with every assembly, so it
        // differs between the corpus run and this per-card one - and between two assemblies of
        // the same card. What matters, and what is asserted here and below, is that the two
        // nodes name the SAME object.
        self::assertNotNull($node);
        self::assertSame($chosen['target']['bindingId'], $node['of']['reference']['targetBindingId'] ?? null);
    }

    /**
     * `Crescent Strike` — "Deal 4 to that unit AND 1 TO each other enemy unit there."
     *
     * Verb elision: the second conjunct repeats the argument frame and leaves the verb to be
     * understood. The whole area-damage half was dropped, and "each OTHER" excludes the unit
     * the sentence just named — not the spell, which is what `{role: self}` would have said.
     */
    public function test_an_elided_verb_is_recovered_from_the_first_conjunct(): void
    {
        $abilities = $this->assemble('unl-072-219')['abilities'];
        $nodes = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'deal_damage');
        $chosen = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose');

        self::assertCount(2, $nodes);
        self::assertSame(1, $nodes[1]['amount']['amount'] ?? null);
        self::assertSame(
            $chosen[1]['target']['bindingId'],
            $nodes[1]['target']['filter']['excludes']['targetBindingId'] ?? null,
        );
        self::assertSame([], $nodes[1]['_unparsedContext']);
    }

    /**
     * `Unyielding Spirit` — "Prevent all spell and ability DAMAGE this turn."
     *
     * "damage" is the head noun of the phrase the target already carries, but it lexes as the
     * Action `damage`, so it sat between the target and the window and stranded both.
     */
    public function test_prevent_reads_its_head_noun_and_its_window(): void
    {
        $node = $this->firstActionWithId('ogn-145-298', 'prevent_damage');

        self::assertSame(['kind' => 'this_turn', 'condition' => null], $node['duration'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Against the Odds` — "Give a friendly unit AT A BATTLEFIELD +2 [M] this turn for each
     * enemy unit THERE."
     *
     * An unqualified "at a battlefield" produces a zone KIND and no node, so "there" had
     * nothing to point at even though the sentence named the place. Compare "a battlefield you
     * control", which builds a node because the qualifier forces one.
     */
    public function test_an_unqualified_battlefield_can_still_answer_a_place_pronoun(): void
    {
        $abilities = $this->assemble('sfd-001-221')['abilities'];
        $node = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'count')[0] ?? null;
        $named = $this->collect(
            $abilities,
            // is_array first: an empty filter is emitted as a stdClass so that it survives
            // json_encode as `{}` rather than `[]`, and indexing one as an array is fatal.
            static fn (array $n): bool => is_array($n['filter'] ?? null)
                && ($n['filter']['cardTypeIds'] ?? null) === ['battlefield'],
        )[0] ?? null;

        self::assertNotNull($node);
        self::assertNotNull($named['bindingId'] ?? null);
        self::assertSame(
            $named['bindingId'],
            $node['of']['zone']['location']['reference']['targetBindingId'] ?? null,
        );
    }

    /**
     * `Peak Guardian` — "Then, IF I AM AT A BATTLEFIELD, buff all other friendly units THERE."
     *
     * The place is named by the condition, so "there" means the source's own battlefield —
     * the same referent the bare word "here" has, and the same predicate it maps to. A minted
     * indefinite battlefield here would let the buff land where the source is not.
     */
    public function test_a_place_pronoun_under_an_at_battlefield_condition_means_here(): void
    {
        $node = $this->collect(
            $this->assemble('ogn-223-298')['abilities'],
            static fn (array $n): bool => ($n['effectId'] ?? null) === 'buff'
                && is_array($n['target']['filter'] ?? null),
        )[0] ?? null;

        self::assertNotNull($node);
        self::assertContains('is_at_my_battlefield', $node['target']['filter']['namedConditions'] ?? []);
        self::assertNull($node['target']['zone']['location'] ?? null);
    }

    /**
     * `Overt Operation` — "FOR EACH FRIENDLY UNIT, you may spend its buff to ready IT."
     *
     * A pronoun inside a loop body means the item being iterated; nothing else can, because
     * the loop rebinds it every pass.
     */
    public function test_a_pronoun_in_a_for_each_body_means_the_iterated_item(): void
    {
        $node = $this->firstActionWithId('ogn-153-298', 'ready');

        self::assertSame('each_item', $node['target']['reference']['targetBindingId'] ?? null);
    }

    /**
     * `Decree of Strength` — "THEY reveal their hand and YOU choose a Mind card FROM IT. They
     * recycle that card."
     *
     * Two clauses, two subjects, and a zone the second names only by pronoun. All three
     * sentences depend on the split working: without it the choice vanished and the recycle
     * pointed at nothing.
     */
    public function test_coordinated_clauses_may_each_carry_their_own_subject(): void
    {
        $abilities = $this->assemble('ven-085-166')['abilities'];
        $choose = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose');
        $recycle = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'recycle')[0];

        self::assertCount(2, $choose);
        self::assertSame(['mind'], $choose[1]['target']['filter']['domainIds'] ?? null);
        self::assertSame('hand', $choose[1]['target']['zone']['zoneId'] ?? null);
        self::assertSame(
            $choose[1]['target']['bindingId'],
            $recycle['target']['reference']['targetBindingId'] ?? null,
        );
    }

    /**
     * `Mindsplitter` — "They reveal their hand. CHOOSE A CARD FROM IT, AND THEY DISCARD THAT
     * CARD."
     *
     * The zone ellipsis of the test above, carried across a SENTENCE boundary: "it" is the hand
     * the previous sentence revealed, so no parser seeing only this sentence can name it. The
     * whole trailing instruction — what happens to the chosen card — was dropped, and the choice
     * itself was avowed as carrying an unrecorded restriction that was in fact the zone.
     */
    public function test_a_choose_reads_the_zone_a_previous_sentence_revealed(): void
    {
        $abilities = $this->assemble('ogn-192-298')['abilities'];
        $choose = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose');
        $discard = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'discard')[0];

        self::assertCount(2, $choose);
        self::assertSame('hand', $choose[1]['target']['zone']['zoneId'] ?? null);
        // 424.3.a — the hand is the CHOSEN player's, not the controller's.
        self::assertSame(
            $choose[0]['target']['bindingId'],
            $choose[1]['target']['zone']['owner']['targetBindingId'] ?? null,
        );
        self::assertArrayNotHasKey('unrecordedRestriction', $choose[1]['target']);
        // 411.1 — "THEY discard", so the chosen player performs it.
        self::assertSame(
            $choose[0]['target']['bindingId'],
            $discard['source']['targetBindingId'] ?? null,
        );
        self::assertSame(
            $choose[1]['target']['bindingId'],
            $discard['target']['reference']['targetBindingId'] ?? null,
        );
    }

    /**
     * `Sabotage` — "Choose A NON-UNIT CARD from it, and recycle that card."
     *
     * The instruction is recovered like `Mindsplitter`'s, and "non-unit" is **recorded** since
     * schema 2.163 (task-154): `lacksCardTypeIds`, the negated twin of `cardTypeIds`. It was an
     * avowal (`unrecordedRestriction`) while no field of `SelectorFilterNode` could negate a card
     * type — an artifact without the qualifier would have admitted a unit card the card refuses.
     */
    public function test_a_negated_card_type_is_recorded_on_the_filter(): void
    {
        $abilities = $this->assemble('ogn-156-298')['abilities'];
        $choose = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose');
        $recycle = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'recycle')[0];

        self::assertCount(2, $choose);
        self::assertSame('hand', $choose[1]['target']['zone']['zoneId'] ?? null);
        self::assertArrayNotHasKey('unrecordedRestriction', $choose[1]['target']);
        self::assertSame(['unit'], $choose[1]['target']['filter']['lacksCardTypeIds'] ?? null);
        // 411.1 — nobody else is named, so the controller recycles.
        self::assertNull($recycle['source'] ?? null);
        self::assertSame(
            $choose[1]['target']['bindingId'],
            $recycle['target']['reference']['targetBindingId'] ?? null,
        );
    }

    /**
     * `Zhonya's Hourglass` — "The next time A FRIENDLY UNIT would die, kill this instead.
     * Recall THAT UNIT exhausted."
     *
     * The antecedent is a replacement's subject, not a Choose or a target, so every antecedent
     * search walked past it and the recall named nothing.
     */
    public function test_a_replacement_subject_can_be_an_antecedent(): void
    {
        $abilities = $this->assemble('ogn-077-298')['abilities'];
        $replacement = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'would_instead')[0];
        $recall = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'recall')[0];

        self::assertNotNull($replacement['subject']['bindingId'] ?? null);
        self::assertSame(
            $replacement['subject']['bindingId'],
            $recall['target']['reference']['targetBindingId'] ?? null,
        );
    }

    /**
     * `Temporal Breach` — "Banish a unit, then its owner plays it TO THE SAME LOCATION."
     *
     * The place is named by an object rather than by a battlefield. The role has to change,
     * not just the id: `target_binding` at the unit's binding would say the destination IS
     * the unit.
     */
    public function test_the_same_location_means_the_bound_objects_location(): void
    {
        $node = $this->firstActionWithId('ven-066-166', 'play');

        self::assertSame(
            'location_of_binding',
            $node['toZone']['location']['reference']['role'] ?? null,
        );
    }

    /**
     * `Vex, Mocking` — "When you [Stun] an enemy unit AT A BATTLEFIELD, you may move me to
     * THAT BATTLEFIELD."
     *
     * `unit_stunned` declares no location parameter, correctly — a Stun happens to a unit.
     * The battlefield the card means is that unit's own location, which is what
     * `location_of_event_param` states without making the dictionary lie about the event.
     */
    public function test_a_place_pronoun_can_mean_an_event_participants_location(): void
    {
        $node = $this->firstActionWithId('unl-055-219', 'move');

        self::assertSame(
            ['role' => 'location_of_event_param', 'eventParam' => 'unit'],
            $node['toZone']['location']['reference'] ?? null,
        );
    }

    /**
     * `Nami, Headstrong` — "the next time you play a unit this turn, ready it AND [BUFF] IT."
     *
     * The delay is stated once and covers both clauses. Split as siblings, the buff happened
     * immediately and to nothing in particular while the ready waited.
     */
    public function test_a_delay_covers_both_clauses_it_joins(): void
    {
        $delayed = $this->firstNodeMatching(
            'unl-052-219',
            static fn (array $n): bool => ($n['kind'] ?? null) === 'delayed',
        );

        self::assertSame('sequence', $delayed['appliedEffect']['kind'] ?? null);
        self::assertSame(
            ['role' => 'event_param'],
            $delayed['appliedEffect']['steps'][1]['target']['reference'] ?? null,
        );
    }

    /**
     * `Noxian Guillotine` — "Choose a unit. Kill it the next time it takes damage this turn. /
     * [Legion] — Kill IT NOW INSTEAD."
     *
     * The referent is in a different AbilityNode, which every antecedent pass is scoped away
     * from, and "instead" is rule 158.2: the bonus clause replaces the base effect rather
     * than adding to it. Without both, the card kills the unit twice and names it never.
     */
    public function test_a_bonus_clause_points_at_the_base_effect_and_replaces_it(): void
    {
        $abilities = $this->assemble('ogn-254-298')['abilities'];
        $bonus = null;
        foreach ($abilities as $ability) {
            if (($ability['kind'] ?? null) === 'static' && ($ability['condition'] ?? null) !== null) {
                $bonus = $ability['modifier'];
                break;
            }
        }

        self::assertNotNull($bonus);
        self::assertTrue($bonus['replacesPrevious'] ?? false);
        $chosen = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose')[0];
        self::assertSame(
            $chosen['target']['bindingId'],
            $bonus['target']['reference']['targetBindingId'] ?? null,
        );
        self::assertSame([], $bonus['_unparsedContext']);
    }

    /**
     * `Jagged Cutlass` — "Equip :rb_rune_body: (…)".
     *
     * The source data is missing the brackets every other Equip card has. Read as content,
     * "Equip" lexes as the Action `attach` and the card became a static attach with its cost
     * in `_unparsedContext`: Equipment that equips for free.
     */
    public function test_an_unbracketed_keyword_with_a_cost_is_still_that_keyword(): void
    {
        $abilities = $this->assemble('ven-073-166')['abilities'];

        self::assertSame('activated', $abilities[0]['kind'] ?? null);
        self::assertSame('attach', $abilities[0]['effect']['effectId'] ?? null);
        self::assertSame('body', $abilities[0]['costs'][0]['domain'] ?? null);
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
     * `Shadow Order Disciple` — "you may [Burn 1] TO give me +1 [M] this turn."
     *
     * Burning existed as an effect and not as a cost, so the clause parsed as a bare burn and
     * lost the purpose clause: milling yourself for nothing.
     */
    public function test_burn_can_be_paid_as_a_cost(): void
    {
        $gate = $this->collect(
            $this->assemble('ven-095-166')['abilities'],
            static fn (array $n): bool => ($n['kind'] ?? null) === 'cost_gated',
        )[0] ?? null;

        self::assertNotNull($gate);
        self::assertSame('burn', $gate['cost']['kind'] ?? null);
        self::assertSame('might', $gate['then']['attribute'] ?? null);
    }

    /**
     * `Brush` — "you may replace this WITH THE BATTLEFIELD IT REPLACED."
     *
     * Which battlefield a token displaced is state the game must track for rule 187.8's swap
     * to be playable at all, so the relation exists and only its name was missing. The
     * previous schema comment concluded the clause was inexpressible — a claim about the
     * schema, read as one about the game.
     */
    public function test_a_token_can_name_the_object_it_replaced(): void
    {
        $node = $this->firstActionWithId('unl-t03', 'replace');

        self::assertSame(['role' => 'replaced_by_self'], $node['replacement']['reference'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Switcheroo` — "Swap the Might of TWO UNITS AT THE SAME BATTLEFIELD this turn."
     *
     * Two defects in one clause. The stat is the head noun of the phrase, so the generic
     * target parse failed and the only swap node in the corpus published `target: null,
     * attribute: null` — a swap that swaps nothing. And "the same battlefield" here names no
     * antecedent: it is a constraint the two chosen units place on each other, which used to
     * resolve to the selection's own binding, i.e. "at the location of themselves".
     */
    public function test_swap_reads_its_stat_and_its_pair(): void
    {
        $node = $this->firstActionWithId('sfd-145-221', 'swap_values');

        self::assertSame('might', $node['attribute']);
        self::assertSame(2, $node['target']['quantity']['amount'] ?? null);
        self::assertContains('is_at_same_location', $node['target']['filter']['namedConditions'] ?? []);
        self::assertNull($node['target']['zone']['location'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Riposte` — "Choose a friendly unit and a spell. Counter THAT SPELL and give THAT UNIT
     * +[M] equal to THAT SPELL'S ENERGY COST this turn."
     *
     * Two defects again, and they compounded. The grant has no number — the number is what
     * the trailing phrase computes — so the whole second conjunct was dropped. And with two
     * Chooses the antecedent passes refuse as ambiguous, which is right in general and wrong
     * here: each pronoun names its own card type, and each type matches one Choose.
     */
    public function test_two_chooses_are_told_apart_by_the_type_each_pronoun_names(): void
    {
        $abilities = $this->assemble('sfd-206-221')['abilities'];
        $chooses = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose');
        $counter = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'counter')[0];
        $grant = $this->collect(
            $abilities,
            static fn (array $n): bool => ($n['kind'] ?? null) === 'modifier' && ($n['attribute'] ?? null) === 'might',
        )[0];

        [$unit, $spell] = [$chooses[0]['target']['bindingId'], $chooses[1]['target']['bindingId']];
        self::assertSame($spell, $counter['target']['reference']['targetBindingId'] ?? null);
        self::assertSame($unit, $grant['target']['reference']['targetBindingId'] ?? null);
        self::assertSame('energy_cost', $grant['amount']['stat'] ?? null);
        self::assertSame($spell, $grant['amount']['of']['reference']['targetBindingId'] ?? null);
    }

    /**
     * `Tricksy Tentacles` — "Move any number of enemy units WITH THE SAME CONTROLLER AND A
     * TOTAL MIGHT OF 8 OR LESS to A SINGLE LOCATION."
     *
     * Three qualifiers in one phrase, and each blocked the next: the "and a total Might of"
     * spelling was unwired (only "with total Might" was), so the filter and the destination
     * behind it were both lost. Both "same controller" and "single" describe a GROUP sharing
     * something with itself — there is no object to point at, which is why the controller
     * reference could never resolve.
     */
    public function test_a_group_can_share_a_controller_and_a_destination_with_itself(): void
    {
        $node = $this->firstActionWithId('unl-054-219', 'move');
        $filter = $node['target']['filter'];

        self::assertContains('is_same_controller', $filter['namedConditions'] ?? []);
        self::assertArrayNotHasKey('controllerRef', $filter);
        self::assertSame('sum', $filter['statComparisons'][0]['left']['aggregation'] ?? null);
        self::assertSame(8, $filter['statComparisons'][0]['right']['amount'] ?? null);
        self::assertSame('battlefield', $node['toZone']['zoneId'] ?? null);
        self::assertSame([], $node['_unparsedContext']);
    }

    /**
     * `Akali, Deadly Weapon` — "deal 1 to a unit at a battlefield I MOVED TO OR FROM."
     *
     * `move_completed` declares `to_location` and `from_location` separately - correctly,
     * they are different places - and the card accepts either. A single-valued `eventParam`
     * cannot say that, so the whole relative clause was dropped and the damage could land at
     * any battlefield on the board.
     */
    public function test_a_place_can_be_either_of_two_event_parameters(): void
    {
        $node = $this->firstActionWithId('ven-021-166', 'deal_damage');

        self::assertSame(
            ['role' => 'event_param', 'eventParams' => ['to_location', 'from_location']],
            $node['target']['zone']['location']['reference'] ?? null,
        );
    }

    /**
     * `Zed, Without a Sound` — "Move me and a Shadow Clone you control TO EACH OTHER'S
     * LOCATIONS."
     *
     * A reciprocal move, written out as the two moves rule 811.1.d.2 already spells long for
     * Tideturner. Order is load-bearing: the source moves to the clone's live location first,
     * the clone then moves to where the source WAS (`self_before_move`) - reversed, both would
     * end up in the same place.
     */
    public function test_a_reciprocal_move_is_two_moves_in_the_right_order(): void
    {
        $moves = $this->collect(
            $this->assemble('ven-112-166')['abilities'],
            static fn (array $n): bool => ($n['effectId'] ?? null) === 'move',
        );

        self::assertCount(2, $moves);
        self::assertSame(['role' => 'self'], $moves[0]['target']['reference'] ?? null);
        self::assertSame('location_of_binding', $moves[0]['toZone']['location']['reference']['role'] ?? null);
        self::assertSame(
            $moves[0]['toZone']['location']['reference']['targetBindingId'],
            $moves[1]['target']['bindingId'] ?? null,
        );
        self::assertSame(['role' => 'self_before_move'], $moves[1]['toZone']['location']['reference'] ?? null);
    }

    /**
     * `Dominus` — "This turn, double a unit's Might AND GIVE IT '[Rainbow][Rainbow]: Ready
     * me.'"
     *
     * Two failures at once. The clause halves are cut from a punctuation-FILTERED token list,
     * and the granted ability's cost/effect boundary is a COLON - so the clause reached the
     * wrapper already stripped of the one character identifying it. And the leading window
     * scopes both halves, which the split branch never applied: the grant read as permanent, a
     * spell handing out an ability forever.
     */
    public function test_a_granted_ability_survives_the_and_split_with_its_window(): void
    {
        $grant = $this->collect(
            $this->assemble('ven-142-166')['abilities'],
            static fn (array $n): bool => ($n['operation'] ?? null) === 'grant_ability',
        )[0] ?? null;

        self::assertNotNull($grant);
        self::assertSame('activated', $grant['grantedAbility']['kind'] ?? null);
        self::assertSame('ready', $grant['grantedAbility']['effect']['effectId'] ?? null);
        self::assertCount(2, $grant['grantedAbility']['costs']);
        self::assertSame(['kind' => 'this_turn', 'condition' => null], $grant['duration'] ?? null);
    }

    /**
     * `Repulse` — "Counter an enemy spell or ability THAT CHOOSES IT AND NO OTHER FRIENDLY
     * UNIT."
     *
     * The chosen object is named by a pronoun, and a SelectorFilterNode cannot say "is the
     * object bound to X" - so the relative clause was dropped and the card countered any enemy
     * spell at all. Written as the pair it is: at least one friendly unit is chosen, and none
     * other than the bound one.
     */
    public function test_a_targets_filter_can_be_bounded_from_both_sides(): void
    {
        $abilities = $this->assemble('unl-106-219')['abilities'];
        $counter = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'counter')[0];
        $chosen = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose')[0];
        $filter = $counter['target']['filter'];

        self::assertSame('friendly', $filter['targetsFilter']['controller'] ?? null);
        self::assertSame(
            $chosen['target']['bindingId'],
            $filter['lacksTargetsFilter']['excludes']['targetBindingId'] ?? null,
        );
        self::assertSame([], $counter['_unparsedContext']);
    }

    /**
     * `Dazzling Aurora` — "reveal cards from the top of your Main Deck UNTIL YOU REVEAL A
     * UNIT. Play it…"
     *
     * A repetition bounded by a condition rather than a count. The stopping rule is what makes
     * the next sentence's "it" a unit, so losing it lost both.
     */
    public function test_a_repetition_can_be_bounded_by_a_condition(): void
    {
        $abilities = $this->assemble('ogn-160-298')['abilities'];
        $repeat = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'repeat')[0];
        $play = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'play')[0];

        self::assertNull($repeat['times']);
        self::assertSame('matches_filter', $repeat['until']['kind'] ?? null);
        self::assertSame(['unit'], $repeat['until']['filter']['cardTypeIds'] ?? null);
        self::assertSame(
            $repeat['effect']['target']['bindingId'],
            $play['target']['reference']['targetBindingId'] ?? null,
        );
    }

    /**
     * `Promising Future` — "Each player LOOKS AT the top 5 cards of their Main Deck, CHOOSES
     * ONE, then RECYCLES THE REST. … each player plays THOSE CARDS, ignoring Energy costs."
     *
     * One sentence, three instructions, separated by commas the subject-stripping path had
     * already filtered away - so only the first verb was ever read. Split into three, the
     * pool machinery resolves "one" and "the rest" by itself.
     */
    public function test_a_comma_separated_verb_list_is_three_instructions(): void
    {
        $abilities = $this->assemble('ogn-115-298')['abilities'];
        $chosen = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose')[0] ?? null;
        $recycle = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'recycle')[0] ?? null;
        $play = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'play')[0] ?? null;

        self::assertNotNull($chosen);
        self::assertSame('reveal_target_1', $chosen['target']['fromAmong']['targetBindingId'] ?? null);
        self::assertSame('reveal_target_1', $recycle['target']['fromAmong']['targetBindingId'] ?? null);
        self::assertSame('each', $play['target']['determiner'] ?? null);
        // 'energy', not 'all' - the card's own reminder says "They must still pay Power
        // costs."
        self::assertSame('energy', $play['ignoresCost'] ?? null);
    }

    /**
     * `Divine Judgment` — "Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their
     * hands. RECYCLE THE REST."
     *
     * "The rest" normally names the remainder of ONE pool. With four selections there is no
     * single pool, so the reference stayed dangling - and the fix is the observation that the
     * remainder DISTRIBUTES over the choices rather than naming a fifth thing.
     */
    public function test_a_remainder_distributes_over_several_choices(): void
    {
        $abilities = $this->assemble('ogn-244-298')['abilities'];
        $chooses = $this->collect($abilities, static fn (array $n): bool => ($n['kind'] ?? null) === 'choose');
        $recycles = $this->collect($abilities, static fn (array $n): bool => ($n['effectId'] ?? null) === 'recycle');

        self::assertCount(4, $chooses);
        self::assertCount(4, $recycles);
        foreach ($recycles as $index => $recycle) {
            self::assertSame(
                $chooses[$index]['target']['bindingId'],
                $recycle['target']['filter']['excludes']['targetBindingId'] ?? null,
            );
        }
    }

    /**
     * `Akali, Silent` — "I can't be chosen by enemy spells and abilities UNLESS I'M IN COMBAT."
     *
     * The fourth failure mode of this file's list, and the purest example of it: the trailer
     * was consumed by nobody, the restriction node came out byte-identical to `Ruin Runner`'s
     * unconditional one, and every reader would have applied it PERMANENTLY — strictly more
     * than the card. "unless X" is "while NOT X", so it lands in the condition slot the
     * leading "While X," form already fills, wrapped in the `not` the schema already declares.
     */
    public function test_an_unless_clause_is_the_negated_condition_of_the_restriction(): void
    {
        $ability = $this->assemble('ven-038-166')['abilities'][0];

        self::assertSame('restrict_permission', $ability['modifier']['operation']);
        self::assertSame('chosen_by_enemy_spells', $ability['modifier']['permissionId']);
        self::assertSame('logical', $ability['condition']['kind']);
        self::assertSame('not', $ability['condition']['op']);
        self::assertSame('is_in_combat', $ability['condition']['conditions'][0]['conditionId']);
    }

    /**
     * `Sacred Protector` — "I don't deal combat damage UNLESS I'M AT A BATTLEFIELD WITH
     * EXACTLY ONE OTHER UNIT YOU CONTROL."
     *
     * Same clause position. Until task-199 the condition grammar could not place the predicate
     * and kept an AVOWAL; answering the prefix `is_at_battlefield` alone would have lifted a
     * restriction the card keeps. Both clauses are now read: the source at a battlefield AND
     * exactly one other friendly unit there.
     */
    public function test_an_unless_clause_is_read_as_the_negated_population_condition(): void
    {
        $ability = $this->assemble('ven-129-166')['abilities'][0];

        self::assertSame('deal_combat_damage', $ability['modifier']['permissionId']);
        self::assertSame('not', $ability['condition']['op']);
        // task-199 (CardAst 2.174) — « I'm at a battlefield » ET le compte exact « here ».
        $both = $ability['condition']['conditions'][0];
        self::assertSame('and', $both['op']);
        self::assertSame('is_at_battlefield', $both['conditions'][0]['conditionId']);
        self::assertSame('exactly', $both['conditions'][1]['target']['determiner']);
        self::assertSame(1, $both['conditions'][1]['target']['quantity']['amount']);
        self::assertSame(['role' => 'self'], $both['conditions'][1]['target']['filter']['excludes']);
    }

    /**
     * `Ruin Runner` — "I can't be chosen by enemy spells and abilities."
     *
     * The other half of the pair, and the reason the two cards had to become distinguishable:
     * this one carries no exception at all, so its condition stays `null` — the reading a
     * reader is entitled to trust once the clause above is no longer lost.
     */
    public function test_a_restriction_without_an_exception_keeps_a_null_condition(): void
    {
        $ability = $this->assemble('sfd-105-221')['abilities'][0];

        self::assertSame('chosen_by_enemy_spells', $ability['modifier']['permissionId']);
        self::assertNull($ability['condition']);
    }

    /**
     * Collects every node of an ALREADY-ASSEMBLED ability tree that matches a predicate.
     *
     * The companion to nodesMatching(), and the difference matters: that one assembles the
     * card afresh on each call, and the binding counter it draws from advances with every
     * assembly, so two calls for the same card produce two DIFFERENT sets of binding names.
     * Any test that compares a reference against the binding it should point at has to look
     * at one tree, not two.
     *
     * @param array<int, mixed> $abilities
     *
     * @return list<array<string, mixed>>
     */
    private function collect(array $abilities, callable $predicate): array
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
        $walk($abilities);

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
