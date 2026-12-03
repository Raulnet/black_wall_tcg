<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * A family of printed forms the census counts (`braces`, `verbs`, `targets`…): its name, its title, and the patterns
 * it looks for, tried IN ORDER — a match that overlaps one the family already took is not counted twice, so the
 * longer shape listed first wins (`if you do` before `if`). Each family reads independently of the others: a word may
 * belong to two families (`played` is a verb and part of `the turn it's played`).
 *
 * A LEFTOVER family (`glue`) reads only the words no other family covered: it names the function words, so that what
 * remains — the residue — is what the census did not recognise.
 */
final readonly class CensusFamily
{
    /** @param list<CensusPattern> $patterns */
    public function __construct(
        public string $name,
        public string $title,
        public array $patterns,
        public bool $leftover = false,
    ) {
    }

    /** @return list<CensusMatch> the forms read in the line, in the order of the line */
    public function read(string $raw, string $masked): array
    {
        $taken = [];
        foreach ($this->patterns as $pattern) {
            $subject = $pattern->raw ? $raw : $masked;
            preg_match_all($pattern->regex, $subject, $all, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE);
            foreach ($all as $groups) {
                $match = $this->match($pattern, $groups, $raw);
                if ($match !== null && !$this->overlapsAny($match, $taken)) {
                    $taken[] = $match;
                }
            }
        }
        usort($taken, static fn (CensusMatch $a, CensusMatch $b): int => $a->offset <=> $b->offset);

        return $taken;
    }

    /** @param array<int|string, array{string, int}> $groups */
    private function match(CensusPattern $pattern, array $groups, string $raw): ?CensusMatch
    {
        [$text, $offset] = $groups[0];
        if (trim($text) === '') {
            return null;
        }
        $strings = array_map(static fn (array $group): string => $group[0], $groups);
        $form = ($pattern->form)($strings, $raw, $offset);

        return $form === '' ? null : new CensusMatch($form, $offset, \strlen($text));
    }

    /** @param list<CensusMatch> $taken */
    private function overlapsAny(CensusMatch $match, array $taken): bool
    {
        foreach ($taken as $other) {
            if ($match->overlaps($other)) {
                return true;
            }
        }

        return false;
    }
}
