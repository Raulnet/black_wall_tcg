<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Keyword;

/**
 * **The closed keyword dictionary of Cyberpunk TCG** (cyberpunk E2/1.1, E2/1.2), read from the tracked
 * `Resources/Dictionary/keywords.json`: one entry per term the English card text prints between braces (ADR 0503,
 * ADR 0504), with its printed form and the variants read as the same term (`{Spend}:`, ADR 0519; `{Call}:`,
 * ADR 0529), and one per symbol printed outside braces that was let in (`☆`, ADR 0533). The symbols still awaiting
 * an answer (`€$`, `+`) are UNDECIDED: neither a keyword nor unknown. This class answers which keyword a printed form
 * is, and describes no effect.
 */
final readonly class CyberpunkKeywordDictionary
{
    public const PATH = 'src/Plugin/CyberpunkTCG/Resources/Dictionary/keywords.json';

    /**
     * @param array<string, string> $forms     printed form (`{Spend}:`, `☆`) → keyword id (`spend`, `street_cred`)
     * @param array<string, string> $undecided printed symbol (`€$`) → the question it waits on
     */
    private function __construct(private array $forms, private array $undecided = [])
    {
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
        foreach ($document['keywords'] as $keyword) {
            if (!\is_array($keyword) || !\is_string($keyword['id'] ?? null)
                || !\is_string($keyword['printed'] ?? null)) {
                throw new \RuntimeException(\sprintf('%s : une entrée sans `id` ni `printed`.', $path));
            }
            $forms[$keyword['printed']] = $keyword['id'];
            foreach (\is_array($keyword['variants'] ?? null) ? $keyword['variants'] : [] as $variant) {
                if (\is_array($variant) && \is_string($variant['printed'] ?? null)) {
                    $forms[$variant['printed']] = $keyword['id'];
                }
            }
        }

        return new self($forms, self::undecided($document['undecided'] ?? []));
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
