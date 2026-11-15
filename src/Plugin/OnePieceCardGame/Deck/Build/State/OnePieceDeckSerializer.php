<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckVerdict;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Repository\DeckCardRepository;

/**
 * A One Piece deck → {@see OnePieceDeckState}, the builder's state — one-piece E2/3.5.
 *
 * It reads the rows by section as the deck page does (`DeckCardRepository::findByDeckGroupedBySection`), runs the
 * checklist ({@see OnePieceDeckLegality}, E2/3.1) and its verdict ({@see OnePieceDeckVerdict}, E2/2.3) once, and
 * marks each line the `FAIL` checks accuse. It judges nothing itself and writes nothing.
 *
 * An empty deck — no Leader, no card — is serialized: it is the screen's starting state, « Not legal » by its two size
 * checks.
 */
final readonly class OnePieceDeckSerializer
{
    public function __construct(
        private DeckCardRepository $deckCards,
        private OnePieceDeckLegality $legality,
        private OnePieceDeckVerdict $verdict,
        private OnePieceDeckLines $lines,
    ) {
    }

    public function serialize(Deck $deck, ?string $format = null): OnePieceDeckState
    {
        return $this->ofSections($deck, $this->deckCards->findByDeckGroupedBySection($deck), $format);
    }

    /**
     * The same, on rows already read.
     *
     * @param array<string, DeckCard[]> $sections
     */
    public function ofSections(Deck $deck, array $sections, ?string $format = null): OnePieceDeckState
    {
        $checks = array_values($this->legality->checks($deck, $sections, $format));
        $verdict = $this->verdict->of($checks);
        $numberOf = self::numberOf($sections);
        $failing = OnePieceDeckChecklist::failingByNumber($checks, $numberOf);

        $leader = $this->lines->of($sections[OnePieceDeckSection::Leader->value] ?? [], $failing);
        $groups = OnePieceDeckGroups::of($this->lines->of($sections[OnePieceDeckSection::Main->value] ?? [], $failing));

        return new OnePieceDeckState(
            $deck->getId(),
            (string) $deck->getName(),
            $format,
            $leader[0] ?? null,
            $groups,
            OnePieceDeckChecklist::of($checks, $numberOf),
            $verdict,
            OnePieceDeckChecklist::numbers($verdict->culpritCardIds, $numberOf),
            OnePieceDeckText::of((string) $deck->getName(), $leader, OnePieceDeckGroups::flatten($groups)),
        );
    }

    /**
     * Card id → card number, for every row of the deck: the checklist accuses card ids, the screen reads numbers.
     *
     * @param array<string, DeckCard[]> $sections
     *
     * @return array<int, string>
     */
    private static function numberOf(array $sections): array
    {
        $numberOf = [];
        foreach ($sections as $rows) {
            foreach ($rows as $row) {
                $card = $row->getCard();
                if ($card instanceof CardOnePiece && $card->getId() !== null) {
                    $numberOf[$card->getId()] = (string) $card->getCardNumber();
                }
            }
        }

        return $numberOf;
    }
}
