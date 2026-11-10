<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;

/**
 * **Ce que l'arbitre sait et que l'évaluateur ne sait pas** (task E3/2.10) — {@see StateEvaluator} lit le contexte
 * du siège et son historique public ; ce qui ne s'y trouve pas lui est DONNÉ ici, par celui qui joue les options sur
 * des copies (l'arbitre, 3.6) ou qui lit le magasin des Plays (3.4).
 *
 * | Champ | Ce qu'il est | Terme qui le lit |
 * |---|---|---|
 * | `removedCardIds` | les cartes adverses que l'option retire, un identifiant par exemplaire | `rebuild_delay` (2.6) |
 * | `space` | `D(S)`, l'espace de décision de la position | `flexibility` |
 * | `audit` | l'audit de réponse de la porte 4 | `pressure` |
 * | `servablePlays` | `PlayStore::servableFor()->plays`, que l'évaluateur ne lit pas sur le disque | Plays servis (2.8) |
 * | `keyTurnsWindow` | les tours clés du Play actif | seconde lecture des flux (2.2) |
 *
 * La main du siège n'y est pas : elle est dans sa projection masquée, le dernier pas de l'historique que l'évaluateur
 * reçoit déjà (`StateEvaluator#la-main`).
 *
 * {@see self::none()} : rien de tout cela. Les termes qui en dépendent sont alors `unavailable`, avec leur raison —
 * jamais omis (`StateEvaluator#entrees`).
 */
final readonly class EvaluationInputs
{
    /**
     * @param list<string> $removedCardIds
     * @param list<Play>   $servablePlays
     */
    public function __construct(
        public array $removedCardIds = [],
        public ?DecisionSpace $space = null,
        public ?ResponseAuditResult $audit = null,
        public array $servablePlays = [],
        public ?FlowWindow $keyTurnsWindow = null,
    ) {
    }

    /** Aucune entrée de l'arbitre. */
    public static function none(): self
    {
        return new self();
    }
}
