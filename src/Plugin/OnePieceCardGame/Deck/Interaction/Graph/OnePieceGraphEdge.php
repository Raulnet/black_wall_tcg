<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

/**
 * One end of a key in a deck's graph — one-piece E8/2.3, `document/deck-analyse/interactions.md#graphe`.
 *
 * `$node` is a card NUMBER, or a rule number when `$by` is `rule` (ADR 0610). `$by` says what links it to the key: for a
 * provider `rule`, `characteristic` (its printed characteristics answer the whole description, ADR 0611), `text` (its
 * text provides the form) or `leader` (the Leader meets the condition, ADR 0613); for a demander `demand`. `$sites`
 * are the places of its CardAst that carry the demand (`effect`, `node`, `printed`), empty for a provider.
 */
final readonly class OnePieceGraphEdge
{
    public const string RULE = 'rule';
    public const string CHARACTERISTIC = 'characteristic';
    public const string TEXT = 'text';
    public const string LEADER = 'leader';
    public const string DEMAND = 'demand';

    /** @param list<array{effect: string, node: string, printed: string}> $sites */
    public function __construct(public string $node, public string $by, public array $sites = [])
    {
    }

    /** @return array{node: string, by: string, sites: list<array{effect: string, node: string, printed: string}>} */
    public function payload(): array
    {
        return ['node' => $this->node, 'by' => $this->by, 'sites' => $this->sites];
    }
}
