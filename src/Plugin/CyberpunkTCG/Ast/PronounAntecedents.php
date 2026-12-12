<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * **What a pronoun designates** (cyberpunk E2/2.8, ADR 0603): « it », « its », « that X », « them », « they »,
 * « their » carry their `antecedent`, read on the compiled line as a FORM, never on a card named. A line is a paragraph, so an
 * effect (10.1.2): a pronoun is resolved inside its line, against the noun phrases that precede it in reading order —
 * a trigger's event, then the conditions printed before their effect (« If that Unit … , draw 1 »), then each
 * instruction's actor, target, source and object, in the order the text prints them.
 *
 * The antecedent is the CLOSEST preceding phrase that fits the pronoun:
 *
 * - the same number — « it », « its », « that X » a single card or Gig, « them », « they », « their » several, or a
 *   player (« they instead choose »: a Rival);
 * - a type compatible with what the sentence reads of the pronoun: its own types (« that Unit »), the object of its
 *   `is` / `becomes` condition (« it's a d20 » is a Gig, « it's equipped » a Unit or a Legend, 4.10), the property
 *   read of it (`value` a Gig, 6.3; `power` a Unit or a Legend; `cost` a card), the thing it possesses (« its equipped
 *   Gears » a Unit or a Legend, « their hand » a player);
 * - a card or a Gig, never a result, an Eddie or an effect — the objects of the game (3.1, 6.1); never « you » (a
 *   third-person pronoun does not designate the second person); never a phrase that holds the pronoun.
 *
 * « Trash N » (11.10.2) designates the N cards it puts in the trash (« Trash the top card of your deck. If it's a
 * Program »). A pronoun that resolves to a pronoun takes that one's antecedent. A pronoun that no phrase fits keeps no
 * antecedent: nothing is guessed. The antecedent's `at` is its path in the ability, or in the option of a `//` line
 * that holds it (`options.N…`): an option is copied into each choice that offers it, and both copies say the same.
 */
final class PronounAntecedents
{
    /**
     * The pronouns resolved, and what each designates: `one` card or Gig, several `cards` or Gigs, or several or a
     * `player` (« they instead choose », « their hand »).
     */
    private const PRONOUNS = ['it' => 'one', 'its' => 'one', 'that' => 'one', 'them' => 'cards', 'they' => 'player',
        'their' => 'player'];

    /** The verbs whose target is a Gig: rolled in (8.6.5), rerolled (ADR 0522), stolen (9.20), changed (6.4 to 6.7). */
    private const GIG_VERBS = ['roll_in', 'roll', 'reroll', 'steal', 'increase', 'decrease', 'adjust', 'swap', 'set'];

    private const CARD_TYPES = ['unit', 'legend', 'gear', 'program', 'card'];

    /** The fields of a node, in the order the text reads them; the others follow in their own order. */
    private const ORDER = ['triggers', 'condition', 'bound', 'trigger', 'event', 'chooser', 'actor', 'subject', 'left',
        'source', 'target', 'object', 'right', 'than', 'forEach', 'amount', 'power', 'costChange', 'filters',
        'reference', 'of', 'equalTo', 'conditions', 'effects', 'options', 'costChanges'];

    /** The fields that hold a noun phrase a pronoun can designate. */
    private const ROLES = ['actor', 'target', 'subject', 'object', 'source', 'chooser', 'of', 'forEach'];

    /** The identity of an antecedent, copied from the phrase it is. */
    private const IDENTITY = ['designates', 'quantifier', 'count', 'allegiance', 'owner', 'players', 'types'];

    /** @var list<array<string, mixed>> the antecedents read so far, the closest last */
    private array $mentions = [];

    /**
     * @param list<array<string, mixed>> $lines the compiled lines of the card
     *
     * @return list<array<string, mixed>>
     */
    public static function resolve(array $lines): array
    {
        foreach ($lines as $i => $line) {
            if (\is_array($line['ability'] ?? null)) {
                $lines[$i]['ability'] = (new self())->node($line['ability'], '', [], [], null);
            }
        }

        return $lines;
    }

    /**
     * @param array<mixed> $node
     * @param list<string> $verbs the verbs of the instruction or event that holds the node
     * @param list<string> $hint  the types the sentence reads of the node, when it is a pronoun
     *
     * @return array<mixed>
     */
    private function node(array $node, string $at, array $verbs, array $hint, ?string $role): array
    {
        $verbs = match ($node['kind'] ?? null) {
            'instruction' => [$node['verb']],
            'event' => $node['verbs'],
            default => $verbs,
        };
        $pronoun = \is_string($node['ref'] ?? null) && isset(self::PRONOUNS[$node['ref']]);
        if (($pronoun || self::definite($node)) && !isset($node['antecedent'])) {
            $node = $this->antecedent($node, $hint);
        }
        $keys = array_keys($node);
        $ordered = [...array_intersect(self::ORDER, $keys), ...array_diff($keys, self::ORDER)];
        foreach ($ordered as $key) {
            if (\is_array($node[$key]) && 'antecedent' !== $key) {
                $node[$key] = $this->child($node, (string) $key, self::path($at, (string) $key), $verbs);
            }
        }
        $phrase = null !== $role && \in_array($role, self::ROLES, true);
        $mention = $phrase ? self::mention($node, $at, (string) $role, $verbs) : null;
        if (null !== $mention) {
            $this->mentions[] = $mention;
        }
        if ('instruction' === ($node['kind'] ?? null) && 'trash' === $node['verb'] && !isset($node['target'])
            && \is_int($node['amount']['value'] ?? null)) {
            $this->mentions[] = ['at' => $at, 'role' => 'amount', 'verbs' => ['trash'], 'quantifier' => 'the',
                'count' => $node['amount']['value'], 'types' => ['card'], 'text' => $node['text']];
        }

        return $node;
    }

    /**
     * @param array<mixed> $parent
     * @param list<string> $verbs
     *
     * @return array<mixed>
     */
    private function child(array $parent, string $key, string $at, array $verbs): array
    {
        $child = $parent[$key];
        if (!array_is_list($child)) {
            $predicate = 'object' === $key && \in_array($parent['test'] ?? null, ['is', 'becomes'], true);

            return $this->node($child, $at, $verbs, self::hint($parent, $key), $predicate ? null : $key);
        }
        $before = $this->mentions;
        foreach ($child as $i => $item) {
            if ('options' === $key) {
                $this->mentions = $before;
            }
            if (\is_array($item)) {
                // An option of a `//` line is copied into each choice that offers it: its path starts at the option.
                $child[$i] = $this->node($item, ('options' === $key ? $key : $at).'.'.$i, $verbs, [], $key);
            }
        }
        if ('options' === $key) {
            $this->mentions = $before;
        }

        return $child;
    }

    /**
     * @param array<mixed> $node a pronoun
     * @param list<string> $hint
     *
     * @return array<mixed>
     */
    private function antecedent(array $node, array $hint): array
    {
        $ref = $node['ref'] ?? 'that'; // a definite description reads as « that X »
        $number = self::PRONOUNS[$ref];
        $possessive = \in_array($ref, ['its', 'their'], true);
        $wanted = $possessive ? self::possessor($node) ?? $hint : $node['types'] ?? $hint;
        if (isset($node['players'])) {
            $wanted = ['player'];
        }
        foreach (array_reverse($this->mentions) as $mention) {
            // « that » sets its phrase apart from « this »: it never designates the card that prints it.
            $demonstrative = 'that' === $ref && 'this' === ($mention['ref'] ?? null);
            if (!$demonstrative && self::fits($mention, $number, $wanted)) {
                return FaqForms::before($node, ['antecedent' => $mention]);
            }
        }

        return $node;
    }

    /**
     * <a id="la-description-definie"></a>
     * A **definite description** (cyberpunk E8/2.23.5): « the Gig » — `quantifier: the`, one type of card or a Gig,
     * nothing else read of it (no count, zone, position, participle or filter) — names a piece its line has already
     * named, as « that Gig » would (« When this Unit steals a Gig, ready … with power equal to the Gig's value »). It
     * is resolved like that pronoun; none fits, it keeps no antecedent. « the card » is not one: ADR 0545 reads it
     * after a discard only, as « the discarded card », and leaves it as printed elsewhere; « the result » is no piece.
     *
     * @param array<mixed> $node
     */
    private static function definite(array $node): bool
    {
        $types = $node['types'] ?? null;

        return 'the' === ($node['quantifier'] ?? null) && !isset($node['ref'])
            && \is_array($types) && 1 === \count($types)
            && \in_array($types[0], ['unit', 'legend', 'gear', 'program', 'gig'], true)
            && [] === array_diff(array_keys($node), ['quantifier', 'types', 'text']);
    }

    /**
     * @param array<string, mixed> $mention
     * @param list<string>         $wanted
     */
    private static function fits(array $mention, string $number, array $wanted): bool
    {
        $players = isset($mention['players']);
        if ($players && 'player' !== $number && $wanted !== ['player']) {
            return false;
        }
        $types = self::expand($mention['types'] ?? []);
        if ($wanted === ['player']) {
            return $players;
        }
        if (!$players && [] === array_intersect($types, [...self::CARD_TYPES, 'gig'])) {
            return false;
        }
        if ([] !== $wanted && [] === array_intersect($types, self::expand($wanted))) {
            return false;
        }

        return 'one' === $number ? !self::plural($mention) : $players || self::plural($mention);
    }

    /** @param array<string, mixed> $mention */
    private static function plural(array $mention): bool
    {
        $count = \is_int($mention['count'] ?? null) ? $mention['count'] : null;
        if (null !== $count || \in_array($mention['quantifier'] ?? null, ['up_to', 'at_least'], true)) {
            return ($count ?? 2) > 1;
        }
        if (\in_array($mention['quantifier'] ?? null, ['each', 'all', 'any_number'], true)) {
            return true;
        }

        return !isset($mention['quantifier'])
            && preg_match('/\b(units|legends|gears|programs|cards|gigs)\b/i', (string) $mention['text']) === 1;
    }

    /**
     * The antecedent a phrase offers: itself, or the antecedent of the pronoun it is (« its equipped Gears » is
     * itself: the Gears, not their bearer). Null for a pronoun no phrase fits, and for what is not a phrase.
     *
     * @param array<mixed> $node
     * @param list<string> $verbs
     *
     * @return array<string, mixed>|null
     */
    private static function mention(array $node, string $at, string $role, array $verbs): ?array
    {
        if (!\is_string($node['text'] ?? null)) {
            return null;
        }
        $ref = \is_string($node['ref'] ?? null) ? $node['ref'] : null;
        if (null !== $ref && !\in_array($ref, ['this', 'its', 'their'], true)) {
            return \is_array($node['antecedent'] ?? null) ? $node['antecedent'] : null;
        }
        if (null === $ref && \is_array($node['antecedent'] ?? null)) { // a definite description: what it names
            return $node['antecedent'];
        }
        $mention = ['at' => $at, 'role' => $role] + ([] === $verbs ? [] : ['verbs' => $verbs]);
        if ('this' === ($node['ref'] ?? null)) {
            $mention['ref'] = 'this';
        }
        foreach (self::IDENTITY as $field) {
            if (isset($node[$field])) {
                $mention[$field] = $node[$field];
            }
        }

        return $mention + ['text' => $node['text']];
    }

    /**
     * What the sentence reads of a child: the object of an `is` / `becomes` condition for its subject, the property
     * read for its `of`.
     *
     * @param array<mixed> $parent
     *
     * @return list<string>
     */
    private static function hint(array $parent, string $key): array
    {
        if ('subject' === $key && \in_array($parent['test'] ?? null, ['is', 'becomes'], true)
            && \is_array($parent['object'] ?? null)) {
            return self::readAs($parent['object']);
        }
        if ('target' === $key && 'instruction' === ($parent['kind'] ?? null)) {
            return \in_array($parent['verb'], self::GIG_VERBS, true) ? ['gig'] : ['card'];
        }
        if ('of' === $key) {
            return match ($parent['property'] ?? null) {
                'value' => ['gig'],
                'power' => ['unit', 'legend'],
                'cost' => ['card'],
                'street_cred' => ['player'],
                default => [],
            };
        }

        return [];
    }

    /**
     * @param array<mixed> $object
     *
     * @return list<string>
     */
    private static function readAs(array $object): array
    {
        $types = \is_array($object['types'] ?? null) ? $object['types'] : [];
        $states = \is_array($object['states'] ?? null) ? $object['states'] : [];

        return match (true) {
            [] !== array_intersect($types, [...self::CARD_TYPES, 'gig']) => array_values($types),
            [] !== $types || isset($object['tags']) => ['card'],
            isset($object['dice']) => ['gig'],
            [] !== array_intersect($states, ['equipped', 'unequipped']) => ['unit', 'legend'],
            default => [],
        };
    }

    /**
     * Who possesses what « its » / « their » qualifies: a zone or a Gig area is a player's, a Gear is borne by a Unit
     * or a Legend (4.10). Null when the possessed thing says nothing of its possessor.
     *
     * @param array<mixed> $node
     *
     * @return list<string>|null
     */
    private static function possessor(array $node): ?array
    {
        $types = \is_array($node['types'] ?? null) ? $node['types'] : [];

        return match (true) {
            isset($node['zone']) => ['player'],
            \in_array('gear', $types, true) || isset($node['name']) => ['unit', 'legend'],
            default => null,
        };
    }

    /**
     * @param array<mixed> $types
     *
     * @return list<string>
     */
    private static function expand(array $types): array
    {
        $types = array_values(array_filter($types, 'is_string'));

        return \in_array('card', $types, true) ? array_values(array_unique([...$types, ...self::CARD_TYPES])) : $types;
    }

    private static function path(string $at, string $key): string
    {
        return '' === $at ? $key : $at.'.'.$key;
    }
}
