<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * What one native game did, counted from what the engine ANSWERED (cyberpunk E11/4.3): the counts of
 * [`GameRun`](NativeGameRun.php#les-mesures), read where `GameMeasure` reads them — the step taken and
 * what it revealed, the fact accepted, the effects both skipped —, on the results of `advance` and `answer` instead of
 * the objects of the PHP engine. Nothing is played or derived here.
 */
final class NativeGameTally
{
    /** @var array<string, int> */
    public array $steps = [];

    /** @var array<string, int> */
    public array $actions = [];

    /** @var array<string, int> */
    public array $executed = [];

    /** @var array<string, int> */
    public array $touched = [];

    public int $stolen = 0;

    public int $replaced = 0;

    public int $lagged = 0;

    /** @var array<string, array<string, int>> */
    private array $skipped = [];

    /** @param array<string, mixed> $result the `result` of `advance`, its step taken */
    public function step(array $result): void
    {
        $name = (string) $result['step']['step'];
        $revealed = (array) $result['step']['revealed'];
        self::add($this->steps, $name);
        if ('steal' === $name) {
            $this->stolen += \count((array) ($revealed['stolen'] ?? []));
        }
        $gigs = \count((array) ($revealed['gigs'] ?? []));
        if ('resolve_instruction' === $name && $gigs > 0) {
            self::add($this->touched, (string) ($revealed['verb'] ?? ''), $gigs);
            ksort($this->touched);
        }
        if ('finish_effect' === $name) {
            self::add($this->executed, (string) ($revealed['printed'] ?? ''));
            ksort($this->executed);
            $this->replaced += true === ($revealed['replacement']['applied'] ?? null) ? 1 : 0;
        }
        $this->skip((array) $result['skipped']);
    }

    /**
     * @param array{version: string, payload: array<string, mixed>} $before the state answered
     * @param array<string, mixed>                                  $result the `result` of `answer`
     */
    public function answer(array $before, array $result): void
    {
        $fact = $result['fact'];
        self::add($this->actions, MeasureVocabulary::known($fact['option'], MeasureVocabulary::ACTIONS));
        if ('attack' === $fact['option']) {
            foreach ($before['payload']['seats'][$fact['seat']]['zones']['field'] as $card) {
                $this->lagged += $card['id'] === $fact['designates'][0] && $card['lag'] ? 1 : 0;
            }
        }
        $this->skip((array) $result['skipped']);
    }

    /** @return array<string, array<string, int>> by printed card then by genre, both sorted by name */
    public function skipped(): array
    {
        $byCard = $this->skipped;
        ksort($byCard);

        return array_map(static function (array $genres): array {
            ksort($genres);

            return $genres;
        }, $byCard);
    }

    /** @param array<mixed> $effects */
    private function skip(array $effects): void
    {
        foreach ($effects as $effect) {
            $genre = MeasureVocabulary::known($effect['genre'], array_keys(MeasureVocabulary::SKIPPED));
            $this->skipped[$effect['printed']] ??= [];
            self::add($this->skipped[$effect['printed']], $genre);
        }
    }

    /** @param array<string, int> $counts */
    private static function add(array &$counts, string $key, int $by = 1): void
    {
        $counts[$key] = ($counts[$key] ?? 0) + $by;
    }
}
