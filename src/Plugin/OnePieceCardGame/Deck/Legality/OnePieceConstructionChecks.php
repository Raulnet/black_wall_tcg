<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * The deck-building rules of 5.1.2 that the Règles complètes write as numbers and lists — one-piece E2/3.1.
 *
 * Each line cites the rule read in `document/sections/05-preparation-d-une-partie.md`:
 *
 * - 5.1.2 — « exactement 1 carte Leader, d'un deck de 50 cartes et d'un deck DON!! de 10 cartes » (three lines);
 * - 5.1.2.1 — « des cartes Personnage, des cartes Événement et des cartes Lieu »;
 * - 5.1.2.2 — « Seules des cartes d'une couleur figurant sur la carte Leader peuvent être incluses dans le deck »;
 * - 5.1.2.3 — « pas plus de 4 cartes ayant un numéro de carte identique », counted by card number (ADR 0191).
 *
 * **One kind of the tracked list is applied, the others are not** (⚖️ E2-4, ADR 0193; ADR 0196, hypothesis 1): the
 * copy limit is read from {@see OnePieceCopyLimit}, so ten `OP16-042` pass 5.1.2.3 while the signal of
 * {@see OnePieceOverrideChecks} still asks to check them by hand. `forbids` and `resizes` are not applied; the one
 * statement they cause is that a Leader resizing the DON!! deck turns the DON!! line into a pointer to that signal.
 */
final readonly class OnePieceConstructionChecks
{
    /** 5.1.2 — « exactement 1 carte Leader ». */
    private const LEADER_COUNT = 1;

    /** 5.1.2 — « un deck de 50 cartes ». */
    private const DECK_SIZE = 50;

    /** 5.1.2.1 — the three categories a deck is made of. */
    private const DECK_CATEGORIES = [
        OnePieceCardCategory::Character,
        OnePieceCardCategory::Event,
        OnePieceCardCategory::Stage,
    ];

    public function __construct(private OnePieceCopyLimit $limit)
    {
    }

    /**
     * @param array<string, DeckConstructionOverride> $present the listed cards this deck holds, by number
     *
     * @return list<LegalityCheck>
     */
    public function checks(OnePieceDeckPiles $piles, array $present): array
    {
        return [
            $this->leader($piles),
            $this->deckSize($piles),
            $this->categories($piles),
            $this->colours($piles),
            $this->copies($piles),
            $this->donDeck($piles, $present),
        ];
    }

    private function leader(OnePieceDeckPiles $piles): LegalityCheck
    {
        $count = OnePieceDeckPiles::size($piles->leader);
        $wrong = [];
        foreach ($piles->leader as $line) {
            if ($line['card']->getCategory() !== OnePieceCardCategory::Leader) {
                $wrong[] = (int) $line['card']->getId();
            }
        }
        $label = $wrong === []
            ? sprintf('Carte Leader : %d (exactement %d)', $count, self::LEADER_COUNT)
            : sprintf('Carte Leader : %d carte(s) hors de la catégorie Leader', \count($wrong));

        return new LegalityCheck(
            $label,
            $count === self::LEADER_COUNT && $wrong === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '5.1.2',
            $wrong,
            'leaderCount',
            $count,
            self::LEADER_COUNT,
        );
    }

    private function deckSize(OnePieceDeckPiles $piles): LegalityCheck
    {
        $size = OnePieceDeckPiles::size($piles->main);

        return new LegalityCheck(
            sprintf('Deck : %d cartes (exactement %d)', $size, self::DECK_SIZE),
            $size === self::DECK_SIZE ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '5.1.2',
            [],
            'deckSize',
            $size,
            self::DECK_SIZE,
        );
    }

    private function categories(OnePieceDeckPiles $piles): LegalityCheck
    {
        $wrong = [];
        foreach ($piles->main as $line) {
            if (!\in_array($line['card']->getCategory(), self::DECK_CATEGORIES, true)) {
                $wrong[(string) $line['card']->getCardNumber()] = (int) $line['card']->getId();
            }
        }

        return new LegalityCheck(
            $wrong === []
                ? 'Deck : seulement des Personnages, des Événements et des Lieux'
                : sprintf('Deck : hors des Personnages, Événements et Lieux — %s', implode(', ', array_keys($wrong))),
            $wrong === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '5.1.2.1',
            array_values(array_unique($wrong)),
            'deckCategories',
            \count($wrong),
            0,
        );
    }

    /**
     * 5.1.2.2, with 2.3.5 for a multicoloured card: « considérées comme des cartes possédant chacune de ces couleurs ».
     *
     * A card passes when ONE of its colours is a colour of the Leader (the reading the task asks for). The rulebook's
     * second sentence — « Toute carte de couleur autre que celle(s) figurant sur la carte Leader ne peuvent pas être
     * ajoutées » — read with 2.3.5 could reject that same card; the ambiguity is reported in the task file, not
     * settled here. Without a single Leader there is no colour to compare against: the line is OPEN.
     */
    private function colours(OnePieceDeckPiles $piles): LegalityCheck
    {
        $leader = $piles->leaderCard();
        if ($leader === null) {
            return new LegalityCheck(
                'Couleurs : aucune carte Leader unique à laquelle les comparer',
                LegalityCheck::OPEN,
                '5.1.2.2',
                [],
                'deckColours',
            );
        }
        $allowed = self::colourValues($leader);
        $wrong = [];
        foreach ($piles->main as $line) {
            if (array_intersect(self::colourValues($line['card']), $allowed) === []) {
                $wrong[(string) $line['card']->getCardNumber()] = (int) $line['card']->getId();
            }
        }

        $colours = implode(', ', $allowed);

        return new LegalityCheck(
            $wrong === []
                ? sprintf('Couleurs : toutes du Leader (%s)', $colours)
                : sprintf('Couleurs hors du Leader (%s) — %s', $colours, implode(', ', array_keys($wrong))),
            $wrong === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '5.1.2.2',
            array_values(array_unique($wrong)),
            'deckColours',
            \count($wrong),
            0,
        );
    }

    /**
     * @return list<string>
     */
    private static function colourValues(CardOnePiece $card): array
    {
        return array_map(static fn (OnePieceColor $colour): string => $colour->value, $card->getColors());
    }

    /** 5.1.2.3, by card number with the printings added together; a number without a limit is never over it. */
    private function copies(OnePieceDeckPiles $piles): LegalityCheck
    {
        $counts = OnePieceDeckPiles::countsByNumber($piles->main);
        $limits = $this->limit->ofNumbers(array_map('strval', array_keys($counts)));
        $over = [];
        $unlimited = [];
        foreach ($counts as $number => $copies) {
            $limit = $limits[(string) $number];
            if ($limit === null) {
                $unlimited[] = (string) $number;
            } elseif ($copies > $limit) {
                $over[(string) $number] = $copies;
            }
        }

        return new LegalityCheck(
            self::copiesLabel($over, $unlimited),
            $over === [] ? LegalityCheck::PASS : LegalityCheck::FAIL,
            '5.1.2.3',
            OnePieceDeckPiles::idsOfNumbers($piles->main, array_map('strval', array_keys($over))),
            'copiesByNumber',
            $over === [] ? 0 : max($over),
            OnePieceCopyLimit::MAX_COPIES,
        );
    }

    /**
     * @param array<string, int> $over      the numbers over their limit, with their copies
     * @param list<string>       $unlimited the numbers the tracked list lifts 5.1.2.3 for
     */
    private static function copiesLabel(array $over, array $unlimited): string
    {
        $named = array_map(
            static fn (string $number, int $copies): string => sprintf('%s ×%d', $number, $copies),
            array_map('strval', array_keys($over)),
            $over,
        );
        $label = $over === []
            ? sprintf('Au plus %d cartes par numéro de carte', OnePieceCopyLimit::MAX_COPIES)
            : sprintf('Plus de %d cartes d\'un même numéro — %s', OnePieceCopyLimit::MAX_COPIES, implode(', ', $named));

        return $unlimited === []
            ? $label
            : sprintf('%s ; sans limite : %s (voir son signalement, 5.1.2.4)', $label, implode(', ', $unlimited));
    }

    /**
     * 5.1.2 — the DON!! deck is a fact of the game, never composed by a list (⚖️ E2-2): the line always holds.
     *
     * When the Leader of the list is listed for 5.1.2 (`OP15-058`, schema 1.1, ADR 0195), the line does not assert
     * ten: it is OPEN and points at the signal that quotes the card.
     *
     * @param array<string, DeckConstructionOverride> $present
     */
    private function donDeck(OnePieceDeckPiles $piles, array $present): LegalityCheck
    {
        $leader = $piles->leaderCard();
        $override = $leader === null ? null : ($present[(string) $leader->getCardNumber()] ?? null);
        if ($leader instanceof CardOnePiece && $override !== null && $override->resizesTheDonDeck()) {
            return new LegalityCheck(
                sprintf(
                    'Deck DON!! : la carte Leader %s (%s) en change le nombre — voir son signalement (5.1.2.4)',
                    $override->number,
                    $override->name,
                ),
                LegalityCheck::OPEN,
                '5.1.2',
                [(int) $leader->getId()],
                'donDeckSize',
            );
        }

        return new LegalityCheck(
            sprintf('Deck DON!! : %d cartes (règle, jamais composé par la liste)', OnePieceDeckSection::DON_DECK_SIZE),
            LegalityCheck::PASS,
            '5.1.2',
            [],
            'donDeckSize',
            OnePieceDeckSection::DON_DECK_SIZE,
            OnePieceDeckSection::DON_DECK_SIZE,
        );
    }
}
