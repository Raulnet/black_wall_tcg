<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedGenre;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasureVocabulary;
use PHPUnit\Framework\TestCase;

/** The lists the native report prints (cyberpunk E12/4.5) are the PHP engine's, in its order, with its rules. */
final class MeasureVocabularyTest extends TestCase
{
    public function test_the_lists_are_those_of_the_php_engine(): void
    {
        $ends = $skipped = [];
        foreach (GameEnd::cases() as $end) {
            $ends[$end->value] = $end->rule();
        }
        foreach (SkippedGenre::cases() as $genre) {
            $skipped[$genre->value] = $genre->rule();
        }

        self::assertSame(array_column(ActionKind::cases(), 'value'), MeasureVocabulary::ACTIONS);
        self::assertSame($ends, MeasureVocabulary::ENDS);
        self::assertSame($skipped, MeasureVocabulary::SKIPPED);
        foreach (MeasureVocabulary::STEPS as $step) {
            self::assertNotNull(TurnStep::tryFrom($step), $step);
        }
    }
}
