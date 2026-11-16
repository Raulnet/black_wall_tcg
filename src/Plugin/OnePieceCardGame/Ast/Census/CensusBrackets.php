<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **A `[…]` span → its {@see BracketVerdict}** (one-piece E4/0.2). The keyword comes from the closed dictionary in its
 * ENGLISH form, read by {@see OnePieceKeywordExtractor} (nothing is written here, ADR 0201); a card name from the names
 * the English list prints ({@see self::withNames()}), compared at the extractor's normalisation; an exclusion from
 * `bracket-exclusions.json`. The order is that one: a span that is both a keyword and a name is a keyword.
 */
final readonly class CensusBrackets
{
    private const LANGUAGE = 'en';

    /** @var array<string, array{family: string, rule: string}> */
    private array $meta;

    /**
     * @param array<string, true> $names normalised name => true
     */
    public function __construct(
        private OnePieceKeywordExtractor $extractor,
        private BracketExclusions $exclusions,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json')]
        private string $dictionaryPath,
        private array $names = [],
    ) {
        $decoded = json_decode((string) @file_get_contents($this->dictionaryPath), true, 512, \JSON_THROW_ON_ERROR);
        $meta = [];
        foreach (\is_array($decoded) && \is_array($decoded['keywords'] ?? null) ? $decoded['keywords'] : [] as $entry) {
            $meta[(string) $entry['id']] = ['family' => (string) $entry['family'], 'rule' => (string) $entry['rule']];
        }
        $this->meta = $meta;
    }

    /**
     * The same classifier, knowing the card names of this corpus.
     *
     * @param list<string> $names
     */
    public function withNames(array $names): self
    {
        $known = [];
        foreach ($names as $name) {
            $known[OnePieceKeywordExtractor::normalize($name)] = true;
        }

        return new self($this->extractor, $this->exclusions, $this->dictionaryPath, $known);
    }

    public function classify(string $bracket): BracketVerdict
    {
        $extraction = $this->extractor->extract($bracket, '', self::LANGUAGE);
        if ($extraction->undeclared === [] && \count($extraction->keywords) === 1) {
            $id = $extraction->keywords[0]->id;

            return new BracketVerdict(
                BracketVerdict::KEYWORD,
                $id,
                $this->meta[$id]['family'] ?? '?',
                $this->meta[$id]['rule'] ?? '?',
            );
        }
        $inner = OnePieceKeywordExtractor::normalize(substr($bracket, 1, -1));
        if (isset($this->names[$inner])) {
            return new BracketVerdict(BracketVerdict::CARD_NAME);
        }

        return new BracketVerdict($this->exclusions->of($bracket) !== null
            ? BracketVerdict::EXCLUDED
            : BracketVerdict::UNKNOWN);
    }
}
