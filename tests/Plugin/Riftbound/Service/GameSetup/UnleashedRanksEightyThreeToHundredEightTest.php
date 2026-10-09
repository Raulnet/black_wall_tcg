<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-182 — UNL, rangs 83 à 108** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksEightyThreeToHundredEightTest extends KernelTestCase
{
    private const WILY_NEWTFISH = 'unl-108-219';

    private const GENTLE_GEMDRAGON = 'unl-104-219';

    private const REPULSE = 'unl-106-219';

    private const DISPOSAL_ORDER = 'unl-103-219';

    private const GUTTER_PALACE = 'unl-088-219';

    private const LEBLANC = 'unl-090-219';

    /** `Keeper of Masks` — une unité à `[Temporary]`. */
    private const A_TEMPORARY_UNIT = 'unl-081-219';

    /** `Elder Dragon` — une autre unité Dragon. */
    private const ANOTHER_DRAGON = 'unl-118-219';

    /** `Disintegrate` — un sort. */
    private const A_SPELL = 'ogn-005-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 730.1 (schéma 1.80) — l'XP GAGNÉE ce tour : un gain la pose, une dépense ne la défait pas, le tour la vide. */
    public function test_the_xp_gained_this_turn_is_a_fact_of_the_turn(): void
    {
        $player = new Player(0, 'Alice');
        $player->addXp(2);
        $player->spendXp(2);

        self::assertSame(2, $player->xpGainedThisTurn(), 'rule 730.2 : la dépense ne défait pas le gain');
        self::assertSame(2, Player::fromArray(json_decode((string) json_encode($player), true))->xpGainedThisTurn(), 'schéma 1.80');

        $player->forgetPowerSpent();
        self::assertSame(0, $player->xpGainedThisTurn(), 'rule 730.1 : « this turn »');
        self::assertArrayNotHasKey('xpGainedThisTurn', $player->jsonSerialize(), 'ABSENTE à zéro');
    }

    /** 364.3 / 730.1 / 810 — « *If you've gained XP this turn, I have +1 [M] and [Ganking]* ». */
    public function test_wily_newtfish_grows_and_ganks_once_its_controller_gained_xp(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::WILY_NEWTFISH)->isExecutable);

        $board = $this->board();
        $newt = $this->unitAt($board, 'p0:newt', 0, 0, self::WILY_NEWTFISH);
        $might = $this->service(LayersResolver::class);
        $keywords = $this->service(KeywordsResolver::class);
        $before = $might->of($board, $newt);

        self::assertFalse($keywords->has($board, $newt, MoveKeyword::Ganking));

        $board->player(1)->addXp(1);
        self::assertSame($before, $might->of($board, $newt), 'rule 740.1.a : « you »');

        $board->player(0)->addXp(1);
        self::assertSame($before + 1, $might->of($board, $newt), 'rule 364.3');
        self::assertTrue($keywords->has($board, $newt, MoveKeyword::Ganking), 'rule 810');
    }

    /** 383.4.a / 150.2 — « *When you play me or another Dragon* » : un autre Dragon, pas une autre unité. */
    public function test_gentle_gemdragon_hears_another_dragon_played_and_not_a_vanilla(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::GENTLE_GEMDRAGON)->isExecutable);

        foreach ([self::ANOTHER_DRAGON => 1, self::VANILLA => 0] as $played => $expected) {
            $board = $this->board();
            $this->unitAt($board, 'p0:gem', 0, 0, self::GENTLE_GEMDRAGON);
            $this->unitAt($board, 'p0:played', 0, 0, $played);
            $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:played'));

            self::assertSame($expected, $this->triggered($board, 'p0:gem'), 'rule 150.2 : ' . $played);
        }

        $board = $this->board();
        $this->unitAt($board, 'p0:gem', 0, 0, self::GENTLE_GEMDRAGON);
        $this->unitAt($board, 'p1:played', 1, 0, self::ANOTHER_DRAGON);
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:played'));
        self::assertSame(0, $this->triggered($board, 'p0:gem'), 'rule 411.4 : « you play »');
    }

    /**
     * 359.3.e.9.a — « *Counter an enemy spell or ability that chooses IT and no other friendly unit* » :
     * un sort qui ne vise que l'unité choisie est offert, un sort qui en vise une seconde ne l'est pas.
     */
    public function test_repulse_counters_only_what_chooses_it_and_no_other_friend(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::REPULSE)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[1]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(0, $requirement->choosesOnlyStep, 'rule 359.3.e.9.a : le rang de l’unité choisie');

        foreach ([[['p0:a'], true], [['p0:a', 'p0:b'], false], [['p0:b'], false]] as [$targets, $offered]) {
            $board = $this->board();
            $this->unitAt($board, 'p0:a', 0, 0);
            $this->unitAt($board, 'p0:b', 0, 1);
            $spell = new CardInstance('p1:spell', self::A_SPELL, 1, 1, ZoneId::Chain);
            $board->chain()->zone->add($spell);
            $item = new ChainItem('p1:spell', 1, ChainItemKind::Spell, origin: ZoneId::Hand);
            foreach ($targets as $rank => $target) {
                $item->choose(ChainItem::TARGET_CHOICE_PREFIX . ':' . $rank, $target);
            }
            $item->finalize();
            $board->pushChainItem($item);

            $legal = $this->service(RiftboundTargetView::class)->legalFor(
                $board,
                0,
                $requirement,
                'p0:repulse',
                chosen: [0 => 'p0:a'],
            );

            self::assertSame($offered ? ['p1:spell'] : [], array_column($legal, 'instanceId'), implode('+', $targets));
        }
    }

    /** 355.10.a / 417.5 / 417.1.c — « *up to 3 cards from opponents' trashes. Their owners recycle them* ». */
    public function test_disposal_order_recycles_up_to_three_enemy_trash_cards_under_their_owners_deck(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::DISPOSAL_ORDER);
        self::assertTrue($compiled->isExecutable);
        self::assertSame([['choose', 'recycle'], ['draw']], $compiled->mode?->modes, 'rule 355.3');
        $mode = $this->compiler()->compile(self::DISPOSAL_ORDER, ['mode:0' => 0])->effect;
        self::assertNotNull($mode);
        $requirement = $mode->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(TargetZone::Trash, $requirement->zone);
        self::assertSame(TargetController::Enemy, $requirement->zoneOwner, 'rule 355.10.a : le Trash d’en face');
        self::assertSame(3, $requirement->maximum, 'rule 355.13 : « up to 3 »');

        $board = $this->board();
        foreach (['p1:t0', 'p1:t1', 'p1:t2', 'p1:t3'] as $id) {
            $board->player(1)->trash->add(new CardInstance($id, self::VANILLA, 1, 1, ZoneId::Trash));
        }
        $board->player(0)->trash->add(new CardInstance('p0:mine', self::VANILLA, 0, 0, ZoneId::Trash));

        $legal = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:order'), 'instanceId');
        self::assertSame(['p1:t0', 'p1:t1', 'p1:t2', 'p1:t3'], $legal, 'rule 355.10.a : jamais son propre Trash');

        $deck = count($board->player(1)->mainDeck->cards());
        $this->executor()->execute($board, 0, $mode, [0 => ['p1:t0', 'p1:t1', 'p1:t2']], 0, 'p0:order');

        self::assertSame(['p1:t3'], array_map(static fn (CardInstance $c): string => $c->instanceId, $board->player(1)->trash->cards()));
        self::assertSame($deck + 3, count($board->player(1)->mainDeck->cards()), 'rule 416.1.c : sous le deck du propriétaire');
    }

    /**
     * 195 / 196 — « *if you have exactly 4 cards in hand and exactly 4 units at battlefields, you win
     * the game* » : la fin immédiate par instruction, et un compte exact des deux populations.
     */
    public function test_gutter_palace_wins_with_exactly_four_cards_and_four_units_at_battlefields(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::GUTTER_PALACE)->isExecutable);

        $effect = $this->compiler()->compileAbility(self::GUTTER_PALACE, 0)->effect;
        self::assertNotNull($effect);

        foreach ([[4, 4, 0, 0], [4, 3, 1, null], [3, 4, 0, null], [4, 5, 0, null]] as [$hand, $atBattlefields, $atBase, $winner]) {
            $board = $this->board();
            for ($i = 0; $i < $hand; ++$i) {
                $board->player(0)->hand->add(new CardInstance('p0:hand:' . $i, self::VANILLA, 0, 0, ZoneId::Hand));
            }
            for ($i = 0; $i < $atBattlefields; ++$i) {
                $this->unitAt($board, 'p0:unit:' . $i, 0, $i % 2);
            }
            for ($i = 0; $i < $atBase; ++$i) {
                $board->player(0)->base->add(new CardInstance('p0:base:' . $i, self::VANILLA, 0, 0, ZoneId::Base));
            }
            $this->unitAt($board, 'p1:enemy', 1, 1);

            $this->executor()->execute($board, 0, $effect, [], 0, 'p0:palace');

            self::assertSame($winner, $board->winnerIndex(), 'rule 195 : ' . $hand . ' en main, ' . $atBattlefields . ' aux battlefields');
        }
    }

    /** 816.1.c / 359.3.f.1 — « *Your [Temporary] effects at my battlefield don't trigger* ». */
    public function test_leblanc_keeps_her_temporary_friends_at_her_battlefield_alive(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::LEBLANC)->isExecutable);

        $board = $this->board();
        $this->unitAt($board, 'p0:leblanc', 0, 0, self::LEBLANC);
        $this->unitAt($board, 'p0:here', 0, 0, self::A_TEMPORARY_UNIT);
        $this->unitAt($board, 'p0:there', 0, 1, self::A_TEMPORARY_UNIT);
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0, null));

        $placed = array_column($this->service(RiftboundTriggerDetector::class)->detect($board), 'instanceId');
        $waiting = array_map(static fn ($trigger): string => (string) $trigger->instanceId, $board->pendingTriggers()->triggers);
        self::assertSame(['p0:there'], [...$placed, ...$waiting], 'rule 816.1.c à son battlefield, 359.3.f.1 ailleurs');

        $board = $this->board();
        $this->unitAt($board, 'p1:leblanc', 1, 0, self::LEBLANC);
        $this->unitAt($board, 'p0:here', 0, 0, self::A_TEMPORARY_UNIT);
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0, null));
        self::assertSame(1, $this->triggered($board, 'p0:here'), 'rule 740.1.a : « YOUR [Temporary] effects »');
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
        $board = Boardgame::newDuel('m-182', 'Alice', 'Bo', rngSeed: 182, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::REPULSE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
