<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\DeckMutationRefusedException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Applies one quantity change to a deck, and refuses the ones the rules forbid.
 *
 * **What it refuses and what it merely lets the checklist report** is the decision worth
 * reading here, because the two are not the same thing:
 *
 * - It **refuses** what could never become legal by adding another card: a copy limit
 *   (`103.3.b`), a card outside the deck's Domain Identity (`103.2.b`), a second Battlefield
 *   of the same name (`103.5.c`), a Chosen Champion whose tag does not match the Legend
 *   (`103.3.a.2`), a banned card (`103.3.e`).
 * - It **allows, and lets `RiftboundDeckLegality` report**, a group that is simply the wrong
 *   size — 13 runes, 39 main-deck cards. Those are states you pass through while swapping
 *   cards, and a builder that refuses the intermediate step forces you to remove before you
 *   can add, which is the wrong order for the card you are comparing.
 *
 * The mutation is applied to the entity graph only; the caller owns the transaction and the
 * flush, like every other importer and service of this plugin.
 */
final readonly class RiftboundDeckMutator
{
    /** 103.3.b — up to three copies of a card of the same **name**. */
    private const MAX_COPIES = 3;

    /** Groups that hold exactly one card, and which a second one replaces rather than joins. */
    private const SINGLETON_GROUPS = [
        RiftboundGroupResolver::LEGEND,
        RiftboundGroupResolver::CHAMPION,
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private RiftboundGroupResolver $groups,
        private RiftboundDomainIdentity $identity,
    ) {
    }

    /**
     * @param int|null $delta relative change, or null when `$quantity` is given
     * @param int|null $quantity absolute value, for the direct-entry field
     *
     * @throws DeckMutationRefusedException
     */
    public function apply(
        Deck $deck,
        CardRiftbound $card,
        ?string $group = null,
        ?int $delta = null,
        ?int $quantity = null,
    ): void {
        $target = $this->resolveGroup($card, $group);
        $line = $this->findLine($deck, $card, $target);
        $current = $line?->getQuantity() ?? 0;
        $wanted = max(0, $quantity ?? $current + (int) $delta);

        if ($wanted === $current) {
            return;
        }

        if ($wanted > $current) {
            $this->refuseIllegalAddition($deck, $card, $target, $wanted);
        }

        $this->write($deck, $card, $target, $line, $wanted);
        $deck->touch();
    }

    /**
     * The deduced group wins unless the caller names one the card is actually eligible for.
     *
     * @throws DeckMutationRefusedException
     */
    private function resolveGroup(CardRiftbound $card, ?string $requested): string
    {
        $eligible = $this->groups->eligibleGroups($card);

        if ($eligible === []) {
            throw new DeckMutationRefusedException(
                sprintf('"%s" is not a card a deck is built from.', (string) $card->getName()),
                '103',
            );
        }

        if ($requested === null) {
            return $this->groups->deduce($card) ?? $eligible[0];
        }

        if (!in_array($requested, $eligible, true)) {
            throw new DeckMutationRefusedException(
                sprintf(
                    '"%s" cannot go in the %s group — it belongs to %s.',
                    (string) $card->getName(),
                    $requested,
                    implode(' or ', $eligible),
                ),
                '103',
                $requested,
            );
        }

        return $requested;
    }

    /**
     * Every refusal that is about *adding*, in the order a player meets them.
     *
     * @throws DeckMutationRefusedException
     */
    private function refuseIllegalAddition(Deck $deck, CardRiftbound $card, string $group, int $wanted): void
    {
        if ($card->isBanned()) {
            throw new DeckMutationRefusedException(
                sprintf('"%s" is banned in this format.', (string) $card->getName()),
                '103.3.e',
                $group,
            );
        }

        $this->refuseOutsideIdentity($deck, $card, $group);

        if (in_array($group, self::SINGLETON_GROUPS, true) && $wanted > 1) {
            throw new DeckMutationRefusedException(
                sprintf('A deck holds a single %s.', $group),
                $group === RiftboundGroupResolver::LEGEND ? '103.2' : '103.3.a',
                $group,
            );
        }

        if ($group === RiftboundGroupResolver::CHAMPION) {
            $this->refuseMismatchedChampion($deck, $card);
        }

        if ($group === RiftboundGroupResolver::BATTLEFIELD) {
            $this->refuseDuplicateBattlefieldName($deck, $card);
        }

        $this->refuseOverCopyLimit($deck, $card, $group, $wanted);
    }

    /**
     * 103.2.b — the Domain Identity comes from the Champion Legend, so this can only be
     * checked once one is in the deck. An empty deck refuses nothing, which is why the
     * catalogue filters rather than waits.
     *
     * @throws DeckMutationRefusedException
     */
    private function refuseOutsideIdentity(Deck $deck, CardRiftbound $card, string $group): void
    {
        $identity = $this->identity->of($deck);
        if ($identity === [] || $this->identity->allows($card, $identity)) {
            return;
        }

        throw new DeckMutationRefusedException(
            sprintf(
                '"%s" is outside the deck\'s Domain Identity (%s).',
                (string) $card->getName(),
                implode(' / ', $identity),
            ),
            '103.2.b',
            $group,
        );
    }

    /**
     * 103.3.a.2 — the Chosen Champion matches the Legend on a **tag**, not on a name.
     *
     * @throws DeckMutationRefusedException
     */
    private function refuseMismatchedChampion(Deck $deck, CardRiftbound $card): void
    {
        $legend = $this->firstCardOf($deck, RiftboundGroupResolver::LEGEND);
        if ($legend === null) {
            throw new DeckMutationRefusedException(
                'Choose a Champion Legend first — the Chosen Champion has to match its tag.',
                '103.3.a.2',
                RiftboundGroupResolver::CHAMPION,
            );
        }

        $shared = array_intersect($this->groups->tags($card), $this->groups->tags($legend));
        if ($shared === []) {
            throw new DeckMutationRefusedException(
                sprintf(
                    '"%s" shares no champion tag with "%s".',
                    (string) $card->getName(),
                    (string) $legend->getName(),
                ),
                '103.3.a.2',
                RiftboundGroupResolver::CHAMPION,
            );
        }
    }

    /**
     * 103.5.c — a deck cannot include more than one Battlefield of the same name when it
     * needs several of them, which in Duel it always does.
     *
     * @throws DeckMutationRefusedException
     */
    private function refuseDuplicateBattlefieldName(Deck $deck, CardRiftbound $card): void
    {
        foreach ($this->linesOf($deck, RiftboundGroupResolver::BATTLEFIELD) as $line) {
            if ($line->getCard()?->getName() === $card->getName() && $line->getQuantity() > 0) {
                throw new DeckMutationRefusedException(
                    sprintf('"%s" is already one of the deck\'s Battlefields.', (string) $card->getName()),
                    '103.5.c',
                    RiftboundGroupResolver::BATTLEFIELD,
                );
            }
        }
    }

    /**
     * 103.3.b — the limit is on the **name**, and it spans the main deck and the Chosen
     * Champion together: two printings share a name, and counting by id would let six copies
     * of the same spell through in two editions.
     *
     * @throws DeckMutationRefusedException
     */
    private function refuseOverCopyLimit(Deck $deck, CardRiftbound $card, string $group, int $wanted): void
    {
        if (!in_array($group, [RiftboundGroupResolver::MAIN, RiftboundGroupResolver::CHAMPION], true)) {
            return;
        }

        $total = $wanted;
        foreach ([RiftboundGroupResolver::MAIN, RiftboundGroupResolver::CHAMPION] as $counted) {
            if ($counted === $group) {
                continue;
            }

            foreach ($this->linesOf($deck, $counted) as $line) {
                if ($line->getCard()?->getName() === $card->getName()) {
                    $total += $line->getQuantity();
                }
            }
        }

        if ($total > self::MAX_COPIES) {
            throw new DeckMutationRefusedException(
                sprintf('At most %d copies of "%s".', self::MAX_COPIES, (string) $card->getName()),
                '103.3.b',
                $group,
            );
        }
    }

    private function write(Deck $deck, CardRiftbound $card, string $group, ?DeckCard $line, int $wanted): void
    {
        if ($wanted === 0) {
            if ($line !== null) {
                $deck->removeDeckCard($line);
                $this->entityManager->remove($line);
            }

            return;
        }

        if ($line === null) {
            $line = new DeckCard();
            $line->setCard($card);
            $line->setSection($group);
            $deck->addDeckCard($line);
            $this->entityManager->persist($line);
        }

        $line->setQuantity($wanted);
    }

    private function findLine(Deck $deck, CardRiftbound $card, string $group): ?DeckCard
    {
        foreach ($this->linesOf($deck, $group) as $line) {
            if ($line->getCard()?->getId() === $card->getId()) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @return list<DeckCard>
     */
    private function linesOf(Deck $deck, string $group): array
    {
        $lines = [];
        foreach ($deck->getDeckCards() as $line) {
            if ($line->getSection() === $group) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    private function firstCardOf(Deck $deck, string $group): ?CardRiftbound
    {
        foreach ($this->linesOf($deck, $group) as $line) {
            $card = $line->getCard();
            if ($card instanceof CardRiftbound) {
                return $card;
            }
        }

        return null;
    }
}
