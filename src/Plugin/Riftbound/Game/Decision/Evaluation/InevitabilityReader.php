<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;

/**
 * **L'inévitabilité, depuis les indices publics, sans simuler** (task E3/2.7) — guideline §6.2 : « *classes le temps
 * me favorise / neutre / le favorise, par comparaison à l'état neutre où chacun continue sans forcer* » ; `08-6-1` §8 :
 * « *seule la différence de trajectoire des deux decks (revenu, pioche, Might accumulée en base, Plays qui deviennent
 * disponibles) fait le contrefactuel* ».
 *
 * Pur et sans dépendance : il ne lit que les termes déjà rendus par les lecteurs des tasks 2.1 → 2.4 et, pour les
 * Plays, {@see PlanState}. Il ne reçoit ni plateau, ni historique, ni politique : **il ne peut pas simuler**. Le
 * contrefactuel simulé — N tours de « continuer sans forcer » — est la **revue**, E5 (`08-6-1` §8 « *Pour le calcul* »).
 *
 * <a id="les-indices"></a>
 * ## Cinq indices, chacun moi contre lui
 *
 * | Indice rendu | Ce qui est comparé | Source |
 * |---|---|---|
 * | `inevitability:expected_income` | `expected_income` contre `expected_income:opponent` | 2.3 |
 * | `inevitability:cards_drawn` | la classe de `cards_drawn:one_turn` contre celle de `cards_drawn:one_turn:opponent` | 2.2 |
 * | `inevitability:point_tempo` | le signe de `point_tempo` (`PT = N(lui) − N(moi)`) | 2.4 |
 * | `inevitability:base_might` | `might` − Σ `battlefield_might:{i}` : la Might **en base**, en différence | 2.1 |
 * | `inevitability:served_plays` | les Plays servis du siège, contre aucun Play public adverse | 2.5 |
 *
 * Chaque indice mesuré porte une classe de signe, échelle {@see self::SIGN_SCALE} : `me`, `opponent` ou `even`. Une
 * différence `d` (stocks, `PT`) se compare comme le couple `(d, −d)` : son signe, sans littéral.
 *
 * - **La pioche** : le {@see FlowReader} lit un siège. La task 2.10 l'appelle pour les deux et suffixe les termes du
 *   second de `:opponent` (`EvaluationTerm#suffixes`, comme `expected_income:opponent`) ; ce lecteur suit cette
 *   convention. Les classes s'ordonnent comme {@see FlowClass::cases()} les déclare — accélère, stable, ralentit — et
 *   la plus rapide favorise son siège ; deux classes égales sont `even`. Un côté absent n'est pas lu.
 * - **La Might en base**, et non `base_units` ni `might` seul : `08-6-1` §8 dit « *Might accumulée en base* ». Les
 *   stocks 2.1 sont des différences moi moins lui ; une unité est en base ou à un Battlefield (`StockReader#les-huit`),
 *   donc `might − Σ battlefield_might:{i}` est **exactement** la Might en base en différence. Un seul terme non mesuré
 *   rend l'indice non lu, jamais une somme partielle (`StockReader#non-servi`).
 * - **Les Plays qui deviennent disponibles** (⚖️ E3-5) : en E3, sans tours clés réels, l'indice compte les Plays
 *   servis ; servis, ils favorisent le siège — ceux de l'adversaire ne sont pas publics (sa plage est 2.9, son modèle
 *   E5), donc rien ne leur est opposé. Sans {@see PlanState}, ou vide : `unavailable (no_play_served)`, et l'indice
 *   **ne vote pas**. E4 remplira l'état par le portefeuille, sans changer ce lecteur.
 *
 * <a id="le-vote"></a>
 * ## Un vote de signes, sans poids
 *
 * Aucun indice ne pèse plus qu'un autre (RFT-IA-004 : un poids est une opinion). Seuls les indices **lisibles**
 * (mesurés) votent ; leur nombre est publié dans `inevitability:readable` (échelle `count`).
 *
 * - `favours_me` si les `me` sont une **majorité stricte** des lisibles (plus nombreux que tous les autres réunis) ;
 * - `favours_opponent` si les `opponent` le sont ;
 * - `neutral` dès qu'ils se partagent, **ou** que moins de {@see self::MIN_READABLE} indices sont lisibles.
 *
 * Le seul littéral du lecteur est ce `2` : c'est le mot de la fiche (« *moins de deux sont lisibles* »), la définition
 * d'un vote — une voix seule n'en est pas un —, pas un seuil réglé. `inevitability` est toujours **mesuré** : neutre
 * est une classe (`08-6-1` §8), jamais un aveu.
 */
final class InevitabilityReader
{
    public const FAVOURS_ME = 'favours_me';
    public const NEUTRAL = 'neutral';
    public const FAVOURS_OPPONENT = 'favours_opponent';

    public const ME = 'me';
    public const OPPONENT = 'opponent';
    public const EVEN = 'even';

    /** L'échelle d'un indice mesuré : de quel côté il penche. */
    public const SIGN_SCALE = 'inevitability_sign';

    /** Le compagnon qui compte les indices lisibles, et son échelle. */
    public const READABLE = 'readable';
    public const READABLE_SCALE = 'count';

    /** Moins de deux indices lisibles ne font pas un vote (`#le-vote`) : le mot de la fiche, le seul littéral. */
    public const MIN_READABLE = 2;

    /** Un terme source absent, ou mesuré sous une forme que l'indice ne compare pas. */
    public const NOT_READ = 'not_read';

    public const EXPECTED_INCOME = 'expected_income';
    public const CARDS_DRAWN = 'cards_drawn';
    public const POINT_TEMPO = 'point_tempo';
    public const BASE_MIGHT = 'base_might';
    public const SERVED_PLAYS = 'served_plays';

    /**
     * `inevitability`, `inevitability:readable` et les cinq indices `inevitability:{indice}` (`#les-indices`).
     *
     * @param array<string, Term> $terms les termes du siège qui lit, rendus par les lecteurs 2.1 → 2.4
     *
     * @return array<string, Term>
     */
    public function read(array $terms, ?PlanState $plans): array
    {
        $indices = [
            self::EXPECTED_INCOME => self::expectedIncome($terms),
            self::CARDS_DRAWN => self::cardsDrawn($terms),
            self::POINT_TEMPO => self::pointTempo($terms),
            self::BASE_MIGHT => self::baseMight($terms),
            self::SERVED_PLAYS => self::servedPlays($plans),
        ];

        $out = [];
        $signs = [];
        foreach ($indices as $indice => $sign) {
            $name = self::name($indice);
            if (\is_string($sign)) {
                $out[$name] = Term::measured($name, $sign, self::SIGN_SCALE);
                $signs[] = $sign;
                continue;
            }
            $out[$name] = Term::unavailable($name, $sign['reason']);
        }
        $readable = \count($signs);
        $inevitability = EvaluationTerm::Inevitability;

        return [
            $inevitability->value => Term::measured($inevitability->value, self::vote($signs), $inevitability->scale()),
            self::name(self::READABLE) => Term::measured(self::name(self::READABLE), $readable, self::READABLE_SCALE),
        ] + $out;
    }

    /**
     * `#le-vote` — la majorité stricte des lisibles, `neutral` sous {@see self::MIN_READABLE}.
     *
     * @param list<string> $signs
     */
    private static function vote(array $signs): string
    {
        $readable = \count($signs);
        if ($readable < self::MIN_READABLE) {
            return self::NEUTRAL;
        }
        $me = \count(array_keys($signs, self::ME, true));
        $opponent = \count(array_keys($signs, self::OPPONENT, true));

        return match (true) {
            $me > $readable - $me => self::FAVOURS_ME,
            $opponent > $readable - $opponent => self::FAVOURS_OPPONENT,
            default => self::NEUTRAL,
        };
    }

    /**
     * @param array<string, Term> $terms
     *
     * @return string|array{reason: string} un signe, ou la raison de l'aveu
     */
    private static function expectedIncome(array $terms): string|array
    {
        $name = EvaluationTerm::ExpectedIncome->value;
        $mine = self::integer($terms, $name);
        $theirs = self::integer($terms, $name . EvaluationTerm::SUFFIX_SEPARATOR . ExpectedIncomeReader::OPPONENT);
        if (\is_array($mine)) {
            return $mine;
        }
        if (\is_array($theirs)) {
            return $theirs;
        }

        return self::compare($mine, $theirs);
    }

    /**
     * La classe la plus rapide favorise son siège : l'ordre de {@see FlowClass::cases()}, accélère d'abord.
     *
     * @param array<string, Term> $terms
     *
     * @return string|array{reason: string}
     */
    private static function cardsDrawn(array $terms): string|array
    {
        $separator = EvaluationTerm::SUFFIX_SEPARATOR;
        $name = EvaluationTerm::CardsDrawn->value . $separator . 'one_turn';
        $mine = self::flowRank($terms, $name);
        $theirs = self::flowRank($terms, $name . $separator . ExpectedIncomeReader::OPPONENT);
        if (\is_array($mine)) {
            return $mine;
        }
        if (\is_array($theirs)) {
            return $theirs;
        }

        return self::compare($theirs, $mine);
    }

    /**
     * @param array<string, Term> $terms
     *
     * @return string|array{reason: string}
     */
    private static function pointTempo(array $terms): string|array
    {
        $tempo = self::integer($terms, EvaluationTerm::PointTempo->value);

        return \is_array($tempo) ? $tempo : self::compare($tempo, -$tempo);
    }

    /**
     * `might − Σ battlefield_might:{i}`, chaque terme en différence moi moins lui (`#les-indices`).
     *
     * @param array<string, Term> $terms
     *
     * @return string|array{reason: string}
     */
    private static function baseMight(array $terms): string|array
    {
        $might = self::integer($terms, EvaluationTerm::Might->value);
        if (\is_array($might)) {
            return $might;
        }
        $prefix = EvaluationTerm::BattlefieldMight->value . EvaluationTerm::SUFFIX_SEPARATOR;
        foreach (array_keys($terms) as $name) {
            if (!str_starts_with($name, $prefix)) {
                continue;
            }
            $atPlace = self::integer($terms, $name);
            if (\is_array($atPlace)) {
                return $atPlace;
            }
            $might -= $atPlace;
        }

        return self::compare($might, -$might);
    }

    /** @return string|array{reason: string} */
    private static function servedPlays(?PlanState $plans): string|array
    {
        if (null === $plans || $plans->isEmpty()) {
            return ['reason' => PlanState::NO_PLAY_SERVED];
        }

        return self::ME;
    }

    /**
     * Le rang d'une classe de flux dans {@see FlowClass::cases()} ; l'aveu du terme source sinon.
     *
     * @param array<string, Term> $terms
     *
     * @return int|array{reason: string}
     */
    private static function flowRank(array $terms, string $name): int|array
    {
        $term = $terms[$name] ?? null;
        if (null === $term) {
            return ['reason' => self::NOT_READ];
        }
        if (TermStatus::Measured !== $term->status) {
            return ['reason' => $term->reason ?? self::NOT_READ];
        }
        $class = \is_string($term->value) ? FlowClass::tryFrom($term->value) : null;
        $rank = null === $class ? false : array_search($class, FlowClass::cases(), true);

        return \is_int($rank) ? $rank : ['reason' => self::NOT_READ];
    }

    /**
     * Un terme mesuré entier ; l'aveu du terme source (sa raison), ou {@see self::NOT_READ}, sinon.
     *
     * @param array<string, Term> $terms
     *
     * @return int|array{reason: string}
     */
    private static function integer(array $terms, string $name): int|array
    {
        $term = $terms[$name] ?? null;
        if (null === $term) {
            return ['reason' => self::NOT_READ];
        }
        if (TermStatus::Measured !== $term->status) {
            return ['reason' => $term->reason ?? self::NOT_READ];
        }

        return \is_int($term->value) ? $term->value : ['reason' => self::NOT_READ];
    }

    /** Le côté que favorise la plus grande de deux grandeurs, `even` si elles sont égales. */
    private static function compare(int $mine, int $theirs): string
    {
        return match (true) {
            $mine > $theirs => self::ME,
            $mine < $theirs => self::OPPONENT,
            default => self::EVEN,
        };
    }

    private static function name(string $suffix): string
    {
        return EvaluationTerm::Inevitability->value . EvaluationTerm::SUFFIX_SEPARATOR . $suffix;
    }
}
