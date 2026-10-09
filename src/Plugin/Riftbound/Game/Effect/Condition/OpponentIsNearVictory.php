<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\VictoryScore;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *if an opponent is within 3 points of the Victory Score* »** (`Find Your Center`, ogn-047-298)
 * — les points d'en face, lus contre le seuil de victoire.
 *
 * ```
 * 471.1. [le Victory Score — le nombre de points qui gagne la partie]
 * 474.   [la partie se gagne au Cleanup, quand un joueur atteint ce nombre]
 * ```
 *
 * <a id="une-distance-et-pas-un-seuil"></a>
 * ## Ce que « *within N* » dit exactement
 *
 * `points(adversaire) >= victoryScore - N`. Ce n'est **pas** un seuil choisi : les deux nombres
 * viennent du plateau — les points sont marqués (471), et le Victory Score est une propriété du
 * **Mode** (`GameMode::victoryScore()`, 487 pour le Duel). La carte n'apporte que la distance `N`,
 * qu'elle imprime.
 *
 * C'est ce qui la rend licite là où un `points >= 5` codé en dur ne le serait pas : un Mode à un
 * autre Victory Score déplace la réponse sans qu'une ligne change, ce que `#derive-jamais-stocke`
 * demande partout ailleurs.
 *
 * <a id="un-seul-adversaire"></a>
 * ## ⚠️ « *an opponent* » lit LE seul adversaire, et le Duel est la seule forme montée
 *
 * La grammaire écrit `role: all_opponents`, qui est un **quantificateur existentiel** — « *un*
 * adversaire est proche ». En Duel il n'y en a qu'un, donc `Boardgame::opponentOf()` répond
 * exactement, et son propre docblock dit qu'il n'est valide que là. Un mode à trois joueurs
 * demanderait de balayer les adversaires et de rendre `true` au premier ; il n'en existe aucun
 * (`GameMode`), donc ce prédicat suit le moteur plutôt que d'anticiper une forme que rien ne monte.
 */
final readonly class OpponentIsNearVictory implements BoardPredicate
{
    public function __construct(
        /** La distance que la carte imprime — jamais le seuil lui-même. */
        private int $range,
        /** 194.3.a (task-159) — le Victory Score courant ; `null` : celui du Mode (un plateau monté à la main). */
        private ?VictoryScore $victoryScore = null,
        /**
         * <a id="ton-score"></a>
         * 194.3.a (task-170) — « *While YOUR score is within 3 points of the Victory Score* »
         * (`Chem-Baroness`) : la même distance, lue sur le siège qui demande et non sur son adversaire.
         */
        private bool $ofTheAsker = false,
    ) {
    }

    /** 471.1 — le Victory Score, le nombre contre lequel la distance se lit. */
    public function rule(): string
    {
        return '469.1';
    }

    public function label(): string
    {
        return ($this->ofTheAsker ? 'near_victory:' : 'opponent_near_victory:') . $this->range;
    }

    /** Le sujet n'est jamais lu : des points appartiennent à un JOUEUR et non à un objet. */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $score = $this->victoryScore?->of($game) ?? $game->victoryScore;

        $player = $this->ofTheAsker ? $game->player($seatIndex) : $game->opponentOf($seatIndex);

        return $player->points() >= $score - $this->range;
    }
}
