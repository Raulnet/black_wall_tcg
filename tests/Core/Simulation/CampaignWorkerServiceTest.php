<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Simulation\Message\PlaySimulationCampaign;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Une campagne lancée se joue dès `make start` : le service `worker` consomme la file où elle part, sur la base du service
 * `php`, et se relève seul.
 *
 * Ce test lit la déclaration, il ne démarre rien : un test PHP n'a pas Docker et sa file est en mémoire
 * (`when@test`), l'e2e joue sur une autre base que celle de ce service.
 */
final class CampaignWorkerServiceTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    public function test_the_stack_consumes_the_queue_a_launched_campaign_goes_to(): void
    {
        $messenger = Yaml::parseFile(self::ROOT . '/config/packages/messenger.yaml')['framework']['messenger'];
        $queue = $messenger['routing'][PlaySimulationCampaign::class];
        self::assertArrayHasKey($queue, $messenger['transports']);

        $services = Yaml::parseFile(self::ROOT . '/compose.yaml')['services'];
        $worker = $services['worker'];
        self::assertSame(['php', 'bin/console', 'messenger:consume', $queue], \array_slice($worker['command'], 0, 4));
        self::assertArrayNotHasKey('profiles', $worker, '`make start` ne démarre aucun service à profil');
        self::assertSame('unless-stopped', $worker['restart']);
        self::assertSame($services['php']['environment'], $worker['environment'], 'la même base');
        self::assertSame(['php'], $worker['volumes_from'], 'le même code');
        self::assertArrayHasKey('engine', $worker['depends_on']);
    }
}
