<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * What one import wrote, and what it could not.
 *
 * Mutable and public — this is a tally filled in as the importer walks the document, the
 * same shape `RiftboundDeckImportReport` uses for the deck lists.
 */
final class RulebookImportReport
{
    public int $rulesCreated = 0;

    public int $rulesUpdated = 0;

    public int $textsCreated = 0;

    public int $textsUpdated = 0;

    /** Rows dropped because they left the source document. */
    public int $removed = 0;

    /**
     * The revision the document declared, as written — or null if it declared none.
     *
     * Filled whatever the locale, and written to `Game::$rulesVersion` only by the reference
     * one: a translation import reports what its own document says without establishing it,
     * which is exactly the distinction the rest of this importer draws.
     */
    public ?string $version = null;

    /** Cross-references that resolved to a rule of this game. */
    public int $referencesResolved = 0;

    /** Citations of an unnumbered table-of-contents title that resolved to a section and a title (ADR 0535). */
    public int $headingReferencesResolved = 0;

    /**
     * Cited numbers matching no rule in the corpus.
     *
     * Not an error to abort on: the document does cite loosely in places, and a missing
     * target costs one dead link, not a broken import. It is reported because a number that
     * resolves to nothing is precisely what §12.6 refuses to render — a rule reference must
     * lead somewhere or not be shown.
     *
     * @var list<array{from: string, to: string}>
     */
    public array $danglingReferences = [];

    /**
     * Indexes present in a translation but absent from the structure.
     *
     * Only a non-reference locale can produce these, and they are the expected symptom of
     * translating an older revision: the French document numbers rules the English one has
     * since renumbered or dropped. Listed rather than created, because inventing a rule the
     * authoritative document does not have is the one thing the numbering must never do.
     *
     * @var list<string>
     */
    public array $unmatchedIndexes = [];

    /**
     * @var list<array{line: int, content: string}>
     */
    public array $unrecognisedLines = [];

    /**
     * Lines the document holds outside its numbering — preamble, appendix, glossary.
     *
     * A count and not a list: this is nominal content that a table keyed by rule number
     * cannot store, and it is reported so that "42 lines were not imported" is a fact the
     * reader is told rather than one they could only discover by counting.
     */
    public int $proseLines = 0;
}
