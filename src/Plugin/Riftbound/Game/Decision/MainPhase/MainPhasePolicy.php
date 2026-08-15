<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Ce qu'un siège CPU fait de sa Main Phase (410.1) — la moitié « répondeur » de l'attente
 * `discretionary`, et **la dernière des cinq à être écrite**.
 *
 * <a id="pourquoi-en-dernier"></a>
 * ## Pourquoi elle arrive après les quatre autres
 *
 * Les quatre premières politiques répondent à des fenêtres : quelque chose vient de se produire et
 * la règle demande « et vous ? ». Celle-ci répond à la seule attente qui ne suit rien — 316.5 ne
 * donne à la Main Phase **aucune structure**, un joueur y prend autant d'actions discrétionnaires
 * qu'il en est capable. Il n'y a donc pas de geste « par défaut » que la règle désigne, là où les
 * quatre autres en ont un (passer). C'est ce qui a fait rester `never_plays_a_card` si longtemps :
 * tant que rien ne remplissait ce vide, l'aveu était plus honnête qu'une politique inventée.
 *
 * Ce qui le remplit est un arbitrage rendu (⚖️ task-07, Raulnet, 2026-08-15) : le profil par défaut
 * `deck_plan` devient **actif**, avec des politiques délibérément simples et nommées pour ce
 * qu'elles font. Ce ne sont toujours pas des stratégies — voir `#aveu` sur la seule implémentation.
 *
 * <a id="point-d-insertion"></a>
 * **C'est le point d'insertion de la phase 3, et rien d'autre ne bougera.** `AiEngine`,
 * `BehaviorTree` et `CardScorer` (`.agent/ai.md`) remplaceront l'implémentation **derrière cette
 * interface** : ce qu'ils recevront est une `MainPhaseView`, ce qu'ils rendront est un identifiant
 * d'action, et `session_decisions.decided_by` portera leur nom au lieu du nom d'aveu. Le moteur de
 * pas, le journal et le contrat des deux moitiés n'ont aucune raison de changer ce jour-là.
 */
interface MainPhasePolicy extends NamedPolicy
{
    /**
     * L'identifiant de l'action à jouer, ou `null` pour **finir la phase** (305).
     *
     * <a id="null"></a>
     * **`null` et non l'identifiant de `pass`**, alors que la 305 est bien dans la liste. La
     * différence est celle entre « je ne veux plus rien faire » et « je choisis cette action-ci » :
     * l'appelant a besoin de la distinguer, parce que finir la phase est le seul geste qui rende la
     * main au moteur de tour, et fabriquer l'identifiant du Pass ici obligerait une politique à
     * connaître le format d'action que {@see OfferedAction} `#id-opaque` lui refuse justement.
     *
     * L'identifiant rendu doit venir de `$view->actions` — l'appelant le revérifie
     * (`RiftboundDiscretionaryAction`), et un identifiant inventé est un défaut de moteur, pas un
     * refus poli.
     */
    public function choose(MainPhaseView $view): ?string;
}
