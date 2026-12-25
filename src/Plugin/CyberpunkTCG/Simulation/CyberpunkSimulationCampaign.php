<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;

/**
 * The simulation campaigns of Cyberpunk TCG (cyberpunk E14/1.1): the form of their configuration,
 * `Resources/Schema/CampaignConfiguration.schema.json`, whose document is `document/engine/campaign.md`.
 *
 * It checks the FORM alone: whether a named list exists, or a signature has a list, is asked when the campaign is played.
 */
final readonly class CyberpunkSimulationCampaign implements SimulationCampaignInterface
{
    public const string SCHEMA = __DIR__.'/../Resources/Schema/CampaignConfiguration.schema.json';

    public function __construct(private CyberpunkJsonSchemaValidator $validator)
    {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function violations(array $configuration): array
    {
        return $this->validator->validate($configuration, self::schema());
    }

    /** @return array<string, mixed> the schema, decoded */
    public static function schema(): array
    {
        /** @var array<string, mixed> $schema */
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);

        return $schema;
    }
}
