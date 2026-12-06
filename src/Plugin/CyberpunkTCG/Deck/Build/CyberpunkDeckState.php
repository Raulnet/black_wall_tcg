<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckRamLimits;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkConstructionChecks;

/**
 * The state of a Cyberpunk deck as the builder reads it, in one object — cyberpunk E4/3.5.
 *
 * `toArray()` is the `data` the builder's API (E4/4.2) serves inside the envelope of `.agent/conventions.md`
 * (`{success, data, meta}`), `etag` going to the `ETag` header and `meta`. **Everything the screen shows of a judgement
 * comes from here** — the checklist line by line with its rule, the RAM Limits, the failing lines: the front computes
 * no check. The vocabulary is the plugin's: the three sections of {@see CyberpunkDeckSection}, the main deck under
 * the official list's headings (`Units`, `Gears`, `Programs`).
 *
 * The bounds served beside the counts (3 Legends, 40 to 50 cards) are those the checklist judges (7.3, 7.3.2); they
 * are shown, never checked here.
 */
final readonly class CyberpunkDeckState
{
    /** The version of this payload's shape. */
    public const string VERSION = '1.0';

    public const int LEGENDS = 3;

    public const int MAIN_MIN = 40;

    public const int MAIN_MAX = 50;

    /**
     * @param list<array<string, mixed>>                                            $legends
     * @param list<array{heading: string, lines: list<array<string, mixed>>}>       $main
     * @param list<array<string, mixed>>                                            $sideboard
     * @param list<LegalityCheck>                                                   $checks
     */
    public function __construct(
        public ?int $deckId,
        public string $name,
        public int $revision,
        public string $etag,
        public ?string $format,
        public array $legends,
        public array $main,
        public array $sideboard,
        public CyberpunkDeckRamLimits $limits,
        public array $checks,
    ) {
    }

    /** `fail` when one line fails, `open` when none fails and one is open, `pass` otherwise. */
    public function status(): string
    {
        $statuses = array_map(static fn (LegalityCheck $check): string => $check->status, $this->checks);

        return match (true) {
            \in_array(LegalityCheck::FAIL, $statuses, true) => LegalityCheck::FAIL,
            \in_array(LegalityCheck::OPEN, $statuses, true) => LegalityCheck::OPEN,
            default => LegalityCheck::PASS,
        };
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $mainLines = array_merge(...array_map(static fn (array $group): array => $group['lines'], $this->main));

        return [
            'version' => self::VERSION,
            'deck' => ['id' => $this->deckId, 'name' => $this->name, 'revision' => $this->revision],
            'etag' => $this->etag,
            'format' => $this->format,
            'sections' => [
                CyberpunkDeckSection::Legends->value => [
                    'label' => CyberpunkDeckSection::Legends->label(),
                    'rule' => '7.3',
                    'count' => self::count($this->legends),
                    'expected' => self::LEGENDS,
                    'lines' => $this->legends,
                ],
                CyberpunkDeckSection::Main->value => [
                    'label' => CyberpunkDeckSection::Main->label(),
                    'rule' => '7.3.2',
                    'count' => self::count($mainLines),
                    'min' => self::MAIN_MIN,
                    'max' => self::MAIN_MAX,
                    'groups' => array_map(static fn (array $group): array => [
                        'heading' => $group['heading'],
                        'count' => self::count($group['lines']),
                        'lines' => $group['lines'],
                    ], $this->main),
                ],
                CyberpunkDeckSection::Sideboard->value => [
                    'label' => CyberpunkDeckSection::Sideboard->label(),
                    'rule' => '1.7.1',
                    'count' => self::count($this->sideboard),
                    'min' => 0,
                    'max' => CyberpunkConstructionChecks::SIDEBOARD_MAX,
                    'lines' => $this->sideboard,
                ],
            ],
            'ramLimits' => ['rule' => $this->limits->rule, 'limits' => $this->limits->toArray()],
            'checklist' => array_map(self::check(...), $this->checks),
            'status' => $this->status(),
        ];
    }

    /** @return array<string, mixed> */
    private static function check(LegalityCheck $check): array
    {
        return [
            'subject' => $check->subject,
            'label' => $check->label,
            'status' => $check->status,
            'rule' => $check->rule,
            'cardIds' => array_map('intval', $check->cardIds),
            'actual' => $check->actual,
            'expected' => $check->expected,
        ];
    }

    /** @param list<array<string, mixed>> $lines */
    private static function count(array $lines): int
    {
        return array_sum(array_map(static fn (array $line): int => (int) $line['quantity'], $lines));
    }
}
