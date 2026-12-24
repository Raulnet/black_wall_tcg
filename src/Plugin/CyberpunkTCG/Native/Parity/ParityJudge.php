<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineReply;

/**
 * <a id="le-juge"></a>
 * One request sent to the Rust service and its answer judged against what PHP did (cyberpunk E11/1.6):
 *
 * - `501` (`not_migrated`) — counted, never a gap: a named answer of the service (`native/core/CONTRACT.md#reponses`);
 * - `200` — its `result`, the bytes between the prefix `/health` gave and the last `}`, compared to the PHP's to the
 *   byte; different, a gap located by {@see JsonDivergence};
 * - anything else — a gap: a `422` where PHP accepted, an `error` (`400 unreadable_state` is a PHP state the Rust
 *   contract does not read), a body out of contract.
 *
 * It keeps the FIRST gap of the game being played — its rank, its route, its lines, the path and the two values — and
 * its first `501` in the same form, which the register only counts (cyberpunk E12/3.1).
 */
final class ParityJudge
{
    /** @var array<string, mixed>|null */
    private ?array $first = null;

    /** @var array<string, mixed>|null */
    private ?array $unserved = null;

    private string $game = '';

    public function __construct(
        private readonly NativeEngineClient $client,
        private readonly string $prefix,
        private readonly ParityRegister $register,
    ) {
    }

    public function begin(string $game): void
    {
        $this->game = $game;
        $this->first = null;
        $this->unserved = null;
    }

    /** @return array<string, mixed>|null the first gap of the game begun */
    public function firstGap(): ?array
    {
        return $this->first;
    }

    /** @return array<string, mixed>|null the first request of the game begun answered `501` */
    public function firstUnserved(): ?array
    {
        return $this->unserved;
    }

    /**
     * @param list<array{0: string, 1: string}> $lines family, line
     *
     * @throws \App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable
     */
    public function judge(string $route, string $body, string $expected, array $lines, int $rank): void
    {
        $reply = $this->client->post($route, $body);
        $divergence = null;
        if (501 === $reply->status) {
            $outcome = ParityOutcome::NotMigrated;
        } else {
            $divergence = $this->divergence($reply, $expected);
            $outcome = null === $divergence ? ParityOutcome::Same : ParityOutcome::Gap;
        }
        $this->register->count($route, $lines, $outcome);
        $where = [
            'game' => $this->game,
            'rank' => $rank,
            'route' => $route,
            'lines' => array_map(static fn (array $line): string => $line[0] . ':' . $line[1], $lines),
            'status' => $reply->status,
        ];
        if (null !== $divergence && null === $this->first) {
            $this->first = [...$where, ...$divergence];
            $this->register->gap($this->first);
        }
        if (ParityOutcome::NotMigrated === $outcome && null === $this->unserved) {
            $this->unserved = [...$where, 'path' => '$', 'php' => 'servi', 'rust' => self::cut($reply->body)];
        }
    }

    /** @return array{path: string, php: string, rust: string}|null */
    private function divergence(NativeEngineReply $reply, string $expected): ?array
    {
        $body = $reply->body;
        if (200 !== $reply->status || !str_starts_with($body, $this->prefix) || !str_ends_with($body, '}')) {
            return ['path' => '$', 'php' => '200 ' . self::cut($expected), 'rust' => $reply->status . ' '
                . self::cut($body)];
        }

        return JsonDivergence::first($expected, substr($body, \strlen($this->prefix), -1));
    }

    private static function cut(string $text): string
    {
        return mb_strlen($text) > 200 ? mb_substr($text, 0, 200) . '…' : $text;
    }
}
