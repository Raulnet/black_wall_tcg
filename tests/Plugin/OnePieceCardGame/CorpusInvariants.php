<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceSetOrder;

/**
 * **What `Cards.schema.json` cannot say, over a whole normalized corpus** (one-piece E1/1.2, extracted by the 2.1 so
 * that the schema test and the normalizer's tests hold the SAME invariants): a number or a printing id met twice, a
 * printing that does not start with its card's number, a Set cited and not listed, a base printing outside the card's
 * Set, a keyword missing from the dictionary or carrying a value it does not declare, the Sets out of the order of
 * `OnePieceSetOrder` (1.3, 3.1.1).
 *
 * A test helper and not a class of `src/`: the normalizer holds these by construction (it groups by number, lists
 * the Sets it cites, takes its keywords from the extractor over the same dictionary) and never checks itself.
 */
final class CorpusInvariants
{
    private const DICTIONARY = __DIR__ . '/../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';

    /**
     * @param array<string, mixed> $document
     *
     * @return list<string>
     */
    public static function violations(array $document): array
    {
        $violations = [];
        $sets = array_column($document['sets'], 'seriesId');
        $numbers = array_column($document['cards'], 'number');
        foreach (array_diff_assoc($numbers, array_unique($numbers)) as $number) {
            $violations[] = "number {$number} met twice";
        }
        $printingIds = [];
        foreach ($document['cards'] as $card) {
            if (!in_array($card['set'], $sets, true)) {
                $violations[] = "{$card['number']}: Set {$card['set']} not listed";
            }
            foreach ($card['printings'] as $printing) {
                $printingIds[] = $printing['id'];
                if (!str_starts_with($printing['id'], $card['number'])) {
                    $violations[] = "{$card['number']}: printing {$printing['id']} is another card's";
                }
                if (!in_array($printing['set'], $sets, true)) {
                    $violations[] = "{$printing['id']}: Set {$printing['set']} not listed";
                }
                if ($printing['base'] && $printing['set'] !== $card['set']) {
                    $violations[] = "{$card['number']}: base printing in {$printing['set']}, card in {$card['set']}";
                }
            }
            array_push($violations, ...self::keywordViolations($card));
        }
        foreach (array_diff_assoc($printingIds, array_unique($printingIds)) as $id) {
            $violations[] = "printing {$id} met twice";
        }
        $ordered = OnePieceSetOrder::sort(array_column($document['sets'], 'name', 'seriesId'));
        if (array_map('strval', $sets) !== $ordered) {
            $violations[] = 'sets not in family then number order (1.3): ' . implode(', ', $ordered) . ' expected';
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $card
     *
     * @return list<string>
     */
    private static function keywordViolations(array $card): array
    {
        $decoded = json_decode((string) file_get_contents(self::DICTIONARY), true, 512, \JSON_THROW_ON_ERROR);
        $dictionary = array_column($decoded['keywords'], null, 'id');
        $violations = [];
        foreach ($card['keywords'] as $keyword) {
            $entry = $dictionary[$keyword['id']] ?? null;
            if ($entry === null) {
                $violations[] = "{$card['number']}: keyword {$keyword['id']} is not in the dictionary";
            } elseif (isset($entry['parameter']) !== isset($keyword['value'])) {
                $violations[] = "{$card['number']}: keyword {$keyword['id']} value does not match its parameter";
            }
        }

        return $violations;
    }
}
