<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Contract\PipelineBreakdownInterface;
use App\Core\Contract\PipelineHealthInterface;
use App\Core\Deck\Health\DeckAnalysisFreshness;
use App\Core\Deck\Health\DeckAnalysisHealth;
use App\Repository\CardRepository;
use App\Repository\CardSetRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\GameRuleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /**
     * Écran d'accueil, archétype G (`docs/getdesign.md` §8.4) — une console, pas une page
     * d'atterrissage : « la seule personne qui ouvre cet écran est celle qui l'a construit,
     * et elle l'ouvre pour reprendre un travail ».
     *
     * D'où la nature des données ci-dessous : **que des chiffres réels, tous menant à leur
     * source**. Le bandeau n'a droit à ses 260 px que parce qu'il porte de l'état ; s'il ne
     * portait qu'un titre et un bouton, ce serait le jumbotron que §8.4 remplace.
     *
     * **Les deux sources de santé sont distinctes et le restent.** Le plugin répond de sa
     * chaîne hors ligne (CardAst, couverture KPI) ; le Core répond de ce qu'il stocke lui-même
     * (les analyses, la ligne de base du corpus). Les fusionner derrière une seule interface
     * aurait obligé le plugin à connaître `DeckAnalyse`, ou le Core à connaître le CardAst.
     *
     * Rien n'est recalculé ici : chaque chiffre est lu, soit en base, soit dans un journal
     * qu'une commande a écrit. Un accueil qui relance un pipeline est un accueil qu'on
     * n'ouvre plus.
     *
     * **Un SECOND contrat de plugin depuis la task-49** (`PipelineBreakdownInterface`), et il
     * répond à l'autre question : `checks()` dit « où en est cette chose », `breakdowns()` dit
     * « de quoi ce chiffre est-il fait ». Les fusionner aurait demandé à `HealthCheck` de
     * porter des lignes — donc à tout lecteur d'une ligne de santé de savoir qu'elle peut en
     * cacher neuf.
     */
    #[Route('/', name: 'app_home')]
    public function index(
        CardRepository $cardRepository,
        CardSetRepository $cardSetRepository,
        DeckRepository $deckRepository,
        GameRepository $gameRepository,
        GameRuleRepository $ruleRepository,
        PipelineHealthInterface $pipelineHealth,
        PipelineBreakdownInterface $pipelineBreakdown,
        DeckAnalysisHealth $analysisHealth,
        DeckAnalysisFreshness $freshness,
    ): Response {
        $games = $gameRepository->findAllOrderedByName();
        $ruleCounts = $ruleRepository->countGroupedByGame();
        $survey = $freshness->survey();

        // Dernier rapport de campagne (task 4.3) — lu depuis le fichier, jamais recalculé
        $campaignPath = $this->getParameter('kernel.project_dir') . '/var/campaign-latest.json';
        $campaign = is_file($campaignPath)
            ? json_decode((string) file_get_contents($campaignPath), true)
            : null;

        return $this->render('home/index.html.twig', [
            'campaign' => $campaign,
            // Un seul jeu chargé : c'est le contexte de l'écran. Plusieurs : l'accueil ne
            // choisit pas à la place de l'utilisateur et n'affiche aucun jeu courant.
            'game' => count($games) === 1 ? $games[0] : null,
            'games' => $games,
            'cardCount' => $cardRepository->count([]),
            'cardSetCount' => count($cardSetRepository->findAll()),
            'deckCount' => array_sum($deckRepository->countGroupedByGame()),
            'analysedDeckCount' => $deckRepository->countAnalysed(),
            'analysis' => $survey,
            'ruleCount' => array_sum($ruleCounts),
            'ruleCounts' => $ruleCounts,
            'recentDecks' => $deckRepository->findRecentlyAnalysed(4),
            'health' => [...$analysisHealth->checks($survey), ...$pipelineHealth->checks()],
            'breakdowns' => $pipelineBreakdown->breakdowns(),
        ]);
    }
}
