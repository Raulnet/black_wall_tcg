<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardThumbnailer;

/**
 * Turns catalogue rows into the JSON the deck builder renders.
 *
 * Deliberately **not** a generic normalizer: the client renders these fields by name, so
 * the shape is a contract, and a serializer that reflects over the entity would change that
 * contract the day a column is added. Everything the catalogue shows is listed here or it
 * is not sent.
 *
 * Note what is absent: keywords. They live in the CardAst artifacts and
 * `KeywordDictionary.json`, not in the database, so there is nothing to serialize yet —
 * and an empty array that looks like "this card has no keywords" would be a lie. See
 * `.local/deck_builder.md` §13-9.
 */
final readonly class RiftboundCatalogSerializer
{
    public function __construct(private RiftboundCardThumbnailer $thumbnailer)
    {
    }

    /**
     * @param iterable<CardRiftbound> $cards
     *
     * @return list<array<string, mixed>>
     */
    public function cards(iterable $cards): array
    {
        $items = [];
        foreach ($cards as $card) {
            $items[] = $this->card($card);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    public function card(CardRiftbound $card): array
    {
        $image = $card->getImgUrl();

        return [
            'id' => $card->getId(),
            'cardId' => $card->getOriginId(),
            'name' => $card->getName(),
            'set' => $card->getCardSet()?->getName(),
            'rarity' => $card->getRarity(),
            'energy' => $card->getEnergy(),
            'power' => $card->getPower(),
            'might' => $card->getMight(),
            // The single number the curve and the cost filter agree on — see
            // `CardRiftbound::getConvertedCost()` for why it is a max and not a sum.
            'cost' => $card->getConvertedCost(),
            'banned' => $card->isBanned(),
            'domains' => $this->domains($card),
            'types' => $this->classifications($card, Classification::CATEGORY_CARD_TYPE),
            'superTypes' => $this->classifications($card, Classification::CATEGORY_SUPER_TYPE),
            'image' => [
                'full' => $image,
                // Null rather than a guessed path when the file is not there: the client
                // then shows the full image instead of a broken one. A corpus imported
                // before `riftbound:cards:thumbnails` existed is heavy, never broken.
                'thumb' => $this->thumbnailer->exists($image) ? $this->thumbnailer->thumbPath($image) : null,
            ],
        ];
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function domains(CardRiftbound $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $domains[] = ['id' => $domain->getId(), 'slug' => $domain->getOriginId(), 'name' => $domain->getName()];
        }

        return $domains;
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function classifications(CardRiftbound $card, string $category): array
    {
        $values = [];
        foreach ($card->getClassifications() as $classification) {
            if ($classification->getCategory() === $category) {
                $values[] = [
                    'id' => $classification->getId(),
                    'slug' => $classification->getOriginId(),
                    'name' => $classification->getName(),
                ];
            }
        }

        return $values;
    }
}
