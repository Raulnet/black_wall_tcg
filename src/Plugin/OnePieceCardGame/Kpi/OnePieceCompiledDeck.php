<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The compiled knowledge of ONE deck, as {@see OnePieceCompiledKnowledge} read it — one-piece E3/2.8.
 *
 * Either **not measured** (`$reason` says why: no artifact directory, no index) or measured, holding:
 * - `$artifacts`: the artifact of each card number of the deck (Leader included) that the compiler reads WHOLE —
 *   ledger state `treated` or `no_text`;
 * - `$entries`: the effect index entries of those cards alone, by family;
 * - `$unread`: every other number of the deck with its ledger state (`partial`, `unread`, `refused`, `absent`, or
 *   `no_artifact`), sorted — counted in no effect count, listed apart in every payload (ADR 0322).
 */
final readonly class OnePieceCompiledDeck
{
    /**
     * @param array<string, array<string, mixed>>          $artifacts
     * @param array<string, list<array<string, mixed>>>    $entries
     * @param array<string, string>                        $unread
     */
    private function __construct(
        public ?string $reason,
        public array $artifacts,
        public array $entries,
        public array $unread,
    ) {
    }

    public static function notMeasured(string $reason): self
    {
        return new self($reason, [], [], []);
    }

    /**
     * @param array<string, array<string, mixed>>       $artifacts
     * @param array<string, list<array<string, mixed>>> $entries
     * @param array<string, string>                     $unread
     */
    public static function measured(array $artifacts, array $entries, array $unread): self
    {
        return new self(null, $artifacts, $entries, $unread);
    }

    public function isMeasured(): bool
    {
        return null === $this->reason;
    }

    /** @return list<array<string, mixed>> */
    public function entries(string $family): array
    {
        return $this->entries[$family] ?? [];
    }

    /**
     * The payload of a family that measures nothing: a status the caller tells from a zero, no number at all.
     *
     * @return array<string, string>
     */
    public function notMeasuredPayload(): array
    {
        return ['reason' => (string) $this->reason, 'status' => 'not_measured'];
    }

    /**
     * The cards the compiler does not read whole, `[{number, state}]` sorted by number.
     *
     * @return list<array{number: string, state: string}>
     */
    public function unreadList(): array
    {
        $list = [];
        foreach ($this->unread as $number => $state) {
            $list[] = ['number' => (string) $number, 'state' => $state];
        }

        return $list;
    }

    /**
     * The effect of a card with its section (`text` or `trigger`), or null when its artifact has none of that id.
     *
     * @return array{section: string, effect: array<string, mixed>}|null
     */
    public function effect(string $card, string $id): ?array
    {
        foreach (['text', 'trigger'] as $section) {
            foreach ((array) ($this->artifacts[$card][$section] ?? []) as $effect) {
                if (\is_array($effect) && ($effect['id'] ?? null) === $id) {
                    return ['section' => $section, 'effect' => $effect];
                }
            }
        }

        return null;
    }

    /**
     * The node of an id inside one effect: an instruction, an option of a choice, or the replaced event.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>|null
     */
    public static function node(array $effect, string $id): ?array
    {
        if (\is_array($effect['replaces'] ?? null) && ($effect['replaces']['id'] ?? null) === $id) {
            return $effect['replaces'];
        }

        return self::instruction((array) ($effect['instructions'] ?? []), $id);
    }

    /**
     * @param array<mixed> $instructions
     *
     * @return array<string, mixed>|null
     */
    private static function instruction(array $instructions, string $id): ?array
    {
        foreach ($instructions as $instruction) {
            if (!\is_array($instruction)) {
                continue;
            }
            if (($instruction['id'] ?? null) === $id) {
                return $instruction;
            }
            foreach ((array) ($instruction['choices'] ?? []) as $option) {
                $found = self::instruction((array) $option, $id);
                if (null !== $found) {
                    return $found;
                }
            }
        }

        return null;
    }
}
