<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/**
 * Le jeu a un moteur natif, et il ne répond pas ou répond hors de son contrat. Jamais « ce jeu n'en a pas » : cette
 * réponse-là est le `null` du service. Le message appartient au plugin, qui seul sait comment son moteur se démarre.
 */
class NativeGameEngineUnavailable extends \RuntimeException
{
}
