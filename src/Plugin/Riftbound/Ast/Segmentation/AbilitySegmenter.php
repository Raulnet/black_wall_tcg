<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Stage 1 of the CardAst generation pipeline (PROJECT_GUIDELINES.md §12):
 *
 *   rules.text -> [AbilitySegment] -> Lexer -> GrammarMatcher -> VocabularyResolver -> CardAst
 *
 * AbilitySegmenter makes NO semantic decisions about game meaning - only about
 * LINE-level shape. It does not yet decide which segments merge into a single
 * AbilityNode versus become several separate ones (e.g. whether a Spell's
 * multiple content lines collapse into one SpellEffectAbilityNode's Sequence,
 * per rules 351.2 and 359.3.d, versus a Permanent's separate paragraphs staying
 * independent abilities). That grouping decision is deliberately out of scope
 * here and belongs to the next stage (an AbilityGrouper consuming this output).
 *
 * Validated against all 932 non-empty rules.text entries of the 952-card
 * Unleashed/Origins/Spiritforged corpus during design (see the accompanying
 * segmenter_prototype3.py used to converge on this exact logic). Only 2 lines
 * out of ~2400 fall through to Content in a case other than the intended one,
 * and that case (an effect name that is not a KeywordDictionary id, bracketed
 * only for glossary styling at the start of an ordinary sentence, e.g.
 * "[Stun] a unit.") is correct by design, not a gap.
 *
 * NOTE: this class's regex logic was validated in Python (no PHP runtime is
 * available in the environment this was authored in); the patterns below are a
 * direct, careful transcription of that validated logic, not independently
 * executed in PHP. Run AbilitySegmenterTest before trusting this in production.
 */
final class AbilitySegmenter
{
    /** Reminder text is always the LAST parenthetical group on a line, if present. */
    private const REMINDER_PATTERN =
        '/^(?P<head>.*?)\s*\((?P<reminder>[^()]*)\)\s*$/u';

    /**
     * <a id="le-rappel-ferme-par-un-point"></a>
     * A reminder closed by ")." instead of ".)" - a source-data typo (task-223, `Kai'Sa, Rebel` rad-063-167:
     * "[Disarm] (When I attack, give an enemy unit here -1 :rb_might: this turn)."). BOUNDED to a parenthesis that
     * immediately follows a lone "[Keyword]": the reminder is the keyword's definition and is removed anyway, while the
     * seven other corpus lines ending in ")." are ordinary sentences ("… (even if I…).") that this cannot reach.
     */
    private const KEYWORD_REMINDER_CLOSED_BY_A_PERIOD_PATTERN =
        '/^(?P<head>\[[^\]]+\])\s*\((?P<reminder>[^()]*[^().\s])\)\.\s*$/u';

    /** A line that, once the reminder is stripped, is ONLY one or more
     *  comma-separated bracketed terms (optionally followed by a trailing period). */
    private const STANDALONE_LIST_PATTERN =
        '/^(?P<list>\[[^\]]+\](?:\s*,\s*\[[^\]]+\])*)\.?$/u';

    private const BRACKET_ITEM_PATTERN = '/\[(?P<term>[^\]]+)\]/u';

    /** A line starting with exactly one bracketed term, optionally followed by a
     *  separator ("[>]", an em-dash, or one/two plain hyphens), then trailing text. */
    private const SINGLE_LEAD_PATTERN =
        '/^\[(?P<term>[^\]]+)\]\s*(?:\[>\]|—|-{1,2})?\s*(?P<trailer>.*)$/u';

    /** A line that, once the reminder is stripped, is ONLY a bare word (plus an
     *  optional trailing number, e.g. "Assault 2") with no brackets at all. */
    private const BARE_STANDALONE_PATTERN =
        '/^(?P<term>\p{L}[\p{L}\-]*(?:\s+\d+)?)$/u';

    /** A line that is a bare (unbracketed) word followed by NOTHING BUT cost symbols -
     *  "Equip :rb_rune_body:" (Jagged Cutlass ven-073-166). The same source-data defect
     *  BARE_STANDALONE_PATTERN exists for, in the one shape that carries a trailer: every
     *  other corpus Equip is written "[Equip] <cost>". The trailer is restricted to symbols
     *  precisely so this cannot swallow an ordinary sentence that happens to open with a word
     *  the dictionary also knows as a keyword - a cost run is not a sentence. */
    private const BARE_LEAD_COST_PATTERN =
        '/^(?P<term>\p{L}[\p{L}\-]*)\s+(?P<trailer>(?::rb_[a-z0-9_]+:\s*)+)\.?$/u';

    public function __construct(
        private readonly KeywordIdLookupInterface $keywordLookup,
        private readonly LongFormNormalizer $longForms = new LongFormNormalizer(),
    ) {
    }

    /**
     * @return list<AbilitySegment>
     */
    public function segment(string $rulesText): array
    {
        $lines = preg_split('/\R/u', trim($rulesText)) ?: [];
        $segments = [];
        $index = 0;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            // UN TEXTE QUI ÉGALE LA DÉFINITION D'UN MOT-CLEF EST RÉÉCRIT DANS SA FORME COURTE
            // (ADR 0047, « la définition l'emporte sur la forme »), et la réécriture porte sur la
            // ligne DÉBARRASSÉE DE SON RAPPEL : la 135.2.d.3 fait qu'un rappel n'a aucune fonction
            // de jeu, donc `Kennen, Storm of Shuriken` — qui imprime `[Burn 2]` ET son rappel —
            // verrait sinon son propre rappel réécrit en un second `[Burn 2]`.
            //
            // Le rappel est RECOLLÉ plutôt que jeté : c'est la ligne, et non le segmenteur, qui
            // change — tout ce que `segmentLine()` sait faire de la parenthèse reste vrai.
            $normalizedFrom = null;
            [$head, $reminder] = $this->stripReminder($line);
            $rewritten = $this->longForms->normalize($head);
            if ($rewritten !== null) {
                $normalizedFrom = LongFormNormalizer::PROVENANCE;
                $line = $reminder === null ? $rewritten : $rewritten . ' (' . $reminder . ')';
            }

            foreach ($this->segmentLine($line) as $partial) {
                $segments[] = new AbilitySegment(
                    index: $index++,
                    kind: $partial['kind'],
                    term: $partial['term'] ?? null,
                    trailer: $partial['trailer'] ?? null,
                    text: $partial['text'] ?? null,
                    reminderText: $partial['reminder'] ?? null,
                    normalizedFrom: $normalizedFrom,
                );
            }
        }

        return $segments;
    }

    /**
     * @return list<array{kind: AbilitySegmentKind, term?: string, trailer?: string, text?: string, reminder?: ?string}>
     */
    private function segmentLine(string $line): array
    {
        [$head, $reminder] = $this->stripReminder($line);

        if (preg_match(self::STANDALONE_LIST_PATTERN, $head, $listMatch) === 1) {
            preg_match_all(self::BRACKET_ITEM_PATTERN, $listMatch['list'], $items);

            return array_map(
                static fn (string $term): array => [
                    'kind' => AbilitySegmentKind::StandaloneReference,
                    'term' => trim($term),
                    'reminder' => $reminder,
                ],
                $items['term'],
            );
        }

        // "Ganking (I can move from battlefield to battlefield.)" (Laurent
        // Bladekeeper, sfd-096-221) / "Hidden (Hide now for [Rainbow] to
        // react with later for [Energy]0.)" (sfd-138-221) - the source data
        // is simply missing the brackets around an otherwise ordinary
        // standalone keyword ability (every other corpus instance of both
        // keywords IS bracketed, and the reminder text matches the known
        // keyword's own canonical reminder verbatim) - a source data defect,
        // not a new grammar shape, but unambiguous enough to fix rather than
        // leave unresolved: `isKnownKeywordId` (the SAME check the bracketed
        // path below already gates on) is the only thing licensing this,
        // not a guess at free text. Checked BEFORE the bracketed
        // SINGLE_LEAD_PATTERN below since there is no bracket to match here
        // at all.
        if (preg_match(self::BARE_STANDALONE_PATTERN, $head, $bareMatch) === 1
            && $this->keywordLookup->isKnownKeywordId(TermNormalizer::normalize($bareMatch['term']))
        ) {
            return [[
                'kind' => AbilitySegmentKind::StandaloneReference,
                'term' => trim($bareMatch['term']),
                'reminder' => $reminder,
            ]];
        }

        // "Equip :rb_rune_body: (:rb_rune_body:: Attach this to a unit you control.)" (Jagged
        // Cutlass ven-073-166) - the trailer form of the missing-brackets defect just above.
        // Left as content, "Equip" lexed as the Action 'attach' and the card became a static
        // attach with the cost in _unparsedContext: a piece of Equipment that equips for
        // free. KeywordAbilityResolver::buildEquip has built this correctly all along - it
        // was simply never reached, because nothing recognised the line as a keyword ability.
        if (preg_match(self::BARE_LEAD_COST_PATTERN, $head, $bareLeadMatch) === 1
            && $this->keywordLookup->isKnownKeywordId(TermNormalizer::normalize($bareLeadMatch['term']))
        ) {
            return [[
                'kind' => AbilitySegmentKind::KeywordWithTrailer,
                'term' => trim($bareLeadMatch['term']),
                'trailer' => trim($bareLeadMatch['trailer']),
                'reminder' => $reminder,
            ]];
        }

        if (preg_match(self::SINGLE_LEAD_PATTERN, $head, $leadMatch) === 1) {
            $term = trim($leadMatch['term']);
            $trailer = trim($leadMatch['trailer']);

            if ($trailer !== '' && $this->keywordLookup->isKnownKeywordId(TermNormalizer::normalize($term))) {
                return [[
                    'kind' => AbilitySegmentKind::KeywordWithTrailer,
                    'term' => $term,
                    'trailer' => $trailer,
                    'reminder' => $reminder,
                ]];
            }
        }

        return [[
            'kind' => AbilitySegmentKind::Content,
            'text' => $head,
            'reminder' => $reminder,
        ]];
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function stripReminder(string $line): array
    {
        // `#le-rappel-ferme-par-un-point` — read ")." as ".)" in that single case, and only there.
        if (preg_match(self::KEYWORD_REMINDER_CLOSED_BY_A_PERIOD_PATTERN, $line, $m) === 1) {
            return [trim($m['head']), trim($m['reminder']) . '.'];
        }

        if (preg_match(self::REMINDER_PATTERN, $line, $m) === 1) {
            return [trim($m['head']), trim($m['reminder']) ?: null];
        }

        return [$line, null];
    }

}
