<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The closed vocabulary of the seat policies the Draft knows — E7 adds its own here, beside these.
 *
 * <a id="random-legal"></a>
 * `random_legal` (E5-9) is a NAMED ADMISSION: an action of the offer drawn at the seed, without any preference. It
 * comes in two draws, because « uniform » needs a « over what »: over the ACTIONS (`random_legal:action`), or over
 * the KINDS of action and then within the kind (`random_legal:kind`). The bare name `random_legal` is the default of
 * the two draws, and a trace always records the full name that played.
 *
 * <a id="not-for-nothing"></a>
 * `not_for_nothing:kind` (ADR 0309) is `random_legal:kind` that never activates, nor pays for, an effect that would
 * apply nothing — its head « si » false ({@see NotForNothing}). It is the DEFAULT of the Draft (`default()`): the
 * policy `onepiece:game:draft`, `onepiece:game:skipped` and `onepiece:draft:measure` play when none is named.
 *
 * <a id="declared"></a>
 * `declared` (one-piece E5/5.4, ADR 0495) draws nothing: it answers what a game without a seed declares
 * ({@see DeclaredAnswers}). It is built from its declaration, never by its name — `policy()` refuses it, no option
 * names it ({@see drawing()}), and no seat behaviour offers it: only the `decided_by` of the journal says it.
 */
#[Draft]
enum PolicyName: string
{
    case RandomLegalAction = 'random_legal:action';
    case RandomLegalKind = 'random_legal:kind';
    case NotForNothing = 'not_for_nothing:kind';
    case Declared = 'declared';

    public const string RANDOM_LEGAL = 'random_legal';

    /** The policy the Draft plays when none is named — measured in fiche 5.1, see its « Mesures ». */
    public static function default(): self
    {
        return self::NotForNothing;
    }

    /**
     * The policies that draw their answers, built by name — every case but `declared` ([above](#declared)).
     *
     * @return list<self>
     */
    public static function drawing(): array
    {
        return [self::RandomLegalAction, self::RandomLegalKind, self::NotForNothing];
    }

    /** A name as an option gives it: a full name, or the bare `random_legal`; anything else is refused. */
    public static function fromOption(string $name): self
    {
        if (self::RANDOM_LEGAL === $name) {
            return self::RandomLegalKind;
        }

        $names = array_map(static fn (self $case): string => $case->value, self::drawing());
        $drawing = self::tryFrom($name);
        if (null !== $drawing && self::Declared !== $drawing) {
            return $drawing;
        }

        throw new \InvalidArgumentException(sprintf(
            'Unknown seat policy "%s": expected %s.',
            $name,
            implode(', ', [self::RANDOM_LEGAL, ...$names]),
        ));
    }

    public function policy(): SeatPolicy
    {
        return match ($this) {
            self::RandomLegalAction => new RandomLegalAction(),
            self::RandomLegalKind => new RandomLegalKind(),
            self::NotForNothing => new NotForNothing(),
            self::Declared => throw new \LogicException('A declared policy is built from its declaration.'),
        };
    }
}
