<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;

/**
 * **An instruction being read** (one-piece E4/2.5, extended by E4/2.4): the fields of the `Instruction` filled so far,
 * the index after the last token read, whether everything read so far is resolved, the anaphoras met, and the text
 * the reading skipped inside the instruction (`$left`, which goes to `_unparsed`).
 *
 * An anaphora does not make the draft unresolved: it is listed, and the node is resolved only once every anaphora has
 * its referent — the cost parser, which knows no earlier selector, leaves them all open; the instruction parser fills
 * them from its scope ({@see AnaphoraScope}).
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

    /** @var list<array{keyword: string, source: array{text: string, start: int, end: int}}> */
    public array $grants = [];

    /** @var array{phase: string, owner: ?string, next: bool, source: array{text: string, start: int, end: int}}|null */
    public ?array $phase = null;

    public ?string $state = null;
    public ?string $duration = null;
    public ?string $predicate = null;
    public bool $resolved = true;

    /** @var array<string, AnaphoraKind> */
    public array $anaphora = [];

    /** @var list<array{text: string, start: int, end: int}> */
    public array $left = [];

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
