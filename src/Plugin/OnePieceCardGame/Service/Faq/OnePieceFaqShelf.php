<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The imported FAQ, one JSON file per PDF** (one-piece E4/5.4): `Resources/Knowledge/Faq/{name}.json`, ignored by git
 * like the CardAst artifacts — the PDFs can be fetched again at any time, so a fresh clone has none and
 * `onepiece:faq:fetch` fills it. A file carries its PDF's name, title, source URL, revision, kind (`cards`/`rules`)
 * its entries in the document's order and the rows the PDF printed empty (`emptyRows`, set aside by name), and is
 * validated against `Resources/Schema/Faq.schema.json` before it is
 * written. The revision a file carries is what decides whether its PDF is fetched again.
 *
 * @phpstan-type FaqFile array{pdf: string, title: string, source: string, revision: string, kind: string,
 *                              entries: list<array<string, string|int>>, emptyRows: list<array<string, string|int>>}
 */
final class OnePieceFaqShelf
{
    public const NEW = 'nouveau';
    public const CHANGED = 'modifié';
    public const UNCHANGED = 'inchangé';

    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Knowledge/Faq')]
        private readonly string $directory,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Schema/Faq.schema.json')]
        private readonly string $schemaFile,
    ) {
    }

    public function directory(): string
    {
        return $this->directory;
    }

    /** The revision the file of that PDF carries, `null` when there is no readable file. */
    public function revisionOf(string $name): ?string
    {
        $file = $this->read($this->file($name));

        return $file['revision'] ?? null;
    }

    /**
     * Writes the file of that PDF and says whether it is new, changed or unchanged.
     *
     * @param list<FaqEntry>                    $entries
     * @param list<array<string, string|int>> $emptyRows the rows the PDF printed empty, set aside by name
     */
    public function write(FaqDocument $document, string $kind, array $entries, array $emptyRows = []): string
    {
        $data = [
            'pdf' => $document->name,
            'title' => $document->title,
            'source' => $document->url,
            'revision' => $document->revision,
            'kind' => $kind,
            'entries' => array_map(static fn (FaqEntry $entry): array => $entry->toArray(), $entries),
            'emptyRows' => $emptyRows,
        ];
        $schema = json_decode((string) file_get_contents($this->schemaFile), true, 512, \JSON_THROW_ON_ERROR);
        $errors = JsonSchemaSubset::validate($data, \is_array($schema) ? $schema : []);
        if ($errors !== []) {
            throw new \UnexpectedValueException($document->name . ' : ' . implode(' ; ', $errors));
        }
        $file = $this->file($document->name);
        $json = json_encode($data, self::FLAGS) . "\n";
        $before = is_file($file) ? file_get_contents($file) : null;
        if ($before === $json) {
            return self::UNCHANGED;
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer %s.', $this->directory));
        }
        file_put_contents($file, $json);

        return $before === null ? self::NEW : self::CHANGED;
    }

    /**
     * Every imported file, by PDF name.
     *
     * @return array<string, FaqFile>
     */
    public function all(): array
    {
        $files = glob($this->directory . '/*.json') ?: [];
        sort($files, \SORT_STRING);
        $all = [];
        foreach ($files as $path) {
            $file = $this->read($path);
            if ($file !== null) {
                $all[$file['pdf']] = $file;
            }
        }

        return $all;
    }

    private function file(string $name): string
    {
        return $this->directory . '/' . $name . '.json';
    }

    /** @return FaqFile|null */
    private function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }
        try {
            $data = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!\is_array($data) || !\is_string($data['pdf'] ?? null) || !\is_string($data['revision'] ?? null)
            || !\is_array($data['entries'] ?? null)) {
            return null;
        }
        $data['emptyRows'] = \is_array($data['emptyRows'] ?? null) ? $data['emptyRows'] : [];
        /** @var FaqFile $data */

        return $data;
    }
}
