<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

use App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * **La fenêtre de Reactions décidée par un score** (338.1) — la quatrième politique de ce moteur qui
 * juge, après la Main Phase, la cible et la défausse.
 *
 * <a id="le-meme-scoreur"></a>
 * ## Le MÊME `ActionScoring` et les mêmes lectures, et c'est ce qui la rend comparable
 *
 * Elle ne contient aucun littéral numérique : les poids sont **injectés** ({@see SeatWeights}) et
 * viennent de `heuristic_weights`, ce que `.agent/ai.md` exige de toute politique qui note. Ce qui
 * change d'un profil à l'autre est la table de poids, jamais une ligne de ce fichier.
 *
 * **Elle voit une lecture de plus que ses trois sœurs**, et une seule :
 * {@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature::AnswersOpponent}
 * `#pourquoi-une-neuvieme`, posée par `RiftboundActionFeatures::forReactionWindow()`. Les huit
 * autres décrivent l'objet touché et disent donc de `Discipline` exactement ce qu'elles en disent en
 * Main Phase — sans la neuvième, un score dans cette fenêtre aurait été un score de Main Phase
 * rejoué sous un autre nom.
 *
 * <a id="passer"></a>
 * ## Passer est un score de zéro, et ce n'est pas un cas particulier
 *
 * La 338.1.b est dans l'offre comme les autres, et elle ne porte **aucune** lecture — il n'y a pas
 * d'objet à lire. Son score est donc `0.0`, et la politique rend la parole exactement quand toutes
 * les réponses notent zéro ou moins. C'est ce qui rend un poids négatif exprimable : « répondre est
 * pire que ne rien faire » devient une opinion qu'un vecteur mesuré peut porter, là où
 * {@see PassAlwaysPolicy} `#aveu` la porte sans l'avoir mesurée et {@see FirstReactionPolicy}
 * `#aveu` porte son contraire.
 *
 * **`null` est rendu quand la 338.1.b gagne**, jamais son identifiant : la distinction que
 * {@see ReactionPolicy::choose()} `#null` impose, et elle reste vraie ici — passer est le seul geste
 * qui fasse avancer le cycle FEPR (339).
 *
 * <a id="pas-le-defaut"></a>
 * **Elle n'est PAS le défaut** (⚖️ n°4 de la task-74) : `deck_plan` garde `pass_always` tant qu'une
 * politique qui joue ne bat pas l'aveu sur les deux paires de mesure, la règle de
 * l'[ADR 0044](../../../../../../docs/adr/0044-le-defaut-de-main-phase-active.md). Ce qui existe ici
 * est un profil **nommé** qu'une mesure peut opposer aux deux aveux —
 * `docs/tasks/task-74-un-siege-cpu-qui-reagit.md#mesures`.
 */
final readonly class BestScoreReactionPolicy implements ReactionPolicy, ScoringPolicy
{
    public function __construct(
        private ActionScoring $scoring,
        private SeatWeights $weights,
    ) {
    }

    public function name(): string
    {
        return $this->weights->decidedBy();
    }

    public function choose(ReactionView $view): ?string
    {
        $best = $this->scoring->best($view->candidates());

        // La 338.1.b est offerte comme les autres, et la rendre par son identifiant ferait exécuter
        // un `chain:pass_priority` là où l'appelant attend « rendre la parole »
        // (`ReactionPolicy::choose()` `#null`).
        if ($best === null || $view->kindOf($best) === ReactionActionKind::Pass) {
            return null;
        }

        return $best;
    }

    public function explain(array $candidates): array
    {
        return $this->scoring->explain($candidates);
    }
}
