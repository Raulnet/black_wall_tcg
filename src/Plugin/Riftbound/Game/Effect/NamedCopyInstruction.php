<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **477.1.b / 718.1 — « *The equipped unit becomes a copy of that unit for as long as this is attached to
 * it* »** (`Shady Spectacles`, task-204) : l'objet auquel la SOURCE est attachée devient la copie de
 * l'unité que la source a CHOISIE à l'attache (`CardInstance` `#ce-qui-a-ete-nomme`), et la copie est TENUE
 * par la source (`CopyOf` `#tant-que-attache`) — le Cleanup rend l'objet à ce qu'il était dès que la source
 * ne lui est plus attachée.
 *
 * Une source détachée ou partie, une valeur jamais nommée, une unité choisie partie entre-temps : rien
 * n'est copié (359.3.e.6).
 */
final readonly class NamedCopyInstruction implements CompiledInstruction
{
    public function __construct(
        /** `NamedChoice::keyOf()` de la capacité qui a choisi l'unité copiée */
        public string $namedBy,
    ) {
        if (!NamedChoice::isAKey($namedBy)) {
            throw new \LogicException(sprintf('Rule 477.1.b: "%s" is not an ability key.', $namedBy));
        }
    }

    public function rule(): string
    {
        return '477.1.b';
    }

    public function label(): string
    {
        return 'copy:while_attached';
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
