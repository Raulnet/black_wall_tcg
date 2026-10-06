<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **477.1.a — « *I gain that tag* »** (task-185, `Ivern, Friend to All` : « *As you play me, choose
 * Bird, Cat, Dog, or Poro. I gain that tag.* »).
 *
 * ```
 * 477.1.a. This layer deals with effects that grant, remove, or replace inherent traits of Game
 *          Objects. Name Super Type Type Tags Controller Cost Domain
 * ```
 *
 * <a id="pourquoi"></a>
 * ## Un tag gagné se STOCKE sur l'objet, parce que rien ne le redérive
 *
 * Le tag gagné est celui que le contrôleur a CHOISI (355.3, un mode de la capacité), et ce choix
 * n'est écrit nulle part ailleurs une fois l'item résolu : la source le porte donc
 * ({@see \App\Plugin\Riftbound\Game\CardInstance} `#les-tags-gagnes`, schéma 1.82), et TOUS les
 * lecteurs de tags l'entendent par le lecteur unique (`ReadsDeclaredCharacteristics::tagsOf()`).
 * L'objet est la SOURCE de la capacité (« *I* », 359.3.f.1) ; une source partie du Board ne gagne
 * rien (359.3.e.6).
 */
final readonly class GainTagInstruction implements CompiledInstruction
{
    public function __construct(
        /** L'`originId` du tag gagné (`TagVocabulary`). */
        public string $tag,
    ) {
        if ($tag === '') {
            throw new \LogicException('Rule 477.1.a: a gained tag names a tag.');
        }
    }

    public function rule(): string
    {
        return '477.1.a';
    }

    public function label(): string
    {
        return 'gain_tag';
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
