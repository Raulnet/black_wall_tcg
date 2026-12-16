<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * La bibliothèque `core-tcg` du designer — le socle commun des plateaux — montrée dans le thème du site.
 *
 * Ses deux pages sont un livrable de design recopié tel quel sous `public/design/core-tcg/` et servi
 * statiquement, comme les autres maquettes de `public/design/` : on ne les édite jamais. Cette vue ne
 * fait que les présenter et les cadrer ; aucune donnée n'est lue.
 *
 * La route est `/core-tcg` et non `/design/core-tcg` : le serveur intégré de PHP sert `public/` en
 * premier, et un chemin qui nomme un dossier existant n'atteindrait pas le contrôleur de façon fiable.
 */
final class DesignController extends AbstractController
{
    #[Route('/core-tcg', name: 'app_design_core_tcg', methods: ['GET'])]
    public function coreTcg(): Response
    {
        return $this->render('design/core_tcg.html.twig', [
            'docsUrl' => '/design/core-tcg/core-tcg-docs.html',
            'kitUrl' => '/design/core-tcg/core-tcg-kit.html',
        ]);
    }
}
