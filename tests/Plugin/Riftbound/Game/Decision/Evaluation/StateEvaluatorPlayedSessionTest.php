<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Deck\Entity\Deck;
use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`StateEvaluator` sur une partie réelle** (task E3/2.10) — la mesure de C du cadrage : « *les termes rendus sur la
 * position du premier scénario, un par un* ». `PlayedSessionFixture` (Lux contre Garen, graine 38, 80 pas) au rang 80,
 * puis la position de départ du scénario `lux-garen-opening-placement`, pour les deux sièges, au niveau 2 de cases,
 * le contexte de la fabrique augmenté de la classification de l'index général (ce que la 3.2 portera), sans entrée
 * d'arbitre. Les valeurs sont publiées dans la fiche (`2.10-stateevaluator.md#partie-reelle-2-10`).
 *
 * Seul est figé : chaque cas a une clef, chaque clef est le nom de son terme, un terme mesuré a une échelle, un terme
 * non mesuré une raison. `STATE_EVALUATOR_DUMP=1` imprime la table et le temps d'un `evaluate()`.
 */
final class StateEvaluatorPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANK = 80;

    private const SCENARIO = 'lux-garen-opening-placement';

    private const READING_SEED = 0;

    public function testEveryTermForBothSeatsAtRankEighty(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->snapshotAt($session, self::RANK);
        $histories = $this->service(PublicHistoryFactory::class);
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);

        foreach ([0, 1] as $seat) {
            $this->evaluateSeat(
                $this->contextFactory()->contextFor($session, $snapshot, $seat, $boxes),
                $histories->forSeat($session, $seat, $snapshot->getSequence()),
                'rank ' . self::RANK,
            );
        }
    }

    /**
     * La position du premier scénario, montée par `ScenarioPositionMounter` : une session EN MÉMOIRE (aucun snapshot
     * en base), donc l'historique est le seul pas 0, projeté pour chaque siège, et la Connaissance est reconstruite
     * sur lui — ce que `PlayGameContextFactory::contextFor()` fait depuis la base.
     */
    public function testEveryTermForBothSeatsOnTheFirstScenarioPosition(): void
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $this->importedDecks($this->riftboundGame());
        $scenario = (new ScenarioReader())->read(
            $projectDir . '/src/Plugin/Riftbound/Resources/Scenarios/' . self::SCENARIO . '.json',
        );
        $session = $this->service(ScenarioPositionMounter::class)->mount($scenario)->session;
        $snapshot = $this->service(RiftboundInMemoryStateWriter::class)->latest($session);
        self::assertInstanceOf(GameSnapshot::class, $snapshot);
        $projection = $this->service(RiftboundSessionProjection::class);
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);
        $compositions = new RiftboundDeckCompositionBuilder();

        foreach ([0, 1] as $seat) {
            $history = new PublicHistory($seat, [
                new PublicStep($snapshot->getSequence(), $projection->project($session, self::readable($snapshot), $seat)),
            ]);
            $own = $compositions->build($this->deckAt($session, $seat));
            $opponent = $compositions->build($this->deckAt($session, 1 - $seat));
            $context = new PlayGameContext(
                $seat,
                $boxes,
                $own,
                $this->beliefService()->rebuild($history, $boxes, $own, $opponent),
                Projection::none(),
                $opponent,
            );
            $this->evaluateSeat($context, $history, self::SCENARIO);
        }
    }

    private function evaluateSeat(PlayGameContext $context, PublicHistory $history, string $label): void
    {
        $seat = $context->seatIndex;
        $context = $this->withClassification($context);
        $start = hrtime(true);
        $terms = (new StateEvaluator())->evaluate(
            $context,
            $history,
            ModeParameters::of(GameMode::Duel1v1),
            ModeClock::inert(),
        );
        $elapsed = hrtime(true) - $start;

        foreach (EvaluationTerm::cases() as $case) {
            $keys = array_filter(
                array_keys($terms),
                static fn (string $n): bool => $n === $case->value
                    || str_starts_with($n, $case->value . EvaluationTerm::SUFFIX_SEPARATOR),
            );
            self::assertNotSame([], $keys, sprintf('%s, %s, seat %d', $case->value, $label, $seat));
        }
        foreach ($terms as $name => $term) {
            self::assertSame($name, $term->name);
            self::assertTrue(
                TermStatus::Measured === $term->status ? null !== $term->scale : null !== $term->reason,
                sprintf('%s, %s, seat %d', $name, $label, $seat),
            );
        }
        $this->dump($label, $seat, $terms, $elapsed);
    }

    /**
     * `InvarianceHarness#une-graine-pour-lire` : la projection ne relit pas une partie déclarée (graine `null`) ; le
     * masque se lit sur une copie détachée qui porte une graine de lecture, jamais tirée.
     */
    private static function readable(GameSnapshot $snapshot): GameSnapshot
    {
        $state = $snapshot->getState();
        if (null !== $state['rngSeed']) {
            return $snapshot;
        }
        $state['rngSeed'] = self::READING_SEED;
        $copy = (new GameSnapshot())
            ->setSequence($snapshot->getSequence())
            ->setState($state)
            ->setSchemaVersion($snapshot->getSchemaVersion())
            ->setTurnNumber($snapshot->getTurnNumber())
        ;

        return null === $snapshot->getPhase() ? $copy : $copy->setPhase($snapshot->getPhase());
    }

    private function deckAt(GameSession $session, int $seat): Deck
    {
        $deck = $session->getSeat($seat)?->getDeck();
        self::assertInstanceOf(Deck::class, $deck);

        return $deck;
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

    private function withClassification(PlayGameContext $context): PlayGameContext
    {
        return new PlayGameContext(
            $context->seatIndex,
            $context->boxes,
            $context->ownDecklist,
            $context->knowledge,
            $context->projection,
            $context->has(InformationBox::OpponentDecklist) ? $context->opponentDecklist() : null,
            $context->hasDeckIndex() ? $context->deckIndex() : null,
            $context->hasPlaybook() ? $context->playbook() : null,
            $this->classification(),
        );
    }

    /**
     * `make test` ne pose pas `STATE_EVALUATOR_DUMP` : la sortie sert à publier la table dans la fiche.
     *
     * @param array<string, Term> $terms
     */
    private function dump(string $label, int $seat, array $terms, int $nanoseconds): void
    {
        if (false === getenv('STATE_EVALUATOR_DUMP')) {
            return;
        }
        fwrite(\STDERR, sprintf("\n### %s, seat %d — %d terms, evaluate() %.2f ms\n", $label, $seat, \count($terms), $nanoseconds / 1e6));
        foreach ($terms as $name => $term) {
            fwrite(\STDERR, sprintf(
                "| `%s` | %s | %s | %s |\n",
                $name,
                $term->status->value,
                TermStatus::Measured === $term->status ? var_export($term->value, true) : '(' . $term->reason . ')',
                $term->scale ?? '—',
            ));
        }
    }

    private function classification(): ClassificationSection
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $path = $projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json';
        self::assertFileExists($path);
        $payload = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));

        return ClassificationSection::ofIndex($payload);
    }
}
