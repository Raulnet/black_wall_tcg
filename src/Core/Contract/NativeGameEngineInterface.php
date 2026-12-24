<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameRoute;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le **moteur natif** d'un jeu : un second moteur, hors du PHP, à qui l'on demande un pas, une réponse, une offre ou
 * une partie entière — un contrat OPTIONNEL, de la forme de `DeckChainsInterface`
 * ([ADR 0888](../../../docs/adr/0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md)).
 *
 * <a id="trois-reponses"></a>
 * **Trois réponses, jamais confondues** :
 *
 * - *ce jeu n'a pas de moteur natif* — aucun fournisseur ne le `supports()`, et
 *   {@see \App\Core\Simulation\Service\NativeGameEngineService::ask()} rend `null` ;
 * - *son moteur ne répond pas* — le fournisseur existe et lève {@see NativeGameEngineUnavailable} ;
 * - *la réponse servie* — un {@see NativeGameAnswer}, refus et défauts du moteur compris ; un plugin qui ne peut rien en
 *   faire lève {@see \App\Core\Simulation\Native\NativeGameEngineFailed}.
 *
 * <a id="core-ne-lit-pas"></a>
 * **Le Core transporte, il ne lit pas** : la requête et le contenu de la réponse sont des tableaux dont les clefs
 * appartiennent au plugin. Ce que le Core fixe est la liste fermée des routes et des issues — celle que tout moteur
 * natif partage —, jamais la forme d'un état ni le nom d'une action.
 *
 * Le moteur est **sans état** : une requête porte tout ce dont il a besoin, deux requêtes identiques rendent la même
 * réponse.
 */
#[AutoconfigureTag('app.native_game_engine')]
interface NativeGameEngineInterface
{
    /** Ce jeu a-t-il un moteur natif ? Comparé sur `Game::getSlug()`, sans interroger le moteur. */
    public function supports(Game $game): bool;

    /**
     * Pose une question au moteur et rend ce qu'il a répondu.
     *
     * @param array<string, mixed> $request le contenu de la route, propre au jeu
     *
     * @throws NativeGameEngineUnavailable le moteur ne répond pas, ou répond hors de son contrat
     */
    public function ask(NativeGameRoute $route, array $request): NativeGameAnswer;
}
