<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

/**
 * The tracked corpus (`Cards/cards.json`) and the rulebook, read for the deck-building tests — cyberpunk E4/2.2, 2.3.
 * The examples come from the corpus as tracked, never from the database; nothing is kept between two instances.
 *
 * @phpstan-type CorpusCard array{
 *     display_name: string,
 *     name: string,
 *     subname: ?string,
 *     card_type: string,
 *     color: string,
 *     ram: ?int,
 *     official_rules_text_en: ?string,
 *     printings: list<array{id: string, is_default: bool}>
 * }
 */
final class TrackedCorpus
{
    private const string ROOT = '/src/Plugin/CyberpunkTCG';

    /** @var array<string, CorpusCard>|null */
    private ?array $cards = null;

    /**
     * @return CorpusCard
     */
    public function card(string $displayName): array
    {
        $cards = $this->cards();
        if (!isset($cards[$displayName])) {
            throw new \OutOfBoundsException(sprintf('No card « %s » in the tracked corpus.', $displayName));
        }

        return $cards[$displayName];
    }

    /**
     * @return list<CorpusCard>
     */
    public function all(): array
    {
        return array_values($this->cards());
    }

    public function referenceDeck(): string
    {
        return (string) file_get_contents($this->path('/Resources/Decks/gig_control_ggy.txt'));
    }

    /** The text of a rule, read in the rulebook by its number (`3.20.5.2`), or null when no rule has that number. */
    public function rule(string $number): ?string
    {
        $rulebook = (string) file_get_contents($this->path('/document/RULE_Cyberpunk_TCG_EN_2026.md'));

        return 1 === preg_match('/^'.preg_quote($number, '/').' (.+)$/m', $rulebook, $match) ? $match[1] : null;
    }

    /** The lines of the rulebook that follow a rule, up to the next numbered rule (an EXAMPLE, for instance). */
    public function ruleFollowing(string $number): string
    {
        $rulebook = (string) file_get_contents($this->path('/document/RULE_Cyberpunk_TCG_EN_2026.md'));
        preg_match('/^'.preg_quote($number, '/').' .+$\n(?<after>(?:(?!\d+\.\d).*\n)*)/m', $rulebook, $match);

        return $match['after'] ?? '';
    }

    /**
     * @return array<string, CorpusCard>
     */
    private function cards(): array
    {
        if (null === $this->cards) {
            /** @var array{cards: list<CorpusCard>} $corpus */
            $corpus = json_decode(
                (string) file_get_contents($this->path('/Cards/cards.json')),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
            $this->cards = array_column($corpus['cards'], null, 'display_name');
        }

        return $this->cards;
    }

    private function path(string $relative): string
    {
        return dirname(__DIR__, 4).self::ROOT.$relative;
    }
}
