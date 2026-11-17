<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Coverage\RuleQuestions;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 4.2 — a gap named as a question of rule without the prefix is READ, not renamed: each named label must still
 * be written, verbatim, by the engine, or the head of the report would silently lose it.
 */
final class RuleQuestionsTest extends TestCase
{
    public function test_every_named_question_is_still_written_by_the_engine(): void
    {
        $sources = '';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            dirname(__DIR__, 5) . '/src/Plugin/OnePieceCardGame/Game',
            \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && 'php' === $file->getExtension()
                && !str_ends_with($file->getPathname(), 'RuleQuestions.php')) {
                $sources .= stripslashes((string) file_get_contents($file->getPathname()));
            }
        }

        foreach (RuleQuestions::NAMED as $label) {
            self::assertStringContainsString($label, $sources);
            self::assertTrue(RuleQuestions::isQuestion($label));
        }
        self::assertTrue(RuleQuestions::isQuestion(PlayEffects::COUNTER_QUESTION));
        self::assertFalse(RuleQuestions::isQuestion('verbe `activate`'));
    }
}
