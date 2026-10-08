<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-205 — les faits du tour que la grammaire perdait** : « *another* » (`Crumbling Sands`, 355.9.b,
 * 419.4.b), le sujet à deux natures (`Curator of the Sands`, 206, 206.1, 377.2.a) et la condition liée en
 * avant (`Undying Loyalty`, 356.4.b, 355.5).
 */
final class TurnFactsTheGrammarLostTest extends KernelTestCase
{
    private const CRUMBLING_SANDS = 'ven-039-166';

    /** `Hextech Ray` — un sort sans condition. */
    private const SPELL = 'ogn-009-298';

    public function test_crumbling_sands_designates_its_spell_before_the_condition(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::CRUMBLING_SANDS);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        $steps = $compilation->effect->steps ?? [];
        self::assertCount(2, $steps);
        self::assertInstanceOf(DesignationInstruction::class, $steps[0]->effect, 'rule 355.5 : la cible du counter, hissée');
        self::assertTrue($steps[0]->requirement?->onChain, 'rule 355.9.a.2 : un sort sur la Chain');
        self::assertSame('conditional:event_occurred:card_finalized', $steps[1]->effect->label());
    }

    public function test_crumbling_sands_does_nothing_when_the_countered_spell_is_the_only_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithTheEnemySpell();
        $this->resolveCrumblingSands($board);

        self::assertSame(ZoneId::Chain, $board->findCard('p1:spell')?->zone(), 'rule 355.9.b : « another » — le sort contré ne compte pas');
    }

    public function test_crumbling_sands_counters_when_the_opponent_played_another_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithTheEnemySpell();
        $board->player(1)->trash->add(new CardInstance('p1:earlier', self::SPELL, 1, 1, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:earlier'));
        $this->resolveCrumblingSands($board);

        self::assertSame(ZoneId::Trash, $board->findCard('p1:spell')?->zone(), 'rule 425.1.a : contré');
    }

    public function test_a_spell_of_its_own_controller_does_not_count(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithTheEnemySpell();
        $board->player(0)->trash->add(new CardInstance('p0:earlier', self::SPELL, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:earlier'));
        $this->resolveCrumblingSands($board);

        self::assertSame(ZoneId::Chain, $board->findCard('p1:spell')?->zone(), 'rule 740.1.a : « an opponent »');
    }

    /** Le sort adverse est sur la Chain, finalisé (419.4.b) : il est au registre du tour. */
    private function boardWithTheEnemySpell(): Boardgame
    {
        $board = Boardgame::newDuel('m-205-t1', 'Alice', 'Bo', rngSeed: 205);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $target = new ChainItem('p1:spell', 1, ChainItemKind::Spell);
        $target->finalize();
        $board->pushChainItem($target);
        $board->chain()->zone->add(new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Chain));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:spell'));

        return $board;
    }

    private function resolveCrumblingSands(Boardgame $board): void
    {
        $sands = new ChainItem('p0:sands', 0, ChainItemKind::Spell);
        $sands->finalize();
        $board->pushChainItem($sands);
        $board->chain()->zone->add(new CardInstance('p0:sands', self::CRUMBLING_SANDS, 0, 0, ZoneId::Chain));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:sands'));

        $this->playCard()->resolveTopItem($board, $this->compiler()->compile(self::CRUMBLING_SANDS)->effect, [0 => 'p1:spell']);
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

        if ($reader->read(self::CRUMBLING_SANDS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
