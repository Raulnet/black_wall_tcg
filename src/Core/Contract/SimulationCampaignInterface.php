<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Les **campagnes de simulations** d'un jeu — un contrat OPTIONNEL, de la forme de `DeckChainsInterface`
 * ([ADR 0897](../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).
 *
 * À ne pas confondre avec {@see CampaignInterface}, qui enchaîne des paires de decks et rend un rapport de débit.
 *
 * <a id="deux-reponses"></a>
 * **Ne pas l'implémenter est une réponse** : « ce jeu n'a pas de campagnes » n'est pas « ce jeu n'en a encore aucune »
 * ({@see \App\Core\Simulation\Service\SimulationCampaignService::campaigns()} rend `null`, puis une liste vide).
 *
 * <a id="core-ne-lit-pas"></a>
 * **Le Core transporte, il ne lit pas** : la configuration et la synthèse n'ont de clefs que pour le plugin.
 *
 * <a id="extension"></a>
 * **Ce que la suite y ajoute** : jouer une campagne — une configuration et une graine rendent une synthèse, son nombre
 * de parties et les réglages utilisés (cyberpunk E14/3.3).
 */
#[AutoconfigureTag('app.simulation_campaign')]
interface SimulationCampaignInterface
{
    /** Ce jeu a-t-il des campagnes ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Ce que le schéma du plugin refuse d'une configuration, une entrée par violation ; vide quand elle est valide.
     *
     * @param array<mixed> $configuration
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>
     */
    public function violations(array $configuration): array;
}
