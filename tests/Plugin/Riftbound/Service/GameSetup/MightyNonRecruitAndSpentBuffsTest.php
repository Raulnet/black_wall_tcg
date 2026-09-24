<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ForEachInstruction;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-158, T1** — « *another non-Recruit unit* » (`Viktor, Leader`, 133.8.a / 187.1), « *[Mighty]* »
 * lu sur la Might courante ou imprimée (`Relentless Storm`, 708 / 710 / 711), une passive à soi sous
 * « *While I'm [Mighty]* » (`Fiora, Victorious`, l'exemple de la 476.3) et « *spend any number of
 * buffs. For each buff spent, …* » (`Albus Ferros`, 702.2.b / 702.3 / 355.13).
 */
final class MightyNonRecruitAndSpentBuffsTest extends KernelTestCase
{
    private const VIKTOR = 'ogn-246-298';

    private const RELENTLESS_STORM = 'ogn-249-298';

    private const FIORA = 'ogn-232-298';

    private const ALBUS = 'ogn-230-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Mega-Mech` — une unité sans texte, 8 [M] imprimés. */
    private const MIGHTY_VANILLA = 'ogn-088-298';

    private const RUNE = 'ogn-126-298';

    /** 133.8.a / 187.1 — une unité amie meurt : un Recruit ; le Recruit meurt : rien. */
    public function test_viktor_answers_every_death_but_a_recruits(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:viktor', self::VIKTOR, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:dies', self::VANILLA, 0, 0, ZoneId::Base));

        $this->kill()->byInstruction($board, $board->findCard('p0:dies') ?? self::fail('unit'));
        $this->detector()->detect($board);
        self::assertCount(1, $board->chain()->items(), 'rule 383 : « When another unit you control dies »');
        $this->action()->resolve($board);

        $recruits = array_values(array_filter(
            $board->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->isToken,
        ));
        self::assertCount(1, $recruits, 'rule 187.1 : un Recruit à la Base');

        $this->kill()->byInstruction($board, $recruits[0]);
        $this->detector()->detect($board);
        self::assertSame([], $board->chain()->items(), 'rule 133.8.a : « non-Recruit » — il ne boucle pas sur les siens');
    }

    /** 711 — une unité jouée est sur la Chain : son imprimée ; 710 — sur le Board, la courante. */
    public function test_relentless_storm_reads_the_printed_might_of_a_played_unit(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compileAbility(self::RELENTLESS_STORM, 0)->isExecutable);

        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:storm', self::RELENTLESS_STORM, 0, 0, ZoneId::LegendZone));
        $board->chain()->zone->add(new CardInstance('p0:small', self::VANILLA, 0, 0, ZoneId::Chain));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:small', playedFrom: ZoneId::Hand));
        $this->detector()->detect($board);
        self::assertSame([], $board->chain()->items(), 'rule 708 : 3 [M] n’est pas Mighty');

        $board->chain()->zone->add(new CardInstance('p0:big', self::MIGHTY_VANILLA, 0, 0, ZoneId::Chain));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:big', playedFrom: ZoneId::Hand));
        $this->detector()->detect($board);
        self::assertCount(1, $board->chain()->items(), 'rule 711 : 8 [M] imprimés sur la Chain');

        self::assertTrue(SubjectCondition::Mighty->admits(new CardInstance('x', self::VANILLA, 0, 0, ZoneId::Base), null, 5));
        self::assertFalse(SubjectCondition::Mighty->admits(new CardInstance('x', self::VANILLA, 0, 0, ZoneId::Base), null, 4));
        self::assertFalse(SubjectCondition::Mighty->admits(new CardInstance('x', self::VANILLA, 0, 0, ZoneId::Base)), 'null : pas une Unit');
    }

    /** 476.3 — l'exemple de la règle : 4 [M] sans mot-clef, buffée 5 [M] et les trois mots-clefs. */
    public function test_fiora_gains_her_keywords_exactly_while_she_is_mighty(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $fiora = new CardInstance('p0:fiora', self::FIORA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($fiora);
        $layers = $this->layers();

        self::assertSame(4, $layers->of($board, $fiora));
        self::assertSame(0, $layers->deflectValueOf($board, $fiora), 'rule 708 : pas Mighty, pas de Deflect');
        self::assertFalse($layers->grantsKeywordFromAPassive($board, $fiora, MoveKeyword::Ganking));

        $fiora->placeBuff();

        self::assertSame(5, $layers->of($board, $fiora), 'rule 476.3 : 5 [M], Shield sans effet hors défense');
        self::assertSame(1, $layers->deflectValueOf($board, $fiora), 'rule 476.3 : Deflect');
        self::assertTrue($layers->grantsKeywordFromAPassive($board, $fiora, MoveKeyword::Ganking), 'rule 476.3 : Ganking');
    }

    /** 702.2.b / 702.3 / 355.13 — un oui/non par unité amie buffée, un rune par buff dépensé. */
    public function test_albus_channels_one_rune_per_buff_spent(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::ALBUS, 0);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $forEach = $compiled->effect?->steps[0]->effect;
        self::assertInstanceOf(ForEachInstruction::class, $forEach);
        self::assertSame(TargetState::Buffed, $forEach->population->state, 'rule 702.2.b.1');

        $board = $this->board();
        foreach (['r1', 'r2', 'r3'] as $rune) {
            $board->player(0)->runeDeck->add(new CardInstance('p0:' . $rune, self::RUNE, 0, 0, ZoneId::RuneDeck));
        }
        $board->player(0)->base->add(new CardInstance('p0:albus', self::ALBUS, 0, 0, ZoneId::Base));
        foreach (['a', 'b'] as $id) {
            $unit = new CardInstance('p0:' . $id, self::VANILLA, 0, 0, ZoneId::Base);
            $unit->placeBuff();
            $board->player(0)->base->add($unit);
        }

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:albus', playedFrom: ZoneId::Hand));
        $this->detector()->detect($board);
        $this->action()->resolve($board);

        // `p0:albus` n'a pas de buff : seuls les deux membres buffés reçoivent une vraie question.
        $answers = ['p0:albus' => false, 'p0:a' => true, 'p0:b' => false];
        while ($board->suspendedResolution()?->stage === SuspensionStage::ResolutionCost) {
            $member = (string) ($this->action()->pendingResolutionCostDetail($board)['memberInstanceId'] ?? '');
            $id = ($answers[$member] ?? false)
                ? RiftboundResolutionCost::acceptActionId($member)
                : RiftboundResolutionCost::declineActionId($member);
            $this->action()->decideResolutionCost($board, 0, $id);
            $this->action()->resumeResolution($board);
        }

        self::assertFalse($board->findCard('p0:a')?->isBuffed(), 'rule 702.2.b : dépensé');
        self::assertTrue($board->findCard('p0:b')?->isBuffed(), 'rule 355.13 : décliné');
        self::assertCount(2, $board->player(0)->runeDeck->cards(), 'rule 430 : un rune par buff dépensé');
        $channelled = array_values(array_filter(
            $board->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->cardId === self::RUNE,
        ));
        self::assertCount(1, $channelled);
        self::assertTrue($channelled[0]->isExhausted(), 'rule 430.2 : « exhausted »');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-158-t1', 'Alice', 'Bo', rngSeed: 158, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function kill(): Kill
    {
        $service = static::getContainer()->get(Kill::class);
        \assert($service instanceof Kill);

        return $service;
    }

    private function layers(): LayersResolver
    {
        $service = static::getContainer()->get(LayersResolver::class);
        \assert($service instanceof LayersResolver);

        return $service;
    }

    private function detector(): RiftboundTriggerDetector
    {
        $service = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($service instanceof RiftboundTriggerDetector);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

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

        if ($reader->read(self::VIKTOR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
