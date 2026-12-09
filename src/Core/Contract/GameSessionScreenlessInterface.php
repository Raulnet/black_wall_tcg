<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Un jeu dont les parties n'ont **pas encore d'écran** — un contrat OPTIONNEL, à côté des trois contrats de siège d'un
 * jeu jouable ([ADR 0686](../../../docs/adr/0686-new-game-est-masque-pour-cyberpunk-jusqu-a-son-plateau.md)).
 *
 * <a id="ce-qu-il-ferme"></a>
 * **Il ne ferme que l'écran de création** : le bouton « New game » de la page du jeu et de `/sessions`, et
 * `GET /games/{id}/sessions/new`, qui répond `404`. Les routes de l'API et la commande `{jeu}:game:init` restent
 * ouvertes, et `GameSessionService::supports()` ne change pas de sens : le jeu sait démarrer une partie, il n'a
 * simplement pas d'écran pour la montrer.
 *
 * <a id="deux-reponses"></a>
 * **Ne pas l'implémenter est la réponse par défaut** : un jeu sans fournisseur garde son écran, et c'est le cas de
 * tout jeu qui a son plateau. L'appelant demande
 * {@see \App\Core\Session\Service\GameSessionScreenService::hasScreen()}, jamais un slug.
 */
#[AutoconfigureTag('app.game_session_screenless')]
interface GameSessionScreenlessInterface
{
    /** Les parties de ce jeu sont-elles encore sans écran ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;
}
