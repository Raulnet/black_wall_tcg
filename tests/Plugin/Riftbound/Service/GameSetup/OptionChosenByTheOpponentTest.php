<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundModeActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-148, tranche 2 — un MODE posé à l'ADVERSAIRE** (355.3, 485) : `Party Favors` (ogn-071-298),
 * « *Each other player chooses Cards or Runes* » ({@see \App\Plugin\Riftbound\Service\GameSetup\OptionChoiceShape}).
 */
final class OptionChosenByTheOpponentTest extends KernelTestCase
{
    private const PARTY_FAVORS = 'ogn-071-298';

    private const IVERN = 'unl-177-219';

    private const VANILLA = 'ogn-175-298';

    public function test_party_favors_compiles_to_two_modes_asked_to_the_opponent(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::PARTY_FAVORS);

        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNotNull($compilation->mode);
        self::assertTrue($compilation->mode->askedToAnOpponent, '485 — « each other player »');
        self::assertCount(2, $compilation->mode->modes, '355.3 — Cards ou Runes');

        $cards = $this->compiler()->compile(self::PARTY_FAVORS, ['mode:0' => 0]);
        self::assertNotNull($cards->effect);
        self::assertCount(1, $cards->effect->steps, '« you and that player each draw 1 » — UN pas de chaque joueur');
        self::assertSame(ExecutableEffect::Draw, $cards->effect->steps[0]->effect);
        self::assertTrue($cards->effect->steps[0]->byEachSeat);

        $runes = $this->compiler()->compile(self::PARTY_FAVORS, ['mode:0' => 1]);
        self::assertNotNull($runes->effect);
        self::assertSame(ExecutableEffect::Channel, $runes->effect->steps[0]->effect);
        self::assertTrue($runes->effect->steps[0]->byEachSeat);
        self::assertTrue($runes->effect->steps[0]->entersExhausted, '430.2 — « channel 1 rune exhausted »');
    }

    /**
     * Task-185 — `Ivern` RÉEMPLOIE le tag choisi (`OptionChoiceShape` `#ivern`) : chaque option devient
     * un mode dont le pas porte SA valeur (477.1.a), et la carte entre.
     */
    public function test_ivern_reuses_the_chosen_tag_as_one_mode_per_option(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compileAbility(self::IVERN, 0);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNotNull($compilation->mode);
        self::assertCount(4, $compilation->mode->modes, '355.3 — Bird, Cat, Dog ou Poro');
        self::assertFalse($compilation->mode->askedToAnOpponent, '337.1 — le contrôleur choisit');
    }

    /**
     * **L'adversaire répond, et le Process of Play reprend chez le contrôleur** : la question
     * ouvre un arrêt au siège d'en face (`awaitedSeat()`), puis les deux sièges piochent.
     */
    public function test_the_opponent_chooses_and_both_players_draw(): void
    {
        $this->skipWithoutArtifacts();

        $board = Boardgame::newDuel('m-148-favors', 'Alice', 'Bo', rngSeed: 148);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->player(0)->hand->add(new CardInstance('p0:favors', self::PARTY_FAVORS, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(5);

        foreach ([0, 1] as $seat) {
            foreach ([1, 2] as $copy) {
                $board->player($seat)->mainDeck->add(
                    new CardInstance(sprintf('p%d:deck:%d', $seat, $copy), self::VANILLA, $seat, $seat, ZoneId::MainDeck),
                );
            }
        }

        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        $this->action()->play($board, 0, 'p0:favors', $base);

        self::assertSame(1, $this->engine()->awaitedSeat($board), '355.3 — la question va à l’adversaire');

        $opponent = $this->seatOffer()->of($board, 1);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $opponentBase */
        $opponentBase = $opponent['base'];
        $this->action()->chooseMode($board, 1, RiftboundModeActions::actionId(0, 0), $opponentBase);

        self::assertNull($board->suspendedResolution(), 'l’arrêt se referme');
        self::assertCount(0, $board->player(0)->hand->cards(), 'la carte est jouée');

        while (!$board->chainIsEmpty()) {
            $this->action()->resolve($board);
        }

        self::assertCount(1, $board->player(0)->hand->cards(), '413 — le contrôleur pioche');
        self::assertCount(1, $board->player(1)->hand->cards(), '413 — l’adversaire pioche');
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function engine(): RiftboundTurnEngine
    {
        $service = static::getContainer()->get(RiftboundTurnEngine::class);
        \assert($service instanceof RiftboundTurnEngine);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::PARTY_FAVORS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
