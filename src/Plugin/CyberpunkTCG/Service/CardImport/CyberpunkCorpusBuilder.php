<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * The harvested pages → the TRACKED corpus (`Cards/cards.json`), a pure function: the same pages give the same bytes.
 *
 * **What it keeps is what does not change between two harvests of an unchanged card**: two harvests minutes apart
 * differ only in the signed `image_url`s (measured), so no URL is kept — a printing carries the FILE NAME of its
 * mirrored image instead. **What the source "selects" is dropped** (`language`, `printing_id`,
 * `selected_printing_id`, `set`, the card-level printed texts): it is one of the printings, all of which are kept
 * (ADR 0502), never deduplicated.
 *
 * The cards are sorted by `external_id`, their printings kept in the source's order. `text_keywords` is added: the
 * terms between braces of the English text (ADR 0503, 0504); the source's own `keywords` is copied as it is (empty).
 */
final class CyberpunkCorpusBuilder
{
    public const CARD_FIELDS = [
        'id', 'external_id', 'name', 'subname', 'display_name', 'slug', 'canonical_name', 'canonical_base_name',
        'card_type', 'color', 'cost', 'power', 'ram', 'is_eddiable', 'rarity', 'artist', 'print_number',
        'classifications', 'keywords', 'official_rules_text_en', 'flavor_text', 'legalities', 'legality', 'rulings',
    ];

    public const PRINTING_FIELDS = [
        'id', 'collector_number', 'set', 'language', 'rarity', 'finish', 'artist', 'localized_name',
        'printed_rules_text', 'official_rules_text',
    ];

    /**
     * @param list<array<string, mixed>> $pages
     * @return array{source: string, total: int, printings: int, cards: list<array<string, mixed>>}
     */
    public static function build(array $pages): array
    {
        $cards = [];
        $total = null;
        foreach ($pages as $page) {
            $total = $page['total'];
            foreach ((array) $page['items'] as $card) {
                $kept = self::card(\is_array($card) ? $card : []);
                $externalId = (string) $kept['external_id'];
                if (isset($cards[$externalId])) {
                    throw new \InvalidArgumentException(\sprintf('Carte servie deux fois : %s.', $externalId));
                }
                $cards[$externalId] = $kept;
            }
        }
        if ($total !== \count($cards)) {
            throw new \InvalidArgumentException(
                \sprintf('%d carte(s) lue(s), la source en annonce %s.', \count($cards), var_export($total, true)),
            );
        }
        ksort($cards, \SORT_STRING);
        $cards = array_values($cards);

        return [
            'source' => CyberpunkCardListClient::LIST_URL,
            'total' => \count($cards),
            'printings' => self::countUniquePrintings($cards),
            'cards' => $cards,
        ];
    }

    /** @param array<string, mixed> $corpus */
    public static function encode(array $corpus): string
    {
        return json_encode($corpus, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
            | \JSON_THROW_ON_ERROR) . "\n";
    }

    /**
     * @param array<mixed> $card
     * @return array<string, mixed>
     */
    private static function card(array $card): array
    {
        if (!\is_string($card['id'] ?? null) || !\is_string($card['external_id'] ?? null)) {
            throw new \InvalidArgumentException('Une carte sans `id` ni `external_id`.');
        }
        $kept = [];
        foreach (self::CARD_FIELDS as $field) {
            $kept[$field] = $card[$field] ?? null;
        }
        $kept['text_keywords'] = CyberpunkKeywordReader::read(
            \is_string($card['official_rules_text_en'] ?? null) ? $card['official_rules_text_en'] : null,
        );
        $printings = \is_array($card['printings'] ?? null) ? $card['printings'] : [];
        if ($printings === []) {
            throw new \InvalidArgumentException(\sprintf('La carte %s n\'a aucune impression.', $card['external_id']));
        }
        $kept['printings'] = array_map(
            static fn (mixed $printing): array => self::printing(
                \is_array($printing) ? $printing : [],
                $card['external_id'],
            ),
            array_values($printings),
        );

        return $kept;
    }

    /**
     * @param array<mixed> $printing
     * @return array<string, mixed>
     */
    private static function printing(array $printing, string $card): array
    {
        $set = $printing['set'] ?? null;
        if (!\is_string($printing['id'] ?? null) || !\is_string($printing['language'] ?? null)
            || !\is_array($set) || !\is_string($set['code'] ?? null) || !\is_string($set['name'] ?? null)
            || !\is_string($printing['collector_number'] ?? null)) {
            throw new \InvalidArgumentException(
                \sprintf('Une impression de %s sans id, Set, langue ou numéro.', $card),
            );
        }
        $kept = [];
        foreach (self::PRINTING_FIELDS as $field) {
            $kept[$field] = $field === 'set'
                ? ['code' => $set['code'], 'name' => $set['name']]
                : ($printing[$field] ?? null);
        }
        $url = $printing['source_image_url'] ?? $printing['image_url'] ?? null;
        $kept['image'] = CyberpunkCardImages::fileName($printing['id'], \is_string($url) ? $url : null);

        return $kept;
    }

    /**
     * The number of printings, once each is known to be served once.
     *
     * @param list<array<string, mixed>> $cards
     */
    private static function countUniquePrintings(array $cards): int
    {
        $seen = [];
        foreach ($cards as $card) {
            foreach ((array) $card['printings'] as $printing) {
                $id = \is_array($printing) ? (string) $printing['id'] : '';
                if (isset($seen[$id])) {
                    throw new \InvalidArgumentException(\sprintf('Impression servie deux fois : %s.', $id));
                }
                $seen[$id] = true;
            }
        }

        return \count($seen);
    }
}
