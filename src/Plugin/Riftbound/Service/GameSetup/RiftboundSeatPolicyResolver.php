<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Simulation\ChainCriteriaFactory;

/**
 * Ce qu'un siège CPU **décide** quand personne ne le lui a dit — le comportement par défaut, et
 * la seule chose qui relie une partie jouée au plan de son deck.
 *
 * <a id="deck-plan"></a>
 * **`deck_plan` ne choisit pas un plan, il en lit un.** C'est la distinction que
 * `ChainCriteriaFactory` pose et qu'il ne faut pas éroder ici : une chaîne est un fait dérivé de
 * deux cartes, *laquelle un deck joue* est une déclaration. « La chaîne au plus haut plafond »
 * serait commode et serait un verdict — le premier interdit de l'étape 10. Ce résolveur va donc
 * chercher le `.playbook.json` du deck, et rien d'autre.
 *
 * <a id="repli"></a>
 * **Le repli n'est plus le chemin majoritaire : 25 decks sur 34 portent un playbook dérivé**
 * depuis la task-14 (`riftbound:playbook:derive`, 2026-08-15). Les 9 restants n'ont aucune chaîne
 * `trigger_enabling` et n'en obtiennent donc pas — un aveu nommé, pas un plan par défaut. Sur
 * ceux-là, `deck_plan` se comporte exactement comme `unplayable_first_turn`, qui est la politique
 * mesurée optimale a posteriori sur 100 % des mains d'un deck du corpus — un repli adossé à une
 * mesure, pas à un goût.
 *
 * <a id="visible"></a>
 * **Et le repli SE VOIT dans la partie** — ce paragraphe affirmait le contraire jusqu'à la
 * task-15, à tort. Les deux chemins HTTP consignent le `MulliganOutcome` que `PerformMulligan`
 * rend : `session_decisions.detail` porte les cartes écartées et repiochées, et `decided_by` porte
 * la politique qui a **réellement** répondu — `keeps_for:{critère}` quand un plan a décidé,
 * `unplayable_first_turn` quand il n'y en avait pas. La colonne `behaviour` dit `deck_plan` dans
 * les deux cas ; c'est le journal qui les sépare, et il le fait depuis plus longtemps que la
 * roadmap ne le croyait.
 *
 * Ce que la task-15 a réellement ajouté est ce qu'aucun de ces champs ne pouvait dire : **quelle
 * version du plan** a décidé. Un critère nommé se compare au playbook *courant*, ce qui est juste
 * tant qu'il n'a pas bougé — et il bouge (le bornage du ⚖️ n°1 a déplacé quatre plans). D'où
 * {@see ResolvedSeatPolicy}, qui rend la politique **et** l'identité du plan d'une seule lecture.
 *
 * **Le playbook d'un siège, jamais celui d'en face.** `DeckPlaybookLoader` sait charger n'importe
 * quel deck, et c'est justement pourquoi la règle est écrite : une décision prise pour un siège
 * lit le playbook de ce siège. `$opponentPlan` reste `null` ici — la couche qui *croit* quelque
 * chose de l'adversaire n'existe pas, et l'inventer reviendrait à regarder sa liste.
 */
final readonly class RiftboundSeatPolicyResolver
{
    /**
     * Le comportement qu'un siège CPU reçoit quand le formulaire n'en demande aucun.
     *
     * Une valeur nommée et non `null` : `.agent/database.md` exige qu'une partie mesurée puisse
     * nommer la stratégie qui l'a jouée, et un siège CPU n'a toujours pas le droit d'avoir une
     * colonne vide. Ce qui change avec ce défaut, c'est que le **client** n'a plus à la fournir.
     */
    public const DEFAULT = 'deck_plan';

    public function __construct(
        private DeckPlaybookLoader $playbooks,
        private ChainCriteriaFactory $chains,
        private MulliganPolicyCatalog $catalog,
        private RiftboundDeckListParser $decks,
    ) {
    }

    /**
     * @param string      $behaviour   la valeur de `game_session_seats.behaviour`
     * @param Deck|null   $deck        la liste du siège, `null` si elle a été supprimée depuis
     * @param bool        $onThePlay   115/485.7 — le playbook s'indexe dessus, donc il faut le
     *                                 connaître avant de résoudre, pas après
     */
    public function resolve(string $behaviour, ?Deck $deck, int $seatIndex, bool $onThePlay): ResolvedSeatPolicy
    {
        if ($behaviour !== self::DEFAULT) {
            // Tout le reste est une politique nommée, et une seule classe décide de ce qu'un nom
            // veut dire — sans quoi une mesure stockée et une ligne de commande pourraient ne pas
            // s'accorder sur la même chaîne. Aucun plan n'est en jeu : le siège a reçu un ordre.
            return new ResolvedSeatPolicy($this->catalog->fromSpec($behaviour, $seatIndex));
        }

        return $this->fromPlan($deck, $onThePlay) ?? new ResolvedSeatPolicy(new UnplayableFirstTurnPolicy());
    }

    /**
     * La politique du plan dérivé **et l'identité de ce plan**, ou `null` quand il n'y en a pas
     * d'utilisable.
     *
     * Trois façons de rendre `null`, et aucune n'est une erreur : le deck a disparu, il ne déclare
     * aucun plan, ou le plan qu'il déclare nomme un critère que ce résolveur ne sait pas encore
     * construire. La troisième est nommée dans `.agent/roadmap.md` plutôt que traitée en silence —
     * seul le critère de chaîne est câblé, parce que `DerivedChain` est le seul endroit qui
     * produise le critère **et** la politique depuis une dérivation unique, ce qui est la
     * propriété qui empêche les deux de décrire deux plans différents.
     *
     * **Les trois rendent `null` en entier**, jamais une identité sans politique : un journal qui
     * citerait un plan qu'aucune décision n'a suivi serait pire que muet.
     */
    private function fromPlan(?Deck $deck, bool $onThePlay): ?ResolvedSeatPolicy
    {
        $name = $deck?->getName();
        if ($deck === null || $name === null) {
            return null;
        }

        // Rien ne stocke le slug d'un deck : il se redérive de son nom, et `RiftboundDeckListParser`
        // porte les deux sens pour qu'ils ne divergent pas.
        $slug = $this->decks->deckSlugFromName($name);
        $playbook = $this->playbooks->load($slug);
        $entry = $playbook?->entryFor(null, $onThePlay);
        if ($playbook === null || $entry === null) {
            return null;
        }

        $policy = $this->chainPolicy($deck, $entry);

        // Le slug et la version viennent du playbook **que cette politique a lu**, pas d'une
        // seconde recherche : voir `ResolvedSeatPolicy` `#ensemble`.
        return $policy === null ? null : new ResolvedSeatPolicy($policy, $slug, $playbook->version);
    }

    private function chainPolicy(Deck $deck, PlaybookEntry $entry): ?MulliganPolicy
    {
        foreach ($entry->chains as $chainKey) {
            $chain = $this->chains->resolve($deck, $chainKey);
            foreach ($chain->criteria() as $criterion) {
                if ($criterion->name() === $entry->criterion) {
                    return $chain->policyAt($criterion);
                }
            }
        }

        return null;
    }

    /**
     * Le préfixe qu'un critère de chaîne porte, exposé pour que l'écran puisse dire *pourquoi* un
     * siège a gardé sans réinterpréter un nom.
     */
    public function chainCriterionPrefix(): string
    {
        return ChainDistanceCriterion::NAME;
    }
}
