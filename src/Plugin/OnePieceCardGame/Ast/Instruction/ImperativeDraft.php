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
    /** @var array<string, mixed>|null the one who acts (E4/2.4.1): a declarative's subject that accomplishes the verb */
    public ?array $actor = null;

    /** @var array<string, mixed>|null */
    public ?array $target = null;

    /** @var array<string, mixed>|null the verb's OBJECT zone (`shuffle your deck`, E4/2.4.1), neither `from` nor `to` */
    public ?array $zone = null;

    /** @var array<string, mixed>|null what the verb happens by (`in battle`, `by your opponent's effects`, E4/2.4.1) */
    public ?array $cause = null;

    /** @var array<string, mixed>|null */
    public ?array $recipient = null;

    /** @var array<string, mixed>|null */
    public ?array $from = null;

    /** @var array<string, mixed>|null */
    public ?array $to = null;

    /** @var array{modifier: string, value: int|array<string, mixed>, additional: bool, source: array{text: string, start: int, end: int}}|null */
    public ?array $modifier = null;

    /** @var list<array{keyword: string, source: array{text: string, start: int, end: int}}> */
    public array $grants = [];

    /** @var array<string, mixed>|null the `PhaseRef` (6.2 to 6.6), `plus` the other players (schema 1.9) */
    public ?array $phase = null;

    /** @var array{reference: string, text: string, target: mixed}|null the name `treat_name_as` gives (E4/2.4.2) */
    public ?array $name = null;

    /** « also » (E4/2.4.2): the instruction adds to what the rules or the card already allow, replacing nothing. */
    public bool $also = false;

    public ?string $state = null;
    /** @var array{text: string, start: int, end: int}|null where the state was printed */
    public ?array $stateSource = null;
    public ?string $duration = null;
    /** The circumstance a prohibition or a permission holds in (`circumstances.json`, schema 1.6). */
    public ?string $circumstance = null;
    public ?string $predicate = null;
    /** The predicate of the event a replacement replaces when it is a predicate (`would take damage`, schema 1.7). */
    public ?string $replacedPredicate = null;
    /**
     * @var array{characteristic: string, value: mixed}|null the characteristic the instruction FIXES (schema 1.7), its
     *     value a number or (schema 1.9) a `CardValue` copied from another card
     */
    public ?array $value = null;
    /** The quantity of the target holds for EACH recipient (« … up to 1 rested DON!! card each », schema 1.9). */
    public bool $each = false;
    /** The characteristic `swap` exchanges (« Swap the base power of … », schema 1.9). */
    public ?string $swapped = null;
    /** The characteristic whose value the player CHOOSES (« Choose a cost », schema 1.9, 1.3.5). */
    public ?string $chosen = null;
    /** The number the verb's or predicate's form prints itself (« deal 1 damage », schema 1.9, 4.6.2.2). */
    public ?int $amount = null;
    /** « Your opponent may … » (schema 1.9, 8.1.2): the printed actor, another player, may not apply it. */
    public bool $actorOptional = false;
    /** Two players acting, each on their own cards (« you and your opponent trash … », schema 1.10, 1.2). */
    public bool $eachActor = false;
    /** The attribute the sentence gives (« gains … the <Slash> attribute », schema 1.9, 2.5). */
    public ?string $attribute = null;
    /**
     * @var array{text: string, start: int, end: int}|null « additional » taken off the target (E4/5.1.3): the
     *     assembler gives the instruction the source of the one it adds to, or puts the word back
     */
    public ?array $additional = null;
    public bool $resolved = true;

    /** @var array<string, AnaphoraKind> */
    public array $anaphora = [];

    /** @var list<array{text: string, start: int, end: int}> */
    public array $left = [];

    public function __construct(public int $last)
    {
    }

    /**
     * Files a declarative's subject as the ACTOR (E4/2.4.1): the one who accomplishes the verb (`Your opponent
     * trashes`) or whom a prohibition aims at (`This Character cannot attack`), never what undergoes it. The subject
     * read under `{id}.target` is renamed `{id}.actor`, its anaphora with it.
     *
     * @param array<string, mixed> $subject
     */
    public function act(array $subject, string $id, bool $resolved, ?AnaphoraKind $anaphora): void
    {
        $this->actor = InstructionNode::rehomed($subject, "{$id}.target", "{$id}.actor");
        $this->resolved = $this->resolved && $resolved;
        unset($this->anaphora[(string) $subject['id']]);
        if ($anaphora !== null) {
            $this->anaphora[(string) $this->actor['id']] = $anaphora;
        }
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
