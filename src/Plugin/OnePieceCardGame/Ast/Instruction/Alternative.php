<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The alternative between two actions or two groups** (one-piece E4/2.4.2, ⚖️ E4-16,
 * `document/ast/instruction.md#alternative`): « Return up to 1 Character … to the owner's hand **or place it at the
 * bottom of their deck** », « reveal up to 1 red Event **or up to 1 Character card with a cost of 3 or more** ». The
 * player of the effect applies ONE option, a choice in the sense of 8.4.4.
 *
 * It is the `choices` of a CONTAINER instruction — no verb, no predicate, no target —, one instruction per option: the
 * first, already read, is moved under `{container}.o0.i0`; each one after `or` (a comma before it allowed) is read
 * under `{container}.o{k}.i0`, its link `or`. The container takes the first's place: its identifier, its link, its
 * `you may`. An anaphora of an option takes up what the options before it read (« or place **it** »): the parser
 * resolves the options in order ({@see AnaphoraScope::resolveOptions()}).
 *
 * **An option is read only when it is whole, and only in two shapes**, so that a reading is never approximated:
 *
 * - **an imperative** printed in its base form (`place`, `add`, `rest`) — a participle (`or rested by …`) or a third
 *   person is the end of something else;
 * - **the object of the elided verb** (`… or up to 1 of …`), read like the object of `and`, only when the group prints
 *   its own quantity — a group without one (`or your opponent's Stages`, `or Event card`) shares the first's, which
 *   is an alternative INSIDE one group, not between two — and when it reads exactly the complements the first option
 *   read (`to …`, `from …`, a modifier…): a complement printed once after the last option (`… or up to 1 [Nico Robin]
 *   from your hand`) may belong to every option, which the text does not say. The recipient of a gift (`to your
 *   Leader or 1 of your Characters`) is one of those complements: it stays unread.
 *
 * The first option must be an imperative read whole (no actor, no predicate, nothing left) that acts on something (a
 * target or an object zone), and so must every option; otherwise nothing is formed and the text is left to the
 * clause, as before. **What follows an alternative** cannot take up one option's group: an anaphora after it (« or
 * up to 1 Event card. Then, add **it** to your hand ») designates whichever option was applied, which no `refersTo`
 * names — it stays open ({@see AnaphoraScope::resolveOptions()}). No word of a language is written here.
 */
final readonly class Alternative
{
    private const OR = 'or';
    private const CLOSING = ['and', 'if', 'then'];
    private const COMPLEMENTS = ['recipient', 'from', 'to', 'zone', 'modifier', 'state', 'duration', 'phase', 'cause',
        'name'];

    public function __construct(
        private TokenSpan $span,
        private InstructionVocabulary $vocabulary,
        private ImperativeReader $imperatives,
        private string $section,
    ) {
    }

    /** The container of the options that follow `$first` from `$at`, or `null` when no alternative opens there. */
    public function read(ReadImperative $first, int $at): ?ReadImperative
    {
        $node = $first->node;
        if (!$first->read || $node['verb'] === null || $node['predicate'] !== null || $node['actor'] !== null
            || !self::acts($node)) {
            return null;
        }
        $id = (string) $node['id'];
        $options = [$this->moved($first, $id)];
        while (($next = $this->separator($at)) !== null) {
            $option = $this->option($next, "{$id}.o" . \count($options) . '.i0', $options[0]->node);
            if ($option === null) {
                break;
            }
            $options[] = $option;
            $at = $this->span->skipSpace($option->end);
        }

        return \count($options) < 2 || !$this->closes($at) ? null : $this->container($node, $options);
    }

    /**
     * Whether the alternative ends at `$at`: the end of the clause, a punctuation, or a connector (`and`, `if`,
     * `then`). Text left after the last option (`Set this Character or up to 1 of your DON!! cards **as active**`)
     * says the options were not read as printed: nothing is formed.
     */
    private function closes(int $at): bool
    {
        $token = $this->span->tokens[$at] ?? null;
        if ($token === null || \in_array($token->kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true)) {
            return true;
        }
        foreach (self::CLOSING as $connector) {
            if ($this->vocabulary->match($connector, $this->span, $at) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $first
     * @param list<ReadImperative> $options
     */
    private function container(array $first, array $options): ReadImperative
    {
        $last = $options[\count($options) - 1];
        $node = InstructionNode::blank(
            (string) $first['id'],
            $this->span->between((int) $first['source']['start'], (int) $last->node['source']['end']),
            $first['link'],
            (bool) $first['optional'],
        );
        $node['choices'] = array_map(static fn (ReadImperative $option): array => [$option->node], $options);
        $anaphora = array_merge(...array_map(static fn (ReadImperative $option): array => $option->anaphora, $options));
        $node['resolved'] = $anaphora === [];

        return new ReadImperative(InstructionNode::ordered($node), $last->end, $anaphora, true, $options);
    }

    /** The first option, moved under `{container}.o0.i0`: no link, no `you may` — the container carries them. */
    private function moved(ReadImperative $first, string $id): ReadImperative
    {
        $to = "{$id}.o0.i0";
        $node = InstructionNode::rehomed($first->node, $id, $to);
        [$node['link'], $node['optional']] = [null, false];
        $anaphora = [];
        foreach ($first->anaphora as $selector => $kind) {
            $anaphora[$to . substr((string) $selector, \strlen($id))] = $kind;
        }

        return new ReadImperative(InstructionNode::ordered($node), $first->end, $anaphora, $first->read);
    }

    /**
     * The option at `$at`: an imperative in its base form, or the object of the first option's verb.
     *
     * @param array<string, mixed> $first
     */
    private function option(int $at, string $id, array $first): ?ReadImperative
    {
        $verb = $this->imperatives->verbAt($this->span, $at, $id, $this->section);
        if ($verb !== null) {
            $read = $verb[4] || $verb[5] ? null
                : $this->imperatives->read($this->span, $at, $id, $this->section, false, self::OR, $at);
        } else {
            $read = $this->imperatives->readElided($this->span, $at, $id, $this->section, (string) $first['verb'], self::OR);
            $read = $read !== null && $this->sameShape($read->node, $first) ? $read : null;
        }

        return $read !== null && $read->read && self::acts($read->node) ? $read : null;
    }

    /**
     * Whether an option acts on something — a target or an object zone. A verb read alone is not an action but the
     * start of another reading: `from your hand or trash` (two zones), `K.O. or rest up to 1 of …` (two verbs sharing
     * one object, which no option can hold alone).
     *
     * @param array<string, mixed> $node
     */
    private static function acts(array $node): bool
    {
        return $node['target'] !== null || $node['zone'] !== null;
    }

    /**
     * Whether an elided option prints its own quantity and reads the complements the first option read.
     *
     * @param array<string, mixed> $option
     * @param array<string, mixed> $first
     */
    private function sameShape(array $option, array $first): bool
    {
        $quantity = $option['target']['quantity'] ?? null;
        if (!\is_array($quantity) || $quantity['implicit'] === true || ($quantity['source'] ?? null) === null) {
            return false;
        }
        foreach (self::COMPLEMENTS as $field) {
            if (($option[$field] === null) !== ($first[$field] === null)) {
                return false;
            }
        }

        return ($option['grants'] === []) === ($first['grants'] === []);
    }

    /** The index after `or` (a comma before it allowed) at `$at`, or `null`. */
    private function separator(int $at): ?int
    {
        if (($this->span->tokens[$at] ?? null)?->kind === TokenKind::Comma) {
            $at = $this->span->skipSpace($at + 1);
        }
        $or = $this->vocabulary->match(self::OR, $this->span, $at);

        return $or === null ? null : $this->span->skipSpace($or[0]);
    }
}
