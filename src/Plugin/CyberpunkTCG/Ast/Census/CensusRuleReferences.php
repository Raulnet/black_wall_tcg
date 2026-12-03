<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * **Where the rulebook names a term**, for each term between braces and each verb the census counted (cyberpunk
 * E2/0.1). Nothing is written here by hand and nothing is guessed: the numbers are READ from
 * `document/RULE_Cyberpunk_TCG_EN_2026.md` by three printed shapes, each named in the report next to what it found —
 *
 * - `titre` — a heading whose title IS the term (`BLOCKER`, `DRAW`) or, for a verb, opens on it (`CALL A LEGEND`);
 *   for a term between braces with no such heading, one whose first word is (`(SPEND ICON)`) ;
 * - `guillemets` — a numbered rule that quotes it, alone (`“Increase” a Gig…`, `“Draw X”`) ;
 * - `ouverture` — a numbered rule whose text opens on it (`Adjust a Gig by…`, `To spend a ready card…`).
 *
 * Every rule found is listed, so a term two headings carry (`PLAY`) shows both: choosing one would be a guess. A term
 * none of the three finds is `aucune`, with the count of numbered rules that merely use the word, so the reader sees
 * whether the rulebook is silent or only does not define it.
 *
 * @phpstan-type Reference array{number: string, shape: string, line: string}
 * @phpstan-type TermRow array{term: string, occurrences: int, imperative: int, references: list<Reference>,
 *     mentions: int}
 */
final class CensusRuleReferences
{
    /** @var list<array{string, string}> */
    private array $headings = [];

    /** @var list<array{string, string}> */
    private array $rules = [];

    public function __construct(string $rulebook)
    {
        foreach (preg_split('/\R/u', $rulebook) ?: [] as $line) {
            if (preg_match('/^#{2,6}\s+(\d+(?:\.\d+)*)\s+(.+?)\s*$/u', $line, $m) === 1
                || preg_match('/^#{2,6}\s+(?!\d)(.+?)\s+(\d+(?:\.\d+)+)\s*$/u', $line, $m) === 1) {
                $this->headings[] = ctype_digit(str_replace('.', '', $m[1])) ? [$m[1], $m[2]] : [$m[2], $m[1]];
            } elseif (preg_match('/^(\d+(?:\.\d+)+)\s+(.+)$/u', $line, $m) === 1) {
                $this->rules[] = [$m[1], $m[2]];
            }
        }
    }

    /**
     * @param array<string, int> $terms term between braces (without them) → occurrences
     *
     * @return list<TermRow>
     */
    public function braces(array $terms): array
    {
        $rows = [];
        foreach ($terms as $term => $count) {
            $refs = $this->titled((string) $term, true);
            $rows[] = $this->row((string) $term, $count, 0, $refs);
        }

        return $rows;
    }

    /**
     * @param array<string, array{int, int}> $lemmas verb lemma → [occurrences, imperative occurrences]
     *
     * @return list<TermRow>
     */
    public function verbs(array $lemmas): array
    {
        $rows = [];
        foreach ($lemmas as $lemma => [$count, $imperative]) {
            $lemma = (string) $lemma;
            $refs = [...$this->titled($lemma, false), ...$this->quoted($lemma), ...$this->opening($lemma)];
            $rows[] = $this->row($lemma, $count, $imperative, $refs);
        }

        return $rows;
    }

    /** @return list<Reference> */
    private function titled(string $term, bool $firstWord): array
    {
        $wanted = mb_strtoupper($term);
        $found = array_values(array_filter(
            $this->headings,
            static fn (array $h): bool => self::title($h[1]) === $wanted
                || (!$firstWord && str_starts_with(self::title($h[1]), $wanted.' ')),
        ));
        if ($found === [] && $firstWord) {
            $found = array_values(array_filter(
                $this->headings,
                static fn (array $h): bool => explode(' ', self::title($h[1]))[0] === $wanted,
            ));
        }

        return array_map(
            static fn (array $h): array => ['number' => $h[0], 'shape' => 'titre', 'line' => $h[1]],
            $found,
        );
    }

    /** @return list<Reference> */
    private function quoted(string $lemma): array
    {
        return $this->ruleWhere('guillemets', '/["“]'.preg_quote($lemma, '/').'(?: X)?,?["”]/iu');
    }

    /** @return list<Reference> */
    private function opening(string $lemma): array
    {
        return $this->ruleWhere('ouverture', '/^(?:To )?'.preg_quote($lemma, '/').'\b/iu');
    }

    /** @return list<Reference> */
    private function ruleWhere(string $shape, string $regex): array
    {
        $found = [];
        foreach ($this->rules as [$number, $text]) {
            if (preg_match($regex, $text) === 1) {
                $found[] = ['number' => $number, 'shape' => $shape, 'line' => self::excerpt($text)];
            }
        }

        return $found;
    }

    /**
     * @param list<Reference> $refs
     *
     * @return TermRow
     */
    private function row(string $term, int $count, int $imperative, array $refs): array
    {
        $word = preg_quote(explode(' ', $term)[0], '/');
        $mentions = \count(array_filter($this->rules, static fn (array $r): bool => preg_match(
            '/\b'.$word.'\b/iu',
            $r[1],
        ) === 1));

        return ['term' => $term, 'occurrences' => $count, 'imperative' => $imperative, 'references' => $refs,
            'mentions' => $mentions];
    }

    private static function title(string $title): string
    {
        return trim((string) preg_replace('/[()]/u', '', mb_strtoupper($title)));
    }

    private static function excerpt(string $text): string
    {
        return mb_strlen($text) > 110 ? mb_substr($text, 0, 109).'…' : $text;
    }
}
