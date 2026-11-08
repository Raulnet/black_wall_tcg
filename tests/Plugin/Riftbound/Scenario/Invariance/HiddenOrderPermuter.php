<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario\Invariance;

use App\Plugin\Riftbound\Game\Random\RandomOperation;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioPosition;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * <a id="permuter"></a>
 * **Les ordres déclarés de l'ADVERSAIRE, permutés sur ce que le siège sous test n'a pas vu** (task 5.2, ⚖️ C3).
 *
 * Les deux mélanges de la règle 114 de l'adversaire (`shuffle:main_deck:{a}`, `shuffle:rune_deck:{a}`) sont permutés
 * sur leurs places **cachées** ; tout le reste du scénario est recopié tel quel — les ordres du siège sous test, les
 * tirages (`picks`), les réponses déclarées, les lignes.
 *
 * <a id="une-place-et-son-instance"></a>
 * ## Une place de l'ordre et son instance
 *
 * `DeclaredRandomOperations::shuffle()` donne la j-ième occurrence d'un code à la j-ième instance de ce code dans
 * l'ordre où le moteur l'a reçue ; la mise en place les reçoit dans l'ordre de leur numéro de copie
 * (`RiftboundGameSetup::instanceId()`, `p{siège}:{carte}:{copie}`). Une place est donc rattachée à son instance
 * par le rang de copie, lu sur le snapshot 0 (main et deck pour le deck principal, deck de runes pour les runes).
 * Une place est **vue** quand le masque a montré son instance ; elle garde alors son code, ET son instance : une
 * permutation qui changerait le nombre de copies du même code placées avant elle lui donnerait une autre instance,
 * donc un autre fait public, et elle est retirée puis retirée de nouveau (`#rejet`).
 *
 * <a id="rejet"></a>
 * Le tirage est un `Randomizer` sur `Mt19937` à graine fixée : la même graine rend les mêmes permutations, et une
 * permutation égale à l'ordre déclaré, ou déjà tirée, ou qui déplacerait une instance vue, est rejetée.
 */
final class HiddenOrderPermuter
{
    private const ATTEMPTS = 1000;

    /**
     * @param array<string, string> $codes `cardId` → code de carte, la table que la source déclarée lit
     */
    public function __construct(private readonly array $codes)
    {
    }

    /**
     * @return array<string, Scenario> le nom de la permutation (ce qu'un écart cite) => le scénario permuté
     */
    public function permutations(Scenario $scenario, InvarianceDecision $reference, int $count, int $seed): array
    {
        $opponent = 1 - $scenario->seatUnderTest->index;
        $orders = $scenario->position->orders();
        self::refuseOpponentRecycle($scenario->slug, $orders, $opponent);
        $places = $this->places($orders, $reference, $opponent);
        $randomizer = new Randomizer(new Mt19937($seed));
        $found = [];
        for ($attempt = 0; count($found) < $count && $attempt < self::ATTEMPTS; ++$attempt) {
            $permuted = $orders;
            foreach ($places as $operation => [$hidden, $seen]) {
                $permuted[$operation] = self::permuteOne($orders[$operation], $hidden, $randomizer);
                if (!self::keepsSeenInstances($orders[$operation], $permuted[$operation], $seen)) {
                    continue 2;
                }
            }
            $key = json_encode($permuted, \JSON_THROW_ON_ERROR);
            if ($permuted !== $orders && !isset($found[$key])) {
                $found[$key] = $permuted;
            }
        }

        $named = [];
        foreach (array_values($found) as $rank => $permuted) {
            $named[self::name($rank, $seed, $permuted, $places)] = self::withOrders($scenario, $permuted);
        }

        return $named;
    }

    /**
     * Les places cachées et vues de chacun des deux mélanges de l'adversaire.
     *
     * @param array<string, list<string>> $orders
     *
     * @return array<string, array{list<int>, list<int>}>
     */
    private function places(array $orders, InvarianceDecision $reference, int $opponent): array
    {
        $pools = [
            RandomOperation::ShuffleMain->qualified((string) $opponent) => [ZoneId::MainDeck->value, ZoneId::Hand->value],
            RandomOperation::ShuffleRune->qualified((string) $opponent) => [ZoneId::RuneDeck->value],
        ];
        $places = [];
        foreach ($pools as $operation => $zones) {
            if (!isset($orders[$operation])) {
                continue;
            }
            $instances = $this->instancesByCode($reference->setUp, $opponent, $zones);
            $hidden = [];
            $seen = [];
            $rank = [];
            foreach ($orders[$operation] as $place => $code) {
                $key = self::codeKey($code);
                $instance = $instances[$key][$rank[$key] = ($rank[$key] ?? -1) + 1] ?? null;
                if ($instance !== null && in_array($instance, $reference->seen, true)) {
                    $seen[] = $place;
                } else {
                    $hidden[] = $place;
                }
            }
            $places[$operation] = [$hidden, $seen];
        }

        return $places;
    }

    /**
     * Les instances de l'adversaire dans les zones nommées du snapshot 0, par code, dans l'ordre des copies.
     *
     * @param array<string, mixed> $state
     * @param list<string>         $zones
     *
     * @return array<string, list<string>>
     */
    private function instancesByCode(array $state, int $opponent, array $zones): array
    {
        $byCode = [];
        foreach (self::cardNodes($state) as $node) {
            if ($node['ownerIndex'] === $opponent && in_array($node['zone'], $zones, true)) {
                $code = self::codeKey($this->codes[$node['cardId']] ?? $node['cardId']);
                $byCode[$code][(int) substr((string) strrchr($node['instanceId'], ':'), 1)] = $node['instanceId'];
            }
        }
        foreach ($byCode as $code => $copies) {
            ksort($copies);
            $byCode[$code] = array_values($copies);
        }

        return $byCode;
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<array{instanceId: string, cardId: string, ownerIndex: int, zone: string}>
     */
    private static function cardNodes(array $node): array
    {
        $found = [];
        if (is_string($node['instanceId'] ?? null) && is_string($node['cardId'] ?? null)
            && is_int($node['ownerIndex'] ?? null) && is_string($node['zone'] ?? null)) {
            $found[] = [
                'instanceId' => $node['instanceId'],
                'cardId' => $node['cardId'],
                'ownerIndex' => $node['ownerIndex'],
                'zone' => $node['zone'],
            ];
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                $found = [...$found, ...self::cardNodes($child)];
            }
        }

        return $found;
    }

    /**
     * @param list<string> $order
     * @param list<int>    $hidden
     *
     * @return list<string>
     */
    private static function permuteOne(array $order, array $hidden, Randomizer $randomizer): array
    {
        $codes = $randomizer->shuffleArray(array_map(static fn (int $place): string => $order[$place], $hidden));
        foreach ($hidden as $rank => $place) {
            $order[$place] = (string) $codes[$rank];
        }

        return array_values($order);
    }

    /**
     * `#une-place-et-son-instance` — chaque place vue garde le même nombre de copies de son code avant elle.
     *
     * @param list<string> $before
     * @param list<string> $after
     * @param list<int>    $seen
     */
    private static function keepsSeenInstances(array $before, array $after, array $seen): bool
    {
        foreach ($seen as $place) {
            $code = $before[$place];
            $count = static fn (array $order): int => count(array_keys(array_slice($order, 0, $place), $code, true));
            if ($after[$place] !== $code || $count($before) !== $count($after)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Une source déclarée qui recycle une main de l'adversaire (un mulligan) nomme des cartes que la permutation
     * déplace : la déclaration la contredirait. Refus nommé plutôt qu'un `DeclaredOrderMismatch` au milieu de la
     * partie — le jour où un scénario en déclare un, c'est ce test qu'il faut étendre.
     *
     * @param array<string, list<string>> $orders
     */
    private static function refuseOpponentRecycle(string $slug, array $orders, int $opponent): void
    {
        foreach (array_keys($orders) as $operation) {
            if (str_starts_with($operation, RandomOperation::Recycle->value . ':')
                && str_ends_with($operation, ':' . $opponent)) {
                throw new \LogicException(sprintf(
                    'Scenario "%s" declares an opponent recycle ("%s"): its cards come from the hidden hand the '
                    . 'invariance test permutes, so a permutation would contradict it. Extend InvarianceTest first.',
                    $slug,
                    $operation,
                ));
            }
        }
    }

    /**
     * @param array<string, list<string>>                $orders
     * @param array<string, array{list<int>, list<int>}> $places
     */
    private static function name(int $rank, int $seed, array $orders, array $places): string
    {
        $parts = [];
        foreach ($places as $operation => [$hidden, $seen]) {
            $parts[] = sprintf(
                '%s (%d hidden, %d seen) = [%s]',
                $operation,
                count($hidden),
                count($seen),
                implode(',', $orders[$operation]),
            );
        }

        return sprintf('permutation #%d of seed %d: %s', $rank + 1, $seed, implode('; ', $parts));
    }

    /**
     * @param array<string, list<string>> $orders
     */
    private static function withOrders(Scenario $scenario, array $orders): Scenario
    {
        $position = ScenarioPosition::fromStart(
            $scenario->position->decks(),
            $orders,
            $scenario->position->picks(),
        );

        return new Scenario(
            $scenario->slug,
            $scenario->title,
            $scenario->source,
            $position,
            $scenario->seatUnderTest,
            $scenario->opponentAnswers,
            $scenario->lines,
            $scenario->expectedProfile,
            $scenario->decisiveHypothesis,
            $scenario->reversalCondition,
            $scenario->verdict,
            $scenario->revisions,
        );
    }

    private static function codeKey(string $code): string
    {
        return strtoupper(trim(explode('/', $code, 2)[0]));
    }
}
