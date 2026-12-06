<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * The deck analysis of Cyberpunk TCG — cyberpunk E5/3.1, `document/deck-analyse/README.md`.
 *
 * It reads the deck's rows ({@see CyberpunkDeckSections}), builds the population once (the 3 Legends apart, the main
 * deck, never the sideboard — ADR 0592), and returns every KPI of the families in `DeckAnalyseResult::$payloads`
 * ({@see CyberpunkAnalysisPayloads}), `legality` included: the checklist of {@see CyberpunkDeckLegality} copied line
 * by line, so an illegal but readable deck is analysed with its red lines beside its numbers (ADR 0585). The
 * twenty-eight named fields are Riftbound's and stay at their `[]` default (ADR 0205).
 *
 * - `cards` is the composition the KPI were computed on: `legends` and `main`, each `card id => copies` — the
 *   source's card id, every printing merged, because the population is one entry per CARD;
 * - `parameters` echoes the model the numbers were read under: the horizon (turns 1 to 10, ADR 0589) and both
 *   seats (ADR 0591). Neither is the caller's to change: **any parameter is refused**, never echoed.
 *
 * {@see self::algorithmVersion()} carries this algorithm's version AND the CardAst schema's: the analysis reads the
 * CardAst compiled in memory (ADR 0584), so it moves with the compiler, and a stored analysis says which one read it.
 *
 * A refusal — a deck without its 3 Legends or its main deck, or a parameter — is a
 * {@see CyberpunkDeckAnalyseRefused}, the `\RuntimeException` that `app:deck:analyse` reports and skips.
 */
final readonly class CyberpunkDeckAnalyse implements DeckAnalyseInterface
{
    public const string ALGORITHM_VERSION = '1.2';

    /** @var array{horizon: int, seats: list<string>} */
    public const array PARAMETERS = [
        'horizon' => CyberpunkTurnModel::HORIZON,
        'seats' => [CyberpunkSeat::First->value, CyberpunkSeat::Second->value],
    ];

    public function __construct(
        private CyberpunkDeckPopulationBuilder $population,
        private CyberpunkDeckLegality $legality,
        private CyberpunkAnalysisPayloads $payloads,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === CyberpunkGame::SLUG;
    }

    /** `1.2+cardast-1.6`: this algorithm's version, then the CardAst schema the KPI read (ADR 0584). */
    public function algorithmVersion(): string
    {
        return self::ALGORITHM_VERSION.'+cardast-'.CyberpunkCardAstCompiler::SCHEMA_VERSION;
    }

    /**
     * @throws CyberpunkDeckAnalyseRefused
     */
    public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult
    {
        if ([] !== $parameters) {
            throw CyberpunkDeckAnalyseRefused::parameter(\sprintf(
                'Paramètre(s) inconnu(s) de l\'analyse Cyberpunk : %s — elle n\'en lit aucun '
                .'(tours 1 à 10, deux sièges).',
                implode(', ', array_keys($parameters)),
            ));
        }
        $sections = CyberpunkDeckSections::of($deck);
        try {
            $population = $this->population->of($sections);
        } catch (CyberpunkUnreadableDeck $refusal) {
            throw CyberpunkDeckAnalyseRefused::unreadable($refusal);
        }

        return new DeckAnalyseResult(
            cards: self::snapshot($population),
            parameters: self::PARAMETERS,
            payloads: $this->payloads->of($population, $this->legality->checks($deck, $sections)),
        );
    }

    /** @return array<string, array<string, int>> section => card id => copies */
    private static function snapshot(CyberpunkDeckPopulation $population): array
    {
        $snapshot = [];
        foreach ([CyberpunkDeckSection::Legends->value => $population->legends,
            CyberpunkDeckSection::Main->value => $population->main] as $section => $cards) {
            $snapshot[$section] = [];
            foreach ($cards as $card) {
                $snapshot[$section][$card->cardId] = $card->copies;
            }
        }

        return $snapshot;
    }
}
