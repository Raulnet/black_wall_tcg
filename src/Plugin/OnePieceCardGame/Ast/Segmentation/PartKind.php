<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

/**
 * **The closed list of what a part of an effect segment can be** (one-piece E4/2.2, `document/ast/segmenter.md`).
 * The parts of a section, in order, glue back into the section: every token is in exactly one part, so nothing is
 * read in silence and nothing is lost — what the segmenter cannot file is an {@see self::Unsegmented} part, named.
 */
enum PartKind: string
{
    /** A bracketed keyword of role `automatic_window` or `activation_window` (8.1.3.1.1, 8.1.3.2.1). */
    case Window = 'window';
    /** A validity condition (10.2.9, 10.2.11 to 10.2.13): `[DON!! x1]`, `[Your Turn]`, or its unbracketed form. */
    case Restriction = 'restriction';
    /** A keyword of role `effect_keyword` printed on its own at the head of the effect (10.1): `[Blocker]`. */
    case EffectKeyword = 'effect_keyword';
    /** The `/` between two headers (`[Main]/[Counter]`): one effect, two windows. */
    case HeaderSeparator = 'header_separator';
    /** A window written without brackets, `When …` or `At the start of …`, up to its comma (8.3.1.8). */
    case TextWindow = 'text_window';
    /** A condition `If …`, up to its comma, connector included (4.10.1). */
    case Condition = 'condition';
    /** `You may` opening a cost (8.3.1.4) or a clause (8.1.2). */
    case Optional = 'optional';
    /** The activation cost, what precedes the colon (8.3.1), `You may` and notes excluded. */
    case Cost = 'cost';
    /** The colon that closes a cost (8.3.1). */
    case CostColon = 'cost_colon';
    /** A colon that closes no cost: it opens the list of options printed on the lines that follow. */
    case ListColon = 'list_colon';
    /** What links a clause to the previous one: `Then,`, `, then`, `and then`, `;`, `and` before a verb (4.10). */
    case Connector = 'connector';
    /** The text of a clause, left in tokens: its verb and selectors are the parsers' (E4/2.3, 2.4). */
    case Body = 'body';
    /** `instead` closing a clause: a replacement effect (8.1.3.4). */
    case Replacement = 'replacement';
    /** `according to the rules`, `Under the rules of this game`: valid even in a secret zone (8.1.3.3.3). */
    case AccordingToRules = 'according_to_rules';
    /** The `•`, or the dash printed in its place, opening an option of a list. */
    case OptionMarker = 'option_marker';
    /** An explanatory note of a keyword or a DON!! symbol, set aside and counted (2.8.4.1). */
    case NoteDropped = 'note_dropped';
    /** A parenthesis that is the note of no keyword, kept as a gap to read (2.8.4.2). */
    case NoteKept = 'note_kept';
    /** A comma or a period that closes a span or a sentence. */
    case Punctuation = 'punctuation';
    /** White space, a line break included. */
    case Space = 'space';
    /** What the segmenter cannot file, with its reason. */
    case Unsegmented = 'unsegmented';
}
