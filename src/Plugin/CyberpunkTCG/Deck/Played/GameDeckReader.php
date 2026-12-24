<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Played;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListLine;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * A deck list read for a game — cyberpunk E8/2.2: its text, the printed corpus, and a {@see GameDeck} or a refusal.
 *
 * <a id="toutes-les-fautes"></a>
 * **The Rust engine judges a list, this reader says why** (cyberpunk E12/5.3): the route `origin` names one rule, where
 * a player is told every fault with its lines, so `CyberpunkSessionSetup` reads here the list the engine refused.
 *
 * 7.1: « *you must bring […] a legal deck of Cyberpunk TCG cards* ». The text is read by the plugin's own parser
 * (`Deck/CyberpunkDeckListParser`, pure, the format of `document/deck/README.md`); each line, of any section,
 * resolves by `Name: Subtitle`, case ignored, to ONE card of the corpus — the reading of the importer, never a
 * printing (ADR 0563), a name no card carries refusing the list wherever it is; the deck is then held to 7.3 by
 * {@see DeckRequirements}.
 *
 * <a id="le-sideboard"></a>
 * **The `sideboard` is read for the copy limit alone** (ADR 0676): its copies add to the main deck's under 7.3.3, as
 * the builder's checklist counts them (ADR 0569), and nothing else — a game plays no side deck (ADR 0664), so no
 * sideboard card enters the {@see GameDeck}.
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
                } elseif (CyberpunkDeckSection::Main === $line->section) {
                    $main[] = $line->card;
                }
            }
        }

        return new GameDeck($title, $legends, $main);
    }
}
