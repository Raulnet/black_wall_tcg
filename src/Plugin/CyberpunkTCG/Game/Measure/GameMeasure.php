<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;

/**
 * Plays ONE whole game, `baseline` against `baseline`, through the loop of the engine and measures it — cyberpunk
 * E8/5.2. Pure: no database, no network.
 *
 * <a id="le-rejeu"></a>
 * **The replay to the byte is checked three ways**, as for the setup ([`SetupMeasure`](SetupMeasure.php#le-rejeu)),
 * and any difference is a `failure`, never a number:
 * 1. the game is played twice from the same origin — the second time with every state written to JSON and read back
 *    by `GameStateVersion::read()` before the next step, the way the routes resume from the last snapshot —, and the
 *    SHA-256 of both traces must be the same: every draw of the seed, the d20 and every Gig die included (ADR 0688);
 * 2. the facts replay from the origin (`FactLog::replay()`) to the same end, to the byte;
 * 3. the end read back from its JSON is the same end.
 *
 * <a id="la-borne"></a>
 * **The bound**: a game that has not ended after `MAX_TURNS` turns (a test may lower it) THROWS, naming its pair and its seed. Two main decks
 * of 40 cards draw one card per turn each (8.6.4), so an empty deck ends any game by turn 90 or so (8.6.4.1, 1.14);
 * twice that is a defect of the engine or of the policy, not a long game (`WholeGameTest` holds the same bound).
 */
final readonly class GameMeasure
{
    public const int MAX_TURNS = 200;

    public function __construct(
        private CharacteristicsReader $cards,
        private int $maxTurns = self::MAX_TURNS,
        private ?Abilities $abilities = null,
    ) {
    }

    public function measure(string $first, string $second, GameState $origin): GameRun
    {
        $pair = sprintf('%s contre %s, graine %d', $first, $second, (int) $origin->seed);
        $played = $this->play($origin, false, $pair);
        $again = $this->play(self::reread($origin), true, $pair);
        $end = $played['state'];
        $failure = match (true) {
            $played['fingerprint'] !== $again['fingerprint'] => 'the game resumed from JSON differs',
            self::json($played['log']->replay(Referee::for($origin, null, $this->cards, $this->abilities))->toArray())
                !== self::json($end->toArray()) => 'the facts do not replay to the end',
            self::json(self::reread($end)->toArray()) !== self::json($end->toArray())
                => 'the end does not read back to the byte',
            default => null,
        };
        $result = $end->result ?? throw new \LogicException($pair . ': the game has no result.');

        return new GameRun(
            $first,
            $second,
            (int) $origin->seed,
            $result->winner,
            $result->cause->value,
            $end->turn,
            $end->firstPlayer,
            $played['steps'],
            $played['actions'],
            $played['log']->count(),
            $played['stolen'],
            self::byCard($played['skipped']),
            $played['executed'],
            strlen(self::json($end->toArray())),
            strlen(self::json(array_map(static fn (Fact $fact): array => $fact->toArray(), $played['log']->facts))),
            $played['fingerprint'],
            $failure,
            $played['touched'],
            $played['replaced'],
            $played['lagged'],
        );
    }

    /**
     * @return array{state: GameState, log: FactLog, fingerprint: string, steps: array<string, int>,
     *     actions: array<string, int>, stolen: int, skipped: list<SkippedEffect>, executed: array<string, int>,
     *     touched: array<string, int>, replaced: int, lagged: int}
     */
    private function play(GameState $origin, bool $reread, string $pair): array
    {
        $referee = Referee::for($origin, null, $this->cards, $this->abilities);
        $hash = hash_init('sha256');
        hash_update($hash, self::json($origin->toArray()));
        $played = ['state' => $origin, 'log' => new FactLog($origin), 'fingerprint' => '', 'steps' => [],
            'actions' => [], 'stolen' => 0, 'skipped' => [], 'executed' => [], 'touched' => [], 'replaced' => 0,
            'lagged' => 0];
        while (!$played['state']->result instanceof GameResult) {
            if ($played['state']->turn > $this->maxTurns) {
                throw new \LogicException(sprintf('%s : aucune fin après %d tours.', $pair, $this->maxTurns));
            }
            $step = $referee->advance($played['state']);
            $entry = null !== $step ? self::step($played, $step) : self::answer($played, $referee, $pair);
            $played = $entry['played'];
            hash_update($hash, self::json($entry['trace']));
            $played['state'] = $reread ? self::reread($played['state']) : $played['state'];
        }
        $played['fingerprint'] = hash_final($hash);

        return $played;
    }

    /**
     * @param array{state: GameState, log: FactLog, fingerprint: string, steps: array<string, int>,
     *     actions: array<string, int>, stolen: int, skipped: list<SkippedEffect>,
     *     executed: array<string, int>, touched: array<string, int>, replaced: int, lagged: int} $played
     *
     * @return array{played: array{state: GameState, log: FactLog, fingerprint: string, steps: array<string, int>,
     *     actions: array<string, int>, stolen: int, skipped: list<SkippedEffect>, executed: array<string, int>,
     *     touched: array<string, int>, replaced: int, lagged: int},
     *     trace: array<string, mixed>}
     */
    private static function step(array $played, StepTaken $step): array
    {
        $name = $step->step->value;
        $played['steps'][$name] = ($played['steps'][$name] ?? 0) + 1;
        if (TurnStep::Steal === $step->step) {
            $played['stolen'] += count((array) ($step->revealed['stolen'] ?? []));
        }
        $gigs = count((array) ($step->revealed['gigs'] ?? []));
        if (EffectStep::ResolveInstruction === $step->step && $gigs > 0) {
            $verb = (string) ($step->revealed['verb'] ?? '');
            $played['touched'][$verb] = ($played['touched'][$verb] ?? 0) + $gigs;
            ksort($played['touched']);
        }
        if (EffectStep::FinishEffect === $step->step) {
            $printed = (string) ($step->revealed['printed'] ?? '');
            $played['executed'][$printed] = ($played['executed'][$printed] ?? 0) + 1;
            ksort($played['executed']);
            $replacement = $step->revealed['replacement'] ?? null; // E8/2.21: a replacement that was applied
            $played['replaced'] += \is_array($replacement) && true === ($replacement['applied'] ?? null) ? 1 : 0;
        }
        $played['skipped'] = [...$played['skipped'], ...$step->skipped];
        $played['state'] = $step->state;

        return ['played' => $played, 'trace' => ['step' => $step->toArray(), 'state' => $step->state->toArray()]];
    }

    /**
     * @param array{state: GameState, log: FactLog, fingerprint: string, steps: array<string, int>,
     *     actions: array<string, int>, stolen: int, skipped: list<SkippedEffect>,
     *     executed: array<string, int>, touched: array<string, int>, replaced: int, lagged: int} $played
     *
     * @return array{played: array{state: GameState, log: FactLog, fingerprint: string, steps: array<string, int>,
     *     actions: array<string, int>, stolen: int, skipped: list<SkippedEffect>, executed: array<string, int>,
     *     touched: array<string, int>, replaced: int, lagged: int},
     *     trace: array<string, mixed>}
     */
    private static function answer(array $played, Referee $referee, string $pair): array
    {
        $state = $played['state'];
        $offer = $referee->offer($state)
            ?? throw new \LogicException($pair . ': nothing asked, no step, no end — the engine stalls.');
        $actionId = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
        $answer = $referee->answer($state, $offer->request->seat, $actionId);
        $fact = $answer->fact ?? throw new \LogicException(sprintf(
            '%s: baseline answered off its offer: %s',
            $pair,
            (string) $answer->verdict->reason,
        ));
        $kind = $fact->action->kind->value;
        $played['actions'][$kind] = ($played['actions'][$kind] ?? 0) + 1;
        $played['lagged'] += self::lagged($state, $fact); // E8/2.22: {Adrenaline}, {Go Solo} — Lag lifted
        $played['log'] = $played['log']->append($fact);
        $played['skipped'] = [...$played['skipped'], ...$answer->skipped];
        $played['state'] = $answer->state;

        return ['played' => $played, 'trace' => ['fact' => $fact->toArray(), 'state' => $answer->state->toArray()]];
    }

    /** 1 when the fact is an attack by a lagging piece: {Adrenaline} or {Go Solo} applied (11.27.2, 11.29.1). */
    private static function lagged(GameState $before, Fact $fact): int
    {
        if (ActionKind::Attack !== $fact->action->kind) {
            return 0;
        }
        foreach ($before->seat($fact->seat)->cards(ZoneKind::Field) as $card) {
            if ($card->id === $fact->action->designates[0] && $card->lag) {
                return 1;
            }
        }

        return 0;
    }

    /**
     * @param list<SkippedEffect> $skipped
     *
     * @return array<string, array<string, int>> by printed card then by genre, both sorted by name
     */
    private static function byCard(array $skipped): array
    {
        $byCard = [];
        foreach ($skipped as $effect) {
            $genre = $effect->genre->value;
            $byCard[$effect->printed][$genre] = ($byCard[$effect->printed][$genre] ?? 0) + 1;
        }
        ksort($byCard);

        return array_map(static function (array $genres): array {
            ksort($genres);

            return $genres;
        }, $byCard);
    }

    private static function reread(GameState $state): GameState
    {
        $payload = json_decode(self::json($state->toArray()), true, flags: \JSON_THROW_ON_ERROR);
        \assert(is_array($payload));

        return GameStateVersion::read(GameStateVersion::CURRENT, $payload);
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
