<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;

/**
 * **A form of the lexicon found on a run of tokens** (one-piece E4/2.3): the entry it leads to, the form, and the
 * tokens it spans (`$first` to `$last`, both included). `$suffixed` says that a `read` suffix of the lexicon (the
 * possessive `'s`) was printed after the form.
 */
final readonly class FormMatch
{
    public function __construct(
        public LexiconEntry $entry,
        public LexiconForm $form,
        public int $first,
        public int $last,
        public bool $suffixed,
    ) {
    }
}
