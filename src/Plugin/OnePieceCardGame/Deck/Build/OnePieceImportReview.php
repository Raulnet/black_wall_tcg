<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListForm;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssue;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListLine;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListWithoutName;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckCardResolver;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Plugin\OnePieceCardGame\Service\DeckImport\ParsedDeckList;
use App\User\Entity\User;

/**
 * The review of a deck list pasted into the builder, before anything is written — one-piece E2/3.6 (design
 * specification §7) — and its application to a deck under construction.
 *
 * **Review** reads the text with {@see OnePieceDeckListParser} (E2/2.1, both forms) and resolves its numbers with
 * {@see OnePieceDeckCardResolver} (E2/3.2), and WRITES NOTHING: no deck, no row, no flush. It renders a
 * {@see OnePieceImportReviewResult}, diagnostic by diagnostic at their line or element.
 *
 * - **The `# name` line is optional in the line form**: the deck already has a name. A line list without one is read
 *   by prefixing a neutral name line, every position shifted back by one — the parser is NOT changed, so
 *   `onepiece:decks:import` keeps refusing a file without a name. In the JSON-array form the first element is still
 *   the name (it is the site's format): read, reported, never applied.
 * - **Not applicable**: any refusal of the parser, a number the game does not hold, more than one Leader copy, a list
 *   naming no card, a JSON list the parser cannot read. A list with no Leader IS applicable: the deck ends without a
 *   Leader and the builder reopens its step zero. Legality is not read here (E2/3.1): a 60-card list applies.
 *
 * **Apply** replaces the deck's composition with the reviewed list, through {@see OnePieceDeckMutator} and hence with
 * its refusals (an imported deck, another player's deck), all or nothing: every refusal fires before the first row
 * moves. It never flushes — the caller owns the transaction.
 */
final class OnePieceImportReview
{
    /** The name line prefixed to a line list that has none; never read back. */
    private const NEUTRAL_NAME = "# (review)\n";

    public function __construct(
        private readonly OnePieceDeckCardResolver $resolver,
        private readonly OnePieceDeckMutator $mutator,
        private readonly OnePieceDeckListParser $parser = new OnePieceDeckListParser(),
    ) {
    }

    public function review(Game $game, string $text): OnePieceImportReviewResult
    {
        $text = str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;
        $json = str_starts_with(ltrim($text), '[');
        try {
            [$list, $offset] = $this->parse($text, $json);
        } catch (DeckListWithoutName) {
            return new OnePieceImportReviewResult(DeckListForm::JsonArray, null, [OnePieceImportDiagnostic::ofList(
                OnePieceImportDiagnosticKind::UnreadableList,
                DeckListForm::JsonArray,
                'the list is not a JSON array whose first element is the deck name',
            )], []);
        }

        return $this->diagnose($game, $list, $offset);
    }

    /**
     * Replaces the composition of `$deck` with the list, when the review says it applies; otherwise writes nothing.
     * The deck keeps its name. Returns the review either way.
     *
     * @throws OnePieceDeckMutationRefused an imported deck, another player's deck — nothing has moved
     */
    public function apply(Deck $deck, User $user, string $text): OnePieceImportReviewResult
    {
        $game = $deck->getGame() ?? throw new \LogicException('A deck under construction belongs to a game.');
        $review = $this->review($game, $text);
        if ($review->isApplicable()) {
            $this->replace($deck, $user, $review);
        }

        return $review;
    }

    /**
     * @return array{ParsedDeckList, int} the list, and how many lines the review prefixed
     */
    private function parse(string $text, bool $json): array
    {
        try {
            return [$this->parser->parse($text), 0];
        } catch (DeckListWithoutName $withoutName) {
            if ($json) {
                throw $withoutName;
            }

            return [$this->parser->parse(self::NEUTRAL_NAME . $text), 1];
        }
    }

    private function diagnose(Game $game, ParsedDeckList $list, int $offset): OnePieceImportReviewResult
    {
        $byNumber = [];
        foreach ($list->lines as $line) {
            $byNumber[$line->cardNumber] = $line;
        }
        $diagnostics = array_map(
            static fn (DeckListIssue $issue): OnePieceImportDiagnostic => OnePieceImportDiagnostic::ofIssue(
                $issue,
                $list->form,
                $byNumber,
                $offset,
            ),
            $list->report->issues,
        );
        $cards = $this->resolver->resolve($game, array_keys($byNumber));
        $lines = [];
        foreach ($list->lines as $line) {
            $card = $cards[$line->cardNumber] ?? null;
            if (null === $card) {
                $diagnostics[] = OnePieceImportDiagnostic::unknownCard($line, $list->form, $offset);
                continue;
            }
            $lines[] = $this->line($line, $card, $offset);
        }
        $diagnostics = [...$diagnostics, ...$this->leaders($lines, $list->form)];
        usort($diagnostics, static fn (OnePieceImportDiagnostic $a, OnePieceImportDiagnostic $b): int => $a->position
            <=> $b->position);
        if ([] === $list->lines && [] === $list->report->refusals()) {
            array_unshift($diagnostics, OnePieceImportDiagnostic::ofList(
                OnePieceImportDiagnosticKind::EmptyList,
                $list->form,
                'the list names no card',
            ));
        }

        return new OnePieceImportReviewResult($list->form, 0 === $offset ? $list->name : null, $diagnostics, $lines);
    }

    private function line(DeckListLine $line, CardOnePiece $card, int $offset): OnePieceImportReviewLine
    {
        return new OnePieceImportReviewLine(
            $line->cardNumber,
            (string) $card->getName(),
            $line->quantity,
            OnePieceCardCategory::Leader === $card->getCategory()
                ? OnePieceDeckSection::Leader
                : OnePieceDeckSection::Main,
            $line->line - $offset,
        );
    }

    /**
     * One diagnostic on every Leader line when the list holds more than one Leader copy (5.1.2).
     *
     * @param list<OnePieceImportReviewLine> $lines
     *
     * @return list<OnePieceImportDiagnostic>
     */
    private function leaders(array $lines, DeckListForm $form): array
    {
        $leaders = array_values(array_filter(
            $lines,
            static fn (OnePieceImportReviewLine $line): bool => OnePieceDeckSection::Leader === $line->section,
        ));
        $copies = array_sum(array_map(static fn (OnePieceImportReviewLine $line): int => $line->quantity, $leaders));
        if ($copies <= 1) {
            return [];
        }

        return array_map(
            static fn (OnePieceImportReviewLine $line): OnePieceImportDiagnostic
                => OnePieceImportDiagnostic::severalLeaders($line, $form, $copies),
            $leaders,
        );
    }

    /**
     * Removals first — a stale Leader card misfiled in `main` first of all, since the mutator refuses to count
     * one —, then the quantities, then the Leader: the first call already checks who may write, so every refusal
     * fires before a row moves. A row kept keeps its id (no delete-then-insert of the same card and section in one
     * flush). Each write touches the deck: the revision moves once per write that changes something.
     */
    private function replace(Deck $deck, User $user, OnePieceImportReviewResult $review): void
    {
        $wanted = [];
        foreach ($review->of(OnePieceDeckSection::Main) as $line) {
            $wanted[$line->cardNumber] = $line->quantity;
        }
        foreach ($this->staleNumbers($deck, $wanted) as $number) {
            $this->mutator->setQuantity($deck, $user, $number, 0);
        }
        foreach ($wanted as $number => $quantity) {
            $this->mutator->setQuantity($deck, $user, $number, $quantity);
        }
        $leader = $review->leader();
        if (null === $leader) {
            $this->mutator->removeLeader($deck, $user);
        } else {
            $this->mutator->setLeader($deck, $user, $leader->cardNumber);
        }
    }

    /**
     * The card numbers of the `main` section the list no longer names, Leader cards first.
     *
     * @param array<string, int> $wanted
     *
     * @return list<string>
     */
    private function staleNumbers(Deck $deck, array $wanted): array
    {
        $stale = [];
        foreach ($deck->getDeckCards() as $row) {
            $card = $row->getCard();
            if (!$card instanceof CardOnePiece || OnePieceDeckSection::Main->value !== $row->getSection()) {
                continue;
            }
            $number = (string) $card->getCardNumber();
            if (!isset($wanted[$number])) {
                $stale[$number] = OnePieceCardCategory::Leader === $card->getCategory() ? 0 : 1;
            }
        }
        asort($stale);

        return array_keys($stale);
    }
}
