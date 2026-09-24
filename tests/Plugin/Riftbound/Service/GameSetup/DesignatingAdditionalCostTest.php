<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCostComponent;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **356.2 — la famille des coûts additionnels de carte, du plus simple au plus contraint** (task-156,
 * T1) : `Clockwork Keeper` (une ressource et une conséquence, 356.4.f.1 / 359.2.b), `Meditation`
 * (un objet ami PRÊT désigné puis épuisé, 414.4) et `Cruel Patron` (un Kill OBLIGATOIRE, 204.2.a).
 */
final class DesignatingAdditionalCostTest extends KernelTestCase
{
    /** « *As you play me, you may pay [C] as an additional cost. If you do, draw 1.* » — 2 Energy. */
    private const KEEPER = 'ogn-044-298';

    /** « *As an additional cost to play this, you may exhaust a friendly unit. If you do, draw 2. Otherwise, draw 1.* » */
    private const MEDITATION = 'ogn-048-298';

    /** « *As an additional cost to play me, kill a friendly unit.* » — 4 Energy. */
    private const PATRON = 'ogn-208-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_the_three_costs_compile_with_their_component(): void
    {
        $this->skipWithoutArtifacts();

        $keeper = $this->compiler()->cardAdditionalCostOf(self::KEEPER);
        self::assertNotNull($keeper);
        self::assertTrue($keeper->optional);
        self::assertSame(0, $keeper->questionCount(), 'rule 444 : une ressource ne désigne rien');
        self::assertNotNull($keeper->consequence, 'rule 356.4.f.1 : « If you do, draw 1 »');

        $meditation = $this->compiler()->cardAdditionalCostOf(self::MEDITATION);
        self::assertNotNull($meditation);
        self::assertNotNull($meditation->costs->exhaust, 'rule 414.4');
        self::assertSame(TargetState::Ready, $meditation->costs->exhaust->requirement->state, 'rule 414.1.b');
        self::assertSame(ActivationCostComponent::Exhaust, $meditation->costs->componentDueAt(1));
        self::assertSame(['exhaust:1'], $meditation->costs->paidWith());
        self::assertNull($meditation->consequence, 'la conséquence d’un sort est dans son effet');

        $patron = $this->compiler()->cardAdditionalCostOf(self::PATRON);
        self::assertNotNull($patron);
        self::assertFalse($patron->optional, 'rule 356.2.a.1');
        self::assertNotNull($patron->costs->kill, 'rule 428.1.a');
        self::assertSame(['kill:1'], $patron->costs->paidWith());
    }

    public function test_clockwork_keeper_draws_only_when_the_cost_is_declared(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['' => 0, 'additional' => 1] as $form => $drawn) {
            $board = $this->board();
            $board->player(0)->hand->add(new CardInstance('p0:keeper', self::KEEPER, 0, 0, ZoneId::Hand));
            $board->player(0)->setEnergy(2);
            $board->player(0)->addPower('calm', 1);

            $this->action()->play($board, 0, 'p0:keeper', $this->base($board), 'base', $form === '' ? null : $form);

            self::assertNotNull($board->player(0)->base->find('p0:keeper'), 'rule 359.2.c');
            self::assertSame($drawn, $board->player(0)->hand->count(), 'rule 359.2.b / 356.4.f.1');
        }
    }

    public function test_meditation_exhausts_a_ready_friendly_unit_and_draws_two(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:med', self::MEDITATION, 0, 0, ZoneId::Hand));
        $ready = new CardInstance('p0:ready', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($ready);
        $tired = new CardInstance('p0:tired', self::VANILLA, 0, 0, ZoneId::Base);
        $tired->setExhausted(true);
        $board->player(0)->base->add($tired);
        $board->player(0)->setEnergy(10);

        self::assertSame(['additional'], $this->additionalFormsOf($board, 'p0:med'));

        $this->action()->play($board, 0, 'p0:med', $this->base($board), null, 'additional');

        $suspended = $board->suspendedResolution();
        self::assertNotNull($suspended, 'rule 357.2 : le coût additionnel demande');
        self::assertSame(SuspensionStage::ActivationCost, $suspended->stage);

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding);
        self::assertSame(['p0:ready'], array_column($outstanding['actions'], 'instanceId'), 'rule 414.4 : un épuisé ne paie rien');

        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        self::assertTrue($ready->isExhausted(), 'rule 414.1');

        $this->payment()->completeActivationCost($board);
        $this->action()->resolve($board);
        self::assertSame(2, $board->player(0)->hand->count(), 'rule 356.4.f.1 : « If you do, draw 2 »');
    }

    public function test_meditation_is_offered_bare_without_a_ready_friendly_unit_and_draws_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:med', self::MEDITATION, 0, 0, ZoneId::Hand));
        $tired = new CardInstance('p0:tired', self::VANILLA, 0, 0, ZoneId::Base);
        $tired->setExhausted(true);
        $board->player(0)->base->add($tired);
        $board->player(0)->setEnergy(10);

        self::assertSame([], $this->additionalFormsOf($board, 'p0:med'), 'rule 402.3 : aucune candidate');

        $this->action()->play($board, 0, 'p0:med', $this->base($board));
        $this->action()->resolve($board);
        self::assertSame(1, $board->player(0)->hand->count(), '« Otherwise, draw 1 »');
    }

    public function test_cruel_patron_is_unplayable_without_a_friendly_unit_and_kills_one_to_enter(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:patron', self::PATRON, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(4);
        // 740.1.a — une unité ENNEMIE ne paie pas le coût.
        $board->player(1)->base->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base));

        self::assertFalse($this->isOffered($board, 'p0:patron'), 'rule 204.2.a : le coût ne peut pas être payé');

        $victim = new CardInstance('p0:victim', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($victim);
        self::assertTrue($this->isOffered($board, 'p0:patron'));

        $this->action()->play($board, 0, 'p0:patron', $this->base($board), 'base');

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2 : un obligatoire demande aussi');
        self::assertSame(['p0:victim'], array_column($outstanding['actions'], 'instanceId'));

        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        self::assertNotNull($board->player(0)->trash->find('p0:victim'), 'rule 428.2');

        $this->payment()->completeActivationCost($board);
        self::assertNotNull($board->player(0)->base->find('p0:patron'), 'rule 359.2.c');
        self::assertSame(0, $board->player(0)->energy(), 'rule 357.1');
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
        $board = Boardgame::newDuel('m-156-t1', 'Alice', 'Bo', rngSeed: 156, firstPlayerIndex: 0);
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

        if ($reader->read(self::KEEPER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
