<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkListDomains;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkDeckSignature;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** The campaigns of Cyberpunk TCG as the container builds them, on the HTTP client a test gives. */
final class CampaignProvider
{
    public static function on(HttpClientInterface $http): CyberpunkSimulationCampaign
    {
        $validator = new CyberpunkJsonSchemaValidator();
        $client = new NativeEngineClient($http);

        return new CyberpunkSimulationCampaign(
            $validator,
            new CyberpunkCampaignLists(new CyberpunkDeckSignature(
                new CyberpunkDeckListParser(),
                new CyberpunkListDomains(new CyberpunkPrintedCards(__DIR__ . '/../../../..')),
            )),
            new CyberpunkCampaignSynthesis($validator),
            new CyberpunkNativeGameEngine($client),
            $client,
        );
    }
}
