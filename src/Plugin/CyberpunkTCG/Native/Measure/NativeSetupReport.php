<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The setup's section of the tracked report, `document/engine/measure.md`, written from what the native engine played
 * (cyberpunk E12/4.5) — word for word the one [`SetupReport`](../../Game/Measure/SetupReport.php) writes from the PHP
 * engine, its links included: they lead to `Game/Measure/` until E12/5.3 removes it.
 *
 * <a id="le-rapport"></a>
 * It holds only what the engine decides, never a duration: two runs of the same engine write the same bytes, so the
 * `--check` of the command fails on any change of what a setup does or weighs. The durations are printed by the
 * command, beside it.
 */
final readonly class NativeSetupReport
{
    public const string PATH = 'document/engine/measure.md';

    private const array MEASURES = [
        'steps' => 'pas imposés',
        'throws' => 'lancers des deux d20',
        'requests' => 'demandes servies',
        'facts' => 'faits',
        'draws' => 'tirages',
        'states' => 'états écrits (snapshots)',
        'originBytes' => 'état d\'origine (octets)',
        'arrivalBytes' => 'état d\'arrivée (octets)',
        'factsBytes' => 'suite des faits (octets)',
        'statesBytes' => 'tous les états (octets)',
    ];

    /**
     * @param list<string>    $lists
     * @param list<NativeSetupRun>  $baseline
     * @param list<NativeSetupRun>  $plans
     */
    public function __construct(
        private array $lists,
        private array $baseline,
        private array $plans,
    ) {
    }

    /** @return list<NativeSetupRun> the runs that did not replay to the byte */
    public function failures(): array
    {
        return array_values(array_filter(
            [...$this->baseline, ...$this->plans],
            static fn (NativeSetupRun $run): bool => null !== $run->failure,
        ));
    }

    public function markdown(): string
    {
        $count = count($this->lists);
        $lines = [
            '# La mise en place mesurée — palier A',
            '',
            'Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : '
                . '`make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque '
                . 'colonne compte : [`SetupRun`](../../Game/Measure/SetupRun.php#les-mesures) ; les paires et leurs '
                . 'graines : [`SetupCampaign`](../../Game/Measure/SetupCampaign.php#la-campagne) ; le rejeu à '
                . 'l\'octet : [`SetupMeasure`](../../Game/Measure/SetupMeasure.php#le-rejeu) ; les plans : '
                . '[`SetupPlan`](../../Game/Measure/SetupPlan.php#deux-sortes).',
            '',
            sprintf(
                'Listes (%d) : %s. Paires ordonnées : %d, une liste contre elle-même comprise ; graine de la paire '
                    . '`(i, j)` : `%d·i + j`. Tailles en octets de `json_encode()`.',
                $count,
                implode(', ', array_map(static fn (string $list): string => '`' . $list . '`', $this->lists)),
                $count * $count,
                $count,
            ),
            '',
            '<a id="baseline"></a>',
            '## `baseline` contre `baseline`',
            '',
            ...$this->summary($this->baseline),
            '',
            '<a id="plans"></a>',
            '## Les huit plans écrits',
            '',
            'Les réponses écrites d\'avance, pour traverser le mulligan et le second joueur que `baseline` '
                . 'n\'atteint jamais : premier ou second, puis le mulligan du premier joueur, puis celui du second.',
            '',
            ...$this->summary($this->plans),
            '',
            ...$this->byPlan(),
            '',
            '<a id="paires"></a>',
            '## Paire par paire, `baseline`',
            '',
            ...$this->pairs(),
        ];

        return implode("\n", $lines) . "\n";
    }

    /**
     * @param list<NativeSetupRun> $runs
     *
     * @return list<string>
     */
    private function summary(array $runs): array
    {
        $lines = ['| Mesure | Min | Max | Total |', '|---|---:|---:|---:|'];
        foreach (self::MEASURES as $key => $label) {
            $values = array_map(static fn (NativeSetupRun $run): int => (int) $run->toArray()[$key], $runs);
            if ([] === $values) {
                continue;
            }
            $lines[] = sprintf('| %s | %s | %s | %s |', $label, ...array_map(
                self::number(...),
                [min($values), max($values), array_sum($values)],
            ));
        }
        $replayed = count(array_filter($runs, static fn (NativeSetupRun $run): bool => null === $run->failure));

        return [...$lines, '', sprintf(
            '**Rejeu à l\'octet : %d sur %d.** Empreinte : `%s`.',
            $replayed,
            count($runs),
            hash('sha256', implode("\n", array_map(
                static fn (NativeSetupRun $run): string => $run->fingerprint,
                $runs,
            ))),
        )];
    }

    /** @return list<string> */
    private function byPlan(): array
    {
        $lines = [
            '| Plan | Mises en place | Pas | Tirages | Faits | Rejeu à l\'octet |',
            '|---|---:|---|---|---:|---:|',
        ];
        $byPlan = [];
        foreach ($this->plans as $run) {
            $byPlan[$run->plan][] = $run;
        }
        foreach ($byPlan as $plan => $runs) {
            $steps = array_map(static fn (NativeSetupRun $run): int => $run->steps, $runs);
            $draws = array_map(static fn (NativeSetupRun $run): int => $run->draws, $runs);
            $lines[] = sprintf(
                '| `%s` | %d | %d → %d | %d → %d | %d | %d |',
                $plan,
                count($runs),
                min($steps),
                max($steps),
                min($draws),
                max($draws),
                array_sum(array_map(static fn (NativeSetupRun $run): int => $run->facts, $runs)),
                count(array_filter($runs, static fn (NativeSetupRun $run): bool => null === $run->failure)),
            );
        }

        return $lines;
    }

    /** @return list<string> */
    private function pairs(): array
    {
        $lines = [
            '| Siège 0 | Siège 1 | Graine | Pas | Lancers | Demandes | Faits | Tirages | États | Origine | Arrivée '
                . '| Faits (o) | États (o) | Empreinte | Rejeu |',
            '|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|',
        ];
        foreach ($this->baseline as $run) {
            $lines[] = sprintf(
                '| `%s` | `%s` | %d | %d | %d | %d | %d | %d | %d | %s | %s | %s | %s | `%s` | %s |',
                $run->first,
                $run->second,
                $run->seed,
                $run->steps,
                $run->throws,
                $run->requests,
                $run->facts,
                $run->draws,
                $run->states,
                self::number($run->originBytes),
                self::number($run->arrivalBytes),
                self::number($run->factsBytes),
                self::number($run->statesBytes),
                substr($run->fingerprint, 0, 12),
                $run->failure ?? 'oui',
            );
        }

        return $lines;
    }

    private static function number(int $value): string
    {
        return number_format($value, 0, ',', ' ');
    }
}
