<?php

declare(strict_types=1);

namespace App\Twig;

use App\Repository\GameRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Alimente le sélecteur de jeu de la navbar (`getdesign.md` §9.1).
 *
 * Le sélecteur est présent sur **tous** les écrans — c'est sa raison d'être : « la liste des
 * decks » n'a aucun sens hors d'un jeu, et si le contexte n'est pas visible en permanence on
 * finit par importer un deck dans le mauvais jeu (§8.2). Le faire passer par les données de
 * chaque contrôleur reviendrait à répéter la même ligne dans chacun, et à l'oublier au
 * premier contrôleur ajouté.
 *
 * `is_safe` n'est pas utilisé : la fonction renvoie des entités, pas du HTML.
 */
final class NavigationExtension extends AbstractExtension
{
    public function __construct(private readonly GameRepository $gameRepository)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('available_games', $this->availableGames(...)),
        ];
    }

    /**
     * Les jeux proposés par le sélecteur.
     *
     * Une requête par page rendue, sur une table qui contient une ligne — la mettre en cache
     * coûterait plus de code qu'elle n'en économise, et une invalidation à se rappeler.
     *
     * @return \App\Core\Game\Entity\Game[]
     */
    public function availableGames(): array
    {
        return $this->gameRepository->findAllOrderedByName();
    }
}
