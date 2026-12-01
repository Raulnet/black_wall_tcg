<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\GameSessionSetupInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\StartedSession;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeightsCatalog;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicyCatalog;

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
        // task-69 — les noms de politique de Main Phase que le résolveur sait construire, lus ici
        // pour que la liste offerte et la liste résoluble soient la MÊME (`#une-seule-liste-de-plus`).
        private MainPhasePolicyCatalog $mainPhases,
        // task-74 — les noms de politique de Reaction, lus ici pour la MÊME raison
        // (`#une-seule-liste-de-plus`) : le préfixe `deck_plan:` en désigne désormais deux genres.
        private ReactionPolicyCatalog $reactions,
        // task-115 — les noms de politique de Showdown, lus ici pour la MÊME raison
        // (`#une-seule-liste-de-plus`) : le préfixe `deck_plan:` en désigne désormais trois genres.
        private ShowdownPolicyCatalog $showdowns,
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
            // remplacent les trois genres notés (411.1, 355.8, 423.1.a) et laissent les autres au
            // défaut. Aucun n'est le défaut (⚖️ n°1, `RiftboundSeatPolicyResolver` `#pas-le-defaut`).
            //
            // **Ils viennent de la BASE et non d'une liste écrite ici** (tranche 2) : ce que le
            // client peut demander est exactement ce que `heuristic_weights` porte, donc un profil
            // retiré de `DesignedProfiles` cesse d'être offert au passage d'import suivant — il n'y
            // a pas deux listes à tenir d'accord.
            new SeatBehaviour(
                RiftboundSeatPolicyResolver::PLAYS_EVERYTHING,
                'Plays everything',
                'Le profil « Deck plan », qui regarde en plus un pas plus loin : sur chaque question où '
                .'le moteur offre plusieurs réponses (coût optionnel, forme d\'un jeu, Reaction, cible, '
                .'mode, case, prédiction…), il joue chacune sur une copie de la partie et garde celle '
                .'dont l\'état score le mieux — poids `uniform`, aucun réglé. Il cache aussi ce qu\'il '
                .'ne peut pas jouer ce tour. Un profil de mesure : le défaut reste « Deck plan ».',
            ),
            ...$this->scoredBehaviours(),
            // E3/3.7 — la chaîne à quatre étages, une par profil de poids (`RiftboundSeatPolicyResolver` `#chain`).
            // Un profil de PLUS, jamais le défaut (⚖️ E3-1) : la même liste que `best_score:`, lue de la base.
            ...$this->chainBehaviours(),
            // task-69, ⚖️ n°2 — le MÊME profil `deck_plan` avec sa politique de Main Phase nommée
            // (`RiftboundSeatPolicyResolver` `#pourquoi-un-prefixe`). Ce sont des `behaviour` de
            // MESURE, comme `keep` : ils existent pour que deux ordres se comparent, pas pour
            // qu'un formulaire les propose comme des personnalités.
            ...$this->planBehaviours(),
            // task-74 — le MÊME préfixe, un second genre qui varie : le profil `deck_plan` avec sa
            // politique de fenêtre de Reactions nommée (338.1). Ce sont des `behaviour` de MESURE,
            // comme ceux de la ligne au-dessus.
            ...$this->reactionBehaviours(),
            // task-115 — le MÊME préfixe, un troisième genre qui varie : le profil `deck_plan` avec
            // sa politique de fenêtre de Showdown nommée (347). Ce sont des `behaviour` de MESURE,
            // comme ceux des deux lignes au-dessus.
            ...$this->showdownBehaviours(),
        ];
    }

    /**
     * Les trois `deck_plan:{politique}`, tels que le catalogue les déclare.
     *
     * <a id="une-seule-liste-de-plus"></a>
     * **La liste vient de {@see MainPhasePolicyCatalog} et jamais d'ici** — même raison que
     * `#une-seule-liste` juste en dessous : ce que le client peut demander doit être exactement ce
     * que le résolveur sait construire, sinon un `behaviour` passerait le `422` de la création pour
     * retomber en silence sur le défaut au premier pas.
     *
     * @return list<SeatBehaviour>
     */
    private function planBehaviours(): array
    {
        $behaviours = [];
        foreach ($this->mainPhases->names() as $name) {
            $behaviours[] = new SeatBehaviour(
                RiftboundSeatPolicyResolver::PLAN.$name,
                sprintf('Deck plan — %s', $name),
                sprintf(
                    'Le profil « Deck plan » avec la politique de Main Phase « %s » (411.1). '
                    .'Les dix autres genres d\'attente prennent le défaut : un comportement de '
                    .'mesure fait varier une chose à la fois.',
                    $name,
                ),
            );
        }

        return $behaviours;
    }

    /**
     * Les `deck_plan:{politique de Reaction}`, tels que le catalogue les déclare.
     *
     * Même contrat que `planBehaviours()` `#une-seule-liste-de-plus`, sur un second genre : la
     * liste offerte et la liste résoluble sont la MÊME, donc un nom accepté à la création est un
     * nom que `RiftboundSeatPolicyResolver` sait construire.
     *
     * @return list<SeatBehaviour>
     */
    private function reactionBehaviours(): array
    {
        $behaviours = [];
        foreach ($this->reactions->names() as $name) {
            $behaviours[] = new SeatBehaviour(
                RiftboundSeatPolicyResolver::PLAN.$name,
                sprintf('Deck plan — %s', $name),
                sprintf(
                    'Le profil « Deck plan » avec la politique de fenêtre de Reactions « %s » '
                    .'(338.1). Les dix autres genres d\'attente prennent le défaut : un '
                    .'comportement de mesure fait varier une chose à la fois.',
                    $name,
                ),
            );
        }

        return $behaviours;
    }

    /**
     * Les `deck_plan:{politique de Showdown}`, tels que le catalogue les déclare.
     *
     * Même contrat que `planBehaviours()` `#une-seule-liste-de-plus`, sur un troisième genre : la
     * liste offerte et la liste résoluble sont la MÊME, donc un nom accepté à la création est un
     * nom que `RiftboundSeatPolicyResolver` sait construire.
     *
     * @return list<SeatBehaviour>
     */
    private function showdownBehaviours(): array
    {
        $behaviours = [];
        foreach ($this->showdowns->names() as $name) {
            $behaviours[] = new SeatBehaviour(
                RiftboundSeatPolicyResolver::PLAN.$name,
                sprintf('Deck plan — %s', $name),
                sprintf(
                    'Le profil « Deck plan » avec la politique de fenêtre de Showdown « %s » '
                    .'(347). Les dix autres genres d\'attente prennent le défaut : un '
                    .'comportement de mesure fait varier une chose à la fois.',
                    $name,
                ),
            );
        }

        return $behaviours;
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

    /**
     * `chain:{profil}` pour chaque profil de `heuristic_weights` — la liste fermée de `scoredBehaviours()`, sous le
     * préfixe de la chaîne : ce que le résolveur sait construire est exactement ce que l'écran offre.
     *
     * @return list<SeatBehaviour>
     */
    private function chainBehaviours(): array
    {
        $behaviours = [];
        foreach (array_keys($this->weights->all()) as $name) {
            $behaviours[] = new SeatBehaviour(
                RiftboundSeatPolicyResolver::CHAIN.$name,
                sprintf('Chain — %s', $name),
                sprintf(
                    'La chaîne à quatre étages (portes, espace de décision, comparaison des lignes, tirage à '
                    .'graine) en Main Phase, poids « %s » à l\'étage du profil ; les autres genres d\'attente '
                    .'sont ceux de « Deck plan ». Un deck sans Playbook v2 ou sans index se replie sur la Main '
                    .'Phase de « Deck plan », et le journal le dit. Un profil de mesure : le défaut reste '
                    .'« Deck plan ».',
                    $name,
                ),
            );
        }

        return $behaviours;
    }

    public function start(Game $game, array $seats, ?int $seed, string $matchId): StartedSession
    {
        // ADR 0495 : la signature du Core admet `null` pour un autre jeu ; une session Riftbound a une graine
        $seed ?? throw new SessionSetupRefusedException('A Riftbound session starts on an integer seed.', 'ADR 0495');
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
