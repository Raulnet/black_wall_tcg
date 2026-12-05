<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The gestures that change a Cyberpunk deck under construction — cyberpunk E4/3.4, the server of the builder's screen
 * (path B of E4/0.1, ADR 0564).
 *
 * Add or remove copies of a card in a section, set its quantity, empty a section or the deck, rename it. **A row is
 * always the card's DEFAULT printing** (ADR 0563): an id of any printing of the deck's game resolves to the default
 * printing of its card, the game first.
 *
 * **It knows the sections, not the legality.** It refuses what breaks the structure of rule 7.3 — a Legend outside
 * `legends`, another card under `legends` ({@see self::refuseMisplaced()}) — and what it cannot write at all
 * ({@see CyberpunkDeckMutationRefusal}). A gesture that makes the deck illegal without breaking a section — a fourth
 * copy, a fourth Legend, two Legends of one name, a card above the RAM Limits, a 51st card — is WRITTEN, and the
 * checklist (E4/3.1) says it fails, as the import writes an illegal list as it is: the default reading of the question
 * this task carries (`docs/tasks/cyberpunk/E4-construction-de-deck/3.4-cyberpunkdeckmutator.md`).
 *
 * **Who may write**: an imported deck is refused (it is derived from `Resources/Decks/`), and so is a deck another
 * user owns; a deck with no owner is shared.
 *
 * **It neither persists nor flushes**: rows join and leave through the deck's collection (`cascade: persist`,
 * `orphanRemoval`), the caller owns the transaction. A gesture that changes something calls `Deck::touch()` once, so
 * the revision moves; a gesture that changes nothing touches nothing. A kept row keeps its id.
 */
final readonly class CyberpunkDeckMutator
{
    private const int NAME_LENGTH = 255;

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Adds `$copies` copies of the card to the section.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function add(Deck $deck, User $user, int $cardId, CyberpunkDeckSection $section, int $copies = 1): void
    {
        $this->refuseUnwritable($deck, $user);
        self::refuseCopies($copies, $cardId);
        $card = $this->card($deck, $cardId);
        $this->write($deck, $user, $card, $section, $this->quantity($deck, $card, $section) + $copies);
    }

    /**
     * Removes `$copies` copies of the card from the section; removing more than it holds removes the row, removing a
     * card it does not hold changes nothing.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function remove(Deck $deck, User $user, int $cardId, CyberpunkDeckSection $section, int $copies = 1): void
    {
        $this->refuseUnwritable($deck, $user);
        self::refuseCopies($copies, $cardId);
        $card = $this->card($deck, $cardId);
        $this->write($deck, $user, $card, $section, max(0, $this->quantity($deck, $card, $section) - $copies));
    }

    /**
     * Sets the quantity of the card in the section; 0 removes it.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function setQuantity(Deck $deck, User $user, int $cardId, CyberpunkDeckSection $section, int $quantity): void
    {
        $this->refuseUnwritable($deck, $user);
        $this->write($deck, $user, $this->card($deck, $cardId), $section, $quantity);
    }

    /**
     * The same on a card already resolved — the import review (E4/3.6) writes the cards it resolved by name. The card
     * must be a card of the deck's game.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function write(
        Deck $deck,
        User $user,
        CardCyberpunk $card,
        CyberpunkDeckSection $section,
        int $quantity,
    ): void {
        $this->refuseUnwritable($deck, $user);
        if ($quantity < 0) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::InvalidQuantity,
                sprintf('A quantity cannot be negative (%d); 0 removes the card.', $quantity),
                $card->getId(),
            );
        }
        if ($card->getGame() !== $deck->getGame()) {
            throw self::unknown((int) $card->getId());
        }
        if ($quantity > 0) {
            $this->refuseMisplaced($card, $section);
        }
        if ($this->writeRow($deck, $card, $section, $quantity)) {
            $deck->touch();
        }
    }

    /**
     * Empties one section, or the whole deck when `$section` is null.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function clear(Deck $deck, User $user, ?CyberpunkDeckSection $section = null): void
    {
        $this->refuseUnwritable($deck, $user);
        $removed = false;
        foreach ($deck->getDeckCards()->toArray() as $row) {
            if (null === $section || $row->getSection() === $section->value) {
                $deck->removeDeckCard($row);
                $removed = true;
            }
        }
        if ($removed) {
            $deck->touch();
        }
    }

    /**
     * Renames the deck, the name trimmed.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function rename(Deck $deck, User $user, string $name): void
    {
        $this->refuseUnwritable($deck, $user);
        $name = trim($name);
        if ('' === $name || mb_strlen($name) > self::NAME_LENGTH) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::InvalidName,
                sprintf('A deck name has 1 to %d characters once trimmed.', self::NAME_LENGTH),
            );
        }
        if ($deck->getName() !== $name) {
            $deck->setName($name);
            $deck->touch();
        }
    }

    /**
     * Who may write: the check every gesture runs first, public so that deleting a deck (E4/4.2) refuses with the
     * same two codes.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function refuseUnwritable(Deck $deck, User $user): void
    {
        if ($deck->isImported()) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::ImportedDeck,
                'This deck is rebuilt from Resources/Decks on every import — duplicate it to edit it.',
            );
        }
        $owner = $deck->getOwner();
        if (null !== $owner && $owner !== $user) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::NotYours,
                'This deck belongs to someone else.',
            );
        }
    }

    /**
     * Rule 7.3 — « 3 Legend cards and a "main deck" of 40-50 non-Legend cards »: a Legend goes under `legends` and
     * nowhere else, `legends` takes nothing but Legends. Public so that the import review (E4/3.6) says, before
     * writing, what the builder would refuse.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    public function refuseMisplaced(CardCyberpunk $card, CyberpunkDeckSection $section): void
    {
        $legend = CyberpunkDeckSection::LEGEND_TYPE === $card->getCardType();
        if ($legend && CyberpunkDeckSection::Legends !== $section) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::LegendOutsideLegends,
                sprintf('%s is a Legend: it goes under Legends only (rule 7.3).', $card->getName()),
                $card->getId(),
            );
        }
        if (!$legend && CyberpunkDeckSection::Legends === $section) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::NotALegend,
                sprintf('%s is not a Legend: it cannot go under Legends (rule 7.3).', $card->getName()),
                $card->getId(),
            );
        }
    }

    /**
     * The default printing of the card whose printing has this id, in the deck's game.
     *
     * @throws CyberpunkDeckMutationRefused
     */
    private function card(Deck $deck, int $cardId): CardCyberpunk
    {
        $printing = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardCyberpunk::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.id = :id')
            ->setParameter('game', $deck->getGame())
            ->setParameter('id', $cardId)
            ->getQuery()
            ->getOneOrNullResult();
        if (!$printing instanceof CardCyberpunk) {
            throw self::unknown($cardId);
        }
        if ($printing->isDefaultPrinting()) {
            return $printing;
        }

        return $this->entityManager->getRepository(CardCyberpunk::class)->findOneBy([
            'game' => $deck->getGame(),
            'sourceCardId' => $printing->getSourceCardId(),
            'defaultPrinting' => true,
        ]) ?? $printing;
    }

    /** @return bool whether the row changed */
    private function writeRow(Deck $deck, CardCyberpunk $card, CyberpunkDeckSection $section, int $quantity): bool
    {
        $row = $this->row($deck, $card, $section);
        if (null === $row) {
            if (0 === $quantity) {
                return false;
            }
            $deck->addDeckCard((new DeckCard())->setCard($card)->setSection($section->value)->setQuantity($quantity));

            return true;
        }
        if ($row->getQuantity() === $quantity) {
            return false;
        }
        0 === $quantity ? $deck->removeDeckCard($row) : $row->setQuantity($quantity);

        return true;
    }

    private function quantity(Deck $deck, CardCyberpunk $card, CyberpunkDeckSection $section): int
    {
        return $this->row($deck, $card, $section)?->getQuantity() ?? 0;
    }

    private function row(Deck $deck, CardCyberpunk $card, CyberpunkDeckSection $section): ?DeckCard
    {
        foreach ($deck->getDeckCards() as $row) {
            if ($row->getCard()?->getId() === $card->getId() && $row->getSection() === $section->value) {
                return $row;
            }
        }

        return null;
    }

    /** @throws CyberpunkDeckMutationRefused */
    private static function refuseCopies(int $copies, int $cardId): void
    {
        if ($copies < 1) {
            throw new CyberpunkDeckMutationRefused(
                CyberpunkDeckMutationRefusal::InvalidQuantity,
                sprintf('A number of copies is at least 1, %d given.', $copies),
                $cardId,
            );
        }
    }

    private static function unknown(int $cardId): CyberpunkDeckMutationRefused
    {
        return new CyberpunkDeckMutationRefused(
            CyberpunkDeckMutationRefusal::UnknownCard,
            sprintf('No card of this deck\'s game has the id %d.', $cardId),
            $cardId,
        );
    }
}
