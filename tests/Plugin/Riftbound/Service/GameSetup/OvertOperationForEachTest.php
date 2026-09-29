<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ForEachInstruction;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.10.d / 383.3.a.3 / 702.2.b — « *For each friendly unit, you may spend its buff to ready it.
 * Then buff all friendly units.* »** (`Overt Operation`, ogn-153-298, task-151 T3, ⚖️ n°7).
 *
 * N questions à UN rang ({@see ForEachInstruction} `#n-questions-a-un-rang`) : la question du
 * premier membre qui n'a pas répondu, son identifiant porte l'instance du MEMBRE, la réponse est
 * figée dans les choix de l'item, et la reprise revient au même rang jusqu'au dernier membre.
 */
final class OvertOperationForEachTest extends KernelTestCase
{
    use ServedAnswers;

    private const OVERT = 'ogn-153-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_the_card_compiles_and_the_player_for_eaches_are_named(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::OVERT);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        self::assertInstanceOf(ForEachInstruction::class, $compiled->effect->steps[0]->effect);
        self::assertCount(2, $compiled->effect->steps, '« Then buff all friendly units » est le rang suivant');

        // `King's Edict` (ogn-237-298) a quitté cette liste (task-161) : son `for_each` sur les
        // adversaires est lu avec le `kill` qui le suit (`RiftboundEffectCompiler` `#les-autres-choisissent`).
        // `Cataclysmic Duel` et `Divine Judgment` l'ont quittée à leur tour (task-162) : « *each player
        // chooses … the rest* » est lu avec ses actions (`EachSeatKeepsShape`).
        foreach (['unl-164-219' => 'each_player'] as $cardId => $role) {
            $refused = $this->compiler()->compile($cardId);
            self::assertFalse($refused->isExecutable, $cardId);
            self::assertSame(EffectCompilationRefusal::UnsupportedNode, $refused->refusal, $cardId);
            self::assertSame('for_each:reference:' . $role, $refused->detail, $cardId . ' : « each player » est un autre geste');
        }
    }

    public function test_each_member_is_asked_in_turn_then_all_friendly_units_are_buffed(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $first = $this->unit($board, 'p0:a', buffed: true);
        $second = $this->unit($board, 'p0:b', buffed: true);
        $bare = $this->unit($board, 'p0:c', buffed: false);

        $this->playAndResolve($board);

        // Premier membre : buffé, donc `accept` est offert, à l'instance du MEMBRE.
        self::assertSame(SuspensionStage::ResolutionCost, $board->suspendedResolution()?->stage);
        self::assertSame(
            [RiftboundResolutionCost::acceptActionId('p0:a'), RiftboundResolutionCost::declineActionId('p0:a')],
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
        );
        self::assertSame('p0:a', $this->action()->pendingResolutionCostDetail($board)['memberInstanceId'] ?? null);
        self::assertSame(['answers' => ['accept', 'decline']], $this->servedAnswers($board, 0), 'task-172');
        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::acceptActionId('p0:a'));
        self::assertFalse($first->isExhausted(), 'rule 415 : « ready it »');
        self::assertFalse($first->isBuffed(), 'rule 702.2.b : son buff est dépensé');
        $this->action()->resumeResolution($board);

        // Deuxième : décliné — il reste épuisé et garde son buff.
        self::assertSame(RiftboundResolutionCost::declineActionId('p0:b'), array_column($this->action()->pendingResolutionCosts($board), 'id')[1]);
        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::declineActionId('p0:b'));
        $this->action()->resumeResolution($board);

        // Troisième : sans buff, `accept` ne paierait rien (702.2.b.1) — seul `decline` est offert.
        self::assertSame(
            [RiftboundResolutionCost::declineActionId('p0:c')],
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
        );
        self::assertSame(['answers' => ['decline']], $this->servedAnswers($board, 0), 'task-172 — une offre doit être vraie');
        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::declineActionId('p0:c'));
        $this->action()->resumeResolution($board);

        self::assertNull($board->suspendedResolution(), 'tous les membres ont répondu');
        self::assertTrue($second->isExhausted(), '« you may » décliné');
        self::assertTrue($bare->isExhausted());
        // « Then buff all friendly units » — chacun, dont celui qui vient de dépenser le sien.
        foreach ([$first, $second, $bare] as $unit) {
            self::assertTrue($unit->isBuffed(), $unit->instanceId . ' : rule 426');
        }
    }

    public function test_with_no_friendly_unit_nothing_is_asked(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->playAndResolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 355.10.d : une population vide ne demande rien');
    }

    private function unit(Boardgame $board, string $id, bool $buffed): CardInstance
    {
        $unit = new CardInstance($id, self::VANILLA, 0, 0, ZoneId::Base);
        $unit->setExhausted(true);

        if ($buffed) {
            $unit->placeBuff();
        }

        $board->player(0)->base->add($unit);

        return $unit;
    }

    private function playAndResolve(Boardgame $board): void
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];
        $this->action()->play($board, 0, 'p0:overt', $base);
        self::assertCount(1, $board->chain()->items(), 'rule 359.3 : le sort attend sur la Chain');
        $this->action()->resolve($board);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-151-t3', 'Alice', 'Bo', rngSeed: 151, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:overt', self::OVERT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(5);
        $board->player(0)->addPower('body', 2);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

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

        if ($reader->read(self::OVERT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
