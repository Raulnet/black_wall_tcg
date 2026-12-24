<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;

/**
 * The folder of the community lists, one file per deck. **A deck is found again by its UUID**, read in the header of
 * the files, never by a file name (Raulnet, 2026-12-24).
 *
 * <a id="une-mise-a-jour"></a>
 * A deck the folder holds is touched only when the source's `updated_at` is later than its header's: it is then
 * rewritten in place, and renamed when its slug changed, the old file removed. No other file is ever removed: a deck
 * deleted at the source, or refused since, keeps the list it had.
 *
 * <a id="les-noms"></a>
 * The file is `{slug}.txt`, or `{slug}-{first eight of the UUID}.txt` when another deck holds that name. The title
 * follows the same rule, because the import in base finds a deck by its name: `Name`, or `Name (first eight of the
 * UUID)` when another list, community or reference, carries it, compared without case. A suffix, once taken, stays.
 */
final class CyberpunkCommunityDeckShelf
{
    /** @var array<string, array{file: string, title: string, updatedAt: string}> UUID => its file */
    private array $decks = [];

    /** @var array<string, true> the file names taken */
    private array $files = [];

    /** @var array<string, string> lower-cased title => the UUID that holds it, '' for a list without one */
    private array $titles = [];

    /** @param string $references the folder whose titles are taken: the reference lists */
    public function __construct(private readonly string $directory, string $references, private readonly bool $dryRun)
    {
        $parser = new CyberpunkDeckListParser();
        foreach (glob($references.'/*.txt') ?: [] as $path) {
            $this->titles[mb_strtolower((string) $parser->parse((string) file_get_contents($path))->title)] = '';
        }
        foreach (glob($directory.'/*.txt') ?: [] as $path) {
            $text = (string) file_get_contents($path);
            $id = self::comment($text, CyberpunkCommunityDeckText::ID_LINE);
            if (isset($this->decks[$id])) {
                throw new \InvalidArgumentException(
                    \sprintf('%s et %s portent le même deck %s.', $this->decks[$id]['file'], basename($path), $id),
                );
            }
            $date = self::comment($text, CyberpunkCommunityDeckText::DATE_LINE);
            $this->hold($id, basename($path), (string) $parser->parse($text)->title, $date);
        }
    }

    /** The file that holds this deck today, null when none does. */
    public function fileOf(CyberpunkCommunityDeck $deck): ?string
    {
        return $this->decks[$deck->id]['file'] ?? null;
    }

    public function title(CyberpunkCommunityDeck $deck): string
    {
        $suffixed = \sprintf('%s (%s)', $deck->name, $deck->shortId());
        $free = ($this->titles[mb_strtolower($deck->name)] ?? $deck->id) === $deck->id;

        return $free && ($this->decks[$deck->id]['title'] ?? '') !== $suffixed ? $deck->name : $suffixed;
    }

    /** @return array{file: string, outcome: 'new'|'updated'|'unchanged', renamed: string|null} renamed: the old name */
    public function put(CyberpunkCommunityDeck $deck, string $title, string $text): array
    {
        $known = $this->decks[$deck->id] ?? null;
        if (null !== $known && strcmp($deck->updatedAt, $known['updatedAt']) <= 0) {
            return ['file' => $known['file'], 'outcome' => 'unchanged', 'renamed' => null];
        }
        if (null !== $known) {
            unset($this->files[$known['file']], $this->titles[mb_strtolower($known['title'])]);
        }
        $file = $this->fileFor($deck, $known['file'] ?? null);
        $this->hold($deck->id, $file, $title, $deck->updatedAt);
        $renamed = null !== $known && $known['file'] !== $file ? $known['file'] : null;
        if (!$this->dryRun) {
            $this->write($file, $text);
            if (null !== $renamed) {
                unlink($this->directory.'/'.$renamed);
            }
        }

        return ['file' => $file, 'outcome' => null === $known ? 'new' : 'updated', 'renamed' => $renamed];
    }

    private static function comment(string $text, string $prefix): string
    {
        return 1 === preg_match('/^'.preg_quote($prefix, '/').'(\S+)\s*$/m', $text, $match) ? $match[1] : '';
    }

    private function hold(string $id, string $file, string $title, string $updatedAt): void
    {
        $this->files[$file] = true;
        $this->titles[mb_strtolower($title)] = $id;
        if ('' !== $id) {
            $this->decks[$id] = ['file' => $file, 'title' => $title, 'updatedAt' => $updatedAt];
        }
    }

    /** The current file when it still bears the slug, else the first free name. */
    private function fileFor(CyberpunkCommunityDeck $deck, ?string $current): string
    {
        $names = array_map(
            static fn (string $suffix): string => $deck->slug.$suffix.'.txt',
            ['', '-'.$deck->shortId(), '-'.$deck->id],
        );
        if (null !== $current && \in_array($current, $names, true)) {
            return $current;
        }
        foreach ($names as $name) {
            if (!isset($this->files[$name])) {
                return $name;
            }
        }

        throw new \InvalidArgumentException(\sprintf('Aucun nom de fichier libre pour le deck %s.', $deck->id));
    }

    private function write(string $file, string $text): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer « %s ».', $this->directory));
        }
        file_put_contents($this->directory.'/'.$file, $text);
    }
}
