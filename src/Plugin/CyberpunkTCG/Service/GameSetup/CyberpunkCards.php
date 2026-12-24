<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;

/**
 * The reader of the cards a session plays with — cyberpunk E8/2.6: the tracked corpus `Cards/cards.json`, the same
 * that reads the lists (`CyberpunkSessionSetup`), and since E8/1.6 the CardAst artifacts `cyberpunk:ast:generate`
 * writes (`make db`, `db-test` and `db-e2e` run it), read once per request at their first use and never between two
 * (`NoStaticDataTest`). It serves the offers of the turn that read the cards (`Referee::offer()`, fiche E8/1.5).
 */
final class CyberpunkCards
{
    private const string PLUGIN = __DIR__ . '/../..';

    private ?AbilityCharacteristics $cards = null;

    private ?CyberpunkKeywordRules $keywords = null;

    public function reader(): CharacteristicsReader
    {
        return $this->read();
    }

    /** The CardAst of the cards, which the executor reads the lines of (E8/2.12). */
    public function abilities(): Abilities
    {
        return $this->read()->abilities();
    }

    /** The printed corpus itself — a card's name and RAM (E9/4.2). */
    public function corpus(): TrackedPrintedCorpus
    {
        return $this->read()->corpus();
    }

    /** The printed text of the line `$index` of a card, read from its CardAst; `null` when it has none (E12/4.2). */
    public function lineText(string $card, int $index): ?string
    {
        foreach ($this->abilities()->abilities($card)->lines as $line) {
            if ($line->index === $index) {
                return $line->text;
            }
        }

        return null;
    }

    /** The name, definition and rule of each keyword (E9/4.4, ADR 0788). */
    public function keywords(): CyberpunkKeywordRules
    {
        return $this->keywords ??= new CyberpunkKeywordRules(self::PLUGIN);
    }

    private function read(): AbilityCharacteristics
    {
        return $this->cards ??= AbilityCharacteristics::inPlugin(self::PLUGIN);
    }
}
