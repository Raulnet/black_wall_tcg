<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * Why a line of a Cyberpunk deck list is refused — cyberpunk E4/2.1, the format written in `document/deck/README.md`.
 *
 * A closed list: every refusal of {@see CyberpunkDeckListParser} names one of these, with its line. None of them
 * resolves a name against the corpus — a name no card carries is the importer's refusal (E4/3.2), and so is a Legend
 * under a main-deck heading, which needs the card's type.
 */
enum CyberpunkDeckListRefusalReason: string
{
    /** A `#` line after the first content line: the list has one title, its first non-empty line. */
    case MisplacedTitle = 'misplaced_title';

    /** A `#` with nothing after it. */
    case EmptyTitle = 'empty_title';

    /** `// Word (count)` whose word opens no section (`// Eddies (5)`). */
    case UnknownHeading = 'unknown_heading';

    /** A known heading word followed by something that is not `(count)` (`// Units 15`, `// Units (x)`). */
    case MalformedHeading = 'malformed_heading';

    /** A card line with no valid heading above it — none yet, or the last one was refused. */
    case CardBeforeHeading = 'card_before_heading';

    /** A card line that does not start with a quantity (`Corpo Security`, `x3 Corpo Security`). */
    case MissingQuantity = 'missing_quantity';

    /** A quantity of 0. */
    case ZeroQuantity = 'zero_quantity';

    /** A quantity that starts with a digit but is not an integer (`2.5`, `3x`). */
    case QuantityNotAnInteger = 'quantity_not_an_integer';

    /** A quantity with no name after it, or `Name:` / `: Subtitle` with one side empty. */
    case MissingName = 'missing_name';

    public function message(): string
    {
        return match ($this) {
            self::MisplacedTitle => 'a title (`# name`) only opens the list',
            self::EmptyTitle => 'the title is empty',
            self::UnknownHeading => 'this heading opens no section of a Cyberpunk deck',
            self::MalformedHeading => 'a heading is `// Word (count)`, the count an integer',
            self::CardBeforeHeading => 'a card line needs a valid heading above it',
            self::MissingQuantity => 'a card line starts with its quantity',
            self::ZeroQuantity => 'a quantity is at least 1',
            self::QuantityNotAnInteger => 'a quantity is an integer',
            self::MissingName => 'a card line is `quantity Name` or `quantity Name: Subtitle`',
        };
    }
}
