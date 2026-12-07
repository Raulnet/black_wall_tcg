<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;

/**
 * The table of what a Cyberpunk deck demands and of what it provides — cyberpunk E6/3.3 (ADR 0637, ADR 0638,
 * ADR 0642), the content of the family « Interactions ». Pure: it receives what {@see CyberpunkBuildInteractions}
 * serves (the deck's interaction graph, `document/deck-analyse/interactions.md#graphe`) and returns one row per key
 * of the graph, in the graph's order.
 *
 * - **No count is made here**: the copies on each side are the key's served `providers.copies` and
 *   `demanders.copies`, the copies of a card its served `copies`; the width of a bar is a geometry, the share of the
 *   largest served count of the table.
 * - **A rule is not copies**: a key fed by a rule names the rule, linked to `/rules`; a key fed by rules alone has no
 *   bar and no number on its providing side.
 * - **A printed characteristic is said as such**: a card that provides a key by its printed type, colour or
 *   classification only (the edge's origin `characteristic`, ADR 0598) is listed apart, under « printed ».
 * - **A key without a provider** says why: `rival`, a demand on the opponent (ADR 0601), or `unfed`, nothing in the
 *   list and no rule. The two lists the graph keeps outside its drawing (`self_contained`, `unread`) are named in the
 *   notes, never counted.
 */
final readonly class CyberpunkSupplyDemandTable
{
    public const string RIVAL = 'rival';

    public const string UNFED = 'unfed';

    /**
     * @param array<string, mixed> $served what `CyberpunkBuildInteractions::of()` returns
     *
     * @return array<string, mixed>
     */
    public function table(array $served): array
    {
        $cards = self::byId($served['cards'] ?? []);
        $rules = self::byId($served['rules'] ?? []);
        $sides = self::sides($served['edges'] ?? []);
        $keys = array_values(array_filter($served['keys'] ?? [], 'is_array'));
        $largest = max([1, ...array_map(
            static fn (array $key): int => max(
                (int) ($key['providers']['copies'] ?? 0),
                (int) ($key['demanders']['copies'] ?? 0),
            ),
            $keys,
        )]);
        $rows = array_map(
            fn (array $key): array => $this->row($key, $sides[(string) $key['id']] ?? [], $cards, $rules, $largest),
            $keys,
        );

        return [
            'title' => 'Keys: what the deck demands, what it provides',
            'key' => 'interactions · ' . self::count(\count($keys), 'key'),
            'question' => 'A card asks for something — a Gig state, a card type, a keyword. Does the deck feed it, '
                . 'in copies?',
            'rows' => $rows,
            'notes' => $this->notes($rows, $served),
        ];
    }

    /**
     * @param array<string, mixed>                                     $key
     * @param array{provides?: list<array{0: string, 1: array<mixed>}>, demands?: list<string>} $sides
     * @param array<string, array<string, mixed>>                      $cards
     * @param array<string, array<string, mixed>>                      $rules
     *
     * @return array<string, mixed>
     */
    private function row(array $key, array $sides, array $cards, array $rules, int $largest): array
    {
        $flag = match (true) {
            true === ($key['rival'] ?? false) => self::RIVAL,
            true === ($key['unfed'] ?? false) => self::UNFED,
            default => null,
        };
        $byText = [];
        $printed = [];
        $feeding = [];
        foreach ($sides['provides'] ?? [] as [$from, $origins]) {
            if (isset($rules[$from])) {
                $feeding[] = self::rule($rules[$from]);
            } elseif (isset($cards[$from]) && \in_array('text', $origins, true)) {
                $byText[] = self::card($cards[$from]);
            } elseif (isset($cards[$from])) {
                $printed[] = self::card($cards[$from]);
            }
        }
        $demanders = array_values(array_filter(array_map(
            static fn (string $to): ?array => isset($cards[$to]) ? self::card($cards[$to]) : null,
            $sides['demands'] ?? [],
        )));

        return [
            'key' => (string) $key['key'],
            'label' => (string) $key['label'],
            'flag' => $flag,
            'provides' => self::side((int) ($key['providers']['copies'] ?? 0), $largest, $byText, $printed, $feeding),
            'demands' => self::side((int) ($key['demanders']['copies'] ?? 0), $largest, $demanders, [], []),
            'none' => match ($flag) {
                self::RIVAL => "against the opponent — not the deck's to provide",
                self::UNFED => '∅ nothing in the deck provides it',
                default => null,
            },
        ];
    }

    /**
     * One side of a row: its served copies and the width of its bar (none for a side without copies), the cards
     * that provide by their text or demand, the cards that provide by a printed characteristic, the rules.
     *
     * @param list<array<string, mixed>> $cards
     * @param list<array<string, mixed>> $printed
     * @param list<array<string, mixed>> $rules
     *
     * @return array<string, mixed>|null null when nothing is on the side
     */
    private static function side(int $copies, int $largest, array $cards, array $printed, array $rules): ?array
    {
        if ([] === $cards && [] === $printed && [] === $rules) {
            return null;
        }
        $title = array_filter([
            implode(', ', array_map(static fn (array $card): string => $card['text'], $cards)),
            [] === $printed ? '' : 'printed: ' . implode(', ', array_map(
                static fn (array $card): string => $card['text'],
                $printed,
            )),
            implode(', ', array_map(static fn (array $rule): string => 'rule ' . $rule['rule'], $rules)),
        ], static fn (string $part): bool => '' !== $part);

        return [
            'copies' => $copies > 0 ? $copies : null,
            'width' => $copies > 0 ? round($copies / $largest * 50, 1) : null,
            'cards' => $cards,
            'printed' => $printed,
            'rules' => $rules,
            'title' => implode(' · ', $title),
        ];
    }

    /**
     * What the graph names without drawing it, and the keys nothing feeds, each with the cards that demand it.
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>       $served
     *
     * @return list<string>
     */
    private function notes(array $rows, array $served): array
    {
        $unfed = array_values(array_filter($rows, static fn (array $row): bool => self::UNFED === $row['flag']));
        $notes = [];
        if ([] !== $unfed) {
            $notes[] = self::count(\count($unfed), 'key') . ' fed by no card of the list and by no rule: '
                . implode('; ', array_map(
                    static fn (array $row): string => $row['label'] . ' (demanded by ' . $row['demands']['title'] . ')',
                    $unfed,
                )) . '.';
        }
        $outside = [
            'self_contained' => 'Read on the card that feeds it, fed by no rule, outside the table: ',
            'unread' => 'Not read by the index, outside the table: ',
        ];
        foreach ($outside as $list => $lead) {
            $entries = array_values(array_filter($served[$list] ?? [], 'is_array'));
            if ([] !== $entries) {
                $notes[] = $lead . implode('; ', array_map(
                    static fn (array $entry): string => ($entry['name'] ?? $entry['card'] ?? '')
                        . ' — « ' . ($entry['printed'] ?? '') . ' »',
                    $entries,
                )) . '.';
            }
        }

        return $notes;
    }

    /**
     * The providers and the demanders of each key, read from the served edges in their order: a provider with its
     * origins (`text`, `characteristic`, `rule`), a demander by its card node id.
     *
     * @param array<mixed> $edges
     *
     * @return array<string, array{provides?: list<array{0: string, 1: array<mixed>}>, demands?: list<string>}>
     */
    private static function sides(array $edges): array
    {
        /** @var array<string, list<array{0: string, 1: array<mixed>}>> $provides */
        $provides = [];
        /** @var array<string, list<string>> $demands */
        $demands = [];
        foreach ($edges as $edge) {
            if (!\is_array($edge)) {
                continue;
            }
            if ('provides' === ($edge['role'] ?? null)) {
                $provides[(string) $edge['to']][] = [(string) $edge['from'], (array) ($edge['origins'] ?? [])];
            } elseif ('demands' === ($edge['role'] ?? null)) {
                $demands[(string) $edge['from']][] = (string) $edge['to'];
            }
        }
        $sides = [];
        foreach (array_unique([...array_keys($provides), ...array_keys($demands)]) as $key) {
            $sides[(string) $key] = ['provides' => $provides[$key] ?? [], 'demands' => $demands[$key] ?? []];
        }

        return $sides;
    }

    /**
     * @param array<string, mixed> $card a served card node
     *
     * @return array<string, mixed>
     */
    private static function card(array $card): array
    {
        $copies = (int) ($card['copies'] ?? 0);

        return [
            'id' => $card['printing_id'] ?? null,
            'name' => (string) $card['name'],
            'copies' => $copies,
            'legend' => 'legends' === ($card['section'] ?? null),
            'path' => $card['path'] ?? null,
            'preview' => $card['preview'] ?? null,
            'text' => $card['name'] . ' ×' . $copies,
        ];
    }

    /**
     * @param array<string, mixed> $rule a served rule node
     *
     * @return array{rule: string, label: string, path: ?string}
     */
    private static function rule(array $rule): array
    {
        return [
            'rule' => (string) $rule['rule'],
            'label' => (string) ($rule['label'] ?? ''),
            'path' => isset($rule['path']) ? (string) $rule['path'] : null,
        ];
    }

    /**
     * @param array<mixed> $nodes
     *
     * @return array<string, array<string, mixed>>
     */
    private static function byId(array $nodes): array
    {
        $byId = [];
        foreach ($nodes as $node) {
            if (\is_array($node) && isset($node['id'])) {
                $byId[(string) $node['id']] = $node;
            }
        }

        return $byId;
    }

    private static function count(int $n, string $word): string
    {
        return $n . ' ' . $word . (1 === $n ? '' : 's');
    }
}
