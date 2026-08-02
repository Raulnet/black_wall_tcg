<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Health\HealthCheck;

/**
 * Ce qu'un plugin sait dire de l'état de sa chaîne hors ligne, pour l'écran d'accueil
 * (`getdesign.md` §8.4 : « un état qui se dégrade doit être vu sans le chercher »).
 *
 * Passe par un contrat parce que le contrôleur d'accueil est générique et que le Core ne
 * connaît jamais une classe concrète de plugin (`.agent/architecture.md`) : ce que Riftbound
 * mesure — corpus CardAst résolu, `schemaVersion`, rejets du journal de génération — n'a
 * aucun sens pour un autre jeu, alors que « des lignes d'état, avec une sévérité et une
 * action » en a pour tous.
 *
 * **Résolution par jeu non implémentée** : il n'existe qu'une implémentation, donc
 * l'autowiring suffit. Le jour où un second plugin en fournit une, ce point d'injection doit
 * devenir un service locator indexé par `Game::getSlug()` — c'est le même schéma que les
 * templates `deck/{slug}/cards.html.twig`, et le remplacer par un `if` sur le slug serait la
 * fuite de logique de jeu que `.agent/plugin.md` interdit.
 */
interface PipelineHealthInterface
{
    /**
     * Les lignes d'état, dans l'ordre d'affichage.
     *
     * Ne lève pas quand les artefacts sont absents : un dépôt fraîchement cloné n'a aucun
     * CardAst (ils ne sont pas versionnés), et §14.3 veut là une ligne actionnable portant
     * la commande à lancer, pas une erreur 500.
     *
     * @return HealthCheck[]
     */
    public function checks(): array;
}
