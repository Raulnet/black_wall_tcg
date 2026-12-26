<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * What the proposed rule would give on each list, and what three other ways of reading the same curves would. It
 * labels no deck: a name stands beside its numbers, for Raulnet to decide on the rule.
 *
 * @phpstan-import-type Shape from ShapeRule
 */
final readonly class StudyRuleTables
{
    /** The turns read: at least half the games reach them, in every campaign and at both positions. A choice. */
    public const float READ = 0.5;

    /** From where the reference of `value_power` is worth one whole point at both positions. A choice. */
    public const float WHOLE_POINT = 1.0;

    public function __construct(private StudyCurves $curves)
    {
    }

    public function section(): string
    {
        $turns = $this->curves->turnsReachedBy(self::READ);
        if (\count($turns) < 2) {
            return 'Moins de deux tours sont atteints par la moitié des parties : la règle ne se lit pas.';
        }

        return implode("\n\n", [
            sprintf(
                '**Aucune étiquette n\'est posée** : c\'est une proposition, à décider par Raulnet. Les tours '
                .'lus sont %s, ceux qu\'au moins la moitié des parties atteint dans chaque campagne et à chaque '
                .'position ; le **début** est leur première moitié, la **fin** la seconde.',
                implode(', ', $turns),
            ),
            '### La règle proposée : contre la moyenne de la classe',
            'En points de value agrégée au-dessus ou au-dessous de la moyenne des neuf listes, au même tour et '
            .'à la même position. **Changement** : fin moins début. **Niveau** : la moyenne de tous ces tours. '
            .'**Graines** : combien il en faudrait pour qu\'un changement de cette taille sorte de sa '
            .'marge, s\'il est réel.',
            $this->proposed($turns),
            '### La même règle, lue autrement',
            'Le changement, sa marge, et le nom que la règle donnerait. **Seule** : la courbe contre 100 %, '
            .'sans la classe. **Sans les premiers tours** : à partir du premier tour où la référence de '
            .'`value_power` vaut un point entier aux deux positions. **Sans la Power** : la moyenne des trois '
            .'autres values.',
            $this->compared($turns),
        ]);
    }

    /** @param non-empty-list<int> $turns */
    private function proposed(array $turns): string
    {
        $rows = [];
        foreach ($this->curves->decks() as $deck) {
            foreach (StudyCurves::LEVELS as $level => $name) {
                $shape = ShapeRule::read($this->curves->classCurves($level), $deck, $turns, true);
                $rows[] = [
                    '`'.$deck.'`',
                    $name,
                    Markdown::signed($shape['start']),
                    Markdown::signed($shape['end']),
                    self::change($shape),
                    Markdown::signed($shape['level']).' ± '.Markdown::number($shape['levelMargin']),
                    $this->seeds($deck, $shape),
                    $shape['name'],
                ];
            }
        }

        return Markdown::table(
            [
                'Deck étudié', 'Position', 'Début', 'Fin', 'Changement', 'Niveau', 'Graines',
                'Ce que la règle donnerait',
            ],
            $rows,
            2,
        );
    }

    /** @param non-empty-list<int> $turns */
    private function compared(array $turns): string
    {
        $later = $this->withAPowerReference($turns);
        $rows = [];
        foreach ($this->curves->decks() as $deck) {
            foreach (StudyCurves::LEVELS as $level => $name) {
                $curves = $this->curves->classCurves($level);
                $rows[] = ['`'.$deck.'`', $name, ...array_map(
                    static fn (?array $shape): string => null === $shape
                        ? '—'
                        : $shape['name'].' ('.self::change($shape).')',
                    [
                        ShapeRule::read($curves, $deck, $turns, true),
                        ShapeRule::read($curves, $deck, $turns, false),
                        \count($later) < 2 ? null : ShapeRule::read($curves, $deck, $later, true),
                        ShapeRule::read($this->curves->classCurves($level, false), $deck, $turns, true),
                    ],
                )];
            }
        }
        $from = [] === $later ? '' : sprintf(' (dès le tour %d)', $later[0]);

        return Markdown::table(
            ['Deck étudié', 'Position', 'Proposée', 'Seule', 'Sans les premiers tours'.$from, 'Sans la Power'],
            $rows,
            6,
        );
    }

    /**
     * @param list<int> $turns
     *
     * @return list<int>
     */
    private function withAPowerReference(array $turns): array
    {
        $first = $this->curves->powerReference('first');
        $second = $this->curves->powerReference('second');

        return array_values(array_filter(
            $turns,
            static fn (int $turn): bool => min($first[$turn]['amount'], $second[$turn]['amount']) >= self::WHOLE_POINT,
        ));
    }

    /** @param Shape $shape */
    private static function change(array $shape): string
    {
        return Markdown::signed($shape['change']).' ± '.Markdown::number($shape['changeMargin']);
    }

    /** @param Shape $shape */
    private function seeds(string $deck, array $shape): string
    {
        $first = $this->curves->level($deck, 'all')['deck']['aggregated'][0];
        $needed = ShapeRule::seedsNeeded($shape, intdiv($first['games'], $first['repeats']));

        return match (true) {
            null === $needed => 'assez',
            $needed > 100_000 => 'plus de 100 000',
            default => number_format((int) (ceil($needed / 100) * 100), 0, ',', ' '),
        };
    }
}
