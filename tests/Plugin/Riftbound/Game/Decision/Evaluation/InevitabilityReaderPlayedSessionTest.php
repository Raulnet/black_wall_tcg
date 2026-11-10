<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ExpectedIncomeReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\InevitabilityReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PointTempoReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StockReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`InevitabilityReader` sur une partie réelle** (task E3/2.7) — `PlayedSessionFixture` (Lux contre Garen, graine 38,
 * 80 pas), au rang 80, pour chaque siège : les termes des 2.1 → 2.4 calculés par leurs lecteurs sur l'historique
 * public du siège, le flux de l'adversaire lu par `FlowReader::readOneTurn()` sur ce même historique et suffixé de
 * `:opponent` (la convention de la 2.10), et `$plans = null`. Les valeurs sont publiées dans la fiche
 * (`2.7-inevitabilityreader.md#partie-reelle-2-7`).
 *
 * Seul est figé : la classe est mesurée, `served_plays` dit `no_play_served`, et chaque indice est mesuré ou porte un
 * aveu nommé.
 */
final class InevitabilityReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANK = 80;

    public function testTheClassAndItsIndicesForBothSeats(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);

        foreach ([0, 1] as $seat) {
            $opponent = 1 - $seat;
            $history = $histories->forSeat($session, $seat, self::RANK);
            $facts = (new PublicFactsReader())->read($history->last()->projection);
            $flows = new FlowReader();
            $theirFlows = [];
            foreach ($flows->readOneTurn($history, $opponent) as $name => $term) {
                $theirFlows[$name . ':opponent'] = $term;
            }
            $sources = [
                ...(new StockReader())->read($facts, $seat),
                ...$flows->readOneTurn($history, $seat),
                ...$theirFlows,
                ...(new ExpectedIncomeReader())->read($facts, $seat, $classification, $mode),
                ...(new PointTempoReader())->read($facts, $seat, $mode, ModeClock::inert()),
            ];

            $terms = (new InevitabilityReader())->read($sources, null);

            self::assertSame(TermStatus::Measured, $terms['inevitability']->status);
            self::assertContains($terms['inevitability']->value, [
                InevitabilityReader::FAVOURS_ME, InevitabilityReader::NEUTRAL, InevitabilityReader::FAVOURS_OPPONENT,
            ]);
            self::assertSame(PlanState::NO_PLAY_SERVED, $terms['inevitability:served_plays']->reason);
            foreach ($terms as $name => $term) {
                self::assertTrue(
                    TermStatus::Measured === $term->status || null !== $term->reason,
                    sprintf('%s, seat %d', $name, $seat),
                );
            }
            $this->dump($seat, $terms);
        }
    }

    /**
     * `make test` ne pose pas `INEVITABILITY_DUMP` : la sortie sert à publier la table dans la fiche.
     *
     * @param array<string, Term> $terms
     */
    private function dump(int $seat, array $terms): void
    {
        if (false === getenv('INEVITABILITY_DUMP')) {
            return;
        }
        $cells = array_map(
            static fn (Term $t): string => (string) var_export(
                TermStatus::Measured === $t->status ? $t->value : 'unavailable (' . $t->reason . ')',
                true,
            ),
            $terms,
        );
        fwrite(\STDERR, sprintf("| %d | %s |\n", $seat, implode(' | ', $cells)));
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
