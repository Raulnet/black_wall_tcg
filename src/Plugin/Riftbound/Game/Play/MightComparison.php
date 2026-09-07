<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Comment une Might se confronte à une borne** (355.9.b) — trois réponses, et pas cinq.
 *
 * ```
 * 355.9.b. … a unit is a valid target for a spell that refers to a … "unit with Might 4 or greater"
 *          only if it meets the appropriate criteria.
 * 708.     A Unit "is Mighty" as long as its Might is 5 or greater.
 * ```
 *
 * <a id="trois-et-pas-cinq"></a>
 * Le corpus n'écrit que trois de ces confrontations sur une Might, et chacune a son occupant
 * mesuré : `less_than_or_equal` (« *with 3 [M] or less* », quinze cartes), `less_than` (« *with less
 * Might than me* », sept), et `greater_than_or_equal` que **rien n'écrit en toutes lettres** — elle
 * entre par la 708, où « *Mighty* » est exactement « Might ≥ 5 ». Les trois autres opérateurs de la
 * grammaire (`equals`, `not_equals`, `greater_than`) n'ont aucun occupant sur cette stat et sont
 * refusés par leur nom, la discipline de {@see TargetState} `#ce-quil-ny-a-pas`.
 *
 * **Ce n'est PAS {@see \App\Plugin\Riftbound\Game\Effect\Condition\CountComparison}**, qui confronte
 * un COMPTE d'objets à un nombre imprimé : celle-ci confronte une **caractéristique** que les
 * couches de la 476 recalculent. Les deux enums porteraient les mêmes mots et ne liraient pas la
 * même chose ; les fusionner ferait croire qu'une borne de Might se lit comme un compte.
 */
enum MightComparison: string
{
    /** « *with 3 [M] or less* » — la forme la plus fréquente du corpus. */
    case AtMost = 'less_than_or_equal';

    /** « *with less Might than me* » — la forme relative (359.3.f.1). */
    case LessThan = 'less_than';

    /** 708 — « *Mighty* », c'est-à-dire « Might ≥ 5 ». */
    case AtLeast = 'greater_than_or_equal';

    public function satisfiedBy(int $might, int $bound): bool
    {
        return match ($this) {
            self::AtMost => $might <= $bound,
            self::LessThan => $might < $bound,
            self::AtLeast => $might >= $bound,
        };
    }
}
