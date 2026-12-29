<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * `document/study/search/{list}.md`: what the search chooses with this list beside what `baseline` chooses, its optional
 * effects, and the combos it plays, each count with its sample.
 *
 * @phpstan-import-type Estimate from StudyCampaign
 * @phpstan-import-type Choice from StudyCampaign
 */
final readonly class StudyListPage
{
    /** How many combos a searching scenario brings per opponent and position, by total value. No row is a judgement. */
    private const int COMBOS = 3;

    /** Beside the page, not beside this file. */
    private const string READING = 'README.md'.'#choix';

    /**
     * @param list<string> $signatures the opponents of the study
     * @param array<string, StudyCampaign> $campaigns the campaigns of this list, by scenario
     */
    public function __construct(private string $deck, private array $signatures, private array $campaigns)
    {
    }

    public function page(): string
    {
        $parts = [
            sprintf('# `%s` — ce que la recherche choisit', $this->deck),
            '<!-- Généré par `make cyberpunk-search-study-tables` depuis les campagnes en base ; ne pas éditer. -->',
            'Comment le lire : [l\'étude]('.self::READING.'). Les taux de victoire : [les tables](tables.md). '.$this->played(),
        ];
        if ([] === $this->campaigns) {
            return implode("\n\n", $parts)."\n";
        }

        return implode("\n\n", [
            ...$parts,
            '<a id="genres"></a>'."\n".'## Par genre d\'action', $this->choices(false),
            '<a id="cartes"></a>'."\n".'## Par genre et par carte', $this->choices(true),
            '<a id="facultatifs"></a>'."\n".'## Les effets optionnels', $this->optional(),
            '<a id="combos"></a>'."\n".'## Les chaînes', $this->combos(),
        ])."\n";
    }

    private function played(): string
    {
        return 'Parties jouées : '.implode(' ; ', array_map(fn (StudyScenario $of): string => sprintf(
            '%s, %s',
            $of->label(),
            isset($this->campaigns[$of->value])
                ? Markdown::number($this->campaigns[$of->value]->games, 0)
                : 'aucune',
        ), StudyScenario::cases())).'.';
    }

    /** One row per kind, or per kind and card: taken out of offered in each scenario, then what its searches estimated. */
    private function choices(bool $byCard): string
    {
        $searching = array_filter(StudyScenario::cases(), static fn (StudyScenario $of): bool => $of->searches());
        $rows = [];
        foreach ($this->keys($byCard) as [$kind, $card]) {
            $row = ['`'.$kind.'`', ...($byCard ? ['`'.$card.'`'] : [])];
            foreach (StudyScenario::cases() as $scenario) {
                $row[] = $this->taken($scenario, $kind, $card);
            }
            foreach ($searching as $scenario) {
                $choice = $this->campaigns[$scenario->value]->choices[$kind][$card] ?? null;
                $row[] = self::estimates($choice['taken'] ?? null, $choice['rejected'] ?? null);
            }
            $rows[] = $row;
        }
        if ([] === $rows) {
            return 'Aucune ligne.';
        }

        return Markdown::table([
            'Genre',
            ...($byCard ? ['Carte'] : []),
            ...array_map(static fn (StudyScenario $of): string => $of->label().' : pris / offert', StudyScenario::cases()),
            ...array_map(static fn (StudyScenario $of): string => $of->label().' : estimations', $searching),
        ], $rows, $byCard ? 2 : 1);
    }

    /** @return list<array{string, string}> every kind, or kind and card, one scenario at least was offered */
    private function keys(bool $byCard): array
    {
        $keys = [];
        foreach ($this->campaigns as $campaign) {
            foreach ($campaign->choices as $kind => $cards) {
                foreach (array_keys($cards) as $card) {
                    if ($byCard === ('' !== $card)) {
                        $keys[$kind."\0".$card] = [$kind, $card];
                    }
                }
            }
        }
        ksort($keys);

        return array_values($keys);
    }

    private function taken(StudyScenario $scenario, string $kind, string $card): string
    {
        $campaign = $this->campaigns[$scenario->value] ?? null;
        if (null === $campaign) {
            return '—';
        }
        $choice = $campaign->choices[$kind][$card] ?? null;

        return null === $choice || 0 === $choice['offered'] ? 'jamais offert' : sprintf(
            '%s %% (%d / %d)',
            Markdown::number(100 * $choice['chosen'] / $choice['offered']),
            $choice['chosen'],
            $choice['offered'],
        );
    }

    /**
     * « taken / best rejected (decisions) », a rejected action counted in fewer decisions saying its own.
     *
     * @param Estimate|null $taken
     * @param Estimate|null $rejected
     */
    private static function estimates(?array $taken, ?array $rejected): string
    {
        if (null === $taken || null === $rejected || 0 === $taken['decisions']) {
            return '—';
        }

        return sprintf(
            '%s / %s (%d%s)',
            self::mean($taken),
            self::mean($rejected),
            $taken['decisions'],
            $taken['decisions'] === $rejected['decisions'] ? '' : ', '.$rejected['decisions'],
        );
    }

    /** @param Estimate $of its estimates are in ten-thousandths */
    private static function mean(array $of): string
    {
        return 0 === $of['decisions'] ? '—' : Markdown::number($of['estimates'] / $of['decisions'] / 100).' %';
    }

    private function optional(): string
    {
        $rows = [];
        foreach (StudyScenario::cases() as $scenario) {
            foreach ($this->campaigns[$scenario->value]->optional ?? [] as $card => $answers) {
                $rows[] = [
                    '`'.$card.'`',
                    $scenario->label(),
                    self::estimates(...$answers['applied']),
                    self::estimates(...$answers['declined']),
                ];
            }
        }
        sort($rows);

        return [] === $rows
            ? 'Aucun effet optionnel cherché.'
            : Markdown::table(['Carte', 'Scénario', 'Appliqué : estimations', 'Refusé : estimations'], $rows, 2);
    }

    private function combos(): string
    {
        $rows = [];
        foreach ($this->signatures as $signature) {
            foreach (StudyCampaign::POSITIONS as $position => $name) {
                foreach ($this->kept($signature, $position) as $combo => $definition) {
                    $rows[] = ['`'.$signature.'`', $name, $combo, ...array_map(
                        fn (StudyScenario $of): string => $this->combo($of, $signature, $position, $combo, $definition),
                        StudyScenario::cases(),
                    )];
                }
            }
        }

        return [] === $rows ? 'Aucune chaîne écrite.' : Markdown::table([
            'Adversaire', 'Position', 'Chaîne',
            ...array_map(static fn (StudyScenario $of): string => $of->label(), StudyScenario::cases()),
        ], $rows, 3);
    }

    /**
     * The first combos of each scenario where this list searches, by total value then by name.
     *
     * @return array<string, ComboDefinition> what each one is
     */
    private function kept(string $signature, string $position): array
    {
        $kept = [];
        foreach (StudyScenario::cases() as $scenario) {
            $campaign = $this->campaigns[$scenario->value] ?? null;
            $combos = $campaign->combos[$signature][$position] ?? [];
            if (null !== $campaign && $scenario->searches()) {
                uksort($combos, static fn (string $one, string $other): int => $combos[$other]['value']
                    <=> $combos[$one]['value'] ?: strcmp($one, $other));
                $first = array_keys(\array_slice($combos, 0, self::COMBOS));
                $kept += array_fill_keys($first, $campaign->definition);
            }
        }

        return $kept;
    }

    /**
     * « games / games of the position · mean value »; a combo the synthesis does not hold may have been cut by its limit, and
     * one of the other definition was not counted at all.
     */
    private function combo(
        StudyScenario $scenario,
        string $signature,
        string $position,
        string $combo,
        ComboDefinition $definition,
    ): string {
        $campaign = $this->campaigns[$scenario->value] ?? null;
        $games = $campaign->rates[$signature][$position]['games'] ?? 0;
        if (null === $campaign || 0 === $games) {
            return '—';
        }
        if ($definition !== $campaign->definition) {
            return 'non comptée';
        }
        $read = $campaign->combos[$signature][$position][$combo] ?? null;
        if (null === $read) {
            $length = substr_count($combo, ' → ') + 1;

            return 0 === ($campaign->cut[$signature][$position][$length] ?? 0) ? '0 / '.$games : 'non écrite';
        }

        return sprintf('%d / %d · %s', $read['games'], $games, Markdown::signed($read['value'] / $read['games']));
    }
}
