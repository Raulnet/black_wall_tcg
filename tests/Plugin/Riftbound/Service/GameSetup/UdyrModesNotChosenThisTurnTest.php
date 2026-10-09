<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\ModeQuestion;
use App\Plugin\Riftbound\Game\Trigger\TurnLedger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.3 / 403.3 — « *Spend my buff: Choose one you've not chosen this turn —* »** (`Udyr, Wildman`,
 * ogn-157-298, task-154 T3, ⚖️ n°1 option A).
 *
 * La mémoire est au registre du tour ({@see TurnLedger} `#les-modes-deja-choisis`), le filtre est
 * UN lecteur que l'offre d'activation et l'offre de modes consultent
 * ({@see RiftboundTargetChoice::abilityModeIsOpen()}), et un mode sans cible n'est pas offert non
 * plus (355.8) — Udyr est le premier occupant d'une capacité MODALE.
 */
final class UdyrModesNotChosenThisTurnTest extends KernelTestCase
{
    private const UDYR = 'ogn-157-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_ability_compiles_into_a_question_bounded_by_the_turn(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::UDYR, 0);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertInstanceOf(ModeQuestion::class, $compiled->mode);
        self::assertTrue($compiled->mode->notChosenThisTurn);
        self::assertCount(4, $compiled->mode->modes);

        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);
        self::assertStringContainsString(
            '"modeRestriction":"not_already_chosen"',
            (string) json_encode($reader->read('unl-182-219')),
            'l’idiome [Repeat] (Curtain Call) n’a pas de « this turn » : il a son propre nom (CardAst 2.177)',
        );
    }

    public function test_a_mode_taken_this_turn_is_closed_and_the_turn_reopens_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $question = $this->question();

        // « Ready me » (rang 2) n'a aucune cible : ouvert tant qu'il n'a pas été pris.
        self::assertTrue($this->isOpen($board, $question, 2));
        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 2);
        self::assertFalse($this->isOpen($board, $question, 2), 'rule 355.3 : déjà choisi ce tour');
        self::assertTrue($board->turnLedger()->modeChosen('p0:udyr', 0, 2));

        $board->turnLedger()->clear();
        self::assertTrue($this->isOpen($board, $question, 2), 'un autre tour, un autre registre');
    }

    public function test_a_mode_without_targets_is_closed_and_all_closed_refuses_the_activation(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $question = $this->question();

        self::assertFalse($this->isOpen($board, $question, 0), 'rule 355.8 : aucune unité à un battlefield');
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:u', self::UNIT, 1, 1, ZoneId::Battlefield));
        self::assertTrue($this->isOpen($board, $question, 0));

        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 0);
        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 1);
        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 2);
        self::assertTrue($this->targets()->satisfiableAbility($board, 0, self::UDYR, 0, 'p0:udyr'), 'le rang 3 reste');

        $board->turnLedger()->recordChosenMode('p0:udyr', 0, 3);
        self::assertFalse(
            $this->targets()->satisfiableAbility($board, 0, self::UDYR, 0, 'p0:udyr'),
            'rule 402.3 / 355.16 : les quatre pris, l’activation n’est plus offerte',
        );
    }

    public function test_the_ledger_keeps_its_1_62_shape_until_a_mode_is_chosen(): void
    {
        $ledger = new TurnLedger();
        self::assertSame([], $ledger->jsonSerialize(), 'une liste, le payload 1.62 au caractère près');

        $ledger->recordChosenMode('p0:udyr', 0, 3);
        $payload = $ledger->jsonSerialize();
        self::assertSame(['p0:udyr#0' => [3]], $payload['chosenModes'] ?? null);

        $reread = TurnLedger::fromArray(json_decode((string) json_encode($payload), true));
        self::assertTrue($reread->modeChosen('p0:udyr', 0, 3));
        self::assertFalse(TurnLedger::fromArray([])->modeChosen('p0:udyr', 0, 3), 'un payload 1.62 : rien de retenu');

        $this->expectException(\InvalidArgumentException::class);
        TurnLedger::fromArray(['entries' => [], 'chosenModes' => ['p0:udyr#0' => ['deux']]]);
    }

    private function isOpen(Boardgame $board, ModeQuestion $question, int $rank): bool
    {
        return $this->targets()->abilityModeIsOpen($board, 0, self::UDYR, 0, 'p0:udyr', AbilitySection::RulesText, $question, $rank);
    }

    private function question(): ModeQuestion
    {
        $mode = $this->compiler()->compileAbility(self::UDYR, 0)->mode;
        self::assertNotNull($mode);

        return $mode;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-154-t3', 'Alice', 'Bo', rngSeed: 154, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'lieu', 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->base->add(new CardInstance('p0:udyr', self::UDYR, 0, 0, ZoneId::Base));

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function targets(): RiftboundTargetChoice
    {
        $service = static::getContainer()->get(RiftboundTargetChoice::class);
        \assert($service instanceof RiftboundTargetChoice);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::UDYR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
