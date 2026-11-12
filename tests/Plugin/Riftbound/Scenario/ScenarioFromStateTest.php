<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Evaluation\TermStatus;
use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Exception\ScenarioRunRefused;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioPosition;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioRunner;
use App\Plugin\Riftbound\Scenario\ScenarioVerdictStatus;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Task E3/1.18 — une position `from_state` se MONTE depuis le seul état écrit dans le fichier (aucune session relue,
 * ⚖️ E3-9) et se JOUE par le coureur comme un `from_snapshot`. Les sièges sont montés sans liste
 * (`ScenarioPositionMounter` `#monter-un-etat-gele`) : l'explication est le refus nommé `no_decklist`
 * (`ScenarioRunner` `#sans-liste`) ; les slugs que la task 4.2 écrit dans la provenance ne sont pas relus.
 */
final class ScenarioFromStateTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const FIXTURE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-after-mulligans.json';

    public function testAFrozenStateIsMountedFromTheFileAlone(): void
    {
        $this->riftboundGame();
        $scenario = (new ScenarioReader())->read(self::FIXTURE);
        $sessions = $this->countSessions();

        $mounted = $this->mounter()->mount($scenario);

        self::assertSame(38, $mounted->seed, 'the seed is the frozen state\'s own');
        self::assertNull($mounted->random);
        self::assertSame(38, $mounted->session->getRngSeed());
        self::assertNull($mounted->session->getSeat(0)?->getDeck(), 'a frozen state carries no decklist');
        self::assertNull($mounted->session->getSeat(1)?->getDeck());
        self::assertSame('deck_plan', $mounted->session->getSeat(0)?->getBehaviour());
        $snapshot = $mounted->session->getSnapshots()->first();
        self::assertNotFalse($snapshot);
        // E3/3.3 — le plateau gelé, et l'option `clock` du fichier déclarée dessus (`#lhorloge`), rien d'autre.
        $frozen = Boardgame::fromArray($scenario->position->state());
        self::assertNotNull($scenario->clock);
        $frozen->declareTime($scenario->clock);
        self::assertSame(
            self::roundTrip($frozen),
            self::roundTrip($snapshot->getState()),
            'the mounted board is the frozen one, its clock declared',
        );
        self::assertSame($sessions, $this->countSessions(), 'nothing persisted');
    }

    public function testAFrozenStateIsPlayedLikeASnapshot(): void
    {
        $this->riftboundGame();
        $scenario = (new ScenarioReader())->read(self::FIXTURE);

        $outcome = $this->runner()->run($scenario);

        self::assertSame(ScenarioVerdictStatus::Matches, $outcome->verdict);
        self::assertSame('play:p0:ogn-103-298:1:base', $outcome->takenAction);
        // Sans liste, `deck_plan` se replie (`#monter-un-etat-gele`) : le journal le nomme, jamais en silence.
        self::assertSame('first_play_activate_move', $outcome->decidedBy);
        self::assertSame(38, $outcome->seed);
        self::assertSame(TermStatus::Unavailable, $outcome->explanation);
        self::assertSame(ScenarioRunner::NO_DECKLIST, $outcome->explanationReason);
    }

    public function testAFrozenStateWithoutSeedIsRefused(): void
    {
        $this->riftboundGame();
        $read = (new ScenarioReader())->read(self::FIXTURE);
        $state = $read->position->state();
        $state['rngSeed'] = null;
        $scenario = new Scenario(
            $read->slug,
            $read->title,
            $read->source,
            ScenarioPosition::fromState($state, 0, $read->position->frozenFrom()),
            $read->seatUnderTest,
            $read->opponentAnswers,
            $read->lines,
            $read->expectedProfile,
            $read->decisiveHypothesis,
            $read->reversalCondition,
            $read->verdict,
            $read->revisions,
            formatVersion: 2,
        );

        try {
            $this->mounter()->mount($scenario);
            self::fail('A frozen state without seed should be refused.');
        } catch (ScenarioRunRefused $refused) {
            self::assertSame(ScenarioRunRefused::UNSEEDED_STATE, $refused->refusal);
        }
    }

    /**
     * E3/3.3 — l'option `clock` du fichier (le temps atteint au tour 3) est déclarée sur la position montée, et la
     * partie, jouée par la marche du coureur, se termine en overtime à la fin du tour 6 : le tour 3 fini, trois tours.
     */
    public function testAScenarioWithAClockEndsInOvertime(): void
    {
        $this->riftboundGame();
        $scenario = (new ScenarioReader())->read(self::FIXTURE);
        $mounted = $this->mounter()->mount($scenario);
        // Les réponses déclarées de l'adversaire couvrent la décision du scénario, pas une partie entière : au-delà, le
        // siège adverse de la session en mémoire joue le défaut du plugin, et rien n'est persisté.
        $mounted->session->getSeat(1 - $scenario->seatUnderTest->index)?->setBehaviour('deck_plan');
        $advance = self::getContainer()->get('riftbound.scenario.advance_session');
        \assert($advance instanceof RiftboundAdvanceSession);

        for ($i = 0; $i < 5000 && $advance->advance($mounted->session) !== null; ++$i) {
        }

        $last = $mounted->session->getSnapshots()->last();
        self::assertNotFalse($last);
        $board = Boardgame::fromArray($last->getState());
        self::assertTrue($board->isGameOver());
        self::assertSame(6, $board->turnNumber());
        self::assertSame('overtime_408_2_b', $board->clock()->endedBy());
        self::assertSame(3, $board->clock()->timeReachedTurn());
    }

    public function testAClockOnAnAlreadyDeclaredStateIsRefused(): void
    {
        $this->riftboundGame();
        $scenario = (new ScenarioReader())->read(self::FIXTURE);
        $state = $scenario->position->state();
        \assert($scenario->clock !== null);
        $state['clock'] = $scenario->clock->toArray();
        $declared = new Scenario(
            $scenario->slug,
            $scenario->title,
            $scenario->source,
            ScenarioPosition::fromState($state, 0, $scenario->position->frozenFrom()),
            $scenario->seatUnderTest,
            $scenario->opponentAnswers,
            $scenario->lines,
            $scenario->expectedProfile,
            $scenario->decisiveHypothesis,
            $scenario->reversalCondition,
            $scenario->verdict,
            $scenario->revisions,
            formatVersion: 2,
            clock: $scenario->clock,
        );

        try {
            $this->mounter()->mount($declared);
            self::fail('A clock declared twice should be refused.');
        } catch (ScenarioRunRefused $refused) {
            self::assertSame(ScenarioRunRefused::CLOCK_NOT_DECLARABLE, $refused->refusal);
        }
    }

    /** @return array<mixed> */
    private static function roundTrip(mixed $state): array
    {
        $decoded = json_decode((string) json_encode($state, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        \assert(\is_array($decoded));

        return $decoded;
    }

    private function mounter(): ScenarioPositionMounter
    {
        $mounter = self::getContainer()->get(ScenarioPositionMounter::class);
        \assert($mounter instanceof ScenarioPositionMounter);

        return $mounter;
    }

    private function runner(): ScenarioRunner
    {
        $runner = self::getContainer()->get(ScenarioRunner::class);
        \assert($runner instanceof ScenarioRunner);

        return $runner;
    }

    private function countSessions(): int
    {
        return $this->fixtureEntityManager()->getRepository(GameSession::class)->count([]);
    }
}
