<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

use App\Core\Contract\DeckSheetInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckSections;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkLegalitySummary;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkAnalysisDrawingContext;

/**
 * The pieces of a Cyberpunk TCG deck's sheet (`/decks/{id}`) — cyberpunk E6/5.2, after the design (`SHEET` of the
 * kit, ADR 0629, ADR 0630, ADR 0643), through the Core's contract (ADR 0634): the sticky bar of the families above the
 * list, the head of the analysis and its seven families below it, the folded legality and the synthesis in the
 * column, the analysis layer and the sheet's module.
 *
 * The sheet arrives DRAWN (ADR 0633): the context is {@see CyberpunkAnalysisDrawingContext::context()} with no prefix
 * and the `column` layout, the stored analysis read and nothing computed — no request is made on load. Its state is
 * the drawing's (`none`, `stale`, `current`), plus `unreadable`: a deck the population cannot read (not its 3
 * Legends, no main deck) has no graph and no analysis, so the context carries the refusal in the server's words and
 * the legality alone — never a figure.
 *
 * Autoconfigured by the contract's tag (`app.deck_sheet`): `DeckSheetService` hands it out for the game whose slug is
 * {@see CyberpunkGame::SLUG}, and nothing for any other.
 */
final readonly class CyberpunkDeckSheet implements DeckSheetInterface
{
    public const string UNREADABLE = 'unreadable';

    private const string DIR = 'deck/cyberpunk_tcg/';

    public function __construct(
        private CyberpunkAnalysisDrawingContext $drawing,
        private CyberpunkDeckLegality $legality,
        private CyberpunkLegalitySummary $legalitySummary,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === CyberpunkGame::SLUG;
    }

    /** @return array<string, string> one template per slot of `DeckSheetSlot` */
    public function templates(): array
    {
        return [
            'above_list' => self::DIR . 'sheet/_nav.html.twig',
            'below_list' => self::DIR . 'sheet/_analysis.html.twig',
            'legality' => self::DIR . 'analysis/_legality.html.twig',
            'aside' => self::DIR . 'sheet/_aside.html.twig',
            'stylesheets' => self::DIR . 'sheet/_stylesheets.html.twig',
            'javascripts' => self::DIR . 'sheet/_javascripts.html.twig',
        ];
    }

    /**
     * @return array<string, mixed> the drawing context of cyberpunk E6/4.1 (prefix ``, layout `column`) and `refusal`
     *                              (`null`), or, for a deck the population cannot read, the same keys with the state
     *                              `unreadable`, no drawing, no synthesis, and the refusal
     */
    public function context(Deck $deck): array
    {
        try {
            return $this->drawing->context($deck) + ['refusal' => null];
        } catch (CyberpunkUnreadableDeck $unreadable) {
            return $this->unreadable($deck, $unreadable);
        }
    }

    /** @return array<string, mixed> */
    private function unreadable(Deck $deck, CyberpunkUnreadableDeck $unreadable): array
    {
        $rulesGame = $deck->getGame()?->getId();
        $checks = $this->legality->checks($deck, CyberpunkDeckSections::of($deck));

        return [
            'deck' => ['id' => $deck->getId(), 'revision' => $deck->getRevision()],
            'state' => self::UNREADABLE,
            'analysis' => null,
            'seats' => [],
            'drawing' => null,
            'synthesis' => null,
            'legality_summary' => $this->legalitySummary->summary($checks, $rulesGame),
            'tabs' => [],
            'rules_game' => $rulesGame,
            'prefix' => '',
            'layout' => CyberpunkAnalysisDrawingContext::COLUMN,
            // The rule is the one the analysis's `POST` names for the same refusal (cyberpunk E5/4.3).
            'refusal' => ['message' => $unreadable->getMessage(), 'reason' => $unreadable->reason->value, 'rule' => '7.3'],
        ];
    }
}
