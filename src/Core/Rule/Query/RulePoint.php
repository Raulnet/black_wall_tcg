<?php

declare(strict_types=1);

namespace App\Core\Rule\Query;

use App\Core\Rule\Entity\GameRule;

/**
 * Everything one rule needs around it to be readable — `docs/getdesign.md` §12.6.
 *
 * The block exists because of a measurement: the median rule is 105 characters, one
 * sentence. *« Your Main Deck can include up to 3 copies of the same named card »* means
 * nothing until you know it hangs under *« A Main Deck of at least 40 cards »*. A page
 * showing `103.2.b` alone would be both empty and misleading, so the rule never travels
 * without its chain.
 *
 * Assembled once by `RulePointFactory` and passed whole to the view, so that the panel and
 * the full page render from the same object — §12.6 asks for one component in two
 * containers, and two assemblers would be two components wearing the same class name.
 */
final readonly class RulePoint
{
    /**
     * @param GameRule[] $ancestors outermost parent first — the context above the rule
     * @param GameRule[] $children its clarifications and exceptions, in document order
     * @param GameRule[] $cites rules this one points at, resolved
     * @param GameRule[] $citedBy rules pointing at this one — the backlinks
     */
    public function __construct(
        public GameRule $rule,
        public array $ancestors,
        public array $children,
        public array $cites,
        public array $citedBy,
        public ?GameRule $previous,
        public ?GameRule $next,
        public string $locale,
    ) {
    }

    /**
     * The clickable trail `100 / 101 / 103 / 103.2 / 103.2.b`, current entry excluded.
     *
     * Starts at the part and the section: they are ancestors of the rule in the document
     * even though they are not prefixes of its number, and dropping them would break the
     * trail exactly where a reader who arrived by URL needs it most — at the top.
     *
     * **An entry appears once.** When the section *is* also a prefix of the rule's number — a
     * rulebook with no part above its chapters (`1 / 1.2 / 1.2.1`), or one whose rules are numbered
     * under their section (`100 / 100.2a`) — it is both a heading and the first ancestor, and the
     * trail read « 1 Présentation du jeu / 1 Présentation du jeu / 1.2 ». The heading keeps its
     * place, the ancestor that repeats it is dropped (one-piece E0/5.1.2).
     *
     * @param GameRule[] $headings the part and section the rule sits under, in that order
     * @return GameRule[]
     */
    public function path(array $headings): array
    {
        $shown = array_map(static fn (GameRule $heading): ?string => $heading->getRuleIndex(), $headings);
        $ancestors = array_filter(
            $this->ancestors,
            static fn (GameRule $ancestor): bool => !in_array($ancestor->getRuleIndex(), $shown, true),
        );

        return array_merge($headings, array_values($ancestors));
    }

    /**
     * Whether anything at all cites this rule, either way. §12.6 hides the "See also" block
     * rather than showing an empty one: 2 265 of the 2 332 rules are cited by nothing, so an
     * always-present block would be an empty heading on 97 % of the pages.
     *
     * (The citations concentrate on the headings — 23 of the 45 sections are cited, against
     * 67 rules. Another reason headings had to be rows: most cross-references point at one.)
     */
    public function hasReferences(): bool
    {
        return $this->cites !== [] || $this->citedBy !== [];
    }
}
