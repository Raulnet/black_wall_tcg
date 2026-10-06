<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBattlefieldView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-181 — UNL, rangs 53 à 82** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksFiftyThreeToEightyTwoTest extends KernelTestCase
{
    private const SCUTTLE_CRAB = 'unl-053-219';

    private const VEX = 'unl-055-219';

    private const DIANA = 'unl-079-219';

    private const LILLIA = 'unl-082-219';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** Les dix textes du dossier qui entrent par T1 (et leurs réimpressions). */
    public function test_the_first_slice_compiles(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::SCUTTLE_CRAB, self::VEX, 'unl-055a-219', self::DIANA, 'unl-079a-219', self::LILLIA, 'unl-082a-219'] as $card) {
            $compiled = $this->compiler()->compile($card);
            self::assertTrue($compiled->isExecutable, $card . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
        }
    }

    /** 423.1 / 383.4.a — le Stun NOTE où il est arrivé, et une Base aussi (la borne est sur l'écoute). */
    public function test_a_stun_notes_the_location_it_happened_at(): void
    {
        $board = $this->board();
        $enemy = $this->unitAt($board, 'p1:enemy', 1, 1);

        $this->service(Stun::class)->perform($board, 0, $enemy);
        $events = $board->drainEvents();

        self::assertCount(1, $events);
        self::assertSame('battlefield:1', $events[0]->facts->at(), 'rule 383.4.a : le lieu du fait');
        self::assertSame('battlefield:1', EventFacts::fromArray($events[0]->facts->jsonSerialize())->at(), 'schéma 1.79 : relu');
    }

    /** 420.2.a / 383.4.a — « *When you [Stun] an enemy unit AT A BATTLEFIELD* » : la Base n'entend pas. */
    public function test_vex_hears_a_stun_at_a_battlefield_only(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([true, false] as $atABattlefield) {
            $board = $this->board();
            $this->atBase($board, 'p0:vex', self::VEX, 0);
            $enemy = $atABattlefield
                ? $this->unitAt($board, 'p1:enemy', 1, 1)
                : $this->atBase($board, 'p1:enemy', self::VANILLA, 1);

            $this->service(Stun::class)->perform($board, 0, $enemy);
            self::assertSame($atABattlefield ? 1 : 0, $this->triggered($board, 'p0:vex'), $atABattlefield ? 'rule 383.1' : 'rule 420.2.a : en Base');
        }
    }

    /** 383.4.a — « *move me to THAT battlefield* » : le lieu NOTÉ, même quand l'unité étourdie a péri. */
    public function test_vex_moves_to_the_battlefield_where_the_stun_happened(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::VEX, 2)->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Move, $effect->steps[0]->effect);
        self::assertTrue($effect->steps[0]->isOptional(), 'rule 383.3.a.3 : « you may »');

        $board = $this->board();
        $vex = $this->atBase($board, 'p0:vex', self::VEX, 0);
        $facts = EventFacts::none()->with(EventFact::At, 'battlefield:1');

        // L'unité étourdie n'est plus sur le Board : la Location vient du fait, pas du plateau.
        self::assertSame(0, $this->executor()->execute($board, 0, $effect, [], 0, 'p0:vex', $facts, new EventIdentity(0, 'p1:gone')));
        $this->executor()->performOptionalStep($board, 0, $effect, 0, [], 'p0:vex', new EventIdentity(0, 'p1:gone'), $facts);

        self::assertSame('battlefield:1', $board->locationOf($vex->instanceId), 'rule 383.4.a');
    }

    /** 197 / 420.1 — « *When I move from a location* » : tout Move, Base comprise. */
    public function test_lillia_hears_every_move_of_her_own(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['battlefield:0', 'base:0'] as $from) {
            $board = $this->board();
            $this->unitAt($board, 'p0:lillia', 0, 1, self::LILLIA);
            $board->emit(new EmittedEvent(
                GameEvent::MoveCompleted,
                0,
                'p0:lillia',
                facts: EventFacts::none()->with(EventFact::MovedFrom, $from),
            ));

            self::assertSame(1, $this->triggered($board, 'p0:lillia'), 'rule 197 : depuis ' . $from);
        }
    }

    /** 420.1 / 187.2 — « *play a 3 [M] Sprite … THERE* » : la Location quittée, Base comprise. */
    public function test_lillia_plays_a_sprite_where_she_moved_from(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::LILLIA, 1)->effect;
        self::assertNotNull($effect);
        self::assertSame(true, $effect->steps[0]->token?->atTheMoveOrigin);

        foreach (['battlefield:0' => 'battlefield:0', 'base:0' => 'base:0'] as $from => $expected) {
            $board = $this->board();
            $this->unitAt($board, 'p0:lillia', 0, 1, self::LILLIA);
            $facts = EventFacts::none()->with(EventFact::MovedFrom, $from);

            $this->executor()->execute($board, 0, $effect, [], 0, 'p0:lillia', $facts);
            $sprites = array_values(array_filter(
                $this->onTheBoard($board),
                static fn (CardInstance $card): bool => $card->instanceId !== 'p0:lillia' && $card->controllerIndex() === 0,
            ));

            self::assertCount(1, $sprites, 'rule 187.2');
            self::assertSame($expected, $board->locationOf($sprites[0]->instanceId), 'rule 420.1 : « there »');
        }

        $board = $this->board();
        $this->executor()->execute($board, 0, $effect, [], 0, 'p0:lillia');
        self::assertSame([], array_filter($this->onTheBoard($board), static fn (CardInstance $c): bool => $c->controllerIndex() === 0), 'rule 359.3.e.6 : aucune origine notée');
    }

    /** 383.3.a / 383.3.b — « *you may pay [1]* » en tête : le coût de BASE, et la suite est l'effet. */
    public function test_diana_pays_at_finalization_and_resolves_predict_then_reveal(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::DIANA, 0);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->optionalBaseCost, 'rule 383.3.b : le coût qui suit le « you may » de tête');
        self::assertNotNull($compiled->effect);
        self::assertSame(
            [ExecutableEffect::Predict, ExecutableEffect::Reveal],
            [$compiled->effect->steps[0]->effect, $compiled->effect->steps[1]->effect],
            'rule 383.3.a : le « If you do » devient l’effet',
        );
    }

    /** 341 / 359.3.f.1 — « *When a showdown begins HERE* » : n'importe quel siège, à SON lieu seulement. */
    public function test_diana_hears_a_showdown_at_her_location_whoever_contests(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([[0, 0, 1], [1, 0, 1], [0, 1, 0]] as [$contester, $at, $expected]) {
            $board = $this->board();
            $this->unitAt($board, 'p0:diana', 0, 0, self::DIANA);
            // 344 — la source est le carton du Battlefield, les unités présentes en sont les
            // participants (`CombatProcess::open()`).
            $present = array_map(static fn (CardInstance $unit): string => $unit->instanceId, $board->battlefieldAt($at)->units->cards());
            $board->emit(new EmittedEvent(GameEvent::ShowdownStarted, $contester, 'bf:' . $at, $present));

            self::assertSame($expected, $this->triggered($board, 'p0:diana'), sprintf('rule 359.3.f.1 : siège %d au lieu %d', $contester, $at));
        }
    }

    /** 128.4 / 129.4 — « *You can look at their facedown cards this turn* » : la carte cachée se lit. */
    public function test_scuttle_crab_lets_its_controller_read_the_facedown_cards(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::SCUTTLE_CRAB, 1)->effect;
        self::assertNotNull($effect);
        $rank = null;
        foreach ($effect->steps as $index => $step) {
            if ($step->effect instanceof DelayedInstruction && $step->effect->looksAtFacedownCards) {
                $rank = $index;
            }
        }
        self::assertNotNull($rank, 'rule 128.4 : une permission de lecture pour le tour');

        $board = $this->board();
        $board->battlefieldAt(1)->setController(1);
        $hidden = new CardInstance('p1:hidden', self::VANILLA, 1, 1, ZoneId::FacedownZone);
        $board->battlefieldAt(1)->facedownZone->add($hidden);
        $view = $this->service(RiftboundBattlefieldView::class);

        self::assertArrayNotHasKey('cards', $view->of($board, 0)[1]['facedown'], 'rule 129.4 : Private');

        $this->executor()->execute($board, 0, $effect, [], $rank, 'p0:crab');

        self::assertSame(['p1:hidden'], array_column($view->of($board, 0)[1]['facedown']['cards'], 'instanceId'), 'rule 128.4');
        self::assertArrayNotHasKey('cards', $view->of($board, null)[1]['facedown'], 'un spectateur n’a aucune permission');
    }

    /** 383.3.d — posés ou en attente d'un ordre ou d'une décision, ils sont comptés ensemble. */
    private function triggered(Boardgame $board, string $instanceId): int
    {
        $placed = array_filter(
            $this->service(RiftboundTriggerDetector::class)->detect($board),
            static fn (array $trigger): bool => $trigger['instanceId'] === $instanceId,
        );
        $waiting = array_filter(
            $board->pendingTriggers()->triggers,
            static fn ($trigger): bool => $trigger->instanceId === $instanceId,
        );

        return count($placed) + count($waiting);
    }

    /** @return list<CardInstance> */
    private function onTheBoard(Boardgame $board): array
    {
        $cards = [];
        foreach ([0, 1] as $seat) {
            $cards = [...$cards, ...$board->player($seat)->base->cards()];
        }
        foreach ($board->battlefields() as $battlefield) {
            $cards = [...$cards, ...$battlefield->units->cards()];
        }

        return $cards;
    }

    private function atBase(Boardgame $board, string $instanceId, string $cardId, int $controller): CardInstance
    {
        $unit = new CardInstance($instanceId, $cardId, $controller, $controller, ZoneId::Base);
        $board->player($controller)->base->add($unit);

        return $unit;
    }

    private function unitAt(
        Boardgame $board,
        string $instanceId,
        int $controller,
        int $battlefield,
        string $cardId = self::VANILLA,
    ): CardInstance {
        $unit = new CardInstance($instanceId, $cardId, $controller, $controller, ZoneId::Battlefield);
        $board->battlefieldAt($battlefield)->units->add($unit);

        return $unit;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-181', 'Alice', 'Bo', rngSeed: 181, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 10; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck:' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::VEX) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
