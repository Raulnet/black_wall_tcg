<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E14/3.1 — a synthesis the Rust engine PLAYED holds the plugin's guard. The file is written, and held to the
 * byte, by the engine's own test (`native/cyberpunk/src/campaign/tests.rs`): no service is asked here.
 */
final class CyberpunkCampaignPlayedTest extends TestCase
{
    private const string PLAYED = __DIR__ . '/../../../../native/cyberpunk/tests/campaign-vector.json';

    public function test_the_synthesis_the_engine_plays_holds_its_schema_its_order_its_sums_and_its_configuration(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::played();
        $validator = new CyberpunkJsonSchemaValidator();

        self::assertSame([], $validator->validate($configuration, CyberpunkSimulationCampaign::schema()));
        self::assertSame([], (new CyberpunkCampaignSynthesis($validator))->violations($synthesis, $configuration));
        self::assertSame(36, $synthesis['games']);
    }

    public function test_one_count_moved_is_seen(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::played();
        ++$synthesis['opponents'][0]['first']['wins'];

        self::assertNotSame(
            [],
            (new CyberpunkCampaignSynthesis(new CyberpunkJsonSchemaValidator()))->violations($synthesis, $configuration),
        );
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function played(): array
    {
        return json_decode((string) file_get_contents(self::PLAYED), true, 512, \JSON_THROW_ON_ERROR);
    }
}
