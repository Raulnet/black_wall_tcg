<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\BracketVerdict;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **The noun groups that select something** (one-piece E4/0.2) — `up to 1 of your opponent's rested Characters with a
 * cost of 4 or less`, `this Character`, `your Leader`, `2 cards`, `all of your {Navy} type Characters`.
 *
 * A selector, as the pattern reads it, is: a QUANTITY (`up to N`, `up to a total of N`, `all`, `all of`, `any number
 * of`, `each of`, `N`, `N or more`, `N or less`) and/or a DETERMINER or OWNER (`your`, `your opponent's`, `their`,
 * `the owner's`, `this`, `that`, `the`, `a`, `another`…) — one of the two at least —, then ADJECTIVES (`rested`,
 * `active`, a colour, `{T} type`, `<A> attribute`, a quoted text, a card name), then a CATEGORY (`Character`,
 * `Characters`, `Leader or Character cards`, `DON!! cards`, `Life cards`, `cards`, `opponent`, a card name…), then
 * FILTERS (`with a cost of N or less`, `with N power or more`, `with a type including "Q"`, `with a [Trigger]`,
 * `other than [NAME]`, `and a cost of N or less`…). A possessive `'s` is read with the group (`your Leader's`).
 * Two readings more: the pronouns `it` and `them`, selectors with no determiner (what a clause refers back to), and
 * `the rest` (the cards left after a look) — `rest` with any other determiner is the verb.
 *
 * Filed: the group entire, normalised, and each of its four parts in its own family. A category that is a `[…]` span
 * must be a card name: `a [Trigger]` is a keyword's renvoi, not a selector. Rejected: a quantity (`up to N`, `N of
 * your`, `all of`) met where no selector starts — its context, to be seen.
 */
final readonly class SelectorReader implements CensusReader
{
    private const QUANTITY = '(?:[Uu]p to (?:a total of )?\d+|[Aa]ll(?: of)?|[Aa]ny number of|[Ee]ach of'
        . '|\d+(?: or (?:more|less|fewer))?)';
    private const OWNER = "(?:[Yy]our opponent's|[Yy]our|[Tt]heir|the owner's|its owner's|[Tt]his|[Tt]hat|[Tt]hese"
        . '|[Tt]hose|[Tt]he|[Aa]n?|[Aa]nother|[Bb]oth|[Ee]ach)';
    private const ADJECTIVE = '(?:(?:rested|active|black|red|green|blue|purple|yellow|multicolored|face-up|face-down'
        . '|other|\{[^{}\n]*\}(?:(?:,|,? or|,? and) \{[^{}\n]*\})* type|(?:<[^<>\n]*>|＜[^＜＞\n]*＞) attribute'
        . '|"[^"\n]*"|\[[^\[\]\n]+\](?: or \[[^\[\]\n]+\])*) )';
    private const CATEGORY = '(?:Leader or Character cards?|Leader and Character cards?|Character or Stage cards?'
        . '|Leader or Stage cards?|Character or Event cards?|Event or Stage cards?|Character cards?|Characters'
        . '|Character|Leader cards?|Leaders?|Stage cards?|Stages?|Event cards?|Events?|DON!! cards?|Life cards?'
        . '|cards?|effects?|opponent|rest|[Ii]t|[Tt]hem|\[[^\[\]\n]+\](?: cards?)?)';
    private const FILTER = ' (?:with a (?:base )?cost of \d+(?: or (?:less|more)| to \d+)?'
        . '|with \d+(?: or (?:less|more))? (?:base )?power(?: or (?:less|more))?'
        . '|with a type including "[^"\n]*"|with (?:a|the) \{[^{}\n]*\} type|with an? \[[^\[\]\n]+\]'
        . '|other than \[[^\[\]\n]+\]|other than this (?:Character|card|Leader|Stage)'
        . '|and (?:a (?:base )?cost of \d+(?: or (?:less|more))?|\d+ (?:base )?power(?: or (?:less|more))?))';
    private const GROUP = "(?<![\\w'.])(?<quantity>" . self::QUANTITY . '(?: of)? )?(?<owner>' . self::OWNER
        . ' )?(?<adjectives>' . self::ADJECTIVE . '*)(?<category>' . self::CATEGORY . ")(?![\\w])(?:'s)?"
        . '(?<filters>(?:' . self::FILTER . ')*)';
    /** Read as a selector with no determiner: what a clause refers back to. */
    private const PRONOUNS = ['it', 'them', 'It', 'Them'];
    private const QUANTITY_WITNESS = "/(?<![\\w])(?:[Uu]p to \\d+|\\d+ of your|[Aa]ll of)(?![\\w])/u";
    private const FILTER_ONE = '/' . self::FILTER . '/u';

    public function __construct(private CensusBrackets $brackets)
    {
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        $starts = [];
        $offset = $line->bodyStart;
        while (preg_match('/' . self::GROUP . '/u', $line->prose, $match, \PREG_OFFSET_CAPTURE, $offset) === 1) {
            $start = $match[0][1];
            if (!$this->valid($match) || $line->inSpan($start)) {
                $offset = $start + 1;
                continue;
            }
            $this->file($line->card, $match, $tallies);
            $coverage->mark($start, \strlen($match[0][0]));
            $starts[$start] = $start + \strlen($match[0][0]);
            $offset = $start + \strlen($match[0][0]);
        }
        preg_match_all(self::QUANTITY_WITNESS, $line->prose, $found, \PREG_OFFSET_CAPTURE, $line->bodyStart);
        foreach ($found[0] as [, $at]) {
            if (!$line->inSpan($at) && !self::inside($starts, $at)) {
                $tallies->reject(
                    CensusFamily::Selectors,
                    CensusForm::context($line->prose, $at, 0, 7, $this->brackets),
                    $line->card,
                );
            }
        }
    }

    /**
     * The selector that starts exactly at this byte, its length — what the clause reader takes for a SUBJECT.
     */
    public function lengthAt(string $raw, int $offset): ?int
    {
        if (preg_match('/\G' . self::GROUP . '/u', $raw, $match, \PREG_OFFSET_CAPTURE, $offset) !== 1) {
            return null;
        }

        return $this->valid($match) ? \strlen($match[0][0]) : null;
    }

    /**
     * @param array<int|string, array{0: string, 1: int}> $match
     */
    private function valid(array $match): bool
    {
        $category = $match['category'][0];
        $determined = ($match['quantity'][0] ?? '') !== '' || ($match['owner'][0] ?? '') !== '';
        if (\in_array($category, self::PRONOUNS, true)) {
            return true;
        }
        if (!$determined || ($category === 'rest' && $match['owner'][0] !== 'the ')) {
            return false;
        }
        if (str_starts_with($category, '[')) {
            $span = (string) preg_replace('/ cards?$/', '', $category);

            return $this->brackets->classify($span)->class !== BracketVerdict::KEYWORD;
        }

        return true;
    }

    /**
     * @param array<int|string, array{0: string, 1: int}> $match
     */
    private function file(string $card, array $match, CensusTallies $tallies): void
    {
        $part = fn (string $name): string => CensusForm::normalize($match[$name][0] ?? '', $this->brackets);
        $tallies->file(CensusFamily::Selectors, $part('0'), $card);
        $tallies->file(CensusFamily::SelectorQuantities, $part('quantity') === '' ? '—' : $part('quantity'), $card);
        $tallies->file(CensusFamily::SelectorOwners, $part('owner') === '' ? '—' : $part('owner'), $card);
        $category = $part('category');
        $adjectives = $part('adjectives');
        $tallies->file(CensusFamily::SelectorCategories, $category, $card, $adjectives === '' ? '' : 'qualifiée');
        preg_match_all(self::FILTER_ONE, $match['filters'][0] ?? '', $filters);
        foreach ($filters[0] as $filter) {
            $tallies->file(CensusFamily::SelectorFilters, CensusForm::normalize($filter, $this->brackets), $card);
        }
        preg_match_all('/' . self::ADJECTIVE . '/u', $match['adjectives'][0] ?? '', $printed);
        foreach ($printed[0] as $adjective) {
            $tallies->file(
                CensusFamily::SelectorFilters,
                CensusForm::normalize($adjective, $this->brackets),
                $card,
                'adjectif',
            );
        }
    }

    /**
     * @param array<int, int> $spans start => end
     */
    private static function inside(array $spans, int $offset): bool
    {
        foreach ($spans as $start => $end) {
            if ($offset >= $start && $offset < $end) {
                return true;
            }
        }

        return false;
    }
}
