<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckList;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDomainCode;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckCardResolver;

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
 * Both then carry the code of the deck's domains as a whole word, added at their end when it is missing
 * ([the code](../../Deck/CyberpunkDomainCode.php#le-nom), ADR 0903).
 *
 * <a id="les-doublons"></a>
 * **A deck whose cards are those of another list is refused** (ADR 0903), reference or community: the same cards in the
 * same quantities, section by section, the sideboard included, whatever their order. The list already there stays.
 */
final class CyberpunkCommunityDeckShelf
{
    /** @var array<string, array{file: string, title: string, updatedAt: string}> UUID => its file */
    private array $decks = [];

    /** @var array<string, true> the file names taken */
    private array $files = [];

    /** @var array<string, string> lower-cased title => the UUID that holds it, '' for a list without one */
    private array $titles = [];

    /** @var array<string, string> the cards of a list ({@see self::cards()}) => its file, « de référence » said */
    private array $cards = [];

    private readonly CyberpunkDeckListParser $parser;

    /** @param string $references the folder whose titles and cards are taken: the reference lists */
    public function __construct(private readonly string $directory, string $references, private readonly bool $dryRun)
    {
        $this->parser = new CyberpunkDeckListParser();
        foreach (glob($references.'/*.txt') ?: [] as $path) {
            $list = $this->parser->parse((string) file_get_contents($path));
            $this->titles[mb_strtolower((string) $list->title)] = '';
            $this->cards[self::cards($list)] ??= 'la liste de référence '.basename($path);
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
            $list = $this->parser->parse($text);
            $this->hold($id, basename($path), (string) $list->title, $date);
            $this->cards[self::cards($list)] ??= basename($path);
        }
    }

    /** The file that holds this deck today, null when none does. */
    public function fileOf(CyberpunkCommunityDeck $deck): ?string
    {
        return $this->decks[$deck->id]['file'] ?? null;
    }

    public function title(CyberpunkCommunityDeck $deck, CyberpunkDomainCode $domains): string
    {
        $suffix = \sprintf(' (%s)', $deck->shortId());
        $title = $domains->title($deck->name);
        $free = ($this->titles[mb_strtolower($title)] ?? $deck->id) === $deck->id;
        $suffixed = str_contains($this->decks[$deck->id]['title'] ?? '', $suffix);

        return $free && !$suffixed ? $title : $domains->title($deck->name.$suffix);
    }

    /**
     * @return array{file: string, outcome: 'new'|'updated'|'unchanged', renamed: string|null} renamed: the old name
     *
     * @throws CyberpunkCommunityDeckRefused when another list holds the same cards
     */
    public function put(CyberpunkCommunityDeck $deck, CyberpunkDomainCode $domains, string $title, string $text): array
    {
        $known = $this->decks[$deck->id] ?? null;
        if (null !== $known && strcmp($deck->updatedAt, $known['updatedAt']) <= 0) {
            return ['file' => $known['file'], 'outcome' => 'unchanged', 'renamed' => null];
        }
        $cards = self::cards($this->parser->parse($text));
        $twin = $this->cards[$cards] ?? null;
        if (null !== $twin && $twin !== ($known['file'] ?? null)) {
            throw new CyberpunkCommunityDeckRefused(['identique, carte pour carte, à '.$twin]);
        }
        if (null !== $known) {
            unset($this->files[$known['file']], $this->titles[mb_strtolower($known['title'])]);
            $this->cards = array_diff($this->cards, [$known['file']]);
        }
        $file = $this->fileFor($deck, $domains, $known['file'] ?? null);
        $this->hold($deck->id, $file, $title, $deck->updatedAt);
        $this->cards[$cards] = $file;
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

    /** The cards of a list as one key: each section's names and quantities, in an order of their own. */
    private static function cards(CyberpunkDeckList $list): string
    {
        $cards = [];
        foreach ($list->lines as $line) {
            $card = $line->section->value.'/'.CyberpunkDeckCardResolver::key($line->displayName());
            $cards[$card] = ($cards[$card] ?? 0) + $line->quantity;
        }
        ksort($cards);

        return json_encode($cards, \JSON_THROW_ON_ERROR);
    }

    private function hold(string $id, string $file, string $title, string $updatedAt): void
    {
        $this->files[$file] = true;
        $this->titles[mb_strtolower($title)] = $id;
        if ('' !== $id) {
            $this->decks[$id] = ['file' => $file, 'title' => $title, 'updatedAt' => $updatedAt];
        }
    }

    /** The current file when it still bears the slug and the domains, else the first free name. */
    private function fileFor(CyberpunkCommunityDeck $deck, CyberpunkDomainCode $domains, ?string $current): string
    {
        $names = array_map(
            static fn (string $suffix): string => $domains->named($deck->slug.$suffix).'.txt',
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
