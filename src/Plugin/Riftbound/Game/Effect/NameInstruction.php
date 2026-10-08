<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **762 / 763 — « *name a spell* », « *name a tag* », « *choose another friendly unit* »** : la
 * résolution s'ARRÊTE et son contrôleur nomme une valeur dans un vocabulaire fermé (task-204,
 * {@see \App\Plugin\Riftbound\Game\Play\SuspensionStage::Naming}).
 *
 * <a id="un-arret-trois-moments"></a>
 * ## Un arrêt, trois moments
 *
 * Le pas ne fait rien lui-même : l'exécuteur s'y arrête (`EffectExecutor` `#nommer-sarrete`), la
 * réponse écrit la valeur sur la SOURCE de l'item ({@see NamedChoice}, `CardInstance`
 * `#ce-qui-a-ete-nomme`) et la reprise repart au rang suivant. Le moment est celui de l'item qui
 * résout — la résolution d'une déclenchée de pose (« *When you play me* », « *As you play this* »),
 * ou celle de l'`[Equip]` qui attache (« *As this is attached* ») — et la clef de capacité dit QUELLE
 * capacité de la carte a nommé : par défaut celle de l'item, sinon `$forAbility`, la capacité de
 * l'attache que l'`[Equip]` fait jouer après lui (`AttachedChoiceShape`).
 */
final readonly class NameInstruction implements CompiledInstruction
{
    public function __construct(
        public NamingVocabulary $vocabulary,
        /** `NamedChoice::keyOf()` de la capacité qui nomme, quand ce n'est pas celle de l'item. */
        public ?string $forAbility = null,
    ) {
        if ($forAbility !== null && !NamedChoice::isAKey($forAbility)) {
            throw new \LogicException(sprintf('Rule %s: "%s" is not an ability key.', $vocabulary->rule(), $forAbility));
        }
    }

    public function rule(): string
    {
        return $this->vocabulary->rule();
    }

    public function label(): string
    {
        return 'name:' . $this->vocabulary->value;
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
