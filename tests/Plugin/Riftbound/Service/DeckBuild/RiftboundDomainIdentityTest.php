<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use PHPUnit\Framework\TestCase;

/**
 * Rule `103.2.b`, and the one way of reading it that is wrong.
 *
 * The rule is an **all-of**, not an any-of: `103.2.b.4` says a multi-domain card is
 * permitted *only* in an identity containing **all** of its domains. Implemented as an
 * intersection test — "does the card share a domain with the identity" — a Fury/Chaos card
 * would walk into a Fury/Order deck, and it would look right on every mono-domain card,
 * which is 1012 of the 1181 in the corpus. That is why the failing case is tested first.
 */
final class RiftboundDomainIdentityTest extends TestCase
{
    private RiftboundDomainIdentity $identity;

    protected function setUp(): void
    {
        $this->identity = new RiftboundDomainIdentity();
    }

    public function test_a_multi_domain_card_needs_all_of_its_domains_in_the_identity(): void
    {
        $card = $this->card(['fury', 'chaos']);

        self::assertFalse(
            $this->identity->allows($card, ['fury', 'order']),
            'Sharing one domain is not enough — 103.2.b.4 requires all of them.',
        );
        self::assertTrue($this->identity->allows($card, ['fury', 'chaos']));
    }

    public function test_a_single_domain_card_needs_that_domain(): void
    {
        self::assertTrue($this->identity->allows($this->card(['fury']), ['fury', 'order']));
        self::assertFalse($this->identity->allows($this->card(['mind']), ['fury', 'order']));
    }

    /**
     * The rules call it "no Domain" (`163.1.a`); the corpus models it as a domain named
     * `colorless`. Treating it as a seventh domain would make 78 cards unplayable in every
     * deck, so it is allowed under every identity.
     */
    public function test_a_colourless_card_is_allowed_everywhere(): void
    {
        self::assertTrue($this->identity->allows($this->card(['colorless']), ['fury']));
        self::assertTrue($this->identity->allows($this->card(['colorless']), []));
        self::assertTrue($this->identity->allows($this->card(['fury', 'colorless']), ['fury']));
    }

    public function test_the_identity_comes_from_the_legend_and_nothing_else(): void
    {
        $deck = new Deck();
        $this->addLine($deck, $this->card(['fury', 'chaos']), RiftboundGroupResolver::LEGEND);
        $this->addLine($deck, $this->card(['mind']), RiftboundGroupResolver::MAIN);

        self::assertSame(['fury', 'chaos'], $this->identity->of($deck));
    }

    /** Un deck sans Legend n'a pas d'identité — c'est un état normal, pas une erreur. */
    public function test_a_deck_without_a_legend_has_no_identity(): void
    {
        self::assertSame([], $this->identity->of(new Deck()));
    }

    /**
     * @param list<string> $domains
     */
    private function card(array $domains): CardRiftbound
    {
        $card = new CardRiftbound();
        foreach ($domains as $slug) {
            $domain = new Domain();
            $domain->setOriginId($slug);
            $domain->setName(ucfirst($slug));
            $card->addDomain($domain);
        }

        return $card;
    }

    private function addLine(Deck $deck, CardRiftbound $card, string $section): void
    {
        $line = new DeckCard();
        $line->setCard($card);
        $line->setSection($section);
        $deck->addDeckCard($line);
    }
}
