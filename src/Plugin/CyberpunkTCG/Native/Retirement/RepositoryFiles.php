<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/** The files of the repository the inventory reads, by relative path — from the disk: no git in the php container. */
final readonly class RepositoryFiles
{
    /** What is neither written by hand nor tracked, wherever it stands. */
    private const array IGNORED = ['vendor', 'node_modules', 'target', 'var', 'Knowledge', 'test-results'];

    public function __construct(private string $root)
    {
    }

    /**
     * @param list<string> $extensions
     *
     * @return list<string> the files under this directory, sorted; none when it does not exist
     */
    public function under(string $directory, array $extensions): array
    {
        if (!is_dir($this->root . '/' . $directory)) {
            return [];
        }
        $flags = \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS;
        $kept = new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($this->root . '/' . $directory, $flags),
            static fn (\SplFileInfo $file): bool => $file->isDir()
                ? !\in_array($file->getFilename(), self::IGNORED, true)
                : \in_array($file->getExtension(), $extensions, true),
        );
        $files = [];
        foreach (new \RecursiveIteratorIterator($kept) as $file) {
            \assert($file instanceof \SplFileInfo);
            $files[] = substr($file->getPathname(), \strlen($this->root) + 1);
        }
        sort($files);

        return $files;
    }

    public function exists(string $path): bool
    {
        return is_file($this->root . '/' . $path);
    }

    public function read(string $path): string
    {
        return $this->exists($path) ? (string) file_get_contents($this->root . '/' . $path) : '';
    }
}
