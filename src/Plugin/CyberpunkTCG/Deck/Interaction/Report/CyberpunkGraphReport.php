<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Report;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphEdge;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;

/**
 * The graphs of the tracked lists, measured — cyberpunk E5/2.10, for `cyberpunk:interactions:report --graphs` and
 * `--deck`: per deck, its nodes and edges by kind and the time a build takes (the deck's cards compiled from the
 * corpus, then the graph built by a fresh index, averaged over `RUNS` builds); per key of one deck, its providers,
 * its rules and its demanders by name. A time is a measure of this machine, never a threshold.
 */
final readonly class CyberpunkGraphReport
{
    private const int RUNS = 10;

    public function __construct(private string $projectDir)
    {
    }

    /** @return array<string, int|float> the graph's counts and its build times in milliseconds */
    public function measure(CyberpunkDeckPopulation $population): array
    {
        $ids = array_map(static fn ($card): string => $card->cardId, [...$population->legends, ...$population->main]);
        $start = hrtime(true);
        (new CyberpunkPopulationAsts($this->projectDir))->compile($ids);
        $compile = (hrtime(true) - $start) / 1e6;
        $start = hrtime(true);
        for ($run = 0; $run < self::RUNS; ++$run) {
            $graph = CyberpunkDeckInteractions::fromProjectDir($this->projectDir)->of($population);
        }
        $build = (hrtime(true) - $start) / 1e6 / self::RUNS;

        return $graph->counts() + ['compile_ms' => round($compile, 1), 'graph_ms' => round($build, 1)];
    }

    /** @return list<list<string>> one row per key: its family, label, rules, providers and demanders by name */
    public function keys(CyberpunkInteractionGraph $graph): array
    {
        $names = [];
        foreach ($graph->cards as $card) {
            $names[$card->id()] = $card->name.' ×'.$card->copies;
        }
        $rows = [];
        foreach ($graph->keys as $key) {
            $providers = [];
            $demanders = [];
            foreach ($graph->edges as $edge) {
                if ($edge->to === $key->id() && isset($names[$edge->from])) {
                    $providers[] = $names[$edge->from].' ('.implode(', ', $edge->forms).')';
                }
                if (CyberpunkGraphEdge::DEMANDS === $edge->role && $edge->from === $key->id()) {
                    $demanders[] = $names[$edge->to].' ['.implode(', ', $edge->sides).']';
                }
            }
            $rows[] = [
                '`'.$key->key.'`',
                $key->family.($key->rival ? ' (rival)' : '').($key->unfed() ? ' (unfed)' : ''),
                implode(', ', $key->rules),
                \sprintf('%d / %d : %s', $key->providerCards, $key->providerCopies, implode(' ; ', $providers)),
                \sprintf('%d / %d : %s', $key->demanderCards, $key->demanderCopies, implode(' ; ', $demanders)),
            ];
        }

        return $rows;
    }
}
