<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * <a id="une-clause"></a>
 * **355.9.b (task-231) — UNE des alternatives qu'une clause de cible offre** : « *Banish a unit with 3 [M] or less OR
 * A GEAR* » (`Burn Away`), « *a unit at a battlefield or a gear* » (`Fading Memories`).
 *
 * ```
 * 355.9.b. It meets all targeting restrictions.
 * ```
 *
 * Une alternative est une classification (une), et ce que la carte dit de CETTE classification seulement : une borne
 * de Might constante (710 — la Might COURANTE, que seule une unité a), ou « *at a battlefield* » (141.1.a.1). La
 * contrainte les porte en DISJONCTION ({@see TargetRequirement::$anyOfClauses}) : la candidate est admise quand AU MOINS
 * UNE alternative tient, et un « *unit gear* » l'est par celle de ses deux classifications qui l'admet.
 */
final readonly class TargetClause
{
    public function __construct(
        public string $cardTypeId,
        /** 710 — une borne CONSTANTE, la seule que le corpus écrive dans une alternative. */
        public ?MightBound $mightBound = null,
        /** 141.1.a.1 — « *at a battlefield* » : la candidate est sur un Battlefield, jamais à une Base. */
        public bool $atBattlefield = false,
    ) {
        if ($mightBound !== null && $mightBound->constant === null) {
            throw new \LogicException('Rule 355.9.b: an alternative bounds Might by a printed number only.');
        }
    }

    /**
     * Cette alternative admet-elle la candidate ?
     *
     * @param list<string> $cardTypeIds    ses classifications imprimées
     * @param int|null     $might          sa Might COURANTE (710), `null` hors unité
     * @param bool         $atABattlefield est-elle sur un Battlefield (141.1.a.1)
     */
    public function admits(array $cardTypeIds, ?int $might, bool $atABattlefield): bool
    {
        return in_array($this->cardTypeId, $cardTypeIds, true)
            && ($this->mightBound === null || $this->mightBound->admits($might, null))
            && (!$this->atBattlefield || $atABattlefield);
    }

    /** Ce que `TargetRequirement::describe()` publie de l'alternative. */
    public function describe(): string
    {
        return $this->cardTypeId
            . ($this->mightBound === null ? '' : ':might:' . $this->mightBound->describe())
            . ($this->atBattlefield ? ':at_battlefield' : '');
    }
}
