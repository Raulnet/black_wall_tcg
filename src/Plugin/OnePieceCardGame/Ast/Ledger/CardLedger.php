<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;

/**
 * **The ledger, card by card** (one-piece E4/4.3.1, ADR 0215): one line per number of the corpus, Set by Set in the
 * order of the corpus — its state, its effects and unresolved nodes, every remainder with its families (from
 * {@see Attributions}, or `unnamed`), and whether a golden test reads it. Counted per Set and in total, by state.
 *
 * It derives, it decides nothing and carries no threshold: a count is the result. What it cannot see is a reading
 * `resolved: true` that says something else than the card — the `golden` column says which cards someone read.
 */
final class CardLedger
{
    public const VERSION = '1.0';
    public const GAME = 'one_piece';
    public const UNNAMED = 'unnamed';

    public function __construct(
        private readonly Attributions $attributions,
        private readonly GoldenCards $golden,
        private readonly LedgerVocabulary $vocabulary,
    ) {
    }

    /**
     * @param array<string, list<string>> $sets label => numbers, every Set of the corpus
     *
     * @return array<string, mixed> the document, in the order it is written
     */
    public function build(ArtifactShelf $shelf, array $sets): array
    {
        $golden = $this->golden->numbers();
        $cards = [];
        $bySet = [];
        foreach ($sets as $set => $numbers) {
            $bySet[(string) $set] = $this->count([]);
            foreach ($numbers as $number) {
                $artifact = $shelf->artifact($number);
                $reading = $artifact === null ? CardReading::refused() : CardReading::of($artifact);
                $line = $this->line($number, (string) $set, $reading, isset($golden[$number]));
                $cards[] = $line;
                $bySet[(string) $set] = $this->count([$line], $bySet[(string) $set]);
            }
        }

        return ['game' => self::GAME, 'version' => self::VERSION,
            'source' => 'onepiece:ast:ledger — les artefacts de onepiece:ast:generate, les attributions de'
                . ' Resources/Coverage/attributions.json, les tests d\'or',
            'total' => $this->count($cards), 'bySet' => $bySet, 'cards' => $cards];
    }

    /**
     * The attributions that no longer name anything: a card out of the corpus, a remainder gone (the card has
     * progressed: the entry is to be removed), a family the dictionary does not declare, an entry written twice.
     *
     * @param array<string, mixed> $document {@see build()}
     *
     * @return list<string>
     */
    public function stale(array $document): array
    {
        $texts = [];
        foreach ((array) $document['cards'] as $line) {
            $texts[$line['number']] = array_column((array) $line['remainders'], 'text');
        }
        $known = $this->vocabulary->families();
        $seen = [];
        $stale = [];
        foreach ($this->attributions->all() as $entry) {
            $where = "{$entry['card']} « {$entry['text']} »";
            $stale[] = match (true) {
                isset($seen[$where]) => "{$where} : attribution en double",
                !isset($texts[$entry['card']]) => "{$where} : la carte n'est plus dans le corpus",
                !\in_array($entry['text'], $texts[$entry['card']], true)
                    => "{$where} : périmée — ce reste a disparu (la carte a progressé), retirer l'attribution",
                array_diff($entry['families'], $known) !== [] => \sprintf(
                    '%s : famille inconnue du dictionnaire (%s)',
                    $where,
                    implode(', ', array_diff($entry['families'], $known)),
                ),
                default => null,
            };
            $seen[$where] = true;
        }

        return array_values(array_filter($stale));
    }

    /** @return array<string, mixed> */
    private function line(string $number, string $set, CardReading $reading, bool $golden): array
    {
        $refused = $reading->state() === 'refused';
        $remainders = [];
        foreach ($reading->remainders as $remainder) {
            $remainders[] = ['section' => $remainder->section, 'node' => $remainder->node, 'kind' => $remainder->kind,
                'text' => $remainder->text,
                'families' => $this->attributions->familiesOf($number, $remainder->text) ?? self::UNNAMED];
        }

        return ['number' => $number, 'set' => $set, 'state' => $reading->state(),
            'effects' => $refused ? null : $reading->effects, 'unresolved' => $refused ? null : $reading->unresolved,
            'golden' => $golden, 'remainders' => $remainders];
    }

    /**
     * @param list<array<string, mixed>> $lines
     * @param array<string, mixed>|null  $into  a count to add to
     *
     * @return array<string, mixed>
     */
    private function count(array $lines, ?array $into = null): array
    {
        $count = $into ?? ['numbers' => 0, 'states' => array_fill_keys(CardReading::STATES, 0), 'remainders' => 0,
            'named' => 0, 'unnamed' => 0, 'golden' => 0];
        foreach ($lines as $line) {
            ++$count['numbers'];
            ++$count['states'][$line['state']];
            $count['golden'] += (int) $line['golden'];
            foreach ($line['remainders'] as $remainder) {
                ++$count['remainders'];
                ++$count[$remainder['families'] === self::UNNAMED ? 'unnamed' : 'named'];
            }
        }

        return $count;
    }
}
