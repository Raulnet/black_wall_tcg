<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCpuBehaviour;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisStarts;

/**
 * A stored campaign as the library of the plays cites it (cyberpunk E17/3.1, `document/playbook/README.md#campagnes`), and
 * why one may not enter it.
 *
 * **Its `id` is computed from what decides its games**, never from its row in the database: two campaigns of the same `id`
 * played the same games.
 *
 * @phpstan-type Cited array{id: string, scenario: string|null, seed: int, deck: string, opponents: list<string>,
 *     behaviours: array{deck: string, opponent: string}, seeds: int,
 *     variants: list<array{deckHand: string|null, opponentHand: string|null, first: string|null}>,
 *     search: array{playouts: int, exploration: float}|null}
 */
final class LibraryCampaign
{
    /** What a fingerprint of the library is taken on (`document/playbook/README.md#bibliotheque`). */
    public const int COMPACT = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR;

    /** What to do of a campaign that may not enter, said wherever one stops a derivation. */
    public const string WAY_OUT = ' Dériver d\'un autre scénario (`--scenario=`), ou supprimer cette campagne de la base.';

    private const int LENGTH = 12;

    /**
     * The lists are read from the synthesis, which names those a signature stood for the day it was played; they and the
     * variants are in the order of the ranks, whatever the order the configuration wrote them in.
     *
     * @param SimulationCampaign $campaign one that has a synthesis
     *
     * @return Cited
     */
    public static function cited(SimulationCampaign $campaign): array
    {
        $configuration = $campaign->getConfiguration();
        $behaviours = $configuration['behaviours'];
        $opponents = array_merge(...array_column($campaign->getSynthesis()['opponents'] ?? [], 'lists'));
        sort($opponents, \SORT_STRING);
        $variants = array_map(static fn (array $variant): array => [
            'deckHand' => $variant['deckHand'],
            'opponentHand' => $variant['opponentHand'],
            'first' => $variant['first'],
        ], $configuration['variants']);
        usort($variants, static fn (array $one, array $other): int => SynthesisRows::compare(
            array_values($one),
            array_values($other),
        ));
        $played = [
            'seed' => $campaign->getSeed(),
            'deck' => $configuration['deck'],
            'opponents' => $opponents,
            'behaviours' => ['deck' => $behaviours['deck'], 'opponent' => $behaviours['opponent']],
            'seeds' => $configuration['seeds'],
            'variants' => $variants,
            'search' => \in_array(CyberpunkCpuBehaviour::Mcts->value, $behaviours, true)
                ? CyberpunkSearchSettings::of($campaign->getSettings() ?? [], CyberpunkSearchSettings::CAMPAIGN)
                : null,
        ];

        return ['id' => self::id($played), 'scenario' => $campaign->getScenario()] + $played;
    }

    /** @param array<string, mixed> $campaign as the library cites it; its `id` and its `scenario` do not count */
    public static function id(array $campaign): string
    {
        $played = array_diff_key($campaign, ['id' => 0, 'scenario' => 0]);

        return substr(hash('sha256', json_encode($played, self::COMPACT)), 0, self::LENGTH);
    }

    /**
     * Why this campaign gives no play to the library, `null` when it does.
     *
     * **One that did not count its `starts` is refused too**: the drifts read without them would be short of some, and
     * nothing would say so (ADR 0932).
     */
    public static function refusal(SimulationCampaign $campaign): ?string
    {
        $configuration = $campaign->getConfiguration();
        $synthesis = $campaign->getSynthesis();
        $behaviours = $configuration['behaviours'];
        $why = match (true) {
            [CyberpunkCpuBehaviour::Mcts->value] !== array_values(array_unique($behaviours)) => \sprintf(
                'jouée par `%s` contre `%s`, et seules celles que `mcts` joue des deux côtés y entrent',
                $behaviours['deck'],
                $behaviours['opponent'],
            ),
            null === $synthesis => 'sans synthèse',
            !SynthesisCombos::isAsked($configuration) => 'elle n\'a pas compté ses chaînes (`combos`)',
            ComboDefinition::Chain !== ComboDefinition::ofFormat($synthesis['format']) => \sprintf(
                'au format %s, elle compte des combos et non des chaînes',
                $synthesis['format'],
            ),
            !SynthesisStarts::isAsked($configuration) => 'sans les issues des débuts (`starts`), des dérives manqueraient',
            default => null,
        };

        return null === $why ? null : \sprintf(
            'La campagne %d (%s, graine %d) n\'entre pas dans la bibliothèque : %s.',
            (int) $campaign->getId(),
            $configuration['deck'],
            $campaign->getSeed(),
            $why,
        );
    }
}
