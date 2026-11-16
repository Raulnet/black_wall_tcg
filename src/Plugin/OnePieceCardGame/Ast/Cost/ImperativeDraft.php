<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;

/**
 * **An imperative being read** (one-piece E4/2.5): the fields of the `Instruction` filled so far, the index after the
 * last token read, whether everything read so far is resolved, and the anaphoras met. An anaphora leaves the
 * instruction unresolved: its `refersTo` is `null` until a reader that knows the earlier selectors fills it.
 */
final class ImperativeDraft
{
    /** @var array<string, mixed>|null */
    public ?array $target = null;

    /** @var array<string, mixed>|null */
    public ?array $recipient = null;

    /** @var array<string, mixed>|null */
    public ?array $from = null;

    /** @var array<string, mixed>|null */
    public ?array $to = null;

    /** @var array{modifier: string, value: int, source: array{text: string, start: int, end: int}}|null */
    public ?array $modifier = null;

    public ?string $state = null;
    public ?string $duration = null;
    public bool $resolved = true;

    /** @var array<string, AnaphoraKind> */
    public array $anaphora = [];

    public function __construct(public int $last)
    {
    }

    /**
     * Files a noun group under `target` or `recipient`, and the zone it carries apart (a `source` zone is `from`, a
     * `destination` zone `to`; a `location` zone is already in the node).
     */
    public function place(ParsedSelector $parsed, string $field): void
    {
        $node = $parsed->node;
        if ($node === null) {
            return;
        }
        $field === 'target' ? $this->target = $node : $this->recipient = $node;
        $this->resolved = $this->resolved && $parsed->isFullyResolved();
        if ($parsed->anaphora !== null) {
            $this->anaphora[(string) $node['id']] = $parsed->anaphora;
            $this->resolved = false;
        }
        if ($parsed->zone !== null && $parsed->direction === 'source' && $this->from === null) {
            $this->from = $parsed->zone;
        } elseif ($parsed->zone !== null && $parsed->direction === 'destination' && $this->to === null) {
            $this->to = $parsed->zone;
        } elseif ($parsed->zone !== null && $parsed->direction !== 'location') {
            $this->resolved = false;
        }
    }
}
