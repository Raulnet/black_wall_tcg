<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

use App\Plugin\OnePieceCardGame\Ast\Census\Reader\BracketReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\CensusReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\ClauseReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\CostReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\ParenthesisReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\PhraseReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\SelectorReader;
use App\Plugin\OnePieceCardGame\Ast\Census\Reader\TypeReader;

/**
 * **The census of the forms of the English card text** (one-piece E4/0.2, ⚖️ E4-7) — a MEASURE in reading only: it
 * compiles nothing, writes nothing, reads no verb dictionary (none exists yet). Pure: a corpus in, a report out, the
 * same bytes for the same corpus.
 *
 * Each card section is cut into lines ({@see CensusSegmenter}); every reader of `Reader/` reads every line, files the
 * forms it recognises, rejects what it meets without recognising, and marks the bytes it read
 * ({@see CensusCoverage}). Two passes: the first only collects the verbs that open a clause, so that the second can
 * tell ` and add it to your hand` (a clause) from ` and up to 1 Stage` (a list) — {@see ClauseReader}.
 *
 * **It is a reading by patterns, not a grammar**: what each pattern sees and misses is written on its reader, and
 * what no reader marked is the RESIDUE, filed as a family of its own and counted in bytes.
 */
final readonly class OnePieceFormCensus
{
    public const SAMPLE_SEED = 'one-piece-E4-0.2';

    public function __construct(private CensusBrackets $brackets)
    {
    }

    public function census(CensusCorpus $corpus, int $sample = 20): CensusReport
    {
        [$lines, $readers, $brackets] = $this->prepare($corpus);
        $tallies = new CensusTallies();
        $residues = [];
        $bytes = ['words' => 0, 'covered' => 0];
        foreach ($lines as $line) {
            $coverage = new CensusCoverage($line->raw);
            foreach ($readers as $reader) {
                $reader->read($line, $tallies, $coverage);
            }
            foreach ($coverage->residue() as $fragment) {
                $tallies->file(CensusFamily::Residue, CensusForm::normalize($fragment, $brackets), $line->card);
                $residues[$line->card][] = $fragment;
            }
            $counted = $coverage->bytes();
            $bytes['words'] += $counted['words'];
            $bytes['covered'] += $counted['covered'];
        }

        return CensusReportBuilder::build($corpus, $lines, $tallies, $bytes, $residues, $sample);
    }

    /**
     * What the census reads in ONE card: each family's forms, filed and rejected, and its residue.
     *
     * @return array<string, list<string>>|null `null` when the corpus has no such number
     */
    public function explain(CensusCorpus $corpus, string $number): ?array
    {
        [$lines, $readers] = $this->prepare($corpus);
        $lines = array_values(array_filter($lines, static fn (CensusLine $l): bool => $l->card === $number));
        if ($lines === []) {
            return null;
        }
        $tallies = new CensusTallies();
        $explained = [];
        foreach ($lines as $line) {
            $coverage = new CensusCoverage($line->raw);
            foreach ($readers as $reader) {
                $reader->read($line, $tallies, $coverage);
            }
            foreach ($coverage->residue() as $fragment) {
                $tallies->file(CensusFamily::Residue, $fragment, $number);
            }
        }
        foreach (CensusFamily::cases() as $family) {
            foreach ($tallies->filed($family)->rows() as $row) {
                $explained[$family->value][] = $row['form'] . ($row['detail'] === '' ? '' : ' — ' . $row['detail']);
            }
            foreach ($tallies->unfiled($family)->rows() as $row) {
                $explained[$family->value][] = 'NON RANGÉ : ' . $row['form'];
            }
        }

        return $explained;
    }

    /**
     * @return array{0: list<CensusLine>, 1: list<CensusReader>, 2: CensusBrackets}
     */
    private function prepare(CensusCorpus $corpus): array
    {
        $brackets = $this->brackets->withNames($corpus->names);
        $segmenter = new CensusSegmenter($brackets);
        $lines = [];
        foreach ($corpus->cards as $card) {
            foreach ($card->sections() as $section => $text) {
                array_push($lines, ...$segmenter->lines($card->number, $section, $text));
            }
        }
        $selectors = new SelectorReader($brackets);
        $clauses = new ClauseReader($selectors, $brackets);
        $verbs = [];
        foreach ($lines as $line) {
            foreach ($clauses->imperatives($line) as $verb) {
                $verbs[$verb] = true;
            }
        }
        $readers = [
            new BracketReader($brackets),
            new ParenthesisReader($brackets),
            new TypeReader(array_fill_keys($corpus->types, true), $corpus->names),
            new CostReader($brackets),
            $selectors,
            new PhraseReader($brackets),
            $clauses->withVerbs($verbs),
        ];

        return [$lines, $readers, $brackets];
    }
}
