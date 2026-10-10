<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\LimitedPlayDestination;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-220 T2 bis — `Chronobreak`** (204.2, 355.5, 355.16, 428, 420.3, 412.1, 448.1) : « *As an additional cost to
 * play this, pay any amount of Power. / Banish that many units you control, then for each, its owner plays that unit
 * back to the same location or to their base, ignoring its cost. (You choose the order.)* »
 */
final class RadianceRemainderChronobreakTest extends KernelTestCase
{
    private const CHRONOBREAK = 'rad-140-167';

    /** `Mountain Drake` — une unité. */
    private const UNIT = 'ogn-142-298';

    /** `Altar to Unity` — un Battlefield. */
    private const BATTLEFIELD = 'ogn-275-298';

    public function test_without_a_declared_amount_it_resolves_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::CHRONOBREAK);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNull($compilation->effect, 'X = 0 : « banish zero units, then for each » n’a rien à faire');
        self::assertTrue($this->compiler()->cardAdditionalCostOf(self::CHRONOBREAK)?->chosenAmount, 'rule 204.2');
    }

    public function test_a_declared_amount_banishes_that_many_and_plays_each_back_by_its_owner(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::CHRONOBREAK, [AdditionalCost::Amount->value => true, ChainItem::CHOSEN_AMOUNT => 2])->effect;
        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps);
        self::assertSame(ExecutableEffect::Banish, $effect->steps[0]->effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(2, $requirement->minimum, 'rule 355.5 : « that many », exactement X');
        self::assertSame(2, $requirement->maximum);
        $play = $effect->steps[1]->play;
        self::assertNotNull($play);
        self::assertTrue($play->byOwner, 'rule 412.1 : « its owner plays »');
        self::assertTrue($play->eachBanishedWithTheSource, 'rule 428.3 : « for each »');
        self::assertSame(LimitedPlayDestination::BoundOriginOrBase, $play->destination, '« the same location or their base »');
    }

    public function test_the_amount_is_offered_up_to_the_units_you_control_and_the_pool(): void
    {
        $this->skipWithoutArtifacts();

        $ids = $this->playIds($this->board(power: 3));
        self::assertContains('play:p0:chrono', $ids, 'X = 0, la forme nue');
        self::assertContains('play:p0:chrono:amount.1', $ids);
        self::assertContains('play:p0:chrono:amount.2', $ids);
        self::assertNotContains('play:p0:chrono:amount.3', $ids, 'rule 355.16 : deux unités à désigner');

        $poor = $this->playIds($this->board(power: 1));
        self::assertContains('play:p0:chrono:amount.1', $poor);
        self::assertNotContains('play:p0:chrono:amount.2', $poor, 'rule 358.2 : le pool ne couvre pas [A][A]');
    }

    public function test_two_units_are_banished_then_played_back_where_they_were_or_to_base(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(power: 3);
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $this->action()->play($board, 0, 'p0:chrono', $offer['base'], null, 'amount.2');
        self::assertSame(2, $board->topChainItem()?->choice(ChainItem::CHOSEN_AMOUNT), 'rule 355.15 : X figé');

        foreach (['p0:out', 'p0:home'] as $instanceId) {
            $target = $this->service(RiftboundTargetChoice::class)->outstanding($board, null);
            self::assertNotNull($target, 'rule 355.5 : X désignations');
            $this->action()->chooseTarget(
                $board,
                0,
                RiftboundTargetActions::actionId((int) $target['stepIndex'], $instanceId),
                $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'],
            );
        }

        self::assertSame(1, array_sum($board->player(0)->powerPool()), 'rule 204.2 : [A][A] payés');
        $this->action()->resolve($board);

        $locations = $this->action()->pendingLocations($board);
        self::assertSame(['base', 'battlefield:0'], $this->sorted(array_column($locations, 'locationId')), '« the same location or to their base »');
        $chosen = array_values(array_filter($locations, static fn (array $location): bool => $location['locationId'] === 'battlefield:0'));
        $this->action()->chooseLocation($board, 0, (string) $chosen[0]['id']);
        $this->action()->resumeResolution($board);

        self::assertSame('battlefield:0', $board->locationOf('p0:out'), 'rule 448.1 : là où elle était');
        self::assertSame('base:0', $board->locationOf('p0:home'), 'la Base : une seule case, aucune question');
        self::assertTrue($board->findCard('p0:out')?->isExhausted() ?? false, 'rule 359.2.c : une unité entre épuisée');
        self::assertSame([], $board->player(0)->banishment->cards());
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private function sorted(array $ids): array
    {
        sort($ids);

        return $ids;
    }

    private function board(int $power): Boardgame
    {
        $board = Boardgame::newDuel('m-220-t2', 'Alice', 'Bo', rngSeed: 220, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([new Battlefield(new CardInstance('bf:a', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone), 0)]);
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('fury', $power);
        $board->player(0)->hand->add(new CardInstance('p0:chrono', self::CHRONOBREAK, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:home', self::UNIT, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:out', self::UNIT, 0, 0, ZoneId::Battlefield));

        return $board;
    }

    /** @return list<string> */
    private function playIds(Boardgame $board): array
    {
        $seatOffer = $this->service(RiftboundSeatOffer::class);
        $ids = array_column($seatOffer->legalActions($seatOffer->of($board, 0)), 'id');

        return array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'play:p0:chrono')));
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::CHRONOBREAK) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
