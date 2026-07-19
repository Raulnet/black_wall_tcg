<?php

namespace App\Controller;

use App\Plugin\Riftbound\Game\Boardgame;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/game/{id}', name: 'app_game')]
    public function index(
        string $id
    ): Response {
        $boardGame = Boardgame::newDuel($id, 'Bob', 'Kevin', 123);

        return new JsonResponse($boardGame->jsonSerialize());
    }
}
