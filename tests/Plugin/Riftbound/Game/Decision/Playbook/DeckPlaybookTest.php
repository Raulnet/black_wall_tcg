<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckArchetype;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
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

        self::assertSame('en second, tenir quelque chose de jouable', $playbook->entryFor(false)?->name);
        self::assertSame('plan par défaut', $playbook->entryFor(true)?->name);
    }

    /** An unwritten cell answers null, and a report prints "nothing written" rather than a plan nobody chose. */
    public function test_a_situation_nobody_wrote_for_answers_null(): void
    {
        $playbook = new DeckPlaybook('narrow', DeckPlan::fromValues(['aggro']), [
            new PlaybookEntry('only on the play', true, 'at_least_one_playable_card'),
        ]);

        self::assertNull($playbook->entryFor(false));
    }

    /** Two entries on one side of the turn order are a contradiction: the winner would depend on typing order. */
    public function test_two_entries_for_one_situation_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeckPlaybook('contradictory', DeckPlan::fromValues(['combo']), [
            new PlaybookEntry('a', true, 'at_least_one_playable_card'),
            new PlaybookEntry('b', true, 'all_combo_groups_in_hand'),
        ]);
    }

    /**
     * **A v1 file with `against: null` loads as before** (task E2/1.12): the field is ignored, and
     * the playbook is a v1 — no Play, the seven deck values `unavailable` / `format_v1`.
     */
    public function test_a_v1_file_with_a_null_against_loads_as_before(): void
    {
        $playbook = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_combo');
        self::assertNotNull($playbook);

        self::assertSame('Fixture Combo', $playbook->deckName);
        self::assertSame('midrange combo/control', $playbook->plan?->label());
        self::assertSame(2, $playbook->declaredSituations());
        self::assertSame(DeckPlaybook::FORMAT_V1, $playbook->formatVersion);
        self::assertSame([], $playbook->plays);
        self::assertEquals(DeckValues::fromV1(), $playbook->values);
    }

    /** A written belief is refused rather than dropped: the v1 schema allows `against` only as null. */
    public function test_a_v1_file_with_an_opponent_plan_is_refused(): void
    {
        $dir = sys_get_temp_dir() . '/playbook-against-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/believer.playbook.json', (string) json_encode([
            'deck' => 'Believer',
            'formatVersion' => 1,
            'archetype' => ['aggro'],
            'entries' => [['name' => 'contre aggro', 'against' => ['aggro'], 'criterion' => 'at_least_one_playable_card']],
        ]));

        try {
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('against');
            (new DeckPlaybookLoader($dir))->load('believer');
        } finally {
            unlink($dir . '/believer.playbook.json');
            rmdir($dir);
        }
    }

    /** A playbook built as today is a v1, by the constructor's defaults: no site had to change. */
    public function test_a_playbook_built_as_before_is_a_v1(): void
    {
        $playbook = new DeckPlaybook('v1', null, [new PlaybookEntry('any', null, 'at_least_one_playable_card')]);

        self::assertSame(1, $playbook->formatVersion);
        self::assertSame([], $playbook->plays);
        $terms = $playbook->values->terms();
        self::assertSame(DeckValues::KEYS, array_keys($terms));
        foreach ($terms as $key => $term) {
            self::assertSame($key, $term->name);
            self::assertSame(TermStatus::Unavailable, $term->status);
            self::assertSame('format_v1', $term->reason);
            self::assertNull($term->value);
        }
    }

    /** A v2 built by hand: one pinned Play, the seven values declared and not derived (⚖️ E2-7). */
    public function test_a_v2_playbook_carries_its_plays_and_seven_avowals(): void
    {
        $play = new PlayReference('assault_then_conquer', 2, PlayRole::Main);
        $playbook = new DeckPlaybook(
            'v2',
            null,
            [new PlaybookEntry('any', null, 'at_least_one_playable_card')],
            formatVersion: DeckPlaybook::FORMAT_V2,
            plays: [$play],
            values: DeckValues::notDerived(),
        );

        self::assertSame(2, $playbook->formatVersion);
        self::assertSame([$play], $playbook->plays);
        self::assertSame(['id' => 'assault_then_conquer', 'version' => 2, 'role' => 'main'], $play->jsonSerialize());
        self::assertCount(7, $playbook->values->terms());
        foreach ($playbook->values->terms() as $term) {
            self::assertSame(TermStatus::Unavailable, $term->status);
            self::assertSame('not_derived', $term->reason);
        }
    }

    /** Only a v2 references Plays, each Play once, and only two formats exist. */
    public function test_a_v1_with_plays_and_an_unknown_format_are_refused(): void
    {
        $entries = [new PlaybookEntry('any', null, 'at_least_one_playable_card')];
        $play = new PlayReference('a_play', 1, PlayRole::Unspecified);

        $twice = [$play, new PlayReference('a_play', 2, PlayRole::Main)];

        foreach ([[1, [$play]], [3, []], [2, $twice]] as [$format, $plays]) {
            try {
                new DeckPlaybook('wrong', null, $entries, formatVersion: $format, plays: $plays);
                self::fail(sprintf('Format %d with %d Play(s) was accepted.', $format, count($plays)));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** The version of a Play starts at 1, and its id is a Play id (`$defs.Slug`). */
    public function test_a_play_reference_refuses_a_version_below_one_and_an_id_out_of_pattern(): void
    {
        foreach ([['a_play', 0], ['a_play', -1], ['Not A Slug', 1], ['', 1], ['trailing-', 1]] as [$id, $version]) {
            try {
                new PlayReference($id, $version, PlayRole::Main);
                self::fail(sprintf('"%s" v%d was accepted.', $id, $version));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** The role vocabulary is the schema's: the four roles of guideline §3.3 and the avowal. */
    public function test_play_role_has_the_five_values_of_the_schema(): void
    {
        $schema = json_decode(
            (string) file_get_contents(\dirname(__DIR__, 6) . '/src/Plugin/Riftbound/Resources/Schema/Playbook.schema.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        $roles = array_map(static fn (PlayRole $role): string => $role->value, PlayRole::cases());

        self::assertCount(5, $schema['$defs']['PlayReference']['properties']['role']['enum']);
        self::assertSame($schema['$defs']['PlayReference']['properties']['role']['enum'], $roles);
    }

    /** An avowal serialises as the schema's `null`, seven times; a measured term as its value. */
    public function test_deck_values_serialise_seven_nulls(): void
    {
        $nulls = array_fill_keys(DeckValues::KEYS, null);
        self::assertSame($nulls, DeckValues::notDerived()->jsonSerialize());
        self::assertSame($nulls, DeckValues::fromV1()->jsonSerialize());

        $avowals = DeckValues::notDerived();
        $withRigidity = new DeckValues(
            $avowals->importanceClasses,
            $avowals->costPriority,
            Term::measured('rigidity', 'supple', 'plan_rigidity'),
            $avowals->theta,
            $avowals->epsilon,
            $avowals->riskAttitude,
            $avowals->planPrior,
        );
        self::assertSame('supple', $withRigidity->jsonSerialize()['rigidity']);
    }

    /** A deck value is named as its key, and is never a refusal. */
    public function test_deck_values_refuse_a_misnamed_or_refused_term(): void
    {
        $avowals = DeckValues::notDerived();
        foreach ([Term::unavailable('epsilon', 'not_derived'), Term::refused('theta', 'whatever')] as $theta) {
            try {
                new DeckValues(
                    $avowals->importanceClasses,
                    $avowals->costPriority,
                    $avowals->rigidity,
                    $theta,
                    $avowals->epsilon,
                    $avowals->riskAttitude,
                    $avowals->planPrior,
                );
                self::fail('A theta named "' . $theta->name . '" (' . $theta->status->value . ') was accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** A playbook carries several combos, because a deck has several ways to win. */
    public function test_a_playbook_entry_carries_several_combos(): void
    {
        $entry = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_combo')?->entryFor(true);
        self::assertNotNull($entry);

        self::assertCount(2, $entry->combos);
        self::assertSame('boucle', $entry->combos[0]['name']);
    }

    /** Most decks have no playbook, and that is an answer rather than a failure. */
    public function test_a_deck_with_no_playbook_declares_no_plan(): void
    {
        self::assertNull((new DeckPlaybookLoader(self::FIXTURES))->load('no_such_deck'));
        self::assertSame(
            ['fixture_aggro', 'fixture_combo', 'fixture_v1_frozen', 'fixture_v2', 'fixture_v2_against', 'fixture_v3'],
            (new DeckPlaybookLoader(self::FIXTURES))->declaredSlugs(),
        );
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
     * The opponent's Main Deck is private, so their plan is not knowable — it is a hypothesis of
     * the Knowledge, never a lookup (`PlaybookEntry` `#hypothese`). The structural half of that rule: **no class of this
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
