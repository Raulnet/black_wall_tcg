<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Evaluation\Term;

/**
 * **Une hypothèse sur le plan adverse** — une famille, sa plausibilité, et ce qui la soutient. ADR 0164 : le plan
 * affronté est une **hypothèse avec plausibilité** de la Connaissance, jamais un champ du Playbook ni une matrice de
 * poids interpolée (`docs/adr/0164-le-plan-d-un-deck-est-une-hypothese-avec-plausibilite.md`).
 *
 * <a id="plausibilite"></a>
 * ## La plausibilité est un `Term`, et en E1 elle est indisponible
 *
 * Son échelle est celle du plugin — des classes qualitatives (`06-4-3` §4, point 3) — et elle n'est pas écrite ici :
 * personne ne l'a encore fixée, et aucune preuve n'existe pour la mesurer. ⚖️ D1 (fiche 1.13, confirmé le
 * 2026-11-07) : sans preuve, la plausibilité est `Term::unavailable('plausibility', 'no_evidence')`, **jamais un
 * nombre** — ni uniforme, ni 1/3. RFT-IA-006 interdit le littéral qui influencerait une décision, et un nombre posé
 * là serait une opinion que personne n'a écrite.
 *
 * <a id="preuve"></a>
 * ## `evidence` : des clefs du plugin, vides en E1
 *
 * Ce qui soutient l'hypothèse se nomme par des clefs du plugin ; la preuve et sa mise à jour (évidence signée, en
 * classes, guideline §3.2) sont E3 et E5. Une hypothèse sans preuve porte donc une liste vide, et une plausibilité
 * mesurée sans preuve est refusée à la construction.
 */
final readonly class PlanHypothesis
{
    public const PLAUSIBILITY = 'plausibility';

    public const NO_EVIDENCE = 'no_evidence';

    /** @param list<string> $evidence */
    public function __construct(
        public OpponentPlanFamily $family,
        public Term $plausibility,
        public array $evidence = [],
    ) {
        if (self::PLAUSIBILITY !== $plausibility->name) {
            throw new \InvalidArgumentException(sprintf(
                'A plan hypothesis carries a "%s" term, not "%s".',
                self::PLAUSIBILITY,
                $plausibility->name,
            ));
        }
        if ([] === $evidence && null !== $plausibility->value) {
            throw new \InvalidArgumentException(sprintf(
                'The "%s" hypothesis has no evidence: its plausibility cannot carry a value.',
                $family->value,
            ));
        }
    }

    /** La famille nommée, sans rien qui la soutienne : sa plausibilité est indisponible (`#plausibilite`). */
    public static function unsupported(OpponentPlanFamily $family): self
    {
        return new self($family, Term::unavailable(self::PLAUSIBILITY, self::NO_EVIDENCE));
    }

    /**
     * Les trois familles, aucune soutenue : la croyance n'est jamais vide (`06-4-3` §8, point 2).
     *
     * @return list<self>
     */
    public static function all(): array
    {
        return array_map(self::unsupported(...), OpponentPlanFamily::cases());
    }
}
