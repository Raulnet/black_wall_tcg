<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustJournalWindow;
use App\Repository\GameSnapshotRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * What a session keeps of its journal is named by the content the service declares — cyberpunk E12/5.2, ADR 0902: the
 * same content reads a line once, another reads it again, and each keeps its own.
 */
final class CyberpunkRustJournalWindowTest extends TestCase
{
    private string $content = '1.10';

    public function test_another_content_does_not_read_a_line_kept(): void
    {
        $window = $this->window();

        self::assertSame([['a' => 'a in 1.10'], ['a']], $this->read($window, 'a'));
        self::assertSame([['a' => 'a in 1.10'], []], $this->read($window, 'a'), 'the same content reads a line once');

        $this->content = '1.11';
        self::assertSame([['a' => 'a in 1.11'], ['a']], $this->read($window, 'a'));
        self::assertSame([['a' => 'a in 1.11', 'b' => 'b in 1.11'], ['b']], $this->read($window, 'a', 'b'));

        $this->content = '1.10';
        self::assertSame([['a' => 'a in 1.10'], []], $this->read($window, 'a'), 'the first content finds its own line');
    }

    public function test_a_content_this_client_does_not_speak_reads_nothing_kept(): void
    {
        $window = $this->window();
        $this->read($window, 'a');
        $this->content = '2.0';

        $this->expectException(NativeEngineUnavailable::class);
        $this->read($window, 'a');
    }

    private function window(): CyberpunkRustJournalWindow
    {
        $health = fn (): MockResponse => new MockResponse(json_encode([
            'contract' => NativeEngineClient::CONTRACT,
            'games' => [NativeEngineClient::GAME => $this->content],
        ], \JSON_THROW_ON_ERROR));
        $snapshots = $this->createStub(GameSnapshotRepository::class);
        $snapshots->method('findBy')->willReturn([]);

        return new CyberpunkRustJournalWindow(
            $snapshots,
            new ArrayAdapter(),
            new NativeEngineClient(new MockHttpClient($health)),
        );
    }

    /** @return array{array<string, string>, list<string>} the lines read, and the keys the service was asked */
    private function read(CyberpunkRustJournalWindow $window, string ...$keys): array
    {
        $asked = [];
        $read = function (array $states, array $keys) use (&$asked): array {
            array_push($asked, ...array_values($keys));

            return array_combine($keys, array_map(fn (string $key): string => $key . ' in ' . $this->content, $keys));
        };
        $ranks = array_combine($keys, range(1, \count($keys)));

        return [$window->lines(new GameSession(), 'rows.0', $ranks, $read), $asked];
    }
}
