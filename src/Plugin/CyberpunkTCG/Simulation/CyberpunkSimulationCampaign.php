<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCpuBehaviour;
use App\Plugin\CyberpunkTCG\Simulation\Combos\CombosAsked;

/**
 * The simulation campaigns of Cyberpunk TCG (cyberpunk E14/1.1, 3.3): their configuration checked — its form,
 * `Resources/Schema/CampaignConfiguration.schema.json`, then the lists it names ({@see CyberpunkCampaignLists}) and the plays
 * ({@see NamedPlays}) —, the campaign played by the Rust service, and its synthesis held to its guard ({@see CyberpunkCampaignSynthesis}) before
 * anybody stores it. The document is `document/engine/campaign.md`.
 *
 * <a id="mcts"></a>
 * **A campaign that searches needs a budget** (cyberpunk E15/3.1, ADR 0913): `search.campaignPlayouts` of the settings it
 * copied, never of the machine as it is now. Without one it is refused when it is played, not when it is created: a
 * configuration is judged without asking the service.
 *
 * **The number of combos it keeps is copied too** ({@see CombosAsked::limit()}, cyberpunk E17/2.3), and the number of
 * counters ({@see CombosAsked::countersLimit()}, cyberpunk E17/2.9).
 */
final readonly class CyberpunkSimulationCampaign implements SimulationCampaignInterface
{
    public const string SCHEMA = __DIR__.'/../Resources/Schema/CampaignConfiguration.schema.json';

    public const string SETTINGS = __DIR__.'/../Resources/Schema/MachineSettings.schema.json';

    /** How many faults of a refused synthesis its message prints. */
    private const int PRINTED = 5;

    public function __construct(
        private CyberpunkJsonSchemaValidator $validator,
        private CyberpunkCampaignLists $lists,
        private CyberpunkCampaignSynthesis $guard,
        private CyberpunkNativeGameEngine $engine,
        private NativeEngineClient $client,
        private CombosAsked $combos,
        private NamedPlays $plays,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function violations(array $configuration): array
    {
        $refused = $this->validator->validate($configuration, self::schema());
        if ([] !== $refused) {
            return $refused;
        }
        $unlisted = $this->lists->violations($configuration);
        $deck = isset($unlisted['$.deck']) ? null : $this->lists->deck($configuration);
        foreach ([$unlisted, $this->plays->violations($configuration, $deck)] as $faults) {
            foreach ($faults as $path => $message) {
                $refused[] = self::violation($path, $message);
            }
        }
        foreach (self::unread($configuration) as $message) {
            $refused[] = self::violation('$.synthesis', $message);
        }

        return $refused;
    }

    /**
     * What a synthesis asks and nothing it asks beside would carry.
     *
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string>
     */
    private static function unread(array $configuration): iterable
    {
        if (SynthesisStarts::isAsked($configuration) && !SynthesisCombos::isAsked($configuration)) {
            yield '`starts` ne se demande qu\'avec `combos` : ses lignes sont les débuts des chaînes écrites';
        }
        if (SynthesisCounters::isAsked($configuration) && !SynthesisCombos::isAsked($configuration)) {
            yield '`counters` ne se demande qu\'avec `combos` : une chaîne dit si elle est aussi un counter';
        }
        if (SynthesisRivalPlays::isAsked($configuration)
            && !(SynthesisStarts::isAsked($configuration) && SynthesisCounters::isAsked($configuration))) {
            yield '`rival_plays` ne se demande qu\'avec `starts`, dont il lit les issues, et `counters`, qui en marque les cartes';
        }
        if (SynthesisUnits::isAsked($configuration) && !SynthesisUnits::hasLines($configuration)) {
            yield '`units` ne se demande qu\'avec `values` ou `combos`, dont il complète les lignes';
        }
        if (SynthesisJourneys::isAsked($configuration) && !SynthesisCombos::isAsked($configuration)) {
            yield '`journeys` ne se demande qu\'avec `combos`, qui en porte l\'échelle et la limite';
        }
        if (SynthesisAfter::isAsked($configuration) && !SynthesisJourneys::isAsked($configuration)) {
            yield '`after` ne se demande qu\'avec `journeys`, dont un pas est le nouveau plan';
        }
        if (SynthesisGains::isAsked($configuration) && !SynthesisCombos::isAsked($configuration)) {
            yield '`gains` ne se demande qu\'avec `combos` : ses sommes sont sur les chaînes écrites';
        }
    }

    public function settings(float $timeout): array
    {
        return $this->client->machine($timeout);
    }

    /** The section of this game in `native_config.json` (`document/engine/native-config.md#ecrire`), whole. */
    public function settingsViolations(array $settings): array
    {
        return $this->validator->validate($settings, self::decoded(self::SETTINGS));
    }

    public function compare(array $one, array $other): array
    {
        return SynthesisComparison::of($one, $other);
    }

    /** Without the rows of its combos, served by position ({@see CampaignCombos}). */
    public function shown(array $synthesis): array
    {
        return CampaignCombos::without($synthesis);
    }

    public function play(
        array $configuration,
        int $seed,
        array $settings,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): PlayedCampaign {
        $refused = $this->violations($configuration);
        if ([] !== $refused) {
            throw new SimulationCampaignRefused($refused);
        }
        $search = self::search($configuration, $settings);
        $deck = $this->lists->deck($configuration);
        $opponents = $this->lists->opponents($configuration);
        $combos = SynthesisCombos::isAsked($configuration)
            ? $this->combos->of(
                CombosAsked::limit($settings),
                SynthesisCounters::isAsked($configuration) ? CombosAsked::countersLimit($settings) : null,
            )
            : null;
        $answer = $this->engine->askWithin(NativeGameRoute::Campaign, [
            'configuration' => $configuration,
            'seed' => $seed,
            'deck' => $deck,
            'opponents' => $opponents,
            ...(null === $search ? [] : ['search' => $search]),
            ...(null === $combos ? [] : ['combos' => $combos]),
        ], $timeout, $progress);
        $synthesis = self::served($answer);
        $faults = $this->guard->violations($synthesis, $configuration);
        if ([] !== $faults) {
            throw new NativeGameEngineFailed(\sprintf(
                "La synthèse rendue ne tient pas (%d écart(s)) :\n%s",
                \count($faults),
                implode("\n", array_map(
                    static fn (array $fault): string => $fault['path'].' : '.$fault['message'],
                    \array_slice($faults, 0, self::PRINTED),
                )),
            ));
        }

        return new PlayedCampaign($synthesis['games'], $synthesis, $answer->peakMemory);
    }

    /**
     * What its searches are given, `null` when no player of it searches.
     *
     * @param array<string, mixed> $configuration
     * @param array<string, mixed> $settings
     *
     * @return array{playouts: int, exploration: float}|null
     *
     * @throws SimulationCampaignRefused [no budget](#mcts)
     */
    private static function search(array $configuration, array $settings): ?array
    {
        $searching = array_search(CyberpunkCpuBehaviour::Mcts->value, $configuration['behaviours'], true);
        if (false === $searching) {
            return null;
        }

        return CyberpunkSearchSettings::of($settings, CyberpunkSearchSettings::CAMPAIGN)
            ?? throw new SimulationCampaignRefused([self::violation(
                '$.behaviours.' . $searching,
                'The behaviour "mcts" needs a budget, and this campaign has none: `search.campaignPlayouts` is null in '
                    . 'its settings (native_config.json).',
            )]);
    }

    /** @return array<string, mixed> the schema, decoded */
    public static function schema(): array
    {
        return self::decoded(self::SCHEMA);
    }

    /** @return array<string, mixed> */
    private static function decoded(string $file): array
    {
        /** @var array<string, mixed> $schema */
        $schema = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return $schema;
    }

    /**
     * @return array<string, mixed> the synthesis
     *
     * @throws SimulationCampaignRefused a list rule 7.3 refuses
     * @throws NativeGameEngineFailed
     */
    private static function served(NativeGameAnswer $answer): array
    {
        $message = (string) ($answer->payload['message'] ?? '');

        return match ($answer->outcome) {
            NativeGameOutcome::Served => $answer->payload,
            NativeGameOutcome::Refused => throw new SimulationCampaignRefused([self::violation('$', $message)]),
            default => throw new NativeGameEngineFailed(\sprintf(
                'Le moteur n\'a pas joué la campagne (%s) : %s',
                (string) ($answer->payload['code'] ?? $answer->outcome->value),
                $message,
            )),
        };
    }

    /** @return array{path: string, schema: string, message: string} */
    private static function violation(string $path, string $message): array
    {
        return ['path' => $path, 'schema' => 'cyberpunk_tcg/campaign-configuration.schema.json', 'message' => $message];
    }
}
