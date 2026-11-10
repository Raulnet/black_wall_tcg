<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Le verdict d'un étage qui a lu sa donnée** — la forme commune des étages 2 à 4 de {@see LineComparator} : les
 * options gardées, celles d'avant, et la raison à dire quand l'étage a parlé sans rien écarter.
 *
 * Une seule gardée : `decided`. Plusieurs : `narrowed` — avec la raison si toutes sont restées (l'étage a lu, rien ne
 * les séparait), sans raison s'il en a écarté. Aucun nombre n'entre ni ne sort (`StageVerdict.php#aucun-nombre`).
 */
final class Narrowing
{
    /**
     * @param list<string> $kept   les identifiants gardés, dans l'ordre de `$before`
     * @param list<string> $before les identifiants reçus par l'étage
     */
    public static function verdict(
        ComparisonStage $stage,
        array $kept,
        array $before,
        string $reasonWhenNoneDropped,
    ): StageVerdict {
        if ([] !== $kept && array_key_first($kept) === array_key_last($kept)) {
            return new StageVerdict($stage, StageStatus::Decided, null, $kept);
        }

        return new StageVerdict(
            $stage,
            StageStatus::Narrowed,
            $kept === $before ? $reasonWhenNoneDropped : null,
            $kept,
        );
    }

    /**
     * Les identifiants de candidates, dans leur ordre.
     *
     * @param list<OptionCandidate> $candidates
     *
     * @return list<string>
     */
    public static function ids(array $candidates): array
    {
        return array_map(static fn (OptionCandidate $candidate): string => $candidate->id(), $candidates);
    }
}
