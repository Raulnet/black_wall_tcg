<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-212, T2 — les populations et les lots** : `Avalanche` (418.1 / 107.1 : « *Deal 3 to all units in bases* »),
 * `Raving Witness` (425.1.a.2 / 708 / 711 : « *reveal the top card of your Main Deck. If it's [Mighty], draw it.
 * Otherwise, recycle it* »), `Suave Negotiator` (412.1 / 414 : « *choose an opponent. You and that player each draw 1*
 * ») et `Bedeviling Stranger` (355.5 / 383.3.a.3 / 056.2 : « *choose a battlefield. If there are 4 or more units there,
 * you may return an enemy unit there to its owner's hand* »).
 */
final class RadiancePopulationsAndLotsTest extends KernelTestCase
{
    private const WITNESS = 'rad-074-167';

    private const AVALANCHE = 'rad-079-167';

    private const NEGOTIATOR = 'rad-099-167';

    private const STRANGER = 'rad-107-167';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const UNIT = 'ogn-175-298';

    /** `Mega-Mech` — une unité sans texte, 8 [M]. */
    private const MIGHTY = 'ogn-088-298';

    public function test_the_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::WITNESS, self::AVALANCHE, self::NEGOTIATOR, self::STRANGER] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_avalanche_deals_to_every_unit_in_both_bases_and_none_at_a_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::AVALANCHE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $mine = new CardInstance('p0:base', self::MIGHTY, 0, 0, ZoneId::Base);
        $theirs = new CardInstance('p1:base', self::MIGHTY, 1, 1, ZoneId::Base);
        $away = new CardInstance('p1:away', self::MIGHTY, 1, 1, ZoneId::Battlefield);
        $board->player(0)->base->add($mine);
        $board->player(1)->base->add($theirs);
        $board->battlefieldAt(0)->units->add($away);

        $this->executor()->execute($board, 0, $effect, []);

        self::assertSame(3, $mine->damage(), 'rule 107.1 : la Base de chaque joueur');
        self::assertSame(3, $theirs->damage());
        self::assertSame(0, $away->damage(), '« in bases » : pas à un Battlefield');
    }

    public function test_the_witness_draws_a_mighty_card_and_recycles_another(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::WITNESS, 0)->effect;
        self::assertNotNull($effect);
        $conditional = $effect->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertTrue($conditional->subjectIsTopOfMainDeck, 'rule 424.1.a.2 : la carte révélée reste sur le deck');

        foreach ([[self::MIGHTY, true], [self::UNIT, false]] as [$top, $drawn]) {
            $board = $this->board();
            $board->battlefieldAt(0)->units->add(new CardInstance('p0:witness', self::WITNESS, 0, 0, ZoneId::Battlefield));
            $board->player(0)->mainDeck->add(new CardInstance('p0:top', $top, 0, 0, ZoneId::MainDeck));

            $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:witness');

            self::assertSame($drawn, $board->player(0)->hand->contains('p0:top'), $drawn ? 'rule 711 : 8 imprimée, Mighty — tirée' : '3 : pas Mighty');
            self::assertSame(!$drawn, $board->player(0)->mainDeck->contains('p0:top'), $drawn ? '' : 'rule 416.1.a : recyclée sous le Main Deck');
        }
    }

    public function test_the_negotiator_and_the_chosen_opponent_each_draw_one(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::NEGOTIATOR, 0)->effect;
        self::assertNotNull($effect);
        self::assertSame(0, $effect->steps[2]->actorStep, 'rule 411.1 : « that player » — le joueur du rang 0');

        $board = $this->board();
        $board->player(0)->mainDeck->add(new CardInstance('p0:deck', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(1)->mainDeck->add(new CardInstance('p1:deck', self::UNIT, 1, 1, ZoneId::MainDeck));

        $this->executor()->execute($board, 0, $effect, [0 => 'player:1'], sourceInstanceId: 'p0:negotiator');

        self::assertTrue($board->player(0)->hand->contains('p0:deck'), 'rule 413 : « You … draw 1 »');
        self::assertTrue($board->player(1)->hand->contains('p1:deck'), 'rule 413 : « … and that player … draw 1 »');
    }

    public function test_the_stranger_designates_up_front_and_asks_only_when_four_units_are_there(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::STRANGER, 1)->effect;
        self::assertNotNull($effect);
        self::assertNotNull($effect->steps[1]->requirement, 'rule 355.5 : l’unité ennemie se désigne à l’étape 2');
        self::assertTrue($effect->steps[2]->isOptional(), 'rule 383.3.a.3 : « you may » se décide à la résolution');

        foreach ([2 => false, 4 => true] as $count => $asks) {
            $board = $this->board();
            $board->battlefieldAt(0)->units->add(new CardInstance('p1:enemy', self::UNIT, 1, 1, ZoneId::Battlefield));
            for ($i = 1; $i < $count; ++$i) {
                $board->battlefieldAt(0)->units->add(new CardInstance('p0:ally' . $i, self::UNIT, 0, 0, ZoneId::Battlefield));
            }

            $stopped = $this->executor()->execute($board, 0, $effect, [0 => 'bf:0', 1 => 'p1:enemy'], sourceInstanceId: 'p0:stranger');

            self::assertSame($asks ? 2 : null, $stopped, $asks ? '4 unités : la question se pose' : 'moins de 4 : rien ne se demande');
            self::assertNotNull($board->battlefieldAt(0)->units->find('p1:enemy'), 'rien n’est rendu sans réponse');
        }
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-212-t2', 'Alice', 'Bo', rngSeed: 212, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::AVALANCHE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
