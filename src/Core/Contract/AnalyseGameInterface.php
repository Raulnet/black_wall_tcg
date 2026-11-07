<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Evaluation\Term;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le **contexte d'analyse** : les termes qu'un jeu sait évaluer de l'état complet d'une partie,
 * sans siège ni case — le contrat `AnalyseGame` de la guideline IA coach, nommé par l'ADR 0166
 * (⚖️ n°6). Le jumeau de {@see PlayGameInterface}, dont il est l'opposé exact.
 *
 * <a id="ce-quil-lit"></a>
 * ## Ce qu'il lit, et qui l'appelle
 *
 * La ligne `AnalyseGame` de la table de `docs/guideline-ia-coach.md` §2.1, mot pour mot :
 *
 * | Contexte | Ce qu'il lit | Qui l'appelle |
 * |---|---|---|
 * | **`AnalyseGame`** | l'état complet ; il fournit une vue de siège **par composition**, jamais par héritage | la revue de niveau 3, l'analyse de renforcement, la découverte par simulation |
 *
 * Ce contrat est **inaccessible depuis `Game/Decision/`** : « aucune classe de `Game/Decision/` ne
 * lit l'état complet ; `AnalyseGame` est inaccessible depuis le chemin de décision » (RFT-IA-001,
 * guideline §12), tenu par le test de frontière de la task 1.7. Un siège CPU qui décide lit
 * {@see PlayGameInterface}, jamais celui-ci.
 *
 * La **vue de siège** que ce contexte fournit se construit **par composition** — l'analyse porte une
 * vue de siège, elle n'en est pas une — **jamais par héritage** : un contexte d'analyse qui
 * étendrait le contexte de jeu (ou l'inverse) rendrait l'état complet joignable depuis le chemin de
 * décision par simple conversion de type.
 *
 * <a id="points-d-extension"></a>
 * ## Les points d'extension entrent par le plugin, jamais par un paramètre Core
 *
 * Ses appelants arrivent à l'étape E5 : la **revue de niveau 3**, l'**analyse de renforcement**, la
 * **découverte par simulation**. Aucun n'est un paramètre de cette méthode : l'implémentation du
 * plugin lit elle-même ce dont elle a besoin depuis la session et le snapshot. Les ajouter ici
 * obligerait le Core à connaître leur forme, qui est celle d'un jeu.
 *
 * <a id="core-ne-lit-pas"></a>
 * ## Le Core transporte, il ne lit pas
 *
 * Le contrat de {@see DeckChainsInterface} `#core-ne-lit-pas` : les noms, échelles et raisons des
 * {@see Term} rendus sont des identifiants opaques du plugin. Ce que ce contrat fixe est *qu'*un jeu
 * sait évaluer l'état complet et **la forme** de sa réponse, jamais son contenu.
 *
 * Un jeu qui n'implémente pas cette interface n'a pas de contexte d'analyse **et ce n'est pas une
 * erreur** : Magic et Cyberpunk sont « règlement seul » (`.agent/plugin.md`). L'appelant demande
 * `supports()` avant tout.
 *
 * Une implémentation doit être **pure** : aucune persistance, aucune horloge, aucun aléa.
 */
#[AutoconfigureTag('app.analyse_game')]
interface AnalyseGameInterface
{
    /** Ce jeu sait-il construire le contexte d'analyse d'une partie ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Les termes que ce jeu sait évaluer de l'état complet de ce snapshot — pas de siège, pas de cases.
     *
     * Un terme que l'état ne permet pas d'évaluer est rendu `unavailable` ou `refused` avec sa raison,
     * jamais omis en silence.
     *
     * @return array<string, Term> clefé par {@see Term::$name}
     */
    public function analyseGame(GameSession $session, GameSnapshot $snapshot): array;
}
