<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckArchetype;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * The declared playbook: its closed vocabulary, its indexing, and the one rule it exists to keep.
 */
final class DeckPlaybookTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/Playbooks';

    /**
     * **"midrange" is a composition, not a case.** A deck between two plans declares both, and a
     * midrange aggro/combo is not a midrange combo/control — they keep different hands, which is
     * the entire reason a playbook is worth writing.
     */
    public function test_midrange_is_two_archetypes_and_not_a_vocabulary_entry(): void
    {
        self::assertNotContains('midrange', array_column(DeckArchetype::cases(), 'value'));

        $plan = DeckPlan::fromValues(['combo', 'aggro']);
        self::assertTrue($plan->isMidrange());
        self::assertSame('midrange aggro/combo', $plan->label(), 'Normalised, so two writers index alike.');
        self::assertSame('aggro', DeckPlan::fromValues(['aggro'])->label());
    }

    /** Order is not significance: the same pair written either way is one plan. */
    public function test_a_plan_is_normalised_so_two_writers_agree(): void
    {
        self::assertTrue(DeckPlan::fromValues(['combo', 'aggro'])->equals(DeckPlan::fromValues(['aggro', 'combo'])));
        self::assertFalse(DeckPlan::fromValues(['aggro'])->equals(DeckPlan::fromValues(['aggro', 'combo'])));
    }

    /** A plan naming three archetypes describes a deck that does everything — unfalsifiable, so refused. */
    public function test_three_archetypes_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeckPlan::fromValues(['aggro', 'combo', 'control']);
    }

    /** Resolution is by specificity, so reordering a file changes nothing about what it means. */
    public function test_the_most_specific_entry_wins_whatever_the_file_order(): void
    {
        $playbook = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_combo');
        self::assertNotNull($playbook);

        $aggro = DeckPlan::fromValues(['aggro']);
        self::assertSame("contre l'aggro en second", $playbook->entryFor($aggro, false)?->name);
        self::assertSame("contre l'aggro, tenir quelque chose de jouable", $playbook->entryFor($aggro, true)?->name);
        self::assertSame('plan par défaut', $playbook->entryFor(DeckPlan::fromValues(['control']), true)?->name);
    }

    /** A hypothesis nobody supplied is not "any plan": it falls to the entry written for anything. */
    public function test_no_hypothesis_falls_to_the_catch_all(): void
    {
        $playbook = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_combo');

        self::assertSame('plan par défaut', $playbook?->entryFor(null, true)?->name);
    }

    /** An unwritten cell answers null, and a report prints "nothing written" rather than a plan nobody chose. */
    public function test_a_situation_nobody_wrote_for_answers_null(): void
    {
        $playbook = new DeckPlaybook('narrow', DeckPlan::fromValues(['aggro']), [
            new PlaybookEntry('only on the play', null, true, 'at_least_one_playable_card'),
        ]);

        self::assertNull($playbook->entryFor(null, false));
    }

    /** Two entries on one pair of axes are a contradiction: both match, and the winner would depend on typing order. */
    public function test_two_entries_for_one_situation_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeckPlaybook('contradictory', DeckPlan::fromValues(['combo']), [
            new PlaybookEntry('a', DeckPlan::fromValues(['aggro']), true, 'at_least_one_playable_card'),
            new PlaybookEntry('b', DeckPlan::fromValues(['aggro']), true, 'all_combo_groups_in_hand'),
        ]);
    }

    /** A playbook carries several combos, because a deck has several ways to win. */
    public function test_a_playbook_entry_carries_several_combos(): void
    {
        $entry = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_combo')?->entryFor(null, true);
        self::assertNotNull($entry);

        self::assertCount(2, $entry->combos);
        self::assertSame('boucle', $entry->combos[0]['name']);
    }

    /** Most decks have no playbook, and that is an answer rather than a failure. */
    public function test_a_deck_with_no_playbook_declares_no_plan(): void
    {
        self::assertNull((new DeckPlaybookLoader(self::FIXTURES))->load('no_such_deck'));
        self::assertSame(['fixture_aggro', 'fixture_combo'], (new DeckPlaybookLoader(self::FIXTURES))->declaredSlugs());
    }

    /** A plan is declared, never derived — an unknown word is refused rather than guessed at. */
    public function test_an_unknown_archetype_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeckPlan::fromValues(['ramp']);
    }

    /**
     * **The information rule, enforced by absence.**
     *
     * The opponent's Main Deck is private, so their plan is not knowable — `against` is a belief
     * the caller supplies, never a lookup. The structural half of that rule: **no class of this
     * namespace may accept a `Deck`.** The loader takes a slug and is documented as "the seat you
     * pilot"; the day a `planOf(Deck $deck)` appears, the forbidden move becomes available and
     * this is what says so.
     *
     * Same means as `MulliganView`, which withholds the deck order rather than trusting that
     * nobody reads it.
     *
     * **It scans the directory rather than a list of classes, and counts what it inspected.** A
     * guard whose loop finds nothing passes for the wrong reason — the first version of this test
     * asserted nothing at all and PHPUnit had to say so.
     */
    public function test_no_class_of_this_namespace_can_be_handed_a_deck(): void
    {
        $files = glob(\dirname(__DIR__, 6) . '/src/Plugin/Riftbound/Game/Decision/Playbook/*.php') ?: [];
        self::assertNotSame([], $files, 'The namespace disappeared — this guard would pass over nothing.');

        $inspected = 0;
        foreach ($files as $file) {
            $class = 'App\\Plugin\\Riftbound\\Game\\Decision\\Playbook\\' . basename($file, '.php');
            self::assertTrue(class_exists($class) || enum_exists($class), $class . ' is not autoloadable.');
            /** @var class-string $class */
            $reflection = new ReflectionClass($class);
            if ($reflection->isEnum()) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getParameters() as $parameter) {
                    ++$inspected;
                    $type = $parameter->getType();
                    $name = $type instanceof ReflectionNamedType ? $type->getName() : '';
                    self::assertStringNotContainsString(
                        'Deck\\Entity\\Deck',
                        $name,
                        sprintf(
                            '%s::%s() can be handed a deck. An opponent\'s plan is private — it is believed, '
                            . 'never read from their list.',
                            $class,
                            $method->getName(),
                        ),
                    );
                }
            }
        }

        self::assertGreaterThan(10, $inspected, 'Too few parameters inspected — the scan is not seeing the namespace.');
    }
}
