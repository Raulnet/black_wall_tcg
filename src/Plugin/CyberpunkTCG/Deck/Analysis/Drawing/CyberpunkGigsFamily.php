<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Gigs and Street Cred » — cyberpunk E6/3.2: Street Cred by turn, Conditions on Gigs and Street Cred (two KPI, one
 * block of small multiples, {@see CyberpunkConditionsBlock}), Gig changes.
 */
final readonly class CyberpunkGigsFamily implements CyberpunkAnalysisFamily
{
    private const int FACT_TURN = 3;

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkLineChart $chart = new CyberpunkLineChart(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
        private CyberpunkConditionsBlock $conditions = new CyberpunkConditionsBlock(),
    ) {
    }

    public function id(): string
    {
        return 'gigs';
    }

    public function name(): string
    {
        return 'Gigs and Street Cred';
    }

    public function question(): string
    {
        return 'What do the dice give, and are the cards that read them in hand at the right time?';
    }

    public function kpis(): array
    {
        return ['street_cred_by_turn', 'street_cred_conditions', 'gig_conditions', 'gig_changes'];
    }

    public function blocks(CyberpunkServedAnalysis $served, string $seat): array
    {
        return [$this->streetCred($served), $this->conditions->block($served, $seat), $this->changes($served, $seat)];
    }

    /** @return array<string, mixed> */
    private function streetCred(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('street_cred_by_turn') ?? [];
        $series = [];
        $items = [];
        $rows = [];
        foreach (\is_array($payload['by_order'] ?? null) ? $payload['by_order'] : [] as $order => $node) {
            $keys = ['by_order', (string) $order];
            $turns = $this->parts->turns($served, 'street_cred_by_turn', $keys, CyberpunkFigures::NUMBER);
            $dice = implode(' ', array_map('strval', \is_array($node['dice'] ?? null) ? $node['dice'] : []));
            $series[] = $turns['values'];
            $items[] = ['swatch' => \count($items) + 1, 'text' => $order . ' · ' . $dice];
            $rows[] = ['label' => ucfirst((string) $order), 'turns' => $turns, 'kind' => CyberpunkFigures::NUMBER];
        }

        return $this->parts->block(
            $served,
            'Street Cred by turn',
            ['street_cred_by_turn'],
            'How much Street Cred do the Gigs give, turn after turn, with the dice alone?',
            [
                ['kind' => 'split', 'left' => [
                    ['kind' => 'lines', 'chart' => $this->chart->amount(
                        $series,
                        'Expected Street Cred by turn, by order of the dice',
                        10.0,
                        '☆ ',
                    )],
                    ['kind' => 'key', 'items' => $items],
                ], 'right' => [CyberpunkBlockParts::note($this->conditions->flags($payload))]],
                $this->parts->numbers('Order', $rows),
            ],
            true,
        );
    }

    /** @return array<string, mixed> */
    private function changes(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload('gig_changes') ?? [];
        $any = $this->parts->turns($served, 'gig_changes', ['any', 'probability', $seat], CyberpunkFigures::PERCENT);
        $scale = max(1.0, (float) ($payload['any']['copies'] ?? 0));
        $shown = [];
        $zero = [];
        foreach (\is_array($payload['by_genre'] ?? null) ? $payload['by_genre'] : [] as $genre => $node) {
            $bar = $this->bar($served, (string) $genre, \is_array($node) ? $node : [], $scale);
            if ([] === $bar['chips']) {
                $zero[] = $bar;
            } else {
                $shown[] = $bar;
            }
        }

        return $this->parts->block(
            $served,
            'Gig changes',
            ['gig_changes'],
            'Which cards change the value of a Gig, and how?',
            [
            ['kind' => 'facts', 'facts' => [
                $this->parts->fact(
                    'Any change',
                    $this->figures->write($payload['any']['copies'] ?? null),
                    'copies',
                    $this->gauges->of($served, 'gig_changes', ['any', 'copies']),
                ),
                $this->parts->fact(
                    'Seen by T' . self::FACT_TURN,
                    $this->figures->write($any['values'][self::FACT_TURN - 1] ?? null, CyberpunkFigures::PERCENT),
                    null,
                    $any['gauges'][self::FACT_TURN - 1] ?? null,
                ),
            ]],
            ['kind' => 'hbars', 'bars' => $shown, 'more' => [] === $zero ? null
                : ['summary' => sprintf('Show the %d kinds at zero', \count($zero)), 'bars' => $zero]],
        ],
        );
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private function bar(CyberpunkServedAnalysis $served, string $genre, array $node, float $scale): array
    {
        $copies = (float) ($node['copies'] ?? 0);
        $sub = null;
        if (is_numeric($node['amount_total'] ?? null)) {
            $sign = ['decrease' => '−', 'increase' => '+'][$genre] ?? '';
            $sub = (true === ($node['amount_is_maximum'] ?? null) ? 'up to ' : '') . $sign
                . $this->figures->write($node['amount_total']) . ' in total';
        } elseif (0.0 === $copies && [] !== ($node['legends'] ?? [])) {
            $sub = 'on a Legend only';
        }

        return [
            'label' => $this->words->label($genre),
            'sub' => $sub,
            'value' => $this->figures->number($copies),
            'width' => round(min(100.0, $copies / $scale * 100), 1),
            'zero' => 0.0 === $copies,
            'gauge' => $this->gauges->of($served, 'gig_changes', ['by_genre', $genre, 'copies']),
            'chips' => $this->parts->chips($served, $node),
        ];
    }
}
