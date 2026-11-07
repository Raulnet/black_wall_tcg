<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Evaluation\Term;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le **contexte de jeu** d'un siège : les termes qu'il peut évaluer de ce qu'il voit, et rien
 * d'autre — le contrat `PlayGame` de la guideline IA coach, nommé par l'ADR 0166 (⚖️ n°6).
 *
 * <a id="ce-quil-lit"></a>
 * ## Ce qu'il lit, et qui l'appelle
 *
 * La ligne `PlayGame` de la table de `docs/guideline-ia-coach.md` §2.1, mot pour mot :
 *
 * | Contexte | Ce qu'il lit | Qui l'appelle |
 * |---|---|---|
 * | **`PlayGame`** | la vue du siège, sa decklist, la decklist adverse si la case est cochée, la Connaissance, la Projection | le siège CPU en partie ; le coach en revue au niveau du joueur |
 *
 * Le contexte d'analyse, qui lit l'état complet, est un autre contrat et n'est **jamais**
 * accessible depuis celui-ci : la vue d'un siège ne contient pas ce que la règle lui cache.
 *
 * <a id="points-d-extension"></a>
 * ## Les points d'extension entrent par le plugin, jamais par un paramètre Core
 *
 * La **Connaissance** (ce que le siège a appris de l'adversaire, task D de l'étape E1) et la
 * **Projection** (étape E5) font partie de ce que le contexte lit, mais aucune n'est un paramètre
 * de cette méthode : l'implémentation du plugin les construit elle-même depuis la session et le
 * snapshot. Les ajouter ici obligerait le Core à connaître leur forme, qui est celle d'un jeu.
 *
 * <a id="core-ne-lit-pas"></a>
 * ## Le Core transporte, il ne lit pas
 *
 * Le contrat de {@see DeckChainsInterface} `#core-ne-lit-pas` : les **cases** cochées sont des
 * identifiants opaques du plugin (même contrat que `game_session_seats.behaviour`), et les noms,
 * échelles et raisons des {@see Term} rendus aussi. Ce que ce contrat fixe est *qu'*un jeu sait
 * évaluer ce qu'un siège voit et **la forme** de sa réponse, jamais son contenu.
 *
 * Un jeu qui n'implémente pas cette interface n'a pas de contexte de jeu **et ce n'est pas une
 * erreur** : Magic et Cyberpunk sont « règlement seul » (`.agent/plugin.md`). L'appelant demande
 * `supports()` avant tout.
 *
 * Une implémentation doit être **pure** : aucune persistance, aucune horloge, aucun aléa.
 */
#[AutoconfigureTag('app.play_game')]
interface PlayGameInterface
{
    /** Ce jeu sait-il construire le contexte de jeu d'un siège ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Les termes que ce siège peut évaluer de ce qu'il voit dans ce snapshot, avec ces cases cochées.
     *
     * Un terme que les cases ne permettent pas d'évaluer est rendu `unavailable` ou `refused` avec
     * sa raison, jamais omis en silence ni calculé sur une information que le siège ne voit pas.
     *
     * @param list<string> $boxes les identifiants de cases du plugin, cochées pour ce siège
     *
     * @return array<string, Term> clefé par {@see Term::$name}
     */
    public function playGame(GameSession $session, GameSnapshot $snapshot, int $seat, array $boxes): array;
}
