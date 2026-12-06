<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigReader;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigReading;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionSide;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionUnread;

/**
 * The value of a Gig a card reads, one sub-key per way of reading — cyberpunk E5/2.9, ADR 0599. The readings are
 * those {@see CyberpunkGigReader} of the 2.8 finds, unchanged: no second reader, no second vocabulary. Each form
 * falls in its sub-key; an `all` reading in the sub-key of each requirement it joins.
 *
 * Two events read a die without reading a value, and are walked here: « When you roll in a Gig » (`gig:die_event`)
 * and a Rival changing a friendly Gig (« When a Rival adjusts or swaps 1 or more friendly Gigs »,
 * `rival:gig:change`).
 */
final readonly class CyberpunkGigDemands
{
    private const array SUB_KEYS = [
        'value_pair' => 'gig:value_pair',
        'min_max' => 'gig:min_max',
        'parity' => 'gig:parity',
        'value_threshold' => 'gig:threshold',
        'different_values' => 'gig:different_values',
        'value_versus_card' => 'gig:card_characteristic',
        'value_as_amount' => 'gig:card_characteristic',
        'rolled_min_max' => 'gig:die_event',
        'rolled_die' => 'gig:die_event',
        'die' => 'gig:die_event',
    ];
    private const array CHANGES = ['roll_in', 'adjust', 'swap', 'increase', 'decrease', 'set'];

    public function __construct(private CyberpunkGigReader $reader = new CyberpunkGigReader())
    {
    }

    /** @param array<string, mixed> $ast */
    public function readings(array $ast, CyberpunkDemandCollector $demands): void
    {
        foreach ($this->reader->read($ast) as $reading) {
            foreach ($this->keys($reading) as $key) {
                $demands->demand($key, CyberpunkInteractionSide::Own, $reading->form, $reading->printed);
            }
            if ('referenced_gig' === $reading->form) {
                $demands->unread(CyberpunkInteractionUnread::REFERENCED_GIG, 'gig', $reading->printed);
            }
            if ('rival_gig' === $reading->form) {
                $demands->demand('rival:gig:value', CyberpunkInteractionSide::Rival, $reading->form, $reading->printed);
            }
        }
    }

    public static function event(CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $node = $spot->node;
        $verbs = \is_array($node['verbs'] ?? null) ? $node['verbs'] : [];
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $types = \is_array($target['types'] ?? null) ? $target['types'] : [];
        if ('event' !== ($node['kind'] ?? null) || !\in_array('gig', $types, true)
            || [] === array_intersect(self::CHANGES, $verbs)) {
            return;
        }
        $demands->add('gig:die_event', CyberpunkNodeSide::ofActor($node), 'event', $spot, [], 'rival:gig:change');
    }

    /** @return list<string> the sub-keys of a reading of the deck's own Gigs or Street Cred */
    private function keys(CyberpunkGigReading $reading): array
    {
        if (CyberpunkGigReading::STREET_CRED === $reading->family) {
            return ['gig:street_cred'];
        }
        if ('changed_gig' === $reading->form) {
            return [self::SUB_KEYS[self::requirementForm($reading->params)]];
        }
        if ('all' !== $reading->form) {
            return isset(self::SUB_KEYS[$reading->form]) ? [self::SUB_KEYS[$reading->form]] : [];
        }
        $keys = [];
        foreach (\is_array($reading->params['of'] ?? null) ? $reading->params['of'] : [] as $requirement) {
            $keys[] = self::SUB_KEYS[self::requirementForm(\is_array($requirement) ? $requirement : [])];
        }

        return array_values(array_unique($keys));
    }

    /** @param array<mixed> $requirement the form a requirement of an `all` reading would have alone */
    private static function requirementForm(array $requirement): string
    {
        return match ($requirement['comparison'] ?? null) {
            null => isset($requirement['states']) ? 'min_max' : 'die',
            'even', 'odd' => 'parity',
            default => 'value_threshold',
        };
    }
}
