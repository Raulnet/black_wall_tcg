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
     * @param GameRule[] $headings the part and section the rule sits under, in that order
     * @return GameRule[]
     */
    public function path(array $headings): array
    {
        return array_merge($headings, $this->ancestors);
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
