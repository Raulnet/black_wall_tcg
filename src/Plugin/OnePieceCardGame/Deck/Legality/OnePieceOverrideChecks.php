<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

use App\Core\Deck\Legality\LegalityCheck;

/**
 * The signal « à vérifier à la main » for every card of the tracked list the deck holds — one-piece E2/3.1, ⚖️ E2-4.
 *
 * 5.1.2.4: « Les effets liés aux règles de construction du deck sont considérés comme des effets permanents […] qui
 * remplacent les règles de construction ci-dessus. » The plugin compiles no card text, so it cannot apply such an
 * effect; it names the card, quotes the printed sentence and the rule it replaces, and leaves the line OPEN — the
 * other lines are computed WITHOUT the effect, which is why they may fail on a deck the card makes legal. The one
 * exception is the lift of 5.1.2.3 ({@see OnePieceCopyLimit}, ADR 0196): applied by `copiesByNumber`, still signalled.
 *
 * A deck that holds none of the listed cards gets one PASS line, so the absence of a signal is read, not inferred.
 */
final readonly class OnePieceOverrideChecks
{
    public function __construct(private DeckConstructionOverrides $overrides)
    {
    }

    /**
     * The listed cards this deck holds (Leader or deck), by card number.
     *
     * @return array<string, DeckConstructionOverride>
     */
    public function present(OnePieceDeckPiles $piles): array
    {
        return array_intersect_key($this->overrides->byNumber(), array_flip($piles->numbers()));
    }

    /**
     * @param array<string, DeckConstructionOverride> $present
     *
     * @return list<LegalityCheck>
     */
    public function checks(OnePieceDeckPiles $piles, array $present): array
    {
        if ($present === []) {
            return [new LegalityCheck(
                'Aucune carte qui modifie les règles de construction',
                LegalityCheck::PASS,
                '5.1.2.4',
                [],
                'constructionOverrides',
                0,
                0,
            )];
        }

        $checks = [];
        foreach ($present as $override) {
            $checks[] = new LegalityCheck(
                sprintf(
                    'À vérifier à la main : %s (%s) imprime « %s » — remplace %s',
                    $override->number,
                    $override->name,
                    $override->printed,
                    $override->rule,
                ),
                LegalityCheck::OPEN,
                '5.1.2.4',
                OnePieceDeckPiles::idsOfNumbers([...$piles->leader, ...$piles->main], [$override->number]),
                'constructionOverrides',
                $override->number,
            );
        }

        return $checks;
    }
}
