<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **An entry of a closed dictionary, by its address** (one-piece E4/1.4): the dictionary (the file name under
 * `Resources/Dictionary/` without `.json` — `durations`, `selector`, `keywords`…) and the identifier the entry carries
 * there. The lexicon attaches printed forms to it; it never redefines it (ADR 0209: an identifier is defined once).
 */
final readonly class LexiconEntry
{
    public function __construct(
        public string $dictionary,
        public string $id,
    ) {
    }

    /** `dictionary:id`, the key the lexicon tables use. */
    public function key(): string
    {
        return $this->dictionary . ':' . $this->id;
    }
}
