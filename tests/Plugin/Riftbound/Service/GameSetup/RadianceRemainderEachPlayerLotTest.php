<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\EachPlayerRevealsInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-219 T3 — un lot par joueur, comparé entre les joueurs** (`Mechanical Bandit`, 425.1, 206, 414.1.a, 417.1.c) :
 * « *each player reveals the top card of their Main Deck. If you revealed a card with the lowest Energy cost, draw
 * it. Recycle the rest.* »
 */
final class RadianceRemainderEachPlayerLotTest extends KernelTestCase
{
    private const BANDIT = 'rad-111-167';

    /** `Orb of Regret` — [1]. */
    private const ONE = 'ogn-090-298';

    /** `Mask of Foresight` — [2]. */
    private const TWO = 'ogn-060-298';

    /** `Mountain Drake` — [9]. */
    private const NINE = 'ogn-142-298';

    public function test_the_bandit_compiles_into_one_step(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->service(RiftboundEffectCompiler::class)->compile(self::BANDIT);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);

        $instruction = $this->instruction();
        self::assertTrue($instruction->lowest, '« the lowest »');
        self::assertTrue($instruction->energy, '« Energy cost »');
    }

    public function test_the_controller_draws_its_card_when_it_is_the_lowest(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::ONE, self::NINE);
        $this->execute($board);

        self::assertNotNull($board->player(0)->hand->find('p0:top'), 'rule 414.1.a : la carte révélée, piochée');
        self::assertSame('p1:top', $board->player(1)->mainDeck->cards()[0]->instanceId, 'rule 417.1.c : recyclée sous SON deck');
        self::assertSame('p1:under', $this->topOf($board, 1));
    }

    public function test_a_tie_is_the_lowest(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::TWO, self::TWO);
        $this->execute($board);

        self::assertNotNull($board->player(0)->hand->find('p0:top'), '« a card with the lowest » : une égalité compte');
        self::assertSame('p1:top', $board->player(1)->mainDeck->cards()[0]->instanceId);
    }

    public function test_nothing_is_drawn_when_the_opponent_revealed_lower_and_both_are_recycled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::NINE, self::ONE);
        $this->execute($board);

        self::assertNull($board->player(0)->hand->find('p0:top'), 'rule 206 : [9] n’est pas le plus bas');
        self::assertSame('p0:top', $board->player(0)->mainDeck->cards()[0]->instanceId, 'rule 417.1.c');
        self::assertSame('p1:top', $board->player(1)->mainDeck->cards()[0]->instanceId, 'rule 417.1.c');
        self::assertSame(0, $board->player(0)->hand->count());
    }

    private function instruction(): EachPlayerRevealsInstruction
    {
        $effect = $this->service(RiftboundEffectCompiler::class)->compileAt(new EffectAddress(self::BANDIT, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps, '#un-lot-par-joueur : trois nœuds, un pas');
        $instruction = $effect->steps[0]->effect;
        self::assertInstanceOf(EachPlayerRevealsInstruction::class, $instruction);

        return $instruction;
    }

    private function execute(Boardgame $board): void
    {
        $effect = $this->service(RiftboundEffectCompiler::class)->compileAt(new EffectAddress(self::BANDIT, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, sourceInstanceId: 'p0:bandit');
    }

    private function topOf(Boardgame $board, int $seat): ?string
    {
        $cards = $board->player($seat)->mainDeck->cards();

        return $cards === [] ? null : $cards[count($cards) - 1]->instanceId;
    }

    private function board(string $mine, string $theirs): Boardgame
    {
        $board = Boardgame::newDuel('m-219-t3', 'Alice', 'Bo', rngSeed: 219, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([new Battlefield(new CardInstance('bf:0', self::NINE, 0, 0, ZoneId::BattlefieldZone))]);
        $board->player(0)->base->add(new CardInstance('p0:bandit', self::BANDIT, 0, 0, ZoneId::Base));

        foreach ([0 => $mine, 1 => $theirs] as $seat => $top) {
            $board->player($seat)->mainDeck->add(new CardInstance('p' . $seat . ':under', self::NINE, $seat, $seat, ZoneId::MainDeck));
            $board->player($seat)->mainDeck->add(new CardInstance('p' . $seat . ':top', $top, $seat, $seat, ZoneId::MainDeck));
        }

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BANDIT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
