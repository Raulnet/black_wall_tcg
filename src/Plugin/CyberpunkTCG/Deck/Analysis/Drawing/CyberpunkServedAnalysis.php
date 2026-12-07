<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysisView;

/**
 * What {@see CyberpunkBuildAnalysisView} serves, read for the drawing — cyberpunk E6/3.2. A reader and nothing more:
 * a payload by its KPI, a position by the keys that lead to its value, a card of the deck by its source id. Nothing
 * is computed here; a value the view does not serve answers `null`.
 */
final readonly class CyberpunkServedAnalysis
{
    /** @var array<string, array<mixed>> */
    private array $payloads;

    /** @var array<string, array<string, mixed>> the positions by KPI and joined keys */
    private array $positions;

    /**
     * @param array<string, mixed> $served what `CyberpunkBuildAnalysisView::view()` returns
     */
    public function __construct(private array $served)
    {
        $payloads = [];
        $positions = [];
        foreach (self::listOf($served['kpis'] ?? []) as $kpi) {
            $id = (string) ($kpi['id'] ?? '');
            $payloads[$id] = \is_array($kpi['payload'] ?? null) ? $kpi['payload'] : [];
            foreach (self::listOf($kpi['positions'] ?? []) as $position) {
                $keys = array_map('strval', (array) ($position['keys'] ?? []));
                $positions[$id . "\x1f" . implode("\x1f", $keys)] = $position;
            }
        }
        $this->payloads = $payloads;
        $this->positions = $positions;
    }

    /** @return array<mixed>|null */
    public function payload(string $kpi): ?array
    {
        return $this->payloads[$kpi] ?? null;
    }

    /**
     * The position the view served for a value, or null when the baseline does not situate it.
     *
     * @param list<string|int> $keys
     *
     * @return array<string, mixed>|null
     */
    public function position(string $kpi, array $keys): ?array
    {
        return $this->positions[$kpi . "\x1f" . implode("\x1f", array_map('strval', $keys))] ?? null;
    }

    /** @return array{name: string, path: string|null, preview: string|null}|null */
    public function card(string $sourceId): ?array
    {
        $card = $this->served['cards'][$sourceId] ?? null;
        if (!\is_array($card)) {
            return null;
        }

        return [
            'name' => (string) ($card['name'] ?? ''),
            'path' => \is_string($card['path'] ?? null) ? $card['path'] : null,
            'preview' => \is_string($card['preview'] ?? null) ? $card['preview'] : null,
        ];
    }

    /** @return list<string> the seats the analysis publishes, in its order */
    public function seats(): array
    {
        $seats = $this->served['parameters']['seats'] ?? [];

        return \is_array($seats) ? array_values(array_map('strval', $seats)) : [];
    }

    /** @return array<string, mixed> */
    public function parameters(): array
    {
        $parameters = $this->served['parameters'] ?? [];

        return \is_array($parameters) ? $parameters : [];
    }

    /** @return array<string, mixed> the freshness of the stored analysis (`analysis`) */
    public function meta(): array
    {
        $meta = $this->served['analysis'] ?? [];

        return \is_array($meta) ? $meta : [];
    }

    /** @return array<string, mixed>|null the baseline's meta, null when no baseline is tracked */
    public function baseline(): ?array
    {
        $baseline = $this->served['baseline'] ?? null;

        return \is_array($baseline) ? $baseline : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function listOf(mixed $value): array
    {
        return \is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }
}
