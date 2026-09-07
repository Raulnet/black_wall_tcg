<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * Un prédicat dont la réponse est **déclarée**, pour éprouver la STRUCTURE d'un `conditional` sans
 * dépendre de ce qu'une règle dit du plateau.
 *
 * C'est la même séparation que `DeclaredCharacteristics` : ce qu'un test veut voir ici est que la
 * bonne branche s'exécute, pas que la 740.2.a compte juste — cette moitié-là a son propre test
 * (`UnitIsAloneTest`). Un vrai prédicat aurait fait dépendre le test de deux choses à la fois.
 */
final readonly class AlwaysAnswers implements BoardPredicate
{
    public function __construct(private bool $answer)
    {
    }

    public function rule(): string
    {
        return '359.3.d';
    }

    public function label(): string
    {
        return $this->answer ? 'always' : 'never';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $this->answer;
    }
}
