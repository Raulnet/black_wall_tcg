<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The tracked list of bracketed forms that are neither a keyword nor the name of a card of the corpus
 * (`Resources/Dictionary/bracket-exclusions.json`, schema `Resources/Schema/BracketExclusions.schema.json`,
 * one-piece E1/4.3), keyed by the form NORMALISED by {@see OnePieceKeywordExtractor::normalize()} — so an exclusion
 * written with a straight apostrophe still matches a card printing a curly one.
 *
 * Every entry is an assertion checked against the corpus, with its reason and the rule that grounds it; the
 * discovery command never adds one. An unreadable file throws at construction: a broken deployment, not input.
 */
final readonly class BracketExclusions
{
    /** @var array<string, array{form: string, reason: string, rule: string}> */
    private array $entries;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/bracket-exclusions.json')]
        string $path,
    ) {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException("Could not read the bracket exclusions at {$path}");
        }
        $decoded = json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($decoded) || !\is_array($decoded['exclusions'] ?? null)) {
            throw new \RuntimeException("No exclusion list in {$path}");
        }

        $entries = [];
        foreach ($decoded['exclusions'] as $entry) {
            $form = (string) $entry['form'];
            $exclusion = ['form' => $form, 'reason' => (string) $entry['reason'], 'rule' => (string) $entry['rule']];
            $entries[OnePieceKeywordExtractor::normalize($form)] = $exclusion;
            // Schema 1.1 (one-piece E1/1.3.1): the English form of the same citation answers with the same entry.
            if (\is_array($entry['english'] ?? null)) {
                $entries[OnePieceKeywordExtractor::normalize((string) $entry['english']['form'])] = $exclusion;
            }
        }
        $this->entries = $entries;
    }

    /**
     * The exclusion of a form, or `null` when the file does not list it.
     *
     * @return array{form: string, reason: string, rule: string}|null
     */
    public function of(string $form): ?array
    {
        return $this->entries[OnePieceKeywordExtractor::normalize($form)] ?? null;
    }
}
