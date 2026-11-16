<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Index;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The closed table of effect families, `Resources/Dictionary/effect-families.json`** (one-piece E4/5.2, ⚖️ E4-8),
 * versioned with its schema `EffectFamilies.schema.json`. Every verb of `instructions.json` and of its
 * `keywordReferences` is either named by a pattern or set aside in `unclassified` with its reason — the test
 * `EffectFamiliesTest` holds it, so a new verb cannot enter the dictionary in silence. Read once, on the first call.
 */
final class EffectFamilies
{
    /** @var array<string, mixed>|null */
    private ?array $document = null;

    /** @var list<EffectFamily>|null */
    private ?array $families = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/effect-families.json')]
        private readonly string $file,
    ) {
    }

    public function version(): string
    {
        return (string) $this->document()['version'];
    }

    /** @return list<EffectFamily> in the order the dictionary writes them */
    public function families(): array
    {
        if ($this->families !== null) {
            return $this->families;
        }
        $field = array_values(array_map('strval', (array) $this->document()['fieldCategories']));
        $families = [];
        foreach ((array) $this->document()['families'] as $family) {
            $families[] = new EffectFamily(
                (string) $family['id'],
                \is_string($family['rule'] ?? null) ? $family['rule'] : null,
                array_values(array_map(
                    static fn (array $p): FamilyMatcher => FamilyMatcher::of($p, $field),
                    (array) $family['match'],
                )),
            );
        }

        return $this->families = $families;
    }

    /** @return array<string, string> the verbs no family ranges => the reason */
    public function unclassified(): array
    {
        $verbs = [];
        foreach ((array) $this->document()['unclassified'] as $entry) {
            $verbs[(string) $entry['verb']] = (string) $entry['reason'];
        }

        return $verbs;
    }

    /** @return array<string, mixed> */
    private function document(): array
    {
        if ($this->document === null) {
            $document = json_decode((string) file_get_contents($this->file), true, 512, \JSON_THROW_ON_ERROR);
            $this->document = \is_array($document) ? $document : [];
        }

        return $this->document;
    }
}
