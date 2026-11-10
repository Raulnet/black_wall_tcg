<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Ce qu'une porte a répondu, ou qu'elle s'est tue** — guideline §7.1. Le résultat est typé par la porte
 * ({@see Gate} `#portes`) : un {@see SweepResult} au but de la porte pour les deux premières, un {@see LegalityResult}
 * pour la troisième, un {@see ResponseAuditResult} pour la quatrième. Un résultat mal assorti se refuse.
 *
 * <a id="silence"></a>
 * ## `silent` : la porte n'a pas parlé
 *
 * Une porte muette n'a **aucun** résultat — ni `not_found`, ni `accepted` : elle n'a pas été interrogée, parce que la
 * précédente ne l'a pas laissée parler. Un `not_found` dit « on a regardé, rien » ; le silence dit « pas sa question ».
 * Quand une porte doit se taire, c'est {@see GateResults} qui le tient, pas ce type.
 */
final readonly class GateResult
{
    public bool $silent;

    /** @throws \InvalidArgumentException un résultat dont le type ou le but ne correspond pas à la porte */
    public function __construct(
        public Gate $gate,
        public SweepResult|LegalityResult|ResponseAuditResult|null $result,
    ) {
        $this->silent = null === $result;
        if (null !== $result) {
            self::assertMatches($gate, $result);
        }
    }

    public static function spoke(Gate $gate, SweepResult|LegalityResult|ResponseAuditResult $result): self
    {
        return new self($gate, $result);
    }

    public static function silent(Gate $gate): self
    {
        return new self($gate, null);
    }

    /** Une porte de balayage qui a trouvé sa séquence. */
    public function found(): bool
    {
        return $this->result instanceof SweepResult && $this->result->isFound();
    }

    /** Une porte de légalité qui a parlé et dont le moteur a accepté la séquence. */
    public function accepted(): bool
    {
        return $this->result instanceof LegalityResult && $this->result->accepted;
    }

    /** @return array{gate: string, rule: ?string, silent: bool, result: ?array<string, mixed>} */
    public function toArray(): array
    {
        return [
            'gate' => $this->gate->value,
            'rule' => $this->gate->rule(),
            'silent' => $this->silent,
            'result' => $this->result?->toArray(),
        ];
    }

    private static function assertMatches(Gate $gate, SweepResult|LegalityResult|ResponseAuditResult $result): void
    {
        $matches = match ($gate) {
            Gate::ForcedWin, Gate::LossToPrevent => $result instanceof SweepResult
                && $result->goal === $gate->sweepGoal(),
            Gate::LegalityAndArithmetic => $result instanceof LegalityResult,
            Gate::ResponseAudit => $result instanceof ResponseAuditResult,
        };
        if (!$matches) {
            throw new \InvalidArgumentException(sprintf(
                'The gate %s does not answer with %s.',
                $gate->value,
                $result instanceof SweepResult ? 'a sweep toward ' . $result->goal->value : $result::class,
            ));
        }
    }
}
