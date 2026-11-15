<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckCardResolver;
use App\User\Entity\User;

/**
 * The writes of a One Piece deck under construction, by CARD NUMBER — one-piece E2/3.4.
 *
 * Four operations: fix the quantity of a number in the deck (0 removes it), place or change the Leader, remove the
 * Leader, clear a section or the whole deck. A new row is always the card's BASE PRINTING, resolved by
 * {@see OnePieceDeckCardResolver} in the deck's own game (ADR 0191, 0196 §3).
 *
 * **It refuses only what it cannot write at all** ({@see OnePieceDeckMutationRefusal}): an imported deck, another
 * player's deck, a negative quantity, an unknown number, a Leader set by quantity, a non-Leader placed as Leader. It
 * never refuses a construction rule — a fifth copy is written, and so is a card the Leader's colours exclude: the
 * legality (3.1) says they fail. **Changing the Leader removes no card** (design specification §2): « on ne retire
 * jamais une carte à la place de l'utilisateur ».
 *
 * **The quantity of a number is the TOTAL of its printings** in the deck section: an imported list may hold a parallel
 * printing beside the base. Setting `q` gives the base row `q` minus what the parallels hold; when `q` is below what
 * the parallels hold, the base row goes and the parallels are reduced, the last by printing id first; `q = 0` removes
 * every printing of the number.
 *
 * **Who may write** follows the Core's deck model, as the generic builder reads it: an imported deck is refused (it is
 * derived data, `Deck::$imported`), and so is a deck whose owner is another user; a deck with no owner is shared.
 *
 * **It neither persists nor flushes**: rows join and leave through the deck's collection (`cascade: persist`,
 * `orphanRemoval`), and the caller owns the transaction. A write that changes something calls `Deck::touch()` once —
 * the revision and `updatedAt` move together, as for every edited deck; a write that changes nothing touches nothing.
 * A row kept keeps its id: deleting then re-adding the same (card, section) in one flush would trip
 * `uniq_deck_card_section`.
 */
final class OnePieceDeckMutator
{
    public function __construct(private readonly OnePieceDeckCardResolver $resolver)
    {
    }

    /**
     * @throws OnePieceDeckMutationRefused
     */
    public function setQuantity(Deck $deck, User $user, string $cardNumber, int $quantity): void
    {
        $this->refuseUnwritable($deck, $user);
        if ($quantity < 0) {
            throw new OnePieceDeckMutationRefused(
                OnePieceDeckMutationRefusal::NegativeQuantity,
                sprintf('A quantity cannot be negative (%d); 0 removes the card.', $quantity),
                $cardNumber,
            );
        }
        $base = $this->base($deck, $cardNumber);
        if (OnePieceCardCategory::Leader === $base->getCategory()) {
            throw new OnePieceDeckMutationRefused(
                OnePieceDeckMutationRefusal::LeaderByQuantity,
                sprintf('%s is a Leader: it is placed as the deck\'s Leader, not counted (5.1.2).', $cardNumber),
                $cardNumber,
            );
        }

        if ($this->writeTotal($deck, $base, $quantity)) {
            $deck->touch();
        }
    }

    /**
     * Places `$cardNumber` as the Leader, replacing the one there. The deck's other cards stay, even those the new
     * Leader excludes.
     *
     * @throws OnePieceDeckMutationRefused
     */
    public function setLeader(Deck $deck, User $user, string $cardNumber): void
    {
        $this->refuseUnwritable($deck, $user);
        $base = $this->base($deck, $cardNumber);
        if (OnePieceCardCategory::Leader !== $base->getCategory()) {
            throw new OnePieceDeckMutationRefused(
                OnePieceDeckMutationRefusal::NotALeader,
                sprintf('%s is not a Leader card (2.2.3).', $cardNumber),
                $cardNumber,
            );
        }

        $leaders = $this->lines($deck, OnePieceDeckSection::Leader);
        if ($this->alreadyLeader($leaders, $cardNumber)) {
            return;
        }
        $kept = null;
        foreach ($leaders as $line) {
            if (null === $kept && $line->getCard()?->getId() === $base->getId()) {
                $kept = $line->setQuantity(1);
                continue;
            }
            $deck->removeDeckCard($line);
        }
        if (null === $kept) {
            $deck->addDeckCard($this->line($base, OnePieceDeckSection::Leader, 1));
        }
        $deck->touch();
    }

    /**
     * Removes the Leader: the builder reopens its step zero. The deck's cards stay.
     *
     * @throws OnePieceDeckMutationRefused
     */
    public function removeLeader(Deck $deck, User $user): void
    {
        $this->clear($deck, $user, OnePieceDeckSection::Leader);
    }

    /**
     * Empties one section, or the whole deck when `$section` is null.
     *
     * @throws OnePieceDeckMutationRefused
     */
    public function clear(Deck $deck, User $user, ?OnePieceDeckSection $section = null): void
    {
        $this->refuseUnwritable($deck, $user);
        $removed = false;
        foreach ($deck->getDeckCards()->toArray() as $line) {
            if (null === $section || $line->getSection() === $section->value) {
                $deck->removeDeckCard($line);
                $removed = true;
            }
        }
        if ($removed) {
            $deck->touch();
        }
    }

    /**
     * Who may write, on its own: the check the four writes run first, public so that the two writes of a deck that are
     * not about its composition — renaming and deleting it (one-piece E2/4.2) — refuse with the same two codes.
     *
     * @throws OnePieceDeckMutationRefused
     */
    public function refuseUnwritable(Deck $deck, User $user): void
    {
        if ($deck->isImported()) {
            throw new OnePieceDeckMutationRefused(
                OnePieceDeckMutationRefusal::ImportedDeck,
                'This deck is rebuilt from Resources/Decks on every import — duplicate it to edit it.',
            );
        }
        $owner = $deck->getOwner();
        if (null !== $owner && $owner !== $user) {
            throw new OnePieceDeckMutationRefused(
                OnePieceDeckMutationRefusal::NotYours,
                'This deck belongs to someone else.',
            );
        }
    }

    /**
     * @throws OnePieceDeckMutationRefused
     */
    private function base(Deck $deck, string $cardNumber): CardOnePiece
    {
        $game = $deck->getGame();
        $base = null === $game ? null : ($this->resolver->resolve($game, [$cardNumber])[$cardNumber] ?? null);
        if (null === $base) {
            throw new OnePieceDeckMutationRefused(
                OnePieceDeckMutationRefusal::UnknownCard,
                sprintf('No base printing of %s in this game.', $cardNumber),
                $cardNumber,
            );
        }

        return $base;
    }

    /**
     * Brings the total of `$base`'s number in the deck section to `$quantity` — the rule of the class docblock.
     *
     * @return bool whether anything changed
     */
    private function writeTotal(Deck $deck, CardOnePiece $base, int $quantity): bool
    {
        $baseLine = null;
        $parallels = [];
        foreach ($this->lines($deck, OnePieceDeckSection::Main) as $line) {
            if ($line->getCard()?->getId() === $base->getId()) {
                $baseLine = $line;
            } elseif ($this->numberOf($line) === $base->getCardNumber()) {
                $parallels[(string) $line->getCard()?->getOriginId()] = $line;
            }
        }
        ksort($parallels);
        $parallelTotal = array_sum(array_map(static fn (DeckCard $line): int => $line->getQuantity(), $parallels));

        $changed = $this->writeLine($deck, $base, $baseLine, max(0, $quantity - $parallelTotal));
        $remaining = min($quantity, $parallelTotal);
        foreach ($parallels as $line) {
            $kept = min($line->getQuantity(), $remaining);
            $remaining -= $kept;
            $changed = $this->writeLine($deck, $base, $line, $kept) || $changed;
        }

        return $changed;
    }

    /**
     * @return bool whether the row changed
     */
    private function writeLine(Deck $deck, CardOnePiece $base, ?DeckCard $line, int $quantity): bool
    {
        if (null === $line) {
            if (0 === $quantity) {
                return false;
            }
            $deck->addDeckCard($this->line($base, OnePieceDeckSection::Main, $quantity));

            return true;
        }
        if ($line->getQuantity() === $quantity) {
            return false;
        }
        if (0 === $quantity) {
            $deck->removeDeckCard($line);
        } else {
            $line->setQuantity($quantity);
        }

        return true;
    }

    /**
     * @return list<DeckCard>
     */
    private function lines(Deck $deck, OnePieceDeckSection $section): array
    {
        return array_values(array_filter(
            $deck->getDeckCards()->toArray(),
            static fn (DeckCard $line): bool => $line->getSection() === $section->value,
        ));
    }

    /**
     * The Leader section already holds exactly one copy of this number — whichever printing: placing it again changes
     * nothing, and keeps the printing an import chose.
     *
     * @param list<DeckCard> $leaders
     */
    private function alreadyLeader(array $leaders, string $cardNumber): bool
    {
        return 1 === \count($leaders)
            && 1 === $leaders[0]->getQuantity()
            && $this->numberOf($leaders[0]) === $cardNumber;
    }

    private function numberOf(DeckCard $line): ?string
    {
        $card = $line->getCard();

        return $card instanceof CardOnePiece ? $card->getCardNumber() : null;
    }

    private function line(CardOnePiece $base, OnePieceDeckSection $section, int $quantity): DeckCard
    {
        return (new DeckCard())->setCard($base)->setSection($section->value)->setQuantity($quantity);
    }
}
