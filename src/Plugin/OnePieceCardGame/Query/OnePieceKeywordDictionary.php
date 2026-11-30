<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The closed keyword dictionary (`Resources/Dictionary/keywords.json`, one-piece E1/1.3) as the card browser needs
 * it: the ids that `keyword[]` accepts, and what each prints, in French and in English, and where the rules define
 * it — one-piece E1/2.4, E1/5.1.4.
 *
 * **Why a reader of its own and not the extractor's**: `OnePieceKeywordExtractor` decodes the same file in its
 * constructor but keeps only compiled patterns, and exposes no id. This class is that same read (a path in, the file
 * decoded once at construction), kept outside {@see OnePieceCardFilter} so that the filter stays pure — the
 * catalogue (3.2) injects this and hands `ids()` to `OnePieceCardFilter::fromQuery()`, and reads `entries()` for its
 * labels. It is the ONLY reader of the file for the screens: the builder's vocabulary reads it through here too.
 *
 * **Two labels, and which is which** (5.1.4, ADR 0201): a keyword a CARD carries is shown as that card prints it —
 * {@see self::printedIn()}, the English form on an English card, the French one when the dictionary records no
 * English form; a CRITERION names the keyword in the game's reference language with the English form beside it —
 * {@see self::criterion()}, so that a search by `[Blocker]` finds `[Bloqueur]`.
 *
 * An unreadable dictionary throws at construction: that is a broken deployment, not user input.
 */
final readonly class OnePieceKeywordDictionary
{
    private const SEPARATOR = ' · ';

    /** @var array<string, array{printed: string, rule: string, english: ?string}> */
    private array $entries;

    /** @var array<string, string> id => its family (`effect_keyword` for 10.1, `keyword` for 10.2) */
    private array $families;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json')]
        string $dictionaryPath,
    ) {
        $raw = @file_get_contents($dictionaryPath);
        if ($raw === false) {
            throw new \RuntimeException("Could not read the keyword dictionary at {$dictionaryPath}");
        }
        $decoded = json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($decoded) || !\is_array($decoded['keywords'] ?? null)) {
            throw new \RuntimeException("No keyword list in {$dictionaryPath}");
        }

        $entries = [];
        $families = [];
        foreach ($decoded['keywords'] as $entry) {
            $families[(string) $entry['id']] = (string) $entry['family'];
            $english = $entry['english']['printed'] ?? null;
            $entries[(string) $entry['id']] = [
                'printed' => (string) $entry['printed'],
                'rule' => (string) $entry['rule'],
                'english' => \is_string($english) && $english !== '' ? $english : null,
            ];
        }
        $this->entries = $entries;
        $this->families = $families;
    }

    /**
     * The ids, in the dictionary's order (chapter 10's).
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_keys($this->entries);
    }

    /**
     * Id => its French printed form, its rule number and its English printed form (`null`: none recorded), in the
     * dictionary's order.
     *
     * @return array<string, array{printed: string, rule: string, english: ?string}>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    /**
     * The family the dictionary files a keyword under — `effect_keyword` (10.1) or `keyword` (10.2) —, `null` for an
     * id it does not know. The board draws the two with two weights (one-piece E6/4.12.2, the design's § 7.1).
     */
    public function family(string $id): ?string
    {
        return $this->families[$id] ?? null;
    }

    /**
     * The form a card printed in `$language` prints this keyword with: the English one on an English card when the
     * dictionary records it, the French one otherwise; an id the dictionary does not know is shown as itself.
     */
    public function printedIn(string $id, OnePieceCardLanguage $language): string
    {
        $entry = $this->entries[$id] ?? null;
        if ($entry === null) {
            return $id;
        }

        return $language === OnePieceCardLanguage::English ? $entry['english'] ?? $entry['printed'] : $entry['printed'];
    }

    /**
     * A card's keywords as that card prints them, in the order given — the shape the builder serves (`{id, printed}`).
     *
     * @param list<string> $ids
     * @return list<array{id: string, printed: string}>
     */
    public function carriedBy(array $ids, OnePieceCardLanguage $language): array
    {
        return array_map(fn (string $id): array => ['id' => $id, 'printed' => $this->printedIn($id, $language)], $ids);
    }

    /**
     * A keyword as a CRITERION names it: the French form, then the English one when it is recorded and differs
     * (`[Bloqueur] · [Blocker]`); an id the dictionary does not know is shown as itself.
     */
    public function criterion(string $id): string
    {
        $entry = $this->entries[$id] ?? null;
        if ($entry === null) {
            return $id;
        }

        return $entry['english'] === null || $entry['english'] === $entry['printed']
            ? $entry['printed']
            : $entry['printed'] . self::SEPARATOR . $entry['english'];
    }
}
