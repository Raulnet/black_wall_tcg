<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;

/**
 * Which group a card goes into — deduced from its type, never chosen by the user.
 *
 * The rules already answer this question (`103.2` to `103.5`), so letting the client pick
 * would mean two sources of truth for one fact, and the wrong one would be the one that
 * types. The client only speaks up in the two cases where the rules genuinely leave a
 * choice, and even then the server checks that the choice is legal.
 *
 * The two real ambiguities:
 *
 * - **`champion`** — the Chosen Champion is a champion **unit** whose champion tag matches
 *   the Champion Legend's (`103.3.a.2`). A deck holds exactly one, but the same card is a
 *   perfectly ordinary main-deck unit otherwise. Nothing in the card says which role it is
 *   playing, so the caller says.
 * - **`sideboard`** — the rulebook does not mention it at all (verified twice), so no rule
 *   can deduce it. Anything main-deck eligible is sideboard eligible.
 *
 * Section ids are the ones `RiftboundDeckListParser::SECTIONS` already writes, because the
 * text format and the builder must produce the same rows — the deck list is the export.
 */
final readonly class RiftboundGroupResolver
{
    public const LEGEND = 'legend';

    public const CHAMPION = 'champion';

    public const BATTLEFIELD = 'battlefield';

    public const RUNE = 'rune';

    public const MAIN = 'main';

    public const SIDEBOARD = 'sideboard';

    /** Card type => the only group that type can sit in. */
    private const BY_TYPE = [
        'legend' => self::LEGEND,
        'battlefield' => self::BATTLEFIELD,
        'rune' => self::RUNE,
        'unit' => self::MAIN,
        'spell' => self::MAIN,
        'gear' => self::MAIN,
    ];

    /** Display order — the setup order of rule 110, not a frequency-of-use ranking. */
    public const ORDER = [
        self::LEGEND,
        self::CHAMPION,
        self::BATTLEFIELD,
        self::RUNE,
        self::MAIN,
        self::SIDEBOARD,
    ];

    /**
     * The group a card belongs to when nobody says otherwise.
     *
     * Null for a card whose type is not one this game builds decks from — a token, say.
     * The caller turns that into a refusal rather than dropping the card somewhere.
     */
    public function deduce(CardRiftbound $card): ?string
    {
        foreach ($this->types($card) as $type) {
            if (isset(self::BY_TYPE[$type])) {
                return self::BY_TYPE[$type];
            }
        }

        return null;
    }

    /**
     * Every group this card may legally sit in, deduced group included.
     *
     * This is what the client needs to know whether to ask a question at all: one entry
     * means there is nothing to choose.
     *
     * @return list<string>
     */
    public function eligibleGroups(CardRiftbound $card): array
    {
        $deduced = $this->deduce($card);
        if ($deduced === null) {
            return [];
        }

        if ($deduced !== self::MAIN) {
            return [$deduced];
        }

        $groups = [self::MAIN, self::SIDEBOARD];

        // 103.3.a.2 — only a champion unit can be the Chosen Champion. The tag match against
        // the Legend is checked at mutation time, where the Legend is known.
        if ($this->isChampionUnit($card)) {
            array_unshift($groups, self::CHAMPION);
        }

        return $groups;
    }

    public function isChampionUnit(CardRiftbound $card): bool
    {
        return in_array('unit', $this->types($card), true)
            && in_array('champion', $this->superTypes($card), true);
    }

    /**
     * The champion tags of a card — `103.3.a.2` matches the Chosen Champion to the Legend
     * on these, not on the card name: "Loose Cannon has the tag *Jinx*", and so do the two
     * champion units a Jinx legend may choose.
     *
     * @return list<string>
     */
    public function tags(CardRiftbound $card): array
    {
        return $this->classifications($card, Classification::CATEGORY_TAG);
    }

    /**
     * @return list<string>
     */
    private function types(CardRiftbound $card): array
    {
        return $this->classifications($card, Classification::CATEGORY_CARD_TYPE);
    }

    /**
     * @return list<string>
     */
    private function superTypes(CardRiftbound $card): array
    {
        return $this->classifications($card, Classification::CATEGORY_SUPER_TYPE);
    }

    /**
     * @return list<string>
     */
    private function classifications(CardRiftbound $card, string $category): array
    {
        $values = [];
        foreach ($card->getClassifications() as $classification) {
            if ($classification->getCategory() === $category) {
                $values[] = (string) $classification->getOriginId();
            }
        }

        return $values;
    }
}
