<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;

/**
 * The Domain Identity of a deck — rule `103.2.b`.
 *
 * > Cards included in your deck must abide by your Domain Identity. Your deck's Domain
 * > Identity is dictated by the domains of your Champion Legend.
 *
 * This is the most consequential constraint of Riftbound deck construction and it was
 * missing from every layer of this project until the deck builder needed it: measured on
 * the corpus, a Legend carries two domains, so choosing one makes **two thirds of the
 * cards ineligible** (403 of 1181 for Fury + Order).
 *
 * The rule is stated once for the deck (`103.2.b`) and repeated for the Rune Deck
 * (`103.4.a.1`) and the Battlefields (`103.5.b`), so it applies to every group without
 * exception.
 */
final readonly class RiftboundDomainIdentity
{
    /**
     * What the corpus calls the domain of a card the rules describe as having **none**
     * (`163.1.a`). It is never part of an identity, and a card carrying it is constrained
     * by nothing — so it is allowed everywhere. Treating it as a seventh domain would make
     * 78 cards unplayable in every deck.
     */
    public const COLORLESS = 'colorless';

    /**
     * The identity of a deck, as domain slugs — empty while no Legend has been chosen,
     * which is a real state of a deck under construction and not an error.
     *
     * @return list<string>
     */
    public function of(Deck $deck): array
    {
        foreach ($deck->getDeckCards() as $line) {
            if ($line->getSection() !== RiftboundGroupResolver::LEGEND) {
                continue;
            }

            $card = $line->getCard();
            if ($card !== null) {
                return $this->domainsOf($card);
            }
        }

        return [];
    }

    /**
     * `103.2.b.4`: a multi-domain card is permitted **only** in an identity that contains
     * *all* of its domains — so the question is whether the card has a domain the identity
     * lacks, not whether it shares one. An "any of" test would let a Fury/Chaos card into a
     * Fury/Order deck, which is exactly what the rule forbids.
     *
     * @param list<string> $identity
     */
    public function allows(Card $card, array $identity): bool
    {
        $allowed = array_merge($identity, [self::COLORLESS]);

        foreach ($this->domainsOf($card) as $domain) {
            if (!in_array($domain, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function domainsOf(Card $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $domains[] = (string) $domain->getOriginId();
        }

        return $domains;
    }
}
