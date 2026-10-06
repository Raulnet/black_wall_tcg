<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\Condition\NotedAtDeparture;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\DepartureNoteConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-184 — UNL, rangs 144 à 163** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksHundredFortyFourToHundredSixtyThreeTest extends KernelTestCase
{
    private const MADULI = 'unl-144-219';

    private const BANDLE_SOLDIER = 'unl-151-219';

    private const CRIMSON_PIGEONS = 'unl-154-219';

    private const LOYAL_PORO = 'unl-156-219';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 824.1.b.1 / 369.3 — « *[Level 3][>] I enter ready* » : le Replacement d'entrée, conditionné
     * par l'XP du contrôleur au moment où la carte entre.
     */
    public function test_bandle_soldier_enters_ready_only_from_level_three(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::BANDLE_SOLDIER)->isExecutable);

        foreach ([0 => true, 3 => false] as $xp => $exhausted) {
            $board = $this->board();
            $board->player(0)->addXp($xp);
            $board->player(0)->hand->add(new CardInstance('p0:soldier', self::BANDLE_SOLDIER, 0, 0, ZoneId::Hand));
            $this->fund($board);

            $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];
            $this->service(RiftboundPlayCardAction::class)->play($board, 0, 'p0:soldier', $base, 'base');

            $soldier = $board->player(0)->base->find('p0:soldier');
            self::assertNotNull($soldier, 'rule 359.2 : l’unité est posée');
            self::assertSame($exhausted, $soldier->isExhausted(), 'rule 824.1.c : ' . $xp . ' XP');
        }
    }

    /**
     * 364.3.a / 464.2.c — « *I have +2 [M] while I'm attacking with another unit* » : la condition
     * que la grammaire perdait, relue à chaque calcul.
     */
    public function test_crimson_pigeons_grow_only_while_attacking_with_another_unit(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::CRIMSON_PIGEONS)->isExecutable);

        $board = $this->board();
        $pigeons = new CardInstance('p0:pigeons', self::CRIMSON_PIGEONS, 0, 0, ZoneId::Battlefield);
        $other = new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($pigeons);
        $board->battlefieldAt(0)->units->add($other);
        $resolver = $this->service(LayersResolver::class);
        $printed = $resolver->of($board, $pigeons);
        self::assertNotNull($printed);

        $pigeons->addStatusMarker(Showdown::ATTACKER);
        self::assertSame($printed, $resolver->of($board, $pigeons), 'rule 364.3.a : seule, elle attaque sans bonus');

        $other->addStatusMarker(Showdown::ATTACKER);
        self::assertSame($printed + 2, $resolver->of($board, $pigeons), 'rule 464.2.c : avec une autre attaquante');

        $pigeons->removeStatusMarker(Showdown::ATTACKER);
        self::assertSame($printed, $resolver->of($board, $pigeons), 'rule 364.3.a : l’autre attaque, pas elle');
    }

    /**
     * 808.1.d.3 / 740.2.a — « *[Deathknell][>] If I didn't die alone, draw 1* » : la compagnie lue
     * sur la NOTE prise à la mort, jamais sur le plateau d'après.
     */
    public function test_loyal_poro_reads_the_company_noted_at_its_death(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::LOYAL_PORO)->isExecutable);

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::LOYAL_PORO);
        self::assertIsArray($artifact);
        $predicate = DepartureNoteConditionShape::read($artifact['abilities'][0]['effect']['condition']);
        self::assertInstanceOf(NotedAtDeparture::class, $predicate);
        $board = $this->board();

        $accompanied = (new EventFacts())->with(EventFact::Might, 2);
        $alone = $accompanied->with(EventFact::Alone, true);
        self::assertTrue($predicate->isSatisfiedBy($board, 0, null, $accompanied), 'rule 740.2.a : pas seule');
        self::assertFalse($predicate->isSatisfiedBy($board, 0, null, $alone), 'rule 740.2.a : seule');
        self::assertFalse($predicate->isSatisfiedBy($board, 0, null, new EventFacts()), 'rule 808.1.d.3 : aucune note');
    }

    /**
     * Les textes que la task-184 n'ouvre pas gardent leur refus PAR SON NOM, et chacun dit le
     * travail qu'il attend.
     */
    public function test_the_texts_left_out_keep_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([
            self::MADULI => 'conditional:comparison:right:stat_ref',
        ] as $cardId => $detail) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertFalse($compiled->isExecutable, $cardId);
            self::assertSame($detail, $compiled->detail, $cardId);
        }
    }

    private function fund(Boardgame $board): void
    {
        $board->player(0)->setEnergy(10);

        foreach (['fury', 'calm', 'mind', 'body', 'chaos', 'order'] as $domain) {
            $board->player(0)->addPower($domain, 3);
        }
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-184', 'Alice', 'Bo', rngSeed: 184, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::BANDLE_SOLDIER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
