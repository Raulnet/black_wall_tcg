<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

/**
 * One « See … » of the Cyberpunk TCG Comprehensive Rules, and what it designates.
 *
 * Either `$number` is the row it designates (`11.8`, the chapter `10`) and `$reason` is null, or `$number` is null
 * and `$reason` says why no row is designated. Nothing in between: a citation is never half-resolved. A subtitle with
 * no number designates no row but a title, and only then are `$chapter` and `$heading` set.
 */
final readonly class CyberpunkRuleReference
{
    /**
     * The target exists in the document but is a subtitle with no number, which has no row (ADR 0530): the
     * reference carries its chapter and its title instead, the table-of-contents title it leads to (ADR 0535).
     */
    public const SUBTITLE_WITH_NO_NUMBER = 'subtitle with no number';
    public const NO_SUCH_NUMBER = 'no chapter nor numbered subtitle carries this number';
    public const NAME_DISAGREES = 'the number carries another title';
    public const PATH_UNDER_SUBTITLE = 'a path under a subtitle';
    public const NO_SUCH_CHAPTER = 'no chapter of that name';
    public const NO_SUCH_SUBTITLE = 'no subtitle of that name in this chapter';
    public const NO_SUCH_TITLE = 'no title of that name';
    public const SEVERAL_TITLES = 'name carried by several titles';

    /**
     * @param string $citation the target as printed, whitespace collapsed (`4 CARD TYPES > Gears`)
     * @param string|null $chapter for a subtitle with no number, the chapter row it is printed in (`4`)
     * @param string|null $heading for a subtitle with no number, its title as printed (`GEARS`) — with `$chapter`,
     *                             the table-of-contents title the citation leads to (ADR 0535)
     */
    public function __construct(
        public string $citation,
        public ?string $number,
        public ?string $reason = null,
        public ?string $chapter = null,
        public ?string $heading = null,
    ) {
    }
}
