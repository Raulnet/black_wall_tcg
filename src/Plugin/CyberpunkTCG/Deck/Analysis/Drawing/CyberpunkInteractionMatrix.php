<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;

/**
 * The matrix of a Cyberpunk deck's cards × its interaction keys — cyberpunk E7/2.1 (ADR 0649, ADR 0650, ADR 0652).
 * Pure: it receives what {@see CyberpunkBuildInteractions} serves (`document/deck-analyse/interactions.md#graphe`)
 * and prepares rows, columns and cells; nothing is wired to a screen here.
 *
 * - **Rows**: the served cards, which are the cards an edge touches, in the served order (Legends first, then by
 *   name), each with its copies and preview; then one row per served rule, named by its number (ADR 0652).
 * - **Columns**: the served keys in the served order (by family, then by key), without a family heading (ADR 0649);
 *   a key nothing feeds is marked `unfed`, a key about the opponent `rival`.
 * - **A cell** is null, or the sense alone — `provides`, `demands` or `both`, a sign and a word — with the detail as
 *   served (the origins and forms of the provision, the sides of the demand) for the hover and the accessible label
 *   (ADR 0650). A provision by a printed characteristic only (origin `characteristic` without `text`) is marked
 *   `printed` (ADR 0652).
 *
 * **No count is made here and no key is added**: the copies are the card's served `copies`; a cell has no number,
 * the server serving none (cyberpunk E7/0.1, `#matrice-cp-e7-0-1`).
 */
final readonly class CyberpunkInteractionMatrix
{
    public const string PROVIDES = 'provides';

    public const string DEMANDS = 'demands';

    public const string BOTH = 'both';

    private const array SIGNS = [self::PROVIDES => '+', self::DEMANDS => '−', self::BOTH => '±'];

    private const array SIDES = ['own' => 'for its side', 'self' => 'for itself', 'rival' => 'on the opponent'];

    /**
     * @param array<string, mixed> $served what `CyberpunkBuildInteractions::of()` returns
     *
     * @return array{title: string, columns: list<array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    public function matrix(array $served): array
    {
        $columns = array_values(array_map(
            self::column(...),
            array_filter($served['keys'] ?? [], static fn (mixed $key): bool => \is_array($key) && isset($key['id'])),
        ));
        $edges = self::edges($served['edges'] ?? []);
        $rows = [];
        foreach ([...self::nodes($served['cards'] ?? []), ...self::nodes($served['rules'] ?? [])] as $node) {
            $row = isset($node['rule']) ? self::ruleRow($node) : self::cardRow($node);
            $between = $edges[$row['id']] ?? [];
            $row['cells'] = array_map(
                static fn (array $column): ?array => self::cell($between[$column['id']] ?? [], $row, $column),
                $columns,
            );
            $rows[] = $row;
        }

        return ['title' => 'Cards × keys', 'columns' => $columns, 'rows' => $rows];
    }

    /**
     * @param array<string, mixed> $key a served key node
     *
     * @return array<string, mixed>
     */
    private static function column(array $key): array
    {
        $flag = match (true) {
            true === ($key['rival'] ?? false) => CyberpunkSupplyDemandTable::RIVAL,
            true === ($key['unfed'] ?? false) => CyberpunkSupplyDemandTable::UNFED,
            default => null,
        };

        return [
            'id' => (string) $key['id'],
            'key' => (string) $key['key'],
            'label' => (string) $key['label'],
            'family' => isset($key['family']) ? (string) $key['family'] : null,
            'flag' => $flag,
            'mark' => match ($flag) {
                CyberpunkSupplyDemandTable::RIVAL => 'vs',
                CyberpunkSupplyDemandTable::UNFED => '∅',
                default => null,
            },
            'title' => match ($flag) {
                CyberpunkSupplyDemandTable::RIVAL => "against the opponent — not the deck's to provide",
                CyberpunkSupplyDemandTable::UNFED => '∅ nothing in the deck provides it',
                default => null,
            },
        ];
    }

    /**
     * @param array<string, mixed> $card a served card node
     *
     * @return array<string, mixed>
     */
    private static function cardRow(array $card): array
    {
        $copies = (int) ($card['copies'] ?? 0);

        return [
            'kind' => 'card',
            'id' => (string) $card['id'],
            'name' => (string) $card['name'],
            'text' => $card['name'] . ' ×' . $copies,
            'copies' => $copies,
            'legend' => 'legends' === ($card['section'] ?? null),
            'type' => isset($card['type']) ? (string) $card['type'] : null,
            'printing_id' => $card['printing_id'] ?? null,
            'path' => $card['path'] ?? null,
            'preview' => $card['preview'] ?? null,
        ];
    }

    /**
     * A rule has no copies (cyberpunk E7/0.1, `#porte-deja-cp-e7-0-1`): its row is named by its number.
     *
     * @param array<string, mixed> $rule a served rule node
     *
     * @return array<string, mixed>
     */
    private static function ruleRow(array $rule): array
    {
        return [
            'kind' => 'rule',
            'id' => (string) $rule['id'],
            'name' => 'rule ' . $rule['rule'],
            'text' => 'rule ' . $rule['rule'],
            'rule' => (string) $rule['rule'],
            'label' => (string) ($rule['label'] ?? ''),
            'copies' => null,
            'path' => isset($rule['path']) ? (string) $rule['path'] : null,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $edges  the served edges between this row and this column, by role
     * @param array<string, mixed>                $row
     * @param array<string, mixed>                $column
     *
     * @return array<string, mixed>|null null when the row and the column share no edge
     */
    private static function cell(array $edges, array $row, array $column): ?array
    {
        $provides = $edges[self::PROVIDES] ?? null;
        $demands = $edges[self::DEMANDS] ?? null;
        if (null === $provides && null === $demands) {
            return null;
        }
        $sense = match (true) {
            null === $demands => self::PROVIDES,
            null === $provides => self::DEMANDS,
            default => self::BOTH,
        };
        $origins = self::strings($provides['origins'] ?? []);
        $printed = \in_array('characteristic', $origins, true) && !\in_array('text', $origins, true);
        $detail = implode(' · ', array_filter([
            null === $provides ? null : self::provision($origins, self::strings($provides['forms'] ?? []), $printed),
            null === $demands ? null : self::demand(self::strings($demands['sides'] ?? [])),
        ]));

        return [
            'sense' => $sense,
            'sign' => self::SIGNS[$sense],
            'word' => $sense,
            'printed' => $printed,
            'origins' => $origins,
            'forms' => self::strings($provides['forms'] ?? []),
            'sides' => self::strings($demands['sides'] ?? []),
            'detail' => $detail,
            'label' => $row['text'] . ' · ' . $column['label'] . ': ' . $detail,
        ];
    }

    /**
     * @param list<string> $origins
     * @param list<string> $forms
     */
    private static function provision(array $origins, array $forms, bool $printed): string
    {
        $how = match (true) {
            \in_array('rule', $origins, true) => 'provides by rule',
            $printed => 'provides, printed',
            default => 'provides',
        };

        return [] === $forms ? $how : $how . ': ' . implode(', ', $forms);
    }

    /** @param list<string> $sides */
    private static function demand(array $sides): string
    {
        $words = array_map(static fn (string $side): string => self::SIDES[$side] ?? $side, $sides);

        return [] === $words ? 'demands' : 'demands ' . implode(', ', $words);
    }

    /**
     * The served edges indexed by their row node, their key node and their role: a provision goes from the row to
     * the key, a demand from the key to the row.
     *
     * @param array<mixed> $edges
     *
     * @return array<string, array<string, array<string, array<string, mixed>>>>
     */
    private static function edges(array $edges): array
    {
        $indexed = [];
        foreach ($edges as $edge) {
            if (!\is_array($edge) || !isset($edge['from'], $edge['to'])) {
                continue;
            }
            $role = $edge['role'] ?? null;
            if (self::PROVIDES === $role) {
                $indexed[(string) $edge['from']][(string) $edge['to']][self::PROVIDES] = $edge;
            } elseif (self::DEMANDS === $role) {
                $indexed[(string) $edge['to']][(string) $edge['from']][self::DEMANDS] = $edge;
            }
        }

        return $indexed;
    }

    /**
     * @param array<mixed> $nodes
     *
     * @return list<array<string, mixed>>
     */
    private static function nodes(array $nodes): array
    {
        return array_values(array_filter(
            $nodes,
            static fn (mixed $node): bool => \is_array($node) && isset($node['id']),
        ));
    }

    /**
     * @param array<mixed>|mixed $values
     *
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return \is_array($values) ? array_values(array_map('strval', array_filter($values, 'is_scalar'))) : [];
    }
}
