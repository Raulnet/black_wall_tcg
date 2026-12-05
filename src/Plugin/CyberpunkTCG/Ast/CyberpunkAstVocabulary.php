<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * **The closed vocabularies the compiler reads** (cyberpunk E2/2.1), loaded from the tracked
 * `Resources/Dictionary/`: verbs, targets, filters, durations, zones, comparisons, the keyword dictionary and the
 * registry of recorded doubts. The grammar never writes a printed word of these vocabularies: it asks this class for
 * the forms of an identifier, and for the identifier of a printed form.
 */
final readonly class CyberpunkAstVocabulary
{
    public const DIRECTORY = 'src/Plugin/CyberpunkTCG/Resources/Dictionary';
    /** The genre of a general term of the keyword dictionary (`☆`, 11.2): a property the `filters` vocabulary reads. */
    public const GENERAL_TERM = 'general_term';
    /**
     * The printed form of a keyword at the head of a line: a term between braces, the colon that may follow it
     * included (ADR 0503, ADR 0504). A symbol of the dictionary (`☆`, `€$`) is not one, whatever its genre: `€$`
     * shares the genre of `{Spend}` (ACTIVATION SHORTHAND) and is read with its number, never as a keyword.
     */
    public const BRACED = '/^\{[^{}]+\}:?$/u';
    private const FILES = ['verbs', 'targets', 'filters', 'durations', 'zones', 'comparisons'];

    /**
     * @param array<string, array<string, string>> $forms  `verbs` / `targets:state` → lowercase form → id
     * @param array<string, string>                $keywords printed form (`{Spend}:`) → keyword id
     * @param array<string, array<string, string>> $questions slug → recorded sentence → question id
     * @param array{keywords: string, vocabulary: string} $versions
     * @param array<string, array<string, string>> $bearers slug → recorded line → question id, for a doubt on who
     *                                                     bears a line of a Gear (`about: bearer`, cyberpunk E2/2.5)
     */
    private function __construct(
        private array $forms,
        private array $keywords,
        private array $questions,
        private array $versions,
        private array $bearers,
    ) {
    }

    public static function fromDirectory(string $directory): self
    {
        $forms = [];
        $version = '?';
        foreach (self::FILES as $name) {
            $document = self::json($directory.'/'.$name.'.json');
            $version = \is_string($document['version'] ?? null) ? $document['version'] : '?';
            foreach (self::list($document['entries'] ?? null) as $entry) {
                $key = $name.(\is_string($entry['category'] ?? null) ? ':'.$entry['category'] : '');
                foreach (self::list($entry['printed'] ?? null) as $printed) {
                    $forms[$key][mb_strtolower((string) $printed['text'])] = (string) $entry['id'];
                }
            }
        }
        foreach ($forms as $key => $map) {
            uksort($map, static fn (string $a, string $b): int => [mb_strlen($b), $a] <=> [mb_strlen($a), $b]);
            $forms[$key] = $map;
        }
        $keywords = self::json($directory.'/keywords.json');

        return new self($forms, self::keywordForms($keywords), self::questions($directory, false), [
            'keywords' => \is_string($keywords['version'] ?? null) ? $keywords['version'] : '?',
            'vocabulary' => $version,
        ], self::questions($directory, true));
    }

    /** @return array<string, string> lowercase form → id, longest form first */
    public function forms(string $vocabulary): array
    {
        return $this->forms[$vocabulary] ?? [];
    }

    /**
     * A regular-expression alternation of the forms of a vocabulary — of one identifier only when `$id` is given —,
     * longest first, each form quoted; `(?!)` when there is none, so that a template naming an unknown id never
     * matches.
     */
    public function alternation(string $vocabulary, ?string $id = null): string
    {
        $forms = array_keys(array_filter(
            $this->forms($vocabulary),
            static fn (string $entry): bool => $id === null || $entry === $id,
        ));
        if ($forms === []) {
            return '(?!)';
        }

        return '(?:'.implode('|', array_map(static fn (string $form): string => preg_quote($form, '/'), $forms)).')';
    }

    /** The identifier a printed form is in a vocabulary, `null` when the vocabulary does not declare it. */
    public function idFor(string $vocabulary, string $printed): ?string
    {
        return $this->forms($vocabulary)[mb_strtolower(trim($printed))] ?? null;
    }

    /** The keyword a printed braced term is (`{Spend}:` → `spend`), `null` when the dictionary lacks it. */
    public function keyword(string $printed): ?string
    {
        return $this->keywords[trim($printed)] ?? null;
    }

    /**
     * The recorded doubt a sentence of a card belongs to, `null` when none is recorded: the recorded sentence is the
     * printed one, and the compiler may hand over only its tail, once a trigger or a link has been read off its head.
     */
    public function question(string $slug, string $sentence): ?string
    {
        $sentence = rtrim(trim($sentence), '.');
        foreach ($this->questions[$slug] ?? [] as $recorded => $id) {
            $recorded = rtrim($recorded, '.');
            if ($sentence !== '' && ($recorded === $sentence || str_ends_with($recorded, ' '.$sentence))) {
                return $id;
            }
        }

        return null;
    }

    /**
     * The recorded doubt on WHO BEARS a line of a Gear (`about: bearer`, cyberpunk E2/2.5), `null` when none is
     * recorded: the sentence itself reads, only whether the Gear or the equipped card carries it is left open.
     */
    public function bearerQuestion(string $slug, string $line): ?string
    {
        return $this->bearers[$slug][trim($line)] ?? null;
    }

    /** @return array{keywords: string, vocabulary: string} */
    public function versions(): array
    {
        return $this->versions;
    }

    /**
     * The braced terms only, read on the printed form of each entry ({@see self::BRACED}): `☆` (ADR 0533) is a
     * property the compiler reads through the `filters` vocabulary, `€$` (ADR 0540) the unit of a cost it reads with
     * its number — neither is a keyword at the head of a line.
     *
     * @param array<string, mixed> $document
     *
     * @return array<string, string>
     */
    private static function keywordForms(array $document): array
    {
        $forms = [];
        foreach (self::list($document['keywords'] ?? null) as $keyword) {
            if (preg_match(self::BRACED, (string) ($keyword['printed'] ?? '')) !== 1) {
                continue;
            }
            $forms[(string) $keyword['printed']] = (string) $keyword['id'];
            foreach (self::list($keyword['variants'] ?? null) as $variant) {
                $forms[(string) $variant['printed']] = (string) $keyword['id'];
            }
        }

        return $forms;
    }

    /**
     * The recorded doubts: on how a sentence reads (it stays `unparsed`), or, with `$bearer`, on who bears a line of a
     * Gear (`about: bearer`: the line reads, its bearer stays unsaid). A doubt on WHEN part of a sentence reads
     * (`about: resolution`, cyberpunk E2/2.6) is in neither: the sentence reads, and the field of that moment is
     * absent from its artifact.
     *
     * @return array<string, array<string, string>>
     */
    private static function questions(string $directory, bool $bearer): array
    {
        $questions = [];
        foreach (self::list(self::json($directory.'/questions.json')['questions'] ?? null) as $question) {
            if (($question['about'] ?? null) !== ($bearer ? 'bearer' : null)) {
                continue;
            }
            $questions[(string) $question['card']][trim((string) $question['text'])] = (string) $question['id'];
        }

        return $questions;
    }

    /** @return list<array<string, mixed>> */
    private static function list(mixed $value): array
    {
        return \is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        if (!is_file($path)) {
            throw new \RuntimeException(\sprintf('Dictionnaire introuvable : %s', $path));
        }
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($document)) {
            throw new \RuntimeException(\sprintf('%s n\'est pas un objet JSON.', $path));
        }

        return $document;
    }
}
