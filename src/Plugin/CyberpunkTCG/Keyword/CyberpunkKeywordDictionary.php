<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Keyword;

/**
 * **The closed keyword dictionary of Cyberpunk TCG** (cyberpunk E2/1.1), read from the tracked
 * `Resources/Dictionary/keywords.json`: one entry per term the English card text prints between braces (ADR 0503,
 * ADR 0504), with its printed form and the variants read as the same term (`{Spend}:`, ADR 0519; `{Call}:`,
 * ADR 0529). This class answers one question — which keyword a printed form is — and describes no effect.
 */
final readonly class CyberpunkKeywordDictionary
{
    public const PATH = 'src/Plugin/CyberpunkTCG/Resources/Dictionary/keywords.json';

    /**
     * @param array<string, string> $forms printed form (`{Spend}:`) → keyword id (`spend`)
     */
    private function __construct(private array $forms)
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

        return new self($forms);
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
}
