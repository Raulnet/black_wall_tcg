<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

/**
 * The closed vocabulary of the interaction keys, `Resources/Dictionary/interactions.json` (one-piece E8/1.1), read
 * for the index — one-piece E8/2.1.
 *
 * It says which forms exist and in which family, the precedence of the forms of a description (`composition`), which
 * description filter or category names which form (the `demand.nodes` of the families `characteristic` and
 * `keyword`), which seven forms of a Leader leaf are read (`leader_condition`) and which rules provide (ADR 0610).
 * Read once per instance; nothing else of the file is interpreted here.
 */
final class OnePieceInteractionVocabulary
{
    public const string PATH = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/interactions.json';

    /** The families whose demand is a description a printed card answers. */
    private const array DESCRIBED = ['characteristic', 'keyword'];

    /** @var array<string, mixed>|null */
    private ?array $document = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $keys = null;

    public function __construct(private readonly string $projectDir)
    {
    }

    public function knows(string $form): bool
    {
        return isset($this->keys()[$form]);
    }

    public function family(string $form): ?string
    {
        $family = $this->keys()[$form]['family'] ?? null;

        return \is_string($family) ? $family : null;
    }

    /** @return list<string> every form, in the dictionary's order — the order of a deck's graph (one-piece E8/2.3) */
    public function forms(): array
    {
        return array_keys($this->keys());
    }

    /**
     * The English screen label of a form, and the mark of a side (ADR 0616) — one-piece E8/2.3: `label('type')` is
     * `{{value}} type`, `label('unsided', true)` is « Your opponent can also fill it »; null when none is declared.
     */
    public function label(string $id, bool $side = false): ?string
    {
        if (!$side) {
            $label = $this->keys()[$id]['label'] ?? null;

            return \is_string($label) ? $label : null;
        }
        foreach ((array) ($this->document()['sides'] ?? []) as $entry) {
            if (\is_array($entry) && $id === ($entry['id'] ?? null)) {
                return \is_string($entry['mark'] ?? null) ? $entry['mark'] : null;
            }
        }

        return null;
    }

    /**
     * The families of the keys, in the dictionary's order, each with its English screen label — one-piece E8/3.1.
     *
     * @return list<array{id: string, label: string, opponent: bool}>
     */
    public function families(): array
    {
        $families = [];
        foreach ((array) ($this->document()['families'] ?? []) as $entry) {
            if (\is_array($entry) && \is_string($entry['id'] ?? null)) {
                $families[] = ['id' => $entry['id'], 'label' => (string) ($entry['label'] ?? $entry['id']),
                    'opponent' => true === ($entry['opponent'] ?? false)];
            }
        }

        return $families;
    }

    /** @return list<string> the forms of a description, in the order the first one present names the key */
    public function precedence(): array
    {
        return array_values(array_map('strval', (array) ($this->document()['composition']['precedence'] ?? [])));
    }

    /**
     * The form each description filter and category names: `type_including` → `type`, `event` → `category`…
     *
     * @return array{filters: array<string, string>, categories: array<string, string>}
     */
    public function describedForms(): array
    {
        $forms = ['filters' => [], 'categories' => []];
        foreach ($this->keys() as $id => $key) {
            if (!\in_array($key['family'] ?? null, self::DESCRIBED, true)) {
                continue;
            }
            foreach (['filters', 'categories'] as $kind) {
                foreach ((array) ($key['demand']['nodes'][$kind] ?? []) as $node) {
                    $forms[$kind][(string) $node] = $id;
                }
            }
        }

        return $forms;
    }

    /** @return list<string> the forms of a Leader leaf the graph reads, those of the KPI `leader_conditions` */
    public function leaderForms(): array
    {
        return array_values(array_map(
            'strval',
            (array) ($this->keys()['leader_condition']['demand']['nodes']['filters'] ?? []),
        ));
    }

    /**
     * The rule providers of each form (ADR 0610): its number and its one screen label.
     *
     * @return array<string, list<array{rule: string, label: string}>>
     */
    public function ruleProviders(): array
    {
        $rules = [];
        foreach ($this->keys() as $id => $key) {
            foreach ((array) ($key['providers'] ?? []) as $provider) {
                if (\is_array($provider) && 'rule' === ($provider['by'] ?? null)) {
                    $rules[$id][] = ['rule' => (string) $provider['rule'], 'label' => (string) $provider['label']];
                }
            }
        }

        return $rules;
    }

    /** @return array<string, array<string, mixed>> form => its entry */
    private function keys(): array
    {
        if (null !== $this->keys) {
            return $this->keys;
        }
        $keys = [];
        foreach ((array) ($this->document()['keys'] ?? []) as $key) {
            if (\is_array($key) && \is_string($key['id'] ?? null)) {
                $keys[$key['id']] = $key;
            }
        }

        return $this->keys = $keys;
    }

    /** @return array<string, mixed> */
    private function document(): array
    {
        if (null === $this->document) {
            $decoded = json_decode(
                (string) file_get_contents($this->projectDir . self::PATH),
                true,
                512,
                \JSON_THROW_ON_ERROR,
            );
            $this->document = \is_array($decoded) ? $decoded : [];
        }

        return $this->document;
    }
}
