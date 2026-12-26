<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * `document/study/values/{list}.md`: every curve of one list, at every level, each point with its games, its spread
 * and its margin. No turn is set aside: the sample is beside it.
 */
final class DeckCurvesPage
{
    private const array POSITIONS = ['first' => 'En jouant premier', 'second' => 'En jouant second'];

    private const array HANDS = ['keep' => 'gardée', 'mulligan' => 'changée', '' => 'libre'];

    private const array STARTS = [
        'deck' => 'il joue premier',
        'opponent' => 'il joue second',
        '' => 'premier joueur libre',
    ];

    /** @param array<string, mixed> $reading what `CyberpunkValuesReading` gives */
    public static function of(string $deck, array $reading): string
    {
        $levels = $reading['levels'];
        $parts = [
            sprintf('# Les values de `%s`', $deck),
            '<!-- Généré par `make cyberpunk-values-study-tables` depuis les campagnes en base ; ne pas éditer. -->',
            'Comment lire ces tables : [l\'étude des values](README.md). Une case se lit **moyenne ± marge '
            .'(écart)**, en pourcentage de la référence du tour et de la position ; les deux colonnes « brute » '
            .'sont dans leur unité. **Graines** est le nombre qui fait la marge : parties ÷ parties qu\'une '
            .'même graine peut donner. `—` : pas d\'écart ou pas de marge.',
            '## Tous les matchs', self::table($levels['all']),
        ];
        $parts[] = '## Par position';
        foreach ($levels['byPosition'] as $level) {
            $parts[] = '### '.self::POSITIONS[$level['position']];
            $parts[] = self::table($level);
        }
        $parts[] = '## Par domaine adverse';
        foreach ($levels['byOpponent'] as $level) {
            $parts[] = sprintf('### Contre `%s`', $level['signature']);
            $parts[] = self::table($level);
        }
        $parts[] = '## Par variante';
        foreach ($levels['byVariant'] as $level) {
            $parts[] = '### '.self::variant($level['variant']);
            $parts[] = self::table($level);
        }

        return implode("\n\n", $parts)."\n";
    }

    /** @param array{deckHand: string|null, opponentHand: string|null, first: string|null} $variant */
    private static function variant(array $variant): string
    {
        return sprintf(
            'Main %s, main adverse %s, %s',
            self::HANDS[$variant['deckHand'] ?? ''],
            self::HANDS[$variant['opponentHand'] ?? ''],
            self::STARTS[$variant['first'] ?? ''],
        );
    }

    /** @param array<string, mixed> $level */
    private static function table(array $level): string
    {
        $values = array_column($level['deck']['values'], null, 'value');
        $rival = array_column($level['opponent']['aggregated'], null, 'turn');
        $hand = array_column($level['deck']['ownTurnEnd'], null, 'reading')['handSize']['points'];
        $rows = [];
        foreach ($level['deck']['aggregated'] as $rank => $point) {
            $percents = array_map(
                static fn (array $value): string => Markdown::point($value['points'][$rank]['percent']),
                array_values($values),
            );
            $rows[] = [
                (string) $point['turn'],
                (string) $point['games'],
                Markdown::number($point['games'] / $point['repeats'], 0),
                '**'.Markdown::point($point['percent']).'**',
                ...$percents,
                Markdown::point($values['value_power']['points'][$rank]['raw']),
                Markdown::point($hand[$rank]['raw']),
                Markdown::point($rival[$point['turn']]['percent'] ?? null),
            ];
        }
        $names = array_map(static fn (string $value): string => sprintf('`%s`', $value), array_keys($values));

        return Markdown::table([
            'Tour', 'Parties', 'Graines', 'Agrégée', ...$names,
            'Power brute', 'Main brute', 'Agrégée de l\'adversaire',
        ], $rows, 0);
    }
}
