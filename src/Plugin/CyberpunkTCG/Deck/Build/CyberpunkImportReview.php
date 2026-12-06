<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssue;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssueReason;
use App\User\Entity\User;

/**
 * The review of a list pasted into the builder, before anything is written, and its application to the deck open
 * there — cyberpunk E4/3.6 (path B of E4/0.1, ADR 0564).
 *
 * **Review** reads the text with {@see CyberpunkDeckListParser} (E4/2.1) and resolves it with
 * {@see CyberpunkDeckImporter::resolve()} (E4/3.2) — the same reading and refusals as `cyberpunk:decks:import`,
 * none rewritten — and WRITES NOTHING. One difference, of the builder and not of the list: **the `# title` line is
 * optional** — the open deck already has a name, so the importer's `untitled` issue is not kept; the title, when there
 * is one, is read and never applied.
 *
 * What the builder's gestures refuse ({@see CyberpunkDeckMutator::refuseMisplaced()}) is said before writing, at its
 * line, only for a line the importer has not already refused: since ADR 0566 the importer refuses a Legend under
 * `Sideboard` as the builder does, so the two say the same and `refusals` stays empty on the lists of today.
 *
 * **Apply** writes the reviewed composition through {@see CyberpunkDeckMutator}, in replacement or in merge
 * ({@see CyberpunkImportMode}), all or nothing: who may write is checked before the review, and a list that is not
 * applicable writes nothing. It never flushes — the caller owns the transaction.
 */
final readonly class CyberpunkImportReview
{
    public function __construct(
        private CyberpunkDeckImporter $importer,
        private CyberpunkDeckMutator $mutator,
        private CyberpunkDeckListParser $parser = new CyberpunkDeckListParser(),
    ) {
    }

    public function review(Game $game, string $text): CyberpunkImportReviewResult
    {
        $list = $this->parser->parse($text);
        $resolution = $this->importer->resolve($list, $game);
        $issues = array_values(array_filter(
            $resolution->issues,
            static fn (CyberpunkDeckImportIssue $issue): bool => CyberpunkDeckImportIssueReason::Untitled
                !== $issue->reason,
        ));
        $refusals = [];
        $refusedLines = array_map(static fn (CyberpunkDeckImportIssue $issue): int => $issue->lineNumber, $issues);
        foreach ($list->lines as $line) {
            $card = \in_array($line->lineNumber, $refusedLines, true) ? null : $resolution->cardOf($line);
            $refusal = null === $card ? null : $this->refusal($card, $line->section);
            if (null !== $refusal) {
                $refusals[] = [
                    'line' => $line->lineNumber,
                    'text' => $line->displayName(),
                    'reason' => $refusal->reason->value,
                    'rule' => $refusal->rule(),
                    'message' => $refusal->getMessage(),
                ];
            }
        }

        $gaps = $list->countGaps();

        return new CyberpunkImportReviewResult($list->title, $issues, $refusals, $gaps, $resolution->lines);
    }

    /**
     * Reviews the list for the deck's game and, when it is applicable, writes it. Returns the review either way.
     *
     * @throws CyberpunkDeckMutationRefused an imported deck, another player's deck — nothing has moved
     */
    public function apply(Deck $deck, User $user, string $text, CyberpunkImportMode $mode): CyberpunkImportReviewResult
    {
        $this->mutator->refuseUnwritable($deck, $user);
        $game = $deck->getGame() ?? throw new \LogicException('A deck under construction belongs to a game.');
        $review = $this->review($game, $text);
        if (!$review->isApplicable()) {
            return $review;
        }
        if (CyberpunkImportMode::Replace === $mode) {
            foreach ($deck->getDeckCards()->toArray() as $row) {
                $card = $row->getCard();
                $key = (int) $card?->getId().'|'.$row->getSection();
                $section = CyberpunkDeckSection::tryFrom((string) $row->getSection());
                if (!isset($review->lines[$key]) && $card instanceof CardCyberpunk && null !== $section) {
                    $this->mutator->write($deck, $user, $card, $section, 0);
                } elseif (!isset($review->lines[$key])) {
                    $deck->removeDeckCard($row)->touch();
                }
            }
        }
        foreach ($review->lines as $line) {
            $section = CyberpunkDeckSection::from($line['section']);
            $held = CyberpunkImportMode::Merge === $mode ? $this->held($deck, $line['card'], $section) : 0;
            $this->mutator->write($deck, $user, $line['card'], $section, $held + $line['quantity']);
        }

        return $review;
    }

    /** What the builder would refuse of this card in this section, or null. */
    private function refusal(CardCyberpunk $card, CyberpunkDeckSection $section): ?CyberpunkDeckMutationRefused
    {
        try {
            $this->mutator->refuseMisplaced($card, $section);
        } catch (CyberpunkDeckMutationRefused $refused) {
            return $refused;
        }

        return null;
    }

    private function held(Deck $deck, CardCyberpunk $card, CyberpunkDeckSection $section): int
    {
        foreach ($deck->getDeckCards() as $row) {
            if ($row->getCard()?->getId() === $card->getId() && $row->getSection() === $section->value) {
                return $row->getQuantity();
            }
        }

        return 0;
    }
}
