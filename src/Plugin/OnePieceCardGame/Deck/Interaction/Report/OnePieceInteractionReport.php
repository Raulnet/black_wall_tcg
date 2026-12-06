<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Report;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceCardInteractions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionIndex;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionProvision;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;

/**
 * The interaction keys COUNTED over a set of card numbers — one-piece E8/2.2, `onepiece:interactions:report`,
 * `document/deck-analyse/interactions.md#comptes`.
 *
 * It recounts nothing by itself: every card goes through {@see OnePieceInteractionIndex::of()}, and a count is the
 * number of card NUMBERS (ADR 0206) whose index carries at least one demand of a form on a side, one provision of a
 * form by an origin, or one unread entry of a reason. A card outside the index (`partial`, `unread`, no artifact) is
 * counted by its state, never as a card that asks for nothing. The forms are listed in the order of the dictionary,
 * a form no card carries keeping its zeros; the rule providers are those of the vocabulary (ADR 0610).
 */
final readonly class OnePieceInteractionReport
{
    /** The cards counted once whatever their side or origin. */
    public const string ANY = 'any';

    private const array ORIGINS = [
        OnePieceInteractionProvision::TEXT,
        OnePieceInteractionProvision::CHARACTERISTIC,
        OnePieceInteractionProvision::LEADER,
    ];

    public function __construct(private OnePieceInteractionIndex $index, private OnePieceInteractionSource $source)
    {
    }

    /**
     * @param list<OnePiecePopulationCard> $cards
     *
     * @return array<string, mixed> cards, copies, read, outside, carriers, forms, families, unread
     */
    public function scope(array $cards): array
    {
        $read = [];
        $outside = [];
        $copies = 0;
        foreach ($cards as $card) {
            $copies += $card->copies;
            $interactions = $this->index->of(
                $card,
                $this->source->artifact($card->number),
                $this->source->state($card->number),
            );
            if ($interactions->isRead()) {
                $read[] = $interactions;
                continue;
            }
            $outside[$interactions->state] = ($outside[$interactions->state] ?? 0) + 1;
        }
        ksort($outside, \SORT_STRING);
        $forms = $this->forms($read);

        return [
            'cards' => \count($cards),
            'copies' => $copies,
            'read' => \count($read),
            'outside' => $outside,
            'carriers' => $this->carriers($read),
            'forms' => $forms,
            'families' => $this->families($read, $forms),
            'unread' => $this->unread($read),
        ];
    }

    /**
     * @param list<OnePieceCardInteractions> $read
     *
     * @return array<string, int> cards demanding on each side, providing by their text, and carrying neither
     */
    private function carriers(array $read): array
    {
        $carriers = array_fill_keys([...self::sides(), 'text', 'none'], 0);
        foreach ($read as $card) {
            $sides = array_unique(array_map(static fn ($d): string => $d->side->value, $card->demands));
            foreach ($sides as $side) {
                ++$carriers[$side];
            }
            $text = [] !== array_filter(
                $card->provisions,
                static fn (OnePieceInteractionProvision $p): bool => OnePieceInteractionProvision::TEXT === $p->by,
            );
            $carriers['text'] += $text ? 1 : 0;
            $carriers['none'] += [] === $card->demands && !$text ? 1 : 0;
        }

        return $carriers;
    }

    /**
     * @param list<OnePieceCardInteractions> $read
     *
     * @return array<string, array{family: string, demand: array<string, int>, provide: array<string, int>,
     *     rules: list<string>}>
     */
    private function forms(array $read): array
    {
        $vocabulary = $this->index->vocabulary();
        $rules = $vocabulary->ruleProviders();
        $forms = [];
        foreach ($this->source->forms() as $form) {
            $forms[$form] = [
                'family' => (string) $vocabulary->family($form),
                'demand' => $this->demandCounts($read, [$form]),
                'provide' => $this->provisionCounts($read, [$form]),
                'rules' => array_values(array_unique(array_column($rules[$form] ?? [], 'rule'))),
            ];
        }

        return $forms;
    }

    /**
     * @param list<OnePieceCardInteractions>                                $read
     * @param array<string, array{family: string, demand: array<string, int>}> $forms
     *
     * @return array<string, array{forms: int, demand: array<string, int>, provide: array<string, int>}>
     */
    private function families(array $read, array $forms): array
    {
        $byFamily = [];
        foreach ($forms as $form => $row) {
            $byFamily[$row['family']][] = $form;
        }
        $families = [];
        foreach ($byFamily as $family => $members) {
            $families[$family] = [
                'forms' => \count($members),
                'demand' => $this->demandCounts($read, $members),
                'provide' => $this->provisionCounts($read, $members),
            ];
        }

        return $families;
    }

    /**
     * @param list<OnePieceCardInteractions> $read
     * @param list<string>                   $forms
     *
     * @return array<string, int> side => cards carrying a demand of one of these forms on it; `any`, on any side
     */
    private function demandCounts(array $read, array $forms): array
    {
        $counts = array_fill_keys([...self::sides(), self::ANY], 0);
        foreach ($read as $card) {
            $sides = [];
            foreach ($card->demands as $demand) {
                if (\in_array($demand->form, $forms, true)) {
                    $sides[$demand->side->value] = true;
                }
            }
            foreach (array_keys($sides) as $side) {
                ++$counts[$side];
            }
            $counts[self::ANY] += [] === $sides ? 0 : 1;
        }

        return $counts;
    }

    /**
     * @param list<OnePieceCardInteractions> $read
     * @param list<string>                   $forms
     *
     * @return array<string, int> origin => cards providing one of these forms by it; `any`, by any origin
     */
    private function provisionCounts(array $read, array $forms): array
    {
        $counts = array_fill_keys([...self::ORIGINS, self::ANY], 0);
        foreach ($read as $card) {
            $origins = [];
            foreach ($card->provisions as $provision) {
                if (\in_array($provision->form, $forms, true)) {
                    $origins[$provision->by] = true;
                }
            }
            foreach (array_keys($origins) as $origin) {
                ++$counts[$origin];
            }
            $counts[self::ANY] += [] === $origins ? 0 : 1;
        }

        return $counts;
    }

    /**
     * @param list<OnePieceCardInteractions> $read
     *
     * @return array<string, array{cards: int, forms: array<string, int>}> reason => cards, and cards per form
     */
    private function unread(array $read): array
    {
        $unread = [];
        foreach ($read as $card) {
            $seen = [];
            foreach ($card->unread as $entry) {
                $seen[$entry->reason][$entry->form] = true;
            }
            foreach ($seen as $reason => $forms) {
                $unread[$reason]['cards'] = ($unread[$reason]['cards'] ?? 0) + 1;
                foreach (array_keys($forms) as $form) {
                    $unread[$reason]['forms'][$form] = ($unread[$reason]['forms'][$form] ?? 0) + 1;
                }
            }
        }
        ksort($unread, \SORT_STRING);
        foreach ($unread as &$entry) {
            arsort($entry['forms']);
        }

        /* @var array<string, array{cards: int, forms: array<string, int>}> $unread */
        return $unread;
    }

    /** @return list<string> */
    private static function sides(): array
    {
        return array_map(
            static fn (OnePieceInteractionSide $side): string => $side->value,
            OnePieceInteractionSide::cases(),
        );
    }
}
