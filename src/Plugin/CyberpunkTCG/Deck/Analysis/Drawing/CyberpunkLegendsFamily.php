<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Legends and RAM » — cyberpunk E6/3.2: Legend profile, RAM profile. The Legend's image is not served by the
 * analysis (only by the interaction graph), so a Legend is drawn by its name, linked to its page.
 */
final readonly class CyberpunkLegendsFamily implements CyberpunkAnalysisFamily
{
    private const string P = CyberpunkFigures::PERCENT;

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
    ) {
    }

    public function id(): string
    {
        return 'legends';
    }

    public function name(): string
    {
        return 'Legends and RAM';
    }

    public function question(): string
    {
        return 'What do the Legends allow? Their profile, and the RAM each colour gives to the main deck.';
    }

    public function kpis(): array
    {
        return ['legend_profile', 'ram_profile'];
    }

    public function blocks(CyberpunkServedAnalysis $served, string $seat): array
    {
        return [$this->legends($served), $this->ram($served)];
    }

    /** @return array<string, mixed> */
    private function legends(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('legend_profile') ?? [];
        $legends = $this->profiles($served, $payload);
        $facts = [$this->parts->fact(
            'Can join the field',
            $this->figures->write($payload['can_join_field'] ?? null),
            '/ ' . \count($legends),
            $this->gauges->of($served, 'legend_profile', ['can_join_field']),
        )];
        $faceUp = \is_array($payload['face_up_after_calls'] ?? null) ? $payload['face_up_after_calls'] : [];
        foreach ($faceUp as $called => $p) {
            $calls = (string) $called;
            $n = str_replace('calls:', '', $calls);
            $facts[] = $this->parts->fact(
                'Face up after ' . $n . ('1' === $n ? ' call' : ' calls'),
                $this->figures->write($p, CyberpunkFigures::PERCENT),
                null,
                $this->gauges->of($served, 'legend_profile', ['face_up_after_calls', $calls], self::P),
            );
        }

        return $this->parts->block(
            $served,
            'Legend profile',
            ['legend_profile'],
            'What do the Legends bring — colour, RAM, keywords — and can one join the field?',
            [
                ['kind' => 'legends', 'legends' => $legends],
                ['kind' => 'facts', 'facts' => $facts],
            ],
            true,
        );
    }

    /**
     * @param array<mixed> $payload
     *
     * @return list<array<string, mixed>>
     */
    private function profiles(CyberpunkServedAnalysis $served, array $payload): array
    {
        $labels = $served->payload('keywords')['by_keyword'] ?? [];
        $legends = [];
        foreach (\is_array($payload['legends'] ?? null) ? $payload['legends'] : [] as $legend) {
            $card = $served->card((string) ($legend['card_id'] ?? ''));
            $legends[] = [
                'name' => (string) ($legend['name'] ?? ''),
                'path' => $card['path'] ?? null,
                'preview' => $card['preview'] ?? null,
                'colour' => (string) ($legend['color'] ?? ''),
                'ram' => $this->figures->write($legend['ram'] ?? null),
                'cost' => $this->figures->write($legend['cost'] ?? null),
                'sellTag' => true === ($legend['sell_tag'] ?? null),
                'joins' => true === ($legend['can_join_field'] ?? null),
                'keywords' => array_map(
                    static fn (mixed $k): string => (string) (\is_array($labels) ? ($labels[$k]['label'] ?? $k) : $k),
                    \is_array($legend['keywords'] ?? null) ? $legend['keywords'] : [],
                ),
            ];
        }

        return $legends;
    }

    /** @return array<string, mixed> */
    private function ram(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('ram_profile') ?? [];
        $rows = [];
        foreach (\is_array($payload['colors'] ?? null) ? $payload['colors'] : [] as $colour => $node) {
            $limit = (int) ($node['limit'] ?? 0);
            $used = is_numeric($node['max_used'] ?? null) ? (int) $node['max_used'] : null;
            $rows[] = [
                'colour' => (string) $colour,
                'cells' => array_map(
                    static fn (int $i): bool => null !== $used && $i < $used,
                    $limit > 0 ? range(0, $limit - 1) : [],
                ),
                'text' => null === $used
                    ? 'limit ' . $limit
                    : sprintf('%d / %d · margin %s', $used, $limit, $this->figures->write($node['margin'] ?? null)),
                'gauges' => $this->ramGauges($served, (string) $colour),
            ];
        }

        return $this->parts->block(
            $served,
            'RAM profile',
            ['ram_profile'],
            'How much RAM does each colour allow, and how much of it does the main deck use?',
            [
                ['kind' => 'ram', 'rows' => $rows],
                ['kind' => 'facts', 'facts' => [$this->parts->fact(
                    'Cards without RAM',
                    $this->figures->write($payload['no_ram'] ?? null),
                    null,
                    $this->gauges->of($served, 'ram_profile', ['no_ram']),
                )]],
            ],
            true,
        );
    }

    /**
     * The gauges of a colour's three figures, each named; a figure the deck does not have (no card of the colour) has
     * none.
     *
     * @return list<array{label: string, gauge: array<string, mixed>}>
     */
    private function ramGauges(CyberpunkServedAnalysis $served, string $colour): array
    {
        $gauges = [];
        foreach (['limit' => 'limit', 'max_used' => 'highest used', 'margin' => 'margin'] as $field => $label) {
            $gauge = $this->gauges->of($served, 'ram_profile', ['colors', $colour, $field]);
            if (null !== $gauge) {
                $gauges[] = ['label' => $label, 'gauge' => $gauge];
            }
        }

        return $gauges;
    }
}
