<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If you showed off [a X], …* »** — la condition liée de `[Show Off]` (task-224, 832.1.c.1, 832.1.d) : la
 * TROISIÈME condition de ce dossier qui ne pose aucune question au plateau, la forme exacte
 * d'{@see AdditionalCostWasPaid}.
 *
 * ```
 * 832.1.c.1. Showing Off one or more Cards or Game Objects in this way can be referenced by linked abilities
 *            and instructions.
 * 832.1.d.1. The information referenced in this way is checked when the card/s in question are shown off
 *            during finalization. Any later changes to the shown off objects will not be considered.
 * ```
 *
 * <a id="deux-lecteurs-un-fait"></a>
 * ## Deux lecteurs, un fait — `AdditionalCostWasPaid` `#deux-lecteurs-un-fait` mot pour mot
 *
 * L'effet du SORT (`Primordial Roar`, `Rousing Display`) relit la charge utile de son item, que
 * `ChainItem::playFacts()` dérive des clefs de l'étape 2 ; la déclenchée de POSE (`The Empyrean`) relit le cri
 * `card_played`, qui porte la même clef. Le filtre « *a unit* » se lit sur la NOTE (ses types, 832.1.d.1),
 * jamais sur l'objet — qui peut avoir quitté sa zone depuis (832.1.c.4).
 *
 * <a id="absente-repond-non"></a>
 * **Une clef absente répond `false`**, et ce n'est pas une prudence : la carte n'avait pas `[Show Off]`, ou le
 * contrôleur n'a rien montré — dans les deux cas, rien n'est montré.
 *
 * **Le rang lu est celui de l'instance liée** (832.2.a) : une seule par carte au corpus, donc 0.
 */
final readonly class ShowedOff implements BoardPredicate
{
    /**
     * @param list<string> $cardTypes 133.3 — ce que l’objet montré devait être (« *a unit* ») ; `[]` n'exige rien
     */
    public function __construct(
        private array $cardTypes = [],
        private int $rank = 0,
    ) {
    }

    public function rule(): string
    {
        return EventFact::ShownOff->rule();
    }

    public function label(): string
    {
        return 'event_fact:' . EventFact::ShownOff->value . ($this->cardTypes === [] ? '' : ':' . implode('+', $this->cardTypes));
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $facts->shownOffAt($this->rank)?->isOfType($this->cardTypes) === true;
    }
}
