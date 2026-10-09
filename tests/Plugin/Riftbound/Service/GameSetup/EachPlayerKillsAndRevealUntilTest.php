<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-154 T2 — deux gestes du règlement que le moteur ne savait pas dérouler**, sur les
 * artefacts réels.
 *
 * - `Acceptable Losses` / `Cull the Weak` — « *Each player kills one of their gear / units* » : pas
 *   une cible (355.10.e), une désignation PAR SIÈGE en résolution, dans l'ordre du tour, et les
 *   objets meurent ensemble (`PlayCard` `#chaque-siege-designe`) ;
 * - `Dazzling Aurora` — « *reveal cards from the top of your Main Deck until you reveal a unit. Play
 *   it, ignoring its cost, and recycle the rest* » : un lot dont la taille se lit au deck (432.1.c),
 *   sans question (`PlayCard` `#reveler-jusqua`).
 */
final class EachPlayerKillsAndRevealUntilTest extends KernelTestCase
{
    private const ACCEPTABLE_LOSSES = 'ogn-179-298';

    private const CULL = 'ogn-209-298';

    private const AURORA = 'ogn-160-298';

    /** `Altar of Memories` — un gear. */
    private const GEAR = 'sfd-169-221';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    /** `Acceptable Losses` lui-même — un sort, pour un deck qui en porte. */
    private const SPELL = 'ogn-179-298';

    public function test_the_three_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::ACCEPTABLE_LOSSES, self::CULL, self::AURORA] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_each_player_designates_one_of_their_gear_in_turn_then_both_die(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:losses', self::ACCEPTABLE_LOSSES, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $this->gear($board, 'p0:g1', 0);
        $this->gear($board, 'p0:g2', 0);
        $this->gear($board, 'p1:g1', 1);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];
        $this->action()->play($board, 0, 'p0:losses', $base);
        $this->action()->resolve($board);

        // 303.2.a — le Turn Player d'abord, parmi SES gear, et rien de l'adversaire.
        self::assertSame(SuspensionStage::EachSeatChoice, $board->suspendedResolution()?->stage);
        self::assertSame(0, $this->awaitedSeat($board));
        self::assertSame(
            [RiftboundChoiceActions::actionId(0, 'p0:g1'), RiftboundChoiceActions::actionId(0, 'p0:g2')],
            array_column($this->action()->pendingChoices($board), 'id'),
        );
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:g2'));
        self::assertNotNull($board->findCard('p0:g2'), 'rule 428 : rien ne meurt avant que tous aient désigné');

        // Puis l'autre siège, qui n'a qu'une réponse — et elle est quand même la sienne (412.1).
        self::assertSame(1, $this->awaitedSeat($board));
        self::assertSame([RiftboundChoiceActions::actionId(0, 'p1:g1')], array_column($this->action()->pendingChoices($board), 'id'));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:g1'));
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(0)->trash->contains('p0:g2'));
        self::assertTrue($board->player(1)->trash->contains('p1:g1'));
        self::assertSame('base:0', $board->locationOf('p0:g1'), 'rule 411.1 : un seul par joueur');
    }

    public function test_a_seat_with_nothing_to_designate_is_not_asked(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:losses', self::ACCEPTABLE_LOSSES, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $this->gear($board, 'p1:g1', 1);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];
        $this->action()->play($board, 0, 'p0:losses', $base);
        $this->action()->resolve($board);

        self::assertSame(1, $this->awaitedSeat($board), 'rule 359.3.e.11 : le siège 0 n’a rien, il n’est pas interrogé');
    }

    public function test_aurora_reveals_down_to_the_first_unit_plays_it_and_recycles_the_rest(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $aurora = new CardInstance('p0:aurora', self::AURORA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($aurora);
        // Le dessus du Main Deck est la FIN de la liste : de bas en haut, sous-la-pile puis le lot.
        foreach (['p0:deep', 'p0:unit', 'p0:spell-b', 'p0:spell-a'] as $id) {
            $board->player(0)->mainDeck->add(new CardInstance($id, $id === 'p0:unit' || $id === 'p0:deep' ? self::UNIT : self::SPELL, 0, 0, ZoneId::MainDeck));
        }

        $board->pushChainItem(new ChainItem('p0:aurora', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 431.1.c : aucune question — la prise est déterminée');
        self::assertNotNull($board->locationOf('p0:unit'), 'rule 419.3 / 356.1.b.1 : l’unité est jouée, coût ignoré');
        $deck = array_map(static fn (CardInstance $card): string => $card->instanceId, $board->player(0)->mainDeck->cards());
        self::assertSame('p0:deep', end($deck) ?: null, 'la carte sous l’unité n’a jamais été révélée : elle reste au dessus');
        self::assertCount(3, $deck, 'rule 416 : les deux sorts révélés sont au fond');
        self::assertNotSame('p0:deep', $deck[0]);
    }

    private function awaitedSeat(Boardgame $board): ?int
    {
        return $board->suspendedResolution()?->seatIndex;
    }

    private function gear(Boardgame $board, string $id, int $seat): void
    {
        $board->player($seat)->base->add(new CardInstance($id, self::GEAR, $seat, $seat, ZoneId::Base));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-154-t2', 'Alice', 'Bo', rngSeed: 154, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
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
        $reader = $this->service(RiftboundCardAstReader::class);

        if ($reader->read(self::AURORA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
