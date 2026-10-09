<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use App\Plugin\Riftbound\Service\GameSetup\TriggerListener;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-178, entrée 1 — « *When you discard me* » s'entend depuis le Trash** (383.2.c.1).
 *
 * ```
 * 383.2.c.1. If a Game Object has a Triggered Ability that is active in a specific zone, it is
 *            evaluated and subsequently triggered if it enters that zone at the same time that its
 *            Trigger's condition is met.
 * ```
 *
 * Les trois cartes du corpus dont une déclenchée écoute sa propre défausse : `Flame Chompers`
 * (ogn-006-298), `Mask Mother` (ven-094-166) et `Scrapheap` (ogn-182-298), la seule des trois dont la
 * Condition nomme AUSSI des faits du Board (« *When this is played, discarded, or killed* »).
 */
final class DiscardedIntoTheTrashTest extends KernelTestCase
{
    private const CHOMPERS = 'ogn-006-298';

    private const MASK_MOTHER = 'ven-094-166';

    private const SCRAPHEAP = 'ogn-182-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_the_discard_clause_listens_from_the_trash_and_the_others_stay_on_the_board(): void
    {
        $this->skipWithoutArtifacts();

        $heard = array_map(
            static fn (TriggerListener $listener): array => [
                array_map(static fn (GameEvent $event): string => $event->value, $listener->events),
                $listener->listensFromTrash,
            ],
            $this->compiler()->listeners(self::SCRAPHEAP),
        );

        self::assertSame([
            [['card_played', 'permanent_killed'], false],
            [['card_discarded'], true],
        ], $heard, '383.2.c.1 — seule la défausse change de zone');

        self::assertTrue($this->compiler()->listeners(self::CHOMPERS)[0]->listensFromTrash);
        self::assertTrue($this->compiler()->listeners(self::MASK_MOTHER)[0]->listensFromTrash);
    }

    /** @return iterable<string, array{string}> */
    public static function discardedCards(): iterable
    {
        yield 'Flame Chompers' => [self::CHOMPERS];
        yield 'Mask Mother' => [self::MASK_MOTHER];
        yield 'Scrapheap' => [self::SCRAPHEAP];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('discardedCards')]
    public function test_a_card_discarded_into_the_trash_triggers_from_there(string $cardId): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:discarded', $cardId, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardDiscarded, 0, 'p0:discarded'));
        $this->detector()->detect($board);

        self::assertCount(1, $board->chain()->items(), 'rule 383.2.c.1 : elle entre au Trash avec sa condition');
        self::assertSame('p0:discarded', $board->chain()->items()[0]->sourceInstanceId());
    }

    public function test_another_cards_discard_is_not_mine_and_the_hand_does_not_listen(): void
    {
        $this->skipWithoutArtifacts();

        // « *me* » — la défausse d'une AUTRE carte ne réveille pas celle qui dort au Trash.
        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:chompers', self::CHOMPERS, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardDiscarded, 0, 'p0:other'));
        $this->detector()->detect($board);
        self::assertSame([], $board->chain()->items());

        // Le jeu de `Scrapheap` s'entend toujours depuis le Board, jamais depuis le Trash.
        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:scrap', self::SCRAPHEAP, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:scrap'));
        $this->detector()->detect($board);
        self::assertSame([], $board->chain()->items());
    }

    /**
     * 420.3.b — « *pay [Fury] to play me* » : le coût de base est le prix du jeu, le Play ne fait pas
     * payer le coût imprimé une seconde fois (`RiftboundEffectCompiler` `#le-prix-du-jeu`).
     */
    public function test_the_play_that_follows_is_priced_by_the_base_cost(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::CHOMPERS, 0)->effect;
        self::assertNotNull($effect);

        $play = $effect->steps[0]->play;
        self::assertNotNull($play, '420.3 — un Limited Play');
        self::assertSame(BaseCostWaiver::All, $play->cost->waiver);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-178-e1', 'Alice', 'Bo', rngSeed: 178, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function detector(): RiftboundTriggerDetector
    {
        $service = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($service instanceof RiftboundTriggerDetector);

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

        if ($reader->read(self::CHOMPERS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
