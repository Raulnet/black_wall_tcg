<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionProvision;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;

/**
 * What a card provides by its PRINTED characteristics (ADR 0611) — one-piece E8/2.1: its English name, its English
 * types (ADR 0206), its attributes, its colours, its category, its printed cost and power; and, for a Leader, the
 * Leader conditions (ADR 0613). These say what the card IS: whether it fills a composed key is the question of its
 * description ({@see \App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription::matches()}), asked by the deck's graph.
 * A type or attribute a text gives (2.4.4, 2.5.7) is not read.
 */
final class OnePieceCharacteristicProvisions
{
    /** @return list<OnePieceInteractionProvision> */
    public static function of(OnePiecePopulationCard $card): array
    {
        $values = [
            ['name', $card->englishName],
            ...array_map(static fn (string $t): array => ['type', $t], $card->englishTypes),
            ...array_map(static fn (OnePieceAttribute $a): array => ['attribute', $a->value], $card->attributes),
            ...array_map(static fn (OnePieceColor $c): array => ['color', $c->value], $card->colors),
            ['category', $card->category?->value],
            ['bound', null === $card->cost ? null : 'cost:' . $card->cost],
            ['bound', null === $card->power ? null : 'power:' . $card->power],
        ];
        $provisions = [];
        foreach ($values as [$form, $value]) {
            if (null !== $value && '' !== $value) {
                $provisions[] = new OnePieceInteractionProvision(
                    $form,
                    OnePieceInteractionProvision::CHARACTERISTIC,
                    $value,
                    $value,
                );
            }
        }
        if (OnePieceCardCategory::Leader === $card->category) {
            $provisions[] = new OnePieceInteractionProvision(
                'leader_condition',
                OnePieceInteractionProvision::LEADER,
                $card->englishName,
                (string) $card->englishName,
            );
        }

        return $provisions;
    }
}
