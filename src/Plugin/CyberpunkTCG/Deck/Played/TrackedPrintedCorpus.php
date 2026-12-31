<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Played;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;

/**
 * The printed corpus served by the tracked `Cards/cards.json` — cyberpunk E8/2.2, the adapter of {@see PrintedCorpus}.
 *
 * One {@see PrintedCard} per entry of `cards`, read from the CARD's fields (`slug`, `name`, `subname`, `card_type`,
 * `color`, `ram`, `is_eddiable`) and never from a printing: every printing of a card carries the same name, type and
 * RAM, and a deck carries the card (ADR 0563). `printings` and `defaultPrinting` are therefore not read here.
 *
 * A file that is not that corpus fails, and so does a corpus where two cards share a key or a displayed name: a deck
 * line must resolve to ONE card, as the importer requires.
 */
final readonly class TrackedPrintedCorpus implements PrintedCorpus
{
    /** @var array<string, PrintedCard> by slug */
    private array $bySlug;

    /** @var array<string, PrintedCard> by lower-cased displayed name */
    private array $byName;

    /** @param list<PrintedCard> $cards */
    public function __construct(array $cards)
    {
        $bySlug = [];
        $byName = [];
        foreach ($cards as $card) {
            $name = mb_strtolower($card->displayName());
            if (isset($bySlug[$card->slug]) || isset($byName[$name])) {
                throw new \InvalidArgumentException(sprintf(
                    'Two cards of the corpus share the key %s or the name « %s ».',
                    $card->slug,
                    $card->displayName(),
                ));
            }
            $bySlug[$card->slug] = $card;
            $byName[$name] = $card;
        }
        $this->bySlug = $bySlug;
        $this->byName = $byName;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new \RuntimeException(sprintf('No corpus at %s.', $path));
        }

        $corpus = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return self::fromArray((array) $corpus);
    }

    /** @param array<mixed> $corpus the decoded `Cards/cards.json` */
    public static function fromArray(array $corpus): self
    {
        if (!\is_array($corpus['cards'] ?? null)) {
            throw new \InvalidArgumentException('The corpus carries no list `cards`.');
        }

        $cards = [];
        foreach ($corpus['cards'] as $entry) {
            $cards[] = self::entry($entry);
        }

        return new self($cards);
    }

    public function card(string $slug): PrintedCard
    {
        return $this->bySlug[$slug]
            ?? throw new \InvalidArgumentException(sprintf('No card %s in the corpus.', $slug));
    }

    public function named(string $displayName): ?PrintedCard
    {
        return $this->byName[mb_strtolower(trim($displayName))] ?? null;
    }

    private static function entry(mixed $card): PrintedCard
    {
        if (!\is_array($card) || !\is_string($card['slug'] ?? null) || !\is_string($card['name'] ?? null)
            || !\is_string($card['card_type'] ?? null)) {
            throw new \InvalidArgumentException('A card of the corpus has a `slug`, a `name` and a `card_type`.');
        }
        $subtitle = $card['subname'] ?? null;
        $color = $card['color'] ?? null;
        $ram = $card['ram'] ?? null;

        return new PrintedCard(
            $card['slug'],
            $card['name'],
            \is_string($subtitle) && '' !== $subtitle ? $subtitle : null,
            $card['card_type'],
            \is_string($color) ? CyberpunkColor::tryFrom($color) : null,
            \is_int($ram) ? $ram : null,
            true === ($card['is_eddiable'] ?? null),
        );
    }
}
