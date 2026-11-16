<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Generation;

use App\Plugin\OnePieceCardGame\Ast\OnePieceAstViolation;

/**
 * **What one run of `onepiece:ast:generate` did** (one-piece E4/4.1), written as `_run.json` next to the artifacts
 * and summarised on screen. The 4.2 reports read it; its shape is {@see toArray()}.
 *
 * `compiled` counts every number assembled; `refused` those the validator refused, which are NOT written; `written`
 * and `unchanged` share the others. `withoutEnglishFace` and `withoutText` are counted among `compiled`: such a number
 * still has its artifact (empty sections, and an `unresolved` diagnostic when there is no English face). The time of
 * the run is at one key, `ranAt` — no artifact carries a clock.
 */
final class OnePieceAstRunLog
{
    public const VERSION = '1.0';

    public int $seen = 0;
    public int $compiled = 0;
    public int $written = 0;
    public int $unchanged = 0;
    public int $durationMs = 0;

    /** @var list<string> */
    public array $withoutEnglishFace = [];

    /** @var list<string> */
    public array $withoutText = [];

    /** @var array<string, list<OnePieceAstViolation>> number => violations */
    public array $refused = [];

    /** @var list<string> */
    public array $removed = [];

    /**
     * @param list<string>|null $cardNumbers the `--card-number` asked, `null` when none
     * @param list<string>|null $sets        the `--set` asked, `null` when none
     */
    public function __construct(
        public readonly bool $full,
        public readonly bool $dryRun,
        public readonly ?array $cardNumbers,
        public readonly ?array $sets,
        public readonly string $ranAt,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'version' => self::VERSION,
            'ranAt' => $this->ranAt,
            'durationMs' => $this->durationMs,
            'scope' => ['full' => $this->full, 'dryRun' => $this->dryRun, 'cardNumbers' => $this->cardNumbers,
                'sets' => $this->sets],
            'counts' => [
                'seen' => $this->seen, 'compiled' => $this->compiled,
                'withoutEnglishFace' => \count($this->withoutEnglishFace), 'withoutText' => \count($this->withoutText),
                'refused' => \count($this->refused), 'written' => $this->written, 'unchanged' => $this->unchanged,
                'removed' => \count($this->removed),
            ],
            'refused' => array_map(
                static fn (string $number, array $violations): array => ['card' => $number, 'violations' => array_map(
                    static fn (OnePieceAstViolation $v): array => ['path' => $v->path, 'rule' => $v->rule,
                        'message' => $v->message],
                    $violations,
                )],
                array_keys($this->refused),
                array_values($this->refused),
            ),
            'withoutEnglishFace' => $this->withoutEnglishFace,
            'withoutText' => $this->withoutText,
            'removed' => $this->removed,
        ];
    }
}
