<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **The slots a {@see TemplateMatcher} filled → the fields of a node** (cyberpunk E2/2.1). Each slot is read by its
 * kind — a noun phrase, a quantity, a number, a term between braces, a zone — into the field its role names ; one
 * slot that does not read makes the whole candidate fail, so that a template never yields a node half read.
 */
final class SlotReader
{
    /** The default role of each slot letter: [field, kind]. */
    public const ROLES = [
        'A' => ['actor', 'target'], 'S' => ['subject', 'target'], 'T' => ['target', 'target'],
        'O' => ['object', 'target'], 'X' => ['source', 'target'], 'D' => ['object', 'target'],
        'Q' => ['amount.equalTo', 'quantity'], 'R' => ['right', 'quantity'],
        'N' => ['amount.value', 'int'], 'M' => ['value', 'int'], 'P' => ['power.value', 'int'],
        'C' => ['cost', 'cost'], 'K' => ['keyword', 'keyword'], 'Z' => ['from', 'zones'], 'Y' => ['to', 'zone'],
        'G' => ['comparison', 'comparison'], 'H' => ['property', 'property'], 'W' => ['name', 'name'],
        'L' => ['left', 'quantity'],
    ];

    private readonly QuantityReader $quantities;

    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly NounPhraseReader $phrases,
    ) {
        $this->quantities = new QuantityReader($vocabulary, $phrases);
    }

    /**
     * @param array<string, string>                  $slots
     * @param array<string, array{0: string, 1: string}> $roles overrides of {@see ROLES}
     *
     * @return array<string, mixed>|null
     */
    public function read(array $slots, array $roles = []): ?array
    {
        $fields = [];
        foreach ($slots as $slot => $raw) {
            [$field, $kind] = $roles[$slot] ?? self::ROLES[$slot] ?? [null, null];
            if ($field === null || $kind === null) {
                return null;
            }
            $value = $this->value($kind, $raw);
            if ($value === null) {
                return null;
            }
            if ($kind === 'cost') {
                $field = preg_match('/^[+-]/', $raw) === 1 ? 'costChange.value' : 'amount.value';
            }
            $fields = self::set($fields, $field, $value);
        }

        return $fields;
    }

    private function value(string $kind, string $raw): mixed
    {
        return match ($kind) {
            'target' => $this->phrases->read($raw),
            'quantity' => $this->quantities->read($raw),
            'int', 'cost' => (int) $raw,
            'keyword' => $this->vocabulary->keyword($raw),
            'zones' => $this->zones($raw),
            'zone' => $this->zones($raw)[0] ?? null,
            'comparison' => $this->vocabulary->idFor('comparisons', $raw),
            'property' => $this->vocabulary->idFor('filters:property', $raw),
            'name' => trim($raw) === '' ? null : trim($raw),
            default => null,
        };
    }

    /** @return list<string>|null */
    private function zones(string $raw): ?array
    {
        $raw = preg_replace('/^(?:your|their|its owner\'s) /i', '', trim($raw)) ?? $raw;
        $zones = [];
        foreach (preg_split('/ or /i', $raw) ?: [] as $zone) {
            $id = $this->vocabulary->idFor('zones', $zone);
            if ($id === null) {
                return null;
            }
            $zones[] = $id;
        }

        return $zones === [] ? null : $zones;
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    public static function set(array $fields, string $path, mixed $value): array
    {
        [$head, $tail] = array_pad(explode('.', $path, 2), 2, null);
        if ($tail === null) {
            $fields[$head] = $value;

            return $fields;
        }
        $inner = \is_array($fields[$head] ?? null) ? $fields[$head] : [];
        $fields[$head] = self::set($inner, $tail, $value);

        return $fields;
    }
}
