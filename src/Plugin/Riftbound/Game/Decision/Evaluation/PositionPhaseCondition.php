<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **Les quatre conditions** dont se dérive une {@see PositionPhase} (guideline §6.3, `04-2-2` §8) : trois de position
 * et l'horloge du mode, que la position ne voit jamais. Aucune ne lit un numéro de tour — aucun de leurs noms ne le
 * dit, et un test le tient. Ce type nomme les conditions ; les lire est la task 2.5 (`PositionPhaseReader`).
 */
enum PositionPhaseCondition: string
{
    /** La classe de `N(s)`, le tempo de points qui reste à un siège avant le Victory Score (`07-5-3`). */
    case PointTempoClass = 'point_tempo_class';

    /** Le revenu de runes atteint, rapporté aux tours clés que déclarent les Plays du deck. */
    case IncomeAgainstKeyTurns = 'income_against_key_turns';

    /**
     * L'état du portefeuille — **le point d'extension de E4** (⚖️ E3-5, ADR 0169). Le portefeuille est E4 ; en E3,
     * cette condition se lit comme « **un Play servi dont les préconditions tiennent** » : un Play servi par l'index
     * du deck du siège dont les préconditions de l'étape courante tiennent sur les faits publics. E4 remplit cette
     * condition par le portefeuille (rôles, viabilité, Plays en cours), par insertion, sans changer son nom.
     */
    case PortfolioState = 'portfolio_state';

    /**
     * L'horloge du mode (`ModeClock`), globale à la partie : la seule condition qui puisse rendre `overtime`, et
     * celle qui l'emporte sur les trois autres.
     */
    case ModeClock = 'mode_clock';
}
