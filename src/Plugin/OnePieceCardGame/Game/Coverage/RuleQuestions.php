<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * Which missing capabilities are OPEN QUESTIONS OF RULE, for Raulnet (fiche 4.2) — the head of the report: a gap
 * whose label starts `question de règle`, and the gaps the engine's documents name as questions without that prefix,
 * whose label a trace already carries and which are therefore read, not renamed (renaming them would move the bytes
 * of every trace). A test holds that each named label is still written by the engine.
 *
 * Classifying is not settling: the question stays open, and the effect skipped, until its fiche says otherwise.
 */
#[Draft]
final class RuleQuestions
{
    public const string PREFIX = 'question de règle';

    /** The gaps named as questions in `Resolve/EffectCheck`. */
    public const array NAMED = [
        'portée d\'un « si » au-delà de la clause suivante (4.10.2)',
    ];

    public static function isQuestion(string $missing): bool
    {
        return str_starts_with($missing, self::PREFIX) || in_array($missing, self::NAMED, true);
    }
}
