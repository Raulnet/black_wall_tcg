<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListLine;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Game\Card\PrintedCorpus;

/**
 * A deck list read for a game — cyberpunk E8/2.2: its text, the printed corpus, and a {@see GameDeck} or a refusal.
 *
 * 7.1: « *you must bring […] a legal deck of Cyberpunk TCG cards* ». The text is read by the plugin's own parser
 * (`Deck/CyberpunkDeckListParser`, pure, the format of `document/deck/README.md`); each `legends` and `main` line
 * resolves by `Name: Subtitle`, case ignored, to ONE card of the corpus — the reading of the importer, never a
 * printing (ADR 0563); the deck is then held to 7.3 by {@see DeckRequirements}.
 *
 * **The `sideboard` section is ignored** (ADR 0664): its lines are read by the parser like any other, a malformed one
 * refusing the list like any other, but none is resolved nor counted — the engine plays no side deck.
 *
 * A deck that does not follow is REFUSED with every fault, its rule and its lines ({@see DeckRefused}): the list
 * format first (no line of a list the parser refused is resolved), then the names, then 7.3.
 */
final readonly class GameDeckReader
{
    public function __construct(
        private PrintedCorpus $corpus,
        private CyberpunkDeckListParser $parser = new CyberpunkDeckListParser(),
        private DeckRequirements $requirements = new DeckRequirements(),
    ) {
    }

    /** @throws DeckRefused */
    public function read(string $text): GameDeck
    {
        $list = $this->parser->parse($text);
        $faults = [];
        if (null === $list->title) {
            $faults[] = new DeckFault(null, 'missing_title', [], 'a list opens with its title `# name`');
        }
        foreach ($list->refusals as $refusal) {
            $reason = $refusal->reason;
            $faults[] = new DeckFault(null, $reason->value, [$refusal->lineNumber], $reason->message());
        }
        if ([] !== $faults) {
            throw new DeckRefused($list->title, $faults);
        }
        $lines = [];
        foreach ($list->lines as $line) {
            if (CyberpunkDeckSection::Sideboard === $line->section) {
                continue;
            }
            $resolved = $this->resolve($line);
            if ($resolved instanceof DeckLine) {
                $lines[] = $resolved;
            } else {
                $faults[] = $resolved;
            }
        }
        $faults = [] === $faults ? $this->requirements->faults($lines) : $faults;
        if ([] !== $faults) {
            throw new DeckRefused($list->title, $faults);
        }

        return self::deck((string) $list->title, $lines);
    }

    private function resolve(CyberpunkDeckListLine $line): DeckLine|DeckFault
    {
        $card = $this->corpus->named($line->displayName());

        return null === $card
            ? new DeckFault(null, 'unknown_card', [$line->lineNumber], sprintf(
                '« %s » names no card of the corpus',
                $line->displayName(),
            ))
            : new DeckLine($line->lineNumber, $line->section, $line->quantity, $card);
    }

    /** @param list<DeckLine> $lines */
    private static function deck(string $title, array $lines): GameDeck
    {
        $legends = [];
        $main = [];
        foreach ($lines as $line) {
            for ($copy = 0; $copy < $line->quantity; ++$copy) {
                if (CyberpunkDeckSection::Legends === $line->section) {
                    $legends[] = $line->card;
                } else {
                    $main[] = $line->card;
                }
            }
        }

        return new GameDeck($title, $legends, $main);
    }
}
