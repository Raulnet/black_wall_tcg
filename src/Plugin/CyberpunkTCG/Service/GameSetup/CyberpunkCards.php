<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;

/**
 * The reader of the cards a session plays with — cyberpunk E8/2.6: the tracked corpus `Cards/cards.json`, the same
 * that reads the lists (`CyberpunkSessionSetup`), read once per request at its first use and never between two
 * (`NoStaticDataTest`). It serves the offers of the turn that read the cards (`Referee::offer()`, fiche E8/1.5).
 */
final class CyberpunkCards
{
    private const string CORPUS = __DIR__ . '/../../Cards/cards.json';

    private ?TrackedPrintedCorpus $corpus = null;

    public function reader(): CharacteristicsReader
    {
        return $this->corpus ??= TrackedPrintedCorpus::fromFile(self::CORPUS);
    }
}
