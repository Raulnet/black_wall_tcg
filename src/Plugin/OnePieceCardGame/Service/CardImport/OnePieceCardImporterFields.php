<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;

/**
 * The closed list of fields {@see OnePieceCardImporter} writes on a card, compared ONE BY ONE with what the row
 * holds (one-piece E1/3.1): a field is written only when its value differs, and its name is returned, so « inchangée »
 * means that no value differs — not that it was rewritten to the same value.
 *
 * **What is NOT in the list, on purpose**: `Card::$banned` and `Card::$foil` (curated by hand, `.agent/database.md`),
 * the shared `domains` and `classifications` vocabularies (Riftbound's; nothing of this game maps to them yet), and
 * the game (a card is found by its game, so it never differs).
 *
 * **`imgUrl`, the one field with a rule of its own**: the remote URL of the row's printing is written when the column
 * is empty or holds a remote URL (`http://`, `https://`); a LOCAL path — what the command (4.4) writes once the image
 * is mirrored ({@see OnePieceCardImporter::setImageUrl()}) — is kept. The importer cannot tell whether the remote
 * image changed behind a local copy: no column keeps the URL a mirror came from, so re-downloading is the command's
 * decision (`--force`), from the remote URLs the report carries.
 */
final class OnePieceCardImporterFields
{
    /**
     * @return list<string> the names of the fields that differ, written when `$write` is true
     */
    public static function sync(CardOnePiece $card, OnePieceCardImporterRow $row, CardSet $set, bool $write): array
    {
        $changed = [];
        foreach (self::fields($card, $row, $set) as $field => [$current, $wanted, $apply]) {
            if ($current === $wanted) {
                continue;
            }
            $changed[] = $field;
            if ($write) {
                $apply();
            }
        }

        return $changed;
    }

    public static function isLocal(?string $imgUrl): bool
    {
        return $imgUrl !== null && !str_starts_with($imgUrl, 'https://') && !str_starts_with($imgUrl, 'http://');
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed, 2: callable(): mixed}>
     */
    private static function fields(CardOnePiece $card, OnePieceCardImporterRow $row, CardSet $set): array
    {
        $image = self::isLocal($card->getImgUrl()) ? $card->getImgUrl() : $row->image;

        return [
            'originId' => [$card->getOriginId(), $row->printing, static fn () => $card->setOriginId($row->printing)],
            'cardNumber' => [$card->getCardNumber(), $row->number, static fn () => $card->setCardNumber($row->number)],
            'language' => [$card->getLanguage(), $row->language, static fn () => $card->setLanguage($row->language)],
            'name' => [$card->getName(), $row->name, static fn () => $card->setName($row->name)],
            'cardSet' => [$card->getCardSet()?->getOriginId(), $row->set, static fn () => $card->setCardSet($set)],
            'category' => [$card->getCategory(), $row->category, static fn () => $card->setCategory($row->category)],
            'colors' => [$card->getColors(), $row->colors, static fn () => $card->setColors($row->colors)],
            'types' => [$card->getTypes(), $row->types, static fn () => $card->setTypes($row->types)],
            'attributes' => [
                $card->getAttributes(),
                $row->attributes,
                static fn () => $card->setAttributes($row->attributes),
            ],
            'power' => [$card->getPower(), $row->power, static fn () => $card->setPower($row->power)],
            'cost' => [$card->getCost(), $row->cost, static fn () => $card->setCost($row->cost)],
            'life' => [$card->getLife(), $row->life, static fn () => $card->setLife($row->life)],
            'counter' => [$card->getCounter(), $row->counter, static fn () => $card->setCounter($row->counter)],
            'text' => [$card->getText(), $row->text, static fn () => $card->setText($row->text)],
            'triggerText' => [
                $card->getTriggerText(),
                $row->triggerText,
                static fn () => $card->setTriggerText($row->triggerText),
            ],
            'rarity' => [$card->getRarity(), $row->rarity, static fn () => $card->setRarity($row->rarity)],
            'block' => [$card->getBlock(), $row->block, static fn () => $card->setBlock($row->block)],
            'keywords' => [$card->getKeywords(), $row->keywords, static fn () => $card->setKeywords($row->keywords)],
            'imgUrl' => [$card->getImgUrl(), $image, static fn () => $card->setImgUrl($image)],
        ] + self::english($card, $row->english);
    }

    /**
     * The four columns of the English face (E4/1.1, ADR 0208), all `null` when the row has none.
     *
     * @return array<string, array{0: mixed, 1: mixed, 2: callable(): mixed}>
     */
    private static function english(CardOnePiece $card, ?OnePieceEnglishFace $face): array
    {
        $name = $face?->name;
        $types = $face?->types;
        $text = $face?->text;
        $trigger = $face?->triggerText;

        return [
            'englishName' => [$card->getEnglishName(), $name, static fn () => $card->setEnglishName($name)],
            'englishTypes' => [$card->getEnglishTypes(), $types, static fn () => $card->setEnglishTypes($types)],
            'englishText' => [$card->getEnglishText(), $text, static fn () => $card->setEnglishText($text)],
            'englishTriggerText' => [
                $card->getEnglishTriggerText(),
                $trigger,
                static fn () => $card->setEnglishTriggerText($trigger),
            ],
        ];
    }
}
