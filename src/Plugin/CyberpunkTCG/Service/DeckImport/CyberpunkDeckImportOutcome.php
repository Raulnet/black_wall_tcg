<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

/** What importing one Cyberpunk deck list did — cyberpunk E4/3.2. */
enum CyberpunkDeckImportOutcome: string
{
    case Created = 'created';

    case Updated = 'updated';

    /** The deck already had this exact composition: nothing is written. */
    case Unchanged = 'unchanged';

    /** One issue or more: nothing is written, an existing deck keeps its composition. */
    case Refused = 'refused';
}
