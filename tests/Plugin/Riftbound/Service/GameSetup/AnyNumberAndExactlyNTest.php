<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.13 / 356.4.f — « *kill any number of friendly units … Reduce my cost by [Order] for each
 * killed this way* »** (`Commander Ledros`) et **355.8 — « *Give two friendly units each +2 [M]* »**
 * (`Back to Back`) : task-156, T2.
 */
final class AnyNumberAndExactlyNTest extends KernelTestCase
{
    use ServedAnswers;

    /** 6 Energy, 4 [Order]. */
    private const LEDROS = 'ogn-231-298';

    /** « *[Reaction] Give two friendly units each +2 [M] this turn.* » — 3 Energy. */
    private const BACK_TO_BACK = 'ogn-206-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_ledros_compiles_an_any_number_kill_that_discounts_per_death(): void
    {
        $this->skipWithoutArtifacts();

        $cost = $this->compiler()->cardAdditionalCostOf(self::LEDROS);
        self::assertNotNull($cost);
        self::assertTrue($cost->optional);
        self::assertNotNull($cost->costs->kill);
        self::assertTrue($cost->costs->kill->anyNumber, 'rule 355.13');
        self::assertTrue($cost->reducesPerKill, 'rule 356.4.f : « for each killed this way »');
        self::assertNotNull($cost->reduction);
        self::assertSame(1, $cost->reduction->power);
    }

    public function test_ledros_kills_two_then_stops_and_pays_two_order_less(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:ledros', self::LEDROS, 0, 0, ZoneId::Hand));

        foreach (['a', 'b', 'c'] as $name) {
            $board->player(0)->base->add(new CardInstance('p0:' . $name, self::VANILLA, 0, 0, ZoneId::Base));
        }

        $board->player(0)->setEnergy(6);
        $board->player(0)->addPower('order', 4);

        self::assertSame(['additional'], $this->additionalFormsOf($board, 'p0:ledros'));

        $this->action()->play($board, 0, 'p0:ledros', $this->base($board), 'base', 'additional');

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        self::assertSame(3, $board->suspendedResolution()?->remaining, 'rule 355.13 : une question par candidate');
        $ids = array_column($outstanding['actions'], 'id');
        self::assertContains(RiftboundChoiceActions::keepActionId(0), $ids, 'rule 355.13 : s’arrêter est une réponse');
        self::assertSame(['answers' => ['keep']], $this->servedAnswers($board, 0), 'task-172 — le verbe servi');

        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        $again = $this->costChoice()->outstanding($board);
        self::assertNotNull($again);
        $this->action()->chooseDiscard($board, 0, $again['actions'][0]['id']);
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::keepActionId(0));

        self::assertSame(2, $board->player(0)->trash->count(), 'rule 428.2');
        self::assertSame(2, $board->chain()->oldestPending()?->killedForAdditionalCost());

        $this->payment()->completeActivationCost($board);

        self::assertNotNull($board->player(0)->base->find('p0:ledros'), 'rule 359.2.c');
        self::assertSame(0, $board->player(0)->energy(), 'rule 357.1');
        self::assertSame(2, $board->player(0)->powerAvailable('order'), 'rule 356.4.f : deux [Order] de moins');
    }

    public function test_back_to_back_needs_two_friendly_units(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:b2b', self::BACK_TO_BACK, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $board->player(0)->base->add(new CardInstance('p0:one', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:foe', self::VANILLA, 1, 1, ZoneId::Base));

        self::assertFalse($this->isOffered($board, 'p0:b2b'), 'rule 355.8 : deux cibles, une seule candidate');

        $board->player(0)->base->add(new CardInstance('p0:two', self::VANILLA, 0, 0, ZoneId::Base));
        self::assertTrue($this->isOffered($board, 'p0:b2b'));
    }

    public function test_back_to_back_gives_both_designated_units_two_might(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:b2b', self::BACK_TO_BACK, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $one = new CardInstance('p0:one', self::VANILLA, 0, 0, ZoneId::Base);
        $two = new CardInstance('p0:two', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($one);
        $board->player(0)->base->add($two);
        $before = $this->layers()->of($board, $one);

        $this->action()->play($board, 0, 'p0:b2b', $this->base($board));

        foreach (['p0:one', 'p0:two'] as $instanceId) {
            $target = $this->targets()->outstanding($board, null);
            self::assertNotNull($target, 'rule 355.8 : deux désignations');
            $ids = array_column($target['actions'], 'id');
            self::assertNotContains(RiftboundTargetActions::doneId((int) $target['stepIndex']), $ids, 'rule 355.8 : pas d’arrêt avant deux');
            $this->action()->chooseTarget(
                $board,
                0,
                RiftboundTargetActions::actionId((int) $target['stepIndex'], $instanceId),
                $this->base($board),
            );
        }

        $this->action()->resolve($board);

        self::assertSame($before + 2, $this->layers()->of($board, $one), 'rule 355.8');
        self::assertSame($before + 2, $this->layers()->of($board, $two), 'rule 355.8');
    }

    private function layers(): LayersResolver
    {
        $service = static::getContainer()->get(LayersResolver::class);
        \assert($service instanceof LayersResolver);

        return $service;
    }

    private function targets(): RiftboundTargetChoice
    {
        $service = static::getContainer()->get(RiftboundTargetChoice::class);
        \assert($service instanceof RiftboundTargetChoice);

        return $service;
    }

    private function isOffered(Boardgame $board, string $instanceId): bool
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return true;
            }
        }

        return false;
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

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-156-t2', 'Alice', 'Bo', rngSeed: 156, firstPlayerIndex: 0);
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

        if ($reader->read(self::LEDROS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
