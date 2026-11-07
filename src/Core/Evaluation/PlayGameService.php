<?php

declare(strict_types=1);

namespace App\Core\Evaluation;

use App\Core\Contract\PlayGameInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du contexte de jeu : il trouve le plugin d'un jeu et lui pose la
 * question — la forme exacte de `MechanicsBacklogService`, dont il reprend la seule subtilité.
 *
 * **Deux réponses distinctes, jamais confondues** : `supports()` dit si le jeu sait construire le
 * contexte de jeu d'un siège, `playGame()` dit ce qu'il répond. Un jeu sans contexte de jeu et un
 * jeu dont le contexte n'aurait aucun terme à rendre rendraient tous deux un tableau vide et
 * disent le contraire l'un de l'autre — c'est le piège que `CardLegalityResolver` évite en
 * demandant d'abord si le format existe.
 *
 * **Le Core transporte, il ne lit pas** ({@see \App\Core\Contract\DeckChainsInterface}, ancre
 * `#core-ne-lit-pas`) : les cases cochées passent telles quelles au plugin, et les {@see Term}
 * rendus reviennent tels quels à l'appelant — ce service n'ouvre ni un nom, ni une valeur, ni un
 * statut.
 *
 * **Rien n'est stocké et rien n'est mis en cache** : un contexte de jeu se dérive du snapshot,
 * donc il est toujours celui de l'état qu'on lui présente.
 */
final readonly class PlayGameService
{
    /**
     * @param iterable<PlayGameInterface> $providers un par jeu qui sait construire le contexte de
     *                                               jeu d'un siège, tagué par l'`AutoconfigureTag`
     *                                               du contrat
     */
    public function __construct(
        #[AutowireIterator('app.play_game')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu sait-il construire le contexte de jeu d'un siège ? */
    public function supports(Game $game): bool
    {
        return $this->resolve($game) !== null;
    }

    /**
     * Les termes que ce siège peut évaluer de ce qu'il voit, ou `null` quand le plugin du jeu de
     * cette session n'a pas de contexte de jeu.
     *
     * `null` et `[]` ne se remplacent pas : le premier, rendu par le Core, est « ce jeu n'a pas de
     * contexte de jeu » ; le second, rendu par un plugin, serait « aucun terme », qui est une
     * réponse du jeu. Une session rattachée à aucun jeu n'a aucun plugin à interroger et rend
     * `null` pour la même raison — la forme de `DeckChainsService`.
     *
     * @param list<string> $boxes les identifiants de cases du plugin, cochées pour ce siège
     *
     * @return array<string, Term>|null clefé par {@see Term::$name}
     */
    public function playGame(GameSession $session, GameSnapshot $snapshot, int $seat, array $boxes): ?array
    {
        $game = $session->getGame();
        if ($game === null) {
            return null;
        }

        return $this->resolve($game)?->playGame($session, $snapshot, $seat, $boxes);
    }

    private function resolve(Game $game): ?PlayGameInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
