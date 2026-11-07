<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Target\OfferedTarget;
use App\Plugin\Riftbound\Game\Decision\Target\TargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\TargetView;

/**
 * **La 355.8 répondue par ce qu'un scénario a écrit** — la politique déclarée du genre `target`, la cinquième des
 * sept (fiches 2.5 → 2.11, guideline §9.1). Elle ne choisit rien : elle lit la prochaine réponse déclarée pour ce
 * genre et vérifie que le moteur l'offre.
 *
 * <a id="offre-verifiee"></a>
 * **L'identifiant déclaré doit être dans l'offre de la vue**, et il s'y cherche par égalité stricte sur
 * {@see OfferedTarget::$id} — `target:{stepIndex}:{instance}`, opaque, jamais découpé ni reconstruit. Hors de
 * l'offre, c'est {@see DeclaredAnswerNotOffered}, qui nomme le genre, l'identifiant et l'offre : une unité voisine
 * n'est jamais visée à la place de celle qu'on a écrite.
 *
 * <a id="une-declaration-par-cible"></a>
 * **Une déclaration par cible demandée, dans l'ordre où le moteur les demande.** La 355.5 fait choisir « une ou
 * plusieurs cibles », et ce moteur les demande **une à la fois** (`TargetView` `#un-pas`) : chaque question est une
 * vue, et chaque vue consomme une entrée de `DeclaredAnswers` pour ce genre. Une carte à six cibles (`Icathian
 * Rain`) se déclare donc par six identifiants consécutifs sous `target`, et aucun format composite n'est inventé —
 * c'est la liste d'identifiants que `opponent_answers.target` porte déjà (schéma 1.10).
 *
 * <a id="aucune-cible"></a>
 * **« S'arrêter là » est un identifiant comme un autre** : quand la carte dit « up to », la 355.13 met
 * `target:{stepIndex}:done` dans l'offre (`RiftboundTargetActions` `#done`), et l'interface ne rend jamais `null`
 * (`TargetPolicy::choose()` `#pas-de-null`) — il n'y a donc aucune traduction propre à ce genre : un scénario qui
 * vise moins de cibles que la carte n'en permet déclare le `done` offert, et la politique le rend tel quel.
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève : viser
 * la première unité du plateau à la place du scénario serait la réponse inventée que la 1.9 refuse.
 *
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`,
 * `declared:target:0:p1:…` ou `declared:none`), et c'est lui que `session_decisions.decided_by` consigne. Le genre
 * n'a pas de catalogue de noms — `RiftboundSeatPolicyResolver` construit `FirstLegalTargetPolicy` et
 * `BestScoreTargetPolicy` à la main —, donc l'inscription de celle-ci attend la 3.6, qui câble un siège déclaré.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : une instance vaut
 * pour une partie.
 */
final class DeclaredTargetPolicy implements TargetPolicy
{
    private const KIND = AwaitingKind::Target;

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
    public function choose(TargetView $view): string
    {
        $declared = $this->answers->next(self::KIND);

        foreach ($view->targets as $target) {
            if ($target->id === $declared) {
                return $target->id;
            }
        }

        throw DeclaredAnswerNotOffered::for(
            self::KIND,
            $declared,
            array_map(static fn (OfferedTarget $target): string => $target->id, $view->targets),
        );
    }
}
