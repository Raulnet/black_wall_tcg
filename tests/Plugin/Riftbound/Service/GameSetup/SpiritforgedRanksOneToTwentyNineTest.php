<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-164 — SFD, rangs 1 à 29** : les dix textes de la première task du plan 27, chacun par la
 * forme qu'il ouvre et jamais par un cas écrit pour lui.
 */
final class SpiritforgedRanksOneToTwentyNineTest extends KernelTestCase
{
    private const AGAINST_THE_ODDS = 'sfd-001-221';

    private const BATTERING_RAM = 'sfd-012-221';

    private const NEEDLESSLY_LARGE_YORDLE = 'sfd-055-221';

    private const LUCIAN = 'sfd-028-221';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 477.3 / 198.2 / 477.3.b — +2 par ennemi LÀ où est la cible, compté une fois puis retenu. */
    public function test_against_the_odds_counts_the_enemies_where_its_target_stands_and_remembers_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $mine = new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($mine);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $before = $this->layers()->of($board, $mine);

        $effect = $this->compiler()->compile(self::AGAINST_THE_ODDS)->effect;
        self::assertNotNull($effect);
        self::assertSame('count:2x', $effect->steps[0]->derivedAmount?->describe());

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:there']);
        self::assertSame($before + 4, $this->layers()->of($board, $mine), 'rule 198.2 : deux ennemis là, pas le troisième');

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:late', self::VANILLA, 1, 1, ZoneId::Battlefield));
        self::assertSame($before + 4, $this->layers()->of($board, $mine), 'rule 477.3.b : le nombre est retenu');
    }

    /** 807.1.b.2 — « *equal to my [Assault]* » : la valeur du mot-clef de la source. */
    public function test_lucian_deals_its_assault_value_to_an_enemy_unit_here(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $lucian = new CardInstance('p0:lucian', self::LUCIAN, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($lucian);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield));
        self::assertSame(1, $this->layers()->keywordValueOf($board, $lucian, \App\Plugin\Riftbound\Game\Layers\MightKeyword::Assault));

        $effect = $this->compiler()->compileAbility(self::LUCIAN, 1)->effect;
        self::assertNotNull($effect);
        self::assertSame('keyword_value:assault', $effect->steps[0]->derivedAmount?->describe());

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:here'], sourceInstanceId: 'p0:lucian');
        self::assertSame(1, $board->battlefieldAt(0)->units->find('p1:here')?->damage(), 'rule 807.1.b.3 : [Assault] vaut 1');
    }

    /** 356.4 / 419.4.b / 356.4.e — une remise par carte FINALISÉE ce tour, à un minimum de 1. */
    public function test_battering_ram_costs_one_less_per_card_finalized_this_turn_to_a_minimum_of_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:ram', self::BATTERING_RAM, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(12);
        self::assertSame(5, $this->offeredEnergy($board, 'p0:ram'));

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:x'));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:y'));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:z'));
        self::assertSame(3, $this->offeredEnergy($board, 'p0:ram'), 'rule 740.1.a : les cartes de CE joueur');

        for ($i = 0; $i < 6; ++$i) {
            $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:more' . $i));
        }

        self::assertSame(1, $this->offeredEnergy($board, 'p0:ram'), 'rule 356.4.e');
    }

    /** L'événement compté est un paramètre : `Needlessly Large Yordle` (task-165) compte des Holds. */
    public function test_the_counted_event_is_a_parameter(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::NEEDLESSLY_LARGE_YORDLE)->isExecutable);
    }

    private function offeredEnergy(Boardgame $board, string $instanceId): ?int
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return $play->cost->energy;
            }
        }

        return null;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-164', 'Alice', 'Bo', rngSeed: 164, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function layers(): LayersResolver
    {
        $service = static::getContainer()->get(LayersResolver::class);
        \assert($service instanceof LayersResolver);

        return $service;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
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

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::AGAINST_THE_ODDS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
