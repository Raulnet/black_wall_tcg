<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;

/**
 * **Les flux d'un siège, lus entre deux pas de son historique public** (task E3/2.2) — guideline §6.1 : un flux est la
 * « *variation d'un stock entre deux états de l'historique sur une fenêtre* », lue en classes {@see FlowClass} ;
 * `05-3-3` §8 : « *deux classes côte à côte, jamais une moyenne* ».
 *
 * Ce lecteur ne lit que {@see PublicHistory} et, pour chaque pas qu'il ouvre, {@see PublicFactsReader} — ce que la
 * projection masquée a montré au siège. Rien n'est stocké de neuf : un flux est la différence d'un stock que les faits
 * publics portent déjà. Il n'importe rien de `Game\` hors de `Game\Decision\`, et s'appelle sans conteneur.
 *
 * <a id="stock"></a>
 * ## Le stock, lu par le nom que {@see Flow::stock()} donne
 *
 * La propriété de {@see SeatPublicFacts} que nomme le flux, ramenée à un nombre selon ce qu'elle porte :
 *
 * | Flux | Terme rendu | Propriété | Le nombre |
 * |---|---|---|---|
 * | `rune_income` | `rune_income` | `runes` | le **nombre** de runes de la Base (107, 303, 431) |
 * | `cards_drawn` | `cards_drawn` | `handSize` | la taille de la main (108.7.e, 414) |
 * | `points` | `points_flow` | `points` | le score (194) |
 * | `might_placed` | `might_placed` | `unitMight` | la **somme** des Might courantes (143.2) |
 *
 * `rune_income` lit le nombre de runes, **pas les runes prêtes** : le revenu est ce que le siège a channelé (303, 431),
 * et l'état prêt / épuisé tourne chaque tour (Awaken, 416.2) sans que le revenu change — une rune dépensée n'est pas une
 * rune perdue. Une rune qui quitte la Base (un recyclage payé en coût) fait baisser le stock, et le flux le montre tel
 * quel, comme `cards_drawn` montre la main qui se vide en jouant (`Flow.php#stock`).
 *
 * <a id="non-servi"></a>
 * Une Might non servie (`null`, `SeatPublicFacts.php#might-et-runes`) rend la somme inconnue, jamais plus petite :
 * le flux qui en dépend est `unavailable` avec la raison {@see StockReader::MIGHT_NOT_SERVED}, les trois autres restent
 * lus.
 *
 * <a id="variation-et-classe"></a>
 * ## La variation, PUIS la classe
 *
 * Pour chaque flux, deux termes, jamais fondus :
 *
 * - `{terme}:{fenêtre}` (`rune_income:one_turn`, `rune_income:key_turns`) — la **classe**, échelle `flow_class`
 *   ({@see EvaluationTerm::scale()}) : la variation sur la fenêtre comparée à la variation sur la **fenêtre
 *   précédente de même longueur** — `accelerating` si strictement plus grande, `slowing` si strictement plus petite,
 *   `stable` si **égale**. Aucun seuil, aucune moyenne (`FlowClass.php#sans-seuil`).
 * - `{terme}:{fenêtre}:delta` — la **variation brute** sur la fenêtre, échelle `difference` : le stock au dernier rang
 *   moins le stock au premier. C'est le nombre que la 2.10 et le coach liront ; il est mesuré même quand la classe ne
 *   l'est pas, faute de fenêtre précédente.
 *
 * Le stock « au rang r » est celui du dernier pas de rang ≤ r ({@see PublicHistory::upTo()}) : un rang sans snapshot
 * se lit dans l'état qui le précède.
 *
 * <a id="fenetre-precedente"></a>
 * ## La fenêtre précédente de même longueur
 *
 * - Pour `one_turn`, la longueur est **un tour du siège** : la fenêtre précédente est la fenêtre d'un tour telle que le
 *   siège la voyait au premier rang de celle-ci ({@see self::windowOneTurn()} sur `upTo(premier rang)`) — le cycle
 *   d'avant, d'un début de tour du siège au suivant. Un cycle se compare à un cycle, jamais à un nombre de snapshots :
 *   un tour en compte de dix à quarante selon ce qui s'y joue.
 * - Pour `key_turns`, la longueur est l'**écart de rangs** entre le premier et le dernier jalon, et la fenêtre
 *   précédente finit au premier jalon. Les tours clés d'un Play réel sont l'affaire de E4 : ce lecteur ne les choisit
 *   pas, il lit les rangs qu'on lui donne.
 *
 * Sans fenêtre précédente dans l'historique, la classe est `unavailable` avec la raison {@see self::WINDOW_TOO_SHORT}.
 *
 * <a id="un-tour"></a>
 * ## La fenêtre d'un tour se trouve dans les faits publics
 *
 * {@see self::windowOneTurn()} lit le tour (302) et son Turn Player (304) de chaque pas ({@see PublicFacts::$turn}),
 * jamais un numéro de tour écrit en dur. Un **début de tour** est un pas dont le couple (numéro, Turn Player) diffère de
 * celui du pas d'avant. La fenêtre commence au début du **dernier tour complet du siège** — le plus récent de ses tours
 * dont le numéro est inférieur au tour courant — et finit au début de son tour suivant s'il a commencé, **maintenant**
 * sinon (`05-3-3` §8 : « *du début de mon dernier tour au début de celui-ci* »). Elle couvre donc un cycle — mon tour,
 * puis celui de l'adversaire —, jamais deux débuts de mes tours : lue pendant mon tour, elle s'arrête au début de
 * celui-ci et ne compte pas deux fois ce que j'ai channelé.
 *
 * Tant que le siège n'a pas eu un tour complet, il n'y a pas de fenêtre : `windowOneTurn()` rend `null`, et
 * {@see self::readOneTurn()} rend chaque terme `unavailable` avec la raison {@see self::NO_PREVIOUS_TURN}.
 */
final readonly class FlowReader
{
    /** L'historique ne porte pas la fenêtre précédente de même longueur (`#fenetre-precedente`). */
    public const WINDOW_TOO_SHORT = 'window_too_short';

    /** Le siège n'a pas encore eu de tour complet : aucune fenêtre d'un tour (`#un-tour`). */
    public const NO_PREVIOUS_TURN = 'no_previous_turn';

    /** Le compagnon qui porte la variation brute (`#variation-et-classe`). */
    public const DELTA = 'delta';

    private const DELTA_SCALE = 'difference';

    public function __construct(
        private PublicFactsReader $facts = new PublicFactsReader(),
    ) {
    }

    /**
     * Les quatre flux de `$seat` sur `$window` : la classe et la variation brute de chacun (`#variation-et-classe`).
     *
     * @return array<string, Term>
     */
    public function read(PublicHistory $history, int $seat, FlowWindow $window): array
    {
        [$from, $to] = [min($window->ranks), max($window->ranks)];
        $lastRank = $history->last()->rank;
        if ($to > $lastRank) {
            throw new \InvalidArgumentException(sprintf(
                'A flow window ends at rank %d, past the last step of the history (%d).',
                $to,
                $lastRank,
            ));
        }
        $now = $this->stocks($history, $seat, $from, $to);
        $before = $this->previousWindow($history, $seat, $window, $from);
        $then = null === $before ? null : $this->stocks($history, $seat, min($before->ranks), max($before->ranks));

        $terms = [];
        foreach (Flow::cases() as $flow) {
            $name = self::termOf($flow)->value . EvaluationTerm::SUFFIX_SEPARATOR . $window->kind();
            $delta = $now[$flow->value];
            $terms[$name] = self::classTerm($flow, $name, $delta, null === $then ? false : $then[$flow->value]);
            $terms[self::deltaName($name)] = null === $delta
                ? Term::unavailable(self::deltaName($name), StockReader::MIGHT_NOT_SERVED)
                : Term::measured(self::deltaName($name), $delta, self::DELTA_SCALE);
        }

        return $terms;
    }

    /**
     * La fenêtre d'un tour : du début du dernier tour complet du siège au début de son tour suivant, ou à maintenant ;
     * `null` tant que le siège n'a pas eu de tour complet (`#un-tour`).
     */
    public function windowOneTurn(PublicHistory $history, int $seat): ?FlowWindow
    {
        $starts = $this->turnStarts($history);
        $current = $this->facts->read($history->last()->projection)->turn->number;
        $from = null;
        $to = $history->last()->rank;
        foreach (array_reverse($starts) as $start) {
            if ($seat !== $start['player']) {
                continue;
            }
            if ($start['number'] < $current) {
                $from = $start['rank'];
                break;
            }
            $to = $start['rank'];
        }

        return null === $from ? null : FlowWindow::oneTurn($from, $to);
    }

    /**
     * {@see self::read()} sur {@see self::windowOneTurn()}, chaque terme `unavailable` ({@see self::NO_PREVIOUS_TURN})
     * quand il n'y a pas encore de fenêtre.
     *
     * @return array<string, Term>
     */
    public function readOneTurn(PublicHistory $history, int $seat): array
    {
        $window = $this->windowOneTurn($history, $seat);
        if (null !== $window) {
            return $this->read($history, $seat, $window);
        }

        $terms = [];
        foreach (Flow::cases() as $flow) {
            $name = self::termOf($flow)->value . EvaluationTerm::SUFFIX_SEPARATOR . 'one_turn';
            $terms[$name] = Term::unavailable($name, self::NO_PREVIOUS_TURN);
            $terms[self::deltaName($name)] = Term::unavailable(self::deltaName($name), self::NO_PREVIOUS_TURN);
        }

        return $terms;
    }

    /** La fenêtre précédente de même longueur, `null` quand l'historique ne la porte pas (`#fenetre-precedente`). */
    private function previousWindow(PublicHistory $history, int $seat, FlowWindow $window, int $from): ?FlowWindow
    {
        if (self::firstRank($history) > $from) {
            return null;
        }
        if ('one_turn' === $window->kind()) {
            return $this->windowOneTurn($history->upTo($from), $seat);
        }
        $start = $from - (max($window->ranks) - $from);

        return $start < self::firstRank($history) ? null : FlowWindow::oneTurn($start, $from);
    }

    /**
     * La variation de chaque stock entre deux rangs, clefée par le cas de {@see Flow} ; `null` pour un stock non servi.
     *
     * @return array<string, ?int>
     */
    private function stocks(PublicHistory $history, int $seat, int $from, int $to): array
    {
        if ($from < self::firstRank($history)) {
            throw new \InvalidArgumentException(sprintf('A flow window starts at rank %d, before the history.', $from));
        }
        $first = $this->facts->read($history->upTo($from)->last()->projection)->seat($seat);
        $last = $this->facts->read($history->upTo($to)->last()->projection)->seat($seat);

        $variations = [];
        foreach (Flow::cases() as $flow) {
            [$a, $b] = [self::stockOf($first, $flow), self::stockOf($last, $flow)];
            $variations[$flow->value] = null === $a || null === $b ? null : $b - $a;
        }

        return $variations;
    }

    /**
     * Les débuts de tour, dans l'ordre : le rang du pas, le numéro du tour et son Turn Player (`#un-tour`).
     *
     * @return list<array{rank: int, number: int, player: int}>
     */
    private function turnStarts(PublicHistory $history): array
    {
        $starts = [];
        $previous = null;
        foreach ($history->steps as $step) {
            $turn = $this->facts->read($step->projection)->turn;
            $key = [$turn->number, $turn->player];
            if ($key !== $previous) {
                $starts[] = ['rank' => $step->rank, 'number' => $turn->number, 'player' => $turn->player];
            }
            $previous = $key;
        }

        return $starts;
    }

    /**
     * La classe d'un flux ; `$previous` vaut `false` sans fenêtre précédente, `null` pour une variation non servie.
     */
    private static function classTerm(Flow $flow, string $name, ?int $delta, int|false|null $previous): Term
    {
        if (null === $delta || null === $previous) {
            return Term::unavailable($name, StockReader::MIGHT_NOT_SERVED);
        }
        if (false === $previous) {
            return Term::unavailable($name, self::WINDOW_TOO_SHORT);
        }
        $class = match (true) {
            $delta > $previous => FlowClass::Accelerating,
            $delta < $previous => FlowClass::Slowing,
            default => FlowClass::Stable,
        };

        return Term::measured($name, $class->value, self::termOf($flow)->scale());
    }

    /** Le stock que nomme le flux, ramené à un nombre (`#stock`) ; `null` quand une Might n'est pas servie. */
    private static function stockOf(SeatPublicFacts $facts, Flow $flow): ?int
    {
        $value = get_object_vars($facts)[$flow->stock()] ?? null;
        if (\is_int($value)) {
            return $value;
        }
        if (!\is_array($value)) {
            throw new \LogicException(sprintf('The stock "%s" is not a public fact.', $flow->stock()));
        }
        if (\in_array(null, $value, true)) {
            return null;
        }
        $numbers = array_filter($value, '\is_int');

        return \count($numbers) === \count($value) ? (int) array_sum($numbers) : \count($value);
    }

    /** Le cas d'{@see EvaluationTerm} d'un flux : `points` est le stock, son flux est `points_flow` (1.8). */
    private static function termOf(Flow $flow): EvaluationTerm
    {
        return match ($flow) {
            Flow::RuneIncome => EvaluationTerm::RuneIncome,
            Flow::CardsDrawn => EvaluationTerm::CardsDrawn,
            Flow::Points => EvaluationTerm::PointsFlow,
            Flow::MightPlaced => EvaluationTerm::MightPlaced,
        };
    }

    private static function deltaName(string $name): string
    {
        return $name . EvaluationTerm::SUFFIX_SEPARATOR . self::DELTA;
    }

    private static function firstRank(PublicHistory $history): int
    {
        foreach ($history->steps as $step) {
            return $step->rank;
        }

        throw new \LogicException('A public history has at least one step.');
    }
}
