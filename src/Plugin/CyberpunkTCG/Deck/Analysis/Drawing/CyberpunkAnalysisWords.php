<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The screen words of the identifiers the analysis payloads serve — cyberpunk E6/3.2, the table the builder's drawer
 * keeps in `analysislabels.js` and `analysisview.js` (cyberpunk E5/5.6), written once more for the server's drawing.
 * An identifier this table does not know is shown AS SERVED, never blank.
 */
final readonly class CyberpunkAnalysisWords
{
    private const array LABELS = [
        'not_modelled' => 'Not modelled',
        'cards_seen' => 'Among the cards seen',
        'static_on_cards_seen' => 'Printed on the cards seen',
        'value_pair' => 'A value-pair of Gigs',
        'different_values' => 'Gigs with different values',
        'rolled_min_max' => 'A min or max value rolled',
        'min_max' => 'A min or max value',
        'parity' => 'An even or odd value',
        'threshold' => 'A value against a threshold',
        'value_threshold' => 'A value against a threshold',
        'die' => 'A die size',
        'all' => 'Several requirements at once',
        'versus_rival' => 'Compared with the rival',
        'difference_with_rival' => 'A difference with the rival',
        'referenced_gig' => 'A Gig designated by reference',
        'rival_gig' => 'A rival Gig',
        'value_as_amount' => 'A Gig value used as an amount',
        'value_versus_card' => 'A Gig value compared with a card',
        'other' => 'Another comparison',
        'depends_on_the_rival_gigs' => 'Depends on the rival\'s Gigs',
        'depends_on_a_card_characteristic' => 'Depends on a characteristic of a card',
        'reads_a_gig_designated_by_reference' => 'Reads a Gig designated by reference',
        'a_quantity_not_a_condition' => 'A quantity, not a condition',
        'depends_on_a_change_of_the_gig' => 'Depends on a change of the Gig',
        'increase' => 'Increase a Gig',
        'decrease' => 'Decrease a Gig',
        'adjust' => 'Adjust a Gig up or down',
        'set' => 'Set a Gig to a value',
        'swap' => 'Swap Gigs',
        'reroll' => 'Reroll a Gig',
        'this_card' => 'This card\'s own cost',
        'another' => 'Another card\'s cost',
        'free' => 'Played for free',
    ];

    private const array ASSUMPTIONS = [
        'adr-0580' => 'One card sold on each turn it is possible',
        'adr-0581' => 'A Legend with a cost may join the field, and costs a resource then',
        'adr-0582' => 'The de-ramp is published as two tables side by side',
        'adr-0583' => 'Calling a Legend is not taken from the €$',
        'adr-0584' => 'The complete CardAst, recompiled in memory',
        'adr-0585' => 'Every readable deck is analysed, even an illegal one',
        'adr-0587' => 'Street Cred as an expectation, both orders of dice side by side',
        'adr-0588' => 'The cards that change the value of a Gig are counted',
        'adr-0589' => 'Turns 1 to 10',
        'adr-0590' => 'Counted by effect group, then by verb and keyword',
        'adr-0591' => 'Both seats published',
        'adr-0592' => 'The sideboard is outside the analysis',
        'adr-0593' => 'The first player draws on their first turn',
    ];

    private const array SEATS = ['first' => 'First player', 'second' => 'Second player'];

    /** The words of a served identifier, or the identifier itself. */
    public function label(mixed $id): string
    {
        $key = \is_scalar($id) ? (string) $id : '';

        return self::LABELS[$key] ?? $key;
    }

    public function assumption(string $id): string
    {
        return self::ASSUMPTIONS[$id] ?? $id;
    }

    public function seat(string $seat): string
    {
        return self::SEATS[$seat] ?? $seat;
    }
}
