<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/**
 * Le moteur natif a répondu dans son contrat, et sa réponse ne permet pas de continuer la partie : une route qu'il ne sert
 * pas encore, une requête qu'il rejette, une panne en jouant, un état que le contrat du jeu refuse. Ni
 * {@see NativeGameEngineUnavailable} — il répond — ni un refus de règle, qui est une réponse servie.
 *
 * Levée par le plugin, qui seul sait lire la réponse ; l'appelant n'a rien écrit quand il la reçoit.
 */
final class NativeGameEngineFailed extends \RuntimeException
{
}
