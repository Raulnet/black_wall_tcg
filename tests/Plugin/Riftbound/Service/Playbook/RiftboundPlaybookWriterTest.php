<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookWriter;
use Closure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `RiftboundPlaybookWriter` writes the v2 with its avowals, and the v1 as before (task E2/2.7).
 *
 * The first test of the writer: before this task, its idempotence was held only through the deriver's
 * command. Every write goes to a temporary directory — the 34 tracked files are read, never written.
 */
final class RiftboundPlaybookWriterTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/Playbooks';
    private const DECKS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Decks';
    private const TODAY = '2026-11-09';

    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/playbook-writer-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        rmdir($this->dir);
    }

    public function test_a_v2_is_written_with_its_plays_its_deck_values_and_their_provenance(): void
    {
        self::assertTrue($this->writer()->write('written', self::v2(), self::TODAY));

        $file = $this->read('written');
        self::assertSame(2, $file['formatVersion']);
        self::assertSame(self::v2()['plays'], $file['plays']);
        self::assertSame(array_fill_keys(DeckValues::KEYS, null), $file['deckValues']);
        self::assertSame(self::TODAY, $file['derivedFrom']['derivedAt']);
        self::assertMatchesRegularExpression('/^sha256:[0-9a-f]{64}$/', $file['derivedFrom']['contentFingerprint']);
        foreach ([...DeckValues::KEYS, 'plays'] as $key) {
            self::assertArrayHasKey($key, $file['derivedFrom']['values'], $key);
        }
        foreach ($file['entries'] as $entry) {
            self::assertArrayNotHasKey('against', $entry);
        }
    }

    /**
     * The fixture of the loader, rewritten by the writer, is itself key for key once the writer's two
     * fields are neutralized, as `neutralized()` does. Its date comes back as given; its fingerprint does
     * NOT: the 2.6 fixture was written by hand and carries a hash this writer never computed on it, which
     * is why the comparison neutralizes it (named in the task's measures, the fixture left as 2.6 wrote it).
     */
    public function test_the_v2_fixture_rewritten_by_the_writer_is_itself(): void
    {
        $fixture = self::fixture();
        $this->writer()->write('fixture_v2', self::v2(), $fixture['derivedFrom']['derivedAt']);

        $written = $this->read('fixture_v2');
        self::assertSame($fixture['derivedFrom']['derivedAt'], $written['derivedFrom']['derivedAt']);
        $written['derivedFrom']['derivedAt'] = $written['derivedFrom']['contentFingerprint'] = null;
        self::assertSame(self::v2(), $written);
    }

    public function test_a_second_write_of_the_same_payload_touches_nothing(): void
    {
        $writer = $this->writer();
        self::assertTrue($writer->write('written', self::v2(), self::TODAY));
        $path = $writer->pathFor('written');
        touch($path, 1_000_000_000);
        clearstatcache();
        $before = (string) file_get_contents($path);

        self::assertFalse($writer->write('written', self::v2(), '2026-12-31'));

        clearstatcache();
        self::assertSame(1_000_000_000, filemtime($path));
        self::assertSame($before, file_get_contents($path));
    }

    /** @return iterable<string, array{Closure(array<string, mixed>): array<string, mixed>}> */
    public static function contentChanges(): iterable
    {
        yield 'a deck value measured' => [static function (array $payload): array {
            $payload['deckValues']['rigidity'] = 'rigid';
            $payload['derivedFrom']['values']['rigidity'] = ['measure' => 'test:measure', 'derivation' => 'Test.'];

            return $payload;
        }];
        yield 'one Play less' => [static function (array $payload): array {
            array_pop($payload['plays']);

            return $payload;
        }];
        yield 'a Play repinned' => [static function (array $payload): array {
            $payload['plays'][0]['version'] = 2;

            return $payload;
        }];
    }

    /** @param Closure(array<string, mixed>): array<string, mixed> $change */
    #[DataProvider('contentChanges')]
    public function test_a_change_of_deck_values_or_plays_changes_the_fingerprint(Closure $change): void
    {
        $writer = $this->writer();
        $writer->write('written', self::v2(), self::TODAY);
        $before = $this->read('written')['derivedFrom']['contentFingerprint'];

        self::assertTrue($writer->write('written', $change(self::v2()), self::TODAY));

        self::assertNotSame($before, $this->read('written')['derivedFrom']['contentFingerprint']);
    }

    /**
     * Every tracked v1, rewritten from its own content in an empty directory, is byte for byte the file
     * git tracks: the v1 path did not move.
     */
    public function test_every_tracked_v1_is_written_exactly_as_before(): void
    {
        $paths = glob(self::DECKS . '/*.playbook.json') ?: [];
        self::assertCount(34, $paths);

        foreach ($paths as $path) {
            $slug = basename($path, '.playbook.json');
            $tracked = (string) file_get_contents($path);
            $payload = json_decode($tracked, true);
            self::assertIsArray($payload);
            self::assertSame(1, $payload['formatVersion'], $slug);
            $date = $payload['derivedFrom']['derivedAt'];
            $payload['derivedFrom']['derivedAt'] = null;
            $payload['derivedFrom']['contentFingerprint'] = null;

            $this->writer()->write($slug, $payload, $date);

            self::assertSame($tracked, file_get_contents($this->dir . '/' . $slug . '.playbook.json'), $slug);
        }
    }

    /** @return iterable<string, array{Closure(array<string, mixed>): array<string, mixed>, string}> */
    public static function refusals(): iterable
    {
        yield 'against in a v2 entry, even null' => [static function (array $payload): array {
            $payload['entries'][0]['against'] = null;

            return $payload;
        }, '`against`'];
        yield 'a deck value without its provenance' => [static function (array $payload): array {
            unset($payload['derivedFrom']['values']['theta']);

            return $payload;
        }, '`theta` has no `derivedFrom.values.theta`'];
        yield 'Plays without their provenance' => [static function (array $payload): array {
            unset($payload['derivedFrom']['values']['plays']);

            return $payload;
        }, '`plays` has no `derivedFrom.values.plays`'];
        yield 'a format 3' => [static function (array $payload): array {
            $payload['formatVersion'] = 3;

            return $payload;
        }, 'formatVersion 3'];
        yield 'no format' => [static function (array $payload): array {
            unset($payload['formatVersion']);

            return $payload;
        }, 'formatVersion null'];
        yield 'an eighth deck value' => [static function (array $payload): array {
            $payload['deckValues']['tempo'] = null;

            return $payload;
        }, 'unknown: tempo'];
        yield 'a deck value left out' => [static function (array $payload): array {
            unset($payload['deckValues']['epsilon']);

            return $payload;
        }, 'missing: epsilon'];
        yield 'a value whose provenance avows' => [static function (array $payload): array {
            $payload['deckValues']['rigidity'] = 'rigid';

            return $payload;
        }, '`rigidity` is a value'];
        yield 'Plays whose provenance avows' => [static function (array $payload): array {
            $payload['derivedFrom']['values']['plays']['measure'] = 'none';

            return $payload;
        }, '`plays` is a value'];
        yield 'a Play reference that is not one' => [static function (array $payload): array {
            $payload['plays'][1] = ['id' => 'first-entrant-punish', 'version' => '1', 'role' => 'defense'];

            return $payload;
        }, 'plays[1]'];
    }

    /** @param Closure(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('refusals')]
    public function test_a_payload_the_writer_would_have_to_complete_is_refused_with_the_slug(
        Closure $break,
        string $reason,
    ): void {
        try {
            $this->writer()->write('refused', $break(self::v2()), self::TODAY);
            self::fail('The payload was written.');
        } catch (InvalidArgumentException $refused) {
            self::assertStringContainsString('"refused"', $refused->getMessage());
            self::assertStringContainsString($reason, $refused->getMessage());
        }

        self::assertFileDoesNotExist($this->dir . '/refused.playbook.json');
    }

    /**
     * Writer ↔ reader: what the writer writes, the loader reads back as a v2 with the same Plays and the
     * seven deck values unavailable. The role vocabulary is the reader's (the writer refuses structure).
     */
    public function test_what_the_writer_writes_the_loader_reads_back_as_a_v2(): void
    {
        $this->writer()->write('written', self::v2(), self::TODAY);

        $playbook = (new DeckPlaybookLoader($this->dir))->load('written');

        self::assertNotNull($playbook);
        self::assertSame(DeckPlaybook::FORMAT_V2, $playbook->formatVersion);
        self::assertEquals([
            new PlayReference('early-pressure', 1, PlayRole::Main),
            new PlayReference('first-entrant-punish', 1, PlayRole::Defense),
        ], $playbook->plays);
        self::assertEquals(DeckValues::notDerived(), $playbook->values);
        self::assertSame($this->read('written')['derivedFrom']['contentFingerprint'], $playbook->version);
    }

    private function writer(): RiftboundPlaybookWriter
    {
        return new RiftboundPlaybookWriter($this->dir);
    }

    /** @return array<string, mixed> */
    private function read(string $slug): array
    {
        $decoded = json_decode((string) file_get_contents($this->dir . '/' . $slug . '.playbook.json'), true);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /** @return array<string, mixed> the v2 fixture of the loader (task E2/2.6), as the writer wrote it */
    private static function fixture(): array
    {
        $decoded = json_decode((string) file_get_contents(self::FIXTURES . '/fixture_v2.playbook.json'), true);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /** @return array<string, mixed> the same, as a deriver hands it: the writer's two fields `null` */
    private static function v2(): array
    {
        $payload = self::fixture();
        $payload['derivedFrom']['derivedAt'] = null;
        $payload['derivedFrom']['contentFingerprint'] = null;

        return $payload;
    }
}
