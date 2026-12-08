<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build\Analysis;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckSections;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkAnalysisDrawing;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionMatrix;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionSankey;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkLegalitySummary;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkSynthesis;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandsOut;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;

/**
 * Everything the templates of a Cyberpunk deck's analysis read, assembled ONCE for a deck — cyberpunk E6/4.1
 * (ADR 0633). The builder's drawer (`GET /api/cyberpunk/decks/{id}/analysis/drawing`, prefix `dw-`, layout `tab`) and
 * the deck sheet (its `DeckSheetInterface` provider, layout `column`) go through it: one assembly, two settings.
 *
 * Its inputs come from two instants, as {@see CyberpunkStandsOut} says: the STORED analysis
 * ({@see CyberpunkBuildAnalysis::read()}, nothing computed, `null` without one) for the six families, the head and the
 * four figures; the deck AS IT IS for the interaction graph ({@see CyberpunkBuildInteractions}) and the checklist
 * ({@see CyberpunkDeckLegality}). Its state is the synthesis's: `none`, `stale` or `current`.
 *
 * The family « Interactions » also carries the matrix of cards × keys ({@see CyberpunkInteractionMatrix}) and the
 * nodes and links of the Sankey ({@see CyberpunkInteractionSankey}) — cyberpunk E7/4.1 (ADR 0655): both are prepared
 * from the SAME read of the deck as the table, under `drawing.interactions.matrix` and `drawing.interactions.sankey`.
 *
 * A deck the population cannot read (not its 3 Legends, no main deck) has no graph: {@see CyberpunkUnreadableDeck}
 * is thrown, the caller says it — the route answers it as the analysis's `POST` does.
 */
final readonly class CyberpunkAnalysisDrawingContext
{
    public const string COLUMN = 'column';

    public const string TAB = 'tab';

    public function __construct(
        private CyberpunkBuildAnalysis $analysis,
        private CyberpunkBuildInteractions $interactions,
        private CyberpunkDeckLegality $legality,
        private CyberpunkStandsOut $standsOut,
        private CyberpunkAnalysisDrawing $drawing,
        private CyberpunkSynthesis $synthesis,
        private CyberpunkLegalitySummary $legalitySummary,
        private CyberpunkInteractionMatrix $matrix,
        private CyberpunkInteractionSankey $sankey,
    ) {
    }

    /**
     * @param string $prefix prepended to every anchor (`dw-` in the drawer, `` on the sheet)
     * @param string $layout `column` (the sheet's frame) or `tab` (the drawer's « Summary »)
     *
     * @return array<string, mixed> `deck`, `state`, `analysis`, `seats`, `drawing`, `synthesis`, `legality_summary`,
     *                              `tabs`, `rules_game`, `prefix`, `layout`
     *
     * @throws CyberpunkUnreadableDeck when the population refuses the deck
     */
    public function context(Deck $deck, string $prefix = '', string $layout = self::COLUMN): array
    {
        if (!\in_array($layout, [self::COLUMN, self::TAB], true)) {
            throw new \InvalidArgumentException(sprintf('Unknown layout "%s": column or tab.', $layout));
        }
        $view = $this->analysis->read($deck);
        $interactions = $this->interactions->read($deck);
        $rulesGame = $deck->getGame()?->getId();
        $checks = $this->legality->checks($deck, CyberpunkDeckSections::of($deck));
        /** @var list<array<string, mixed>> $kpis */
        $kpis = \is_array($view['kpis'] ?? null) ? $view['kpis'] : [];
        $lines = $this->standsOut->lines($kpis, $interactions['graph'], $checks);
        $drawing = $this->drawing->draw($view ?? [], $interactions['served']);
        $drawing['interactions']['matrix'] = $this->matrix->matrix($interactions['served']);
        $drawing['interactions']['sankey'] = $this->sankey->sankey($interactions['served']);
        $synthesis = $this->synthesis->synthesis($view, $lines, $drawing['families']);

        return [
            'deck' => ['id' => $deck->getId(), 'revision' => $deck->getRevision()],
            'state' => $synthesis['state'],
            'analysis' => self::meta($view),
            'seats' => array_column($drawing['seats'], 'id'),
            'drawing' => $drawing,
            'synthesis' => $synthesis,
            'legality_summary' => $this->legalitySummary->summary($checks, $rulesGame, $prefix),
            'tabs' => self::tabs($drawing['families'], $synthesis['state'], $prefix),
            'rules_game' => $rulesGame,
            'prefix' => $prefix,
            'layout' => $layout,
        ];
    }

    /**
     * What the screens read of the stored analysis without opening it: its revision, why it is outdated.
     *
     * @param array<string, mixed>|null $view
     *
     * @return array<string, mixed>|null
     */
    private static function meta(?array $view): ?array
    {
        $meta = $view['analysis'] ?? null;
        if (!\is_array($meta)) {
            return null;
        }

        return [
            'analysedRevision' => $meta['analysedRevision'] ?? null,
            'computedAt' => $meta['computedAt'] ?? null,
            'stale' => (bool) ($meta['stale'] ?? false),
            'staleBecause' => \is_array($meta['staleBecause'] ?? null) ? array_values($meta['staleBecause']) : [],
        ];
    }

    /**
     * The tabs of the drawer, in the design's order: « Summary », the families drawn, « Legality ». Without a stored
     * analysis only « Interactions » of the seven is drawn (it reads the deck as it is), so only it is listed.
     *
     * @param list<array<string, mixed>> $families `CyberpunkAnalysisDrawing::draw()['families']`
     *
     * @return list<array{id: string, name: string, count: int|null, anchor: string}>
     */
    private static function tabs(array $families, string $state, string $prefix): array
    {
        $tabs = [['id' => 'summary', 'name' => 'Summary', 'count' => null, 'anchor' => $prefix . 'summary']];
        foreach ($families as $family) {
            $id = (string) $family['id'];
            if (CyberpunkSynthesis::NONE === $state && CyberpunkAnalysisDrawing::INTERACTIONS !== $id) {
                continue;
            }
            $count = $family['count'] ?? null;
            $tabs[] = [
                'id' => $id,
                'name' => (string) $family['name'],
                'count' => \is_int($count) ? $count : null,
                'anchor' => $prefix . 'an-' . $id,
            ];
        }
        $tabs[] = ['id' => 'legal', 'name' => 'Legality', 'count' => null, 'anchor' => $prefix . 'an-legal'];

        return $tabs;
    }
}
