<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardProfile;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundTrashRecursion;
use PHPUnit\Framework\TestCase;

/**
 * The profiler is what makes the usage bound trustworthy: it decides, per card, whether a
 * recursion effect can actually bring it back. Reading the rules text with a regex missed
 * two of the nine recursion cards of the corpus (`src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#corpus`), so the
 * assertions below cover the shapes that broke it — a nested effect, a `self` determiner,
 * a tag filter and a quantity.
 *
 * The last test runs against the **real** generated artifacts, so a change in the AST
 * schema that silently stops producing these nodes fails here rather than downstream.
 */
final class RiftboundRecursionProfilerTest extends TestCase
{
    private RiftboundRecursionProfiler $profiler;

    protected function setUp(): void
    {
        $this->profiler = new RiftboundRecursionProfiler(
            new RiftboundCardAstReader(\dirname(__DIR__, 2) . '/Fixtures/CardAst'),
        );
    }

    public function test_it_reads_a_typed_recursion_from_the_ast(): void
    {
        $profile = $this->profiler->profile($this->card('ogn-003-298', ['unit']));

        self::assertTrue($profile->astAvailable);
        self::assertCount(1, $profile->trashRecursions);
        self::assertSame(['spell'], $profile->trashRecursions[0]->cardTypeIds);
        self::assertFalse($profile->trashRecursions[0]->self);
        self::assertSame(1, $profile->trashRecursions[0]->returnsPerPlay);
    }

    public function test_it_finds_a_recursion_nested_inside_a_sequence(): void
    {
        // The `self` return of the fixture sits behind a discard step, not at the root.
        $profile = $this->profiler->profile($this->card('ogn-004-298', ['unit']));

        self::assertCount(1, $profile->trashRecursions);
        self::assertTrue($profile->trashRecursions[0]->self);
    }

    public function test_it_reads_a_keyword_from_the_ast(): void
    {
        self::assertTrue($this->profiler->profile($this->card('ogn-005-298', ['gear']))->hasFlow());
        self::assertFalse($this->profiler->profile($this->card('ogn-001-298', ['spell']))->hasFlow());
    }

    /**
     * Giving Flow to *another* card is not having it (`ven-113-166` in the real corpus).
     * Only the `alternate_play_cost` ability of the card itself is one extra execution of
     * that card — the fixture here is the grant shape, which writes `grantedKeywordId`
     * and must stay invisible to `hasFlow()`. Confusing the two would add a phantom use
     * to every copy of the granting card (`src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#flow`).
     */
    public function test_granting_a_keyword_to_another_card_is_not_having_it(): void
    {
        self::assertFalse($this->profiler->profile($this->card('ogn-010-298', ['unit']))->hasFlow());
    }

    /**
     * The other half of the same coin: granting is invisible to `printedKeywords`, and it has
     * to be *visible* somewhere. Until 2026-08-05 it was visible nowhere, and a deck whose
     * whole combat plan was granted rather than printed measured as having none.
     *
     * The fixture grants `Assault 2` to a chosen unit, so the keyword is not the card's own —
     * `keywordValue()` must stay at 0 while `grantedValue()` answers 2.
     */
    public function test_it_reads_a_granted_keyword_without_confusing_it_for_a_printed_one(): void
    {
        $profile = $this->profiler->profile($this->card('ogn-028-298', ['unit']));

        self::assertSame(['assault'], $profile->grantedKeywordIds());
        self::assertSame(2, $profile->grantedValue('assault'));
        self::assertSame(0, $profile->keywordValue('assault'), 'Granting Assault is not having it.');
        self::assertSame([], $profile->printedKeywords);
    }

    /**
     * A unit handing the keyword to **itself** is nearly a printed keyword with a clause; one
     * handing it to a friend is a service to the rest of the deck. 59 of the corpus's 109
     * grants point at `self`, so collapsing the two would let a wall of self-buffs read as a
     * support engine.
     *
     * The fixture also carries no amount, which is the majority shape (84 of 109): Tank takes
     * no X, and rule 815 gives it none. `grantedValue()` still answers 1 there, the same
     * convention `keywordValue()` applies to an omitted X (807.1.b.3 and its siblings).
     */
    public function test_it_separates_a_grant_to_itself_from_a_grant_to_another(): void
    {
        $itself = $this->profiler->profile($this->card('ogn-029-298', ['unit']));

        self::assertSame(['tank'], $itself->grantedKeywordIds());
        self::assertSame([], $itself->grantedKeywordIds(toOthersOnly: true));
        self::assertSame(1, $itself->grantedValue('tank'), 'No amount in the artifact means 1.');

        $others = $this->profiler->profile($this->card('ogn-028-298', ['unit']));
        self::assertSame(['assault'], $others->grantedKeywordIds(toOthersOnly: true));
    }

    /** A card that grants nothing reports nothing, rather than a zero for every keyword. */
    public function test_a_card_that_grants_nothing_has_no_granted_keywords(): void
    {
        $profile = $this->profiler->profile($this->card('ogn-001-298', ['spell']));

        self::assertSame([], $profile->grantedKeywords);
        self::assertSame(0, $profile->grantedValue('assault'));
    }

    public function test_a_card_without_an_artifact_is_marked_unavailable(): void
    {
        $profile = $this->profiler->profile($this->card('ogn-999-298', ['unit']));

        self::assertFalse($profile->astAvailable);
        self::assertSame([], $profile->trashRecursions);
    }

    public function test_a_type_filter_only_matches_that_type(): void
    {
        $recursion = new RiftboundTrashRecursion(false, ['spell'], [], [], 1);

        self::assertTrue($this->profiler->matches($recursion, $this->profile(['spell']), 'enabler'));
        self::assertFalse($this->profiler->matches($recursion, $this->profile(['unit']), 'enabler'));
    }

    public function test_an_empty_facet_does_not_restrict(): void
    {
        $recursion = new RiftboundTrashRecursion(false, [], [], [], 1);

        self::assertTrue($this->profiler->matches($recursion, $this->profile(['unit']), 'enabler'));
    }

    public function test_a_self_recursion_only_matches_its_own_card(): void
    {
        $recursion = new RiftboundTrashRecursion(true, [], [], [], 1);

        $itself = new RiftboundCardProfile('enabler', ['spell'], [], [], [], [], 0, false, true);
        self::assertTrue($this->profiler->matches($recursion, $itself, 'enabler'));
        self::assertFalse($this->profiler->matches($recursion, $this->profile(['spell']), 'enabler'));
    }

    /** Starhound filters on tags, which the AST writes as labels and the base as slugs. */
    public function test_a_tag_filter_matches_on_the_slugified_tag(): void
    {
        $recursion = new RiftboundTrashRecursion(false, [], ['poro'], [], 1);

        self::assertTrue($this->profiler->matches($recursion, $this->profile(['unit'], ['poro']), 'enabler'));
        self::assertFalse($this->profiler->matches($recursion, $this->profile(['unit'], ['mech']), 'enabler'));
    }

    /**
     * The nine recursion cards of the real corpus, with what each of them brings back.
     * Regenerating the artifacts must keep producing them.
     *
     * The enumeration alone is a one-way guard — it catches a recursion card that
     * disappears, never one that appears. A new set is exactly when that matters: the
     * Vendetta corpus added a ninth card (`ven-103-166`) that no assertion here would have
     * noticed, while `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#flow` kept claiming eight. Hence the corpus-wide
     * sweep below: any card the profiler starts or stops seeing as an enabler fails here.
     */
    public function test_the_real_corpus_still_exposes_its_recursion_cards(): void
    {
        $corpusDir = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        // The CardAst artifacts are gitignored (regenerated in full by
        // `riftbound:ast:generate`), so a fresh clone has none until that
        // command is run. Skipping is the honest outcome there - asserting on
        // an empty corpus would report "the recursion cards disappeared",
        // which is a very different and misleading failure.
        if (glob($corpusDir . '/*.json') === []) {
            self::markTestSkipped(
                'No generated CardAst artifacts - run `php bin/console riftbound:ast:generate` first.',
            );
        }

        $profiler = new RiftboundRecursionProfiler(new RiftboundCardAstReader($corpusDir));

        $expected = [
            'ogn-165-298' => ['unit'],      // Cemetery Attendant
            'ogn-170-298' => ['unit'],      // Morbid Return
            'ogn-264-298' => [],            // Guerilla Warfare, filters on the Hidden keyword
            'ogs-010-024' => ['spell'],     // Annie, Stubborn
            'sfd-035-221' => ['unit', 'gear'], // Guardian of the Passage
            'sfd-061-221' => ['gear'],      // Aspiring Engineer
            'unl-167-219' => [],            // Starhound, filters on tags
            'ven-103-166' => ['unit'],      // Shadows of the Past, returns up to two
        ];

        foreach ($expected as $originId => $cardTypeIds) {
            $recursions = $profiler->profile($this->card($originId, []))->trashRecursions;

            self::assertCount(1, $recursions, $originId);
            self::assertSame($cardTypeIds, $recursions[0]->cardTypeIds, $originId);
        }

        // Super Mega Death Rocket! returns itself — the shape the regex sweep missed.
        $self = $profiler->profile($this->card('ogn-252-298', []))->trashRecursions;
        self::assertCount(1, $self);
        self::assertTrue($self[0]->self);

        // Guerilla Warfare returns up to two Hidden cards in one resolution.
        $hidden = $profiler->profile($this->card('ogn-264-298', []))->trashRecursions[0];
        self::assertSame(['hidden'], $hidden->keywordIds);
        self::assertSame(2, $hidden->returnsPerPlay);

        // Starhound reaches four creature tags.
        $tags = $profiler->profile($this->card('unl-167-219', []))->trashRecursions[0];
        self::assertSame(['bird', 'cat', 'dog', 'poro'], $tags->tagIds);

        // Shadows of the Past brings back two units in one resolution, like Guerilla
        // Warfare — the quantity is what makes an enabler worth more than its copies.
        $twoUnits = $profiler->profile($this->card('ven-103-166', []))->trashRecursions[0];
        self::assertSame(2, $twoUnits->returnsPerPlay);

        // Nothing outside that list may be an enabler either: a card the profiler starts
        // seeing changes every `maxUses` bound of a deck holding it, silently.
        $all = array_merge(array_keys($expected), ['ogn-252-298']);
        sort($all);

        self::assertSame(
            $all,
            $this->allRecursionCards($profiler, $corpusDir),
            'The corpus recursion cards changed — update this list and src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#flow.',
        );
    }

    /**
     * The twelve "play a card from your trash" cards of the real corpus, split by the AST
     * determiner that decides *who* gains the extra use — the question `docs/DECK_ANALYSE.md`
     * §9.6 left open until the data answered it.
     *
     * The three groups behave differently enough that lumping them together would be wrong:
     * a targeted effect feeds its targets, a `self` one is an unbounded loop on its own
     * card, and the blanket permission lifts the ceiling off a whole deck.
     */
    public function test_the_real_corpus_still_exposes_its_play_from_trash_cards(): void
    {
        $corpusDir = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        if (glob($corpusDir . '/*.json') === []) {
            self::markTestSkipped(
                'No generated CardAst artifacts - run `php bin/console riftbound:ast:generate` first.',
            );
        }

        $profiler = new RiftboundRecursionProfiler(new RiftboundCardAstReader($corpusDir));

        $targeted = [
            'ogn-112-298' => ['spell'],  // Kai'Sa, Evolutionary
            'ogn-112a-298' => ['spell'], // Kai'Sa, alternate art
            'ogn-196-298' => ['unit'],   // Soulgorger
            'ogn-198-298' => ['unit'],   // The Harrowing
            // The three below joined the list when the play cost-limit clause
            // started being consumed: "play a unit WITH COST NO MORE THAN [E]3
            // AND NO MORE THAN [Rainbow] from your trash" used to strand its
            // own "from your trash", so the profiler saw no trash play at all.
            'ogn-226-298' => ['unit'],   // Spectral Matron
            'rad-135-167' => ['unit', 'gear'], // corpus 2026-10-14 : Remember the Fallen (RAD) — « up to 3 units and/or gear »
            'sfd-026-221' => [],         // Rumble, Hotheaded — filters on the Mech tag
            'sfd-026a-221' => [],        // Rumble, alternate art
            'sfd-140-221' => ['spell'],  // Fizz, Trickster
            'sfd-165-221' => ['unit'],   // Glasc Mixologist
            'unl-142-219' => ['unit'],   // Heedless Resurrection
            'unl-168-219' => ['unit'],   // Undying Loyalty
        ];
        $selfPlaying = ['ogn-037-298', 'unl-025-219', 'unl-186-219',
            'rad-120-167', // corpus 2026-10-08 : Meticulous Restorationist (RAD) — « play me from your trash »
            'rad-010-167', // corpus 2026-10-14 : Forbidden Technique (RAD) — « you may play this from your trash »
        ];
        $blanket = ['ven-022-166'];      // Endless Riches

        foreach ($targeted as $originId => $cardTypeIds) {
            $plays = $profiler->profile($this->card($originId, []))->trashPlays;

            self::assertCount(1, $plays, $originId);
            self::assertFalse($plays[0]->self, $originId);
            self::assertFalse($plays[0]->blanket, $originId);
            self::assertSame($cardTypeIds, $plays[0]->cardTypeIds, $originId);
        }

        foreach ($selfPlaying as $originId) {
            $profile = $profiler->profile($this->card($originId, []));
            self::assertTrue($profile->trashPlays[0]->self, $originId);
            self::assertTrue($profile->replaysItselfFromTrash(), $originId);
        }

        foreach ($blanket as $originId) {
            $profile = $profiler->profile($this->card($originId, []));
            self::assertTrue($profile->trashPlays[0]->blanket, $originId);
            self::assertTrue($profile->grantsBlanketTrashAccess(), $originId);
        }

        $all = array_merge(array_keys($targeted), $selfPlaying, $blanket);
        sort($all);
        self::assertSame(
            $all,
            $this->allTrashPlayCards($profiler, $corpusDir),
            'The corpus play-from-trash cards changed — update this list and src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#flow.',
        );
    }

    /**
     * A draw whose **size** is board state is not one card.
     *
     * These three cards were skipped wholesale until the corpus reached zero unparsed
     * context: the grammar dropped their qualifying clause, and a guard here skipped anything
     * half-parsed. The clause came back, the guard went inert, and each scaled draw started
     * counting as a flat 1 — `Right of Conquest` announced four cards of draw potential where
     * the guaranteed part is one. That is the direction `drawPotential` must never lie in.
     */
    public function test_a_scaled_draw_is_reported_rather_than_counted_as_one(): void
    {
        $profiler = $this->corpusProfiler();

        // "Draw 1, then draw 1 for each battlefield you or allies control" — the first draw
        // is a fact, the second is the board's answer, and in a Duel its floor is zero.
        $conquest = $profiler->profile($this->card('unl-015-219', []));
        self::assertSame(1, $conquest->unconditionalDraw);
        self::assertTrue($conquest->scaledDraw);

        // "Draw 1 for each of your Mighty units" — nothing guaranteed at all.
        $strength = $profiler->profile($this->card('sfd-106-221', []));
        self::assertSame(0, $strength->unconditionalDraw);
        self::assertTrue($strength->scaledDraw);

        // "Look at the top 2 cards of your Main Deck. Draw one and recycle the other" — no
        // `amount` node, but the target names a fixed quantity, so it is countable.
        $calledShot = $profiler->profile($this->card('sfd-122-221', []));
        self::assertSame(1, $calledShot->unconditionalDraw);
        self::assertFalse($calledShot->scaledDraw);

        // "Draw any you did not play this way" — between zero and two, i.e. unknown.
        self::assertTrue($profiler->profile($this->card('sfd-188-221', []))->scaledDraw);

        // A plain "Draw 4" stays a plain 4.
        self::assertSame(4, $profiler->profile($this->card('ogn-201-298', []))->unconditionalDraw);

        self::assertSame(
            ['sfd-106-221', 'sfd-188-221', 'unl-015-219'],
            $this->allScaledDrawCards($profiler, $this->corpusDir()),
            'The corpus scaled-draw cards changed — update src/Plugin/Riftbound/document/deck-analyse/kpi-supply.md#kpi-13.',
        );
    }

    /**
     * The point-scoring cards of the real corpus, and **who** each of them scores for.
     *
     * `source` is the whole difficulty of KPI 26. `Draven, Audacious` scores a point for its
     * controller when it wins a combat *and* lets a chosen opponent score when it dies — read
     * without the source, the second one would be counted as an upside, which is the same
     * false friend `banish` was for the removal count. `The Arena's Greatest` gives everyone a
     * point and is neither.
     */
    public function test_the_real_corpus_still_exposes_its_point_scoring_cards(): void
    {
        $profiler = $this->corpusProfiler();

        // Origin id => [points scored for the controller, points reachable off a Battlefield].
        $expected = [
            'ogn-034-298' => [1, 0],      // Tryndamere — when I conquer
            'ogn-066-298' => [1, 0],      // Ahri — when I hold
            'ogn-066a-298' => [1, 0],
            'ogn-205-298' => [1, 1],      // Yasuo — the third time I move in a turn
            'ogn-205a-298' => [1, 1],
            'ogn-290-298' => [0, 0],      // The Arena's Greatest — every player scores
            // task-188 — Radiance (Set partiel) : Evelynn, In Control ×3 et Cosmic Vista, à la tenue. Zero Point
            // Inflection est sortie de la liste à la task-218 : son point va à l'adversaire CHOISI (194.1.c,
            // `source: target_binding`), le cas de Draven — et non plus au joueur du fait, lu `symmetric`.
            'rad-109-167' => [1, 0],      // Evelynn, In Control — when I hold
            'rad-109a-167' => [1, 0],
            'rad-160-167' => [1, 0],      // Cosmic Vista — when you hold here
            'rad-sp3-005' => [1, 0],
            'sfd-088-221' => [1, 1],      // Renata Glasc — an activated cost, no combat
            'sfd-088a-221' => [1, 1],
            'sfd-148-221' => [1, 0],      // Draven — combat won; the death trigger is theirs
            'sfd-148a-221' => [1, 0],
            'sfd-214-221' => [1, 0],      // Power Nexus — when you hold here
            'sfd-235-221' => [1, 1],      // Yasuo, Unleashed printing
            'sfd-235-star-221' => [1, 1],
            'unl-177-219' => [1, 0],      // Ivern — when I conquer or hold
            'unl-177a-219' => [1, 0],
            'ven-046-166' => [1, 0],      // Nasus — Empowered, when I conquer
            'ven-046a-166' => [1, 0],
            'ven-065-166' => [1, 0],      // Swain — when I conquer
            'ven-067-166' => [1, 1],      // Bottled Constellation — start of your Main Phase
            'ven-138-166' => [1, 0],      // Shen — when I hold
            'ven-138a-166' => [1, 0],
            'ven-173-166' => [1, 0],      // Swain, Vendetta printing
        ];

        foreach ($expected as $originId => [$scored, $offBattlefield]) {
            $profile = $profiler->profile($this->card($originId, []));

            self::assertSame($scored, $profile->scoredPoints(), $originId);
            self::assertSame($offBattlefield, $profile->scoredPoints(true), $originId);
        }

        // Draven carries two `gain_point` nodes and only one of them is his controller's.
        self::assertCount(1, $profiler->profile($this->card('sfd-148-221', []))->pointGains);

        // Winning outright is not a point, and is never summed with one.
        foreach (['ogn-293-298', 'unl-088-219'] as $originId) {
            $profile = $profiler->profile($this->card($originId, []));

            self::assertSame(1, $profile->winConditions, $originId);
            self::assertSame([], $profile->pointGains, $originId);
        }

        self::assertSame(
            array_keys($expected),
            $this->allPointScoringCards($profiler, $this->corpusDir()),
            'The corpus point-scoring cards changed — update src/Plugin/Riftbound/document/deck-analyse/kpi-board.md#kpi-26.',
        );
    }

    /**
     * The six cards that touch the Battlefields themselves, and the line between them.
     *
     * `Baron Nashor` **adds** the Baron Pit token to the board — a third Battlefield on a
     * table rule 487.4 sets up with two, i.e. a scoring surface (471.2) the setup never dealt.
     * `Green Father` **replaces** the Battlefield just scored with a Brush token, which moves
     * no count and changes which ability is on the table.
     *
     * The Baron Pit is also the reason the token walk had to learn a type: it is a place to
     * stand, not something standing, and KPI 24 counted it as a body.
     */
    public function test_the_real_corpus_still_exposes_its_battlefield_makers(): void
    {
        $profiler = $this->corpusProfiler();

        foreach (['unl-147-219', 'unl-147a-219', 'unl-238-219'] as $originId) {
            $profile = $profiler->profile($this->card($originId, []));

            self::assertSame(1, $profile->battlefieldTokens['added'], $originId);
            self::assertSame(0, $profile->battlefieldTokens['replaced'], $originId);
            self::assertSame([], $profile->tokens, $originId . ': a Battlefield is not a body.');
        }

        foreach (['unl-195-219', 'unl-233-219', 'unl-233-star-219'] as $originId) {
            $profile = $profiler->profile($this->card($originId, []));

            self::assertSame(0, $profile->battlefieldTokens['added'], $originId);
            self::assertSame(1, $profile->battlefieldTokens['replaced'], $originId);
        }

        // Nothing else in the corpus touches a Battlefield: a card that starts doing so
        // changes how many surfaces a deck can score on, silently.
        $found = [];
        foreach (glob($this->corpusDir() . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            $tokens = $profiler->profile($this->card($originId, []))->battlefieldTokens;
            if ($tokens['added'] > 0 || $tokens['replaced'] > 0) {
                $found[] = $originId;
            }
        }
        sort($found);

        self::assertSame(
            ['unl-147-219', 'unl-147a-219', 'unl-195-219', 'unl-233-219', 'unl-233-star-219', 'unl-238-219'],
            $found,
            'The corpus Battlefield makers changed — update src/Plugin/Riftbound/document/deck-analyse/kpi-board.md#kpi-19.',
        );
    }

    /**
     * The 42 cards that add a resource to the Rune Pool, and the three flags that decide what
     * a KPI may do with them.
     *
     * `add_resource` was read by nothing until KPI 27: channelling is a flat 2 per turn
     * (315.3.b) and these cards put Energy or Power on top of it (166.1, 168), so a deck
     * holding nine `Seal of Focus` read exactly like a deck holding none.
     */
    public function test_the_real_corpus_still_exposes_its_resource_sources(): void
    {
        $profiler = $this->corpusProfiler();

        // A gear paying with an exhaust: it readies every Awaken Phase, so it is a **rate**.
        $seal = $profiler->profile($this->card('ogn-081-298', []))->resourceSources;
        self::assertCount(1, $seal);
        self::assertTrue($seal[0]['repeatable'], 'Exhaust on an activated ability.');
        self::assertFalse($seal[0]['restricted']);
        self::assertFalse($seal[0]['conditional']);
        self::assertSame('calm', $seal[0]['domain'], 'A Calm rune is not a Mind rune.');

        // The Ornn legend adds a Power that pays for gear and nothing else.
        $ornn = $profiler->profile($this->card('sfd-189-221', []))->resourceSources;
        self::assertTrue($ornn[0]['restricted'], 'Its useRestriction earmarks it at gear.');
        self::assertNull($ornn[0]['domain'], 'Rainbow: no domain, and not six of them.');

        // "When I hold, add a rune at the start of your next Main Phase" — the board first.
        $sentinel = $profiler->profile($this->card('unl-087-219', []))->resourceSources;
        self::assertTrue($sentinel[0]['conditional']);
        self::assertFalse($sentinel[0]['repeatable']);

        // The same card, two printings, two AST shapes for the same sentence: "Use only to
        // play spells" becomes a `useRestriction`, "Spend this Energy only to play spells" a
        // `restrict_permission` modifier beside the effect. Reading one shape credited three
        // decks with free Energy that only ever pays for spells.
        foreach (['ogs-014-024', 'ven-sp6-006'] as $printing) {
            $lux = $profiler->profile($this->card($printing, []))->resourceSources;

            self::assertCount(1, $lux, $printing);
            self::assertTrue($lux[0]['restricted'], $printing . ': both printings say spells only.');
            self::assertSame(2, $lux[0]['amount'], $printing);
        }

        $found = [];
        $restricted = [];
        foreach (glob($this->corpusDir() . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            $sources = $profiler->profile($this->card($originId, []))->resourceSources;
            if ($sources === []) {
                continue;
            }

            $found[] = $originId;
            foreach ($sources as $source) {
                if ($source['restricted']) {
                    $restricted[] = $originId;

                    break;
                }
            }
        }

        // **48 le 2026-10-08 : `rad-076-167` (Sneaky Zeebles, « When I conquer, [Add] [A] »), parmi les 29 cartes
        // Radiance révélées après la 188.**
        // **49 le 2026-10-14 : `rad-103-167` (Gutter Guardian, « When you play me, if you showed off, [Add] [Rainbow] »), parmi
        // les 27 cartes qui complètent la galerie de Radiance.**
        self::assertCount(
            49,
            $found,
            'The corpus resource sources changed — update src/Plugin/Riftbound/document/deck-analyse/kpi-supply.md#kpi-27.',
        );
        // Twelve, not thirteen: `Platewyrm Egg` carries a `useRestriction` too, but on its
        // Empower ability ("use only if not Empowered") rather than on the one adding the
        // rune. The restriction is read per **ability** for exactly that reason — a card-level
        // reading would call its rune earmarked when nothing earmarks it.
        // **13 depuis la task-188** (Radiance). **15 depuis la task-213** : `Iron Revenant` ×2 (« *Spend this Power
        // only to play units or gear* », lu par `SpendRestrictionNormalizer`).
        self::assertCount(15, $restricted, 'Seven cards write the restriction one way, five the other.');
    }

    /**
     * La portée d'un modificateur de Might se lit sur `reference.role`, jamais sur le
     * `determiner` — `TargetNodeFactory::forReference()` écrit `determiner: 'self'` sur TOUTE
     * référence, donc les quatre fixtures ci-dessous sont identiques à ce champ près
     * (`RiftboundRecursionProfiler` `#determiner-self-ment`, task-34).
     *
     * Les quatre formes, et ce qui les sépare :
     *
     * - `role: self` — « *I get +2* », la carte se grandit elle-même ;
     * - **aucune référence** — le `determiner` parle seul. Cette forme n'existe PAS au corpus
     *   (mesuré : 116 modificateurs à `determiner: 'self'`, 116 références) et elle est tenue
     *   ici parce qu'un lecteur ne doit pas dépendre d'une vacuité de corpus ;
     * - `role: target_binding` — « *give **it** +1* », un autre objet donc `target` ;
     * - `role: event_param` — « *l'unité que l'événement désigne* », `target` aussi (⚖️ n°1 de
     *   la task-34, option A, Raulnet). La perte est nommée dans `limits.md#determiner-self`.
     */
    public function test_a_reference_is_not_the_card_itself(): void
    {
        $scopeOf = function (string $originId): string {
            $modifiers = $this->profiler->profile($this->card($originId, ['unit']))->mightModifiers;
            self::assertCount(1, $modifiers, $originId);

            return $modifiers[0]['scope'];
        };

        self::assertSame('self', $scopeOf('scope-self-role-000'), '« I get +2 » — la source.');
        self::assertSame('self', $scopeOf('scope-self-bare-000'), 'Aucune référence : le determiner parle.');
        self::assertSame('target', $scopeOf('scope-self-binding-000'), '« give it +1 » — un autre corps.');
        self::assertSame('target', $scopeOf('scope-self-event-000'), '⚖️ A : un event_param est une cible.');
    }

    /**
     * Les QUINZE cartes que la task-27 avait comptées mal classées, nommées une par une —
     * quatorze `target_binding` et une `event_param`, toutes des anaphores (« *give **it***
     * … », « *give **that unit*** … ») que le profileur rangeait en `self`.
     *
     * **Test DATÉ (2026-08-26)** : il rougit le jour où une carte entre ou sort de cette
     * liste, ce qui est le signal recherché — la baseline suivie a bougé pour cette confusion
     * à la task-27, et elle rebougera si le compte change.
     *
     * Le contrôle de l'autre bord est dans le même test et compte autant : les **101** nœuds à
     * `role: self` restent en `self`, sans quoi le correctif aurait déplacé les deux camps.
     */
    public function test_the_real_corpus_scopes_its_might_modifiers_by_reference_role(): void
    {
        $profiler = $this->corpusProfiler();

        // Les quinze anaphores, avec ce que la carte imprime.
        $references = [
            'ogn-046-298',      // En Garde — « give a friendly unit +1, then an additional +1 »
            'ogn-060-298',      // Mask of Foresight — « when a friendly unit attacks alone, give it +1 »
            'ogn-143-298',      // Pirate's Haven — « when you ready a friendly unit, give it +1 » (event_param)
            'ogn-255-298',      // Nine-Tailed Fox — « give it -1, to a minimum of 1 »
            'ogn-277-298',      // Back-Alley Bar — « when a unit moves from here, give it +1 »
            'ogn-303-298',      // Nine-Tailed Fox, second tirage
            'ogn-303-star-298', // Nine-Tailed Fox, troisième tirage
            'ogs-019-024',      // Wuju Bladesman — « while a friendly unit defends alone, it gets +2 »
            'unl-031-219',      // Combat Experience — « give a unit +1 … give it +3 instead »
            'unl-046-219',      // Friendship — « choose a unit. Give it +1 for each tag »
            'unl-210-219',      // Forbidding Waste — « while a unit here is defending alone, it has -2 »
            'ven-034-166',      // Resonating Strike — « move that unit … and give it +2 »
            'ven-040-166',      // Decree of Focus — « choose a friendly unit … give it +4 »
            'ven-072-166',      // Guttural Roar — « give a unit +2 … give it +4 instead »
            'ven-148-166',      // Shadow Dash — « they each get +1 »
        ];

        foreach ($references as $originId) {
            $scopes = array_column($profiler->profile($this->card($originId, []))->mightModifiers, 'scope');

            self::assertNotContains(
                'self',
                $scopes,
                $originId . ' : une anaphore désigne un AUTRE objet, jamais la carte.',
            );
        }

        // Et le compte des deux camps sur tout le corpus, la moitié qui garde le correctif borné.
        $bearers = ['self' => [], 'target' => [], 'board' => []];
        foreach (glob($this->corpusDir() . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            foreach ($profiler->profile($this->card($originId, []))->mightModifiers as $modifier) {
                $bearers[$modifier['scope']][] = $originId;
            }
        }

        // **97 et non 101** : le profileur ne lit que `abilities`, jamais `effectTextAbilities`
        // (136). Quatre `role: self` vivent dans la seconde section — `Brutalizer`, `Soul Sword`,
        // `Pendulum Blade`, `Hand Hammer` —, donc ce compte est celui du LECTEUR et pas celui de
        // l'artefact. La cécité est nommée dans `limits.md#determiner-self` et hors périmètre.
        // **105 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        // **107 depuis la task-211 : les deux `Riven, Deserter` (« *When another friendly unit becomes exhausted, give me
        // +1 [M] this turn* ») se lisent.**
        // **109 depuis la task-223 : les deux `Ahri, Confident` (« *When you reduce the Might of an enemy unit here by 1
        // or more, give me +1 [M] this turn* ») se lisent.**
        // **111 depuis l'import du 2026-10-11 : les deux `Ziggs, Explosive` (rad-112, « *When I defend, you may kill a
        // friendly gear to give me +2 [M] this turn* ») se lisent.**
        // **112 depuis la task-230 : `Spirit of the Forge` (« *ready me and give me +[M] this turn equal to the Energy
        // cost of the gear you returned* ») se lit.**
        self::assertCount(112, $bearers['self'], 'Les vrais `role: self` — inchangés par la task-34.');
        self::assertCount(
            15,
            array_intersect($references, $bearers['target']),
            'Les quinze sont désormais des cibles.',
        );
    }

    /**
     * @return list<string> sorted origin ids of every card with an unconditional scaled draw
     */
    private function allScaledDrawCards(RiftboundRecursionProfiler $profiler, string $corpusDir): array
    {
        $found = [];
        foreach (glob($corpusDir . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            if ($profiler->profile($this->card($originId, []))->scaledDraw) {
                $found[] = $originId;
            }
        }
        sort($found);

        return $found;
    }

    /**
     * @return list<string> sorted origin ids of every card scoring a point for somebody
     */
    private function allPointScoringCards(RiftboundRecursionProfiler $profiler, string $corpusDir): array
    {
        $found = [];
        foreach (glob($corpusDir . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            if ($profiler->profile($this->card($originId, []))->pointGains !== []) {
                $found[] = $originId;
            }
        }
        sort($found);

        return $found;
    }

    /**
     * The profiler pointed at the **generated** artifacts rather than at the fixtures.
     *
     * Skipping is the honest outcome on a fresh clone: the artifacts are gitignored, and
     * asserting on an empty corpus would report "these cards disappeared", a very different
     * and misleading failure.
     */
    private function corpusProfiler(): RiftboundRecursionProfiler
    {
        $corpusDir = $this->corpusDir();
        if (glob($corpusDir . '/*.json') === []) {
            self::markTestSkipped(
                'No generated CardAst artifacts - run `php bin/console riftbound:ast:generate` first.',
            );
        }

        return new RiftboundRecursionProfiler(new RiftboundCardAstReader($corpusDir));
    }

    private function corpusDir(): string
    {
        return \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';
    }

    /**
     * @return list<string> sorted origin ids of every card playing something from the trash
     */
    private function allTrashPlayCards(RiftboundRecursionProfiler $profiler, string $corpusDir): array
    {
        $found = [];
        foreach (glob($corpusDir . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            if ($profiler->profile($this->card($originId, []))->trashPlays !== []) {
                $found[] = $originId;
            }
        }
        sort($found);

        return $found;
    }

    /**
     * Sweeps every generated artifact through the profiler itself rather than through a
     * parallel reimplementation, so the list and the bound can never disagree.
     *
     * @return list<string> sorted origin ids of every card enabling a trash-to-hand return
     */
    private function allRecursionCards(RiftboundRecursionProfiler $profiler, string $corpusDir): array
    {
        $found = [];
        foreach (glob($corpusDir . '/*.json') ?: [] as $path) {
            $originId = basename($path, '.json');
            if ($profiler->profile($this->card($originId, []))->trashRecursions !== []) {
                $found[] = $originId;
            }
        }
        sort($found);

        return $found;
    }

    /**
     * @param list<string> $cardTypeIds
     * @param list<string> $tagIds
     */
    private function profile(array $cardTypeIds, array $tagIds = []): RiftboundCardProfile
    {
        return new RiftboundCardProfile('target', $cardTypeIds, $tagIds, [], [], [], 0, false, true);
    }

    /**
     * @param list<string> $cardTypeIds
     */
    private function card(string $originId, array $cardTypeIds): CardRiftbound
    {
        $card = new CardRiftbound();
        $card->setName($originId)->setOriginId($originId);

        foreach ($cardTypeIds as $cardTypeId) {
            $card->addClassification(
                (new Classification())
                    ->setOriginId($cardTypeId)
                    ->setName($cardTypeId)
                    ->setCategory(Classification::CATEGORY_CARD_TYPE),
            );
        }

        return $card;
    }
}
