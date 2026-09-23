<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;
use App\Plugin\Riftbound\Game\Effect\PlayerRestrictionInstruction;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\PlayerRestriction;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **054.1 — un droit retiré à un JOUEUR** (task-145, T2, ⚖️ n°1 option A, schéma 1.54,
 * ADR 0077) : `Brynhir Thundersong` (« *opponents can't play cards this turn* ») et sa compagne
 * `Lilting Lullaby` (« *its controller can't play spells this turn* »).
 *
 * Le porteur est le joueur ({@see PlayerRestriction} `#pourquoi`), le lecteur est unique
 * (`Player::forbiddenToPlay()`), et il est lu à l'offre ET au refus doublé de `PlayCard::begin()`.
 */
final class PlayerRestrictionTest extends KernelTestCase
{
    private const BRYNHIR = 'ogn-026-298';

    private const LULLABY = 'unl-190-219';

    /** Une unité que le balayage paie avec des runes Fury (celle de `RiftboundPlayCardActionTest`). */
    private const UNIT = 'ogn-175-298';

    private const FURY_RUNE = 'ogn-007-298';

    public function test_brynhir_restricts_the_opponents_and_lullaby_the_controller_of_its_target(): void
    {
        $this->skipWithoutArtifacts();

        $brynhir = $this->compiler()->listeners(self::BRYNHIR);
        self::assertNotSame([], $brynhir);

        $lullaby = $this->compiler()->compile(self::LULLABY)->effect?->steps[1]->effect;
        self::assertInstanceOf(PlayerRestrictionInstruction::class, $lullaby);
        self::assertSame(PlayerRestriction::PlaySpells, $lullaby->restriction);
        self::assertSame(0, $lullaby->ofStep, '189 — le contrôleur du sort contré au rang 0');
    }

    public function test_the_restriction_travels_in_the_snapshot_and_a_1_53_payload_reads_none(): void
    {
        $fresh = json_decode((string) json_encode(new Player(0, 'Alice')), true);
        \assert(is_array($fresh));
        $player = Player::fromArray($fresh);
        self::assertSame([], $player->restrictions());
        self::assertArrayNotHasKey('restrictions', $player->jsonSerialize(), 'ABSENTE quand vide — un payload 1.53 à l’octet');

        $player->restrict(PlayerRestriction::PlayCards);
        $player->restrict(PlayerRestriction::PlayCards);
        $payload = json_decode((string) json_encode($player), true);
        \assert(is_array($payload));

        self::assertSame([['permission' => 'play_cards', 'duration' => 'this_turn']], $payload['restrictions']);
        self::assertSame([PlayerRestriction::PlayCards], Player::fromArray($payload)->restrictions());

        $payload['restrictions'] = [['permission' => 'play_units', 'duration' => 'this_turn']];
        try {
            Player::fromArray($payload);
            self::fail('un droit inconnu LÈVE');
        } catch (\ValueError) {
        }

        $payload['restrictions'] = [['permission' => 'play_cards', 'duration' => 'permanent']];
        $this->expectException(\InvalidArgumentException::class);
        Player::fromArray($payload);
    }

    public function test_the_offer_refuses_the_card_and_play_spells_spares_a_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding();
        self::assertNotSame([], $this->plays($board), 'sans droit retiré, l’unité est offerte');

        $board->player(0)->restrict(PlayerRestriction::PlaySpells);
        self::assertNotSame([], $this->plays($board), 'une unité n’est pas un sort');

        $board->player(0)->restrict(PlayerRestriction::PlayCards);
        self::assertSame([], $this->plays($board), '054.1 — plus aucune carte');

        $verdicts = $this->playables()->verdicts($board, 0, $this->base($board))['unplayable'];
        self::assertSame('play_forbidden', $verdicts[0]->describe()['reason']);
        self::assertSame('restricted', $verdicts[0]->describe()['layer']);
        self::assertSame('054.1', $verdicts[0]->describe()['rule']);
    }

    public function test_begin_doubles_the_refusal_and_the_ending_cleanup_lifts_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding();
        $board->player(0)->restrict(PlayerRestriction::PlayCards);

        try {
            $this->playCard()->begin($board, 0, 'p0:unit', ChainItemKind::Permanent, PlayLocation::base());
            self::fail('054.1 — une liste peut être contournée, une règle non');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('054.1', $refusal->rule);
        }

        $cleanup = static::getContainer()->get(Cleanup::class);
        \assert($cleanup instanceof Cleanup);
        $cleanup->invokeSpecial($board, SpecialCleanup::EndOfTurn);

        self::assertSame([], $board->player(0)->restrictions(), '317.2.c — le droit revient à la fin du tour');
    }

    public function test_lullaby_counters_and_restricts_the_controller_of_the_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = Boardgame::newDuel('m-lullaby', 'Alice', 'Bo', rngSeed: 145);
        $target = new ChainItem('p1:spell', 1, ChainItemKind::Spell);
        $target->finalize();
        $board->pushChainItem($target);
        $board->chain()->zone->add(new CardInstance('p1:spell', self::LULLABY, 1, 1, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:lullaby', 0, ChainItemKind::Spell));
        $board->chain()->zone->add(new CardInstance('p0:lullaby', self::LULLABY, 0, 0, ZoneId::Chain));

        $this->playCard()->resolveTopItem($board, $this->compiler()->compile(self::LULLABY)->effect, [0 => 'p1:spell']);

        self::assertSame([PlayerRestriction::PlaySpells], $board->player(1)->restrictions());
        self::assertSame([], $board->player(0)->restrictions());
    }

    private function boardHolding(): Boardgame
    {
        $board = Boardgame::newDuel('m-restrict', 'Alice', 'Bo', rngSeed: 145);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Hand));

        for ($i = 0; $i < 6; $i++) {
            $board->player(0)->base->add(new CardInstance('p0:rune:' . $i, self::FURY_RUNE, 0, 0, ZoneId::Base));
        }

        return $board;
    }

    /** @return list<object> */
    private function plays(Boardgame $board): array
    {
        return $this->playables()->of($board, 0, $this->base($board));
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        $view = static::getContainer()->get(RiftboundBaseView::class);
        \assert($view instanceof RiftboundBaseView);

        return $view->of($board, 0);
    }

    private function playables(): RiftboundPlayableCards
    {
        $service = static::getContainer()->get(RiftboundPlayableCards::class);
        \assert($service instanceof RiftboundPlayableCards);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::BRYNHIR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
