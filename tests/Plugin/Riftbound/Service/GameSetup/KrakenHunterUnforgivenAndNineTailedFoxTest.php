<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-160, T1** — `Kraken Hunter` (355.13 / 356.4.f / 702.2.b : « *spend any number of buffs as an
 * additional cost. Reduce my cost by [Body] for each buff you spend* »), `Unforgiven` (144.4.a /
 * 144.4.b : « *Move a friendly unit to or from its base* ») et `Nine-Tailed Fox` (190.2.b /
 * 466.2.c.3 : « *When an enemy unit attacks a battlefield you control* », compilé ; le détecteur est
 * tenu par `RiftboundTriggerDetectorTest`).
 */
final class KrakenHunterUnforgivenAndNineTailedFoxTest extends KernelTestCase
{
    /** 3 Energy, 2 [Body]. */
    private const KRAKEN = 'ogn-150-298';

    /**
     * Legend : « *[2], [Exhaust]: Move a friendly unit to or from your base.* » — « *its base* » avant
     * que la galerie ne la réécrive (task-188, `ToOrFromBaseShape#your-base-dune-unite-amie`).
     */
    private const UNFORGIVEN = 'ogn-259-298';

    private const FOX = 'ogn-255-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_kraken_hunter_compiles_an_any_number_spend_that_discounts_per_buff(): void
    {
        $this->skipWithoutArtifacts();

        $cost = $this->compiler()->cardAdditionalCostOf(self::KRAKEN);
        self::assertNotNull($cost);
        self::assertTrue($cost->optional, 'rule 356.2.b');
        self::assertNotNull($cost->costs->spendBuff);
        self::assertTrue($cost->costs->spendBuff->anyNumber, 'rule 355.13');
        self::assertTrue($cost->reducesPerSpentBuff, 'rule 356.4.f : « for each buff you spend »');
        self::assertFalse($cost->reducesPerKill);
        self::assertNotNull($cost->reduction);
        self::assertSame(1, $cost->reduction->power);
        self::assertSame(['body'], $cost->reduction->domains);
    }

    public function test_kraken_hunter_spends_two_buffs_then_stops_and_pays_two_body_less(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:kraken', self::KRAKEN, 0, 0, ZoneId::Hand));

        foreach (['a', 'b', 'c'] as $name) {
            $unit = new CardInstance('p0:' . $name, self::VANILLA, 0, 0, ZoneId::Base);
            if ($name !== 'c') {
                $unit->placeBuff();
            }
            $board->player(0)->base->add($unit);
        }

        $board->player(0)->setEnergy(3);
        $board->player(0)->addPower('body', 2);

        self::assertContains('additional', $this->additionalFormsOf($board, 'p0:kraken'));

        $this->action()->play($board, 0, 'p0:kraken', $this->base($board), 'base', 'additional');

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        self::assertSame(2, $board->suspendedResolution()?->remaining, 'rule 702.3 : une question par unité buffée');
        $ids = array_column($outstanding['actions'], 'id');
        self::assertContains(RiftboundChoiceActions::keepActionId(0), $ids, 'rule 355.13 : s’arrêter est une réponse');

        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        $again = $this->costChoice()->outstanding($board);
        self::assertNotNull($again);
        $this->action()->chooseDiscard($board, 0, $again['actions'][0]['id']);

        self::assertSame(2, $board->chain()->oldestPending()?->buffsSpentForAdditionalCost(), 'rule 702.2.b');
        self::assertFalse($board->findCard('p0:a')?->isBuffed());
        self::assertFalse($board->findCard('p0:b')?->isBuffed());

        $this->payment()->completeActivationCost($board);

        self::assertNotNull($board->player(0)->base->find('p0:kraken'), 'rule 359.2.c');
        self::assertSame(0, $board->player(0)->energy(), 'rule 357.1');
        self::assertSame(2, $board->player(0)->powerAvailable('body'), 'rule 356.4.f : deux [Body] de moins');
    }

    public function test_unforgiven_brings_a_unit_at_a_battlefield_back_to_base_without_asking(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->withUnforgiven();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:out', self::VANILLA, 0, 0, ZoneId::Battlefield));

        $this->activateOn($board, 'p0:out');

        self::assertNull($board->suspendedResolution(), 'rule 144.4.b : la direction découle de la position');
        self::assertNotNull($board->player(0)->base->find('p0:out'), 'rule 144.4.b : vers sa Base');
    }

    public function test_unforgiven_asks_for_a_battlefield_when_the_unit_is_at_its_base(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->withUnforgiven();
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));

        $this->activateOn($board, 'p0:home');

        $locations = $this->action()->pendingLocations($board);
        self::assertNotSame([], $locations, 'rule 144.4.a : depuis sa Base, vers un Battlefield nommé');
        self::assertSame(['battlefield:0', 'battlefield:1'], array_column($locations, 'locationId'), 'rule 355.10.b : aucune Base offerte');

        $this->action()->chooseLocation($board, 0, $locations[1]['id']);
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->battlefieldAt(1)->units->find('p0:home'), 'rule 421.1');
    }

    public function test_nine_tailed_fox_compiles_its_attack_trigger_on_a_controlled_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FOX)->isExecutable, 'rule 190.2.b');

        $listeners = $this->compiler()->listeners(self::FOX);
        self::assertCount(1, $listeners);
        self::assertTrue($listeners[0]->requiresAControlledBattlefield(), 'rule 190.2.b / 740.1.a');
    }

    private function activateOn(Boardgame $board, string $instanceId): void
    {
        $offer = $this->seatOffer()->of($board, 0);
        $this->activate()->activate($board, 0, 'p0:unforgiven', 0, $offer['activations']);

        foreach ($this->action()->pendingTargets($board) as $target) {
            if ($target['instanceId'] === $instanceId) {
                $this->action()->chooseTarget($board, 0, $target['id'], $this->base($board));
                break;
            }
        }

        if ($board->chain()->oldestPending() !== null) {
            $this->payment()->completeActivationCost($board);
        }

        $this->action()->resolve($board);
    }

    private function withUnforgiven(): Boardgame
    {
        $board = $this->mainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::VANILLA, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::VANILLA, 1, 1, ZoneId::Battlefield)),
        ]);
        $board->player(0)->legendZone->add(new CardInstance('p0:unforgiven', self::UNFORGIVEN, 0, 0, ZoneId::LegendZone));
        $board->player(0)->setEnergy(2);

        return $board;
    }

    /** @return list<string> */
    private function additionalFormsOf(Boardgame $board, string $instanceId): array
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return array_keys($play->additionalOptions);
            }
        }

        return [];
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function mainPhase(): Boardgame
    {
        $board = Boardgame::newDuel('m-160-t1', 'Alice', 'Bo', rngSeed: 160, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function activate(): RiftboundActivateAction
    {
        $service = static::getContainer()->get(RiftboundActivateAction::class);
        \assert($service instanceof RiftboundActivateAction);

        return $service;
    }

    private function costChoice(): RiftboundActivationCostChoice
    {
        $service = static::getContainer()->get(RiftboundActivationCostChoice::class);
        \assert($service instanceof RiftboundActivationCostChoice);

        return $service;
    }

    private function payment(): RiftboundPaymentAction
    {
        $service = static::getContainer()->get(RiftboundPaymentAction::class);
        \assert($service instanceof RiftboundPaymentAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::KRAKEN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
