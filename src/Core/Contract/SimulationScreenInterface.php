<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Ce qu'un jeu apporte aux **écrans de ses campagnes de simulations** (`/games/{id}/simulations`, cyberpunk E14/5.1) —
 * un contrat OPTIONNEL, à côté de {@see SimulationCampaignInterface}.
 *
 * <a id="le-partage"></a>
 * **Le Core porte les écrans, le jeu leur contenu** : la liste, l'état d'une campagne, son lancement, les refus placés
 * à côté des champs et les réglages écrits ou appliqués sont communs ; les champs d'une configuration, la lecture
 * d'une synthèse et celle d'une comparaison sont au jeu, puisque le Core ne lit ni l'une ni l'autre.
 *
 * <a id="sans-fournisseur"></a>
 * **Ne pas l'implémenter est une réponse** : le jeu n'a pas ces écrans (`404`), son API et sa commande restent.
 */
#[AutoconfigureTag('app.simulation_screen')]
interface SimulationScreenInterface
{
    /** Ce jeu a-t-il ces écrans ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * L'adresse du module JavaScript du jeu, sous `public/`. Ce qu'il exporte est écrit dans
     * `public/js/simulation/game.js`, le seul module commun qui le charge.
     */
    public function module(): string;

    /**
     * Les feuilles de style que le module du jeu demande, sous `public/`, dans l'ordre de leur chargement ; aucune, c'est
     * une liste vide : le thème suffit.
     *
     * @return list<string>
     */
    public function stylesheets(): array;

    /** Le gabarit Twig des champs d'une configuration, inclus dans le formulaire commun. */
    public function configurationTemplate(): string;

    /** Le gabarit Twig des champs des réglages de la machine, inclus dans le formulaire commun. */
    public function settingsTemplate(): string;

    /**
     * Les variables de {@see configurationTemplate()} : les choix que la validation du jeu accepte.
     *
     * @return array<string, mixed>
     */
    public function choices(Game $game): array;

    /**
     * De quoi écrire en toutes lettres ce que les synthèses désignent par un identifiant ; passé au module sans être lu.
     *
     * @return array<string, mixed>
     */
    public function names(Game $game): array;
}
