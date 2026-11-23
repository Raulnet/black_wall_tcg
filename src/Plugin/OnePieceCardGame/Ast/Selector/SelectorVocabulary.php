<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **The parts of a selector, as the closed dictionaries partition them** (one-piece E4/2.3): which entries of
 * `selector.json` are quantities, owners, categories, filters or comparators; which entries of `zones.json` are zones,
 * positions, orders or directions; the states of `card-states.json`; the declared compositions of categories; the
 * filters that compare a number. Identifiers only — the printed forms are the lexicon's.
 */
final readonly class SelectorVocabulary
{
    /** The role, in `keywords.json`, of a keyword that is the verb of an instruction (10.2.1, 10.2.14). */
    private const VERB_ROLE = 'instruction';

    /**
     * @param array<string, list<string>> $parts        part => entry keys (`quantity` => [`selector:exactly_n`…])
     * @param list<list<string>>          $compositions the category ids each declared composition coordinates
     * @param list<string>                $comparable   the filter ids that compare a number
     */
    public function __construct(
        private array $parts,
        public array $compositions,
        public array $comparable,
    ) {
    }

    public static function fromDirectory(string $directory): self
    {
        $selector = self::read("{$directory}/selector.json");
        $zones = self::read("{$directory}/zones.json");
        $states = self::read("{$directory}/card-states.json");
        $parts = [];
        foreach (['quantities' => 'quantity', 'owners' => 'owner', 'categories' => 'category',
            'filters' => 'filter', 'comparators' => 'comparator'] as $section => $part) {
            $parts[$part] = self::entryKeys('selector', $selector[$section] ?? []);
        }
        $kinds = ['zone' => 'zone', 'zone_group' => 'zone', 'position' => 'position', 'order' => 'order',
            'direction' => 'direction'];
        foreach ($zones['zones'] ?? [] as $entry) {
            $part = $kinds[$entry['kind'] ?? ''] ?? null;
            if ($part !== null) {
                $parts[$part][] = 'zones:' . $entry['id'];
            }
        }
        $parts['state'] = self::entryKeys('card-states', $states['states'] ?? []);
        // What the cards chosen have different from one another (`values.json`, kind `distinct`, schema 1.9).
        $values = self::read("{$directory}/values.json")['values'] ?? [];
        // The card of a battle a group designates (`values.json`, kind `battle`, schema 1.10) is read the same way.
        foreach (['distinct', 'battle'] as $kind) {
            $parts[$kind] = self::entryKeys('values', array_values(array_filter(
                $values,
                static fn (array $entry): bool => ($entry['kind'] ?? null) === $kind,
            )));
        }
        $parts['verb'] = self::verbKeys($directory);
        $durations = self::read("{$directory}/durations.json")['durations'] ?? [];
        $parts['duration'] = self::entryKeys('durations', $durations);
        $compositions = array_values(array_map(
            static fn (array $composition): array => array_values($composition['parts']),
            $selector['compositions'] ?? [],
        ));
        $comparable = [];
        foreach ($selector['filters'] ?? [] as $filter) {
            if (($filter['comparable'] ?? false) === true) {
                $comparable[] = (string) $filter['id'];
            }
        }

        return new self($parts, $compositions, $comparable);
    }

    /** @return list<string> the entry keys of a part */
    public function keys(string $part): array
    {
        return $this->parts[$part] ?? [];
    }

    /** @param list<string> $categories */
    public function isComposition(array $categories): bool
    {
        return \in_array($categories, $this->compositions, true);
    }

    /**
     * The verbs a participle may print (E4/2.3.2): every entry of `instructions.json`, and the keywords of
     * `keywords.json` whose role is `instruction` (`ko`, `trash`) — the two halves of `InstructionVerb`.
     *
     * @return list<string>
     */
    private static function verbKeys(string $directory): array
    {
        $keys = self::entryKeys('instructions', self::read("{$directory}/instructions.json")['instructions'] ?? []);
        foreach (self::read("{$directory}/keywords.json")['keywords'] ?? [] as $keyword) {
            if (($keyword['role'] ?? null) === self::VERB_ROLE) {
                $keys[] = 'keywords:' . $keyword['id'];
            }
        }

        return $keys;
    }

    /** @return array<string, mixed> */
    private static function read(string $path): array
    {
        $data = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($data) ? $data : [];
    }

    /**
     * @param array<mixed> $entries
     *
     * @return list<string>
     */
    private static function entryKeys(string $dictionary, array $entries): array
    {
        return array_values(array_map(
            static fn (array $entry): string => $dictionary . ':' . $entry['id'],
            $entries,
        ));
    }
}
