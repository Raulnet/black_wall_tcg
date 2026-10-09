<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-155 T2 — trois lectures de ce qui s'est passé, ou de qui décide**, sur les artefacts réels.
 *
 * - `Obelisk of Power` / `The Arena's Greatest` — « *At the start of each player's FIRST Beginning
 *   Phase, that player …* » : la première se lit sans registre, un siège qui n'a jamais channelé
 *   (`RiftboundEffectCompiler` `#la-premiere-de-la-partie`), et « *that player* » est le siège du fait ;
 * - `Kayn, Unleashed` — « *If I have moved twice this turn, I don't take damage* » : le compte au
 *   registre du tour (`SourceMovedThisTurn`), un Prevent « *All* » tenu par une passive
 *   (`DamagePrevention` `#ne-pas-subir`, 438.1.b.1.b) ;
 * - `Whirlwind` — « *Starting with the next player, each player MAY return a unit* » : la forme de
 *   `Cull the Weak`, dans l'ordre du joueur suivant, chaque siège pouvant décliner.
 */
final class ObeliskKaynWhirlwindTest extends KernelTestCase
{
    use ServedAnswers;

    private const OBELISK = 'ogn-284-298';

    private const ARENA = 'ogn-290-298';

    private const KAYN = 'ogn-189-298';

    private const WHIRLWIND = 'ogn-187-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::OBELISK, self::ARENA, self::KAYN, 'ogn-189-000', self::WHIRLWIND] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_obelisk_fires_on_each_players_first_beginning_phase_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::OBELISK);

        // 315.2 — la Beginning Phase du siège 1, qui n'a jamais channelé : c'est sa première.
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 1, null));
        $fired = $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertCount(1, $fired, 'rule 485.7 : la première Beginning Phase du joueur, quel qu’il soit');
        self::assertSame('bf:0', $fired[0]['instanceId']);
        $board->popChainItem();

        // 315.3 — il a channelé depuis : la suivante n'est plus la première.
        $board->markChannelled(1);
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 1, null));
        self::assertSame([], $this->service(RiftboundTriggerDetector::class)->detect($board));
    }

    public function test_the_arenas_greatest_gives_the_point_to_that_player_not_its_controller(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::ARENA, 0);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);

        $board = $this->board(self::ARENA);
        $this->service(EffectExecutor::class)->execute(
            $board,
            0,
            $compiled->effect,
            sourceInstanceId: 'bf:0',
            identity: new EventIdentity(1),
        );

        self::assertSame(1, $board->player(1)->points(), 'rule 412.1 : « that player » est le siège du fait');
        self::assertSame(0, $board->player(0)->points(), 'le contrôleur du battlefield ne gagne rien');
    }

    public function test_kayn_takes_no_damage_once_it_has_moved_twice_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::OBELISK);
        $kayn = new CardInstance('p0:kayn', self::KAYN, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($kayn);
        $prevention = $this->service(DamagePrevention::class);

        $board->turnLedger()->append(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:kayn'));
        self::assertSame(3, $prevention->passing($board, $kayn, 3, true), 'un seul Move : la condition ne tient pas');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::MoveCompleted, 0, 'p0:kayn'));
        self::assertSame(0, $prevention->passing($board, $kayn, 3, true), 'rule 438.1.b.1.b : deux Moves, rien ne passe');
        self::assertSame(0, $prevention->passing($board, $kayn, 5, false), 'rule 438.5 : le combat non plus');
        self::assertSame(DamagePrevention::ALL, $prevention->valueOn($board, $kayn), 'rule 438.5.a : le létal est hors d’atteinte');

        $board->turnLedger()->clear();
        self::assertSame(3, $prevention->passing($board, $kayn, 3, true), 'rule 383.1.b : le registre se vide au tour suivant');
    }

    public function test_whirlwind_asks_the_next_player_first_and_each_may_decline(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::OBELISK);
        $board->player(0)->hand->add(new CardInstance('p0:whirl', self::WHIRLWIND, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $board->player(0)->addPower('chaos');
        $board->player(0)->base->add(new CardInstance('p0:u', self::UNIT, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:u', self::UNIT, 1, 1, ZoneId::Base));

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];
        $this->action()->play($board, 0, 'p0:whirl', $base);
        $this->action()->resolve($board);

        // « Starting with the next player » : le siège 1 d'abord, et il peut viser l'unité d'en face.
        self::assertSame(SuspensionStage::EachSeatChoice, $board->suspendedResolution()?->stage);
        self::assertSame(1, $this->awaited($board));
        $offered = array_column($this->action()->pendingChoices($board), 'id');
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p0:u'), $offered, 'rule 740.1.a : « a unit », n’importe laquelle');
        self::assertContains(RiftboundChoiceActions::keepActionId(0), $offered, 'rule 412.1 : « may » — décliner est offert');
        self::assertSame(['answers' => ['keep']], $this->servedAnswers($board, 1), 'task-172 — au siège qui n’a pas joué');
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p0:u'));

        // Puis le contrôleur, qui décline.
        self::assertSame(0, $this->awaited($board));
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::keepActionId(0));
        $this->action()->resumeResolution($board);

        self::assertNotNull($board->player(0)->hand->find('p0:u'), 'rule 108.7 : à la main de son propriétaire');
        self::assertSame('base:1', $board->locationOf('p1:u'), 'le siège qui décline ne rend rien');
    }

    private function awaited(Boardgame $board): ?int
    {
        $suspended = $board->suspendedResolution();

        return $suspended === null ? null : $suspended->seatIndex;
    }

    private function board(string $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-155-t2', 'Alice', 'Bo', rngSeed: 155, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::BattlefieldZone)),
        ]);

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::KAYN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
