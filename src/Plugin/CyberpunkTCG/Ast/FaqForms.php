<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * **The forms the official FAQ fixes** (cyberpunk E2/2.6, ADR 0562: the FAQ is authoritative for the compiler). Each
 * is a FORM read on the compiled lines, never a card named; the entry of the FAQ that fixes it is cited here, in the
 * test that holds it and in `document/ast/README.md#faq`:
 *
 * - a `reveal` of a DESCRIBED card among the cards a `search` of the same paragraph looks at (`source`, the form of
 *   the 2.3) may be declined, even with a valid target: `modality: may`, and the `add` of « it » / « them » that
 *   follows takes `link: if_you_do` (Q250, Q283; 5.3.2.4) ; « bottom-deck the rest » after that `search` is done in a
 *   random order, `order: random` (Q250, Q283; 11.15.1);
 * - a count read by an instruction of a RESOLVED effect (triggered, activated, a Program's text) — `forEach`, an
 *   `equalTo` — is fixed when the instruction resolves: `countedAt: resolution` (Q41, Q86, Q90, Q130, Q131). Not on a
 *   persistent line, nor in `costChanges` (paid, never resolved). An instruction bounded by `while` is counted at
 *   resolution too: the FAQ does not say it, Raulnet decided it on Synapse Burnout (ADR 0574);
 * - a condition « all X are Y » is false when there is no X: `whenNone: false` (Q106);
 * - « The next time a friendly Unit … this turn » in a Program's text waits for a friendly Unit CHOSEN when the
 *   Program resolves: the event's actor takes `chosenAt: resolution` (Q42, Q237); so does « a rival Unit »: the FAQ
 *   does not say it, Raulnet decided it on Reboot Optics (ADR 0573);
 * - a condition that is not an event, inside a trigger an effect creates (`delayed`), is checked when that effect
 *   resolves, not when the created trigger plays: `checkedAt: resolution` (Q87). An event keeps `since: resolution`
 *   (ADR 0544): it can only happen later.
 */
final class FaqForms
{
    public const RESOLUTION = 'resolution';

    /** The genres whose instructions resolve (10.16, 10.18, 4.14). */
    private const RESOLVED = ['triggered', 'activated', 'program_effect', 'choice_options'];

    /** Whom « The next time a … Unit … this turn » waits for, chosen at resolution (Q42, Q237, ADR 0573). */
    private const CHOSEN = ['friendly', 'rival'];

    /**
     * @param list<array<string, mixed>> $lines the compiled lines of the card
     *
     * @return list<array<string, mixed>>
     */
    public static function apply(array $lines): array
    {
        foreach ($lines as $i => $line) {
            $resolved = \in_array($line['genre'] ?? null, self::RESOLVED, true);
            $program = ($line['genre'] ?? null) === 'program_effect';
            if (\is_array($line['ability'] ?? null)) {
                $ability = self::conditions($line['ability']);
                $ability['effects'] = self::effects($ability['effects'], $resolved, $program);
                $lines[$i]['ability'] = $ability;
            }
            if (\is_array($line['options'] ?? null)) {
                $lines[$i]['options'] = self::options($line['options'], $resolved, $program);
            }
        }

        return $lines;
    }

    /**
     * One list of nodes, in order: the searched cards, then each node and the lists it holds.
     *
     * @param array<mixed> $effects
     *
     * @return array<mixed>
     */
    private static function effects(array $effects, bool $resolved, bool $program): array
    {
        $searched = false;
        $revealed = false;
        foreach ($effects as $e => $node) {
            if (!\is_array($node)) {
                continue;
            }
            if (($node['kind'] ?? null) === 'instruction') {
                $node = self::searchedCards($node, $searched, $revealed);
                $searched = $searched || $node['verb'] === 'search';
                $revealed = isset($node['source']) && $node['verb'] === 'reveal';
                if ($resolved && self::counts($node)) {
                    $node = self::before($node, ['countedAt' => self::RESOLUTION]);
                }
            }
            if (($node['kind'] ?? null) === 'delayed') {
                $node = self::delayed($node, $resolved, $program);
            }
            if (\is_array($node['options'] ?? null)) {
                $node['options'] = self::options($node['options'], $resolved, $program);
            }
            $effects[$e] = $node;
        }

        return $effects;
    }

    /**
     * @param array<string, mixed> $node an instruction
     *
     * @return array<string, mixed>
     */
    private static function searchedCards(array $node, bool $searched, bool $revealed): array
    {
        $ref = $node['target']['ref'] ?? null;
        if ($node['verb'] === 'reveal' && isset($node['source']) && !isset($node['modality'])) {
            return self::before($node, ['modality' => 'may']);
        }
        if ($revealed && $node['verb'] === 'add' && \in_array($ref, ['it', 'them'], true) && !isset($node['link'])) {
            return self::before($node, ['link' => 'if_you_do']);
        }
        if ($searched && $node['verb'] === 'bottom_deck' && $ref === 'the_rest' && !isset($node['order'])) {
            return self::before($node, ['order' => 'random']);
        }

        return $node;
    }

    /** @param array<string, mixed> $node an instruction */
    private static function counts(array $node): bool
    {
        if (isset($node['countedAt'])) {
            return false;
        }
        foreach (['amount', 'power', 'costChange'] as $field) {
            if (isset($node[$field]['equalTo'])) {
                return true;
            }
        }

        return isset($node['forEach']);
    }

    /**
     * @param array<string, mixed> $node a trigger an effect creates
     *
     * @return array<string, mixed>
     */
    private static function delayed(array $node, bool $resolved, bool $program): array
    {
        $actor = $node['trigger']['event']['actor'] ?? null;
        if ($program && ($node['trigger']['timing'] ?? null) === 'next_time_this_turn' && \is_array($actor)
            && ($actor['quantifier'] ?? null) === 'a' && \in_array($actor['allegiance'] ?? null, self::CHOSEN, true)) {
            $node['trigger']['event']['actor'] = self::before($actor, ['chosenAt' => self::RESOLUTION]);
        }
        if (\is_array($node['condition'] ?? null)) {
            $node['condition'] = self::checkedAtResolution($node['condition']);
        }
        foreach ($node['effects'] as $e => $effect) {
            if (\is_array($effect['condition'] ?? null)) {
                $node['effects'][$e]['condition'] = self::checkedAtResolution($effect['condition']);
            }
        }
        $node['effects'] = self::effects($node['effects'], $resolved, $program);

        return $node;
    }

    /**
     * @param array<mixed> $options
     *
     * @return array<mixed>
     */
    private static function options(array $options, bool $resolved, bool $program): array
    {
        foreach ($options as $o => $option) {
            if (\is_array($option) && \is_array($option['effects'] ?? null)) {
                $options[$o]['effects'] = self::effects($option['effects'], $resolved, $program);
            }
        }

        return $options;
    }

    /**
     * @param array<string, mixed> $condition
     *
     * @return array<string, mixed>
     */
    private static function checkedAtResolution(array $condition): array
    {
        $event = ($condition['test'] ?? null) === 'event' || isset($condition['since']);
        if (($condition['kind'] ?? null) !== 'condition' || $event) {
            return $condition;
        }

        return self::before($condition, ['checkedAt' => self::RESOLUTION]);
    }

    /**
     * Every condition « all X are Y » of the ability, wherever it sits: false when there is no X (Q106).
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function conditions(array $node): array
    {
        if (($node['kind'] ?? null) === 'condition' && ($node['subject']['quantifier'] ?? null) === 'all'
            && !isset($node['whenNone'])) {
            $node = self::before($node, ['whenNone' => false]);
        }
        foreach ($node as $key => $child) {
            if (\is_array($child)) {
                $node[$key] = self::conditions($child);
            }
        }

        return $node;
    }

    /**
     * The fields added before `text`, which every node ends on when it has nothing after it.
     *
     * @param array<mixed> $node
     * @param array<string, mixed> $fields
     *
     * @return array<mixed>
     */
    private static function before(array $node, array $fields): array
    {
        if (!\array_key_exists('text', $node)) {
            return $node + $fields;
        }
        $text = $node['text'];
        $after = \array_slice($node, (int) array_search('text', array_keys($node), true) + 1, null, true);
        $head = array_diff_key($node, $after);
        unset($head['text']);

        return $head + $fields + ['text' => $text] + $after;
    }
}
