<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **What an import covers, and what the whole document says of a key** — for {@see OnePieceCardImporter}
 * (one-piece E1/3.1, 3.1.1). Pure.
 *
 * - `--set` (a `seriesId` or a code) covers the PRINTINGS of that Set: a card is in scope when one of its printings
 *   is, and only those printings are written; `--card` covers every printing of that number. An option that names
 *   nothing is refused.
 * - The uniqueness of a number and of a printing id is counted over the WHOLE document, whatever the filters: a key
 *   listed twice refuses every card that carries it.
 */
final class OnePieceCardImporterScope
{
    /**
     * @param list<mixed> $cards
     * @return array{numbers: array<string, int>, printings: array<string, int>} key => occurrences
     */
    public static function counts(array $cards): array
    {
        $counts = ['numbers' => [], 'printings' => []];
        foreach ($cards as $card) {
            if (\is_array($card) && \is_string($card['number'] ?? null)) {
                $counts['numbers'][$card['number']] = ($counts['numbers'][$card['number']] ?? 0) + 1;
            }
            foreach (self::printingIds($card) as $id) {
                $counts['printings'][$id] = ($counts['printings'][$id] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * @param array<string, array{code: ?string, name: string}> $sets
     * @param array<string, int>                                $numbers
     * @return array{set: ?string, card: ?string}
     */
    public static function resolve(array $sets, array $numbers, OnePieceCardImportOptions $options): array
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

    /** @param array{set: ?string, card: ?string} $scope */
    public static function holds(array $scope, string $number, mixed $card): bool
    {
        if ($scope['card'] !== null && $number !== $scope['card']) {
            return false;
        }
        if ($scope['set'] === null) {
            return true;
        }
        $sets = [\is_array($card) ? ($card['set'] ?? null) : null];
        foreach (\is_array($card) && \is_array($card['printings'] ?? null) ? $card['printings'] : [] as $printing) {
            $sets[] = \is_array($printing) ? ($printing['set'] ?? null) : null;
        }

        return \in_array($scope['set'], $sets, true);
    }

    /**
     * The refusal of a card whose number or one of whose printing ids the document lists twice, or null.
     *
     * @param array{numbers: array<string, int>, printings: array<string, int>} $counts
     */
    public static function listedTwice(string $number, mixed $card, array $counts): ?CardRefusal
    {
        if (($counts['numbers'][$number] ?? 0) > 1) {
            return new CardRefusal($number, 'number', $number, "numéro listé {$counts['numbers'][$number]} fois");
        }
        foreach (self::printingIds($card) as $id) {
            if ($counts['printings'][$id] > 1) {
                $times = $counts['printings'][$id];

                return new CardRefusal($number, 'printings.id', $id, "impression listée {$times} fois");
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function printingIds(mixed $card): array
    {
        $ids = [];
        foreach (\is_array($card) && \is_array($card['printings'] ?? null) ? $card['printings'] : [] as $printing) {
            if (\is_array($printing) && \is_string($printing['id'] ?? null)) {
                $ids[] = $printing['id'];
            }
        }

        return $ids;
    }
}
