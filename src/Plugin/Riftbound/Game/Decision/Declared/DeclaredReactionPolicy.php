<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Reaction\OfferedReaction;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionActionKind;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView;

/**
 * **La fenêtre de Reactions (359.3.c, 338.1) jouée par ce qu'un scénario a écrit** — la politique déclarée du
 * genre `reaction`, la troisième des sept (fiches 2.5 → 2.11, guideline §9.1). Elle ne choisit rien : elle lit
 * la prochaine réponse déclarée pour ce genre et vérifie que le moteur l'offre.
 *
 * <a id="offre-verifiee"></a>
 * **L'identifiant déclaré doit être dans l'offre de la vue**, et il s'y cherche par égalité stricte sur
 * {@see OfferedReaction::$id} — opaque, jamais découpé ni reconstruit. La passe y est comme les autres gestes,
 * sous l'identifiant que le moteur exécute (`chain:pass_priority`, `RiftboundTurnActions::forReactionWindow()`),
 * donc un scénario déclare la passe comme il déclare une Reaction. Hors de l'offre, c'est
 * {@see DeclaredAnswerNotOffered}, qui nomme le genre, l'identifiant et l'offre.
 *
 * <a id="la-338-1-b"></a>
 * **Déclarer la passe rend la parole** : quand le geste retrouvé est de genre {@see ReactionActionKind::Pass},
 * `choose()` rend `null` et non son identifiant, comme l'interface le demande (`ReactionPolicy::choose()`
 * `#null`) et comme `PassAlwaysPolicy` et `BestScoreReactionPolicy` le font déjà. Le genre est lu de l'offre,
 * jamais déduit du préfixe de l'identifiant.
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève :
 * passer à la place du scénario serait la réponse inventée que la 1.9 refuse.
 *
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`,
 * `declared:play:…,chain:pass_priority` ou `declared:none`), et c'est lui que `session_decisions.decided_by`
 * consigne ; `ReactionPolicyCatalog::fromName()` le relit.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : une instance
 * vaut pour une partie — le câblage d'un siège déclaré est la 3.6.
 */
final class DeclaredReactionPolicy implements ReactionPolicy
{
    private const KIND = AwaitingKind::Reaction;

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
    public function choose(ReactionView $view): ?string
    {
        $declared = $this->answers->next(self::KIND);
        $offered = $this->offered($view, $declared);

        return $offered->kind === ReactionActionKind::Pass ? null : $offered->id;
    }

    private function offered(ReactionView $view, string $declared): OfferedReaction
    {
        foreach ($view->actions as $action) {
            if ($action->id === $declared) {
                return $action;
            }
        }

        throw DeclaredAnswerNotOffered::for(
            self::KIND,
            $declared,
            array_map(static fn (OfferedReaction $action): string => $action->id, $view->actions),
        );
    }
}
