<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ExpectedIncomeReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`ExpectedIncomeReader` sur une partie réelle** (task E3/2.3) — `PlayedSessionFixture` (Lux contre Garen, graine
 * 38, 80 pas), les faits publics de chaque siège tels que `PublicHistoryFactory` les construit, et la section
 * `classification` de l'index général suivi (`InteractionIndex.json`, que la 3.2 portera par le contexte de jeu).
 *
 * Lu au rang 0 (la position de départ) et au rang 80 (le dernier). Seul le statut `measured` des six termes est
 * figé ; les valeurs sont publiées dans la fiche (`2.3-expectedincomereader.md#partie-reelle-2-3`).
 */
final class ExpectedIncomeReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANKS = [0, 80];

    public function testTheSixTermsAreMeasuredForBothSeats(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        self::assertGreaterThan(0, $classification->size());
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);

        foreach (self::RANKS as $rank) {
            foreach ([0, 1] as $seat) {
                $history = $histories->forSeat($session, $seat, $rank);
                $facts = (new PublicFactsReader())->read($history->last()->projection);
                $terms = (new ExpectedIncomeReader())->read($facts, $seat, $classification, $mode);

                self::assertCount(6, $terms);
                foreach ($terms as $name => $term) {
                    self::assertSame(TermStatus::Measured, $term->status, sprintf('%s, seat %d', $name, $seat));
                }
                self::assertGreaterThanOrEqual($mode->baseRuneIncome(), $terms['expected_income']->value);
                if (false !== getenv('EXPECTED_INCOME_DUMP')) {
                    // `make test` ne la pose pas : la sortie sert à publier les valeurs dans la fiche
                    fwrite(\STDERR, sprintf("rank %d seat %d\n", $rank, $seat));
                    foreach ($terms as $name => $term) {
                        fwrite(\STDERR, sprintf("  %s = %s\n", $name, var_export($term->value, true)));
                    }
                    $seatFacts = $facts->seat($seat);
                    fwrite(\STDERR, sprintf(
                        "  permanents: base %s | units %s | gear %s | legend %s\n",
                        json_encode($seatFacts->base),
                        json_encode($seatFacts->units),
                        json_encode($seatFacts->deployedGear),
                        json_encode($seatFacts->legendZone),
                    ));
                }
            }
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
