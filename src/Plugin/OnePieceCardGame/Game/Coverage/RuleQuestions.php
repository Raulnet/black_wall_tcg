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

    /** The gaps named as questions in `document/engine/README.md#qui-decide` and `Resolve/EffectCheck`. */
    public const array NAMED = [
        'coût : ① sans « You may » hors d\'une activation, facultatif ou non (2.8.4.1, 8.3.1.5)',
        'coût : `DON!! −X` sans « You may » d\'un effet non automatique, hors d\'une activation (8.3.1.6)',
        'portée d\'un « si » au-delà de la clause suivante (4.10.2)',
    ];

    /** The power « - » (`document/engine/README.md#puissance-non-imprimee`): not a skip, a card kept out of battle. */
    public const string UNKNOWN_POWER = 'question de règle : ce que vaut une puissance imprimée « - » (2.6)';

    public static function isQuestion(string $missing): bool
    {
        return str_starts_with($missing, self::PREFIX) || in_array($missing, self::NAMED, true);
    }
}
