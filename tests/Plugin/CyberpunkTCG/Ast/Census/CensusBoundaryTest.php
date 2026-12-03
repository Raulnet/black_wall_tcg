<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast\Census;

use PHPUnit\Framework\TestCase;

/**
 * The boundary of the Cyberpunk plugin (ADR 0064): no file of it imports a class of another plugin. The census and
 * the compiler it opens are written for this game; One Piece's and Riftbound's are read, never imported.
 */
final class CensusBoundaryTest extends TestCase
{
    public function testNoFileOfThePluginImportsAnotherPlugin(): void
    {
        $root = \dirname(__DIR__, 5).'/src/Plugin/CyberpunkTCG';
        $directory = new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($directory);
        $offenders = [];
        $read = 0;
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            ++$read;
            $code = (string) file_get_contents($file->getPathname());
            if (preg_match('/App\\\\Plugin\\\\(?!CyberpunkTCG\\b)\w+/', $code, $m) === 1) {
                $offenders[] = $file->getPathname().' → '.$m[0];
            }
        }

        self::assertGreaterThan(10, $read, 'the plugin was not found where the test looks');
        self::assertSame([], $offenders);
    }
}
