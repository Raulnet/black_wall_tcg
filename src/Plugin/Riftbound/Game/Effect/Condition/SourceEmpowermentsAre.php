<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **442.1.c.1 / 364.3.a — « *While I'm [Empowered] three times* »** (`Kayle, Justified`, task-200) :
 * combien de fois la SOURCE a été Empowered, comparé à un nombre imprimé.
 *
 * ```
 * 442.1.a.   Empowered is a binary state. A Game Object is Empowered or it isn't.
 * 442.1.c.1. Some effects may grant a Game Object permission to be Empowered multiple times. Such an
 *            effect ignores this restriction.
 * ```
 *
 * Le booléen de la 442.1.a ne suffit pas dès qu'une permission laisse le compte monter : « *three
 * times* » répondu par `is_empowered` accorderait la passive au premier Empower. Le compte est un
 * état de l'objet ({@see \App\Plugin\Riftbound\Game\CardInstance} `#un-compte-sous-permission`),
 * qu'aucune couche ne calcule — une passive le lit donc sans relancer le point fixe de la 478.
 * Le sujet est la source de la passive ; une source qui a quitté le Board vaut zéro (442.2).
 */
final readonly class SourceEmpowermentsAre implements BoardPredicate
{
    public function __construct(
        private StatComparison $comparison,
        private int $quantity,
    ) {
    }

    public function rule(): string
    {
        return '442.1.c.1';
    }

    public function label(): string
    {
        return 'source_empowerments';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $count = $subject === null ? 0 : ($game->findCard($subject)?->empowermentCount() ?? 0);

        return $this->comparison->satisfiedBy($count, $this->quantity);
    }
}
