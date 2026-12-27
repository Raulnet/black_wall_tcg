<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\SimulationCampaignRefused;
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
 */
#[AutoconfigureTag('app.simulation_campaign')]
interface SimulationCampaignInterface
{
    /** Ce jeu a-t-il des campagnes ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Ce que le plugin refuse d'une configuration, une entrée par violation : son schéma, puis ce qu'elle nomme et qui
     * n'existe pas. Vide quand elle peut se jouer.
     *
     * @param array<mixed> $configuration
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>
     */
    public function violations(array $configuration): array;

    /**
     * Les réglages de la machine que le moteur du jeu applique en ce moment : ce qu'une campagne recopie en partant.
     *
     * @param float $timeout l'attente acceptée, en secondes : occupé par une campagne, le moteur peut tarder
     *
     * @return array<string, mixed>
     *
     * @throws NativeGameEngineUnavailable
     */
    public function settings(float $timeout): array;

    /**
     * Ce que le plugin refuse des réglages qu'on veut écrire pour ce jeu, une entrée par violation. Vide quand son
     * moteur les lira ; ils sont alors complets, chaque clef écrite.
     *
     * @param array<mixed> $settings
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>
     */
    public function settingsViolations(array $settings): array;

    /**
     * Deux synthèses de ce jeu côte à côte, dans les clefs du plugin. Aucune n'est la référence de l'autre, et ce que
     * l'une n'a pas compté est dit, jamais rendu comme un zéro.
     *
     * @param array<string, mixed> $one
     * @param array<string, mixed> $other
     *
     * @return array<string, mixed>
     */
    public function compare(array $one, array $other): array;

    /**
     * Ce qu'une campagne finie montre d'un coup de sa synthèse : le jeu en retire ce qui est trop gros pour l'être, qu'il
     * sert par une route à lui. La synthèse stockée reste entière.
     *
     * @param array<string, mixed> $synthesis
     *
     * @return array<string, mixed>
     */
    public function shown(array $synthesis): array;

    /**
     * Joue la campagne entière et rend sa synthèse, que le plugin a vérifiée. N'écrit rien : la même configuration et
     * la même graine rendent la même synthèse, à l'octet, sous les mêmes réglages.
     *
     * @param array<string, mixed> $configuration
     * @param array<string, mixed> $settings      ceux que la campagne a recopiés ({@see settings()}) : jamais relus ici, un
     *                                            réglage changé depuis ne change pas une campagne rejouée
     * @param float                $timeout       l'attente acceptée, en secondes : la réponse n'arrive qu'à la fin
     * @param CampaignProgress|null $progress     à qui dire où elle en est pendant qu'elle se joue ; `null`, personne.
     *                                            Un jeu dont le moteur ne le sait pas ne lui dit rien
     *
     * @throws SimulationCampaignRefused   la configuration ou une liste est refusée
     * @throws NativeGameEngineUnavailable le moteur ne répond pas, ou pas à temps
     * @throws NativeGameEngineFailed      il a échoué, ou sa synthèse ne tient pas
     */
    public function play(
        array $configuration,
        int $seed,
        array $settings,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): PlayedCampaign;
}
