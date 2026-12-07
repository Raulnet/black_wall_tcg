<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Effects » — cyberpunk E6/3.2: Effect groups, Verbs, Keywords, Compiled text status. The groups and the keywords
 * are bars ordered by their served copies; the verbs are counts; what is at zero is folded (ADR 0590), except a
 * group, whose zero is drawn as the design draws it.
 */
final readonly class CyberpunkEffectsFamily implements CyberpunkAnalysisFamily
{
    /** The statuses of `ast_status`, in their order of display. */
    private const array STATUSES = ['complete', 'partial', 'unparsed', 'empty'];

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
    ) {
    }

    public function id(): string
    {
        return 'effects';
    }

    public function name(): string
    {
        return 'Effects';
    }

    public function question(): string
    {
        return 'What do the card texts do? Groups of effects, verbs and keywords, from the compiled text of the cards.';
    }

    public function kpis(): array
    {
        return ['effect_groups', 'verbs', 'keywords', 'ast_status'];
    }

    public function blocks(CyberpunkServedAnalysis $served, string $seat): array
    {
        return [$this->groups($served), $this->verbs($served), $this->keywords($served), $this->status($served)];
    }

    /** @return array<string, mixed> */
    private function groups(CyberpunkServedAnalysis $served): array
    {
        $groups = self::sorted($served->payload('effect_groups')['by_group'] ?? []);
        $scale = max([1.0, ...array_map(static fn (array $g): float => (float) ($g['copies'] ?? 0), $groups)]);
        $bars = [];
        foreach ($groups as $id => $node) {
            $copies = (float) ($node['copies'] ?? 0);
            $bars[] = [
                'label' => (string) ($node['label'] ?? $id), 'sub' => null, 'value' => $this->figures->number($copies),
                'width' => round($copies / $scale * 100, 1), 'zero' => 0.0 === $copies,
                'gauge' => $this->gauges->of($served, 'effect_groups', ['by_group', (string) $id, 'copies']),
                'chips' => $this->parts->chips($served, $node),
            ];
        }

        return $this->parts->block(
            $served,
            'Effect groups',
            ['effect_groups'],
            'What does the deck do, counted in copies — and how does that compare?',
            [
                ['kind' => 'hbars', 'bars' => $bars, 'more' => null, 'fold' => true],
            ],
            true,
        );
    }

    /** @return array<string, mixed> */
    private function verbs(CyberpunkServedAnalysis $served): array
    {
        $counts = [];
        $zero = [];
        foreach (self::sorted($served->payload('verbs')['by_verb'] ?? []) as $id => $node) {
            $copies = (int) ($node['copies'] ?? 0);
            $legends = array_map(
                static fn (mixed $l): string => \is_array($l) ? (string) ($l['name'] ?? '') : '',
                \is_array($node['legends'] ?? null) ? $node['legends'] : [],
            );
            if (0 === $copies && [] === $legends) {
                $zero[] = (string) ($node['label'] ?? $id);
                continue;
            }
            $counts[] = [
                'label' => (string) ($node['label'] ?? $id), 'value' => (string) $copies,
                'legend' => 0 === $copies,
                'title' => 0 === $copies ? 'On a Legend only: ' . implode(', ', $legends) : null,
                'gauge' => $this->gauges->of($served, 'verbs', ['by_verb', (string) $id, 'copies']),
            ];
        }

        return $this->parts->block($served, 'Verbs', ['verbs'], 'Which verbs of the rules do the card texts use?', [
            ['kind' => 'counts', 'counts' => $counts, 'more' => [] === $zero ? null
                : ['summary' => sprintf('Show the %d verbs at zero', \count($zero)), 'text' => implode(', ', $zero)]],
        ]);
    }

    /** @return array<string, mixed> */
    private function keywords(CyberpunkServedAnalysis $served): array
    {
        $rows = [];
        $zero = [];
        $table = $served->payload('keywords')['by_keyword'] ?? [];
        foreach (\is_array($table) ? $table : [] as $id => $node) {
            $label = (string) ($node['label'] ?? $id);
            $before = \count($rows);
            foreach (['carried', 'named'] as $way) {
                $side = \is_array($node[$way] ?? null) ? $node[$way] : [];
                $copies = (float) ($side['copies'] ?? 0);
                $legends = \count(\is_array($side['legends'] ?? null) ? $side['legends'] : []);
                if ($copies > 0 || $legends > 0) {
                    $rows[] = ['label' => $label, 'way' => $way, 'copies' => $copies, 'legends' => $legends,
                        'gauge' => $this->gauges->of($served, 'keywords', ['by_keyword', (string) $id, $way, 'copies']),
                        'chips' => $this->parts->chips($served, $side)];
                }
            }
            if (\count($rows) === $before) {
                $zero[] = $label;
            }
        }
        usort($rows, static fn (array $a, array $b): int => $b['copies'] <=> $a['copies']);
        $scale = max([1.0, ...array_column($rows, 'copies')]);

        return $this->parts->block(
            $served,
            'Keywords',
            ['keywords'],
            'Which keywords are carried by a card, or only named by its text?',
            [
            ['kind' => 'hbars', 'bars' => array_map(fn (array $r): array => $this->keywordBar($r, $scale), $rows),
                'more' => null, 'fold' => true],
            ['kind' => 'counts', 'counts' => [], 'more' => [] === $zero ? null : [
                'summary' => sprintf('Show the %d keywords at zero', \count($zero)),
                'text' => implode(', ', $zero),
            ]],
        ],
        );
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function keywordBar(array $row, float $scale): array
    {
        $copies = (float) $row['copies'];
        $sub = $row['way'];
        if (0.0 === $copies) {
            $sub .= ' · on ' . $row['legends'] . (1 === $row['legends'] ? ' Legend' : ' Legends');
        }

        return [
            'label' => $row['label'],
            'keyword' => true,
            'sub' => $sub,
            'value' => $this->figures->number($copies),
            'width' => round($copies / $scale * 100, 1),
            'zero' => 0.0 === $copies,
            'gauge' => $row['gauge'],
            'chips' => $row['chips'],
        ];
    }

    /** @return array<string, mixed> */
    private function status(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('ast_status') ?? [];
        $rows = [];
        foreach (['main' => 'Main deck', 'legends' => 'Legends'] as $section => $name) {
            $counts = \is_array($payload[$section] ?? null) ? $payload[$section] : [];
            $total = array_sum(array_map('intval', $counts));
            foreach (self::STATUSES as $status) {
                $n = (int) ($counts[$status] ?? 0);
                if ($n > 0 || ('complete' === $status && 0 === $total)) {
                    $rows[] = [
                        'label' => $name . ' — ' . $status,
                        'value' => $n . ' / ' . $total,
                        'warn' => 'complete' !== $status,
                        'gauge' => $this->gauges->of($served, 'ast_status', [$section, $status]),
                    ];
                }
            }
        }
        $parts = [['kind' => 'health', 'rows' => $rows]];
        $missing = \is_array($payload['not_complete'] ?? null) ? $payload['not_complete'] : [];
        if ([] !== $missing) {
            $parts[] = ['kind' => 'chips', 'label' => 'Not read completely',
                'chips' => $this->parts->chips($served, ['cards' => $missing])];
        }

        return $this->parts->block(
            $served,
            'Compiled text status',
            ['ast_status'],
            'Is every card text read completely? The three blocks above only count what is compiled.',
            $parts,
        );
    }

    /**
     * The entries of a table by their served copies, highest first; equal copies keep their served order.
     *
     * @return array<string, array<mixed>>
     */
    private static function sorted(mixed $table): array
    {
        $table = \is_array($table) ? array_filter($table, 'is_array') : [];
        $order = array_flip(array_keys($table));
        $copies = static fn (int|string $key): float => (float) ($table[$key]['copies'] ?? 0);
        uksort($table, static fn (int|string $a, int|string $b): int => [$copies($b), $order[$a]]
            <=> [$copies($a), $order[$b]]);

        return $table;
    }
}
