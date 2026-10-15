<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

use App\Plugin\Riftbound\Ast\Index\InteractionIndex;

/**
 * The options of the deck builder's **Mechanic** selector — the values the interaction index publishes, labelled
 * from the plugin's closed dictionaries (task-234, `Ast/Index/MechanicFacet#facette`).
 *
 * A facet value is a plugin identifier (`return`, `listen:left_board`, `keyword:flow`); the screen names it with the
 * `name` its dictionary already carries — `EffectDictionary.json` ("Return"), `EventDictionary.json` ("Leave the
 * Board"), `KeywordDictionary.json` ("Flow"). **No label is invented**: a value no dictionary names is shown as its
 * identifier, which is an avowal, not a synonym. The `replay:` family is the one exception by construction — it is a
 * key the index writes (`ReplayRoute#zones-de-passage`), no dictionary entry, so its label is read off the key.
 *
 * Only the values the index publishes are offered: an option no card carries would be a control that lies.
 */
final readonly class RiftboundMechanicVocabulary
{
    /** Verb prefix => the selector's option group. Effects carry no prefix. */
    private const GROUPS = [
        'listen:' => 'Triggers — when…',
        'keyword:' => 'Keywords',
        'replay:' => 'Replays',
        '' => 'Effects',
    ];

    private const AS_LABELS = ['effect' => 'As an effect', 'cost' => 'As a cost', 'trigger' => 'As a trigger',
        'keyword' => 'As a keyword'];

    private const WHOSE_LABELS = ['self' => 'Itself', 'friendly' => 'Friendly', 'enemy' => 'Enemy', 'any' => 'Anyone\'s'];

    public function __construct(private InteractionIndex $index, private string $knowledgeDir)
    {
    }

    /**
     * @return array{verbs: array<string, array<string, string>>, refinements: array<string, array<string, string>>}
     */
    public function options(): array
    {
        $values = $this->index->mechanicValues();
        $names = [
            '' => $this->names('EffectDictionary.json', 'effects'),
            'listen:' => $this->names('EventDictionary.json', 'events'),
            'keyword:' => $this->names('KeywordDictionary.json', 'keywords'),
        ];

        // Effects first: they are what a builder looks for most, and the order of the groups is the order shown.
        $verbs = array_fill_keys(['Effects', ...array_values(array_filter(self::GROUPS, static fn (string $g): bool
            => $g !== 'Effects'))], []);
        foreach ($values['verb'] ?? [] as $verb) {
            foreach (self::GROUPS as $prefix => $group) {
                if ($prefix === '' || str_starts_with($verb, $prefix)) {
                    $verbs[$group][$verb] = $this->label($verb, $prefix, $names[$prefix] ?? []);

                    break;
                }
            }
        }

        foreach ($verbs as $group => $options) {
            asort($options);
            $verbs[$group] = $options;
        }

        return ['verbs' => array_filter($verbs), 'refinements' => $this->refinements($values)];
    }

    /**
     * @param array<string, list<string>> $values
     *
     * @return array<string, array<string, string>>
     */
    private function refinements(array $values): array
    {
        $refinements = [];
        foreach (['as', 'whose', 'what', 'from', 'to'] as $dimension) {
            $refinements[$dimension] = [];
            foreach ($values[$dimension] ?? [] as $value) {
                $refinements[$dimension][$value] = match ($dimension) {
                    'as' => self::AS_LABELS[$value] ?? $value,
                    'whose' => self::WHOSE_LABELS[$value] ?? $value,
                    default => ucfirst(str_replace('_', ' ', $value)),
                };
            }
        }

        return $refinements;
    }

    /** @param array<string, string> $names */
    private function label(string $verb, string $prefix, array $names): string
    {
        $id = substr($verb, \strlen($prefix));

        if ($prefix === 'replay:') {
            return 'Replay via ' . str_replace(':', ' · ', $id);
        }

        return $names[$id] ?? $verb;
    }

    /** @return array<string, string> id => name */
    private function names(string $file, string $list): array
    {
        $payload = json_decode((string) @file_get_contents($this->knowledgeDir . '/' . $file), true);
        $entries = \is_array($payload) && \is_array($payload[$list] ?? null) ? $payload[$list] : [];

        $names = [];
        foreach ($entries as $entry) {
            if (\is_array($entry) && \is_string($entry['id'] ?? null) && \is_string($entry['name'] ?? null)) {
                $names[$entry['id']] = $entry['name'];
            }
        }

        return $names;
    }
}
