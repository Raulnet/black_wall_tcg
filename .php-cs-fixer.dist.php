<?php

declare(strict_types=1);

/**
 * PSR-12 plus a hand-picked few — deliberately **not** `@Symfony`.
 *
 * `@Symfony` was measured first and rejected on what it does, not on taste: it rewrites 226 of
 * the 286 PHP files here, and the bulk of that is opinion rather than correctness — `yoda_style`
 * (165 files), `concat_space` (70), `increment_style` (34).
 *
 * Three of its rules are worse than churn, because this project keeps its design reasoning in
 * docblocks:
 *
 * - `no_superfluous_phpdoc_tags` deletes `@param`/`@return` it judges redundant, which here
 *   includes the array-shape annotations that are the only place a payload's shape is written;
 * - `phpdoc_to_comment` demotes docblocks to plain comments;
 * - `phpdoc_align` and `phpdoc_separation` reflow 97 files' annotations for nothing.
 *
 * A formatter that edits the documentation is not a formatter here. What is enabled below is
 * whitespace, imports and dead-annotation removal — things with a right answer.
 *
 * `php_unit_method_casing` is off for a reason worth writing: this suite carries **both**
 * conventions (`testEachPlayerStartsWith…` and `test_the_hand_comes_back…`), and picking one
 * would rename 41 methods in a commit that claims to be about formatting. Choosing between them
 * is a decision to take on its own.
 */
$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__.'/src', __DIR__.'/tests'])
;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,

        // Removing what is provably dead: an import nothing names, an empty docblock.
        'no_unused_imports' => true,
        'no_empty_phpdoc' => true,
        'no_empty_comment' => true,

        // Whitespace with a single right answer.
        'single_blank_line_at_eof' => true,
        'no_trailing_whitespace' => true,
        'no_whitespace_in_blank_line' => true,
        'no_extra_blank_lines' => ['tokens' => ['extra', 'use']],

        // Array syntax and trailing commas: mechanical, and they keep diffs to one line.
        'array_syntax' => ['syntax' => 'short'],
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],

        // Ordering imports is a right answer too, and it was being done by hand until now.
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
    ])
    ->setFinder($finder)
;
