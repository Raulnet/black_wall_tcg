<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Scoring;

use App\Core\AI\Scoring\LinearFeatureScorer;
use App\Plugin\Riftbound\Game\Decision\Choice\BestScoreChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard;
use App\Plugin\Riftbound\Game\Decision\MainPhase\BestScoreMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\Reaction\BestScoreReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\OfferedReaction;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionActionKind;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Target\BestScoreTargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\OfferedTarget;
use App\Plugin\Riftbound\Game\Decision\Target\TargetView;
use PHPUnit\Framework\TestCase;

/**
 * **Les quatre politiques qui JUGENT** — ce qu'elles choisissent, et ce qu'elles avouent.
 *
 * Ce que ce fichier tient et qu'aucun autre ne peut tenir : que le geste consigné soit **celui de
 * meilleur score**. `choose()` et `explain()` sont deux appels de la même fonction pure
 * ({@see ActionScoring} `#un-seul-classement`), et un journal qui expliquerait un coup que la
 * politique n'a pas joué serait le pire défaut possible d'une couche de mesure — silencieux, et
 * faux exactement là où on regarde.
 */
final class BestScorePolicyTest extends TestCase
{
    public function test_the_main_phase_takes_the_best_scoring_action(): void
    {
        $view = new MainPhaseView(0, [
            new OfferedAction('pass', MainPhaseActionKind::Pass, '305'),
            new OfferedAction('play:p0:a', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 2.0]),
            new OfferedAction('play:p0:b', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 6.0]),
        ]);

        self::assertSame('play:p0:b', $this->mainPhase()->choose($view));
    }

    /**
     * **L'ordre des genres a disparu, et c'est le vrai changement** :
     * `FirstPlayThenFirstMovePolicy` joue toujours avant de bouger (`ORDER = [Play, Move]`), celle-ci
     * met les deux en concurrence ({@see BestScoreMainPhasePolicy} `#l-ordre-des-genres-disparait`).
     */
    public function test_a_move_can_beat_a_play(): void
    {
        $view = new MainPhaseView(0, [
            new OfferedAction('play:p0:a', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 1.0]),
            new OfferedAction('move:p0:b:battlefield:0', MainPhaseActionKind::Move, '144', [
                ActionFeature::Might->value => 5.0,
                ActionFeature::ContestedBattlefield->value => 1.0,
            ]),
        ]);

        self::assertSame('move:p0:b:battlefield:0', $this->mainPhase()->choose($view));
    }

    /**
     * **Passer est un score de zéro et non un cas particulier** ({@see BestScoreMainPhasePolicy}
     * `#passer`) : quand tout le reste note en dessous, la 305 gagne — et la politique rend `null`
     * plutôt que l'identifiant du Pass, la distinction que `MainPhasePolicy::choose()` `#null` impose.
     */
    public function test_passing_wins_when_every_other_option_scores_below_zero(): void
    {
        $weights = SeatWeights::named('penalise', [ActionFeature::Might->value => -1.0]);
        $view = new MainPhaseView(0, [
            new OfferedAction('play:p0:a', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 4.0]),
            new OfferedAction('pass', MainPhaseActionKind::Pass, '305'),
        ]);

        self::assertNull($this->mainPhase($weights)->choose($view));
    }

    /**
     * L'aveu qui reste, vérifié : **l'égalité se départage par l'ordre de l'offre**
     * ({@see ActionScoring} `#egalite`), jamais par un tirage — un hasard reproductible rendrait le
     * départage invisible à une mesure.
     */
    public function test_a_tie_is_broken_by_the_offer_order(): void
    {
        $view = new MainPhaseView(0, [
            new OfferedAction('play:p0:first', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 3.0]),
            new OfferedAction('play:p0:second', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 3.0]),
        ]);

        self::assertSame('play:p0:first', $this->mainPhase()->choose($view));
    }

    /**
     * **Le geste consigné EST celui de meilleur score.** L'assertion qui rend le journal fiable :
     * `explain()` reçoit les mêmes candidates que `choose()`, donc les deux ne peuvent pas diverger
     * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy} `#pourquoi-pas-un-etat`).
     */
    public function test_the_journal_explains_the_action_that_was_taken(): void
    {
        $view = new MainPhaseView(0, [
            new OfferedAction('play:p0:a', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 2.0]),
            new OfferedAction('play:p0:b', MainPhaseActionKind::Play, '353', [ActionFeature::Might->value => 6.0]),
        ]);

        $policy = $this->mainPhase();
        $chosen = $policy->choose($view);
        $scores = $policy->explain($view->candidates());

        self::assertSame('play:p0:b', $chosen);
        self::assertSame(6.0, $scores['play:p0:b']['score']);
        self::assertGreaterThan($scores['play:p0:a']['score'], $scores[(string) $chosen]['score']);
        self::assertSame(ActionFeature::Might->value, $scores['play:p0:b']['decisive']);
    }

    /**
     * `null` quand rien n'a pesé — un `pass` ne touche aucun objet, donc il ne porte aucune lecture
     * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ScoredOption} `#decisive-nullable`).
     */
    public function test_an_option_with_no_reading_has_no_decisive_feature(): void
    {
        $scores = $this->mainPhase()->explain(
            (new MainPhaseView(0, [new OfferedAction('pass', MainPhaseActionKind::Pass, '305')]))->candidates(),
        );

        self::assertSame(0.0, $scores['pass']['score']);
        self::assertNull($scores['pass']['decisive']);
    }

    /**
     * **Le genre où la notation a le plus à dire** : sous des poids uniformes, une unité ennemie à
     * un Battlefield contesté bat une amie au repos — l'écart exact que
     * `.agent/mesures.md#duree-cpu-23-2` et `#duree-cpu-23-4` constatent sans pouvoir l'imputer
     * ({@see BestScoreTargetPolicy} `#le-genre-ou-le-score-dit-le-plus`).
     */
    public function test_a_target_policy_prefers_the_enemy_unit_that_is_actually_fighting(): void
    {
        $view = new TargetView(0, 0, [
            // L'amie au repos, en TÊTE de liste : c'est celle que `first_legal_target` prendrait.
            new OfferedTarget('target:0:p0:friend', 0, '355.8', [
                ActionFeature::Might->value => 3.0,
                ActionFeature::EnemyControlled->value => 0.0,
                ActionFeature::ContestedBattlefield->value => 0.0,
                ActionFeature::InCombat->value => 0.0,
            ]),
            new OfferedTarget('target:0:p1:foe', 0, '355.8', [
                ActionFeature::Might->value => 3.0,
                ActionFeature::EnemyControlled->value => 1.0,
                ActionFeature::ContestedBattlefield->value => 1.0,
                ActionFeature::InCombat->value => 1.0,
            ]),
        ]);

        self::assertSame('target:0:p1:foe', $this->target()->choose($view));
    }

    /**
     * L'aveu du genre `choice`, **mesuré et non supposé** ({@see BestScoreChoicePolicy}
     * `#l-aveu-du-genre`) : les candidates sont une main (108.7), donc les cinq lectures de Board ne
     * s'appliquent pas et il ne reste que le coût imprimé (163.1). Deux cartes de même coût sont
     * donc départagées par l'ordre — exactement ce que `first_card_in_hand` fait de tout.
     */
    public function test_a_discard_policy_only_has_the_printed_cost_to_go_on(): void
    {
        $expensive = new ChoiceView(0, 0, 1, [
            new OfferedDiscard('choice:0:p0:cheap', 0, '422.1.a', [ActionFeature::EnergyCost->value => 1.0]),
            new OfferedDiscard('choice:0:p0:dear', 0, '422.1.a', [ActionFeature::EnergyCost->value => 5.0]),
        ]);
        self::assertSame('choice:0:p0:dear', $this->choice()->choose($expensive));

        $tied = new ChoiceView(0, 0, 1, [
            new OfferedDiscard('choice:0:p0:first', 0, '422.1.a', [ActionFeature::EnergyCost->value => 2.0]),
            new OfferedDiscard('choice:0:p0:second', 0, '422.1.a', [ActionFeature::EnergyCost->value => 2.0]),
        ]);
        self::assertSame('choice:0:p0:first', $this->choice()->choose($tied));
    }

    /**
     * **Le nom porte le profil**, sans quoi deux parties jouées sous deux jeux de poids se
     * confondraient dans `session_decisions.decided_by` ({@see SeatWeights} `#le-nom-voyage-avec`).
     */
    public function test_every_scoring_policy_is_named_after_its_profile(): void
    {
        self::assertSame('best_score:uniform', $this->mainPhase()->name());
        self::assertSame('best_score:uniform', $this->target()->name());
        self::assertSame('best_score:uniform', $this->choice()->name());
        self::assertSame('best_score:uniform', $this->reaction()->name());
    }

    /**
     * **338.1 — une réponse bat la passe quand une lecture la porte.**
     *
     * La passe ne porte aucune lecture (338.1.b, elle ne touche aucun objet), donc elle vaut
     * exactement zéro ; la Reaction porte `answers_opponent` à `1.0` et gagne. C'est le seul cas où
     * le vecteur dit quelque chose de la FENÊTRE elle-même
     * ({@see ActionFeature::AnswersOpponent} `#pourquoi-une-neuvieme`).
     */
    public function test_a_reaction_beats_the_pass_when_a_reading_carries_it(): void
    {
        $view = new ReactionView(1, [
            new OfferedReaction('chain:pass_priority', ReactionActionKind::Pass, '338.1.b'),
            new OfferedReaction('play:p1:a', ReactionActionKind::Play, '338.1.a', [
                ActionFeature::AnswersOpponent->value => 1.0,
            ]),
        ]);

        self::assertSame('play:p1:a', $this->reaction()->choose($view));
    }

    /**
     * **L'autre bord, et il vaut autant** : sous un poids NÉGATIF, répondre est pire que rendre la
     * parole — et la politique passe, en rendant `null` et jamais l'identifiant de la 338.1.b
     * ({@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy::choose()} `#null`).
     *
     * C'est ce qui distingue une politique qui NOTE des deux aveux : `pass_always` passe sans
     * regarder, `first_reaction` joue sans regarder, celle-ci fait les deux selon ce qu'un vecteur
     * mesuré dira — donc « réagir fait perdre » est une opinion qu'elle peut porter.
     */
    public function test_a_negative_weight_makes_it_hand_priority_back(): void
    {
        $weights = SeatWeights::named('contrarian', [ActionFeature::AnswersOpponent->value => -1.0]);

        $view = new ReactionView(1, [
            new OfferedReaction('chain:pass_priority', ReactionActionKind::Pass, '338.1.b'),
            new OfferedReaction('play:p1:a', ReactionActionKind::Play, '338.1.a', [
                ActionFeature::AnswersOpponent->value => 1.0,
            ]),
        ]);

        self::assertNull($this->reaction($weights)->choose($view), 'rule 338.1.b');
    }

    /**
     * **`uniform` pondère les SIX lectures et aucune autre.** Une feature laissée dehors serait une
     * opinion (« celle-ci ne compte pas ») et le Core ne pondère que ce qu'on lui donne
     * ({@see ActionFeature} `#uniform`).
     */
    public function test_the_uniform_profile_weighs_every_reading_at_one(): void
    {
        $weights = ActionFeature::uniform();

        self::assertCount(count(ActionFeature::cases()), $weights);
        self::assertSame([1.0], array_values(array_unique($weights)));
        foreach (ActionFeature::cases() as $feature) {
            self::assertArrayHasKey($feature->value, $weights);
            self::assertNotSame('', $feature->rule(), $feature->value . ' ne cite aucune règle');
        }
    }

    private function mainPhase(?SeatWeights $weights = null): BestScoreMainPhasePolicy
    {
        $weights ??= SeatWeights::uniform();

        return new BestScoreMainPhasePolicy(new ActionScoring(new LinearFeatureScorer(), $weights), $weights);
    }

    private function target(): BestScoreTargetPolicy
    {
        $weights = SeatWeights::uniform();

        return new BestScoreTargetPolicy(new ActionScoring(new LinearFeatureScorer(), $weights), $weights);
    }

    private function choice(): BestScoreChoicePolicy
    {
        $weights = SeatWeights::uniform();

        return new BestScoreChoicePolicy(new ActionScoring(new LinearFeatureScorer(), $weights), $weights);
    }

    private function reaction(?SeatWeights $weights = null): BestScoreReactionPolicy
    {
        $weights ??= SeatWeights::uniform();

        return new BestScoreReactionPolicy(new ActionScoring(new LinearFeatureScorer(), $weights), $weights);
    }
}
