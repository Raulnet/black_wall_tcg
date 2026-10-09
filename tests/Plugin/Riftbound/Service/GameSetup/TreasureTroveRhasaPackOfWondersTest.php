<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-155 T1 — trois cartes, trois lectures**, sur les artefacts réels (CardAst 2.164).
 *
 * - `Treasure Trove` (ogn-186-298) — « *When this leaves the board, draw 1 and channel 1 rune
 *   exhausted* » : `left_board` a son cri au point commun des changements de zone
 *   (`ZoneTransfer` `#quitter-le-board`, 319.6), et il regarde en arrière ;
 * - `Rhasa the Sunderer` (ogn-195-298) — « *I cost [1] less for each card in your trash* » : le
 *   Trash du contrôleur compté au calcul du coût (`CostModifierShape` `#compter-le-trash`, 356.4) ;
 * - `Pack of Wonders` (ogn-181-298) — « *Return another friendly gear, unit, or [Hidden] card* » :
 *   une population ALTERNATIVE qui atteint une carte face cachée (`TargetRequirement`
 *   `#la-population-alternative`, 811.5 / 107.3), rendue avec la révélation de la 422.4.
 */
final class TreasureTroveRhasaPackOfWondersTest extends KernelTestCase
{
    private const TREASURE_TROVE = 'ogn-186-298';

    private const RHASA = 'ogn-195-298';

    private const PACK = 'ogn-181-298';

    /** `Tideturner` — une unité à `[Hidden]`. */
    private const HIDDEN_UNIT = 'ogn-199-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    /** `Acceptable Losses` — un sort sans `[Hidden]`. */
    private const SPELL = 'ogn-179-298';

    public function test_treasure_trove_hears_its_own_departure_whatever_takes_it_off_the_board(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::TREASURE_TROVE)->isExecutable);

        foreach (['kill', 'return'] as $how) {
            $board = $this->board();
            $trove = new CardInstance('p0:trove', self::TREASURE_TROVE, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($trove);

            $how === 'kill'
                ? (new Kill(new ZoneTransfer()))->byInstruction($board, $trove)
                : (new ReturnToHand(new ZoneTransfer()))->perform($board, $trove);

            $fired = $this->service(RiftboundTriggerDetector::class)->detect($board);
            $departures = array_values(array_filter(
                $fired,
                static fn (array $trigger): bool => $trigger['event'] === GameEvent::LeftBoard->value,
            ));

            self::assertCount(1, $departures, 'rule 319.6 : la sortie du Board (' . $how . ')');
            self::assertSame('p0:trove', $departures[0]['instanceId'], 'rule 359.3.f.3 : sa propre sortie');
            self::assertSame(0, $departures[0]['seatIndex'], 'le contrôleur d’avant');
        }
    }

    public function test_a_unit_moving_between_two_board_zones_does_not_leave_the_board(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p0:u', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $board->player(0)->base->remove('p0:u');

        (new ZoneTransfer())->into($board, $unit, ZoneId::Battlefield, $board->battlefieldAt(0)->units);

        $events = array_map(static fn ($event): GameEvent => $event->event, $board->drainEvents());

        self::assertNotContains(GameEvent::LeftBoard, $events, 'rule 124.1 : Base → Battlefield reste sur le Board');
    }

    public function test_rhasa_costs_one_less_for_each_card_in_its_controllers_trash(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::RHASA)->isExecutable);

        $board = $this->board();
        $rhasa = new CardInstance('p0:rhasa', self::RHASA, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($rhasa);
        $printed = $this->service(PrintedCharacteristics::class)->printedCostOf($rhasa);

        self::assertSame(10, $this->total($board, $rhasa, $printed), 'Trash vide : le coût imprimé');

        foreach ([self::UNIT, self::SPELL, self::PACK] as $n => $cardId) {
            $board->player(0)->trash->add(new CardInstance('p0:t' . $n, $cardId, 0, 0, ZoneId::Trash));
        }
        // 740.1.a — le Trash de l'ADVERSAIRE ne compte pas.
        $board->player(1)->trash->add(new CardInstance('p1:t', self::UNIT, 1, 1, ZoneId::Trash));

        self::assertSame(7, $this->total($board, $rhasa, $printed), 'rule 356.4 : trois cartes, trois de moins');

        for ($n = 3; $n < 15; ++$n) {
            $board->player(0)->trash->add(new CardInstance('p0:t' . $n, self::UNIT, 0, 0, ZoneId::Trash));
        }

        self::assertSame(0, $this->total($board, $rhasa, $printed), 'rule 356.4 : jamais sous zéro');
        self::assertSame(1, $this->service(CostResolver::class)->totalFor($board, 0, $printed, $rhasa)->power, 'la Power ne bouge pas');
    }

    public function test_pack_of_wonders_offers_a_friendly_facedown_card_and_returns_it_revealed(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::PACK)->isExecutable);
        $compiled = $this->compiler()->compileAbility(self::PACK, 0);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $effect = $compiled->effect;
        self::assertNotNull($effect);

        $requirement = null;
        foreach ($effect->steps as $step) {
            $requirement ??= $step->requirement;
        }
        self::assertNotNull($requirement);
        self::assertSame('hidden', $requirement->alternativeKeyword?->value, 'rule 811.5 : la population alternative');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:pack', self::PACK, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->facedownZone->add(new CardInstance('p0:hidden', self::HIDDEN_UNIT, 0, 0, ZoneId::FacedownZone));
        $board->battlefieldAt(1)->facedownZone->add(new CardInstance('p1:hidden', self::HIDDEN_UNIT, 1, 1, ZoneId::FacedownZone));

        $candidates = array_column(
            $this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:pack'),
            'instanceId',
        );
        sort($candidates);

        self::assertSame(['p0:hidden', 'p0:unit'], $candidates, 'la carte cachée amie ; ni moi, ni celle d’en face');

        $rank = (int) array_key_first(array_filter($effect->steps, static fn ($step): bool => $step->requirement !== null));
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [$rank => 'p0:hidden'], sourceInstanceId: 'p0:pack');

        self::assertNotNull($board->player(0)->hand->find('p0:hidden'), 'rule 108.7 : dans la main de son propriétaire');
        self::assertSame([], $board->battlefieldAt(0)->facedownZone->cards(), 'rule 107.3.b : l’occupation est libérée');

        $revealed = array_filter($board->drainEvents(), static fn ($event): bool => $event->event === GameEvent::Reveal);
        self::assertCount(1, $revealed, 'rule 421.4 : révélée en changeant de zone');
    }

    private function total(Boardgame $board, CardInstance $card, \App\Plugin\Riftbound\Game\Play\CardCost $printed): int
    {
        return $this->service(CostResolver::class)->totalFor($board, 0, $printed, $card)->energy;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-155-t1', 'Alice', 'Bo', rngSeed: 155, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'lieu', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', 'lieu', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::TREASURE_TROVE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
