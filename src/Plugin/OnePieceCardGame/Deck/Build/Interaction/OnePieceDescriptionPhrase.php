<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;

/**
 * A complete description, as a composed key carries it, written in English for the screen — one-piece E8/3.1.
 *
 * The key of a description (ADR 0612) is its categories and its filters, each a token of
 * `OnePieceCardDescription::summary()` (`type:Elbaph`, `cost:or_less:2`, `!has_keyword:blocker`,
 * `any(name:X|type_including:Y)`). Read back, it gives the phrase a card prints: « {Elbaph} type card », « Character
 * with a cost of 3 or less », « <Wisdom> attribute Character without [Blocker] and with 6000 power or less ». Prefix
 * filters (name, multicolored, colour, attribute, type) come before the noun, the others after it; an alternative is
 * written in parentheses after the noun. A colour or an attribute is the corpus' French identifier, written with its
 * English name; a keyword with its English printed form. A token this class does not know is kept as it is, never
 * dropped.
 */
final readonly class OnePieceDescriptionPhrase
{
    private const array NOUNS = ['card' => 'card', 'character' => 'Character', 'character_card' => 'Character card',
        'leader' => 'Leader', 'leader_or_character' => 'Leader or Character', 'event' => 'Event', 'stage' => 'Stage',
        'stage_card' => 'Stage card'];
    private const array PREFIXES = ['name', 'multicolored', 'color', 'attribute', 'type'];
    private const array COMPARATORS = ['or_less' => ' or less', 'or_more' => ' or more', 'equal' => ''];

    public function __construct(private OnePieceKeywordDictionary $keywords)
    {
    }

    /**
     * `character_card|cost:or_less:2&type:Impel Down` → « {Impel Down} type Character card with a cost of 2 or less ».
     */
    public function description(string $description): string
    {
        [$categories, $filters] = array_pad(explode('|', $description, 2), 2, '');
        $prefixes = [];
        $suffixes = [];
        $named = false;
        foreach (array_filter(explode('&', $filters), static fn (string $t): bool => '' !== $t) as $token) {
            $filter = self::parse($token);
            $named = $named || 'name' === $filter['id'];
            if (\in_array($filter['id'], self::PREFIXES, true) && !$filter['negated']) {
                $prefixes[] = $this->filter($filter);
            } else {
                $suffixes[] = $this->filter($filter);
            }
        }
        $nouns = array_map(
            static fn (string $c): string => self::NOUNS[$c] ?? $c,
            array_values(array_filter(explode(',', $categories), static fn (string $c): bool => '' !== $c)),
        );
        $noun = [] !== $nouns ? implode(' or ', $nouns) : ($named ? '' : 'card');

        return self::join([...$prefixes, $noun, self::suffixes($suffixes)]);
    }

    /** One filter token alone — `type:Blackbeard Pirates` → « {Blackbeard Pirates} type », `multicolored`. */
    public function token(string $token): string
    {
        return $this->filter(self::parse($token));
    }

    /** @param array{id: string, negated: bool, comparator: ?string, value: string} $filter */
    private function filter(array $filter): string
    {
        if ('any' === $filter['id']) {
            return '(' . implode(' or ', array_map(
                fn (string $o): string => preg_replace('/^with /', '', $this->filter(self::parse($o))) ?? $o,
                self::options($filter['value']),
            )) . ')';
        }
        $text = $this->positive($filter);
        if (!$filter['negated']) {
            return $text;
        }

        return str_starts_with($text, 'with ') ? 'without ' . substr($text, 5) : 'not ' . $text;
    }

    /** @param array{id: string, negated: bool, comparator: ?string, value: string} $filter */
    private function positive(array $filter): string
    {
        $values = explode('|', $filter['value']);
        $comparator = self::COMPARATORS[$filter['comparator'] ?? 'equal'] ?? '';
        $bound = $filter['value'] . $comparator;

        return match ($filter['id']) {
            'name' => implode(' or ', array_map(static fn (string $v): string => '[' . $v . ']', $values)),
            'name_including' => 'with "' . $filter['value'] . '" in its name',
            'type' => implode(' or ', array_map(static fn (string $v): string => '{' . $v . '}', $values)) . ' type',
            'type_including' => 'with a type including "' . $filter['value'] . '"',
            'attribute' => implode(' or ', array_map(static fn (string $v): string => '<'
                . (OnePieceAttribute::tryFrom($v)->name ?? $v) . '>', $values)) . ' attribute',
            'color' => implode(' or ', array_map(
                static fn (string $v): string => strtolower(OnePieceColor::tryFrom($v)->name ?? $v),
                $values,
            )),
            'multicolored' => 'multicolored',
            'has_keyword' => 'with ' . implode(' or ', array_map(
                fn (string $v): string => $this->keywords->printedIn($v, OnePieceCardLanguage::English),
                $values,
            )),
            'cost' => 'with a cost of ' . $bound,
            'base_cost' => 'with a base cost of ' . $bound,
            'power' => 'with ' . $filter['value'] . ' power' . $comparator,
            'base_power' => 'with ' . $filter['value'] . ' base power' . $comparator,
            'other_than' => 'other than ' . ('' === $filter['value'] ? 'this card' : '[' . $filter['value'] . ']'),
            'has_counter' => 'with a Counter',
            default => '(' . $filter['id'] . ('' === $filter['value'] ? '' : ': ' . $filter['value']) . ')',
        };
    }

    /**
     * @return array{id: string, negated: bool, comparator: ?string, value: string}
     */
    private static function parse(string $token): array
    {
        $negated = str_starts_with($token, '!');
        $token = $negated ? substr($token, 1) : $token;
        if (str_starts_with($token, 'any(') && str_ends_with($token, ')')) {
            return ['id' => 'any', 'negated' => $negated, 'comparator' => null, 'value' => substr($token, 4, -1)];
        }
        [$id, $rest] = array_pad(explode(':', $token, 2), 2, '');
        $comparator = null;
        foreach (array_keys(self::COMPARATORS) as $candidate) {
            if (str_starts_with($rest, $candidate . ':')) {
                $comparator = $candidate;
                $rest = substr($rest, \strlen($candidate) + 1);
            }
        }

        return ['id' => $id, 'negated' => $negated, 'comparator' => $comparator, 'value' => $rest];
    }

    /**
     * The options of an alternative: `name:X|type_including:Y`; a piece that does not start a filter is one more text
     * of the previous option (`name:King|Queen`).
     *
     * @return list<string>
     */
    private static function options(string $inner): array
    {
        $options = [];
        foreach (explode('|', $inner) as $piece) {
            if ([] !== $options && 1 !== preg_match('/^!?[a-z_]+(:|$)/', $piece)) {
                $options[\count($options) - 1] .= '|' . $piece;
                continue;
            }
            $options[] = $piece;
        }

        return $options;
    }

    /**
     * The suffixes, two « with » in a row joined: « with [Trigger] and 6000 power or less ».
     *
     * @param list<string> $suffixes
     */
    private static function suffixes(array $suffixes): string
    {
        $out = [];
        foreach ($suffixes as $suffix) {
            $last = \count($out) - 1;
            if ($last >= 0 && str_starts_with($suffix, 'with ') && str_starts_with($out[$last], 'with ')) {
                $out[$last] .= ' and ' . substr($suffix, 5);
                continue;
            }
            $out[] = $suffix;
        }

        return implode(' ', $out);
    }

    /** @param list<string> $parts */
    private static function join(array $parts): string
    {
        return trim(implode(' ', array_filter($parts, static fn (string $p): bool => '' !== $p)));
    }
}
