<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-212, T3 — le coût de ressource dans l'instruction** : `Reckless Innovator` (444.2 / 204.3.b / 187.5 : « *When
 * I become exhausted, choose one — Play a Gold gear token exhausted. / Pay [Chaos] to draw 1.* »).
 */
final class RadianceCostsInResolutionTest extends KernelTestCase
{
    private const INNOVATOR = 'rad-105-167';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_text_compiles(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::INNOVATOR);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
    }

    public function test_paying_chaos_is_a_question_and_not_an_imposed_cost(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::INNOVATOR, 1, choices: ['mode:0' => 1])->effect;
        self::assertNotNull($effect);
        $gate = $effect->steps[0]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate, 'rule 204.3.b : « Pay [Chaos] to draw 1 »');
        self::assertFalse($gate->mandatory, 'rule 444.2 : « that player MAY remove that resource »');
        self::assertNotNull($gate->cost);
        self::assertSame(1, $gate->cost->resources->power, 'un [Chaos]');
        self::assertSame('chaos', $gate->cost->resources->powerDomain());

        $board = $this->board();
        $board->player(0)->mainDeck->add(new CardInstance('p0:deck', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->addPower('chaos', 1);

        $stopped = $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:innovator');

        self::assertSame(0, $stopped, 'rule 383.3.a.3 : la question se pose en résolution');
        self::assertFalse($board->player(0)->hand->contains('p0:deck'), 'rien n’est tiré avant la réponse');
    }

    public function test_the_other_mode_plays_an_exhausted_gold_token(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::INNOVATOR, 1, choices: ['mode:0' => 0])->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:innovator');

        $gold = array_values(array_filter($board->player(0)->base->cards(), static fn (CardInstance $card): bool => $card->isToken));
        self::assertCount(1, $gold, 'rule 187.5 : un Gold gear token');
        self::assertTrue($gold[0]->isExhausted(), '« exhausted »');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-212-t3', 'Alice', 'Bo', rngSeed: 212, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);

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
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::INNOVATOR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
