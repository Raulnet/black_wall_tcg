<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;

/**
 * The trace of a game played by `onepiece:game:draft`, as written to `var/onepiece/games/`.
 *
 * <a id="les-clefs"></a>
 * Its keys: `seed`, `decks` (the two list names), `policies` (the full name of each seat's), `limits`, `end` (how the
 * game stopped, `GameEnd`), `counts` (`turns`, `answers`, `answersByKind`, `bufferAnswers` — the answers that
 * recorded no fact —, `facts`, `factsByKind`, `factsPerTurn`, `donsGiven`, `unknownCosts`, `unknownPowers`,
 * `effects` — what the effects whose window opened became, `EffectCounts`), `skippedEffects` (each effect the executor
 * did not run, in game order, with its cause and what is missing — E5-8, fiche 3.2), `log` (the origin and the
 * facts, `FactLog`) and `final` (the state and, beside it, the payment buffer, `LiveGame::served()`).
 *
 * <a id="les-memes-octets"></a>
 * **No clock, no absolute path, no duration in it**: two runs of the same inputs write the same bytes. The file name
 * is derived from the inputs alone (`fileName()`).
 */
#[Draft]
final readonly class DraftTrace
{
    /**
     * @param array{0: string, 1: string}         $decks
     * @param array{0: PolicyName, 1: PolicyName} $policies
     */
    public function __construct(
        public int $seed,
        public array $decks,
        public array $policies,
        public GameLimits $limits,
        public DraftResult $result,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'seed' => $this->seed,
            'decks' => $this->decks,
            'policies' => [$this->policies[0]->value, $this->policies[1]->value],
            'limits' => $this->limits->toArray(),
            'end' => $this->result->end->toArray(),
            'counts' => $this->counts(),
            'skippedEffects' => EffectCounts::skipped($this->result->tally->effects),
            'log' => $this->result->game->log->toArray(),
            'final' => $this->result->game->served(),
        ];
    }

    public function json(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    public function fileName(): string
    {
        return strtr(sprintf(
            '%s__%s__seed-%d__%s__%s__turns-%d__answers-%d.json',
            $this->decks[0],
            $this->decks[1],
            $this->seed,
            $this->policies[0]->value,
            $this->policies[1]->value,
            $this->limits->turns,
            $this->limits->answers,
        ), [':' => '-']);
    }

    /** @return array<string, mixed> */
    public function counts(): array
    {
        $tally = $this->result->tally;
        $byKind = [];
        $dons = 0;
        foreach ($this->result->game->log->facts as $fact) {
            $byKind[$fact->kind->value] = ($byKind[$fact->kind->value] ?? 0) + 1;
            $dons += FactKind::GiveDon === $fact->kind ? (int) $fact->count : 0;
        }
        ksort($byKind, SORT_STRING);

        return [
            'turns' => $this->result->turnsPlayed(),
            'answers' => $tally->answers,
            'answersByKind' => $tally->answersByKind,
            'bufferAnswers' => $tally->bufferAnswers,
            'facts' => $this->result->game->log->count(),
            'factsByKind' => $byKind,
            'factsPerTurn' => array_map(
                static fn (int $turn, int $facts): array => ['turn' => $turn, 'facts' => $facts],
                array_keys($tally->factsPerTurn),
                array_values($tally->factsPerTurn),
            ),
            'donsGiven' => $dons,
            'unknownCosts' => $tally->unknownCosts,
            'unknownPowers' => $tally->unknownPowers,
            'unofferedActivations' => $tally->unoffered,
            'effects' => EffectCounts::of($tally->effects),
        ];
    }
}
