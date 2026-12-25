<?php

declare(strict_types=1);

namespace App\Core\Simulation;

/** Le plugin refuse la configuration d'une campagne : aucune partie n'a été jouée. Une entrée par ligne refusée. */
final class SimulationCampaignRefused extends \RuntimeException
{
    /** @param non-empty-list<array{path: string, schema: string, message: string, type?: string}> $violations */
    public function __construct(public readonly array $violations)
    {
        parent::__construct(implode("\n", array_map(
            static fn (array $violation): string => $violation['path'].' : '.$violation['message'],
            $violations,
        )));
    }
}
