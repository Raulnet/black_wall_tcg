<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * The artifact of {@see CardConversions} as a page to read, `document/values/cards.md` (cyberpunk E16/2.2): the cards of
 * each default, the values each text moves, and everything left aside. Generated and guarded with the artifact.
 */
final class CardConversionsPage
{
    public const string TRACKED = 'src/Plugin/CyberpunkTCG/document/values/cards.md';

    /** Beside the page, not beside this file. */
    private const string DOSSIER = 'README.md';

    private const array SIDES = [
        'you' => 'du joueur',
        'rival' => 'de l\'adversaire',
        'each' => 'des deux joueurs',
        'any' => 'de l\'un des deux, que le texte ne dit pas',
    ];

    /**
     * @param array<string, mixed> $artifact
     * @param array<string, mixed> $declared `Resources/Values/values.json`
     */
    public static function of(array $artifact, array $declared): string
    {
        return implode("\n", [
            '# Les cartes qui modulent une règle, et les values qu\'elles font bouger',
            '',
            '> **Généré** par `make cyberpunk-values-cards`, jamais édité à la main ; `make cyberpunk-values-cards-check` rougit quand il n\'est',
            '> plus celui du corpus. Ce que chaque table veut dire est dans [le dossier des values]('.self::DOSSIER.'#conversions). Le détail de chaque',
            '> carte est dans [l\'artefact](../../../../../'.CardConversions::TRACKED.').',
            '',
            ...self::counts($artifact['counts']),
            ...self::defaults($artifact['defaults'], array_column($declared['defaults'], 'statement', 'id')),
            ...self::values($artifact['cards'], $declared['values']),
            ...self::leftAside($artifact),
        ])."\n";
    }

    /**
     * @param array<string, int> $counts
     *
     * @return list<string>
     */
    private static function counts(array $counts): array
    {
        return [
            '| Cartes | Rattachées à un défaut | Non rangées | Sans capacité | Instructions sans ligne | Passages non lus |',
            '|---|---|---|---|---|---|',
            '| '.implode(' | ', [
                $counts['cards'], $counts['filed'], $counts['unfiled'], $counts['withoutText'], $counts['unmatched'], $counts['unread'],
            ]).' |',
            '',
        ];
    }

    /**
     * @param list<array{default: string, cards: list<array{card: string, how: list<string>}>}> $defaults
     * @param array<string, string>                                                             $statements
     *
     * @return list<string>
     */
    private static function defaults(array $defaults, array $statements): array
    {
        $lines = ['<a id="defauts"></a>', '## Les défauts', ''];
        foreach ($defaults as $default) {
            $ways = [];
            foreach ($default['cards'] as $card) {
                foreach ($card['how'] as $how) {
                    $ways[$how][] = $card['card'];
                }
            }
            array_push($lines, '### `'.$default['default'].'` — '.\count($default['cards']), '', $statements[$default['default']].'.', '');
            foreach ($ways as $how => $cards) {
                $lines[] = \sprintf('- *%s* (%d) : %s', $how, \count($cards), self::named($cards));
            }
            array_push($lines, ...([] === $ways ? ['**Aucune carte.**', ''] : ['']));
        }

        return $lines;
    }

    /**
     * Only what a text does: every Unit adds its printed Power, and that would name them all.
     *
     * @param list<array<string, mixed>> $cards
     * @param list<array<string, mixed>> $values
     *
     * @return list<string>
     */
    private static function values(array $cards, array $values): array
    {
        $lines = ['<a id="values"></a>', '## Les values que le texte d\'une carte fait bouger', ''];
        $moved = [];
        foreach ($cards as $card) {
            foreach ($card['values'] ?? [] as $value) {
                if ([] !== $value['lines']) {
                    $key = ('up' === $value['direction'] ? 'monte celle ' : 'baisse celle ').self::SIDES[$value['who']];
                    $moved[$value['value']][$key][$value['contingent'] ? 'sous condition' : 'sans condition'][] = $card['card'];
                }
            }
        }
        foreach (array_intersect(array_column($values, 'id'), array_keys($moved)) as $value) {
            ksort($moved[$value]);
            array_push($lines, '### `'.$value.'`', '');
            foreach ($moved[$value] as $way => $byCondition) {
                krsort($byCondition);
                foreach ($byCondition as $condition => $slugs) {
                    $lines[] = \sprintf('- *%s, %s* (%d) : %s', $way, $condition, \count($slugs), self::named($slugs));
                }
            }
            $lines[] = '';
        }

        return $lines;
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<string>
     */
    private static function leftAside(array $artifact): array
    {
        $unread = $verbs = [];
        foreach ($artifact['cards'] as $card) {
            foreach ($card['unread'] ?? [] as $line) {
                $unread[] = \sprintf('| `%s` | %d | %s |', $card['card'], $line['line'], $line['text']);
            }
            foreach ($card['unmatched'] ?? [] as $line) {
                $verbs[$line['verb']][] = \sprintf('`%s` (« %s »)', $card['card'], $line['text']);
            }
        }
        ksort($verbs);
        $unmatched = [];
        foreach ($verbs as $verb => $named) {
            $unmatched[] = \sprintf('| `%s` | %d | %s |', $verb, \count($named), implode(', ', $named));
        }

        return [
            '<a id="reste"></a>', '## Le reste', '',
            '**Cartes non rangées** : '.self::named($artifact['unfiled']).'.', '',
            '**Cartes sans capacité** : '.self::named($artifact['withoutText']).'.', '',
            '**Passages que le compilateur ne lit pas :**', '',
            '| Carte | Ligne | Texte |', '|---|---|---|', ...$unread, '',
            '**Instructions qu\'aucune ligne de [`marks.json`](../../Resources/Values/marks.json) ne reconnaît :**', '',
            '| Verbe | Combien | Où |', '|---|---|---|', ...$unmatched,
        ];
    }

    /** @param list<string> $slugs */
    private static function named(array $slugs): string
    {
        return [] === $slugs ? 'aucune' : implode(', ', array_map(static fn (string $slug): string => '`'.$slug.'`', $slugs));
    }
}
