<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Doctrine\ORM\EntityManagerInterface;

/**
 * **The normalized corpus (`Cards.schema.json` 1.6) → `CardSet` + `Card` + `CardOnePiece` rows** (one-piece E1/3.1,
 * 3.1.1, E4/1.1). No command, no network, no image download: the command (4.4) does those, around this service.
 * Each printing of a number carries the card's English face (ADR 0208); the report counts the numbers with and
 * without one.
 *
 * - **One row per PRINTING** (ADR 0191), as Riftbound: `OP15-001` and `OP15-001_p1` are two rows, each in the Set of
 *   its printing with its own rarity and image; `CardOnePiece::$cardNumber` is the card's number, shared by its
 *   printings — what a rule « per card » reads (2.14.2), never the row.
 * - **Checked before anything is written**: the document by {@see OnePieceCardImporterValidator::sets()} (a version
 *   other than {@see OnePieceCardImporterValidator::SCHEMA_VERSION} is refused whole), each card by {@see OnePieceCardImporterValidator::rows()}; a number or a
 *   printing id listed twice refuses every card that carries it. A refused card is NAMED in the report — all its
 *   printings with it —, the others are imported.
 * - **Keys**: a Set by (game, `seriesId` in `CardSet::$originId`), a row by (game, `Card::$originId`), the printing
 *   id. Every lookup is `findBy(['game' => $game])`: the game first.
 * - **A base imported one row per number converges**: that row's `originId` is the number, which is the id of the
 *   base printing (`OP15-001`), so it is found again as the base printing's row and only its siblings are created.
 * - **Idempotent**: {@see OnePieceCardImporterFields} compares field by field and writes only what differs; a second
 *   run on the same corpus writes nothing and reports every printing « inchangée ».
 * - **Nothing is deleted**: a row in the database that the corpus no longer holds is reported (`absent`) and stays.
 * - **Never written**: `Card::$banned`, `Card::$foil`, and the legality tables (`.agent/database.md`).
 * - **By batches**: one `flush()` every {@see OnePieceCardImportOptions::$batchSize} rows written, and one at the end.
 *   No `clear()`, as in the Riftbound import: it would detach the Game and the Sets the next rows point at.
 */
final readonly class OnePieceCardImporter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OnePieceCardImporterValidator $validator,
        private OnePieceCardImporterSets $sets,
    ) {
    }

    /**
     * @param array<mixed> $document the decoded `cards.normalized.json`
     * @param (callable(int): void)|null $onProgress called once per printing written or compared, with their count
     *
     * @throws OnePieceCardImporterRefusedDocument before any write
     */
    public function import(
        Game $game,
        array $document,
        OnePieceCardImportOptions $options = new OnePieceCardImportOptions(),
        ?callable $onProgress = null,
    ): OnePieceCardImportReport {
        $sets = $this->validator->sets($document);
        /** @var list<mixed> $cards */
        $cards = $document['cards'];
        $counts = OnePieceCardImporterScope::counts($cards);
        $scope = OnePieceCardImporterScope::resolve($sets, $counts['numbers'], $options);
        [$rows, $refusals] = $this->rows($cards, $sets, $counts, $scope);

        $cited = array_intersect_key($sets, array_flip(array_map(static fn ($row) => $row->set, $rows)));
        $syncedSets = $this->sets->sync($game, $cited, !$options->dryRun);
        $existing = $this->existing($game);
        $outcome = $this->write($game, $rows, $existing, $syncedSets['sets'], $options, $onProgress);

        $known = array_map('strval', array_keys($counts['printings']));
        $absent = array_values(array_diff(array_map('strval', array_keys($existing)), $known));
        sort($absent, \SORT_STRING);

        return new OnePieceCardImportReport(
            $options->dryRun,
            $outcome['created'],
            $outcome['updated'],
            $outcome['unchanged'],
            $refusals,
            $absent,
            self::byPrinting($rows, static fn (OnePieceCardImporterRow $row): string => $row->set),
            self::byPrinting($rows, static fn (OnePieceCardImporterRow $row): string => $row->image),
            $syncedSets['created'],
            $syncedSets['updated'],
            $syncedSets['unchanged'],
            ...self::englishFaces($rows),
        );
    }

    /**
     * The card numbers of the rows, with an English face and without one (E4/1.1), each sorted — every printing of a
     * number carries the same face.
     *
     * @param list<OnePieceCardImporterRow> $rows
     * @return array{withEnglishFace: list<string>, withoutEnglishFace: list<string>}
     */
    private static function englishFaces(array $rows): array
    {
        $numbers = [];
        foreach ($rows as $row) {
            $numbers[$row->number] = $row->english !== null;
        }
        ksort($numbers, \SORT_STRING);

        return [
            'withEnglishFace' => array_map('strval', array_keys(array_filter($numbers))),
            'withoutEnglishFace' => array_map('strval', array_keys(array_filter($numbers, static fn ($has) => !$has))),
        ];
    }

    /**
     * Points the row's `imgUrl` at another URL — the local mirror the command (4.4) has just downloaded. It does not
     * flush: the caller owns that boundary. Returns false when no row of this game has that printing id, or the value
     * is already the one given.
     */
    public function setImageUrl(Game $game, string $printing, string $imgUrl): bool
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $game, 'originId' => $printing]);
        if ($card === null || $card->getImgUrl() === $imgUrl) {
            return false;
        }
        $card->setImgUrl($imgUrl);

        return true;
    }

    /**
     * @param list<OnePieceCardImporterRow> $rows
     * @param array<string, CardOnePiece>   $existing
     * @param array<string, CardSet>        $sets
     * @param (callable(int): void)|null    $onProgress
     * @return array{created: list<string>, updated: array<string, list<string>>, unchanged: list<string>}
     */
    private function write(
        Game $game,
        array $rows,
        array $existing,
        array $sets,
        OnePieceCardImportOptions $options,
        ?callable $onProgress,
    ): array {
        $outcome = ['created' => [], 'updated' => [], 'unchanged' => []];
        $pending = 0;
        foreach ($rows as $row) {
            $isNew = !isset($existing[$row->printing]);
            $card = $existing[$row->printing] ?? (new CardOnePiece())->setGame($game);
            $changed = OnePieceCardImporterFields::sync($card, $row, $sets[$row->set], !$options->dryRun);
            if ($isNew) {
                $outcome['created'][] = $row->printing;
                if (!$options->dryRun) {
                    $this->entityManager->persist($card);
                }
            } elseif ($changed === []) {
                $outcome['unchanged'][] = $row->printing;
            } else {
                $outcome['updated'][$row->printing] = $changed;
            }
            if ($changed !== [] && !$options->dryRun && ++$pending % $options->batchSize === 0) {
                $this->entityManager->flush();
            }
            if ($onProgress !== null) {
                $onProgress(\count($rows));
            }
        }
        if (!$options->dryRun) {
            $this->entityManager->flush();
        }

        return $outcome;
    }

    /**
     * The printings of the scope, read, in printing id order, and the refusals, in number order.
     *
     * @param list<mixed>                                                    $cards
     * @param array<string, array{code: ?string, name: string}>              $sets
     * @param array{numbers: array<string, int>, printings: array<string, int>} $counts
     * @param array{set: ?string, card: ?string}                             $scope
     * @return array{0: list<OnePieceCardImporterRow>, 1: list<CardRefusal>}
     */
    private function rows(array $cards, array $sets, array $counts, array $scope): array
    {
        $rows = [];
        $refusals = [];
        foreach ($cards as $index => $card) {
            $number = \is_array($card) && \is_string($card['number'] ?? null) ? $card['number'] : "#{$index}";
            if (!OnePieceCardImporterScope::holds($scope, $number, $card)) {
                continue;
            }
            $twice = OnePieceCardImporterScope::listedTwice($number, $card, $counts);
            if ($twice !== null) {
                $refusals[] = $twice;

                continue;
            }
            try {
                foreach ($this->validator->rows($card, $sets) as $row) {
                    if ($scope['set'] === null || $row->set === $scope['set']) {
                        $rows[$row->printing] = $row;
                    }
                }
            } catch (OnePieceCardImporterRefusedCard $refused) {
                $refusals[] = $refused->refusal($number);
            }
        }
        ksort($rows, \SORT_STRING);
        usort($refusals, static fn (CardRefusal $a, CardRefusal $b): int => strcmp($a->number, $b->number));

        return [array_values($rows), $refusals];
    }

    /**
     * @param list<OnePieceCardImporterRow>              $rows
     * @param callable(OnePieceCardImporterRow): string $value
     * @return array<string, string> printing id => value
     */
    private static function byPrinting(array $rows, callable $value): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->printing] = $value($row);
        }

        return $indexed;
    }

    /** @return array<string, CardOnePiece> printing id (`Card::$originId`) => row, for this game only */
    private function existing(Game $game): array
    {
        if ($game->getId() === null) {
            return [];
        }
        $indexed = [];
        foreach ($this->entityManager->getRepository(CardOnePiece::class)->findBy(['game' => $game]) as $card) {
            $indexed[(string) $card->getOriginId()] = $card;
        }

        return $indexed;
    }
}
