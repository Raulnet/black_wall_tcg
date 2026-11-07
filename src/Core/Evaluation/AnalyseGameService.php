<?php

declare(strict_types=1);

namespace App\Core\Evaluation;

use App\Core\Contract\AnalyseGameInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du contexte d'analyse : il trouve le plugin d'un jeu et lui pose la
 * question — la forme exacte de `MechanicsBacklogService` et de son jumeau {@see PlayGameService},
 * dont il reprend la seule subtilité.
 *
 * **Hors du chemin de décision** (RFT-IA-001, `docs/guideline-ia-coach.md` §12) : « aucune classe de
 * `Game/Decision/` ne lit l'état complet ; `AnalyseGame` est inaccessible depuis le chemin de
 * décision ». Ce service est l'un des trois noms qu'aucun fichier de
 * `src/Plugin/Riftbound/Game/Decision/` ne doit écrire, et `DecisionAnalysisBoundaryTest` (task 1.7)
 * le tient en lisant la source. Ses appelants sont la revue de niveau 3, l'analyse de renforcement
 * et la découverte par simulation (étape E5) ; un siège CPU qui décide passe par
 * {@see PlayGameService}, jamais par celui-ci.
 *
 * **Deux réponses distinctes, jamais confondues** : `supports()` dit si le jeu sait construire le
 * contexte d'analyse d'une partie, `analyseGame()` dit ce qu'il répond. Un jeu sans contexte
 * d'analyse et un jeu dont l'analyse n'aurait aucun terme à rendre rendraient tous deux un tableau
 * vide et disent le contraire l'un de l'autre — c'est le piège que `CardLegalityResolver` évite en
 * demandant d'abord si le format existe.
 *
 * **Le Core transporte, il ne lit pas** ({@see \App\Core\Contract\DeckChainsInterface}, ancre
 * `#core-ne-lit-pas`) : les {@see Term} rendus reviennent tels quels à l'appelant — ce service
 * n'ouvre ni un nom, ni une valeur, ni un statut.
 *
 * **Rien n'est stocké et rien n'est mis en cache** : un contexte d'analyse se dérive du snapshot,
 * donc il est toujours celui de l'état qu'on lui présente.
 */
final readonly class AnalyseGameService
{
    /**
     * @param iterable<AnalyseGameInterface> $providers un par jeu qui sait construire le contexte
     *                                                  d'analyse d'une partie, tagué par
     *                                                  l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.analyse_game')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu sait-il construire le contexte d'analyse d'une partie ? */
    public function supports(Game $game): bool
    {
        return $this->resolve($game) !== null;
    }

    /**
     * Les termes que le jeu de cette session sait évaluer de l'état complet de ce snapshot, ou
     * `null` quand son plugin n'a pas de contexte d'analyse.
     *
     * `null` et `[]` ne se remplacent pas : le premier, rendu par le Core, est « ce jeu n'a pas de
     * contexte d'analyse » ; le second, rendu par un plugin, serait « aucun terme », qui est une
     * réponse du jeu. Une session rattachée à aucun jeu n'a aucun plugin à interroger et rend
     * `null` pour la même raison — la forme de `DeckChainsService`.
     *
     * @return array<string, Term>|null clefé par {@see Term::$name}
     */
    public function analyseGame(GameSession $session, GameSnapshot $snapshot): ?array
    {
        $game = $session->getGame();
        if ($game === null) {
            return null;
        }

        return $this->resolve($game)?->analyseGame($session, $snapshot);
    }

    private function resolve(Game $game): ?AnalyseGameInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
