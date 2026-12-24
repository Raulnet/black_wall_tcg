<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

/**
 * One game of the lot that is not the same on both engines (cyberpunk E12/3.1): its pair, its seed, its behaviour,
 * what sets the two apart, and the first step that does.
 */
final readonly class SeedsFinding
{
    /** Both engines ended the game, not on the same bytes. */
    public const string GAP = 'écart';
    /** The service answered a named error, `invalid_state` or `unserved_form`: a guard of the engine spoke. */
    public const string NOT_SERVED = 'non servi';
    /** The PHP engine ended the game, the service answered an error. */
    public const string RUST_FAILS = 'lève en Rust seul';
    /** The PHP engine raised or passed a bound, the service ended the game. */
    public const string PHP_FAILS = 'lève en PHP seul';
    /** Neither engine ended the game. */
    public const string UNFINISHED = 'sans fin des deux côtés';

    /**
     * @param array{0: string, 1: string} $pair    the two lists, seat 0 first
     * @param string                      $differs the parts that differ (`facts, end, fingerprint`), or what was raised
     * @param string                      $first   the first step that differs, in one line: {@see FirstDifference}
     */
    public function __construct(
        public string $kind,
        public array $pair,
        public int $seed,
        public string $behaviour,
        public string $differs,
        public string $first,
    ) {
    }

    /** What replays this game alone. */
    public function replay(): string
    {
        return sprintf(
            'make cyberpunk-rust-seeds ARGS="--behaviour=%s --pair=%s --seed=%d"',
            $this->behaviour,
            implode(',', $this->pair),
            $this->seed,
        );
    }

    public function text(): string
    {
        return sprintf(
            "%s — %s contre %s, graine %d, `%s`\ndiffère : %s\npremier pas : %s\nrejouer : %s",
            $this->kind,
            $this->pair[0],
            $this->pair[1],
            $this->seed,
            $this->behaviour,
            $this->differs,
            $this->first,
            $this->replay(),
        );
    }
}
