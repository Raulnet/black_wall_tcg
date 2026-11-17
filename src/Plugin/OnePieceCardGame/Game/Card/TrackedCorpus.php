<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The tracked corpus (`Cards/cards.normalized.json`) read as `PrintedCards` — a file, no database, no Doctrine.
 *
 * Read once, on the first question, and kept: the file is the corpus `onepiece:cards:fetch` wrote, not a state of
 * the game. A value the engine reads and the file does not carry as expected THROWS rather than being guessed.
 */
#[Draft]
final class TrackedCorpus implements PrintedCards
{
    public const string PATH = __DIR__ . '/../../Cards/cards.normalized.json';

    /** @var array<string, PrintedCard>|null */
    private ?array $cards = null;

    public function __construct(private readonly string $path = self::PATH)
    {
    }

    public function card(string $number): PrintedCard
    {
        return $this->cards()[$number]
            ?? throw new \OutOfBoundsException(sprintf('No card numbered "%s" in the tracked corpus.', $number));
    }

    public function knows(string $number): bool
    {
        return isset($this->cards()[$number]);
    }

    /** @return array<string, PrintedCard> */
    private function cards(): array
    {
        if (null !== $this->cards) {
            return $this->cards;
        }
        $document = json_decode((string) file_get_contents($this->path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($document) || !is_array($document['cards'] ?? null)) {
            throw new \UnexpectedValueException($this->path . ': no `cards` list.');
        }
        $cards = [];
        foreach ($document['cards'] as $card) {
            if (!is_array($card)) {
                throw new \UnexpectedValueException($this->path . ': a card is not an object.');
            }
            $printed = self::printed($card);
            $cards[$printed->number] = $printed;
        }

        return $this->cards = $cards;
    }

    /** @param array<mixed> $card */
    private static function printed(array $card): PrintedCard
    {
        $number = $card['number'] ?? null;
        $category = $card['category'] ?? null;
        $colors = $card['colors'] ?? null;
        if (!is_string($number) || !is_string($category) || !is_array($colors)) {
            throw new \UnexpectedValueException('A card of the corpus has no number, category or colours.');
        }

        return new PrintedCard(
            $number,
            OnePieceCardCategory::from($category),
            array_values(array_map(
                static fn (mixed $colour): OnePieceColor => OnePieceColor::from(is_string($colour) ? $colour : ''),
                $colors,
            )),
            self::integer($card, 'life'),
            self::integer($card, 'cost'),
            self::integer($card, 'power'),
            self::integer($card, 'counter'),
            self::strings($card['attributes'] ?? []),
            self::strings(is_array($card['english'] ?? null) ? ($card['english']['types'] ?? []) : []),
            is_array($card['english'] ?? null) && is_string($card['english']['name'] ?? null)
                ? $card['english']['name']
                : null,
        );
    }

    /** @return list<string> */
    private static function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }

    /** @param array<mixed> $card */
    private static function integer(array $card, string $key): ?int
    {
        $value = $card[$key] ?? null;
        if (null !== $value && !is_int($value)) {
            throw new \UnexpectedValueException(sprintf('Card key "%s" is not an integer.', $key));
        }

        return $value;
    }
}
