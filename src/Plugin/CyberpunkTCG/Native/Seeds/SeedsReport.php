<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;

/**
 * The tracked result of the seeds more, `document/engine/seeds.md` (cyberpunk E12/3.1), written by
 * `cyberpunk:rust:seeds --write`: what was compared, every finding, what the lot exercised and — from the closed lists
 * of the engine, zero included — what it never reaches. Deterministic: no date, no duration.
 */
final readonly class SeedsReport
{
    public const string PATH = 'src/Plugin/CyberpunkTCG/document/engine/seeds.md';

    /**
     * @param list<SeedsTally> $tallies one per behaviour, `baseline` first
     * @param string|null      $seeds   which games a lot other than the tracked one plays, in one sentence
     */
    public function __construct(private array $tallies, private int $corpus, private ?string $seeds = null)
    {
    }

    public function markdown(): string
    {
        return implode("\n", [
            '# Les graines en plus — le PHP et le Rust, partie par partie',
            '',
            'Généré par `make cyberpunk-rust-seeds ARGS=--write` — **ne pas éditer à la main**. Chaque partie est '
                . 'jouée en entier par le moteur PHP, puis par le service Rust depuis les deux listes, la graine et '
                . 'le comportement ; l\'origine, les faits, la fin et l\'empreinte sont comparés à l\'octet. C\'est '
                . 'le deuxième critère de l\'[ADR 0814](../../../../../docs/adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md)'
                . '. Les parties ne sont pas suivies : l\'empreinte du lot les nomme.',
            '',
            '**Les graines** : ' . ($this->seeds ?? 'à la paire `(i, j)` des listes de `Resources/Decks/`, triées '
                . 'par nom, les dix graines '
                . '`81·k + 9·i + j`, `k` de 1 à 10. Elles vont de 81 à 890 ; celles des 81 parties de référence '
                . 'vont de 0 à 80.'),
            '',
            '<a id="resultat"></a>',
            '## Le résultat',
            '',
            ...$this->table('', [
                'Parties' => static fn (SeedsTally $t): string => self::n($t->games),
                'Identiques à l\'octet' => static fn (SeedsTally $t): string => self::n($t->identical),
                ...self::kinds(),
                'Fin' => static fn (SeedsTally $t): string => self::pairs($t->ends),
                'Vainqueur' => static fn (SeedsTally $t): string => self::pairs($t->winners),
                'Rangs d\'une partie' => static fn (SeedsTally $t): string => self::span($t->ranks),
                'Dernier tour' => static fn (SeedsTally $t): string => self::span($t->lastTurns),
                'Rangs du plus long tour' => static fn (SeedsTally $t): string => self::n($t->longestTurn),
                'Empreinte du lot' => static fn (SeedsTally $t): string => '`' . $t->fingerprint() . '`',
            ]),
            '',
            'L\'empreinte du lot est le SHA-256 des empreintes de ses parties, dans l\'ordre.',
            '',
            '<a id="trouvailles"></a>',
            '## Les trouvailles',
            '',
            ...$this->findings(),
            '',
            '<a id="gestes"></a>',
            '## Les gestes joués, par demande',
            '',
            ...$this->gestures(),
            '',
            '<a id="jamais"></a>',
            '## Ce que le lot n\'exerce jamais',
            '',
            'Aucune partie du lot ne prouve rien de ce qui suit.',
            '',
            ...$this->never(),
            '',
            sprintf(
                '- **Cartes** : les listes jouées portent %d des %d cartes du corpus ; un effet de %d d\'entre elles '
                    . 'a été mené à son terme. Les autres cartes ne sont jamais en jeu.',
                \count($this->union('played')),
                $this->corpus,
                \count($this->union('resolved')),
            ),
            '',
        ]);
    }

    /** @return array<string, \Closure(SeedsTally): string> one row per kind of finding */
    private static function kinds(): array
    {
        $rows = [];
        foreach ([SeedsFinding::GAP, SeedsFinding::NOT_SERVED, SeedsFinding::RUST_FAILS, SeedsFinding::PHP_FAILS,
            SeedsFinding::UNFINISHED] as $kind) {
            $rows[mb_ucfirst($kind)] = static fn (SeedsTally $t): string => self::n(\count(array_filter(
                $t->findings,
                static fn (SeedsFinding $finding): bool => $kind === $finding->kind,
            )));
        }

        return $rows;
    }

    /**
     * @param array<string, \Closure(SeedsTally): string> $rows
     *
     * @return list<string>
     */
    private function table(string $corner, array $rows): array
    {
        $lines = [
            sprintf('| %s |', implode(' | ', [
                $corner,
                ...array_map(static fn (SeedsTally $t): string => '`' . $t->behaviour . '`', $this->tallies),
            ])),
            '|---|' . str_repeat('---:|', \count($this->tallies)),
        ];
        foreach ($rows as $label => $cell) {
            $lines[] = sprintf('| %s | %s |', $label, implode(' | ', array_map($cell, $this->tallies)));
        }

        return $lines;
    }

    /** @return list<string> */
    private function findings(): array
    {
        $lines = [];
        foreach ($this->tallies as $tally) {
            foreach ($tally->findings as $finding) {
                $lines[] = sprintf(
                    '| %s | `%s` | `%s` | %d | `%s` | %s | %s |',
                    $finding->kind,
                    $finding->pair[0],
                    $finding->pair[1],
                    $finding->seed,
                    $finding->behaviour,
                    str_replace(['|', "\n"], ['\\|', ' '], $finding->differs),
                    str_replace(['|', "\n"], ['\\|', ' '], $finding->first),
                );
            }
        }

        return [] === $lines ? ['Aucune.'] : [
            '| Genre | Siège 0 | Siège 1 | Graine | Comportement | Ce qui diffère | Premier pas |',
            '|---|---|---|---:|---|---|---|',
            ...$lines,
        ];
    }

    /** @return list<string> */
    private function gestures(): array
    {
        $rows = [];
        foreach (RequestKind::cases() as $request) {
            $rows['**`' . $request->value . '`**'] = static fn (SeedsTally $t): string => '**'
                . self::n($t->count('request', $request->value)) . '**';
            foreach (ActionKind::cases() as $action) {
                if ($request === $action->request()) {
                    $rows['`' . $action->value . '`'] = static fn (SeedsTally $t): string => self::n(
                        $t->count('action', $action->value),
                    );
                }
            }
        }

        return $this->table('Demande, puis ses gestes', $rows);
    }

    /** @return list<string> by family, the lines at zero under every behaviour */
    private function never(): array
    {
        $catalogue = [
            'Gestes' => ['action', array_column(ActionKind::cases(), 'value')],
            'Demandes' => ['request', array_column(RequestKind::cases(), 'value')],
            'Pas imposés' => ['step', [
                ...array_column(SetupStep::cases(), 'value'),
                ...array_column(TurnStep::cases(), 'value'),
                ...array_column(EffectStep::cases(), 'value'),
            ]],
            'Fins de partie' => ['end', array_column(GameEnd::cases(), 'value')],
            'Verbes d\'effet' => ['verb', Handlers::standard()->capabilities()['verb'] ?? []],
        ];
        $lines = [];
        foreach ($catalogue as $label => [$family, $names]) {
            $missing = array_filter($names, fn (string $name): bool => 0 === array_sum(array_map(
                static fn (SeedsTally $t): int => $t->count($family, $name),
                $this->tallies,
            )));
            $lines[] = sprintf(
                '- **%s** : %s, sur %d.',
                $label,
                [] === $missing ? 'aucun ne manque' : '`' . implode('`, `', $missing) . '`',
                \count($names),
            );
        }

        return $lines;
    }

    /** @return array<string, true> */
    private function union(string $cards): array
    {
        return array_merge(...array_map(
            static fn (SeedsTally $t): array => 'played' === $cards ? $t->played : $t->resolved,
            $this->tallies,
        ));
    }

    /** @param array<string, int> $counts */
    private static function pairs(array $counts): string
    {
        ksort($counts);

        return implode(', ', array_map(
            static fn (string $name, int $count): string => $name . ' : ' . self::n($count),
            array_keys($counts),
            $counts,
        ));
    }

    /** @param list<int> $values */
    private static function span(array $values): string
    {
        return [] === $values ? '—' : sprintf(
            '%d à %d, %d en moyenne',
            min($values),
            max($values),
            (int) round(array_sum($values) / \count($values)),
        );
    }

    private static function n(int $number): string
    {
        return number_format($number, 0, ',', ' ');
    }
}
