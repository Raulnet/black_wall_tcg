<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

/**
 * **Why the segmenter could not file a stretch of text** (one-piece E4/2.2): the reason an
 * {@see PartKind::Unsegmented} part carries. Closed, so that the measurement counts each.
 */
enum UnsegmentedReason: string
{
    /** `If …` or `When …` with no comma in its sentence to close it: the rest of the sentence is not cut. */
    case UnclosedOpening = 'unclosed_opening';
    /** A colon that is neither the end of a cost (not in the first sentence, or a second one) nor a list opener. */
    case StrayColon = 'stray_colon';
    /** A connector with no clause after it. */
    case DanglingConnector = 'dangling_connector';
    /** An option line (`•`) that no list colon announced. */
    case OrphanOption = 'orphan_option';
    /** A parenthesis without its pair on its line, an unbalanced delimiter or a character the lexer could not file. */
    case UnreadToken = 'unread_token';
}
