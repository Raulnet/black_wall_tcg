<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckList;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListLine;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Writes a parsed Cyberpunk deck list (E4/2.1) as an imported `Deck` and its `DeckCard` rows — cyberpunk E4/3.2.
 *
 * - **A line resolves by `Nom: Sous-titre` to THE card**, attached to its default printing (ADR 0563,
 *   {@see CyberpunkDeckCardResolver}); its section is the one of its heading (`CyberpunkDeckSection`).
 * - **The type is checked against the section** (rule 7.3: three Legend cards, a main deck of non-Legend cards): a
 *   Legend under `Units`, `Gears` or `Programs`, or a card that is not a Legend under `Legends`, refuses the list; so
 *   does a Legend under `Sideboard` (ADR 0566: the sideboard takes Units, Gears and Programs, as the builder does).
 * - **Any issue refuses the whole list**: a list the parser could not read whole (no title, a refused line), a name
 *   that resolves to no card or to several. Nothing is written, an existing deck keeps its composition, and every
 *   issue is reported with its line. A deck is never half-imported.
 * - **Idempotent**: the deck is found again by (game, name, imported) — the game first —, its composition replaced in
 *   place, and a composition already identical writes nothing ({@see CyberpunkDeckImportOutcome::Unchanged}). The same
 *   card on two lines of one section adds up (`DeckCard` is unique per deck, card and section).
 * - **Legality is not its business** (E4/3.1): a deck of 39 cards imports as written. It writes no banlist, no format
 *   entry: those are curated by hand.
 *
 * The importer never flushes: the caller owns the transaction boundary.
 */
final readonly class CyberpunkDeckImporter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DeckRepository $deckRepository,
        private CyberpunkDeckCardResolver $resolver,
    ) {
    }

    public function import(CyberpunkDeckList $list, Game $game): CyberpunkDeckImportResult
    {
        $resolution = $this->resolve($list, $game);
        if ([] !== $resolution->issues || null === $list->title) {
            return CyberpunkDeckImportResult::refused($list->title, $resolution->issues);
        }
        $wanted = $resolution->lines;

        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $list->title, 'imported' => true]);
        if (null === $deck) {
            $deck = (new Deck())->setName($list->title)->setGame($game)->setImported(true);
            $this->entityManager->persist($deck);
            $this->replace($deck, $wanted);

            return CyberpunkDeckImportResult::of($deck, CyberpunkDeckImportOutcome::Created);
        }
        if ($this->composition($deck) === $this->quantities($wanted)) {
            return CyberpunkDeckImportResult::of($deck, CyberpunkDeckImportOutcome::Unchanged);
        }
        $this->replace($deck, $wanted);

        return CyberpunkDeckImportResult::of($deck, CyberpunkDeckImportOutcome::Updated);
    }

    /**
     * The list resolved against the corpus and checked, WITHOUT writing — the first half of {@see self::import()},
     * opened unchanged for the builder's import review (E4/3.6): the same issues, in the same order, and the
     * composition the list asks for when every line resolves to one well-placed card.
     */
    public function resolve(CyberpunkDeckList $list, Game $game): CyberpunkDeckResolution
    {
        $issues = $this->unreadable($list);
        $cards = $this->resolver->resolve(
            $game,
            array_map(static fn (CyberpunkDeckListLine $line): string => $line->displayName(), $list->lines),
        );
        $cardIssues = 0;
        foreach ($list->lines as $line) {
            $issue = $this->issue($line, $cards[CyberpunkDeckCardResolver::key($line->displayName())] ?? []);
            if (null !== $issue) {
                $issues[] = $issue;
                ++$cardIssues;
            }
        }

        return new CyberpunkDeckResolution($issues, $cards, 0 === $cardIssues ? $this->wanted($list, $cards) : []);
    }

    /** @return list<CyberpunkDeckImportIssue> what the parser could not read: no title, its refused lines */
    private function unreadable(CyberpunkDeckList $list): array
    {
        $issues = null === $list->title
            ? [new CyberpunkDeckImportIssue(0, '', CyberpunkDeckImportIssueReason::Untitled)]
            : [];
        foreach ($list->refusals as $refusal) {
            $issues[] = new CyberpunkDeckImportIssue(
                $refusal->lineNumber,
                $refusal->text,
                CyberpunkDeckImportIssueReason::UnreadableLine,
                $refusal->reason->message(),
            );
        }

        return $issues;
    }

    /** @param list<CardCyberpunk> $matches */
    private function issue(CyberpunkDeckListLine $line, array $matches): ?CyberpunkDeckImportIssue
    {
        $reason = match (true) {
            [] === $matches => CyberpunkDeckImportIssueReason::UnknownCard,
            \count($matches) > 1 => CyberpunkDeckImportIssueReason::AmbiguousCard,
            default => $this->misplaced($line->section, $matches[0]),
        };

        return null === $reason ? null : new CyberpunkDeckImportIssue($line->lineNumber, $line->displayName(), $reason);
    }

    /** Rule 7.3: the Legends section holds Legend cards, the main deck non-Legend cards; ADR 0566: so does the side. */
    private function misplaced(CyberpunkDeckSection $section, CardCyberpunk $card): ?CyberpunkDeckImportIssueReason
    {
        $legend = CyberpunkDeckSection::LEGEND_TYPE === $card->getCardType();

        return match (true) {
            CyberpunkDeckSection::Legends === $section && !$legend => CyberpunkDeckImportIssueReason::NotALegend,
            CyberpunkDeckSection::Main === $section && $legend => CyberpunkDeckImportIssueReason::LegendInMainDeck,
            CyberpunkDeckSection::Sideboard === $section && $legend => CyberpunkDeckImportIssueReason::LegendInSideboard,
            default => null,
        };
    }

    /**
     * @param array<string, list<CardCyberpunk>> $cards
     *
     * @return array<string, array{card: CardCyberpunk, section: string, quantity: int}> keyed by {@see self::key()}
     */
    private function wanted(CyberpunkDeckList $list, array $cards): array
    {
        $wanted = [];
        foreach ($list->lines as $line) {
            $card = $cards[CyberpunkDeckCardResolver::key($line->displayName())][0];
            $key = $this->key((int) $card->getId(), $line->section->value);
            $wanted[$key] = [
                'card' => $card,
                'section' => $line->section->value,
                'quantity' => ($wanted[$key]['quantity'] ?? 0) + $line->quantity,
            ];
        }

        return $wanted;
    }

    /**
     * Replaces the composition IN PLACE: an existing (card, section) row keeps its id and only its quantity moves —
     * deleting then inserting the same pair would trip `uniq_deck_card_section`, a flush inserting before it deletes.
     *
     * @param array<string, array{card: CardCyberpunk, section: string, quantity: int}> $wanted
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

    /** @return array<string, int> key => quantity, sorted so that two compositions compare regardless of order */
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
     * @param array<string, array{card: CardCyberpunk, section: string, quantity: int}> $wanted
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
        return $cardId.'|'.$section;
    }
}
