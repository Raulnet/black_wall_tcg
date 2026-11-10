<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Les classes d'importance du deck (task E3/2.11) : un aveu reste un aveu (⚖️ E3-2), une correspondance mesurée est
 * une chaîne JSON sur l'échelle `importance_classes`. Toute classe ci-dessous est une FIXTURE.
 */
final class ImportanceClassesTest extends TestCase
{
    private const DECKS = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Decks';

    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/'
        . 'ImportanceClasses.php';

    /** Les 34 Playbooks suivis, lus tels quels : des classes indisponibles `not_derived`, jamais un repli. */
    public function testTheClassesOfEveryTrackedPlaybookAreAnAvowal(): void
    {
        $loader = new DeckPlaybookLoader(self::DECKS);
        $slugs = $loader->declaredSlugs();
        self::assertCount(34, $slugs);

        foreach ($slugs as $slug) {
            $playbook = $loader->load($slug);
            self::assertNotNull($playbook, $slug);

            $classes = ImportanceClasses::fromTerm($playbook->values->importanceClasses);

            self::assertFalse($classes->isAvailable(), $slug);
            self::assertSame(DeckValues::NOT_DERIVED, $classes->reason(), $slug);
            self::assertNull($classes->classOf(EvaluationTerm::Points), $slug);
        }
    }

    public function testAV1PlaybookKeepsItsOwnReason(): void
    {
        $classes = ImportanceClasses::fromTerm(DeckValues::fromV1()->importanceClasses);

        self::assertFalse($classes->isAvailable());
        self::assertSame(DeckValues::FORMAT_V1, $classes->reason());
    }

    public function testAMeasuredCorrespondenceIsReadAndUnclassifiedTermsHaveNoClass(): void
    {
        $classes = ImportanceClasses::fromTerm(Term::measured(
            'importanceClasses',
            '{"points":"high","hand_quality":"medium","rune_income":"low"}',
            ImportanceClasses::SCALE,
        ));

        self::assertTrue($classes->isAvailable());
        self::assertNull($classes->reason());
        self::assertSame(ImportanceClass::High, $classes->classOf(EvaluationTerm::Points));
        self::assertSame(ImportanceClass::Medium, $classes->classOf(EvaluationTerm::HandQuality));
        self::assertSame(ImportanceClass::Low, $classes->classOf(EvaluationTerm::RuneIncome));
        self::assertNull($classes->classOf(EvaluationTerm::Might));
    }

    public function testTheTermFormRoundTrips(): void
    {
        $declared = ImportanceClasses::declared(['might' => ImportanceClass::High, 'hand' => ImportanceClass::Low]);
        $term = $declared->toTerm('importanceClasses');

        self::assertSame(ImportanceClasses::SCALE, $term->scale);
        self::assertSame('{"might":"high","hand":"low"}', $term->value);
        self::assertEquals($declared, ImportanceClasses::fromTerm($term));
        self::assertSame(
            'not_derived',
            ImportanceClasses::unavailable('not_derived')->toTerm('importanceClasses')->reason,
        );
    }

    /** @return iterable<string, array{Term, string}> */
    public static function refusedTerms(): iterable
    {
        $scale = ImportanceClasses::SCALE;

        yield 'unknown term' => [Term::measured('importanceClasses', '{"luck":"high"}', $scale), 'not an evaluation'];
        yield 'unknown class' => [Term::measured('importanceClasses', '{"points":"vital"}', $scale), 'outside'];
        yield 'another scale' => [Term::measured('importanceClasses', '{"points":"high"}', 'weights'), 'JSON object'];
        yield 'not a string' => [Term::measured('importanceClasses', 3, $scale), 'JSON object'];
        yield 'not JSON' => [Term::measured('importanceClasses', '{points', $scale), 'not JSON'];
        yield 'a list' => [Term::measured('importanceClasses', '["points"]', $scale), 'not an object'];
        yield 'empty' => [Term::measured('importanceClasses', '{}', $scale), 'at least one'];
        yield 'refused' => [Term::refused('importanceClasses', 'whatever'), 'never refused'];
    }

    #[DataProvider('refusedTerms')]
    public function testWhatContradictsTheFormIsRefused(Term $term, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        ImportanceClasses::fromTerm($term);
    }

    public function testAnAvowalNeedsAReason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ImportanceClasses::unavailable(' ');
    }

    /** Aucune classe dans le code : aucun littéral numérique hors `declare(strict_types=1)` (RFT-IA-006). */
    public function testNoNumericLiteral(): void
    {
        self::assertSame([], self::numericLiterals(self::SOURCE));
    }

    /** @return list<string> */
    public static function numericLiterals(string $path): array
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents($path));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }

        return $literals;
    }
}
