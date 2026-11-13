<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioRunner;
use App\Plugin\Riftbound\Scenario\ScenarioVerdictStatus;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le Sand Soldier d'Azir compte dans les stocks de `meme-coup-deux-positions-b`** (task E3/1.1.1, relevé de la 5.1
 * `#jeton-5-1`).
 *
 * Au tour 3, Viktor (siège 0) a Honest Broker (2 Might) en base, Azir (siège 1) un Sand Soldier (2 Might, jeton
 * synthétique `token:sand_soldier:unit:2`). La projection servait au jeton `types: []`, et la Base ne compte que
 * `types` ∋ `unit` : `base_units` valait `1` et `might` `2`, comme sans lui. Le jeton est une unité (185) : les deux
 * stocks valent `0`. Le verdict du scénario ne bouge pas (`matches`, la même action).
 */
final class ScenarioTokenStocksTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const SCENARIO = __DIR__
        . '/../../../../src/Plugin/Riftbound/Resources/Scenarios/meme-coup-deux-positions-b.json';

    public function testTheSandSoldierInAzirsBaseIsCounted(): void
    {
        $this->importedDecks($this->riftboundGame(), ['utrecht_rq_1_azir', 'utrecht_rq_2_viktor']);
        $runner = static::getContainer()->get(ScenarioRunner::class);
        \assert($runner instanceof ScenarioRunner);

        $outcome = $runner->run((new ScenarioReader())->read(self::SCENARIO));

        self::assertSame(ScenarioVerdictStatus::Matches, $outcome->verdict);
        self::assertSame('play:p0:ogn-246-298:0:base', $outcome->takenAction);
        self::assertSame(0, $outcome->terms['base_units']->value, 'Honest Broker against the Sand Soldier');
        self::assertSame(0, $outcome->terms['might']->value, '2 Might against 2');
    }
}
