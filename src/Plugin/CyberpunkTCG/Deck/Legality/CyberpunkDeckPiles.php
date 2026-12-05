<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Legality;

use App\Core\Deck\Entity\DeckCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyEntry;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;

/**
 * The cards of a Cyberpunk deck, by section, as the checklist reads them — cyberpunk E4/3.1.
 *
 * Built from the `DeckCard` rows the caller already loaded (`DeckLegalityInterface::checks()`), never reloaded. A row
 * whose section is not one of {@see CyberpunkDeckSection}, or whose card is not a Cyberpunk card, is kept apart in
 * `$unread` and counted by the checklist rather than dropped in silence.
 */
final readonly class CyberpunkDeckPiles
{
    /**
     * @param array<string, list<array{card: CardCyberpunk, quantity: int}>> $piles section value => lines
     * @param int                                                              $unread rows of no known section or card
     */
    private function __construct(private array $piles, public int $unread)
    {
    }

    /** @param array<string, DeckCard[]> $sections */
    public static function of(array $sections): self
    {
        $piles = array_fill_keys(array_column(CyberpunkDeckSection::cases(), 'value'), []);
        $unread = 0;
        foreach ($sections as $section => $deckCards) {
            foreach ($deckCards as $deckCard) {
                $card = $deckCard->getCard();
                if (!isset($piles[$section]) || !$card instanceof CardCyberpunk) {
                    $unread += $deckCard->getQuantity();
                    continue;
                }
                $piles[$section][] = ['card' => $card, 'quantity' => $deckCard->getQuantity()];
            }
        }

        return new self($piles, $unread);
    }

    /** @return list<array{card: CardCyberpunk, quantity: int}> */
    public function section(CyberpunkDeckSection $section): array
    {
        return $this->piles[$section->value];
    }

    /** @return list<array{card: CardCyberpunk, quantity: int}> every line, the three sections together */
    public function all(): array
    {
        return array_merge(...array_values($this->piles));
    }

    public function size(CyberpunkDeckSection $section): int
    {
        return array_sum(array_column($this->piles[$section->value], 'quantity'));
    }

    /** @return list<CyberpunkCopyEntry> the lines as `CyberpunkCopyLimit` reads them */
    public function copyEntries(): array
    {
        $entries = [];
        foreach (CyberpunkDeckSection::cases() as $section) {
            foreach ($this->piles[$section->value] as $line) {
                [$name, $subtitle] = self::split((string) $line['card']->getName());
                $entries[] = new CyberpunkCopyEntry($section, $name, $subtitle, $line['quantity']);
            }
        }

        return $entries;
    }

    /**
     * The ids of the lines whose card's display name is one of `$names`.
     *
     * @param list<string> $names
     *
     * @return list<int>
     */
    public function idsOfNames(array $names): array
    {
        $ids = [];
        foreach ($this->all() as $line) {
            if (\in_array($line['card']->getName(), $names, true)) {
                $ids[] = (int) $line['card']->getId();
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * A default printing's name is the card's display name, `Nom: Sous-titre` (ADR 0563); no name of the corpus
     * carries a colon, so the first one separates them (3.9.4: the subtitle is not part of the name).
     *
     * @return array{string, ?string}
     */
    public static function split(string $displayName): array
    {
        if (!str_contains($displayName, ':')) {
            return [trim($displayName), null];
        }
        [$name, $subtitle] = explode(':', $displayName, 2);

        return [trim($name), trim($subtitle)];
    }
}
