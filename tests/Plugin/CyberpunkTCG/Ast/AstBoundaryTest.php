<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

use PHPUnit\Framework\TestCase;

/**
 * The boundary of the CardAst compiler (cyberpunk E2/2.1): its code imports no other plugin — the One Piece compiler
 * it takes its form from included (ADR 0064) —, and no Core file knows it.
 */
final class AstBoundaryTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    public function testTheCompilerImportsNoOtherPlugin(): void
    {
        $offenders = [];
        $read = 0;
        foreach (['Ast', 'Command'] as $directory) {
            foreach (self::phpFiles(self::ROOT.'/src/Plugin/CyberpunkTCG/'.$directory) as $path => $code) {
                ++$read;
                if (preg_match('/App\\\\Plugin\\\\(?!CyberpunkTCG\b)\w+/', $code, $m) === 1) {
                    $offenders[] = $path.' → '.$m[0];
                }
            }
        }

        self::assertGreaterThanOrEqual(20, $read, 'the compiler was not found where the test looks');
        self::assertSame([], $offenders);
    }

    public function testNoCoreFileKnowsTheCompiler(): void
    {
        $offenders = [];
        foreach (self::phpFiles(self::ROOT.'/src/Core') as $path => $code) {
            if (preg_match('/CyberpunkTCG\\\\Ast\b|CyberpunkTCG\/Resources\/(Schema|Dictionary)/', $code, $m) === 1) {
                $offenders[] = $path.' → '.$m[0];
            }
        }

        self::assertSame([], $offenders);
    }

    /** @return array<string, string> path → contents, every PHP file under the directory */
    private static function phpFiles(string $root): array
    {
        $files = [];
        $directory = new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS);
        $iterator = new \RecursiveIteratorIterator($directory);
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[$file->getPathname()] = (string) file_get_contents($file->getPathname());
            }
        }

        return $files;
    }
}
