<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-159, T3** — `Reckoner's Arena` active les Conquer Effects des unités d'ici par une émission
 * synthétique que le registre ne voit pas (383.4.g.1), et `The Dreaming Tree` écoute le premier choix
 * par un sort d'une unité amie d'ici, par joueur et par tour, sur le lieu que le choix a noté
 * (355.8 / 383.1, schéma 1.66).
 */
final class BattlefieldActivationsTest extends KernelTestCase
{
    private const RECKONERS_ARENA = 'ogn-286-298';

    private const DREAMING_TREE = 'ogn-292-298';

    /** `Kai'Sa, Survivor` — « *When I conquer, draw 1* ». */
    private const KAISA = 'ogn-039-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Altar to Unity` — un Battlefield sans passive continue. */
    private const PLAIN = 'ogn-275-298';

    /** 383.4.g.1 — les Conquer Effects des unités d'ICI, et d'elles seules, sans Conquer au registre. */
    public function test_reckoners_arena_activates_the_conquer_effects_of_units_here(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::RECKONERS_ARENA, 0)->effect;
        self::assertNotNull($effect);

        $board = $this->board(self::RECKONERS_ARENA);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:here', self::KAISA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:away', self::KAISA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:vanilla', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0');
        $placed = $this->detector()->detect($board);

        self::assertCount(1, $placed, 'rule 383.4.g.1 : la seule unité d’ici avec un Conquer Effect');
        self::assertSame('p0:here', $placed[0]['instanceId']);
        self::assertSame('conquered', $placed[0]['event']);
        self::assertFalse($board->turnLedger()->seatDid(GameEvent::Conquered, 0), 'aucun Conquer n’a eu lieu');
    }

    /** 355.8 / 383.1 — le premier choix PAR UN SORT d'une unité amie d'ici, par joueur. */
    public function test_the_dreaming_tree_hears_each_players_first_spell_choice_here(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DREAMING_TREE)->isExecutable);

        $board = $this->board(self::DREAMING_TREE);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:away', self::VANILLA, 0, 0, ZoneId::Battlefield));

        self::assertSame([], $this->choose($board, 1, 'p0:away', 'battlefield:1', ChainItemKind::Spell), 'pas ici');
        self::assertSame([], $this->choose($board, 1, 'p0:here', 'battlefield:0', ChainItemKind::Ability), 'rule 355.9.a.2 : un sort');

        $first = $this->choose($board, 1, 'p0:here', 'battlefield:0', ChainItemKind::Spell);
        self::assertCount(1, $first, 'rule 383.1 : le premier choix de ce joueur');
        self::assertSame('bf:0', $first[0]['instanceId']);
        self::assertSame(self::DREAMING_TREE, $first[0]['cardId']);

        $this->clearChain($board);
        self::assertSame([], $this->choose($board, 1, 'p0:here', 'battlefield:0', ChainItemKind::Spell), 'rule 383.1 : pas le second');
        self::assertCount(1, $this->choose($board, 0, 'p0:here', 'battlefield:0', ChainItemKind::Spell), 'l’autre joueur a le sien');
    }

    public function test_the_choice_location_survives_a_snapshot(): void
    {
        $facts = EventFacts::none()->with(EventFact::ChosenAt, 'battlefield:1');

        self::assertSame(['chosen_at' => 'battlefield:1'], $facts->jsonSerialize());
        self::assertSame('battlefield:1', EventFacts::fromArray($facts->jsonSerialize())->chosenAt());
    }

    /**
     * @return list<array{cardId: string, instanceId: string, seatIndex: int, abilityIndex: int|null, event: string}>
     */
    private function choose(Boardgame $board, int $seat, string $instanceId, string $where, ChainItemKind $kind): array
    {
        $board->emit(new EmittedEvent(
            GameEvent::Chosen,
            $seat,
            $instanceId,
            facts: EventFacts::none()->with(EventFact::CauseKind, $kind->value)->with(EventFact::ChosenAt, $where),
        ));

        return $this->detector()->detect($board);
    }

    private function clearChain(Boardgame $board): void
    {
        while ($board->chain()->top() !== null) {
            $board->chain()->pop();
        }
    }

    private function board(string $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-159-t3', 'Alice', 'Bo', rngSeed: 159, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:1', self::PLAIN, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function detector(): RiftboundTriggerDetector
    {
        $service = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($service instanceof RiftboundTriggerDetector);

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

        if ($reader->read(self::RECKONERS_ARENA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
