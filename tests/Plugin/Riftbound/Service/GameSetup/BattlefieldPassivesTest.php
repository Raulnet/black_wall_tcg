<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Hide;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\VictoryScore;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-159, T1** — trois lectures DÉRIVÉES de passives de Battlefield, aucune stockée :
 * « *Units here have +1 [M]* » / « *[Ganking]* » des deux camps (199.1, 479.4, 479.3), le Victory
 * Score que `Aspirant's Climb` augmente (194.3.a) et l'occupation de la Facedown Zone que `Bandle
 * Tree` augmente (107.3.b.1).
 */
final class BattlefieldPassivesTest extends KernelTestCase
{
    private const TRIFARIAN = 'ogn-294-298';

    private const WINDSWEPT = 'ogn-297-298';

    private const ASPIRANT = 'ogn-276-298';

    private const BANDLE_TREE = 'ogn-278-298';

    /** `Altar to Unity` — un Battlefield sans passive continue. */
    private const PLAIN = 'ogn-275-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    public function test_the_four_battlefields_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::TRIFARIAN, self::WINDSWEPT, self::ASPIRANT, self::BANDLE_TREE] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }
    }

    /** 199.1 / 479.4 — « *Units here* » : les deux camps, à cette Location seulement, contrôlé ou non. */
    public function test_units_here_get_the_might_of_both_sides(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::TRIFARIAN, self::PLAIN, controllerOfFirst: null);
        $mine = new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $theirs = new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $away = new CardInstance('p0:away', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $home = new CardInstance('p1:home', self::VANILLA, 1, 1, ZoneId::Base);
        $board->battlefieldAt(0)->units->add($mine);
        $board->battlefieldAt(0)->units->add($theirs);
        $board->battlefieldAt(1)->units->add($away);
        $board->player(1)->base->add($home);

        $layers = $this->layers();
        self::assertSame(4, $layers->of($board, $mine), 'rule 199.1 : « units here »');
        self::assertSame(4, $layers->of($board, $theirs), 'aucun camp nommé');
        self::assertSame(3, $layers->of($board, $away));
        self::assertSame(3, $layers->of($board, $home));

        $board->battlefieldAt(0)->setController(1);
        self::assertSame(4, $layers->of($board, $mine), 'rule 190.6 : le contrôle ne change rien à la passive');
    }

    /** 479.3 / 810 — « *Units here have [Ganking]* ». */
    public function test_units_here_get_ganking(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::WINDSWEPT, self::PLAIN, controllerOfFirst: 0);
        $theirs = new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $away = new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($theirs);
        $board->battlefieldAt(1)->units->add($away);

        self::assertTrue($this->layers()->grantsKeywordFromAPassive($board, $theirs, MoveKeyword::Ganking));
        self::assertFalse($this->layers()->grantsKeywordFromAPassive($board, $away, MoveKeyword::Ganking));
    }

    /** 194.3.a / 194.2 — le Victory Score courant, dérivé, lu par le Victory Check. */
    public function test_aspirants_climb_raises_the_victory_score(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::ASPIRANT, self::PLAIN, controllerOfFirst: null);
        $score = new VictoryScore($this->printed());
        self::assertSame(9, $score->of($board), 'rule 194.3.a : 8 + 1');
        self::assertSame(8, $score->of($this->board(self::PLAIN, self::PLAIN, controllerOfFirst: null)));

        $cleanup = static::getContainer()->get(Cleanup::class);
        \assert($cleanup instanceof Cleanup);
        self::assertSame(9, $cleanup->victoryScore($board));

        $board->player(0)->addPoints(8);
        $board->checkVictoryCondition($cleanup->victoryScore($board));
        self::assertFalse($board->isGameOver(), 'rule 194.2 : 8 points ne suffisent plus');

        $board->player(0)->addPoints(1);
        $board->checkVictoryCondition($cleanup->victoryScore($board));
        self::assertTrue($board->isGameOver());
        self::assertSame(0, $board->winnerIndex());
    }

    /** 107.3.b / 107.3.b.1 — deux cartes cachées chez `Bandle Tree`, une seule ailleurs. */
    public function test_bandle_tree_admits_an_additional_hidden_card(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::BANDLE_TREE, self::PLAIN, controllerOfFirst: 0);
        $board->battlefieldAt(1)->setController(0);
        $grants = new PermissionGrants($this->printed());

        self::assertSame(2, $grants->maximumOccupancy($board, 0), 'rule 107.3.b.1');
        self::assertSame(1, $grants->maximumOccupancy($board, 1), 'rule 107.3.b');

        $hide = new Hide(new ZoneTransfer(), new RunePoolPayment(), $grants);
        foreach (['a', 'b'] as $suffix) {
            $card = new CardInstance('p0:hand:'.$suffix, self::VANILLA, 0, 0, ZoneId::Hand);
            $board->player(0)->hand->add($card);
            $board->player(0)->addPower('fury');
            $hide->perform($board, 0, $card->instanceId, 0, new CardCost(0, 0, [], 1));
        }
        self::assertSame(2, $board->battlefieldAt(0)->facedownZone->count());

        $third = new CardInstance('p0:hand:c', self::VANILLA, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($third);
        $board->player(0)->addPower('fury');

        try {
            $hide->perform($board, 0, $third->instanceId, 0, new CardCost(0, 0, [], 1));
            self::fail('rule 107.3.b : la troisième dépasse le plafond');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('107.3.b', $refusal->rule);
        }

        // 190.6.d — sans contrôleur, « *you* » ne désigne personne.
        $board->battlefieldAt(0)->setController(null);
        self::assertSame(1, $grants->maximumOccupancy($board, 0));
    }

    private function board(string $first, string $second, ?int $controllerOfFirst): Boardgame
    {
        $board = Boardgame::newDuel('m-159-t1', 'Alice', 'Bo', rngSeed: 159, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $first, 0, 0, ZoneId::Battlefield), controllerIndex: $controllerOfFirst),
            new Battlefield(new CardInstance('bf:1', $second, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    private function layers(): LayersResolver
    {
        return new LayersResolver($this->printed());
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        $service = static::getContainer()->get(RiftboundPrintedCharacteristics::class);
        \assert($service instanceof RiftboundPrintedCharacteristics);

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

        if ($reader->read(self::TRIFARIAN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
