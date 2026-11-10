<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **La phase de POSITION** — *early / mid / late / overtime* (guideline §6.3, `04-2-2` §8) : « *La phase se dérive de
 * la position et de l'horloge, jamais du numéro de tour* ». Ce n'est pas la phase de tour du moteur
 * ({@see \App\Plugin\Riftbound\Game\Phase}, *awaken* … *ending*) : les deux types ne partagent ni un nom ni une
 * valeur, et c'est pourquoi celui-ci ne s'appelle pas `Phase` (⚖️ n°7, ADR 0169).
 *
 * <a id="sans-numero-de-tour"></a>
 * ## Aucun numéro de tour, aucun nombre
 *
 * Une phase se lit sur les quatre conditions de {@see PositionPhaseCondition} et sur rien d'autre ; ce type ne porte
 * aucun seuil, aucun compte de tours, aucun nombre du règlement de tournoi. Les valeurs de l'overtime sont des
 * **paramètres du mode**, lues dans {@see \App\Plugin\Riftbound\Game\ModeParameters} et jamais codées (RFT-IA-006).
 * La dérivation est celle de `PositionPhaseReader` (task 2.5), pas ce type.
 */
enum PositionPhase: string
{
    /**
     * Début de partie, posé sur les trois conditions de position : la classe de `N(s)`, le revenu de runes atteint
     * par rapport aux tours clés des Plays, l'état du portefeuille. Une étiquette du coach, jamais un numéro de tour.
     */
    case Early = 'early';

    /**
     * Milieu de partie, posé sur les mêmes trois conditions de position. Une étiquette du coach, jamais un numéro de
     * tour.
     */
    case Mid = 'mid';

    /**
     * Fin de partie, posée sur les mêmes trois conditions de position. Une étiquette du coach, jamais un numéro de
     * tour.
     */
    case Late = 'late';

    /**
     * **L'overtime est une phase à part entière qui l'emporte sur les trois autres conditions** : elle se lit sur
     * l'horloge du mode (`ModeClock::isOvertime()`), que la position ne voit jamais. Ses trois conséquences, dites en
     * mots :
     *
     * - l'**horizon est forcé à deux tours** ;
     * - l'**objectif de position est l'écart** que rend `ModeParameters::winningLead()`, et non le Victory Score ;
     * - la **viabilité est bornée par l'horizon** : seuls les Plays dont l'horizon tient restent viables.
     *
     * C'est une phase de la grammaire du coach, pas une simple troncature d'horizon : un débutant doit l'entendre
     * nommée.
     */
    case Overtime = 'overtime';

    /** Vrai pour `overtime` seul : la phase qui l'emporte sur les trois conditions de position. */
    public function prevails(): bool
    {
        return self::Overtime === $this;
    }
}
