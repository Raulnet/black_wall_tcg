<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * The instructions of a CardAst that change a Gig's value — cyberpunk E5/2.8, ADR 0588: by genre, the verb of the
 * instruction — `increase` (6.4.1), `decrease` (6.4.2), `adjust` (either way, 6.4), `set` (6.5), `swap` (6.7: the
 * values stay, the Gigs change sides) and `reroll` (a Gig rolled again). An instruction forbidden (`cannot`) changes
 * nothing and is not counted.
 *
 * The printed amount is the instruction's `amount.value` (« by up to 2 » is 2, `up_to: true`: a MAXIMUM, 2.8); a `set`,
 * a `swap` and a `reroll` print none (`null`). Whose Gig changes — the player's, the rival's — is chosen by the player
 * when the target is « a Gig », and is not read.
 */
final readonly class CyberpunkGigChanges
{
    public const array GENRES = ['increase', 'decrease', 'adjust', 'set', 'swap', 'reroll'];

    /**
     * The changes of a CardAst, by genre: the sum of their printed amounts (`null` when none prints one), and whether
     * one of them is a maximum.
     *
     * @param array<string, mixed> $ast
     *
     * @return array<string, array{amount: int|null, up_to: bool}>
     */
    public function of(array $ast): array
    {
        $found = [];
        self::walk($ast['lines'] ?? [], $found);

        return $found;
    }

    /** @param array<string, array{amount: int|null, up_to: bool}> $found */
    private static function walk(mixed $node, array &$found): void
    {
        if (!\is_array($node)) {
            return;
        }
        $verb = $node['verb'] ?? null;
        $isChange = 'instruction' === ($node['kind'] ?? null) && \in_array($verb, self::GENRES, true)
            && 'cannot' !== ($node['modality'] ?? null);
        if ($isChange) {
            $amount = \is_array($node['amount'] ?? null) && \is_int($node['amount']['value'] ?? null)
                ? abs($node['amount']['value']) : null;
            $previous = $found[$verb] ?? ['amount' => null, 'up_to' => false];
            $found[$verb] = [
                'amount' => null === $amount ? $previous['amount'] : ($previous['amount'] ?? 0) + $amount,
                'up_to' => $previous['up_to'] || true === ($node['amount']['upTo'] ?? null),
            ];
        }
        foreach ($node as $child) {
            self::walk($child, $found);
        }
    }
}
