<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * `document/study/values/tables.md`: the nine lists side by side, and the reference of `value_power` turn by turn.
 *
 * @phpstan-import-type Statistics from Markdown
 */
final readonly class StudyOverview
{
    /** The turns shown here: one game in a hundred reaches them in every campaign. The pages of the lists hold all. */
    public const float SHOWN = 0.01;

    private const array POSITIONS = ['first' => 'Premier', 'second' => 'Second'];

    /** @param non-empty-array<string, StudyCampaign> $campaigns by list */
    public function __construct(private StudyCurves $curves, private array $campaigns)
    {
    }

    public function page(): string
    {
        return implode("\n\n", [
            '# Les values des neuf listes — les tables',
            '<!-- Généré par `make cyberpunk-values-study-tables` depuis les campagnes en base ; ne pas éditer. -->',
            'Ce que disent ces tables, et ce qu\'elles ne disent pas : [l\'étude des values](README.md). Tout '
            .'se lit du deck étudié, à la fin de son propre tour, `baseline` des deux côtés, en pourcentage de '
            .'la référence, **moyenne ± marge**. '.sprintf(
                'Campagnes : %d ; graine de campagne : %d ; parties : %d.',
                \count($this->campaigns),
                StudyCampaigns::SEED,
                array_sum(array_map(static fn (StudyCampaign $of): int => $of->games, $this->campaigns)),
            ),
            'Les colonnes s\'arrêtent au dernier tour qu\'au moins une partie sur cent atteint dans chaque '
            .'campagne, à chaque position. Les tours suivants, les écarts et les autres niveaux sont dans la '
            .'page de chaque liste : '
            .implode(', ', array_map(
                static fn (string $deck): string => sprintf('[`%s`](%s.md)', $deck, $deck),
                $this->curves->decks(),
            )).'.',
            '<a id="agregee"></a>'."\n".'## La value agrégée', $this->aggregated(),
            '<a id="parties"></a>'."\n".'## Les parties encore en jeu',
            'La part des parties qui atteignent la fin de ce tour du deck étudié. '
            .'Les points d\'un tour ne parlent que de celles-là.',
            $this->byPosition(fn (string $deck, string $position): array => array_map(
                static fn (float $part): string => Markdown::number(100 * $part).' %',
                $this->curves->reached($deck, $position),
            )),
            '<a id="nommees"></a>'."\n".'## Les values nommées', $this->named(),
            '<a id="power"></a>'."\n".'## La référence de `value_power`', $this->power(),
            '<a id="regle"></a>'."\n".'## La règle proposée, et ce qu\'elle donnerait',
            (new StudyRuleTables($this->curves))->section(),
            '<a id="empreintes"></a>'."\n".'## Les campagnes et leur empreinte',
            'La première empreinte est celle de la synthèse stockée. La seconde est celle de la même synthèse '
            .'sans ses values et au format `1.0` : égale à celle de la graine '.StudyCampaigns::SEED.' dans '
            .'[les tables de la première étude](../tables.md#empreintes), elle dit que les parties sont les mêmes.',
            $this->fingerprints(),
        ])."\n";
    }

    private function aggregated(): string
    {
        $parts = ['### Les deux positions', $this->rows(fn (string $deck): array => array_map(
            Markdown::mean(...),
            $this->curves->aggregated($deck, 'all'),
        ))];
        $parts[] = $this->byPosition(fn (string $deck, string $position): array => array_map(
            Markdown::mean(...),
            $this->curves->aggregated($deck, $position),
        ));

        return implode("\n\n", $parts);
    }

    private function named(): string
    {
        $parts = ['`value_power` a [sa section](#power).'];
        foreach ($this->curves->aggregatedValues() as $value) {
            if (StudyCurves::POWER !== $value) {
                $parts[] = $this->byPosition(fn (string $deck, string $position): array => array_map(
                    Markdown::mean(...),
                    $this->curves->named($deck, $position, $value),
                ), sprintf('`%s`, ', $value));
            }
        }

        return implode("\n\n", $parts);
    }

    private function power(): string
    {
        $parts = [
            'La référence est la moyenne des neuf notes ; une note est la Power moyenne d\'une liste à ce tour, '
            .'toutes ses parties comprises. **Un point de Power** : ce qu\'il vaut en pourcentage, donc ce '
            .'qu\'une Unit de Power 1 de plus ferait gagner.',
        ];
        foreach (self::POSITIONS as $position => $name) {
            $parts[] = '### '.$name.' : la taille de la référence';
            $parts[] = $this->reference($position);
        }
        $parts[] = 'Les pourcentages que cette référence produit :';
        $parts[] = $this->byPosition(fn (string $deck, string $position): array => array_map(
            Markdown::mean(...),
            $this->curves->named($deck, $position, StudyCurves::POWER),
        ), '`value_power`, ');
        $parts[] = 'Ce que `value_power` déplace dans la courbe agrégée, en points : la moyenne des quatre '
            .'values, moins celle des trois autres.';
        $parts[] = $this->byPosition(function (string $deck, string $position): array {
            $three = $this->curves->classCurves($position, false)[$deck];
            $moved = [];
            foreach ($this->curves->classCurves($position)[$deck] as $turn => $point) {
                $moved[$turn] = Markdown::signed($point['mean'] - $three[$turn]['mean']);
            }

            return $moved;
        }, 'Déplacement, ');

        return implode("\n\n", $parts);
    }

    private function reference(string $position): string
    {
        $rows = [];
        foreach ($this->curves->powerReference($position) as $turn => $reference) {
            $marks = [];
            foreach ($this->curves->decks() as $deck) {
                $raw = $this->curves->named($deck, $position, StudyCurves::POWER, 'raw')[$turn] ?? null;
                if (null !== $raw) {
                    $marks[$deck] = $raw['mean'];
                }
            }
            asort($marks);
            $amount = $reference['amount'];
            $rows[] = [
                (string) $turn,
                (string) $reference['campaigns'],
                Markdown::number($amount, 2),
                [] === $marks ? '—' : Markdown::number(min($marks), 2).' à '.Markdown::number(max($marks), 2),
                0.0 === (float) $amount ? '0 %, par décision' : Markdown::number(100 / $amount).' %',
            ];
        }

        return Markdown::table(['Tour', 'Notes', 'Référence, en Power', 'Les notes', 'Un point de Power'], $rows, 0);
    }

    /**
     * @param \Closure(string, string): array<int, string> $cells the cells of a list at a position, by turn
     */
    private function byPosition(\Closure $cells, string $title = ''): string
    {
        $parts = [];
        foreach (self::POSITIONS as $position => $name) {
            $parts[] = '### '.('' === $title ? $name : $title.strtolower($name));
            $parts[] = $this->rows(static fn (string $deck): array => $cells($deck, $position));
        }

        return implode("\n\n", $parts);
    }

    /** @param \Closure(string): array<int, string> $cells by turn */
    private function rows(\Closure $cells): string
    {
        $turns = $this->curves->turnsReachedBy(self::SHOWN);
        $rows = [];
        foreach ($this->curves->decks() as $deck) {
            $row = $cells($deck);
            $rows[] = ['`'.$deck.'`', ...array_map(static fn (int $turn): string => $row[$turn] ?? '—', $turns)];
        }

        $heads = array_map(static fn (int $of): string => 'Tour '.$of, $turns);

        return Markdown::table(['Deck étudié', ...$heads], $rows);
    }

    private function fingerprints(): string
    {
        return Markdown::table(
            ['Campagne', 'Parties', 'Empreinte SHA-256 de la synthèse', 'Sans ses values, au format `1.0`'],
            array_values(array_map(static fn (StudyCampaign $of): array => [
                '`'.$of->deck.'`',
                (string) $of->games,
                '`'.$of->fingerprint.'`',
                '`'.$of->countsFingerprint.'`',
            ], $this->campaigns)),
        );
    }
}
