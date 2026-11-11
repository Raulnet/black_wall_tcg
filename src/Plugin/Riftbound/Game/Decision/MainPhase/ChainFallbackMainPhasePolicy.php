<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * <a id="repli-nomme"></a>
 * **Le repli NOMMÉ d'un siège `chain:{profil}`** (E3/3.7, guideline §7.5, RFT-IA-012) : la Main Phase de `deck_plan`,
 * sous le nom `chain_fallback:{profil}`, pour que `decided_by` dise que la chaîne n'a PAS décidé.
 *
 * Deux chemins y mènent, et chacun porte sa raison ({@see self::reason()}) :
 *
 * - **avant toute lecture**, quand le deck du siège n'a pas de Playbook v2 (`no_playbook_v2`) ou pas d'index du deck
 *   au niveau 1 (`no_deck_index`) — le résolveur le sait à la résolution, aucune vue n'est construite ;
 * - **après lecture**, quand `D(S)` est critique sans porte qui tranche (`critical_space_without_gate`,
 *   {@see \App\Plugin\Riftbound\Game\Decision\Chain\ChainDecision::CRITICAL_SPACE}) — l'arbitre a construit la vue,
 *   la politique a rendu un repli, et la main passe ici.
 *
 * Elle délègue sans rien changer : sous un repli, le siège joue exactement ce que `deck_plan` aurait joué, et seul
 * le nom diffère. C'est ce qui rend une mesure `chain:uniform` sur un deck sans Playbook v2 identique graine par
 * graine à `deck_plan`.
 */
final readonly class ChainFallbackMainPhasePolicy implements MainPhasePolicy
{
    public const PREFIX = 'chain_fallback:';

    public const NO_PLAYBOOK_V2 = 'no_playbook_v2';

    public const NO_DECK_INDEX = 'no_deck_index';

    public function __construct(
        private string $profile,
        private MainPhasePolicy $deckPlan,
        private string $reason,
    ) {
        if ('' === trim($profile) || '' === trim($reason)) {
            throw new \InvalidArgumentException('A chain fallback names its profile and its reason.');
        }
    }

    public function name(): string
    {
        return self::PREFIX . $this->profile;
    }

    public function choose(MainPhaseView $view): ?string
    {
        return $this->deckPlan->choose($view);
    }

    /** Pourquoi la chaîne n'a pas décidé — `detail.chain_fallback`. */
    public function reason(): string
    {
        return $this->reason;
    }

    /** Le même repli, pour une autre raison (un `D(S)` critique constaté par l'arbitre). */
    public function because(string $reason): self
    {
        return new self($this->profile, $this->deckPlan, $reason);
    }
}
