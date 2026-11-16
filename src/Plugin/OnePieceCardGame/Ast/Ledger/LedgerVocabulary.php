<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The closed vocabulary of the ledger, `Resources/Dictionary/card-ledger.json`** (one-piece E4/4.3.1): the states of
 * a card, the kinds of a remainder, and the FAMILIES of a remainder — each with what would unblock it (a version of
 * the schema and its task, a decision, or nothing the `CardAst` can do) and one card of the corpus that prints it.
 * Versioned and held by its schema and its test; the code's own lists ({@see CardReading::STATES},
 * {@see CardReading::KINDS}) are held equal to it.
 */
final class LedgerVocabulary
{
    /** @var array<string, mixed>|null */
    private ?array $document = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/card-ledger.json')]
        private readonly string $file,
    ) {
    }

    /** @return list<string> the family ids, in the order of the dictionary */
    public function families(): array
    {
        return $this->ids('families');
    }

    /** @return list<string> */
    public function states(): array
    {
        return $this->ids('states');
    }

    /** @return list<string> */
    private function ids(string $list): array
    {
        $this->document ??= (array) json_decode(
            (string) file_get_contents($this->file),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        return array_values(array_map(
            static fn (array $entry): string => (string) $entry['id'],
            (array) ($this->document[$list] ?? []),
        ));
    }
}
