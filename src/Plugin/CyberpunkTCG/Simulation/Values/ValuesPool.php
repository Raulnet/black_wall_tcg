<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

/**
 * The pool a value without a baseline is situated in (`document/values/README.md#scenario`): its members, each with
 * the readings its mark is taken from. Every member weighs the same ({@see ValueReferences}).
 *
 * <a id="moins-de-deux"></a>
 * **A pool of fewer than two members is none**: a deck alone would be worth 100 % by construction.
 *
 * A member is its readings, by the rank of the campaign they come from.
 *
 * @phpstan-type Member array<int, list<SeatRead>>
 */
final readonly class ValuesPool
{
    public const string STUDIED = 'studied_decks';

    public const string OPPONENTS = 'deck_and_opponents';

    /** @var list<Member> */
    public array $members;

    /**
     * @param string $kind what a member is: the studied deck of a campaign, or a deck of the only one studied
     * @param int $campaigns how many campaigns the marks come from
     * @param list<Member> $members
     * @param list<string> $sharedSignatures those that hide several opponents: there is no pool then
     */
    private function __construct(
        public string $kind,
        public int $campaigns,
        array $members,
        public array $sharedSignatures = [],
    ) {
        $this->members = \count($members) < 2 || [] !== $sharedSignatures ? [] : $members;
    }

    /** @param list<list<SeatRead>> $campaigns the readings of each; a member is the studied deck of one campaign */
    public static function ofStudiedDecks(array $campaigns): self
    {
        $members = [];
        foreach ($campaigns as $rank => $reads) {
            $members[] = [$rank => self::seat($reads, 'deck')];
        }

        return new self(self::STUDIED, \count($campaigns), $members);
    }

    /**
     * The deck every one of these campaigns studies, and each of its opponents, with the readings of its own seat.
     *
     * <a id="signature-partagee"></a>
     * **A synthesis files its opponents by signature**: behind one that gathers several lists, their readings are
     * added and no list has a mark of its own. The pool is then refused, never approached.
     *
     * The deck met as its own opponent is one deck: it keeps the mark of the seat studied.
     *
     * @param list<array<string, mixed>> $syntheses
     * @param list<list<SeatRead>> $campaigns the readings of each, in the same order
     */
    public static function ofDeckAndOpponents(string $deck, array $syntheses, array $campaigns): self
    {
        $members = [$deck => []];
        $shared = [];
        foreach ($syntheses as $rank => $synthesis) {
            $members[$deck][$rank] = self::seat($campaigns[$rank], 'deck');
            foreach ($synthesis['opponents'] as ['signature' => $signature, 'lists' => $lists]) {
                if (1 !== \count($lists)) {
                    $shared[$signature] = $signature;
                } elseif ($deck !== $lists[0]) {
                    $members[$lists[0]][$rank] = self::seat($campaigns[$rank], 'opponent', $signature);
                }
            }
        }

        return new self(self::OPPONENTS, \count($campaigns), array_values($members), array_values($shared));
    }

    /**
     * @param list<SeatRead> $reads
     *
     * @return list<SeatRead>
     */
    private static function seat(array $reads, string $seat, ?string $signature = null): array
    {
        return array_values(array_filter(
            $reads,
            static fn (SeatRead $read): bool => $seat === $read->seat
                && (null === $signature || $signature === $read->signature),
        ));
    }
}
