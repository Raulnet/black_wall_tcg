<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Une option** — guideline §7.2 : les actions de `A(S)` qu'un même {@see OptionGroup} rend indiscernables pour la
 * décision. `|D|` compte des options, jamais des actions (Q26, `docs/etude/fiches/07-bilan.md`).
 *
 * <a id="deux-etapes"></a>
 * ## Deux « jouer Charm » qui servent deux étapes sont deux options
 *
 * Le groupe est la clef, pas la carte : la même carte jouée pour deux étapes de Play différentes porte deux groupes
 * `play_step` distincts, donc fait **deux options** — c'est l'exemple de Charm (OGN-043) que Q26 et Q31 retiennent
 * contre un regroupement par famille d'effet, qui les confondrait.
 *
 * <a id="non-classe"></a>
 * ## Le groupe non classé se compte et ne s'écarte jamais
 *
 * Une option `unclassified` est une option comme une autre : elle entre dans `|D|`, aucune porte ne la retire parce
 * que la classification ne sait pas la nommer. Le **marqueur de contexte non anticipé** qu'elle pose est E5, pas ce
 * type.
 *
 * <a id="ordre"></a>
 * ## L'ordre des actions est celui de l'offre
 *
 * `actionIds` garde l'ordre dans lequel `A(S)` les énumère — l'ordre stable que le recours « première option »
 * lira sous une graine nulle (⚖️ E3-7) ; {@see self::representative()} est la première. Ce type ne trie rien, ne
 * dédoublonne rien en silence : une liste vide, un identifiant vide ou répété se refusent. Les identifiants sont
 * opaques ({@see \App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction} `#id-opaque`).
 */
final readonly class Option
{
    /**
     * @param list<string> $actionIds non vide, dans l'ordre de l'offre
     *
     * @throws \InvalidArgumentException une option sans action, un identifiant vide ou répété
     */
    public function __construct(
        public OptionGroup $group,
        public array $actionIds,
    ) {
        if ([] === $actionIds) {
            throw new \InvalidArgumentException(sprintf('An option groups at least one action: %s.', $group->label()));
        }
        foreach ($actionIds as $actionId) {
            if ('' === $actionId) {
                throw new \InvalidArgumentException('An option never groups an empty action id.');
            }
        }
        if (count(array_unique($actionIds)) !== count($actionIds)) {
            throw new \InvalidArgumentException(sprintf('An option never groups an action twice: %s.', $group->label()));
        }
    }

    /** `#ordre` — la première action de l'offre, celle que le recours sans graine joue. */
    public function representative(): string
    {
        foreach ($this->actionIds as $actionId) {
            return $actionId;
        }

        throw new \LogicException('Unreachable: the constructor refuses an option without action.');
    }

    /** Combien d'actions de `A(S)` cette option regroupe. */
    public function count(): int
    {
        return count($this->actionIds);
    }
}
