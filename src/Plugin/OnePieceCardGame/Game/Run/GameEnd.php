<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameResult;

/**
 * How a game stopped, with what says it: the outcome (winner, cause, its rule), the limit reached, or the defect (the
 * rule and the reason of a refusal, the message of an exception, the action that caused it). The cause of an outcome
 * is `GameOutcome::label()`: the loser's cause for a victory, `double_defeat:…` or `draw:…` with each seat's cause
 * otherwise (ADR 0295).
 */
#[Draft]
final readonly class GameEnd
{
    private function __construct(
        public EndKind $kind,
        public int $turn,
        public ?int $winner = null,
        public ?string $cause = null,
        public ?string $rule = null,
        public ?string $reason = null,
        public ?int $limit = null,
    ) {
    }

    public static function outcome(GameOutcome $outcome, int $turn): self
    {
        return new self(EndKind::Outcome, $turn, $outcome->winner, $outcome->label(), $outcome->rule());
    }

    public static function limit(EndKind $kind, int $limit, int $turn): self
    {
        return new self($kind, $turn, limit: $limit);
    }

    public static function defect(int $turn, string $reason, ?string $rule = null): self
    {
        return new self(EndKind::Defect, $turn, rule: $rule, reason: $reason);
    }

    /** One sentence, in the reference locale: how the game finished, never dressed as another end. */
    public function describe(): string
    {
        return match ($this->kind) {
            EndKind::Outcome => sprintf(
                'finie au tour %d : %s (%s, %s%s)',
                $this->turn,
                match (true) {
                    null !== $this->winner => sprintf('le siège %d gagne', $this->winner),
                    str_starts_with((string) $this->cause, GameResult::Draw->value) => 'match nul',
                    default => 'les deux sièges perdent',
                },
                $this->cause,
                str_starts_with((string) $this->rule, 'ADR') ? '' : 'règle ', // ADR 0462: a rule of the platform
                $this->rule,
            ),
            EndKind::TurnLimit => sprintf('arrêtée à la limite de %d tours, sans fin de partie', $this->limit),
            EndKind::AnswerLimit => sprintf(
                'arrêtée à la limite de %d réponses, au tour %d, sans fin de partie',
                $this->limit,
                $this->turn,
            ),
            EndKind::Defect => sprintf(
                'arrêtée sur un DÉFAUT du moteur au tour %d : %s%s',
                $this->turn,
                $this->reason,
                null === $this->rule ? '' : sprintf(' (règle %s)', $this->rule),
            ),
        };
    }

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'turn' => $this->turn,
            'winner' => $this->winner,
            'cause' => $this->cause,
            'rule' => $this->rule,
            'reason' => $this->reason,
            'limit' => $this->limit,
            'says' => $this->describe(),
        ];
    }
}
