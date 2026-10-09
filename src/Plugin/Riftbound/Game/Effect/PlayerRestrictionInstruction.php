<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\PlayerRestriction;

/**
 * <a id="pourquoi"></a>
 * **« *Opponents can't play cards this turn* »** (`Brynhir Thundersong`), « *Its controller can't
 * play spells this turn* » (`Lilting Lullaby`) — l'instruction qui pose un droit retiré sur un JOUEUR
 * (054.1, schéma 1.54, task-145).
 *
 * Ce n'est PAS un {@see ModifierInstruction} : un modificateur pose un effet de couche sur un
 * OBJET (475-482), ce que ce droit n'est pas ({@see PlayerRestriction} `#pourquoi`). Traité par son
 * TYPE dans `EffectExecutor::perform()`, comme une désignation ou une inscription.
 *
 * <a id="qui"></a>
 * **Deux façons de nommer le joueur, exclusives** : les ADVERSAIRES du contrôleur de la résolution
 * (740.1.a — « *opponents* », `all_opponents`), ou le CONTRÔLEUR de l'objet qu'un pas antérieur a
 * désigné (189 — « *its controller* », `$ofStep`), lu à l'exécution.
 */
final readonly class PlayerRestrictionInstruction implements CompiledInstruction
{
    public function __construct(
        public PlayerRestriction $restriction,
        /** 740.1.a — `true` : les adversaires du contrôleur de la résolution. */
        public bool $opponents = false,
        /** 189 / 355.15 — le rang dont la cible nomme le joueur par son contrôleur. */
        public ?int $ofStep = null,
    ) {
        if ($opponents === ($ofStep !== null)) {
            throw new \LogicException('Rule 054.1: a player restriction names its players one way, exactly.');
        }
    }

    public function rule(): string
    {
        return $this->restriction->rule();
    }

    public function label(): string
    {
        return 'restrict_player';
    }

    /** `false` — un joueur n'est pas une cible de l'étape 2 ici : l'objet a été désigné plus tôt. */
    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
