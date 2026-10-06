<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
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
