<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-160, T2 — `Swift Scout`** : « *[1], [Exhaust]: Put a Teemo unit you own into your hand from
 * your Champion Zone or the board* » (108.3.e, 107.1.d, 133.8.a, 127.1) — la population de la
 * Champion Zone en union avec le Board, filtrée par tag et par PROPRIÉTAIRE.
 */
final class SwiftScoutTest extends KernelTestCase
{
    private const SWIFT_SCOUT = 'ogn-263-298';

    /** `Teemo, Strategist` — une unité au tag Teemo. */
    private const TEEMO = 'ogn-121-298';

    /** `Shipyard Skulker` — une unité sans tag Teemo. */
    private const VANILLA = 'ogn-175-298';

    public function test_swift_scout_compiles_both_abilities(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SWIFT_SCOUT)->isExecutable, 'rule 108.3.e / 421.2.a');
    }

    public function test_the_candidates_are_my_teemos_in_my_champion_zone_and_on_the_board(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->withSwiftScout();
        $board->player(0)->championZone->add(new CardInstance('p0:champ', self::TEEMO, 0, 0, ZoneId::ChampionZone));
        $board->player(0)->base->add(new CardInstance('p0:teemo', self::TEEMO, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Base));
        // 127.1 — une unité que je CONTRÔLE sans la posséder n'est pas « *you own* ».
        $board->player(0)->base->add(new CardInstance('p1:stolen', self::TEEMO, 1, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:teemo', self::TEEMO, 1, 1, ZoneId::Base));

        $this->activate($board);

        $candidates = array_column($this->action()->pendingTargets($board), 'instanceId');
        sort($candidates);
        self::assertSame(['p0:champ', 'p0:teemo'], $candidates, 'rule 108.3.e / 133.8.a / 127.1');
    }

    public function test_a_teemo_on_the_board_goes_back_to_its_owners_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->withSwiftScout();
        $board->player(0)->base->add(new CardInstance('p0:teemo', self::TEEMO, 0, 0, ZoneId::Base));

        $this->activate($board);
        // 355.10.d.2 — une seule candidate : le choix est fait sans question.
        self::assertSame([], $this->action()->pendingTargets($board));

        if ($board->chain()->oldestPending() !== null) {
            $this->payment()->completeActivationCost($board);
        }

        $this->action()->resolve($board);

        self::assertNotNull($board->player(0)->hand->find('p0:teemo'), 'rule 124');
        self::assertNull($board->player(0)->base->find('p0:teemo'));
    }

    private function activate(Boardgame $board): void
    {
        $offer = $this->seatOffer()->of($board, 0);
        $abilityIndex = null;

        foreach ($offer['activations'] as $activation) {
            if ($activation->instanceId === 'p0:scout') {
                $abilityIndex = $activation->abilityIndex;
            }
        }

        self::assertNotNull($abilityIndex, 'rule 377 : l’activée est offerte');
        $this->activateAction()->activate($board, 0, 'p0:scout', $abilityIndex, $offer['activations']);
    }

    private function withSwiftScout(): Boardgame
    {
        $board = Boardgame::newDuel('m-160-t2', 'Alice', 'Bo', rngSeed: 160, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->player(0)->legendZone->add(new CardInstance('p0:scout', self::SWIFT_SCOUT, 0, 0, ZoneId::LegendZone));
        $board->player(0)->setEnergy(1);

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

    private function activateAction(): RiftboundActivateAction
    {
        $service = static::getContainer()->get(RiftboundActivateAction::class);
        \assert($service instanceof RiftboundActivateAction);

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

        if ($reader->read(self::SWIFT_SCOUT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
