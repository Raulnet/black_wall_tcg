<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Doctrine\ORM\EntityManagerInterface;

/**
 * **The normalized corpus (`Cards.schema.json` 1.1) → `CardSet` + `Card` + `CardOnePiece` rows** (one-piece E1/3.1).
 * No command, no network, no image download: the command (4.4) does those, around this service.
 *
 * - **Checked before anything is written**: the document by {@see OnePieceCardImporterValidator::sets()} (a version
 *   other than 1.1 is refused whole), each card by {@see OnePieceCardImporterValidator::row()}; a number listed twice
 *   refuses every card that carries it. A refused card is NAMED in the report, the others are imported.
 * - **Keys**: a Set by (game, `seriesId` in `CardSet::$originId`), a card by (game, `CardOnePiece::$cardNumber`) —
 *   `Card::$originId` carries the same number. Every lookup is `findBy(['game' => $game])`: the game first.
 * - **Idempotent**: {@see OnePieceCardImporterFields} compares field by field and writes only what differs; a second
 *   run on the same corpus writes nothing and reports every card « inchangée ».
 * - **Nothing is deleted**: a card in the database that the corpus no longer holds is reported (`absent`) and stays.
 * - **Never written**: `Card::$banned`, `Card::$foil`, and the legality tables (`.agent/database.md`).
 * - **By batches**: one `flush()` every {@see OnePieceCardImportOptions::$batchSize} cards written, and one at the end.
 *   No `clear()`, as in the Riftbound import: it would detach the Game and the Sets the next cards point at.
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
     *
     * @throws OnePieceCardImporterRefusedDocument before any write
     */
    public function import(
        Game $game,
        array $document,
        OnePieceCardImportOptions $options = new OnePieceCardImportOptions(),
    ): OnePieceCardImportReport {
        $sets = $this->validator->sets($document);
        /** @var list<mixed> $cards */
        $cards = $document['cards'];
        $numbers = self::numbers($cards);
        $scope = self::scope($sets, $numbers, $options);
        [$rows, $refusals] = $this->rows($cards, $sets, $numbers, $scope);

        $cited = array_intersect_key($sets, array_flip(array_map(static fn ($row) => $row->set, $rows)));
        $syncedSets = $this->sets->sync($game, $cited, !$options->dryRun);
        $existing = $this->existing($game);
        $outcome = $this->write($game, $rows, $existing, $syncedSets['sets'], $options);

        $absent = array_values(array_diff(array_keys($existing), array_keys($numbers)));
        sort($absent, \SORT_STRING);

        return new OnePieceCardImportReport(
            $options->dryRun,
            $outcome['created'],
            $outcome['updated'],
            $outcome['unchanged'],
            $refusals,
            array_map('strval', $absent),
            self::byNumber($rows, static fn (OnePieceCardImporterRow $row): string => $row->set),
            self::byNumber($rows, static fn (OnePieceCardImporterRow $row): string => $row->image),
            $syncedSets['created'],
            $syncedSets['updated'],
            $syncedSets['unchanged'],
        );
    }

    /**
     * Points the card's `imgUrl` at another URL — the local mirror the command (4.4) has just downloaded. It does not
     * flush: the caller owns that boundary. Returns false when no card of this game has that number, or the value is
     * already the one given.
     */
    public function setImageUrl(Game $game, string $number, string $imgUrl): bool
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $game, 'cardNumber' => $number]);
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
     * @return array{created: list<string>, updated: array<string, list<string>>, unchanged: list<string>}
     */
    private function write(
        Game $game,
        array $rows,
        array $existing,
        array $sets,
        OnePieceCardImportOptions $options,
    ): array {
        $outcome = ['created' => [], 'updated' => [], 'unchanged' => []];
        $pending = 0;
        foreach ($rows as $row) {
            $isNew = !isset($existing[$row->number]);
            $card = $existing[$row->number] ?? (new CardOnePiece())->setGame($game);
            $changed = OnePieceCardImporterFields::sync($card, $row, $sets[$row->set], !$options->dryRun);
            if ($isNew) {
                $outcome['created'][] = $row->number;
                if (!$options->dryRun) {
                    $this->entityManager->persist($card);
                }
            } elseif ($changed === []) {
                $outcome['unchanged'][] = $row->number;
            } else {
                $outcome['updated'][$row->number] = $changed;
            }
            if ($changed !== [] && !$options->dryRun && ++$pending % $options->batchSize === 0) {
                $this->entityManager->flush();
            }
        }
        if (!$options->dryRun) {
            $this->entityManager->flush();
        }

        return $outcome;
    }

    /**
     * The cards of the scope, read, and the refusals, both in number order.
     *
     * @param list<mixed>                                       $cards
     * @param array<string, array{code: ?string, name: string}> $sets
     * @param array<string, int>                                $numbers number => occurrences
     * @param array{set: ?string, card: ?string}                $scope
     * @return array{0: list<OnePieceCardImporterRow>, 1: list<CardRefusal>}
     */
    private function rows(array $cards, array $sets, array $numbers, array $scope): array
    {
        $rows = [];
        $refusals = [];
        foreach ($cards as $index => $card) {
            $number = \is_array($card) && \is_string($card['number'] ?? null) ? $card['number'] : "#{$index}";
            $set = \is_array($card) ? ($card['set'] ?? null) : null;
            $outOfCard = $scope['card'] !== null && $number !== $scope['card'];
            if ($outOfCard || ($scope['set'] !== null && $set !== $scope['set'])) {
                continue;
            }
            if (($numbers[$number] ?? 0) > 1) {
                $refusals[] = new CardRefusal($number, 'number', $number, "numéro listé {$numbers[$number]} fois");

                continue;
            }
            try {
                $rows[$number] = $this->validator->row($card, $sets);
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
     * @return array<string, string> number => value
     */
    private static function byNumber(array $rows, callable $value): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->number] = $value($row);
        }

        return $indexed;
    }

    /**
     * @param list<mixed> $cards
     * @return array<string, int> every string number of the document => its occurrences
     */
    private static function numbers(array $cards): array
    {
        $numbers = [];
        foreach ($cards as $card) {
            if (\is_array($card) && \is_string($card['number'] ?? null)) {
                $numbers[$card['number']] = ($numbers[$card['number']] ?? 0) + 1;
            }
        }

        return $numbers;
    }

    /**
     * Resolves `--set` (a `seriesId` or a code) and checks `--card`: an option that names nothing is refused.
     *
     * @param array<string, array{code: ?string, name: string}> $sets
     * @param array<string, int>                                $numbers
     * @return array{set: ?string, card: ?string}
     */
    private static function scope(array $sets, array $numbers, OnePieceCardImportOptions $options): array
    {
        $set = null;
        if ($options->set !== null) {
            foreach ($sets as $seriesId => $described) {
                if ((string) $seriesId === $options->set || $described['code'] === $options->set) {
                    $set = (string) $seriesId;
                }
            }
            if ($set === null) {
                throw new OnePieceCardImporterRefusedDocument(
                    "Aucun Set du corpus n'a l'identifiant ou le code « {$options->set} ».",
                );
            }
        }
        if ($options->card !== null && !isset($numbers[$options->card])) {
            throw new OnePieceCardImporterRefusedDocument("Aucune carte du corpus n'a le numéro « {$options->card} ».");
        }

        return ['set' => $set, 'card' => $options->card];
    }

    /** @return array<string, CardOnePiece> number => row, for this game only */
    private function existing(Game $game): array
    {
        if ($game->getId() === null) {
            return [];
        }
        $indexed = [];
        foreach ($this->entityManager->getRepository(CardOnePiece::class)->findBy(['game' => $game]) as $card) {
            $indexed[(string) $card->getCardNumber()] = $card;
        }

        return $indexed;
    }
}
