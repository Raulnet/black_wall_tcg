<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **383.4.g / 383.4.g.1 — « *activate the conquer effects of units here* »** (`Reckoner's Arena`,
 * ogn-286-298, task-159).
 *
 * ```
 * 383.4.g.   Some effects may instruct a player to "activate" one of these named triggered
 *            abilities.
 * 383.4.g.1. To do so, that player checks the condition of all of the specified effects, as if they
 *            had fulfilled the named part of the condition. … For each unit at the battlefield, you
 *            will check the trigger condition of their conquer effects …
 * 383.4.c.   Conquer Effects are Triggered Abilities whose Condition includes a Unit participating
 *            in, and successfully Conquering a Battlefield.
 * ```
 *
 * <a id="une-emission-synthetique"></a>
 * ## Une émission SYNTHÉTIQUE, bornée aux unités d'ici — pas un `for_each`
 *
 * Ce n'est pas une suite d'instructions à exécuter mais une question posée au détecteur : chaque
 * capacité « *conquer* » des unités de ce Battlefield se lit comme si la partie « conquer » de sa
 * Condition était remplie, et le RESTE de la Condition s'évalue normalement. L'exécution crie donc un
 * `conquered` par siège qui a des unités ici — participants : ces unités — que le détecteur n'écoute
 * QUE chez elles (`EmittedEvent::$activatedFor`). Le fait n'entre pas au registre du tour : aucun
 * Conquer n'a eu lieu, et un « *the first time you conquer* » ne doit pas le compter
 * (`Boardgame::emitActivation()`). Rien n'est stocké.
 */
final readonly class ActivatedTriggersInstruction implements CompiledInstruction
{
    public function __construct(public GameEvent $event)
    {
        if ($event !== GameEvent::Conquered) {
            throw new \LogicException('Rule 383.4.g: only conquer effects are activated by this engine.');
        }
    }

    public function rule(): string
    {
        return '383.4.g.1';
    }

    public function label(): string
    {
        return 'activate_triggers:' . $this->event->value;
    }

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
