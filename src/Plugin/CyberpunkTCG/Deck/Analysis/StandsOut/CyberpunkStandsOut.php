<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAstKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCompositionKpi;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphCardNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphEdge;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphKeyNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;

/**
 * « What stands out » of a Cyberpunk deck — cyberpunk E6/2.1 (ADR 0635, ADR 0636): a short list of FACTS, the same
 * sorts from one deck to the next, and never a verdict. Pure: no database, no network, no clock — it receives what
 * is already served and computes no KPI.
 *
 * The lines, in this order and no other:
 *
 * 1. Units, Programs, Gears, Sell Tag at the HIGHEST of the corpus, one line ({@see CyberpunkCorpusExtremes});
 * 2. the same at the LOWEST;
 * 3. one line per key of the interaction graph that nothing provides (`unfed`), with the cards that ask for it;
 * 4. the RAM used to the limit — one line when at least one colour has a margin of 0 (`ram_profile`), its colours
 *    with their highest RAM used and their limit; a limit of the rule (7.3.4), not a chosen number;
 * 5. one line per checklist line that fails or is to be checked, with its rule ({@see CyberpunkChecklistLines});
 * 6. one line naming the cards whose text is `partial` or `unparsed` (`ast_status`).
 *
 * Its inputs come from two instants, and that is said rather than hidden: lines 1, 2, 4 and 6 read the STORED
 * analysis as `CyberpunkBuildAnalysisView` serves it (`kpis`), line 3 the graph of the deck AS IT IS, line 5 the
 * checklist the caller computed. A deck without any of these facts has an empty list.
 */
final readonly class CyberpunkStandsOut
{
    /** The statuses of `ast_status` a line names: a text partly read, or not read. */
    private const array NOT_FULLY_COMPILED = ['partial', 'unparsed'];

    public function __construct(
        private CyberpunkCorpusExtremes $extremes = new CyberpunkCorpusExtremes(),
        private CyberpunkChecklistLines $checklist = new CyberpunkChecklistLines(),
    ) {
    }

    /**
     * @param list<array<string, mixed>> $kpis   the served KPI of the analysis (`id`, `payload`, `positions`)
     * @param CyberpunkInteractionGraph|null $graph the deck's interaction graph, null when none is given
     * @param array<LegalityCheck>       $checks the deck's checklist, in its order of display
     *
     * @return list<CyberpunkStandOutLine>
     */
    public function lines(array $kpis, ?CyberpunkInteractionGraph $graph, array $checks): array
    {
        return [
            ...$this->extremes->lines($kpis),
            ...(null === $graph ? [] : self::gaps($graph)),
            ...self::ram(self::payload($kpis, CyberpunkCompositionKpi::RAM_PROFILE)),
            ...$this->checklist->lines($checks),
            ...self::text(self::payload($kpis, CyberpunkAstKpi::AST_STATUS)),
        ];
    }

    /** @return list<CyberpunkStandOutLine> */
    private static function gaps(CyberpunkInteractionGraph $graph): array
    {
        $cards = [];
        foreach ($graph->cards as $card) {
            $cards[$card->id()] = $card;
        }
        $lines = [];
        foreach ($graph->keys as $key) {
            if ($key->unfed()) {
                $lines[] = self::gap($key, self::demanders($graph->edges, $key, $cards));
            }
        }

        return $lines;
    }

    /** @param list<CyberpunkGraphCardNode> $demanders */
    private static function gap(CyberpunkGraphKeyNode $key, array $demanders): CyberpunkStandOutLine
    {
        return new CyberpunkStandOutLine(
            CyberpunkStandOutKind::Gap,
            $key->label.' — nothing provides it',
            'asked by '.implode(' · ', array_map(
                static fn (CyberpunkGraphCardNode $card): string => $card->name.' ×'.$card->copies,
                $demanders,
            )),
            CyberpunkStandOutFamily::Interactions,
            [
                'key' => $key->key,
                'label' => $key->label,
                'key_family' => $key->family,
                'cards' => array_map(static fn (CyberpunkGraphCardNode $card): array => [
                    'card_id' => $card->cardId,
                    'name' => $card->name,
                    'copies' => $card->copies,
                ], $demanders),
            ],
        );
    }

    /**
     * The cards a key's `demands` edges lead to, in the edges' order.
     *
     * @param list<CyberpunkGraphEdge>              $edges
     * @param array<string, CyberpunkGraphCardNode> $cards
     *
     * @return list<CyberpunkGraphCardNode>
     */
    private static function demanders(array $edges, CyberpunkGraphKeyNode $key, array $cards): array
    {
        $demanders = [];
        foreach ($edges as $edge) {
            if (CyberpunkGraphEdge::DEMANDS === $edge->role && $edge->from === $key->id() && isset($cards[$edge->to])) {
                $demanders[$edge->to] = $cards[$edge->to];
            }
        }

        return array_values($demanders);
    }

    /**
     * @param array<mixed>|null $payload the stored `ram_profile`
     *
     * @return list<CyberpunkStandOutLine>
     */
    private static function ram(?array $payload): array
    {
        $colors = [];
        foreach (\is_array($payload['colors'] ?? null) ? $payload['colors'] : [] as $color => $row) {
            if (\is_array($row) && 0 === ($row['margin'] ?? null)) {
                $colors[] = ['color' => (string) $color, 'used' => $row['max_used'], 'limit' => $row['limit']];
            }
        }
        if ([] === $colors) {
            return [];
        }

        return [new CyberpunkStandOutLine(
            CyberpunkStandOutKind::Note,
            'RAM used to the limit',
            implode(' · ', array_map(
                static fn (array $c): string => \sprintf('%s %s / %s', $c['color'], $c['used'], $c['limit']),
                $colors,
            )).' · margin 0',
            CyberpunkStandOutFamily::Legends,
            ['colors' => $colors],
        )];
    }

    /**
     * @param array<mixed>|null $payload the stored `ast_status`
     *
     * @return list<CyberpunkStandOutLine>
     */
    private static function text(?array $payload): array
    {
        $cards = [];
        foreach (\is_array($payload['not_complete'] ?? null) ? $payload['not_complete'] : [] as $row) {
            if (\is_array($row) && \in_array($row['status'] ?? null, self::NOT_FULLY_COMPILED, true)) {
                $cards[] = [
                    'card_id' => (string) ($row['card_id'] ?? ''),
                    'name' => (string) ($row['name'] ?? ''),
                    'copies' => (int) ($row['copies'] ?? 0),
                    'section' => (string) ($row['section'] ?? ''),
                    'status' => (string) $row['status'],
                ];
            }
        }
        if ([] === $cards) {
            return [];
        }

        return [new CyberpunkStandOutLine(
            CyberpunkStandOutKind::Note,
            'Text not fully compiled',
            implode(' · ', array_map(
                static fn (array $c): string => \sprintf('%s ×%d (%s)', $c['name'], $c['copies'], $c['status']),
                $cards,
            )),
            CyberpunkStandOutFamily::Effects,
            ['cards' => $cards],
        )];
    }

    /**
     * @param list<array<string, mixed>> $kpis
     *
     * @return array<mixed>|null
     */
    private static function payload(array $kpis, string $id): ?array
    {
        foreach ($kpis as $entry) {
            if (($entry['id'] ?? null) === $id && \is_array($entry['payload'] ?? null)) {
                return $entry['payload'];
            }
        }

        return null;
    }
}
