<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * Cyberpunk E14/4.1 — the settings the API may write are settings the service reads: both sides replay the same
 * cases, this one through the schema of the plugin, the other through the service's own reader
 * (`native/cyberpunk/tests/settings_test.rs`).
 */
final class CyberpunkMachineSettingsTest extends TestCase
{
    private const string CASES = __DIR__ . '/../../../../native/cyberpunk/tests/settings-cases.json';

    public function test_every_case_is_written_or_refused_as_it_says_and_nothing_the_service_refuses_is_written(): void
    {
        $campaigns = CampaignProvider::on(new MockHttpClient());
        $cases = json_decode((string) file_get_contents(self::CASES), true, 512, \JSON_THROW_ON_ERROR);

        self::assertNotSame([], $cases);
        foreach ($cases as ['section' => $section, 'service' => $service, 'api' => $api]) {
            $said = json_encode($section, \JSON_THROW_ON_ERROR);
            self::assertSame($api, [] === $campaigns->settingsViolations($section), $said);
            self::assertTrue($service || !$api, $said);
        }
    }
}
