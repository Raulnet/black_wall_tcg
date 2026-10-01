<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **818.3 — « *If it's equipped* » : l'objet qu'un pas antérieur a désigné est-il Equipped ?**
 * (task-165, `Azir, Ascendant`).
 *
 * ```
 * 818.3.   Equipped is the state of a Top-Most Card being Attached by one or more cards that are
 *          Equipment.
 * 818.3.b. A Top-Most Card is Equipped as long as one or more of its Attached cards are Equipment.
 * ```
 *
 * Un état DÉRIVÉ et jamais stocké (`Boardgame::attachedTo()` `#attaches`) : la question se pose
 * aux cartes attachées de l'instant et à leur tag imprimé (133.8.a). Le sujet est le RANG lié
 * (359.3.e.14), passé par l'exécuteur comme pour {@see SubjectHasState} ; un sujet absent répond
 * non (359.3.e.14.a).
 */
final readonly class BoundObjectIsEquipped implements BoardPredicate
{
    /**
     * 133.8.a — le tag tel que `PrintedCharacteristics::tagsOf()` le rend : son `originId`
     * (`equipment`), jamais l'étiquette imprimée. Écrit `'Equipment'` jusqu'à la task-167, la
     * condition ne répondait jamais oui (défaut antérieur trouvé par `Strike Down`).
     */
    private const EQUIPMENT = 'equipment';

    public function __construct(private PrintedCharacteristics $printed)
    {
    }

    public function rule(): string
    {
        return '818.3';
    }

    public function label(): string
    {
        return 'is_equipped';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($subject === null) {
            return false;
        }

        foreach ($game->attachedTo($subject) as $attached) {
            if (in_array(self::EQUIPMENT, $this->printed->tagsOf($attached), true)) {
                return true;
            }
        }

        return false;
    }
}
