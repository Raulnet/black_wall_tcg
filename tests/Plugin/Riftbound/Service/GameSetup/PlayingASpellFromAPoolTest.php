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
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-175, T4 — 419.3 / 359.3 : un SORT pris dans un lot est JOUÉ**, et « *the rest* » attend sa
 * sortie de Chain (`PlayCard` `#le-reste-attend-le-sort`). `Void Rush` (sfd-188-221, « *Reveal the top
 * 2 cards of your Main Deck. You may play one of them, reducing its cost by [2]. Draw any you did not
 * play this way.* ») révèle `Blast of Power` et une unité.
 */
final class PlayingASpellFromAPoolTest extends KernelTestCase
{
    private const VOID_RUSH = 'sfd-188-221';

    private const PROMISING_FUTURE = 'ogn-115-298';

    /** `Recruit the Vanguard` — [6], « *Play four 1 [M] Recruit unit tokens.* » */
    private const RECRUIT_THE_VANGUARD = 'ogs-015-024';

    /** `Blast of Power` — « *Kill a unit at a battlefield.* » */
    private const BLAST = 'ogs-012-024';

    /** `Shipyard Skulker`, une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_a_spell_the_pool_cannot_pay_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->setEnergy(3);
        $this->action()->resolve($board);

        $ids = array_column($this->action()->pendingChoices($board), 'id');
        self::assertNotContains(RiftboundChoiceActions::actionId(0, 'p0:blast'), $ids, 'rule 358.2 / 419.3.c : une offre doit être vraie');
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p0:unit'), $ids);
    }

    public function test_a_spell_of_the_pool_is_played_and_the_rest_waits_for_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);

        $ids = array_column($this->action()->pendingChoices($board), 'id');
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p0:blast'), $ids, 'rule 419.3 : le sort du lot est offert');
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p0:unit'), $ids);

        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:blast'));

        self::assertTrue($this->parked($board), 'rule 359.3 : Void Rush attend le sort');
        self::assertSame('p0:blast', $board->chain()->oldestPending()?->instanceId, 'rule 419.3.b : Pending');
        self::assertNotNull($board->player(0)->mainDeck->find('p0:unit'), '« *then* » : le reste attend la sortie du sort');

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:unit']['id'], $this->base($board));

        if ($this->stillPending($board)) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        $this->action()->resolve($board);
        self::assertTrue($this->action()->resumableResolution($board));
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(1)->trash->contains('p1:unit'), 'rule 428 : le sort a résolu');
        self::assertNotNull($board->player(0)->hand->find('p0:unit'), 'rule 413.1 : « Draw any you did not play »');
        self::assertTrue($board->chainIsEmpty());
    }

    /**
     * **« *Starting with the next player, each player plays those cards* »** (`Promising Future`,
     * ogn-115-298) : le siège 1 pose son unité, puis le sort gardé par le siège 0 est joué par la frame
     * parquée, et la reprise repart au MÊME rang (`PlayCard` `#chaque-siege-joue`).
     */
    public function test_each_player_plays_the_spell_they_kept(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(withRush: false);
        $board->player(0)->setEnergy(0);
        $board->player(1)->mainDeck->add(new CardInstance('p1:kept', self::UNIT, 1, 1, ZoneId::MainDeck));
        $board->chain()->zone->add(new CardInstance('p0:future', self::PROMISING_FUTURE, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:future', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));

        $this->action()->resolve($board);
        self::assertContains(RiftboundChoiceActions::actionId(0, 'p0:blast'), array_column($this->action()->pendingChoices($board), 'id'), 'rule 419.3 : l’Energy est ignorée, le Power couvert');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:blast'));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:kept'));

        if ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertTrue($this->parked($board), 'rule 359.3 : la résolution attend le sort du siège 0');
        self::assertSame('base:1', $board->locationOf('p1:kept'), 'rule 303.2.a : le siège suivant a joué d’abord');

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:unit']['id'], $this->base($board));

        if ($this->stillPending($board)) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        $this->action()->resolve($board);
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(1)->trash->contains('p1:unit'), 'rule 428');
        self::assertTrue($board->chainIsEmpty(), 'Promising Future a fini');
    }

    /**
     * **`#un-sort-sans-question`** — un sort gardé sans cible et que « *ignoring Energy costs* » rend
     * gratuit (`Recruit the Vanguard`, [6]) ne pose aucune question : le moteur le finalise seul. Le gel
     * mesuré sur `Lux Infinite Combo` / `Garen Proving Grounds`, graine 2.
     */
    public function test_a_kept_spell_with_nothing_to_ask_is_finished_by_the_engine(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(withRush: false);
        $board->player(0)->setEnergy(0);
        $board->player(0)->mainDeck->add(new CardInstance('p0:recruits', self::RECRUIT_THE_VANGUARD, 0, 0, ZoneId::MainDeck));
        $board->player(1)->mainDeck->add(new CardInstance('p1:kept', self::UNIT, 1, 1, ZoneId::MainDeck));
        $board->chain()->zone->add(new CardInstance('p0:future', self::PROMISING_FUTURE, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:future', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));

        $this->action()->resolve($board);
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:recruits'));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:kept'));

        if ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertTrue($this->parked($board));
        self::assertTrue($this->action()->limitedSpellIsFinishable($board), 'rule 358 : rien à demander, le pool couvre zéro');
        $this->action()->finishLimitedSpell($board);
        self::assertFalse($this->stillPending($board), 'rule 359 : finalisé');
    }

    private function board(bool $withRush = true): Boardgame
    {
        $board = Boardgame::newDuel('m-175-t4', 'Alice', 'Bo', rngSeed: 175, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:unit', self::UNIT, 1, 1, ZoneId::Battlefield));
        // `Blast of Power` coûte [6][Order] ; `Void Rush` en retire [2].
        $board->player(0)->setEnergy(4);
        $board->player(0)->addPower('order', 1);
        $board->player(0)->mainDeck->add(new CardInstance('p0:filler', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->mainDeck->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->mainDeck->add(new CardInstance('p0:blast', self::BLAST, 0, 0, ZoneId::MainDeck));

        if ($withRush) {
            $board->chain()->zone->add(new CardInstance('p0:rush', self::VOID_RUSH, 0, 0, ZoneId::Chain));
            $board->pushChainItem(new ChainItem('p0:rush', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));
        }

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function stillPending(Boardgame $board): bool
    {
        return $board->chain()->oldestPending() !== null;
    }

    private function parked(Boardgame $board): bool
    {
        return $board->suspendedResolution()?->isParked() === true;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::VOID_RUSH) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
