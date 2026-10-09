<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Lexing;

/**
 * Stage 2 of the CardAst generation pipeline, consuming AbilityGrouper's Content
 * segments: rules.text -> [AbilitySegment] -> [AbilityGroup] -> [LexicalToken] -> ...
 *
 * Two-phase design, deliberately avoiding a single-pass character scanner with
 * manual byte/char offset tracking (a common source of subtle bugs with
 * multi-byte text in PHP):
 *
 *   1. Split the whole text into an ORDERED array of raw lexemes in one pass -
 *      symbols, numbers, punctuation, or single words - using one regex.
 *   2. Walk that array left to right. Symbols/numbers/punctuation are already
 *      atomic. For a word, try the longest possible run of consecutive words
 *      (maximal munch) against LexiconIndex before falling back to a single
 *      unmatched Word token.
 *
 * Validated in Python against real corpus content lines before this transcription
 * (see lexer_validation_against_corpus.py). That pass surfaced several missing
 * Lexicon.json entries, all since fixed:
 *
 *   - Mechanical gaps (an id that already existed in EffectDictionary/
 *     EventDictionary but had no Lexicon alias yet): add, counter, ready,
 *     exhaust, buff, conquer, hold. Note that EventDictionary.json was itself
 *     overwritten by EffectDictionary's contents at some point after this pass
 *     and restored on 2026-08-02; the ids named here were real then and are
 *     real again now, but the enum of `$defs.EventId` in CardAst.schema.json is
 *     what actually gates generation - see TriggerVerbMap's docblock.
 *   - "friendly" (17% of cards) added as an alias of the PLAYER "you" entry,
 *     symmetric to how "enemy" already aliases "opponent".
 *   - A new DETERMINER type for basic quantifiers absent until now: a/an, the,
 *     each, all, any, another, other. Note: "another"/"other" are not yet in
 *     CardAst.schema.json's TargetNode.determiner enum - they likely map to a
 *     filter-exclusion property instead; left as an open schema reconciliation,
 *     not resolved here.
 *   - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b
 *     name explicitly: give, become, have, lose. "is"/"are" were deliberately
 *     NOT added - too generic in ordinary English to be a useful lexical-level
 *     signal; recognizing a genuine "X is/are Y" modifier clause is left to the
 *     GrammarMatcher's sentence-level pattern matching.
 *   - A new STAT type for might/xp. "hand_size" (already in ValueNode.stat) was
 *     deliberately NOT added - zero occurrences of "hand size" or equivalent
 *     phrasing anywhere in the 952-card corpus to justify it.
 *
 * Net effect measured on the corpus: unmatched Word tokens dropped from 7757 to
 * 5363 (-31%); the residual is now overwhelmingly ordinary English glue words
 * (to, me, it, your, may, of, here...), which is the expected, correct fallback,
 * not a remaining gap.
 *
 * As with the prior two stages, PHP is not available in the environment this was
 * authored in; the algorithm was proven in Python against the full 952-card
 * corpus and transcribed carefully, not independently executed in PHP.
 */
final class Lexer
{
    // The number alternative accepts a TRAILING '+' ("7+ units", "8+ runes" -
    // an at-least count) as part of the same lexeme: '+' appears in no other
    // alternative, so a bare "+2 Might" prefix sign stays dropped exactly as
    // before, while "7+" used to silently lex as plain "7", losing the
    // at-least meaning before any parser could see it (The Grand Plaza,
    // ogs-004-024, ogs-023-024 - the only three cards with N+ in real rules
    // text; every other N+ sits in stripped reminder text).
    //
    // The EN DASH ('–', U+2013) is a lexeme since task-211: High Note (rad-048-167) prints its debuff
    // "–[M]" with the typographic MINUS, and the pattern used to skip it - the sign vanished before
    // any token existed, so a decrease could only ever read as an increase. It is the only en dash in
    // the corpus (measured: one occurrence), and it lexes as the ASCII '-' punctuation token the
    // grant parser already reads as a sign (`ModifierGrantParser::stripPunctuationKeepSigns()`).
    private const RAW_LEXEME_PATTERN = "/:rb_[a-z0-9_]+:|[0-9]+\\+?|[A-Za-z']+|[.,;:()\\-—–]/u";

    public function __construct(
        private readonly LexiconIndex $lexicon,
        private readonly SymbolIndex $symbols,
    ) {
    }

    /**
     * @return list<LexicalToken>
     */
    public function tokenize(string $text): array
    {
        preg_match_all(self::RAW_LEXEME_PATTERN, $text, $matches);
        /** @var list<string> $lexemes */
        $lexemes = $matches[0];

        $tokens = [];
        $count = count($lexemes);
        $maxWindow = $this->lexicon->maxAliasWordCount();
        $i = 0;

        while ($i < $count) {
            $lexeme = $lexemes[$i];

            if (preg_match('/^:rb_[a-z0-9_]+:$/', $lexeme) === 1) {
                $resolved = $this->symbols->resolve($lexeme);
                $tokens[] = new LexicalToken(
                    raw: $lexeme,
                    type: LexicalTokenType::Symbol,
                    canonical: $resolved['symbolId'] ?? null,
                    numericValue: $resolved['value'] ?? null,
                );
                // $resolved === null here means an unknown symbol token; the
                // caller (which has diagnostic-collection context this class
                // deliberately does not) should treat a Symbol token with a null
                // canonical as a hard signal to raise one.
                $i++;
                continue;
            }

            if (preg_match('/^[0-9]+\+?$/', $lexeme) === 1) {
                $tokens[] = new LexicalToken(
                    raw: $lexeme,
                    type: LexicalTokenType::Number,
                    numericValue: (int) $lexeme,
                );
                $i++;
                continue;
            }

            if (preg_match('/^[.,;:()\-—–]$/u', $lexeme) === 1) {
                // '–' (en dash) is the typographic minus sign: one token, spelled '-' (see the pattern).
                $tokens[] = new LexicalToken(raw: $lexeme === '–' ? '-' : $lexeme, type: LexicalTokenType::Punctuation);
                $i++;
                continue;
            }

            $match = $this->matchLongestPhrase($lexemes, $i, min($maxWindow, $count - $i));
            if ($match !== null) {
                [$entry, $window, $raw] = $match;
                $tokens[] = new LexicalToken(
                    raw: $raw,
                    type: LexicalTokenType::from($entry['type']),
                    canonical: $entry['canonical'],
                );
                $i += $window;
                continue;
            }

            $tokens[] = new LexicalToken(raw: $lexeme, type: LexicalTokenType::Word);
            $i++;
        }

        return $tokens;
    }

    /**
     * @param list<string> $lexemes
     * @return array{0: array{canonical: string, type: string}, 1: int, 2: string}|null
     */
    private function matchLongestPhrase(array $lexemes, int $start, int $maxWindow): ?array
    {
        for ($window = $maxWindow; $window >= 1; $window--) {
            $slice = array_slice($lexemes, $start, $window);
            $phrase = mb_strtolower(implode(' ', $slice));
            $entry = $this->lexicon->lookup($phrase);
            if ($entry !== null) {
                return [$entry, $window, implode(' ', $slice)];
            }
        }

        return null;
    }
}
