<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphCardNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphEdge;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphRuleNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A deck's interaction graph, ready to serve — cyberpunk E5/3.2, `document/deck-analyse/interactions.md#graphe`.
 *
 * It takes the graph of 2.10 as it is (`CyberpunkInteractionGraph::toArray()`: its keys with their resolved label,
 * family, `rival`, `unfed` and the cards and copies on each side; its edges with their role, sides and origins; its
 * counts) and resolves at the server what a screen cannot know:
 *
 * - each **card** node gets its color, the id, image, page and preview fragment of its default printing
 *   ({@see CyberpunkDefaultPrintings}, as the builder serves them; the preview is what `card-modal.js` opens, 5.7)
 *   and its demands and provisions summed up key by key, read from the graph's edges;
 * - each **rule** node gets the link to its entry in `/rules`, as the checklist of legality does;
 * - each entry of `self_contained` and `unread` gets the card's name.
 *
 * It FOLDS NOTHING: a crowded key keeps every edge, the counts are served beside them, the screen folds. Every list
 * keeps the graph's deterministic order. Pure but for the router.
 */
final readonly class CyberpunkInteractionsView
{
    public function __construct(private UrlGeneratorInterface $urls)
    {
    }

    /**
     * @param array<string, CardCyberpunk> $printings source card id => the printing to show
     *
     * @return array<string, mixed>
     */
    public function view(
        CyberpunkInteractionGraph $graph,
        CyberpunkDeckPopulation $population,
        array $printings,
        int $gameId,
    ): array {
        $graphArray = $graph->toArray();
        $names = [];
        foreach ([...$population->legends, ...$population->main] as $card) {
            $names[$card->cardId] = $card;
        }
        $summary = self::summary($graph->edges);

        return [
            'counts' => $graphArray['counts'],
            'keys' => $graphArray['keys'],
            'cards' => array_map(
                fn (CyberpunkGraphCardNode $node): array => $this->card($node, $names, $printings, $summary),
                $graph->cards,
            ),
            'rules' => array_map(
                fn (CyberpunkGraphRuleNode $node): array => $node->toArray() + ['path' => $this->urls->generate(
                    'app_rule_show',
                    ['index' => $node->rule, 'game' => $gameId],
                )],
                $graph->rules,
            ),
            'edges' => $graphArray['edges'],
            'self_contained' => self::named($graph->selfContained, $names),
            'unread' => self::named($graph->unread, $names),
        ];
    }

    /**
     * @param array<string, CyberpunkPopulationCard>                                     $names
     * @param array<string, CardCyberpunk>                                               $printings
     * @param array<string, array{demands: list<array<string, mixed>>, provides: list<array<string, mixed>>}> $summary
     *
     * @return array<string, mixed>
     */
    private function card(CyberpunkGraphCardNode $node, array $names, array $printings, array $summary): array
    {
        $printing = $printings[$node->cardId] ?? null;
        $id = null === $printing ? null : $printing->getId();

        return $node->toArray() + [
            'color' => ($names[$node->cardId] ?? null)?->color?->value,
            'printing_id' => $id,
            'image' => $printing?->getImgUrl(),
            'path' => null === $id ? null : $this->urls->generate('app_card_show', ['id' => $id]),
            'preview' => null === $id ? null : $this->urls->generate('app_card_preview', ['id' => $id]),
            'demands' => $summary[$node->id()]['demands'] ?? [],
            'provides' => $summary[$node->id()]['provides'] ?? [],
        ];
    }

    /**
     * What each card demands and provides, key by key, in the edges' order: a demand with the sides it is about, a
     * provision with how the card provides it.
     *
     * @param list<CyberpunkGraphEdge> $edges
     *
     * @return array<string, array{demands: list<array<string, mixed>>, provides: list<array<string, mixed>>}>
     */
    private static function summary(array $edges): array
    {
        $summary = [];
        foreach ($edges as $edge) {
            if (CyberpunkGraphEdge::DEMANDS === $edge->role) {
                $summary[$edge->to]['demands'][] = ['key' => substr($edge->from, 4), 'sides' => $edge->sides];
            } elseif (str_starts_with($edge->from, 'card:')) {
                $summary[$edge->from]['provides'][] = ['key' => substr($edge->to, 4), 'origins' => $edge->origins];
            }
        }

        return array_map(static fn (array $card): array => [
            'demands' => $card['demands'] ?? [],
            'provides' => $card['provides'] ?? [],
        ], $summary);
    }

    /**
     * @param list<array{card: string, key: string, printed: string}|array{card: string, reason: string, key: string, printed: string, need: string}> $rows
     * @param array<string, CyberpunkPopulationCard> $names
     *
     * @return list<array<string, string>>
     */
    private static function named(array $rows, array $names): array
    {
        return array_map(
            static fn (array $row): array => [
                'card' => $row['card'],
                'name' => isset($names[$row['card']]) ? $names[$row['card']]->name : $row['card'],
            ] + $row,
            $rows,
        );
    }
}
