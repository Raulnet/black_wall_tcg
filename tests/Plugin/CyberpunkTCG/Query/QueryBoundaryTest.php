<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Query;

use PHPUnit\Framework\TestCase;

/**
 * The frontier of the Cyberpunk TCG catalogue (cyberpunk E2/5.1), held both ways: the catalogue imports no other
 * plugin — One Piece's catalogue was its EXAMPLE OF SHAPE, never a tool to share (ADR 0064) —, its bar names no other
 * game's stylesheet or class, and no Core file knows it is there (the Core resolves it by its tag).
 */
final class QueryBoundaryTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    public function test_the_catalogue_imports_no_other_plugin(): void
    {
        $files = [
            ...self::files(self::ROOT.'/src/Plugin/CyberpunkTCG/Query', 'php'),
            self::ROOT.'/src/Plugin/CyberpunkTCG/Service/CardImport/CyberpunkCardFacets.php',
            self::ROOT.'/src/Plugin/CyberpunkTCG/Ast/CyberpunkAstFacets.php',
        ];
        $offenders = [];
        foreach ($files as $path) {
            if (preg_match('/App\\\\Plugin\\\\(?!CyberpunkTCG\b)\w+/', (string) file_get_contents($path), $m) === 1) {
                $offenders[] = $path.' → '.$m[0];
            }
        }

        self::assertGreaterThanOrEqual(10, \count($files), 'the catalogue was not found where the test looks');
        self::assertSame([], $offenders);
    }

    public function test_the_bar_uses_no_other_games_classes_and_no_inline_style(): void
    {
        $template = (string) file_get_contents(self::ROOT.'/templates/card/cyberpunk_tcg/_filters.html.twig');

        self::assertDoesNotMatchRegularExpression('/rb-op-|card-filters-op|deck-build-op/', $template);
        self::assertStringNotContainsString('style="', $template);
        self::assertStringNotContainsString('type="checkbox"', $template, 'ADR 0546: a multiple selector');
    }

    public function test_no_core_file_knows_the_catalogue(): void
    {
        $offenders = [];
        $pattern = '/CyberpunkTCG\\\\Query|Cyberpunk\w*Card(Catalog|Filter)/';
        foreach (self::files(self::ROOT.'/src/Core', 'php') as $path) {
            if (preg_match($pattern, (string) file_get_contents($path), $m) === 1) {
                $offenders[] = $path.' → '.$m[0];
            }
        }

        self::assertSame([], $offenders);
    }

    /** @return list<string> */
    private static function files(string $root, string $extension): array
    {
        $files = [];
        $directory = new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS);
        $iterator = new \RecursiveIteratorIterator($directory);
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === $extension) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
