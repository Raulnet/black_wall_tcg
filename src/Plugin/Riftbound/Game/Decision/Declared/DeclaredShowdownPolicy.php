<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\OfferedShowdownAction;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownActionKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView;

/**
 * **La fenêtre d'un Showdown (347) jouée par ce qu'un scénario a écrit** — la politique déclarée du genre
 * `showdown`, la quatrième des sept (fiches 2.5 → 2.11, guideline §9.1). Elle ne choisit rien : elle lit la
 * prochaine réponse déclarée pour ce genre et vérifie que le moteur l'offre.
 *
 * <a id="offre-verifiee"></a>
 * **L'identifiant déclaré doit être dans l'offre de la vue**, et il s'y cherche par égalité stricte sur
 * {@see OfferedShowdownAction::$id} — opaque, jamais découpé ni reconstruit. La passe du Focus y est comme les
 * autres gestes, sous l'identifiant que le moteur exécute (`showdown:pass_focus`,
 * `RiftboundTurnActions::forShowdown()`), donc un scénario déclare la passe comme il déclare une carte ; un tap
 * `add:` offert (430.3) se déclare et se rend de même. Hors de l'offre, c'est {@see DeclaredAnswerNotOffered},
 * qui nomme le genre, l'identifiant et l'offre.
 *
 * <a id="la-347-2"></a>
 * **Déclarer la passe rend le Focus** : quand le geste retrouvé est de genre {@see ShowdownActionKind::Pass},
 * `choose()` rend `null` et non son identifiant, comme l'interface le demande (`ShowdownPolicy::choose()`
 * `#null`) et comme `PassFocusAlwaysPolicy` le fait déjà. Le genre est lu de l'offre, jamais déduit du préfixe
 * de l'identifiant (`ShowdownActionKind` `#trois-comme-la-338-1`).
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève :
 * passer le Focus à la place du scénario serait la réponse inventée que la 1.9 refuse.
 *
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`,
 * `declared:play:…,showdown:pass_focus` ou `declared:none`), et c'est lui que `session_decisions.decided_by`
 * consigne ; `ShowdownPolicyCatalog::fromName()` le relit.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : une instance
 * vaut pour une partie — le câblage d'un siège déclaré est la 3.6.
 */
final class DeclaredShowdownPolicy implements ShowdownPolicy
{
    private const KIND = AwaitingKind::Showdown;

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
    public function choose(ShowdownView $view): ?string
    {
        $declared = $this->answers->next(self::KIND);
        $offered = $this->offered($view, $declared);

        return $offered->kind === ShowdownActionKind::Pass ? null : $offered->id;
    }

    private function offered(ShowdownView $view, string $declared): OfferedShowdownAction
    {
        foreach ($view->actions as $action) {
            if ($action->id === $declared) {
                return $action;
            }
        }

        throw DeclaredAnswerNotOffered::for(
            self::KIND,
            $declared,
            array_map(static fn (OfferedShowdownAction $action): string => $action->id, $view->actions),
        );
    }
}
