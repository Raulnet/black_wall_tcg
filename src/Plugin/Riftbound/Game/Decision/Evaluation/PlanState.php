<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **L'état des plans d'un siège — le point d'extension de E4** (⚖️ E3-5, ADR 0169) : ce que la condition
 * `portfolio_state` de {@see PositionPhaseCondition} lit, et ce que les termes qui lisent « le Play actif » liront.
 *
 * <a id="extension-e4"></a>
 * ## E4 la remplit par insertion, sans changer la forme d'un terme
 *
 * En E3, un plan viable est **un Play servi par l'index du deck du siège dont les préconditions de l'étape courante
 * tiennent** sur les faits publics, et le Play actif est le premier d'entre eux dans l'ordre du Playbook. Son
 * implémentation E3 est `ServedPlaysState` (task 2.8), qui lit l'index. **E4 remplacera cette lecture par le
 * portefeuille** (rôles, viabilité, Plays en cours) en fournissant une autre implémentation de cette interface : aucun
 * lecteur ne change, aucun nom de terme ni aucune valeur ne change de forme.
 *
 * Sur les decks réels (zéro usage de Play dérivé), la réponse est vide et dite : {@see self::reason()} rend
 * {@see self::NO_PLAY_SERVED}.
 */
interface PlanState
{
    /** La raison d'un état sans Play servi — et celle d'un lecteur qui ne reçoit aucun `PlanState`. */
    public const NO_PLAY_SERVED = 'no_play_served';

    /**
     * Les identifiants des Plays servis, dans l'ordre du Playbook.
     *
     * @return list<string>
     */
    public function servedPlays(): array;

    /** Le Play actif : le premier des Plays servis, `null` quand aucun ne l'est. */
    public function activePlay(): ?string;

    /**
     * Les tours clés que déclare la ligne normale du Play `$playId`, comptés depuis le début de la partie (302) ;
     * vide si le Play n'en déclare aucun ou n'est pas servi.
     *
     * @return list<int>
     */
    public function keyTurnsOf(string $playId): array;

    /** Vrai quand aucun Play n'est servi. */
    public function isEmpty(): bool;

    /** {@see self::NO_PLAY_SERVED} quand l'état est vide, `null` sinon. */
    public function reason(): ?string;
}
