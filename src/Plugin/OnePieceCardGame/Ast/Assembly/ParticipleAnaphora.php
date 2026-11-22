<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\OnePieceAstIntegrity;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;

/**
 * **The anaphora by participle, taken up** (one-piece E4/2.3.2, ⚖️ E4-14, `document/ast/assembler.md#anaphores`):
 * « the revealed card », « The selected Character », « the returned Character ». The selector parser reads the group
 * (`definite`, its category) and leaves the participle's verb on the node ({@see ParsedSelector::PARTICIPLE}); only
 * the effect knows its instructions, so the referent is found here.
 *
 * **The rule**: the participle takes up the target (then the recipient) of the LATEST instruction printed before it
 * whose verb is the participle's — a cost's included, the cost being paid first (8.3.1) — followed to its own
 * referent when that target is itself an anaphora. A participle that prints its DESTINATION (« for every 3 cards
 * placed at the bottom of your deck », E4/5.1.10) takes up only an instruction of that verb to that same zone. A player is never a referent. A PLURAL participle that more than
 * one target of that verb precedes (`select your opponent's rested Leader and up to 1 Character card. The selected
 * cards …`, OP07-059) takes them all up: `refersToAll` (schema 1.9, ADR 0268), `refersTo` staying null
 * ({@see self::latestRun()}). No such instruction: the group is NOT resolved — `resolved: false`, the participle in `_unparsed`, and every node holding it unresolved
 * too: a group read « the card » would be a reading resolved and false. Last, an anaphora that took up the
 * participle's node
 * (`… place the revealed card at the bottom …, then …`) is followed to the participle's own referent. The targets of
 * the options of an ALTERNATIVE (E4/2.4.2) are referents inside it, never one by one after it: « Select your Leader or
 * 1 of your … Characters. Change the attack target to the selected card » designates whichever was selected — the
 * alternative itself (schema 1.5, E4/3.1.1), when every option is an instruction of the participle's verb with a card
 * target; otherwise nothing names it, and the participle is not resolved.
 */
final class ParticipleAnaphora
{
    private const PLAYERS = ['self_player', 'opponent_player'];
    /** The verb of « selected » (`instructions:choose`). */
    private const CHOOSE = 'choose';
    /**
     * Not a verb: the mark of a predicate's target the player selects (« Up to 1 of your … Characters gains … »),
     * which only « the selected … » takes up when no instruction selects (E4/5.1.27).
     */
    private const SELECTED = '_selected';
    /** The quantities by which a player selects cards (4.8): a number of them, not all. */
    private const SELECTING = ['up_to_n', 'exactly_n'];

    /**
     * @var list<array{verb: string, referent: ?string, to: mixed}> a `null` referent: an option of an alternative
     *      (E4/2.4.2); `to`, the zone the instruction moved its target to (E4/5.1.10)
     */
    private array $candidates = [];

    /** @var array<string, string> a participle node's id => the referent it took up */
    private array $taken = [];

    /**
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $effect): array
    {
        $resolver = new self();
        [$effect] = $resolver->walk($effect);

        return $resolver->taken === [] ? $effect : $resolver->follow($effect);
    }

    /**
     * Resolves every participle of a node, in printed order; an instruction's own selectors enter the candidates once
     * everything it holds has been read. Returns the node and whether a participle under it was left unresolved.
     *
     * @param array<mixed> $node
     *
     * @return array{array<mixed>, bool}
     */
    private function walk(array $node): array
    {
        $failed = false;
        $before = \count($this->candidates);
        if (isset($node[ParsedSelector::PARTICIPLE])) {
            [$node, $failed] = $this->take($node);
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed') {
                [$node[$key], $below] = $this->walk($value);
                $failed = $failed || $below;
            }
        }
        if ($failed && \array_key_exists('resolved', $node)) {
            $node['resolved'] = false;
        }
        if (self::isAlternative($node)) {
            // What an option of an alternative read is one option's (E4/2.4.2): a participle after it designates
            // whichever option was applied — the alternative itself when its options share a verb (schema 1.5).
            $verb = self::sharedVerb($node);
            for ($index = $before; $index < \count($this->candidates); ++$index) {
                $this->candidates[$index]['referent'] = null;
            }
            if ($verb !== null) {
                $this->candidates = \array_slice($this->candidates, 0, $before);
                $this->candidates[] = ['verb' => $verb, 'referent' => (string) $node['id'], 'to' => null];
            }
        }
        if (\array_key_exists('verb', $node) && \array_key_exists('target', $node) && \is_string($node['verb'])) {
            foreach (['target', 'recipient'] as $field) {
                $this->enter($node[$field] ?? null, $node['verb'], $node['to'] ?? null);
            }
        } elseif (\array_key_exists('verb', $node) && \is_string($node['predicate'] ?? null)
            && self::isSelection($node['target'] ?? null)) {
            // « Up to 1 of your … Characters gains … » (E4/5.1.27): the player selects that Character, with no verb.
            $this->enter($node['target'], self::SELECTED, null);
        }

        return [$node, $failed];
    }

    /**
     * @param array<mixed> $node
     *
     * @return array{array<mixed>, bool}
     */
    private function take(array $node): array
    {
        $participle = $node[ParsedSelector::PARTICIPLE];
        unset($node[ParsedSelector::PARTICIPLE]);
        $matching = [];
        foreach ($this->candidates as $index => $candidate) {
            if ($candidate['verb'] === $participle['verb']
                && (!isset($participle['to']) || self::sameZone($candidate['to'], $participle['to']))) {
                $matching[$index] = $candidate['referent'];
            }
        }
        if ($matching === [] && $participle['verb'] === self::CHOOSE && $participle['plural'] !== true) {
            // No instruction selects: « the selected Character » takes up the ONE card a predicate's target let the
            // player select (E4/5.1.27).
            $selected = array_filter($this->candidates, static fn (array $c): bool => $c['verb'] === self::SELECTED);
            $matching = \count($selected) === 1 ? array_map(static fn (array $c): ?string => $c['referent'], $selected)
                : [];
        }
        $referents = array_reverse($matching);
        $referent = $referents[0] ?? null;
        if ($referent !== null && ($participle['plural'] !== true || \count(array_unique($referents)) === 1)) {
            $node['refersTo'] = $referent;
            $this->taken[(string) $node['id']] = $referent;

            return [$node, false];
        }
        $all = $participle['plural'] === true ? $this->latestRun($matching) : [];
        if (\count($all) >= 2) {
            // « select your opponent's rested Leader and up to 1 Character card. The selected cards … » (schema 1.9).
            $node['refersToAll'] = $all;

            return [$node, false];
        }
        $node['resolved'] = false;
        $ordered = [];
        foreach ($node as $key => $value) {
            if ($key === '_unparsed') {
                continue;
            }
            $ordered[$key] = $value;
            if ($key === 'resolved') {
                $ordered['_unparsed'] = [$participle['source'], ...($node['_unparsed'] ?? [])];
            }
        }

        return [$ordered, true];
    }

    /**
     * **The selections a PLURAL participle takes up together** (schema 1.9, `Selector.refersToAll`, ADR 0268): the
     * latest run of candidates of the participle's verb that no other candidate interrupts — « select your opponent's
     * rested Leader **and** up to 1 Character card. The selected cards … », « Select your Leader and 1 Character. Swap
     * … the selected cards » — in printed order. An option of an alternative (a `null` referent) ends the run: a
     * participle never takes one up alone.
     *
     * @param array<int, ?string> $matching candidate index => referent, of the participle's verb
     *
     * @return list<string>
     */
    private function latestRun(array $matching): array
    {
        $run = [];
        for ($index = \count($this->candidates) - 1; $index >= 0; --$index) {
            if (!\array_key_exists($index, $matching)) {
                if ($run !== []) {
                    break;
                }
                continue;
            }
            if ($matching[$index] === null) {
                return [];
            }
            array_unshift($run, $matching[$index]);
        }

        return array_values(array_unique($run));
    }

    /** @param array<mixed> $node */
    private static function isAlternative(array $node): bool
    {
        return \array_key_exists('verb', $node) && $node['verb'] === null && ($node['predicate'] ?? null) === null
            && ($node['choices'] ?? []) !== [];
    }

    /**
     * The verb every option of an alternative opens on, when each has a card target (`OnePieceAstIntegrity`); `null`
     * otherwise.
     *
     * @param array<mixed> $node
     */
    private static function sharedVerb(array $node): ?string
    {
        $verbs = [];
        foreach ((array) $node['choices'] as $option) {
            $first = \is_array($option) ? ($option[0] ?? null) : null;
            $categories = (array) ($first['target']['categories'] ?? []);
            if (!\is_array($first) || array_intersect($categories, self::PLAYERS) !== []) {
                return null;
            }
            $verbs[] = $first['verb'] ?? null;
        }
        $verbs = array_unique($verbs);

        return \count($verbs) === 1 && \is_string($verbs[0]) && OnePieceAstIntegrity::isAlternative($node)
            ? $verbs[0] : null;
    }

    /**
     * Whether the zone an instruction moved its target to is the one a participle prints after it (« placed at the
     * bottom of your deck »): the same zone, owner and position — the order, which the participle never prints, aside.
     */
    private static function sameZone(mixed $moved, mixed $printed): bool
    {
        if (!\is_array($moved) || !\is_array($printed)) {
            return false;
        }
        foreach (['zone', 'owner', 'position'] as $key) {
            if (($moved[$key] ?? null) !== ($printed[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /** Whether a target is cards a player selects: a quantity of them (not all), neither the card itself nor a player. */
    private static function isSelection(mixed $target): bool
    {
        return \is_array($target) && \in_array($target['quantity']['quantity'] ?? null, self::SELECTING, true)
            && ($target['owner'] ?? null) !== 'this' && !isset($target['refersTo'])
            && array_intersect((array) ($target['categories'] ?? []), self::PLAYERS) === [];
    }

    private function enter(mixed $selector, string $verb, mixed $to): void
    {
        if (!\is_array($selector) || !\is_string($selector['id'] ?? null)
            || array_intersect((array) ($selector['categories'] ?? []), self::PLAYERS) !== []) {
            return;
        }
        $referent = \is_string($selector['refersTo'] ?? null) ? $selector['refersTo'] : $selector['id'];
        $this->candidates[] = ['verb' => $verb, 'referent' => $referent, 'to' => $to];
    }

    /**
     * An anaphora whose `refersTo` names a participle's node now names what that node took up.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private function follow(array $node): array
    {
        if (\is_string($node['refersTo'] ?? null) && isset($this->taken[$node['refersTo']])) {
            $node['refersTo'] = $this->taken[$node['refersTo']];
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed') {
                $node[$key] = $this->follow($value);
            }
        }

        return $node;
    }
}
