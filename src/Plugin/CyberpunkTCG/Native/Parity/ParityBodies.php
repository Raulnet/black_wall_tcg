<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;

/**
 * <a id="les-corps"></a>
 * What the harness sends and what it expects back (cyberpunk E11/1.6), written as `document/engine/http.md` says,
 * by concatenation of JSON texts: a state is encoded ONCE (`json_encode($state->toArray())`) and the same bytes go in
 * the request at its rank and in the expected result of the rank before — the concatenation is the bytes
 * `json_encode()` of the whole nested array would write, since `json_encode()` with no flag writes an object as its
 * members in order.
 *
 * An expected result is the `result` of a `200`, which the harness compares to the bytes between the prefix of the
 * service (`{"contract":…,"content":…,"result":`) and its last `}`.
 */
final class ParityBodies
{
    public static function advance(string $state, string $declared): string
    {
        return NativeEngineClient::envelope() . ',"state":' . self::state($state) . ',"declared":' . $declared . '}';
    }

    public static function legalActions(string $state): string
    {
        return NativeEngineClient::envelope() . ',"state":' . self::state($state) . '}';
    }

    public static function answer(string $state, string $declared, int $seat, string $action): string
    {
        return NativeEngineClient::envelope() . ',"state":' . self::state($state) . ',"declared":' . $declared
            . ',"seat":' . $seat . ',"action":' . self::json($action) . '}';
    }

    /** @param list<array{name: string, list: string}> $decks */
    public static function origin(array $decks, ?int $seed, string $declared): string
    {
        return NativeEngineClient::envelope() . ',"decks":' . self::json($decks) . ',"seed":' . self::json($seed)
            . ',"declared":' . $declared . '}';
    }

    /** `{"state"}`, the origin given encoded. */
    public static function originated(string $origin): string
    {
        return '{"state":' . self::state($origin) . '}';
    }

    /** The body of `decide`: `$behaviour` for a seeded game, `$answered` (the rank of the answer) for a declared one. */
    public static function decide(string $state, string $declared, int $seat, ?string $behaviour, ?int $answered): string
    {
        return NativeEngineClient::envelope() . ',"state":' . self::state($state) . ',"declared":' . $declared
            . ',"seat":' . $seat . ',"behaviour":' . self::json($behaviour) . ',"answered":' . self::json($answered)
            . '}';
    }

    /**
     * `{"decision"}`, the action and who decided it, or `null` when a declaration has no answer left.
     *
     * @param array{0: string, 1: string}|null $decision
     */
    public static function decided(?array $decision): string
    {
        return self::json(['decision' => null === $decision ? null : [
            'actionId' => $decision[0],
            'decidedBy' => $decision[1],
        ]]);
    }

    /** The body of `concede` (cyberpunk E12/3.4). */
    public static function concede(string $state, int $seat): string
    {
        return NativeEngineClient::envelope() . ',"state":' . self::state($state) . ',"seat":' . $seat . '}';
    }

    /** `{"result","state"}`, the game a concession ended: its end with its rule, as `view` renders it. */
    public static function conceded(GameState $over): string
    {
        $result = $over->result ?? throw new \LogicException('A conceded game has a result.');

        return '{"result":' . self::json($result->toArray() + ['rule' => $result->cause->rule()])
            . ',"state":' . self::state(self::json($over->toArray())) . '}';
    }

    /** @param array{decks: list<array{name: string, list: string}>, seed: int} $play */
    public static function play(array $play, ?string $behaviour): string
    {
        return NativeEngineClient::envelope() . ',"decks":' . self::json($play['decks']) . ',"seed":' . $play['seed']
            . ',"behaviours":' . self::json([$behaviour, $behaviour]) . ',"trace":false}';
    }

    /** `{"step","skipped","state"}`, the state after the step given encoded. */
    public static function stepTaken(StepTaken $step, string $after): string
    {
        return '{"step":' . self::json($step->toArray()) . ',"skipped":' . self::skipped($step->skipped)
            . ',"state":' . self::state($after) . '}';
    }

    /**
     * `{"step":null,"skipped":[],"state":…}`, the state AT REST rewritten (fiche 4.1): `Referee::advance()` returns
     * `null` there, and no PHP encoder writes the shape — `http.md` describes it, this writes it from that `null`.
     * The state is the one RECEIVED, rewritten: its current version beside its payload, like every answer
     * (`http.md`, « une réponse porte toujours la version courante »).
     */
    public static function atRest(string $state): string
    {
        return '{"step":null,"skipped":[],"state":' . self::state($state) . '}';
    }

    /** `{"offer"}`. */
    public static function offer(Offer $offer): string
    {
        return '{"offer":' . self::json($offer->toArray()) . '}';
    }

    /** `{"fact","paid","skipped","state"}`, the answer accepted. */
    public static function answered(Answer $answer, string $after): string
    {
        $fact = $answer->fact ?? throw new \LogicException('Only an accepted answer has a result.');

        return '{"fact":' . self::json($fact->toArray()) . ',"paid":' . self::json($answer->paid) . ',"skipped":'
            . self::skipped($answer->skipped) . ',"state":' . self::state($after) . '}';
    }

    /** `{"origin","facts","end","fingerprint","trace":null}`, `$facts` the JSON list of the facts. */
    public static function played(string $origin, string $facts, string $end, string $fingerprint): string
    {
        return '{"origin":' . self::state($origin) . ',"facts":' . $facts . ',"end":' . self::state($end)
            . ',"fingerprint":' . self::json($fingerprint) . ',"trace":null}';
    }

    /** `{"version":"1.15","payload":…}`, the state as it travels. */
    private static function state(string $payload): string
    {
        return '{"version":' . self::json(GameStateVersion::CURRENT) . ',"payload":' . $payload . '}';
    }

    /** @param list<SkippedEffect> $skipped */
    private static function skipped(array $skipped): string
    {
        return self::json(array_map(static fn (SkippedEffect $effect): array => $effect->toArray(), $skipped));
    }

    public static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
