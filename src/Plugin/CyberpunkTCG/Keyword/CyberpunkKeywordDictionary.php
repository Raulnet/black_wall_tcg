<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Keyword;

/**
 * **The closed keyword dictionary of Cyberpunk TCG** (cyberpunk E2/1.1 to E2/1.3), read from the tracked
 * `Resources/Dictionary/keywords.json`: one entry per term the English card text prints between braces (ADR 0503,
 * ADR 0504), with its printed form and the variants read as the same term (`{Spend}:`, ADR 0519; `{Call}:`,
 * ADR 0529), and one per symbol printed outside braces that was let in (`☆`, ADR 0533; `€$`, ADR 0540). A symbol
 * awaiting an answer is UNDECIDED: neither a keyword nor unknown. A value notation (`+`, ADR 0541) is no term at all:
 * the guard tolerates it, and the dictionary names its forms and their meaning. A term printed between square brackets
 * by a Set whose rules are not out (`[BREACH]`, `[CHROME X]`, ADR 0805) is declared UNDEFINED (`defined: false`): known
 * to the guard, cited by no rule, compiled by nothing. This class answers which keyword a printed form is, and
 * describes no effect.
 */
final readonly class CyberpunkKeywordDictionary
{
    public const PATH = 'src/Plugin/CyberpunkTCG/Resources/Dictionary/keywords.json';

    /**
     * @param array<string, string> $forms     printed form (`{Spend}:`, `☆`) → keyword id (`spend`, `street_cred`)
     * @param array<string, string> $undecided printed symbol → the question it waits on
     * @param list<string>          $notations printed value notations (`+`)
     * @param list<string>          $undefined printed forms of the entries the rulebook does not define (`[BREACH]`)
     */
    private function __construct(
        private array $forms,
        private array $undecided = [],
        private array $notations = [],
        private array $undefined = [],
    ) {
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new \RuntimeException(\sprintf('Dictionnaire introuvable : %s', $path));
        }
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($document) || !\is_array($document['keywords'] ?? null)) {
            throw new \RuntimeException(\sprintf('%s ne porte pas de liste `keywords`.', $path));
        }
        $forms = [];
        $undefined = [];
        foreach ($document['keywords'] as $keyword) {
            if (!\is_array($keyword) || !\is_string($keyword['id'] ?? null)
                || !\is_string($keyword['printed'] ?? null)) {
                throw new \RuntimeException(\sprintf('%s : une entrée sans `id` ni `printed`.', $path));
            }
            $forms[$keyword['printed']] = $keyword['id'];
            if (($keyword['defined'] ?? true) === false) {
                $undefined[] = $keyword['printed'];
            }
            foreach (\is_array($keyword['variants'] ?? null) ? $keyword['variants'] : [] as $variant) {
                if (\is_array($variant) && \is_string($variant['printed'] ?? null)) {
                    $forms[$variant['printed']] = $keyword['id'];
                }
            }
        }

        return new self(
            $forms,
            self::undecided($document['undecided'] ?? []),
            self::notations($document['notations'] ?? []),
            $undefined,
        );
    }

    /** The keyword id a printed form is, `null` when the dictionary does not declare it. */
    public function keywordFor(string $printed): ?string
    {
        return $this->forms[$printed] ?? null;
    }

    /** @return array<string, string> every declared printed form → its keyword id */
    public function forms(): array
    {
        return $this->forms;
    }

    /** The question a printed symbol waits on, `null` when it is not undecided. */
    public function questionFor(string $printed): ?string
    {
        return $this->undecided[$printed] ?? null;
    }

    /** Whether a printed symbol is a value notation (`+`, ADR 0541), which the guard tolerates without a term. */
    public function isNotation(string $printed): bool
    {
        return \in_array($printed, $this->notations, true);
    }

    /** @return list<string> the printed forms of the entries the rulebook does not define (`[BREACH]`, ADR 0805) */
    public function undefined(): array
    {
        return $this->undefined;
    }

    /** @return list<string> */
    private static function notations(mixed $entries): array
    {
        $notations = [];
        foreach (\is_array($entries) ? $entries : [] as $entry) {
            if (\is_array($entry) && \is_string($entry['printed'] ?? null)) {
                $notations[] = $entry['printed'];
            }
        }

        return $notations;
    }

    /** @return array<string, string> printed symbol → question */
    private static function undecided(mixed $entries): array
    {
        $undecided = [];
        foreach (\is_array($entries) ? $entries : [] as $entry) {
            if (\is_array($entry) && \is_string($entry['printed'] ?? null)) {
                $undecided[$entry['printed']] = \is_string($entry['question'] ?? null) ? $entry['question'] : '';
            }
        }

        return $undecided;
    }
}
