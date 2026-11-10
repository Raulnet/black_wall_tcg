<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ExpectedIncomeReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\RebuildDelayReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`RebuildDelayReader` sur une partie réelle** (task E3/2.6) — `PlayedSessionFixture` (Lux contre Garen, graine 38,
 * 80 pas), au rang 80 : pour chaque siège, le retard adverse si l'on retirait **chaque** unité adverse visible une à
 * une (Base et Battlefields ; une unité est une carte dont la classification porte une `might`). C'est la matière de
 * l'arbitre (3.6) ; les valeurs sont publiées dans la fiche (`2.6-rebuilddelayreader.md#partie-reelle-2-6`).
 *
 * Seul est figé : rien de retiré rend `0` ; chaque retrait rend deux termes, mesurés ou porteurs d'un aveu nommé.
 */
final class RebuildDelayReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANK = 80;

    private const REASONS = ['cost_unknown', 'rune_state_not_served', 'income_unavailable', 'no_income'];

    public function testEveryVisibleOpponentUnitRemovedOneByOne(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);
        $reader = new RebuildDelayReader();

        $removals = 0;
        foreach ([0, 1] as $seat) {
            $opponent = 1 - $seat;
            $projection = $histories->forSeat($session, $seat, self::RANK)->last()->projection;
            $facts = (new PublicFactsReader())->read($projection);
            $income = (new ExpectedIncomeReader())->read($facts, $seat, $classification, $mode);

            $nothing = $reader->read([], $facts, $opponent, $classification, $income);
            self::assertSame('0', $nothing['rebuild_delay']->value);
            foreach ($this->visibleUnits($facts->seat($opponent), $classification) as $cardId) {
                $terms = $reader->read([$cardId], $facts, $opponent, $classification, $income);
                self::assertCount(2, $terms);
                foreach ($terms as $term) {
                    if (TermStatus::Measured !== $term->status) {
                        self::assertContains($term->reason, self::REASONS, $term->name);
                    }
                }
                ++$removals;
                $this->dump($seat, $cardId, $facts->seat($opponent), $classification, $income, $terms);
            }
        }
        self::assertGreaterThan(0, $removals, 'au moins une unité adverse visible au rang 80');
    }

    /** @return list<string> les unités adverses visibles, Base et Battlefields */
    private function visibleUnits(SeatPublicFacts $facts, ClassificationSection $classification): array
    {
        $cards = [...$facts->base, ...array_merge(...array_values($facts->units))];

        return array_values(array_filter(
            $cards,
            static fn (string $cardId): bool => null !== $classification->cardOf($cardId)?->might,
        ));
    }

    /**
     * `make test` ne pose pas `REBUILD_DELAY_DUMP` : la sortie sert à publier la table dans la fiche.
     *
     * @param array<string, \App\Core\Evaluation\Term> $income
     * @param array<string, \App\Core\Evaluation\Term> $terms
     */
    private function dump(
        int $seat,
        string $cardId,
        SeatPublicFacts $opponent,
        ClassificationSection $classification,
        array $income,
        array $terms,
    ): void {
        if (false === getenv('REBUILD_DELAY_DUMP')) {
            return;
        }
        $show = static fn ($t): string => var_export(
            TermStatus::Measured === $t->status ? $t->value : $t->reason,
            true,
        );
        fwrite(\STDERR, sprintf(
            "| %d | `%s` | %s | %s | %s | %s | %s |\n",
            $seat,
            $cardId,
            var_export($classification->cardOf($cardId)?->energy, true),
            var_export($opponent->readyRunes(), true),
            var_export($income['expected_income:opponent']->value, true),
            $show($terms['rebuild_delay']),
            $show($terms['rebuild_delay:max']),
        ));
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
