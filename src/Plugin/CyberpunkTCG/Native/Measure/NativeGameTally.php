<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;

/**
 * What one native game did, counted from what the engine ANSWERED (cyberpunk E11/4.3): the counts of
 * [`GameRun`](../../Game/Measure/GameRun.php#les-mesures), read where `GameMeasure` reads them — the step taken and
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
        if (TurnStep::Steal->value === $name) {
            $this->stolen += \count((array) ($revealed['stolen'] ?? []));
        }
        $gigs = \count((array) ($revealed['gigs'] ?? []));
        if (EffectStep::ResolveInstruction->value === $name && $gigs > 0) {
            self::add($this->touched, (string) ($revealed['verb'] ?? ''), $gigs);
            ksort($this->touched);
        }
        if (EffectStep::FinishEffect->value === $name) {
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
        self::add($this->actions, (string) $fact['option']);
        if (ActionKind::Attack->value === $fact['option']) {
            $state = GameStateVersion::read($before['version'], $before['payload']);
            foreach ($state->seat((int) $fact['seat'])->cards(ZoneKind::Field) as $card) {
                $this->lagged += $card->id === $fact['designates'][0] && $card->lag ? 1 : 0;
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
            $this->skipped[$effect['printed']] ??= [];
            self::add($this->skipped[$effect['printed']], (string) $effect['genre']);
        }
    }

    /** @param array<string, int> $counts */
    private static function add(array &$counts, string $key, int $by = 1): void
    {
        $counts[$key] = ($counts[$key] ?? 0) + $by;
    }
}
