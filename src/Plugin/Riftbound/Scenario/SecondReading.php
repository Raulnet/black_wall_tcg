<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use DateTimeImmutable;

/**
 * `reference_band.second_reader` de `Scenario.schema.json` 2 (task E3/1.18) : la lecture d'une SECONDE personne, que
 * Raulnet nomme (Q17) — son nom, la bande où elle place la position, et sa date. Les deux bandes ne sont pas
 * comparées ici : l'écart de plus d'un point est la mesure du rapport d'accord (2.19, 4.3), pas un refus.
 */
final readonly class SecondReading
{
    public function __construct(
        public string $name,
        public PertinenceBand $band,
        public DateTimeImmutable $readAt,
    ) {
        ScenarioGuard::text($name, 'reference_band.second_reader.name');
    }
}
