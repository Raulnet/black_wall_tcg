<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;

/**
 * The derived files of the book on the disk (cyberpunk E17/4.1, `document/playbook/README.md#fichiers`): the library,
 * the index of its plays, and one playbook beside each deck list. It knows where they are and what is in them,
 * never how they are derived.
 */
final readonly class BookFiles
{
    public const string LIBRARY = 'src/Plugin/CyberpunkTCG/Resources/Plays/library.json';

    public const string INDEX = 'src/Plugin/CyberpunkTCG/Resources/Plays/index.json';

    private const string DECKS = 'src/Plugin/CyberpunkTCG/Resources/Decks/';

    private const string SUFFIX = '.playbook.json';

    public function __construct(private string $projectDir)
    {
    }

    /** @param string $list as {@see CyberpunkCampaignLists::names()} says it */
    public static function playbook(string $list): string
    {
        return self::DECKS.$list.self::SUFFIX;
    }

    /** @return string|null its text, `null` when it does not exist */
    public function text(string $file): ?string
    {
        $path = $this->projectDir.'/'.$file;

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    /** @return list<string> every playbook there is, whatever wrote it */
    public function playbooks(): array
    {
        $root = $this->projectDir.'/';

        return array_map(
            static fn (string $path): string => substr($path, \strlen($root)),
            [
                ...glob($root.self::DECKS.'*'.self::SUFFIX) ?: [],
                ...glob($root.self::DECKS.'community/*'.self::SUFFIX) ?: [],
            ],
        );
    }

    /** @param string|null $text `null` removes it */
    public function write(string $file, ?string $text): void
    {
        $path = $this->projectDir.'/'.$file;
        if (null === $text ? !unlink($path) : false === file_put_contents($path, $text)) {
            throw new \RuntimeException(\sprintf('Le fichier %s ne s\'écrit pas.', $file));
        }
    }
}
