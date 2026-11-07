<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;

/**
 * **La Main Phase (411.1) jouée par ce qu'un scénario a écrit** — la politique déclarée du genre
 * `discretionary`, la première des sept (fiches 2.5 → 2.11, guideline §9.1). Elle ne choisit rien : elle lit
 * la prochaine réponse déclarée pour ce genre et vérifie que le moteur l'offre.
 *
 * <a id="offre-verifiee"></a>
 * **L'identifiant déclaré doit être dans l'offre de la vue**, et il s'y cherche par égalité stricte sur
 * {@see OfferedAction::$id} — opaque (`OfferedAction` `#id-opaque`), jamais découpé ni reconstruit. Hors de
 * l'offre, c'est {@see DeclaredAnswerNotOffered}, qui nomme le genre, l'identifiant et l'offre : un scénario
 * dont la position a dérivé doit rougir là où elle a dérivé, et non jouer une action voisine.
 *
 * <a id="la-305"></a>
 * **Déclarer la 305 finit la phase** : quand l'action offerte retrouvée est de genre
 * {@see MainPhaseActionKind::Pass}, `choose()` rend `null` et non son identifiant, comme l'interface le
 * demande (`MainPhasePolicy::choose()` `#null`) et comme `BestScoreMainPhasePolicy` le fait déjà. Le genre
 * est lu de l'offre, jamais déduit du préfixe de l'identifiant.
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève :
 * finir la phase à la place du scénario serait la réponse inventée que la 1.9 refuse.
 *
 * <a id="son-nom"></a>
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`, `declared:play:…,pass`
 * ou `declared:none`), et c'est lui que `session_decisions.decided_by` consigne : deux scénarios différents ne
 * portent jamais la même étiquette.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : la file avance
 * à chaque `choose()`, donc une instance vaut pour une partie, et la résoudre à neuf à chaque pas
 * recommencerait la déclaration au premier rang — le câblage d'un siège déclaré est la 3.6.
 */
final class DeclaredMainPhasePolicy implements MainPhasePolicy
{
    private const KIND = AwaitingKind::Discretionary;

    public function __construct(private readonly DeclaredAnswers $answers)
    {
    }

    public function name(): string
    {
        return $this->answers->nameFor(self::KIND);
    }

    /**
     * @throws NoDeclaredAnswer         la déclaration ne répond plus à ce genre
     * @throws DeclaredAnswerNotOffered l'identifiant déclaré n'est pas dans l'offre de la vue
     */
    public function choose(MainPhaseView $view): ?string
    {
        $declared = $this->answers->next(self::KIND);
        $offered = $this->offered($view, $declared);

        return $offered->kind === MainPhaseActionKind::Pass ? null : $offered->id;
    }

    private function offered(MainPhaseView $view, string $declared): OfferedAction
    {
        foreach ($view->actions as $action) {
            if ($action->id === $declared) {
                return $action;
            }
        }

        throw DeclaredAnswerNotOffered::for(
            self::KIND,
            $declared,
            array_map(static fn (OfferedAction $action): string => $action->id, $view->actions),
        );
    }
}
