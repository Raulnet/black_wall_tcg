<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;

/**
 * Ce qui répondra pour un siège, **et le plan d'où ça vient quand il y en a un**.
 *
 * <a id="ensemble"></a>
 * **Les deux voyagent ensemble parce qu'ils viennent d'une seule lecture.** Le résolveur pourrait
 * exposer une seconde méthode « quel est le plan de ce deck ? » à côté de `resolve()`, et deux
 * lectures répondant à « quel plan a décidé » finiraient un jour par ne pas dire la même chose —
 * un playbook rechargé entre les deux appels, un repli pris d'un côté et pas de l'autre. Un objet
 * unique rend la divergence **impossible à écrire** plutôt qu'interdite par un commentaire.
 *
 * <a id="absence"></a>
 * **`planSlug` et `planVersion` sont nuls ensemble ou remplis ensemble, et leur absence EST
 * l'information** : ce siège n'a suivi aucun plan dérivé — le deck n'en porte pas, ou il en porte
 * un dont ce résolveur ne sait pas construire le critère. C'est la discipline appliquée partout
 * ici (`.agent/database.md`) : un champ vide se lit, un champ inventé ment. Le journal ne porte
 * donc rien à cet endroit-là plutôt qu'un `plan: null` qui se lirait comme un plan sans nom.
 */
final readonly class ResolvedSeatPolicy
{
    public function __construct(
        public MulliganPolicy $policy,
        public ?string $planSlug = null,
        public ?string $planVersion = null,
    ) {
    }

    /**
     * Le lien au plan, dans la forme que `session_decisions.detail` porte.
     *
     * **Le critère n'y figure pas**, et c'est un arbitrage (⚖️ B, Raulnet 2026-08-15) :
     * `decided_by` porte déjà `keeps_for:{critère}`, donc le répéter ici donnerait deux vérités à
     * tenir d'accord pour aucune question de plus. Ce que ce champ ajoute est ce que `decided_by`
     * ne peut pas dire — **quel fichier**, et **quelle version de ce fichier**.
     *
     * @return array<string, mixed> vide quand aucun plan n'a décidé
     */
    public function planDetail(): array
    {
        if ($this->planSlug === null) {
            return [];
        }

        return ['plan' => ['slug' => $this->planSlug, 'version' => $this->planVersion]];
    }
}
