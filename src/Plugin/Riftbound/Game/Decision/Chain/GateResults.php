<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **La suite des quatre portes, dans leur ordre** — guideline §7.1 : « *chacune muette avant la précédente* ». Ce type
 * l'encode **par construction** : les quatre portes, une fois chacune, dans l'ordre de {@see Gate}, et le silence de
 * chacune exactement celui que les précédentes imposent. Une suite hors de cet ordre, ou une porte qui parle quand la
 * précédente ne l'a pas laissée (ou se tait quand elle devait parler), se refuse.
 *
 * <a id="qui-parle"></a>
 * ## Qui parle, et quand
 *
 * | Porte | Parle quand | Se tait quand |
 * |---|---|---|
 * | `forced_win` | toujours (un balayage inactif répond `not_found`, `not_active`) | jamais |
 * | `loss_to_prevent` | la porte 1 n'a rien trouvé | la porte 1 a trouvé : le tour adverse est sans objet |
 * | `legality_and_arithmetic` | une porte 1 ou 2 a trouvé une séquence : elle la **rejoue** | rien n'a été trouvé |
 * | `response_audit` | le moteur a accepté la séquence rejouée | la porte 3 s'est tue ou a refusé |
 *
 * **La « précédente » des portes 3 et 4 est la porte qui a trouvé**, pas la porte de rang voisin : ⚖️ E3-8 rejoue la
 * séquence *trouvée* (porte 3, dont 473.1.b) et en audite la réponse adverse (porte 4) — « *une victoire trouvée sous
 * un audit ouvert n'est pas forcée, et la trace le dit* ». Taire les portes 3 et 4 derrière un `found` en porte 1
 * rendrait cette phrase impossible à écrire ; c'est la lecture retenue de « muette avant la précédente ».
 *
 * <a id="decided"></a>
 * ## La porte qui a tranché
 *
 * {@see self::decided()} est la porte de balayage (1 ou 2) qui a trouvé, **si le moteur a accepté** la séquence
 * rejouée : un refus du moteur ferme la porte (CADRAGE bloc D), et rien n'a tranché — la décision descend à `D(S)`.
 * L'audit ne change pas ce qui a tranché ({@see ResponseAuditResult} `#ne-bloque-pas`), il le qualifie dans la trace.
 */
final readonly class GateResults
{
    /** @var list<GateResult> */
    public array $results;

    /**
     * @param list<GateResult> $results les quatre portes, dans l'ordre de {@see Gate}
     *
     * @throws \InvalidArgumentException une suite hors de l'ordre des portes, ou un silence que les précédentes
     *                                   n'imposent pas
     */
    public function __construct(array $results)
    {
        $gates = array_map(static fn (GateResult $result): string => $result->gate->value, $results);
        $order = array_map(static fn (Gate $gate): string => $gate->value, Gate::cases());
        if ($gates !== $order) {
            throw new \InvalidArgumentException(sprintf(
                'The gates answer once each, in order (%s), not %s.',
                implode(', ', $order),
                [] === $gates ? 'nothing' : implode(', ', $gates),
            ));
        }
        $this->results = $results;
        foreach ($results as $result) {
            $this->assertSilence($result);
        }
    }

    public function first(Gate $gate): GateResult
    {
        foreach ($this->results as $result) {
            if ($result->gate === $gate) {
                return $result;
            }
        }

        throw new \LogicException('Unreachable: the constructor requires every gate.');
    }

    /** `#decided` — la porte de balayage qui a trouvé une séquence que le moteur accepte, sinon `null`. */
    public function decided(): ?Gate
    {
        if (!$this->first(Gate::LegalityAndArithmetic)->accepted()) {
            return null;
        }

        return $this->foundBy();
    }

    /** @return list<array{gate: string, rule: ?string, silent: bool, result: ?array<string, mixed>}> */
    public function toArray(): array
    {
        return array_map(static fn (GateResult $result): array => $result->toArray(), $this->results);
    }

    /** La première porte de balayage qui a trouvé, que le moteur l'ait acceptée ou non. */
    private function foundBy(): ?Gate
    {
        foreach ([Gate::ForcedWin, Gate::LossToPrevent] as $gate) {
            if ($this->first($gate)->found()) {
                return $gate;
            }
        }

        return null;
    }

    /** `#qui-parle` — le silence que les portes précédentes imposent à celle-ci. */
    private function mustBeSilent(Gate $gate): bool
    {
        return match ($gate) {
            Gate::ForcedWin => false,
            Gate::LossToPrevent => $this->first(Gate::ForcedWin)->found(),
            Gate::LegalityAndArithmetic => null === $this->foundBy(),
            Gate::ResponseAudit => !$this->first(Gate::LegalityAndArithmetic)->accepted(),
        };
    }

    private function assertSilence(GateResult $result): void
    {
        $silent = $this->mustBeSilent($result->gate);
        if ($silent && !$result->silent) {
            throw new \InvalidArgumentException(sprintf(
                'The gate %s speaks although the gate before it did not let it.',
                $result->gate->value,
            ));
        }
        if (!$silent && $result->silent) {
            throw new \InvalidArgumentException(sprintf(
                'The gate %s is silent although the gate before it let it speak.',
                $result->gate->value,
            ));
        }
    }
}
