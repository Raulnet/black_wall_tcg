<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use DateTimeImmutable;

/**
 * **La bande de référence d'une position : une lecture HUMAINE, son lecteur et sa date** (task E3/1.18, ⚖️ E3-9 de
 * l'ADR 0169, ADR 0172) — `reference_band` de `Scenario.schema.json` 2.
 *
 * C'est la donnée que le test d'accord lit (Q17, ⚖️ n°8 ; le rapport des tasks 2.19 et 4.3) : une position classée à
 * la main dans une {@see PertinenceBand}, puis relue par une seconde personne ({@see SecondReading}). Tant que la
 * seconde lecture manque, `$secondReader` est `null` et le test d'accord est en attente — **jamais** une relecture
 * différée par le même lecteur, que l'objet refuse (`same_reader`).
 */
final readonly class ReferenceBand
{
    public function __construct(
        public PertinenceBand $band,
        public string $reader,
        public DateTimeImmutable $readAt,
        public ?SecondReading $secondReader = null,
    ) {
        ScenarioGuard::text($reader, 'reference_band.reader');
        if ($secondReader !== null && trim($secondReader->name) === trim($reader)) {
            throw InvalidScenario::sameReader($secondReader->name);
        }
    }

    /** Les deux lectures sont-elles là — la condition pour que la position compte dans le test d'accord. */
    public function isReviewed(): bool
    {
        return $this->secondReader !== null;
    }
}
