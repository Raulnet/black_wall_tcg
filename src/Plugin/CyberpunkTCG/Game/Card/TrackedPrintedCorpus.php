<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;

/**
 * The printed corpus served by the tracked `Cards/cards.json` — cyberpunk E8/2.2, the adapter of {@see PrintedCorpus},
 * and since E8/2.5 the printed fields of a card's characteristics ({@see printed()}). Since E8/1.6 it is no longer a
 * {@see CharacteristicsReader} by itself: a game reads {@see AbilityCharacteristics}, these fields plus what the
 * card's CardAst says of its text — a corpus alone would answer « no effect » in silence.
 *
 * One {@see PrintedCard} per entry of `cards`, read from the CARD's fields (`slug`, `name`, `subname`, `card_type`,
 * `color`, `ram`) and never from a printing: every printing of a card carries the same name, type and RAM, and a deck
 * carries the card (ADR 0563). `printings` and `defaultPrinting` are therefore not read here.
 *
 * A file that is not that corpus fails, and so does a corpus where two cards share a key or a displayed name: a deck
 * line must resolve to ONE card, as the importer requires.
 *
 * The characteristics of a card are read by {@see CorpusCharacteristics}; a card it cannot describe does not stop the
 * corpus from loading — a deck may still be read — but throws, naming the card and the reason, when a turn reads it.
 */
final readonly class TrackedPrintedCorpus implements PrintedCorpus
{
    /** @var array<string, PrintedCard> by slug */
    private array $bySlug;

    /** @var array<string, PrintedCard> by lower-cased displayed name */
    private array $byName;

    /**
     * @param list<PrintedCard>                       $cards
     * @param array<string, Characteristics|string> $characteristics by slug: what a turn reads, or why it cannot
     */
    public function __construct(array $cards, private array $characteristics = [])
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
        $characteristics = [];
        foreach ($corpus['cards'] as $entry) {
            $card = self::entry($entry);
            $cards[] = $card;
            $characteristics[$card->slug] = CorpusCharacteristics::describe((array) $entry);
        }

        return new self($cards, $characteristics);
    }

    public function card(string $slug): PrintedCard
    {
        return $this->bySlug[$slug]
            ?? throw new \InvalidArgumentException(sprintf('No card %s in the corpus.', $slug));
    }

    /**
     * The printed fields of this card — type, cost, Sell Tag, Power —, nothing of its text; throws, naming it, when the
     * corpus has none or cannot describe it.
     */
    public function printed(string $card): Characteristics
    {
        $read = $this->characteristics[$card]
            ?? throw new \InvalidArgumentException(sprintf('No characteristics of the card %s in the corpus.', $card));
        if (\is_string($read)) {
            throw new \InvalidArgumentException(sprintf('The corpus cannot describe the card %s: %s.', $card, $read));
        }

        return $read;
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
        );
    }
}
