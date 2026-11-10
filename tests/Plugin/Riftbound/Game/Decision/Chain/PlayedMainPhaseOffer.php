<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;

/**
 * L'offre réelle d'une Main Phase, telle que `OptionGrouper` la lit (E3/2.12), partagée par les tests de `Chain/` qui
 * jouent `PlayedSessionFixture` (2.12, 2.14) : la vue de `MainPhaseViewFactory`, les cartes et cibles de l'offre
 * brute, et la classification réelle (`InteractionIndex.json`). Ce que la 3.6 lira de la copie.
 */
trait PlayedMainPhaseOffer
{
    /**
     * L'offre du siège traduite en vue, et ce que l'offre brute dit des cartes et des cibles.
     *
     * @return array{MainPhaseView, DeclaredCardLookup}
     */
    private function offer(Boardgame $board, int $seat): array
    {
        $offers = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($offers instanceof RiftboundSeatOffer);
        $factory = static::getContainer()->get(MainPhaseViewFactory::class);
        \assert($factory instanceof MainPhaseViewFactory);
        $raw = $offers->legalActions($offers->of($board, $seat));
        $cards = [];
        $targets = [];
        foreach ($raw as $action) {
            if (\is_string($action['instanceId'] ?? null) && \is_string($action['cardId'] ?? null)) {
                $cards[$action['instanceId']] = $action['cardId'];
            }
            $verb = RiftboundTurnActions::parse($action['id'])['verb'] ?? null;
            // un `activate:` porte `abilityIndex`, que la forme déclarée de `legalActions()` ne nomme pas
            /** @var array<string, mixed> $loose */
            $loose = $action;
            $ability = $loose['abilityIndex'] ?? null;
            if (null !== $verb) {
                $targets[$action['id']] = $verb;
            } elseif (\is_int($ability)) {
                $targets[$action['id']] = 'ability-' . $ability;
            }
        }

        return [$factory->build($seat, $raw), new DeclaredCardLookup($cards, [], $targets)];
    }

    private function classification(): ClassificationSection
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $path = $projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json';
        self::assertFileExists($path);
        $payload = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));

        return ClassificationSection::ofIndex($payload);
    }
}
