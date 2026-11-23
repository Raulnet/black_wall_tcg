<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * The ONE effect being resolved, between two of its instructions — kept in the state because a request can
 * interrupt it (« jusqu'à », 8.4.4; « vous pouvez », 8.1.2), and a rewind must find it where it stopped.
 *
 * <a id="la-resolution-en-cours"></a>
 * - `next` — the index of the next instruction to apply, in printed order (2.8.3);
 * - `designated` — what each selector of the effect designated DURING this resolution, by node id (`t1.i0.target` →
 *   identities): the answer to a `target` request is written here before the instruction applies (4.8.1: chosen
 *   « juste avant l'application »), and an anaphora (`refersTo`) is resolved against it;
 * - `decisions` — the « vous pouvez » answered, by instruction id: `true` applied, `false` declined (8.1.2);
 * - `blocked` — a « si » failed (4.10.1): what follows is not applied (4.10.2, second sentence);
 * - `chosen` — the numbers a player announced, by instruction id (« Choose a cost », ADR 0327: `t0.i0` → 4), read by
 *   the condition that names it (`Resolve/DesignatedConditions`); written only when there is one.
 *
 * It ends with its last instruction: nothing of it outlives the resolution.
 */
#[Draft]
final readonly class ResolvingEffect
{
    /**
     * @param array<string, list<string>> $designated node id → identities
     * @param array<string, bool>         $decisions  instruction id → applied
     * @param array<string, int>          $chosen     instruction id → the number announced
     */
    public function __construct(
        public QueuedEffect $effect,
        public int $next = 0,
        public array $designated = [],
        public array $decisions = [],
        public bool $blocked = false,
        public array $chosen = [],
    ) {
        if ($next < 0) {
            throw new \InvalidArgumentException('The next instruction of an effect cannot be negative.');
        }
        foreach ($designated as $node => $ids) {
            Identities::check($ids, sprintf('What %s designated', $node));
        }
    }

    public function advanced(): self
    {
        return new self(
            $this->effect,
            $this->next + 1,
            $this->designated,
            $this->decisions,
            $this->blocked,
            $this->chosen,
        );
    }

    /** @param list<string> $ids */
    public function designating(string $node, array $ids): self
    {
        $designated = [$node => $ids] + $this->designated;

        return new self($this->effect, $this->next, $designated, $this->decisions, $this->blocked, $this->chosen);
    }

    public function deciding(string $instruction, bool $applied): self
    {
        $decisions = [$instruction => $applied] + $this->decisions;

        return new self($this->effect, $this->next, $this->designated, $decisions, $this->blocked, $this->chosen);
    }

    public function blocking(): self
    {
        return new self($this->effect, $this->next, $this->designated, $this->decisions, true, $this->chosen);
    }

    /** The number `$value` announced for the instruction `$instruction` (ADR 0327). */
    public function choosing(string $instruction, int $value): self
    {
        $chosen = [$instruction => $value] + $this->chosen;

        return new self($this->effect, $this->next, $this->designated, $this->decisions, $this->blocked, $chosen);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $designated = $this->designated;
        $decisions = $this->decisions;
        ksort($designated, SORT_STRING);
        ksort($decisions, SORT_STRING);

        $data = ['effect' => $this->effect->toArray(), 'next' => $this->next, 'designated' => $designated,
            'decisions' => $decisions, 'blocked' => $this->blocked];
        $chosen = $this->chosen;
        ksort($chosen, SORT_STRING);

        return [] === $chosen ? $data : $data + ['chosen' => $chosen];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $designated = [];
        foreach (ArrayReader::array($data, 'designated') as $node => $ids) {
            $designated[(string) $node] = Identities::check(is_array($ids) ? $ids : [false], 'A designation');
        }
        $decisions = [];
        foreach (ArrayReader::array($data, 'decisions') as $instruction => $applied) {
            if (!is_bool($applied)) {
                throw new \InvalidArgumentException('A decision is applied or declined.');
            }
            $decisions[(string) $instruction] = $applied;
        }
        $blocked = $data['blocked'] ?? null;
        if (!is_bool($blocked)) {
            throw new \InvalidArgumentException('A resolution says whether it is blocked.');
        }

        return new self(
            QueuedEffect::fromArray(ArrayReader::array($data, 'effect')),
            ArrayReader::int($data, 'next'),
            $designated,
            $decisions,
            $blocked,
            array_key_exists('chosen', $data) ? self::chosenOf(ArrayReader::array($data, 'chosen')) : [],
        );
    }

    /**
     * @param array<mixed> $chosen
     *
     * @return array<string, int>
     */
    private static function chosenOf(array $chosen): array
    {
        if ([] === $chosen) {
            throw new \InvalidArgumentException('The numbers announced are written only when there is one.');
        }
        $read = [];
        foreach ($chosen as $instruction => $value) {
            if (!is_int($value) || $value < 0) {
                throw new \InvalidArgumentException('A number announced is a natural number.');
            }
            $read[(string) $instruction] = $value;
        }

        return $read;
    }
}
