<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The lexicon of the One Piece text compiler: for a language, which printed forms lead to which dictionary entry**
 * (one-piece E4/1.4, `document/ast/lexicon.md`). Pure reading of `Resources/Dictionary/lexicon.{language}.json`
 * (schema `Resources/Schema/Lexicon.schema.json`); the dictionaries (E4/1.3, ADR 0209) name the entries, the lexicon
 * says how a language prints them.
 *
 * **A language is a file, never a class**: `lexicon.en.json` is the reference (ADR 0206); `lexicon.fr.json` (palier
 * B) is added beside it and read by this same code. A language without a file is refused
 * ({@see UnknownLexiconLanguage}), never replaced by another. No word of any language is written here.
 *
 * It returns tables ({@see LexiconTable}); it reads no card text — that is the lexer (E4/2.1).
 */
final readonly class OnePieceLexicon
{
    private const FILE = '/^lexicon\.([a-z]{2})\.json$/';

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private string $directory,
    ) {
    }

    /** @return list<string> the languages that have a lexicon file, sorted */
    public function languages(): array
    {
        $languages = [];
        foreach (scandir($this->directory) ?: [] as $file) {
            if (preg_match(self::FILE, $file, $match) === 1) {
                $languages[] = $match[1];
            }
        }
        sort($languages);

        return $languages;
    }

    public function table(string $language): LexiconTable
    {
        if (!\in_array($language, $this->languages(), true)) {
            throw UnknownLexiconLanguage::of($language, $this->languages());
        }
        $path = "{$this->directory}/lexicon.{$language}.json";
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($document) || ($document['language'] ?? null) !== $language) {
            throw new \RuntimeException("{$path} does not declare the language \"{$language}\".");
        }

        return new LexiconTable(
            $language,
            self::variables($document['variables'] ?? []),
            self::folds($document['folds'] ?? []),
            self::entries($document['entries'] ?? []),
            self::ambiguities($document['ambiguities'] ?? []),
            self::unprinted($document['unprinted'] ?? []),
        );
    }

    /** @return list<LexiconForm> the forms an entry prints in that language */
    public function forms(string $language, LexiconEntry $entry): array
    {
        return $this->table($language)->forms($entry);
    }

    /** @return array<string, LexiconVariable> */
    private static function variables(mixed $raw): array
    {
        $variables = [];
        foreach (self::map($raw) as $name => $data) {
            $data = self::map($data);
            $variables[(string) $name] = new LexiconVariable(
                (string) $name,
                self::string($data['kind'] ?? ''),
                self::strings($data['open'] ?? []),
                self::strings($data['close'] ?? []),
                self::strings($data['words'] ?? []),
                self::pairs($data['values'] ?? [], 'printed', 'value'),
                self::pairs($data['unprintedValues'] ?? [], 'value', 'reason'),
            );
        }

        return $variables;
    }

    /** @return array<string, string> one field of each item => another */
    private static function pairs(mixed $raw, string $key, string $value): array
    {
        $pairs = [];
        foreach (self::map($raw) as $item) {
            $item = self::map($item);
            $pairs[self::string($item[$key] ?? '')] = self::string($item[$value] ?? '');
        }

        return $pairs;
    }

    /** @return list<LexiconFold> */
    private static function folds(mixed $raw): array
    {
        $folds = [];
        foreach (self::map($raw) as $data) {
            $data = self::map($data);
            $folds[] = new LexiconFold(
                self::string($data['id'] ?? ''),
                self::string($data['kind'] ?? ''),
                self::string($data['description'] ?? ''),
                array_values(array_map(self::strings(...), self::map($data['equivalents'] ?? []))),
                self::strings($data['markers'] ?? []),
                self::strings($data['dictionaries'] ?? []),
                self::strings($data['suffixes'] ?? []),
                isset($data['position']) ? self::string($data['position']) : null,
            );
        }

        return $folds;
    }

    /** @return array<string, array{LexiconEntry, list<LexiconForm>}> */
    private static function entries(mixed $raw): array
    {
        $entries = [];
        foreach (self::map($raw) as $data) {
            $data = self::map($data);
            $entry = self::entry($data);
            $forms = [];
            foreach (self::map($data['forms'] ?? []) as $form) {
                $form = self::map($form);
                $forms[] = new LexiconForm(
                    self::string($form['form'] ?? ''),
                    self::strings($form['cards'] ?? []),
                    isset($form['fold']) ? self::string($form['fold']) : null,
                    isset($form['of']) ? self::string($form['of']) : null,
                    \is_int($form['value'] ?? null) ? $form['value'] : null,
                    ($form['longForm'] ?? false) === true,
                    ($form['characteristic'] ?? false) === true,
                    ($form['total'] ?? false) === true,
                    ($form['participle'] ?? false) === true,
                    ($form['negated'] ?? false) === true,
                );
            }
            $entries[$entry->key()] = [$entry, $forms];
        }

        return $entries;
    }

    /** @return array<string, LexiconAmbiguity> */
    private static function ambiguities(mixed $raw): array
    {
        $ambiguities = [];
        foreach (self::map($raw) as $data) {
            $data = self::map($data);
            $form = self::string($data['form'] ?? '');
            $candidates = array_values(array_map(
                static fn (mixed $candidate): LexiconEntry => self::entry(self::map($candidate)),
                self::map($data['candidates'] ?? []),
            ));
            $ambiguities[$form] = new LexiconAmbiguity(
                $form,
                $candidates,
                self::string($data['relation'] ?? ''),
                self::string($data['resolution'] ?? ''),
            );
        }

        return $ambiguities;
    }

    /** @return list<LexiconUnprinted> */
    private static function unprinted(mixed $raw): array
    {
        return array_values(array_map(
            static fn (mixed $data): LexiconUnprinted => new LexiconUnprinted(
                self::entry(self::map($data)),
                self::string(self::map($data)['reason'] ?? ''),
            ),
            self::map($raw),
        ));
    }

    /** @param array<mixed> $data */
    private static function entry(array $data): LexiconEntry
    {
        return new LexiconEntry(self::string($data['dictionary'] ?? ''), self::string($data['id'] ?? ''));
    }

    /** @return array<mixed> */
    private static function map(mixed $value): array
    {
        return \is_array($value) ? $value : [];
    }

    /** @return list<string> */
    private static function strings(mixed $value): array
    {
        return array_values(array_map(self::string(...), self::map($value)));
    }

    private static function string(mixed $value): string
    {
        return \is_scalar($value) ? (string) $value : '';
    }
}
