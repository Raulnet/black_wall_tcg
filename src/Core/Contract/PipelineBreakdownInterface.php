<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Health\HealthBreakdown;

/**
 * Ce qu'un plugin sait RÉPARTIR de sa chaîne hors ligne, pour l'écran d'accueil (§8.4).
 *
 * Le pendant de {@see PipelineHealthInterface}, et non son remplacement : celui-là répond
 * « où en est cette chose », celui-ci « de quoi ce chiffre est-il fait ». Les fusionner aurait
 * demandé à `HealthCheck` de porter des lignes, donc à tout lecteur d'une ligne de santé de
 * savoir qu'elle peut en cacher neuf.
 *
 * **Le Core ne lit rien de ce qui traverse** : un titre, un résumé, des libellés et des
 * comptes. Ce qu'un motif de refus veut dire est l'affaire du plugin — le Core ne sait pas ce
 * qu'est un CardAst, et c'est ce qui permet à un second jeu d'en fournir un tout autre.
 *
 * **Résolution par jeu non implémentée**, exactement comme pour l'autre contrat : il n'existe
 * qu'une implémentation, donc l'autowiring suffit, et le jour où un second plugin en fournit
 * une, ce point d'injection devient un service locator indexé par `Game::getSlug()`.
 */
interface PipelineBreakdownInterface
{
    /**
     * Les tableaux, dans l'ordre d'affichage.
     *
     * Ne lève **pas** quand la mesure n'a jamais été prise : un dépôt fraîchement cloné n'a
     * pas de `var/`, et §14.3 veut là un tableau vide portant sa commande, pas une erreur 500.
     *
     * Lève, en revanche, quand la mesure est **illisible** : une répartition à moitié lue
     * afficherait des comptes faux sans le dire, et un chiffre faux sur cet écran est pire
     * qu'un écran absent.
     *
     * @return HealthBreakdown[]
     */
    public function breakdowns(): array;
}
