<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **One action written as an imperative → an `Instruction` node** (one-piece E4/2.5, `document/ast/cost.md#lecteur`):
 * the strict minimum a cost needs (`trash 1 card from your hand`, `rest this Character`, `turn 1 card from the top
 * of your Life cards face-up`), kept apart so that the instruction parser (E4/2.4) can take it over or replace it.
 *
 * It reads, in this order: the VERB — the longest form of `instructions` or of a keyword of role `instruction` at the
 * head of the span, a `{selector}` gap read by the selector parser (E4/2.3) —; the TARGET, a noun group; then, in any
 * order and once each, a zone given by its direction (`from …` → `from`, `to …` / `at …` → `to`), a RECIPIENT (`to`
 * followed by a noun group that no zone follows: `give 1 active DON!! card to 1 of your Leader`), a modifier
 * (`−2000 power`, its signed value) and a duration (`during this turn`). It stops at the first token none of these
 * opens: what follows is the caller's.
 *
 * It does not read a condition, a predicate, `grants`, a phase or a choice; it does not resolve an anaphora (`it`):
 * the selector is returned with `refersTo: null` and its kind in {@see ReadImperative::$anaphora}.
 */
final readonly class ImperativeReader
{
    /** The two entries the shared form `give` leads to, and what tells them apart (the lexicon's declaration). */
    private const GIVE_MODIFIER = 'give_modifier';
    private const GIVE_DON = 'give_don';
    private const DON_CARD = 'don_card';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private CostVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * Reads the imperative whose verb opens at `$index`, or `null` when no verb form opens there.
     *
     * @param int $from where the instruction's source starts (`you may` when it opens it, else `$index`)
     */
    public function read(
        CostStream $stream,
        int $index,
        string $id,
        string $section,
        bool $optional,
        ?string $link,
        int $from,
    ): ?ReadImperative {
        $verb = $this->verb($stream, $index, $id, $section);
        if ($verb === null) {
            return null;
        }
        [$forms, $end, $target, $state] = $verb;
        $draft = new ImperativeDraft($end);
        $draft->state = $state;
        if ($target !== null) {
            $draft->place($target, 'target');
        } else {
            $this->target($stream, $draft, $id, $section);
        }
        $this->complements($stream, $draft, $id, $section);
        $ids = array_values(array_unique(array_map(static fn (VerbForm $form): string => $form->entry->id, $forms)));

        return $this->node($stream, $draft, $this->decide($ids, $draft), $id, $optional, $link, $from);
    }

    /**
     * Reads the object of an ELIDED verb (`rest 1 of your DON!! cards and this Character`): a noun group at `$index`
     * that takes the verb of the action before it, or `null` when no group opens there.
     */
    public function readElided(
        CostStream $stream,
        int $index,
        string $id,
        string $section,
        string $verb,
        ?string $link,
    ): ?ReadImperative {
        $parsed = $this->selector($stream, $index, $id, 'target', $section);
        if ($parsed->node === null || $parsed->reading !== SelectorReading::Selection) {
            return null;
        }
        $draft = new ImperativeDraft($index + $parsed->consumed);
        $draft->place($parsed, 'target');
        $this->complements($stream, $draft, $id, $section);

        return $this->node($stream, $draft, $verb, $id, false, $link, $index);
    }

    /**
     * The longest verb form at `$index`: the forms that print it (several for a shared form), the index after it,
     * the selector read in its gap, and the state its closing part names.
     *
     * @return array{list<VerbForm>, int, ?ParsedSelector, ?string}|null
     */
    private function verb(CostStream $stream, int $index, string $id, string $section): ?array
    {
        $best = null;
        foreach ($this->vocabulary->verbs as $form) {
            $end = $stream->match($form->pattern, $index);
            if ($end === null) {
                continue;
            }
            $read = $form->hasGap() ? $this->gap($stream, $form, $end, $id, $section) : [$end, null, null];
            if ($read === null || ($best !== null && $read[0] < $best[1])) {
                continue;
            }
            $forms = $best !== null && $read[0] === $best[1] ? [...$best[0], $form] : [$form];
            $best = [$forms, $read[0], $read[1] ?? $best[2] ?? null, $read[2] ?? $best[3] ?? null];
        }

        return $best;
    }

    /**
     * A gap form: the group read after its opening part, then its closing part.
     *
     * @return array{int, ParsedSelector, ?string}|null
     */
    private function gap(CostStream $stream, VerbForm $form, int $end, string $id, string $section): ?array
    {
        $start = $stream->skipSpace($end);
        $parsed = $this->selector($stream, $start, $id, 'target', $section);
        if ($parsed->node === null) {
            return null;
        }
        $after = $start + $parsed->consumed;
        if ($form->suffix === null) {
            return [$after, $parsed, null];
        }
        $closing = $stream->skipSpace($after);
        $close = $stream->match($form->suffix, $closing);
        if ($close === null) {
            return null;
        }
        $state = $form->distinguishes ? $this->vocabulary->match('state', $stream, $closing) : null;

        return [$close, $parsed, $state === null ? null : $state[1]];
    }

    private function target(CostStream $stream, ImperativeDraft $draft, string $id, string $section): void
    {
        $start = $stream->skipSpace($draft->last);
        $parsed = $this->selector($stream, $start, $id, 'target', $section);
        if ($parsed->node !== null) {
            $draft->place($parsed, 'target');
            $draft->last = $start + $parsed->consumed;
        }
    }

    /** The zones, the recipient, the modifier and the duration, in any order, each once. */
    private function complements(CostStream $stream, ImperativeDraft $draft, string $id, string $section): void
    {
        while (($start = $stream->skipSpace($draft->last)) < $stream->count()) {
            $duration = $draft->duration === null ? $this->vocabulary->match('duration', $stream, $start) : null;
            $modifier = $draft->modifier === null ? $this->vocabulary->match('modifier', $stream, $start) : null;
            if ($duration !== null) {
                [$draft->last, $draft->duration] = $duration;
            } elseif ($modifier !== null) {
                $draft->modifier = $this->modifier($stream, $start, $modifier);
                $draft->resolved = $draft->resolved && $draft->modifier !== null;
                $draft->last = $modifier[0];
            } elseif (!$this->zone($stream, $draft, $start, $id, $section) && !$this->recipient(
                $stream,
                $draft,
                $start,
                $id,
                $section,
            )) {
                return;
            }
        }
    }

    private function zone(CostStream $stream, ImperativeDraft $draft, int $start, string $id, string $section): bool
    {
        $parsed = $this->selector($stream, $start, $id, 'zone', $section);
        if ($parsed->reading !== SelectorReading::Zone || $parsed->zone === null) {
            return false;
        }
        $field = $parsed->direction === 'source' ? 'from' : ($parsed->direction === 'destination' ? 'to' : null);
        if ($field === null || $draft->{$field} !== null) {
            return false;
        }
        $draft->{$field} = $parsed->zone;
        $draft->last = $start + $parsed->consumed;

        return true;
    }

    private function recipient(
        CostStream $stream,
        ImperativeDraft $draft,
        int $start,
        string $id,
        string $section,
    ): bool {
        $preposition = $draft->recipient === null ? $this->vocabulary->match('destination', $stream, $start) : null;
        if ($preposition === null) {
            return false;
        }
        $group = $stream->skipSpace($preposition[0]);
        $parsed = $this->selector($stream, $group, $id, 'recipient', $section);
        if ($parsed->node === null || $parsed->reading !== SelectorReading::Selection) {
            return false;
        }
        $draft->place($parsed, 'recipient');
        $draft->last = $group + $parsed->consumed;

        return true;
    }

    /**
     * @param array{int, string} $match
     *
     * @return array{modifier: string, value: int, source: array{text: string, start: int, end: int}}|null
     */
    private function modifier(CostStream $stream, int $start, array $match): ?array
    {
        foreach ($stream->slice($start, $match[0]) as $token) {
            if ($token->kind === TokenKind::Number && $token->value !== null) {
                return ['modifier' => $match[1], 'value' => $token->value, 'source' => $stream->source(
                    $start,
                    $match[0],
                )];
            }
        }

        return null;
    }

    /**
     * The verb among the entries a form leads to: one, or the entry the complement tells (`give`: a modifier read is
     * `give_modifier`, a DON!! card given is `give_don`); `null` when nothing tells.
     *
     * @param list<string> $ids
     */
    private function decide(array $ids, ImperativeDraft $draft): ?string
    {
        if (\count($ids) === 1) {
            return $ids[0];
        }
        $categories = \is_array($draft->target) ? (array) ($draft->target['categories'] ?? []) : [];
        $told = match (true) {
            $draft->modifier !== null => self::GIVE_MODIFIER,
            \in_array(self::DON_CARD, $categories, true) => self::GIVE_DON,
            default => null,
        };

        return \in_array($told, $ids, true) ? $told : null;
    }

    private function node(
        CostStream $stream,
        ImperativeDraft $draft,
        ?string $verb,
        string $id,
        bool $optional,
        ?string $link,
        int $from,
    ): ReadImperative {
        $node = InstructionNode::blank(
            $id,
            $stream->source($from, $stream->trimEnd($from, $draft->last)),
            $link,
            $optional,
        );
        foreach (['target', 'recipient', 'from', 'to', 'modifier', 'state', 'duration'] as $field) {
            $node[$field] = $draft->{$field};
        }
        $node['verb'] = $verb;
        $node['resolved'] = $verb !== null && $draft->resolved;

        return new ReadImperative($node, $draft->last, $draft->anaphora);
    }

    private function selector(CostStream $stream, int $start, string $id, string $role, string $section): ParsedSelector
    {
        return $this->selectors->parse(
            $stream->slice($start, $stream->count()),
            $id,
            $role,
            $section,
            $this->language,
        );
    }
}
