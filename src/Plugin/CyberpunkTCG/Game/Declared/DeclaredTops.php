<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The orders of a declaration read against the origin of its game — cyberpunk E8/2.4: each entry becomes the
 * identity of one card of the pile, or the declaration is refused.
 *
 * <a id="resolution"></a>
 * - **an identity** (`s0-m12`) must be a card of that pile in the origin — the main deck of that seat for `decks` and
 *   `mulligans`, its Legends for `legends` (« a card the list does not have »);
 * - **a card key** (its slug) takes the first copy of the list that no entry of the same order has named — the
 *   identities first, then the keys in their order; more keys than copies is « a wrong number of copies » (7.3.3
 *   allows three, the list holds what it holds);
 * - **a card named twice** in one order, by identity or by key, is refused: a pile holds it once.
 *
 * What is returned is the top of the pile, as identities; the rest of the pile follows the order of the list, which is
 * the origin's (`GameOrigin`, ancre `identites`).
 */
final readonly class DeclaredTops
{
    /** @var array<string, array{list<string>, list<string>}> by `DeclaredPile` value, the identities on top */
    private array $tops;

    /** @var array<string, array{list<CardInstance>, list<CardInstance>}> by zone value, the origin's order */
    public array $lists;

    public function __construct(Declaration $declaration, GameState $origin)
    {
        $lists = [];
        $tops = [];
        foreach (DeclaredPile::cases() as $pile) {
            $zone = $pile->zone();
            $lists[$zone->value] = [$origin->seat(0)->cards($zone), $origin->seat(1)->cards($zone)];
            foreach ([0, 1] as $seat) {
                $tops[$pile->value][$seat] = self::resolve($pile, $seat, $declaration->order($pile, $seat), $lists[
                    $zone->value][$seat]);
            }
        }
        $this->lists = $lists;
        $this->tops = $tops;
    }

    /** @return list<string> the identities declared on top of this pile, in their order */
    public function top(DeclaredPile $pile, int $seat): array
    {
        return $this->tops[$pile->value][$seat];
    }

    /**
     * @param list<string>       $entries
     * @param list<CardInstance> $cards   the pile in the order of the list
     *
     * @return list<string>
     */
    private static function resolve(DeclaredPile $pile, int $seat, array $entries, array $cards): array
    {
        $where = sprintf('%s.%d', $pile->value, $seat);
        $ids = array_map(static fn (CardInstance $card): string => $card->id, $cards);
        $named = [];
        foreach ($entries as $index => $entry) {
            if (in_array($entry, $ids, true)) {
                $named[$index] = $entry;
            } elseif (1 === preg_match('/^s\d-[ml]\d+$/', $entry)) {
                throw new DeclarationRefused($where, sprintf('"%s" is not a card of %s.', $entry, $pile->label($seat)));
            }
        }
        self::refuseTwice($where, $named);
        foreach ($entries as $index => $entry) {
            if (!isset($named[$index])) {
                $named[$index] = self::firstCopy($where, $pile, $seat, $entry, $cards, $named);
            }
        }
        ksort($named);

        return array_values($named);
    }

    /** @param array<int, string> $named */
    private static function refuseTwice(string $where, array $named): void
    {
        foreach (array_count_values($named) as $identity => $times) {
            if ($times > 1) {
                throw new DeclarationRefused($where, sprintf('"%s" is named %d times.', $identity, $times));
            }
        }
    }

    /**
     * @param list<CardInstance> $cards
     * @param array<int, string> $named
     */
    private static function firstCopy(
        string $where,
        DeclaredPile $pile,
        int $seat,
        string $key,
        array $cards,
        array $named,
    ): string {
        $copies = array_values(array_filter($cards, static fn (CardInstance $card): bool => $card->card === $key));
        if ([] === $copies) {
            throw new DeclarationRefused($where, sprintf('%s has no card "%s".', ucfirst($pile->label($seat)), $key));
        }
        foreach ($copies as $copy) {
            if (!in_array($copy->id, $named, true)) {
                return $copy->id;
            }
        }

        throw new DeclarationRefused($where, sprintf(
            'it names "%s" more times than %s holds copies of it (%d).',
            $key,
            $pile->label($seat),
            count($copies),
        ));
    }
}
