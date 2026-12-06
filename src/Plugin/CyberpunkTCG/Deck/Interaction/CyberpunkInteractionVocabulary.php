<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * The closed vocabulary of the interaction keys — cyberpunk E5/1.3, read for E5/2.9 and 2.10:
 * `Resources/Dictionary/interactions.json`. A key is an entry's id (`event:steal`), or a parameterised entry's id and
 * a value of its closed vocabulary (`tag:ARASAKA`, `color:blue`, `keyword:blocker`, `rival:tag:CORPO`): the effect
 * keywords of `keywords.json`, the colors of `targets.json`, the printed classifications of the tracked corpus in
 * capitals. Any other key is outside the vocabulary.
 */
final readonly class CyberpunkInteractionVocabulary
{
    public const string PATH = CyberpunkAstVocabulary::DIRECTORY.'/interactions.json';

    /** @var array<string, array<string, mixed>> entry id => entry */
    private array $entries;

    /** @var list<array<string, mixed>> in order */
    private array $families;

    /** @var array<string, list<string>> parameter => its closed values */
    private array $values;

    /** @var array<string, string> effect keyword id => its printed name without braces */
    private array $keywords;

    public function __construct(string $projectDir)
    {
        $directory = $projectDir.'/'.CyberpunkAstVocabulary::DIRECTORY;
        $file = self::json($projectDir.'/'.self::PATH);
        $keywords = [];
        foreach (self::json($directory.'/keywords.json')['keywords'] ?? [] as $keyword) {
            if ('effect_keyword' === ($keyword['genre'] ?? null)) {
                $keywords[(string) $keyword['id']] = trim((string) $keyword['printed'], '{}');
            }
        }
        $colors = [];
        foreach (self::json($directory.'/targets.json')['entries'] ?? [] as $entry) {
            if ('color' === ($entry['category'] ?? null)) {
                $colors[] = (string) $entry['id'];
            }
        }
        $tags = [];
        foreach (self::json($projectDir.'/'.CyberpunkGame::CORPUS_PATH)['cards'] ?? [] as $card) {
            foreach ($card['classifications'] ?? [] as $tag) {
                $tags[mb_strtoupper((string) $tag)] = true;
            }
        }
        $this->entries = array_column($file['keys'] ?? [], null, 'id');
        $this->families = array_values($file['families'] ?? []);
        $this->values = [
            'keyword' => array_keys($keywords),
            'color' => $colors,
            'tag' => array_map('strval', array_keys($tags)),
        ];
        $this->keywords = $keywords;
    }

    /** Whether the vocabulary declares this key. */
    public function knows(string $key): bool
    {
        return null !== $this->resolve($key);
    }

    /** The family of a key, or null outside the vocabulary. */
    public function family(string $key): ?string
    {
        $resolved = $this->resolve($key);

        return null === $resolved ? null : (string) $resolved[0]['family'];
    }

    /** Whether the key belongs to the family « against the rival » (ADR 0601). */
    public function isRival(string $key): bool
    {
        foreach ($this->families as $family) {
            if ($family['id'] === $this->family($key)) {
                return true === $family['rival'];
            }
        }

        return false;
    }

    /** The key's label on screen, in English. */
    public function label(string $key): string
    {
        $resolved = $this->resolve($key);
        if (null === $resolved) {
            return $key;
        }
        [$entry, $value] = $resolved;
        $shown = match ($entry['parameter'] ?? null) {
            'keyword' => $this->keywords[(string) $value] ?? (string) $value,
            'color' => ucfirst((string) $value),
            default => (string) $value,
        };

        return str_replace('{value}', $shown, (string) $entry['label']);
    }

    /**
     * The rules that feed a key (ADR 0597, ADR 0600), each with its number, its label and whom it feeds.
     *
     * @return list<array{rule: string, label: string, feeds: string}>
     */
    public function rules(string $key): array
    {
        $resolved = $this->resolve($key);
        if (null === $resolved) {
            return [];
        }
        [$entry, $value] = $resolved;
        $rules = [];
        foreach (\is_array($entry['providers'] ?? null) ? $entry['providers'] : [] as $provider) {
            $fits = !isset($provider['value']) || $provider['value'] === $value;
            if ('rule' === $provider['by'] && $fits) {
                $rules[] = ['rule' => $provider['rule'], 'label' => $provider['label'], 'feeds' => $provider['feeds']];
            }
        }

        return $rules;
    }

    /** @return list<string> the family ids, in the order the graph ranges them */
    public function familyOrder(): array
    {
        return array_map(static fn (array $family): string => (string) $family['id'], $this->families);
    }

    /** @return list<string> the keys of one family that are not parameterised (the eight Gig sub-keys for `gig`) */
    public function keysOf(string $family): array
    {
        $keys = [];
        foreach ($this->entries as $id => $entry) {
            if ($family === $entry['family'] && !isset($entry['parameter'])) {
                $keys[] = (string) $id;
            }
        }

        return $keys;
    }

    /** @return array{0: array<string, mixed>, 1: string|null}|null the entry and the parameter's value */
    private function resolve(string $key): ?array
    {
        if (isset($this->entries[$key]) && !isset($this->entries[$key]['parameter'])) {
            return [$this->entries[$key], null];
        }
        $cut = strrpos($key, ':');
        if (false === $cut) {
            return null;
        }
        $entry = $this->entries[substr($key, 0, $cut)] ?? null;
        $value = substr($key, $cut + 1);
        $parameter = \is_array($entry) ? ($entry['parameter'] ?? null) : null;
        if (null === $parameter || !\in_array($value, $this->values[$parameter] ?? [], true)) {
            return null;
        }

        return [$entry, $value];
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }
}
