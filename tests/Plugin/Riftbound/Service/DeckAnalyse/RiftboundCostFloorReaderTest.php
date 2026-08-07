<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Game\Entity\Domain;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCostFloorReader;
use PHPUnit\Framework\TestCase;

/**
 * The guards of step 11's reader, one per way of getting a floor wrong.
 *
 * All four failure modes were named before the reader existed, and three of them were then
 * committed anyway by its first version — which is the argument for these assertions being
 * values rather than shapes. A floor is a number a human can check against a card, and every
 * error found so far pushed it the same way: **too low**, i.e. a card reading cheaper than it
 * can ever be.
 *
 * The fixtures carry the *shapes*; the corpus sweep at the bottom carries the *reality*. The
 * split matters: fixtures always run, the corpus is gitignored and generated, so a guard that
 * only existed there would quietly stop guarding on a fresh clone.
 */
final class RiftboundCostFloorReaderTest extends TestCase
{
    private RiftboundCostFloorReader $reader;

    protected function setUp(): void
    {
        $this->reader = new RiftboundCostFloorReader(
            new RiftboundCardAstReader(\dirname(__DIR__, 2) . '/Fixtures/CardAst'),
        );
    }

    /**
     * **The reference case of the whole step.** `Rhasa the Sunderer` prints Energy 10 / Power 1
     * and its text reduces the Energy alone. Subtracting from the converted cost gives 10 − 10
     * = 0 and makes the card free; reducing component by component gives `max(0, 1)` = one rune,
     * of its own Domain, which is what the card actually costs at its very best.
     *
     * A card is never free here, and this is the assertion that says so.
     */
    public function test_a_scaled_energy_reduction_never_takes_the_whole_cost_to_zero(): void
    {
        $floor = $this->reader->floor($this->card('floor-scaled-energy-000', 10, 1, ['chaos']));

        self::assertSame(0, $floor->floorEnergy);
        self::assertSame(1, $floor->floorPower, 'The Power half is untouched by an Energy reduction.');
        self::assertSame(1, $floor->floorConverted(), 'max(E′, P′), and never a subtraction on the converted cost.');
        self::assertSame(['chaos'], $floor->powerDomains, 'The remaining rune still has to carry a Domain of the card.');
    }

    /**
     * Rule 164.2.b.1 pays the Power half by recycling runes carrying one of the card's own
     * Domains. "1 Power of Chaos" is therefore not "1 rune": on a card with no Chaos, it pays
     * nothing at all, and treating it as generic would hand the card a discount it never gets.
     */
    public function test_a_power_reduction_naming_a_foreign_domain_reduces_nothing(): void
    {
        $foreign = $this->reader->floor($this->card('floor-foreign-domain-000', 4, 2, ['order']));
        self::assertSame(2, $foreign->floorPower);

        $own = $this->reader->floor($this->card('floor-own-domain-000', 4, 2, ['order']));
        self::assertSame(1, $own->floorPower, 'The same reduction, on a card that does have the Domain.');
    }

    /**
     * `Battering Ram` states its own floor — "to a minimum of [E]1" — and it applies **last**,
     * after every reduction. The count that drives it is an event count, and four cards played
     * is what it takes to walk 5 down to 1.
     */
    public function test_a_stated_minimum_bounds_the_floor_and_is_applied_last(): void
    {
        $floor = $this->reader->floor($this->card('floor-event-minimum-000', 5, 0, ['fury']));

        self::assertSame(1, $floor->floorEnergy, 'Never 0: the card states a floor of 1.');
        self::assertSame([['kind' => 'event', 'needed' => 4, 'detail' => 'card_played/this_turn']], $floor->drivers);
    }

    /**
     * The counted set of `Shadowblade Lurker` is "cards **with my name** in your trash", not the
     * trash. Both halves of that qualifier were dropped by the grammar until step 11, and the
     * reader has to carry them through — a floor computed over the whole trash would be reached
     * far sooner than the card allows.
     */
    public function test_a_counted_set_keeps_its_name_filter_and_its_zone(): void
    {
        $floor = $this->reader->floor($this->card('floor-samename-000', 5, 0, ['chaos']));

        self::assertSame('count', $floor->drivers[0]['kind']);
        self::assertSame('zone=trash sameName', $floor->drivers[0]['detail']);
        self::assertSame(3, $floor->drivers[0]['needed'], '2 Energy per match, from 5 down to 0.');
    }

    /**
     * `[Level N]` tiers are ALTERNATIVES — rule 824 makes every tier below the player's XP
     * Active at once, and the word "instead" is what stops them stacking. The grammar now
     * compiles that into disjoint XP ranges; the reader has to honour it rather than sum them.
     *
     * Summed, this fixture's three tiers take Energy 12 down to 0. Only the best tier applies,
     * so the answer is 6.
     */
    public function test_level_tiers_are_alternatives_and_never_stack(): void
    {
        $floor = $this->reader->floor($this->card('floor-level-tiers-000', 12, 3, ['calm']));

        self::assertSame(6, $floor->floorEnergy, 'The best tier alone (−6), never −2−4−6.');
        self::assertSame(0, $floor->floorPower);
        self::assertCount(1, $floor->drivers, 'One driver for the ladder, not one per tier.');
        self::assertSame(['kind' => 'level', 'needed' => null, 'detail' => 'xp>=11'], $floor->drivers[0]);
    }

    /**
     * A count the artifact bounds is not an unbounded one. `tag_coverage_count` names the tags
     * it counts, so four is the most it can ever reach and the floor is the printed cost minus
     * four — publishing 0 would be a guess wearing a bound's clothes.
     */
    public function test_a_count_the_artifact_bounds_is_not_treated_as_unbounded(): void
    {
        $floor = $this->reader->floor($this->card('floor-tag-coverage-000', 9, 2, ['body']));

        self::assertSame(5, $floor->floorEnergy);
        self::assertSame(4, $floor->drivers[0]['needed']);
        self::assertSame('tags=Bird,Cat,Dog,Poro', $floor->drivers[0]['detail']);
    }

    /** An increase raises a cost. It can move no floor, and reading it as a reduction would be the one error direction this step rules out. */
    public function test_an_increase_moves_no_floor(): void
    {
        $floor = $this->reader->floor($this->card('floor-increase-000', 4, 0, ['fury']));

        self::assertSame(4, $floor->floorEnergy);
        self::assertFalse($floor->isReducible());
    }

    /** A card with no generated artifact costs what it prints, and claims no reduction. */
    public function test_a_card_with_no_artifact_keeps_its_printed_cost(): void
    {
        $floor = $this->reader->floor($this->card('no-such-card-999', 7, 2, ['mind']));

        self::assertSame(7, $floor->floorEnergy);
        self::assertSame(2, $floor->floorPower);
        self::assertSame([], $floor->drivers);
    }

    /**
     * **A sweep, not a list.** Every card of the real corpus carrying a reduction on its own
     * play cost has to satisfy the four invariants below, so the twenty-eighth card is covered
     * the day the corpus brings it — the same reasoning as
     * `RiftboundDrawablePopulationTest` and the corpus sweeps of the recursion profiler.
     *
     * Deliberately invariants and not values: the values live in the fixtures above and in
     * `document/deck-analyse/roadmap.md#etape-11`, and a sweep that asserted them would have to
     * be rewritten every time a set ships.
     */
    public function test_every_corpus_card_that_reduces_its_own_cost_respects_the_invariants(): void
    {
        $corpusDir = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';
        $artifacts = glob($corpusDir . '/*.json') ?: [];
        if ($artifacts === []) {
            self::markTestSkipped(
                'No generated CardAst artifacts (they are gitignored) — run `riftbound:ast:generate` first.',
            );
        }

        $reader = new RiftboundCostFloorReader(new RiftboundCardAstReader($corpusDir));
        $reducible = 0;

        foreach ($artifacts as $path) {
            $cardId = basename($path, '.json');
            $raw = (string) file_get_contents($path);
            if (!str_contains($raw, '"own_play_cost"')) {
                continue;
            }

            // The printed cost is unknown to this test (it lives in the database), so a high
            // one is used: the invariants below are about the RELATION between printed and
            // floor, which no printed value can make true by accident.
            $floor = $reader->floor($this->card($cardId, 12, 3, ['order', 'calm', 'chaos', 'fury', 'body', 'mind']));
            if (!$floor->isReducible()) {
                continue;
            }
            ++$reducible;

            self::assertGreaterThanOrEqual(0, $floor->floorEnergy, "$cardId: a negative Energy floor");
            self::assertGreaterThanOrEqual(0, $floor->floorPower, "$cardId: a negative Power floor");
            self::assertLessThanOrEqual(
                $floor->printedConverted(),
                $floor->floorConverted(),
                "$cardId: a floor ABOVE the printed cost — a reduction that made a card dearer",
            );
            foreach ($floor->drivers as $driver) {
                self::assertNotSame(
                    '',
                    $driver['kind'],
                    "$cardId: a floor published with no gate named, which is the one thing a bound may not do",
                );
            }
        }

        self::assertGreaterThan(20, $reducible, 'The corpus lost its cost-reduction cards — the reader stopped reading.');
    }

    /** @param list<string> $domainIds */
    private function card(string $originId, int $energy, int $power, array $domainIds): CardRiftbound
    {
        $card = new CardRiftbound();
        $card->setName($originId)->setOriginId($originId);
        $card->setEnergy($energy)->setPower($power);

        foreach ($domainIds as $domainId) {
            $card->addDomain((new Domain())->setOriginId($domainId)->setName($domainId));
        }

        return $card;
    }
}
