<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Keyword;

use PHPUnit\Framework\TestCase;

/**
 * The boundary of the keyword dictionary (cyberpunk E2/1.1): the Core knows nothing of it — no Core file names its
 * code nor reads its file — and the dictionary's code imports no other plugin (ADR 0064), the
 * One Piece dictionary it takes its form from included.
 */
final class KeywordBoundaryTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    /**
     * The Core already names the plugin where Doctrine needs it (`Card`'s discriminator map, CTI) and in two
     * docblocks; what it must never know is the dictionary, its schema or the code that reads them.
     */
    public function testNoCoreFileKnowsTheKeywordDictionary(): void
    {
        $offenders = [];
        foreach (self::phpFiles(self::ROOT.'/src/Core') as $path => $code) {
            if (preg_match('/CyberpunkTCG\\\\(Keyword|Schema)\b|CyberpunkTCG\/Resources/', $code, $m) === 1) {
                $offenders[] = $path.' → '.$m[0];
            }
        }

        self::assertSame([], $offenders);
    }

    public function testTheDictionaryCodeImportsNoOtherPlugin(): void
    {
        $read = 0;
        $offenders = [];
        foreach (['Keyword', 'Schema', 'Command'] as $directory) {
            foreach (self::phpFiles(self::ROOT.'/src/Plugin/CyberpunkTCG/'.$directory) as $path => $code) {
                ++$read;
                if (preg_match('/App\\\\Plugin\\\\(?!CyberpunkTCG\\b)\w+/', $code, $m) === 1) {
                    $offenders[] = $path.' → '.$m[0];
                }
            }
        }

        self::assertGreaterThanOrEqual(4, $read, 'the dictionary code was not found where the test looks');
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
