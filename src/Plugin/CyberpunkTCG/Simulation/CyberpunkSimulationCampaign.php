<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;

/**
 * The simulation campaigns of Cyberpunk TCG (cyberpunk E14/1.1, 3.3): their configuration checked — its form,
 * `Resources/Schema/CampaignConfiguration.schema.json`, then the lists it names ({@see CyberpunkCampaignLists}) —, the
 * campaign played by the Rust service, and its synthesis held to its guard ({@see CyberpunkCampaignSynthesis}) before
 * anybody stores it. The document is `document/engine/campaign.md`.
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
        foreach ($this->lists->violations($configuration) as $path => $message) {
            $refused[] = self::violation($path, $message);
        }

        return $refused;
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

    public function play(array $configuration, int $seed, float $timeout): PlayedCampaign
    {
        $refused = $this->violations($configuration);
        if ([] !== $refused) {
            throw new SimulationCampaignRefused($refused);
        }
        $synthesis = self::served($this->engine->askWithin(NativeGameRoute::Campaign, [
            'configuration' => $configuration,
            'seed' => $seed,
            'deck' => $this->lists->deck($configuration),
            'opponents' => $this->lists->opponents($configuration),
        ], $timeout));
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

        return new PlayedCampaign($synthesis['games'], $synthesis);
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
