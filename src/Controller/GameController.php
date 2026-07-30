<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Game\Entity\Game;
use App\Repository\CardSetRepository;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/games')]
final class GameController extends AbstractController
{
    #[Route('', name: 'app_game_index', methods: ['GET'])]
    public function index(GameRepository $gameRepository): Response
    {
        return $this->render('game/index.html.twig', [
            'games' => $gameRepository->findAllOrderedByName(),
        ]);
    }

    #[Route('/{id}', name: 'app_game_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Game $game, CardSetRepository $cardSetRepository): Response
    {
        return $this->render('game/show.html.twig', [
            'game' => $game,
            'cardSets' => $cardSetRepository->findByGameOrderedByName($game),
        ]);
    }
}