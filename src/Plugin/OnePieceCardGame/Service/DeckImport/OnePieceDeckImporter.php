<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Writes a parsed One Piece deck list as an imported `Deck` and its `DeckCard` rows — one-piece E2/3.2.
 *
 * - **A deck belongs to no player** and is marked `imported`: it is derived data, rewritten from its list, and the
 *   builder refuses to edit it (`Deck::$imported`). It is found again by (game, name, imported), so a player's deck of
 *   the same name is never matched.
 * - **A card number resolves into the row of the card's base printing** ({@see OnePieceDeckCardResolver}, ADR 0191);
 *   its section is `leader` when the card's category is Leader (Règles complètes 5.1.2), `main` otherwise
 *   ({@see OnePieceDeckSection}). No line is ever written for the DON!! deck, a fact of the game (⚖️ E2-2).
 * - **One unknown number refuses the whole list**: nothing is written, an existing deck keeps its composition, and
 *   the report names every such line. A deck is never half-imported.
 * - **Idempotent**: the composition is replaced in place — a quantity changed, a line added, a line dropped — and a
 *   composition already identical writes nothing at all ({@see OnePieceDeckImportOutcome::Unchanged}).
 * - **Legality is not its business**: a deck without a Leader, or of sixty cards, imports as written; whether it is
 *   legal is read afterwards (E2/3.1), it does not filter the import. Nor does it write any banlist or format entry,
 *   which are curated by hand.
 *
 * What the parser reported about the file (`ParsedDeckList::$report`) is not read here: the lines it could not read
 * carry no card number to resolve, and saying so belongs to whoever shows that report (E2/4.1).
 *
 * The importer never flushes: the caller owns the transaction boundary, as for the card import.
 */
final class OnePieceDeckImporter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DeckRepository $deckRepository,
        private readonly OnePieceDeckCardResolver $resolver,
    ) {
    }

    public function import(ParsedDeckList $list, Game $game): OnePieceDeckImportResult
    {
        $cards = $this->resolver->resolve(
            $game,
            array_map(static fn (DeckListLine $line): string => $line->cardNumber, $list->lines),
        );
        $unknown = array_values(array_filter(
            $list->lines,
            static fn (DeckListLine $line): bool => !isset($cards[$line->cardNumber]),
        ));
        if ([] !== $unknown) {
            return OnePieceDeckImportResult::refused($list->name, $unknown);
        }
        $wanted = $this->wanted($list, $cards);

        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $list->name, 'imported' => true]);
        if (null === $deck) {
            $deck = (new Deck())->setName($list->name)->setGame($game)->setImported(true);
            $this->entityManager->persist($deck);
            $this->replace($deck, $wanted);

            return OnePieceDeckImportResult::of($deck, OnePieceDeckImportOutcome::Created);
        }
        if ($this->composition($deck) === $this->quantities($wanted)) {
            return OnePieceDeckImportResult::of($deck, OnePieceDeckImportOutcome::Unchanged);
        }
        $this->replace($deck, $wanted);

        return OnePieceDeckImportResult::of($deck, OnePieceDeckImportOutcome::Updated);
    }

    /**
     * @param array<string, CardOnePiece> $cards card number => base printing
     *
     * @return array<string, array{card: CardOnePiece, section: string, quantity: int}> keyed by {@see self::key()}
     */
    private function wanted(ParsedDeckList $list, array $cards): array
    {
        $wanted = [];
        foreach ($list->lines as $line) {
            $card = $cards[$line->cardNumber];
            $section = OnePieceCardCategory::Leader === $card->getCategory()
                ? OnePieceDeckSection::Leader
                : OnePieceDeckSection::Main;
            $wanted[$this->key((int) $card->getId(), $section->value)] = [
                'card' => $card,
                'section' => $section->value,
                'quantity' => $line->quantity,
            ];
        }

        return $wanted;
    }

    /**
     * Replaces the composition IN PLACE: an existing (card, section) row keeps its id and only its quantity moves.
     * Deleting then inserting the same pair would trip `uniq_deck_card_section`, since a flush inserts before it
     * deletes.
     *
     * @param array<string, array{card: CardOnePiece, section: string, quantity: int}> $wanted
     */
    private function replace(Deck $deck, array $wanted): void
    {
        foreach ($deck->getDeckCards()->toArray() as $deckCard) {
            $key = $this->keyOf($deckCard);
            if (!isset($wanted[$key])) {
                $deck->removeDeckCard($deckCard);
                continue;
            }
            if ($deckCard->getQuantity() !== $wanted[$key]['quantity']) {
                $deckCard->setQuantity($wanted[$key]['quantity']);
            }
            unset($wanted[$key]);
        }
        foreach ($wanted as $line) {
            $deck->addDeckCard((new DeckCard())
                ->setCard($line['card'])
                ->setSection($line['section'])
                ->setQuantity($line['quantity']));
        }
    }

    /**
     * @return array<string, int> key => quantity, sorted so that two compositions compare regardless of order
     */
    private function composition(Deck $deck): array
    {
        $composition = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $composition[$this->keyOf($deckCard)] = $deckCard->getQuantity();
        }
        ksort($composition);

        return $composition;
    }

    /**
     * @param array<string, array{card: CardOnePiece, section: string, quantity: int}> $wanted
     *
     * @return array<string, int>
     */
    private function quantities(array $wanted): array
    {
        $quantities = array_map(static fn (array $line): int => $line['quantity'], $wanted);
        ksort($quantities);

        return $quantities;
    }

    private function keyOf(DeckCard $deckCard): string
    {
        return $this->key((int) $deckCard->getCard()?->getId(), (string) $deckCard->getSection());
    }

    private function key(int $cardId, string $section): string
    {
        return $cardId . '|' . $section;
    }
}
