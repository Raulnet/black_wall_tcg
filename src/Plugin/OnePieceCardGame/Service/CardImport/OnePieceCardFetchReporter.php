<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * **What `onepiece:cards:fetch` prints** (one-piece E1/4.1): per Set, the printings read and the blocks reported or
 * why the page could not be had; then, over the corpus, every card REFUSED (number, field, value, reason), every
 * BASE ABSENT, every divergent printing (parallel or reprint), the count of undeclared brackets, the Sets read without a single card, and
 * the counts per Set before → after. A list, never only a number: the refusals are what the next tasks correct.
 */
final readonly class OnePieceCardFetchReporter
{
    public function harvest(SymfonyStyle $io, CardListHarvest $harvest): void
    {
        $io->section(\sprintf('Sets lus : %d sur %d au sélecteur', count($harvest->results), count($harvest->sets)));
        $rows = [];
        foreach ($harvest->results as $result) {
            $rows[] = [
                $result->set->seriesId,
                OnePieceCardListHarvester::code($result->set) ?? '—',
                $result->reading === null ? '—' : count($result->reading->printings),
                $result->reading === null ? '—' : count($result->reading->reports),
                $result->error ?? '',
            ];
            foreach ($result->reading->reports ?? [] as $report) {
                $io->warning(\sprintf(
                    'Set %s, bloc %s#%d : %s',
                    $result->set->seriesId,
                    $report->id,
                    $report->position,
                    implode(' ; ', $report->reasons),
                ));
            }
        }
        $io->table(['série', 'code', 'impressions lues', 'blocs rapportés', 'erreur'], $rows);
        $io->text(\sprintf('Appels à la source : %d.', $harvest->calls));
    }

    /**
     * @param array<array-key, array{cards: int, printings: int}> $before
     */
    public function corpus(
        SymfonyStyle $io,
        CardListHarvest $harvest,
        OnePieceFetchedCorpus $corpus,
        array $before,
    ): void {
        $report = $corpus->normalization->report;
        $io->section(\sprintf('Corpus : %d cartes, %d impressions rattachées', $report->cards, $report->printings));
        $io->text(\sprintf('Cartes refusées : %d', count($report->refusals)));
        if ($report->refusals !== []) {
            $io->table(['numéro', 'champ', 'valeur', 'raison'], array_map(
                static fn (CardRefusal $refusal): array => [
                    $refusal->number, $refusal->field, $refusal->value ?? 'null', $refusal->reason,
                ],
                $report->refusals,
            ));
        }
        $this->readInEnglish($io, $report);
        $io->text(\sprintf('Bases absentes : %d', count($report->absentBases)));
        $io->listing(array_map(
            static fn (AbsentBase $absent): string => \sprintf(
                '%s (%s)',
                $absent->number,
                implode(', ', $absent->printingIds),
            ),
            $report->absentBases,
        ));
        $natures = $report->divergencesByNature();
        $io->text(\sprintf(
            'Impressions divergentes : %d (parallèles %d, réimpressions %d)',
            count($report->divergentPrintings),
            $natures[DivergentPrinting::PARALLEL] ?? 0,
            $natures[DivergentPrinting::REPRINT] ?? 0,
        ));
        $io->listing(array_map(
            static fn (DivergentPrinting $printing): string => \sprintf(
                '%s (%s) : %s',
                $printing->printingId,
                $printing->nature,
                implode(', ', $printing->fields),
            ),
            $report->divergentPrintings,
        ));
        $io->text(\sprintf('Crochets non déclarés distincts : %d', count($report->undeclaredBrackets)));
        $io->text(\sprintf(
            'Face anglaise : %d cartes avec, %d sans%s ; %d impressions anglaises divergentes, %d faces illisibles',
            $report->cards - count($report->english->faceless),
            count($report->english->faceless),
            $report->english->faceless === [] ? '' : ' (' . implode(', ', $report->english->faceless) . ')',
            count($report->english->divergent),
            count($report->english->refusals),
        ));
        $this->languages($io, $report);
        $this->emptySets($io, $harvest, $corpus);
        $this->diff($io, $corpus, $before, OnePieceFetchedCorpus::countsBySet($corpus->normalization->document));
    }

    /**
     * The cards whose only French printings do not read, entered by their English base (4.1.3, ADR 0315) — the French
     * refusal published all the same —, and the Asian English printings whose Japanese brackets were read (4.1.3).
     */
    private function readInEnglish(SymfonyStyle $io, OnePieceNormalizationReport $report): void
    {
        $io->text(\sprintf('Cartes entrées par leur base anglaise, impression française illisible : %d', count(
            $report->readInEnglish,
        )));
        if ($report->readInEnglish !== []) {
            $io->table(['numéro', 'champ', 'valeur française', 'raison'], array_map(
                static fn (CardRefusal $refusal): array => [
                    $refusal->number, $refusal->field, $refusal->value ?? 'null', $refusal->reason,
                ],
                $report->readInEnglish,
            ));
        }
        $io->text(\sprintf(
            'Impressions asia-en aux crochets japonais lus : %d%s',
            count($report->asiaBrackets),
            $report->asiaBrackets === [] ? '' : ' (' . implode(', ', array_map(
                static fn (string $id, int $spans): string => "{$id} ×{$spans}",
                array_keys($report->asiaBrackets),
                $report->asiaBrackets,
            )) . ')',
        ));
    }

    /** What the English supplement brought and left out (2.1.6, ADR 0203) — nothing to say without one. */
    private function languages(SymfonyStyle $io, OnePieceNormalizationReport $report): void
    {
        if ($report->leftOut === []) {
            return;
        }
        $io->text(\sprintf('Cartes françaises de base anglaise : %d', count($report->gainedBases)));
        $io->text(\sprintf(
            'Impressions anglaises laissées au français : %d d\'un Set qu\'il sert, '
            . '%d d\'un identifiant qu\'il imprime, %d d\'une page promo dont il connaît le numéro',
            $report->leftOut['frenchSet'] ?? 0,
            $report->leftOut['frenchPrinting'] ?? 0,
            $report->leftOut['frenchNumber'] ?? 0,
        ));
        $io->text(\sprintf(
            'Divergences entre les deux listes : %d cartes, %d champs',
            count($report->crossLanguage),
            count($report->crossLanguageRows()),
        ));
        $io->text(\sprintf('Impressions servies sous plusieurs libellés, gardées une fois : %d', count(
            $report->servedUnderLabels,
        )));
        $io->listing(array_map(
            static fn (string $id, array $copies): string => $id . ' : ' . implode(' / ', array_map(
                static fn (array $copy): string => "{$copy['seriesId']} « {$copy['extension']} »",
                $copies,
            )),
            array_keys($report->servedUnderLabels),
            $report->servedUnderLabels,
        ));
    }

    private function emptySets(SymfonyStyle $io, CardListHarvest $harvest, OnePieceFetchedCorpus $corpus): void
    {
        $counts = OnePieceFetchedCorpus::countsBySet($corpus->normalization->document);
        $empty = array_values(array_filter(
            $harvest->results,
            static fn (CardListSetHarvest $result): bool => ($counts[$result->set->seriesId]['cards'] ?? 0) === 0,
        ));
        $io->text(\sprintf('Sets lus sans aucune carte normalisée : %d', count($empty)));
        $io->listing(array_map(static fn (CardListSetHarvest $result): string => \sprintf(
            '%s %s (%d impressions lues)',
            $result->set->seriesId,
            OnePieceCardListHarvester::code($result->set) ?? '—',
            count($result->reading->printings ?? []),
        ), $empty));
    }

    /**
     * @param array<array-key, array{cards: int, printings: int}> $before
     * @param array<array-key, array{cards: int, printings: int}> $after
     */
    private function diff(SymfonyStyle $io, OnePieceFetchedCorpus $corpus, array $before, array $after): void
    {
        $codes = [];
        foreach ((array) ($corpus->normalization->document['sets'] ?? []) as $set) {
            $codes[(string) $set['seriesId']] = $set['code'] ?? '—';
        }
        $ids = array_unique([...array_keys($before), ...array_keys($after)]);
        sort($ids, \SORT_STRING);
        $rows = [];
        foreach ($ids as $id) {
            $was = $before[$id] ?? ['cards' => 0, 'printings' => 0];
            $is = $after[$id] ?? ['cards' => 0, 'printings' => 0];
            $rows[] = [
                $id,
                $codes[$id] ?? '?',
                "{$was['cards']} → {$is['cards']}",
                "{$was['printings']} → {$is['printings']}",
                $was === $is ? '' : 'modifié',
            ];
        }
        $io->section('Comptes par Set, suivi → récupéré');
        $io->table(['série', 'code', 'cartes', 'impressions', ''], $rows);
    }
}
