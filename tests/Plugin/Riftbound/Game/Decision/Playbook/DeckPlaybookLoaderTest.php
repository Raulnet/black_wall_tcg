<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * **`DeckPlaybookLoader` lit la v2, et toujours la v1** (task E2/2.6, guideline §5.2 : « la relecture d'une v1 reste
 * exacte »).
 *
 * `fixture_v1_frozen.playbook.json` est une copie FIGÉE de `Resources/Decks/ornn_fire_below_the_mountain.playbook.json`
 * au commit de la 2.6 : les 34 fichiers suivis sont en v2 depuis la 4.2, et ce fichier garde la relecture exacte d'une
 * v1 sous test. `fixture_v2.playbook.json` est valide contre `Playbook.schema.json` (vérifié par un validateur Draft
 * 2020-12 hors du code, voir la fiche ; `PlaybookSchemaContractTest` en tient les clefs), et son `contentFingerprint`
 * est celui que `RiftboundPlaybookWriter` calcule sur elle (task E2/4.2).
 */
final class DeckPlaybookLoaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/Playbooks';
    private const DECKS = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Decks';

    private string $dir = '';

    protected function tearDown(): void
    {
        if ($this->dir !== '') {
            array_map('unlink', glob($this->dir . '/*') ?: []);
            rmdir($this->dir);
        }
    }

    public function test_the_frozen_v1_reads_exactly_as_before(): void
    {
        $playbook = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_v1_frozen');
        self::assertNotNull($playbook);

        $expected = new DeckPlaybook(
            deckName: 'Ornn Fire Below The Mountain',
            plan: null,
            entries: [new PlaybookEntry(
                'replay:trash:gear:kill',
                null,
                'chain_distance:replay:trash:gear:kill:d0',
                [],
                ['replay:trash:gear:kill'],
            )],
            version: 'sha256:d91ca08f4848cf65563b7c610d8db4452d87d82c1bbdb9949ed522fddc3ffbab',
        );

        self::assertSame($expected->deckName, $playbook->deckName);
        self::assertNull($playbook->plan);
        self::assertEquals($expected->entries, $playbook->entries);
        self::assertSame($expected->version, $playbook->version);
        self::assertSame(DeckPlaybook::FORMAT_V1, $playbook->formatVersion);
        self::assertSame([], $playbook->plays);
        self::assertEquals(DeckValues::fromV1(), $playbook->values);
        self::assertEquals($expected, $playbook);
    }

    public function test_a_v2_reads_its_plays_and_its_avowed_deck_values(): void
    {
        $playbook = (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_v2');
        self::assertNotNull($playbook);

        self::assertSame(DeckPlaybook::FORMAT_V2, $playbook->formatVersion);
        self::assertSame('Fixture V2', $playbook->deckName);
        self::assertSame('sha256:2d8edabd2983a02621835ea08d1fd0c0ed29a672abb421f2a1b29b6055694086', $playbook->version);
        self::assertEquals([
            new PlayReference('early-pressure', 1, PlayRole::Main),
            new PlayReference('first-entrant-punish', 1, PlayRole::Defense),
        ], $playbook->plays);
        self::assertEquals(DeckValues::notDerived(), $playbook->values);
        foreach ($playbook->values->terms() as $term) {
            self::assertSame(TermStatus::Unavailable, $term->status);
            self::assertSame(DeckValues::NOT_DERIVED, $term->reason);
        }
        self::assertSame(['replay:trash:gear:kill'], $playbook->entryFor(true)?->chains);
    }

    public function test_against_in_a_v2_is_refused_even_null(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/"fixture_v2_against".*`against`/');

        (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_v2_against');
    }

    public function test_an_unknown_format_version_is_refused_with_the_slug(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Playbook "fixture_v3" declares format version 3');

        (new DeckPlaybookLoader(self::FIXTURES))->load('fixture_v3');
    }

    /** The 34 files all write `formatVersion: 2`, and the schema requires it: absent is refused, not guessed. */
    public function test_an_absent_format_version_is_refused(): void
    {
        $data = $this->v2();
        unset($data['formatVersion']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Playbook "written" declares format version none');

        $this->load($data);
    }

    public function test_a_structured_deck_value_is_refused_with_slug_and_key(): void
    {
        $data = $this->v2();
        $data['deckValues']['costPriority'] = ['energy', 'power'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/"written".*"costPriority".*structured.*E3/');

        $this->load($data);
    }

    public function test_a_scalar_deck_value_is_a_measured_term_named_by_its_key(): void
    {
        $data = $this->v2();
        $data['deckValues']['rigidity'] = 'supple';
        unset($data['deckValues']['theta']);

        $values = $this->load($data)->values;

        self::assertSame(TermStatus::Measured, $values->rigidity->status);
        self::assertSame('rigidity', $values->rigidity->name);
        self::assertSame('supple', $values->rigidity->value);
        self::assertSame(DeckValues::NOT_DERIVED, $values->theta->reason, 'An absent key is the aveu.');
    }

    public function test_a_scalar_deck_value_outside_its_class_is_refused(): void
    {
        $data = $this->v2();
        $data['deckValues']['rigidity'] = 'stiff';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/"written".*"rigidity"/');

        $this->load($data);
    }

    public function test_a_play_reference_with_an_unknown_role_is_refused(): void
    {
        $data = $this->v2();
        $data['plays'][0]['role'] = 'principal';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/"written".*plays\[0\]/');

        $this->load($data);
    }

    /** The 34 tracked files are v2 since task E2/4.2: no Play, the seven deck values avowed (⚖️ E2-7). */
    public function test_every_tracked_playbook_loads_as_a_v2_of_avowals(): void
    {
        $loader = new DeckPlaybookLoader(self::DECKS);
        $slugs = $loader->declaredSlugs();

        self::assertCount(34, $slugs);
        foreach ($slugs as $slug) {
            $playbook = $loader->load($slug);
            self::assertNotNull($playbook, $slug);
            self::assertSame(DeckPlaybook::FORMAT_V2, $playbook->formatVersion, $slug);
            self::assertSame([], $playbook->plays, $slug);
            self::assertEquals(DeckValues::notDerived(), $playbook->values, $slug);
            self::assertCount(7, $playbook->values->terms(), $slug);
            foreach ($playbook->values->terms() as $term) {
                self::assertSame(TermStatus::Unavailable, $term->status, $slug);
                self::assertSame(DeckValues::NOT_DERIVED, $term->reason, $slug);
            }
        }
    }

    /** @return array<string, mixed> the v2 fixture, decoded, to vary one key at a time */
    private function v2(): array
    {
        $data = json_decode((string) file_get_contents(self::FIXTURES . '/fixture_v2.playbook.json'), true);
        self::assertIsArray($data);

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function load(array $data): DeckPlaybook
    {
        $this->dir = sys_get_temp_dir() . '/playbook-loader-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents($this->dir . '/written.playbook.json', json_encode($data, \JSON_THROW_ON_ERROR));

        $playbook = (new DeckPlaybookLoader($this->dir))->load('written');
        self::assertNotNull($playbook);

        return $playbook;
    }
}
