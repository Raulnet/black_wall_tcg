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
 * the two, and a trace always records the full name that played.
 */
#[Draft]
enum PolicyName: string
{
    case RandomLegalAction = 'random_legal:action';
    case RandomLegalKind = 'random_legal:kind';

    public const string RANDOM_LEGAL = 'random_legal';

    /** The draw `random_legal` names — measured in fiche 4.1, see its « Mesures ». */
    public static function default(): self
    {
        return self::RandomLegalKind;
    }

    /** A name as an option gives it: a full name, or the bare `random_legal`; anything else is refused. */
    public static function fromOption(string $name): self
    {
        if (self::RANDOM_LEGAL === $name) {
            return self::default();
        }

        $names = array_map(static fn (self $case): string => $case->value, self::cases());

        return self::tryFrom($name) ?? throw new \InvalidArgumentException(sprintf(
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
        };
    }
}
