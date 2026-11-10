<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Les quatre portes** — guideline §7.1 : « *Quatre portes ordonnées, chacune muette avant la précédente : victoire
 * forcée → défaite à empêcher → légalité et arithmétique (dont la règle du dernier point, 473.1.b) → audit de
 * réponse* ». Un vocabulaire fermé et **ordonné** : l'ordre des cas est l'ordre des portes, {@see self::next()} le lit,
 * {@see GateResults} le tient par construction. Aucune porte ne se calcule ici (3.5 le balayage, 2.13 l'audit).
 *
 * <a id="portes"></a>
 * ## Ce que chaque porte rend
 *
 * | Porte | Ce qu'elle cherche | Résultat typé |
 * |---|---|---|
 * | `forced_win` | notre dernier point ce tour-ci | {@see SweepResult}, but `own_point` |
 * | `loss_to_prevent` | le dernier point adverse à son prochain tour | {@see SweepResult}, but `opponent_point` |
 * | `legality_and_arithmetic` | la séquence trouvée, **rejouée** : le moteur compte (473.1.b) | {@see LegalityResult} |
 * | `response_audit` | ce que les ressources publiques adverses permettent | {@see ResponseAuditResult} |
 */
enum Gate: string
{
    /** §7.1 — le balayage terminal pour soi, actif quand `N(s) ≤ 1`. */
    case ForcedWin = 'forced_win';

    /** §7.1 — le balayage terminal pour l'adversaire à son prochain tour, sur son plateau public (⚖️ E3-8). */
    case LossToPrevent = 'loss_to_prevent';

    /** §7.1 — la séquence trouvée rejouée sur une copie ; un refus du moteur ferme la porte. */
    case LegalityAndArithmetic = 'legality_and_arithmetic';

    /** §7.1, `12-9-17` §8 — aucune / limitée / ouverte, et *incertain*, qui ne bloque pas. */
    case ResponseAudit = 'response_audit';

    /** La porte qui suit celle-ci dans l'ordre, `null` après la dernière. */
    public function next(): ?self
    {
        $reached = false;
        foreach (self::cases() as $gate) {
            if ($reached) {
                return $gate;
            }
            $reached = $gate === $this;
        }

        return null;
    }

    /** La règle que la porte applique quand elle en cite une : la règle du dernier point pour la troisième. */
    public function rule(): ?string
    {
        return self::LegalityAndArithmetic === $this ? '473.1.b' : null;
    }

    /** Le but du balayage que la porte lance, `null` pour les deux portes qui ne balaient pas. */
    public function sweepGoal(): ?SweepGoal
    {
        return match ($this) {
            self::ForcedWin => SweepGoal::OwnPoint,
            self::LossToPrevent => SweepGoal::OpponentPoint,
            self::LegalityAndArithmetic, self::ResponseAudit => null,
        };
    }
}
