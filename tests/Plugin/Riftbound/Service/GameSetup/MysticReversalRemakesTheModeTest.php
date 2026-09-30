<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundModeActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-175, T3 — 752.1 : `Mystic Reversal` refait aussi le MODE** d'un sort modal. `Mesmerize`
 * (ven-052-166, « *Choose one — Return a friendly unit to its owner's hand. Give an enemy unit -2
 * [M] this turn.* ») joué par le siège 1 sur l'unité du siège 0 ; le siège 0 en prend le contrôle.
 */
final class MysticReversalRemakesTheModeTest extends KernelTestCase
{
    private const MYSTIC_REVERSAL = 'ogn-080-298';

    private const MESMERIZE = 'ven-052-166';

    /** `Shipyard Skulker`, une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_new_controller_is_asked_the_mode_first(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::NewChoices, $board->suspendedResolution()?->stage);
        self::assertSame(
            [RiftboundModeActions::actionId(0, 0), RiftboundModeActions::actionId(0, 1)],
            array_column($this->action()->pendingModes($board), 'id'),
            'rule 752.1 : les modes, le mode d’origine compris (753)',
        );
    }

    public function test_another_mode_retargets_its_own_instructions_and_resolves_for_the_new_controller(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);
        $this->action()->chooseMode($board, 0, RiftboundModeActions::actionId(0, 0), $this->base($board));

        // « *Return a friendly unit* » : une seule unité amie du siège 0 — posée sans question (355.10.d.2).
        self::assertTrue($this->action()->resumableResolution($board), 'rule 753.2 : rien d’autre à demander');
        $this->action()->resumeResolution($board);
        $this->action()->resolve($board);

        self::assertNotNull($board->player(0)->hand->find('p0:mine'), 'rule 752.1 : le nouveau mode, pour son nouveau contrôleur');
    }

    public function test_keeping_the_mode_keeps_the_former_target_as_an_answer(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);
        $this->action()->chooseMode($board, 0, RiftboundModeActions::actionId(0, 1), $this->base($board));

        $ids = array_column($this->action()->pendingTargets($board), 'id');
        self::assertContains(RiftboundTargetActions::keepId(0), $ids, 'rule 753 : même mode, « garder » reste une réponse');
        self::assertContains(RiftboundTargetActions::actionId(0, 'p1:theirs'), $ids);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-175-t3', 'Alice', 'Bo', rngSeed: 175, firstPlayerIndex: 1);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:theirs', self::UNIT, 1, 1, ZoneId::Battlefield));

        $board->chain()->zone->add(new CardInstance('p1:mesmerize', self::MESMERIZE, 1, 1, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p1:mesmerize',
            1,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [
                RiftboundEffectCompiler::MODE_CHOICE_KEY . '0' => 1,
                ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:mine',
            ],
            origin: ZoneId::Hand,
        ));
        $board->chain()->zone->add(new CardInstance('p0:reversal', self::MYSTIC_REVERSAL, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p0:reversal',
            0,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p1:mesmerize'],
            origin: ZoneId::Hand,
        ));

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::MYSTIC_REVERSAL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
