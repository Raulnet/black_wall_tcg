<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/** `source.kind` de `Scenario.schema.json` : une fiche du dépôt, un livre, ou une VOD. */
enum ScenarioSourceKind: string
{
    case Sheet = 'sheet';
    case Book = 'book';
    case Vod = 'vod';
}
