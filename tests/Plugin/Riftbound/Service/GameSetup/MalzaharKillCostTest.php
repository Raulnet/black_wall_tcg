<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\ActivationCostComponent;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationKill;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetExclusion;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-149, tranche 2 — un coût d'activation qui DÉSIGNE sur le Board** (357.2, 429.1.a,
 * {@see ActivationKill}) : `Malzahar, Fanatic` et ses deux compagnes.
 */
final class MalzaharKillCostTest extends KernelTestCase
{
    /** @return iterable<string, array{string}> */
    public static function entering(): iterable
    {
        yield 'Malzahar, Fanatic' => ['ogn-113-298'];
        yield 'Blade of the Ruined King' => ['sfd-178-221'];
        yield 'Escaped Grayback' => ['ven-124-166'];
    }

    #[DataProvider('entering')]
    public function test_the_card_compiles_with_a_designating_kill(string $cardId): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile($cardId);
        self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);

        $activation = $this->compiler()->activations($cardId, 'i-source')[0] ?? null;
        self::assertNotNull($activation);
        self::assertNotNull($activation->costs->kill, '428.1.a — la composante qui désigne');
        self::assertTrue($activation->costs->kill->requirement->excludes?->isSource(), '`#pas-la-source`');
    }

    /** **357.2 — une question, la composante `kill`, publique, et `kill:1` dans `paidWith`.** */
    public function test_the_component_is_asked_once_and_served_publicly(): void
    {
        $costs = new ActivationCosts(new CardCost(0, 0), kill: $this->kill());

        self::assertSame(1, $costs->questionCount());
        self::assertSame(ActivationCostComponent::Kill, $costs->componentDueAt(1));
        self::assertNull($costs->componentDueAt(0));
        self::assertTrue(ActivationCostComponent::Kill->isPublicInformation(), '107.1.d');
        self::assertSame(['kill:1'], $costs->paidWith());
    }

    /** **429.1.a — l'objet ami désigné meurt, et un objet d'en face est refusé.** */
    public function test_the_designated_friendly_object_is_killed(): void
    {
        $game = Boardgame::newDuel('m-149', 'Alice', 'Bo', rngSeed: 149, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $ally = new CardInstance('i-ally', 'ogn-175-298', 0, 0, ZoneId::Base);
        $enemy = new CardInstance('i-enemy', 'ogn-175-298', 1, 1, ZoneId::Base);
        $game->player(0)->base->add($ally);
        $game->player(1)->base->add($enemy);
        $game->suspendResolution(new SuspendedResolution('i-malzahar', 0, 0, 1, SuspensionStage::ActivationCost));

        try {
            $this->playCard()->killForCost($game, 0, 'i-enemy');
            self::fail('740.1.a — un objet d’en face n’est pas « friendly »');
        } catch (TurnRuleViolationException $refused) {
            self::assertSame('428.1.a', $refused->rule);
        }

        $this->playCard()->killForCost($game, 0, 'i-ally');

        self::assertNull($game->locationOf('i-ally'), '428 — l’allié a quitté le Board');
        self::assertTrue($game->suspendedResolution()?->isAnswered());
    }

    private function kill(): ActivationKill
    {
        return new ActivationKill(new TargetRequirement(['unit', 'gear'], TargetController::Friendly, excludes: TargetExclusion::source()));
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read('ogn-113-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
