<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\GameSessionSetupInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\StartedSession;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeightsCatalog;

/**
 * Le côté Riftbound du démarrage générique : l'adaptateur entre
 * `GameSessionSetupInterface` et `RiftboundStartGameSession`.
 *
 * **Deux classes et non une**, et la frontière vaut d'être lue avant de les fusionner :
 * `RiftboundStartGameSession` rend un `RiftboundStartedSession` qui porte le
 * `RiftboundSetupResult` complet — les Battlefields écartés, le tirage du premier joueur, les
 * mulligans — parce que `riftbound:game:init` en imprime le détail et qu'une commande de ce
 * plugin a le droit de connaître les types de ce plugin. Le Core, lui, ne peut recevoir qu'un
 * `StartedSession` et un résumé qu'il recopie sans le lire. Fusionner les deux forcerait à
 * choisir : soit la commande perd son détail, soit le Core reçoit un type Riftbound.
 *
 * Les comportements proposés sont les politiques de mulligan, parce que **la 117 est la seule
 * décision que ce moteur sache prendre aujourd'hui**. Le jour où il en sait d'autres, un siège
 * CPU sera un profil d'IA et cette liste changera de source sans que l'interface bouge.
 * `DeclaredMulliganPolicy` n'y figure pas : une liste de positions en main est une forme, pas
 * une stratégie nommée, et une liste déroulante ne peut pas la proposer.
 */
final readonly class RiftboundSessionSetup implements GameSessionSetupInterface
{
    private const GAME_SLUG = 'riftbound';

    public function __construct(
        private RiftboundStartGameSession $startGame,
        // task-31, tranche 2 — ce que le client peut demander vient de `heuristic_weights` et
        // jamais d'une liste écrite ici (`#une-seule-liste`).
        private SeatWeightsCatalog $weights,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::GAME_SLUG;
    }

    public function defaultSeatBehaviour(): string
    {
        return RiftboundSeatPolicyResolver::DEFAULT;
    }

    public function seatBehaviours(): array
    {
        return [
            new SeatBehaviour(
                RiftboundSeatPolicyResolver::DEFAULT,
                'Deck plan',
                'Suit le plan déclaré du deck (`{deck}.playbook.json`) : garde ce qui sert la '
                .'chaîne que la liste annonce jouer, creuse sinon. Aucun deck du corpus n\'en '
                .'déclare encore, donc ce comportement se replie aujourd\'hui sur '
                .'« Unplayable first turn » — et la partie enregistre laquelle a réellement décidé.',
            ),
            new SeatBehaviour(
                KeepHandPolicy::NAME,
                'Keep',
                'Garde sa main d\'ouverture quoi qu\'elle contienne. La référence contre laquelle '
                .'toute autre politique se mesure — jamais la meilleure, toujours comparable.',
            ),
            new SeatBehaviour(
                UnplayableFirstTurnPolicy::NAME,
                'Unplayable first turn',
                'Met de côté les cartes qu\'aucune ressource du premier tour ne permettrait de '
                .'jouer. Mesuré optimal a posteriori sur 100 % des mains d\'un deck du corpus.',
            ),
            // task-31 — les PREMIERS profils de cette liste qui nomment plus que leur mulligan : ils
            // remplacent les trois genres notés (410.1, 355.8, 422.1.a) et laissent les autres au
            // défaut. Aucun n'est le défaut (⚖️ n°1, `RiftboundSeatPolicyResolver` `#pas-le-defaut`).
            //
            // **Ils viennent de la BASE et non d'une liste écrite ici** (tranche 2) : ce que le
            // client peut demander est exactement ce que `heuristic_weights` porte, donc un profil
            // retiré de `DesignedProfiles` cesse d'être offert au passage d'import suivant — il n'y
            // a pas deux listes à tenir d'accord.
            ...$this->scoredBehaviours(),
        ];
    }

    /**
     * Les profils qui NOTENT, tels que la base les porte (task-31, tranche 2).
     *
     * <a id="une-seule-liste"></a>
     * **La description vient de la ligne elle-même**, et c'est ce qui fait qu'un profil de conception
     * ne peut pas se présenter comme une mesure : l'aveu est écrit dans `ai_profiles.description`
     * par l'import, donc l'écran de création le rend sans avoir à le savoir
     * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\DesignedProfiles} `#deux-natures`).
     *
     * @return list<SeatBehaviour>
     */
    private function scoredBehaviours(): array
    {
        $behaviours = [];
        foreach ($this->weights->all() as $name => $weights) {
            $described = $this->weights->describe($name);
            $behaviours[] = new SeatBehaviour(
                $weights->decidedBy(),
                sprintf('Best score — %s', $described['label'] ?? $name),
                $described['description'] ?? sprintf('Profil « %s ».', $name),
            );
        }

        return $behaviours;
    }

    public function start(Game $game, array $seats, int $seed, string $matchId): StartedSession
    {
        $started = $this->startGame->start($game, $seats, $seed, $matchId);
        $result = $started->result;

        return new StartedSession(
            $started->session,
            $started->snapshot,
            // Ce que le montage a décidé et qu'aucune colonne ne portera : le Core le recopie
            // dans le `meta` de la réponse sans le lire. Voir `StartedSession::$summary`.
            [
                'matchId' => $matchId,
                'firstPlayerIndex' => $result->firstPlayerIndex,
                'selectedBattlefields' => $result->selectedBattlefields,
                'removedBattlefields' => $result->removedBattlefields,
                'stoppedBeforeRule' => $result->stoppedBeforeRule(),
            ],
        );
    }
}
