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
            'sfd-026-221' => [],         // Rumble, Hotheaded — filters on the Mech tag
            'sfd-026a-221' => [],        // Rumble, alternate art
            'sfd-140-221' => ['spell'],  // Fizz, Trickster
            'sfd-165-221' => ['unit'],   // Glasc Mixologist
            'unl-142-219' => ['unit'],   // Heedless Resurrection
            'unl-168-219' => ['unit'],   // Undying Loyalty
        ];
        $selfPlaying = ['ogn-037-298', 'unl-025-219', 'unl-186-219'];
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
