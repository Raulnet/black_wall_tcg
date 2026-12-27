<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * `document/study/search/tables.md`: the win rates of the three scenarios side by side, each with its sample, and the
 * fingerprints of the campaigns. What was not played is `—`, never a zero.
 *
 * @phpstan-import-type Rate from StudyCampaign
 */
final readonly class StudyOverview
{
    /**
     * @param array<string, list<string>> $signatures the lists of the study, by signature
     * @param array<string, array<string, StudyCampaign>> $campaigns by list, then by scenario
     */
    public function __construct(private StudyPlan $plan, private array $signatures, private array $campaigns)
    {
    }

    public function page(): string
    {
        $parts = [
            '# La recherche contre `baseline` — les tables',
            '<!-- Généré par `make cyberpunk-search-study-tables` depuis les campagnes en base ; ne pas éditer. -->',
            $this->played(),
            'Comment les lire, et ce qu\'elles ne disent pas : [l\'étude](README.md). Tout se lit du deck étudié : dans '
            .'« `baseline` contre `mcts` », c\'est `baseline` qui le joue. Une case est **le taux de victoire (victoires / '
            .'parties)** ; `—` dit qu\'aucune partie n\'a été jouée. Ce que la recherche choisit et les combos qu\'elle joue '
            .'sont dans la page de chaque liste : '
            .implode(', ', array_map(
                static fn (string $deck): string => sprintf('[`%s`](%s.md)', $deck, $deck),
                $this->plan->decks,
            )).'.',
            '<a id="victoires"></a>'."\n".'## Contre tous les adversaires joués',
            $this->rows(['Deck étudié', 'Position'], $this->totals(), 2),
            '<a id="adversaires"></a>'."\n".'## Par adversaire',
            'Un adversaire est une signature, ses listes additionnées : '.$this->lists().'.',
        ];
        foreach ($this->plan->decks as $deck) {
            $parts[] = sprintf('### `%s`', $deck);
            $parts[] = $this->rows(['Adversaire', 'Position'], $this->byOpponent($deck), 2);
        }
        $parts[] = '<a id="empreintes"></a>'."\n".'## Les campagnes et leur empreinte';
        $parts[] = 'L\'empreinte est celle de la synthèse stockée.';
        $parts[] = $this->fingerprints();

        return implode("\n\n", $parts)."\n";
    }

    /** What was played of what the study asks, said first: tables read from a part of it are not the study. */
    private function played(): string
    {
        $count = $games = 0;
        foreach ($this->campaigns as $scenarios) {
            $count += \count($scenarios);
            $games += array_sum(array_map(static fn (StudyCampaign $of): int => $of->games, $scenarios));
        }
        $asked = $this->plan->games();
        $volume = sprintf(
            'Volume : %s par paire de listes et par scénario ; %d tirages par décision ; graine de campagne %d.',
            1 === $this->plan->gamesPerPair ? '1 partie' : $this->plan->gamesPerPair.' parties',
            $this->plan->playouts,
            StudyPlan::SEED,
        );
        $said = sprintf(
            '%s parties jouées sur %s, en %d campagne(s).',
            Markdown::number($games, 0),
            Markdown::number($asked, 0),
            $count,
        );

        return $games === $asked
            ? $said.' '.$volume
            : '> **Étude incomplète : '.$said.'** Tant qu\'elle l\'est, ces tables montrent leur forme et aucun taux '
                .'n\'y est à commenter. '.$volume;
    }

    private function lists(): string
    {
        $said = [];
        foreach ($this->signatures as $signature => $lists) {
            $said[] = sprintf('`%s` est %s', $signature, implode(' et ', array_map(
                static fn (string $list): string => '`'.$list.'`',
                $lists,
            )));
        }

        return implode(', ', $said);
    }

    /** @return list<array{list<string>, array<string, Rate|null>}> */
    private function totals(): array
    {
        $rows = [];
        foreach ($this->plan->decks as $deck) {
            foreach (StudyCampaign::POSITIONS as $position => $name) {
                $rows[] = [['`'.$deck.'`', $name], array_map(
                    static fn (StudyCampaign $of): array => self::sum(array_column($of->rates, $position)),
                    $this->campaigns[$deck] ?? [],
                )];
            }
        }

        return $rows;
    }

    /** @return list<array{list<string>, array<string, Rate|null>}> */
    private function byOpponent(string $deck): array
    {
        $rows = [];
        foreach (array_keys($this->signatures) as $signature) {
            foreach (StudyCampaign::POSITIONS as $position => $name) {
                $rows[] = [['`'.$signature.'`', $name], array_map(
                    static fn (StudyCampaign $of): ?array => $of->rates[$signature][$position] ?? null,
                    $this->campaigns[$deck] ?? [],
                )];
            }
        }

        return $rows;
    }

    /**
     * @param list<string> $head
     * @param list<array{list<string>, array<string, Rate|null>}> $rows the names of a row, then its rate by scenario
     */
    private function rows(array $head, array $rows, int $left): string
    {
        $scenarios = StudyScenario::cases();

        return Markdown::table(
            [...$head, ...array_map(static fn (StudyScenario $of): string => $of->label(), $scenarios)],
            array_map(static fn (array $row): array => [
                ...$row[0],
                ...array_map(static fn (StudyScenario $of): string => self::rate($row[1][$of->value] ?? null), $scenarios),
            ], $rows),
            $left,
        );
    }

    /** @param Rate|null $of */
    private static function rate(?array $of): string
    {
        if (null === $of || 0 === $of['games']) {
            return '—';
        }
        $draws = 0 === $of['draws'] ? '' : sprintf(' ; nulles : %d', $of['draws']);

        return sprintf(
            '%s %% (%d / %d%s)',
            Markdown::number(100 * $of['wins'] / $of['games']),
            $of['wins'],
            $of['games'],
            $draws,
        );
    }

    /**
     * @param list<Rate> $rates
     *
     * @return Rate
     */
    private static function sum(array $rates): array
    {
        return [
            'games' => array_sum(array_column($rates, 'games')),
            'wins' => array_sum(array_column($rates, 'wins')),
            'draws' => array_sum(array_column($rates, 'draws')),
        ];
    }

    private function fingerprints(): string
    {
        $rows = [];
        foreach ($this->plan->decks as $deck) {
            foreach (StudyScenario::cases() as $scenario) {
                $campaign = $this->campaigns[$deck][$scenario->value] ?? null;
                $rows[] = [
                    '`'.$deck.'`',
                    $scenario->label(),
                    null === $campaign ? '—' : '`'.$campaign->fingerprint.'`',
                    null === $campaign ? '—' : Markdown::number($campaign->games, 0),
                ];
            }
        }

        return Markdown::table(['Deck étudié', 'Scénario', 'Empreinte SHA-256', 'Parties'], $rows, 3);
    }
}
