<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResult;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResults;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAudit;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;

/**
 * **Les quatre portes d'une position, sur des copies** (task E3/3.6) — §7.1 et ⚖️ E3-8 : chacune muette avant la
 * précédente, l'ordre que `GateResults` tient à la construction.
 *
 * <a id="portes-1-et-2"></a>
 * ## Portes 1 et 2 : le balayage, muet s'il n'est pas actif
 *
 * `TerminalSweep::sweep()` (3.5), avec le contexte du siège. Hors de `N(s) ≤ 1`, il rend `not_found / not_active` sans
 * jouer une copie : c'est une porte qui a **parlé** pour dire qu'elle ne s'ouvrait pas (`GateResults` exige que la 1
 * parle toujours, et la 2 sauf si la 1 a trouvé).
 *
 * <a id="la-parade"></a>
 * ## Porte 2 : la parade, pas la ligne adverse
 *
 * Le balayage de la 3.5 rend la ligne de l'ADVERSAIRE (`pass`, puis ce que son plateau public lui permet). La parade se
 * cherche ici, en un geste : chaque option de `A(S)` sauf la passe, dans l'ordre de l'offre, son représentant joué sur
 * une copie ; une copie gagnée par le siège, ou retombée dans SA Main Phase et sur laquelle la porte 2 ne trouve plus
 * rien, en fait une parade. La première trouvée remplace la ligne adverse dans le résultat de la porte (une séquence
 * `found`, d'un geste) : c'est ce que la politique joue (2.18, « *la parade quand c'est la 2* »). **Sans parade, la
 * ligne adverse reste le résultat** : la défaite n'est pas empêchable en un geste, et la porte 3 rejoue cette ligne-là.
 * Une parade de plusieurs gestes n'est pas cherchée (E4 : le portefeuille et sa réservation).
 *
 * <a id="porte-3"></a>
 * ## Porte 3 : rejouer, jamais calculer
 *
 * La séquence de la porte qui a trouvé est **rejouée** pas à pas sur des copies (`CopyAttempt::attempt()`) : les
 * gestes du siège par lui, ceux de la ligne adverse (après notre `pass`) par l'adversaire. Le premier refus du moteur
 * ferme la porte avec son code et sa règle (`LegalityResult::refused()`) ; aucun refus, elle accepte. Elle se tait
 * quand aucune porte n'a trouvé.
 *
 * <a id="budget-de-copies"></a>
 * ## Le budget de copies de la décision (E3/3.5.1, ADR 0174)
 *
 * Chaque balayage reçoit le {@see CopyBudget} de la décision ; chaque essai de parade le décompte, et chaque pas du
 * rejeu de la porte 3 aussi, sans jamais être refusé (`CopyBudget#ce-qui-compte`). Une porte qui le trouve épuisé
 * répond `not_found` / `search_budget_exhausted`, et les suivantes de la même décision le reçoivent épuisé et répondent
 * de même. **Un balayage de parade qui s'arrête faute de copie n'est pas une parade** : « la porte 2 ne trouve plus
 * rien » ne se lit que sur un balayage fini. Les essais de parade s'arrêtent avec le budget ; la ligne adverse, trouvée
 * avant, reste alors le résultat de la porte 2 (la défaite est vue, sa parade n'a pas pu être cherchée jusqu'au bout),
 * et `detail.copies.exhausted_at` le dit.
 *
 * <a id="porte-4"></a>
 * ## Porte 4 : l'audit, sans effet déclenché
 *
 * `ResponseAudit::audit()` sur les faits publics du siège, avec `$triggeredPublicEffects` **vide** : la copie résout
 * ce que notre séquence déclenche sans le distinguer (`TerminalSweep#effets-declenches`), et l'audit le dit en ne
 * portant aucune raison `triggered:`. L'audit est calculé à chaque position (la pression de l'état le lit) ; la porte,
 * elle, ne parle que si la 3 a accepté.
 */
final readonly class ChainGates
{
    public function __construct(
        private TerminalSweep $sweep,
        private CopyAttempt $lookahead,
    ) {
    }

    /** `#porte-4` — l'audit de la position, que la pression de l'état lit et que la porte 4 porte si elle parle. */
    public function audit(ChainPosition $position): ResponseAuditResult
    {
        return (new ResponseAudit())->audit(
            $position->context->knowledge->publicFacts(),
            $position->opponent(),
            $position->context,
            [],
        );
    }

    /**
     * @param list<Option> $options `A(S)` regroupé, dans l'ordre de l'offre (`#la-parade`)
     */
    public function results(
        ChainPosition $position,
        array $options,
        ResponseAuditResult $audit,
        ?CopyBudget $budget = null,
    ): GateResults {
        $win = $this->swept($position, Gate::ForcedWin, $budget);
        $results = [GateResult::spoke(Gate::ForcedWin, $win)];
        $steps = null;
        if ($win->isFound()) {
            $results[] = GateResult::silent(Gate::LossToPrevent);
            $steps = self::by($position->seat, $win->sequence);
        } else {
            $loss = $this->swept($position, Gate::LossToPrevent, $budget);
            if ($loss->isFound()) {
                [$loss, $steps] = $this->parried($position, $options, $loss, $budget);
            }
            $results[] = GateResult::spoke(Gate::LossToPrevent, $loss);
        }
        if (null === $steps) {
            return new GateResults([
                ...$results,
                GateResult::silent(Gate::LegalityAndArithmetic),
                GateResult::silent(Gate::ResponseAudit),
            ]);
        }
        $legality = $this->replayed($position, $steps, $budget);

        return new GateResults([
            ...$results,
            GateResult::spoke(Gate::LegalityAndArithmetic, $legality),
            $legality->accepted
                ? GateResult::spoke(Gate::ResponseAudit, $audit)
                : GateResult::silent(Gate::ResponseAudit),
        ]);
    }

    private function swept(ChainPosition $position, Gate $gate, ?CopyBudget $budget): SweepResult
    {
        return $this->sweep->sweep(
            $position->session,
            $position->board,
            $position->seat,
            $gate,
            $position->mode,
            $position->context,
            $budget,
        );
    }

    /**
     * `#la-parade`.
     *
     * @param list<Option> $options
     *
     * @return array{SweepResult, list<array{int, string}>}
     */
    private function parried(ChainPosition $position, array $options, SweepResult $line, ?CopyBudget $budget): array
    {
        foreach ($options as $option) {
            $actionId = $option->representative();
            if (RiftboundTurnEngine::PASS === $actionId) {
                continue;
            }
            if (false === $budget?->spend(Gate::LossToPrevent)) {
                break;
            }
            $after = $this->lookahead->step($position->session, $position->board, $position->seat, $actionId);
            if (null !== $after && $this->parries($position, $after, $budget)) {
                $parade = SweepResult::found(SweepGoal::OpponentPoint, [$actionId]);

                return [$parade, self::by($position->seat, [$actionId])];
            }
        }
        $first = $line->sequence[0] ?? RiftboundTurnEngine::PASS;

        return [
            $line,
            [[$position->seat, $first], ...self::by($position->opponent(), \array_slice($line->sequence, 1))],
        ];
    }

    private function parries(ChainPosition $position, Boardgame $after, ?CopyBudget $budget): bool
    {
        if ($after->isGameOver()) {
            return $after->winnerIndex() === $position->seat;
        }
        if (Phase::Main !== $after->currentPhase() || $after->turnPlayerIndex() !== $position->seat) {
            return false;
        }

        $again = $this->sweep->sweep(
            $position->session,
            $after,
            $position->seat,
            Gate::LossToPrevent,
            $position->mode,
            $position->context,
            $budget,
        );

        return !$again->isFound() && !$again->isSearchBudgetExhausted();
    }

    /**
     * `#porte-3`.
     *
     * @param list<array{int, string}> $steps le siège qui joue, et le geste
     */
    private function replayed(ChainPosition $position, array $steps, ?CopyBudget $budget): LegalityResult
    {
        $board = $position->board;
        foreach ($steps as [$actor, $actionId]) {
            $budget?->replayed();
            try {
                $board = $this->lookahead->attempt($position->session, $board, $actor, $actionId);
            } catch (SessionActionRefusedException $refused) {
                $code = RefusalCode::tryFrom($refused->refusalCode) ?? throw new \LogicException(sprintf(
                    'The engine refused %s with a code outside RefusalCode: %s.',
                    $actionId,
                    $refused->refusalCode,
                ));

                return LegalityResult::refused($code, $refused->rule);
            }
        }

        return LegalityResult::accepted();
    }

    /**
     * @param list<string> $sequence
     *
     * @return list<array{int, string}>
     */
    private static function by(int $seat, array $sequence): array
    {
        return array_map(static fn (string $actionId): array => [$seat, $actionId], $sequence);
    }
}
