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
 * **Aucun deck n'a de playbook aujourd'hui (0 sur 34), donc ce repli est le chemin réel, pas un
 * cas de bord.** Il faut le lire comme tel : `deck_plan` sur un deck sans plan déclaré se comporte
 * exactement comme `unplayable_first_turn`, qui est la politique mesurée optimale a posteriori sur
 * 100 % des mains d'un deck du corpus — un repli adossé à une mesure, pas à un goût.
 *
 * **Et le repli se voit.** Ce qui est écrit dans le snapshot est le nom de la politique qui a
 * réellement décidé (`MulliganOutcome::$policyName`), donc `unplayable_first_turn` quand le plan
 * manquait et `keeps_for:{critère}` quand il était là. La colonne `behaviour` dit ce qu'on a
 * demandé au siège, la trace dit ce qui a décidé — une partie ne peut donc pas prétendre avoir
 * suivi un plan qu'elle n'avait pas.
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
    public function resolve(string $behaviour, ?Deck $deck, int $seatIndex, bool $onThePlay): MulliganPolicy
    {
        if ($behaviour !== self::DEFAULT) {
            // Tout le reste est une politique nommée, et une seule classe décide de ce qu'un nom
            // veut dire — sans quoi une mesure stockée et une ligne de commande pourraient ne pas
            // s'accorder sur la même chaîne.
            return $this->catalog->fromSpec($behaviour, $seatIndex);
        }

        return $this->fromPlan($deck, $onThePlay) ?? new UnplayableFirstTurnPolicy();
    }

    /**
     * La politique du plan déclaré, ou `null` quand il n'y en a pas d'utilisable.
     *
     * Trois façons de rendre `null`, et aucune n'est une erreur : le deck a disparu, il ne déclare
     * aucun plan, ou le plan qu'il déclare nomme un critère que ce résolveur ne sait pas encore
     * construire. La troisième est nommée dans `.agent/roadmap.md` plutôt que traitée en silence —
     * seul le critère de chaîne est câblé, parce que `DerivedChain` est le seul endroit qui
     * produise le critère **et** la politique depuis une dérivation unique, ce qui est la
     * propriété qui empêche les deux de décrire deux plans différents.
     */
    private function fromPlan(?Deck $deck, bool $onThePlay): ?MulliganPolicy
    {
        $name = $deck?->getName();
        if ($deck === null || $name === null) {
            return null;
        }

        // Rien ne stocke le slug d'un deck : il se redérive de son nom, et `RiftboundDeckListParser`
        // porte les deux sens pour qu'ils ne divergent pas.
        $playbook = $this->playbooks->load($this->decks->deckSlugFromName($name));
        $entry = $playbook?->entryFor(null, $onThePlay);
        if ($entry === null) {
            return null;
        }

        return $this->chainPolicy($deck, $entry);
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
