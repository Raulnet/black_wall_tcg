<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **The port through which the assembler reads the corpus** (one-piece E4/3.1, ⚖️ E4-6): a card name between brackets
 * and a type between braces or quotes are resolved against the names and the types the cards of the corpus print in
 * the reference language — never against a dictionary. `null` is an answer: the corpus carries no such name or type,
 * and the reference is DANGLING.
 *
 * The assembler knows neither Doctrine nor a file: {@see TrackedCardCorpus} reads the tracked corpus, a test reads a
 * table in memory.
 */
interface ReferenceCorpus
{
    /** The card numbers whose name is `$name` (2.1.2). */
    public function named(string $name): ?ReferenceTarget;

    /** The card numbers one of whose types is `$type` (2.4.3). */
    public function typed(string $type): ?ReferenceTarget;

    /** The card numbers one of whose types includes `$text` — « a type including "…" » (2.4.3.1). */
    public function typedIncluding(string $text): ?ReferenceTarget;

    /** The card numbers whose name includes `$text` — « card name includes "…" » (2.1.2.1, schema 1.9). */
    public function namedIncluding(string $text): ?ReferenceTarget;
}
