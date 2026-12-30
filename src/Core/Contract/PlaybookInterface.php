<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Deck\Playbook\PlaybookRefused;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le **livre** d'un jeu, en lecture : le playbook d'une liste de deck, et un play à travers les listes (cyberpunk
 * E17/4.2). Un contrat OPTIONNEL, de la forme de {@see DeckChainsInterface}.
 *
 * **Ne pas l'implémenter est une réponse** : « ce jeu ne sert pas de livre » n'est pas « cette liste n'a pas de
 * playbook », que le plugin dit par un {@see PlaybookRefused}.
 *
 * **Le Core transporte, il ne lit pas** : le nom d'une liste, celui d'un play, la question et la réponse n'ont de sens
 * que pour le plugin.
 */
#[AutoconfigureTag('app.playbook')]
interface PlaybookInterface
{
    /** Ce jeu sert-il un livre ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Le playbook d'une liste, ou la part que la question en demande.
     *
     * @param array<array-key, mixed> $question les paramètres de la requête, tels quels : le plugin les juge tous
     *
     * @return array<string, mixed>
     *
     * @throws PlaybookRefused
     */
    public function playbook(string $list, array $question): array;

    /**
     * Un play, et ce que chaque liste du livre en dit.
     *
     * @param string $play ce qui désigne un play de ce jeu dans une adresse
     *
     * @return array<string, mixed>
     *
     * @throws PlaybookRefused
     */
    public function play(string $play): array;
}
