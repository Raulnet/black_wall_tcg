<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpaceBuilder;
use App\Plugin\Riftbound\Game\Decision\Chain\Dominance;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingReport;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingResult;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGrouper;
use App\Plugin\Riftbound\Game\Decision\Chain\StageStatus;
use App\Plugin\Riftbound\Game\Decision\Chain\StageVerdict;
use App\Plugin\Riftbound\Game\Decision\Evaluation\HandQualityReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\OptionPertinence;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ServedPlaysState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind as Kind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Tests\Plugin\Riftbound\Service\Playbook\CharmFixtureDecks;
use PHPUnit\Framework\TestCase;

/**
 * **Charm sous deux decks : deux options pour une action** (task E3/5.2) — note du 2026-10-22 §6, point 4 ; Q26 :
 * « *deux « jouer Charm » qui servent deux étapes sont deux options* » ; cadrage F, « *le premier test de l'index du
 * deck lu par une politique* ».
 *
 * <a id="la-position"></a>
 * ## La position, identique sous les trois decks
 *
 * La même offre de Main Phase du siège 0 — jouer *Charm*, jouer *Pit Rookie*, jouer *Wildclaw Shaman*, un geste de
 * rune, passer — depuis la même main (*Charm*, *Pit Rookie*, *Wildclaw Shaman*, *Discipline*). Les termes de l'état
 * et ceux de l'arrivée de chaque action sont **déclarés** (`#declare`), les mêmes sous chaque deck : seul le deck
 * change — son index, ses Plays servis, ses valeurs.
 *
 * <a id="les-etages"></a>
 * ## La vue, construite en mémoire étage par étage
 *
 * {@see OptionGrouper} (2.12) sur l'index compilé en mémoire et la classification réelle, {@see ServedPlaysState} et
 * {@see HandQualityReader} (2.8), {@see OptionPertinence} (2.11), {@see DecisionSpaceBuilder} (2.14) et
 * {@see Dominance} (2.15) : les étages purs que `ChainViewFactory` (3.6) compose, sans partie. La factory n'est pas
 * appelée, pour deux raisons que la fiche nomme : elle lit le Playbook par `DeckPlaybookLoader` sous
 * `Resources/Decks/` (relevé de la 5.1), et elle range la pertinence sur `PertinenceScale::provisional()` **sans
 * bornes** — le `θ` déclaré n'y filtrerait rien (`bands_not_bounded`).
 *
 * <a id="declare"></a>
 * ## Ce qui est déclaré, et pourquoi
 *
 * Une copie jouée demande une session, des listes en base et un plateau où *Charm* a une cible : la fiche ne passe par
 * aucune partie. L'arrivée de chaque action est donc écrite ici, sur trois stocks en différence (moi moins lui) :
 * *Charm* déplace l'unité ennemie de 2 Might hors du champ 0 (`battlefield_might:0` de −2 à 0), une unité jouée entre
 * en base (`base_units` +1), toute carte jouée quitte la main (`hand` −1). Le vecteur de coût porte ses **six**
 * dimensions lues — celui de la 3.6 laisse `flexibility` à `null` (`ChainLineCosts#le-sens`), une dimension que la
 * dominance ne lit alors pas (2.15.1, `Dominance.php#regle`) ; lue ici, elle compte. `CHARM_DUMP=1` imprime les trois
 * vues résumées (la fiche les publie).
 */
final class CharmUnderTwoDecksTest extends TestCase
{
    use CharmFixtureDecks;

    private const CHARM = 'ogn-043-298';

    private const PIT_ROOKIE = 'ogn-136-298';

    private const WILDCLAW = 'ogn-147-298';

    private const DISCIPLINE = 'ogn-058-298';

    private const HAND = [self::CHARM, self::PIT_ROOKIE, self::WILDCLAW, self::DISCIPLINE];

    private const LOOKUP = [
        'charm-1' => self::CHARM, 'rookie-1' => self::PIT_ROOKIE, 'wildclaw-1' => self::WILDCLAW,
        'rune-1' => 'ogn-r01-298',
    ];

    /** Un des 34 Playbooks réels, dont la liste porte *Charm* — sans Play, l'index suivi n'a aucun usage. */
    private const REAL_SLUG = 'utrecht_rq_1_azir';

    private const DECKS = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Decks';

    private const REAL_PLAYS = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Plays';

    /** `#declare` — l'état courant. */
    private const STATE = ['battlefield_might:0' => -2, 'base_units' => 0, 'hand' => 0];

    /** `#declare` — l'arrivée de chaque action, la même sous chaque deck. */
    private const ARRIVAL = [
        'play:charm-1' => ['battlefield_might:0' => 0, 'base_units' => 0, 'hand' => -1],
        'play:rookie-1' => ['battlefield_might:0' => -2, 'base_units' => 1, 'hand' => -1],
        'play:wildclaw-1' => ['battlefield_might:0' => -2, 'base_units' => 1, 'hand' => -1],
        'pass' => self::STATE,
    ];

    /** `#declare` — le coût de chaque action, ses six dimensions lues ; `runes` = Energy + Power payées. */
    private const COST = [
        'play:charm-1' => ['runes' => 2, 'cards' => 1],
        'play:rookie-1' => ['runes' => 2, 'cards' => 1],
        'play:wildclaw-1' => ['runes' => 4, 'cards' => 1],
        'pass' => [],
    ];

    private const ATTACK_STEP = '["play_step",{"play":"charm-tempo-attack","step":"clear-the-way"}]';

    private const DEVELOP_STEP = '["play_step",{"play":"charm-tempo-attack","step":"develop"}]';

    private const CONTROL_STEP = '["play_step",{"play":"charm-protect-control","step":"peel-the-attacker"}]';

    private const PASS = '["pass",[]]';

    /**
     * **Le test de la fiche** : la même offre « jouer Charm », depuis la même main, est une option `play_step` vers
     * l'étape du Play d'attaque sous un deck et vers celle du Play de contrôle sous l'autre.
     */
    public function testTheSameCharmIsTwoOptionsUnderTwoDecks(): void
    {
        $attack = $this->grouped('charm_attack');
        $control = $this->grouped('charm_control');

        self::assertSame(self::ATTACK_STEP, self::optionOf($attack, 'play:charm-1')->group->id());
        self::assertSame(self::CONTROL_STEP, self::optionOf($control, 'play:charm-1')->group->id());
        self::assertSame(
            'play_step (play=charm-tempo-attack, step=clear-the-way)',
            $attack->options[0]->group->label(),
        );
        self::assertSame(
            'play_step (play=charm-protect-control, step=peel-the-attacker)',
            $control->options[0]->group->label(),
        );
        // sous l'attaque, Pit Rookie et Wildclaw servent la même étape `develop` : une option ; sous le contrôle,
        // aucun Play ne les retient, la classification les sépare (buff de soi, buff des deux côtés)
        self::assertSame(['play:rookie-1', 'play:wildclaw-1'], self::optionOf($attack, 'play:rookie-1')->actionIds);
        self::assertSame(
            ['mechanical_equivalence' => 0, 'play_step' => 2, 'classification' => 0, 'unclassified' => 0, 'pass' => 1],
            $attack->report->optionsByLevel,
        );
        self::assertSame(
            ['mechanical_equivalence' => 0, 'play_step' => 1, 'classification' => 2, 'unclassified' => 0, 'pass' => 1],
            $control->report->optionsByLevel,
        );
        foreach ([$attack, $control] as $result) {
            self::assertSame([GroupingReport::RUNE_GESTURES => 1], $result->report->excluded);
            self::assertSame([], $result->report->alsoServes);
        }
    }

    /** `card_status:charm` est `active` sous les deux decks, et sert deux étapes différentes ; la main est mesurée. */
    public function testCharmIsActiveUnderBothDecksAndTheHandQualityIsMeasured(): void
    {
        $status = 'card_status:' . self::CHARM;
        $attack = $this->handTerms('charm_attack');
        $control = $this->handTerms('charm_control');

        self::assertSame('active', $attack[$status]->value);
        self::assertSame('active', $control[$status]->value);
        self::assertSame(['clear-the-way'], self::stepsOf($this->charmIndex('charm_attack'), self::CHARM));
        self::assertSame(['peel-the-attacker'], self::stepsOf($this->charmIndex('charm_control'), self::CHARM));

        // attaque : Charm, Pit Rookie et Wildclaw actifs, Discipline sans usage — 3/4, le tiers haut
        self::assertSame('high', $attack['hand_quality']->value);
        self::assertSame('hand_quality_class', $attack['hand_quality']->scale);
        self::assertSame('dead', $attack['card_status:' . self::DISCIPLINE]->value);
        // contrôle : Charm et Discipline actifs, Pit Rookie et Wildclaw sans usage — 2/4, le tiers du milieu
        self::assertSame('medium', $control['hand_quality']->value);
        self::assertSame('active', $control['card_status:' . self::DISCIPLINE]->value);
        self::assertSame('dead', $control['card_status:' . self::PIT_ROOKIE]->value);
    }

    /**
     * **Sous un des 34 Playbooks réels**, la même offre tombe au niveau 3 : la classification de *Charm* (un
     * déplacement, une fois, côté adverse), et la main est l'aveu `no_play_served`.
     */
    public function testUnderARealPlaybookTheSameOfferFallsToTheClassification(): void
    {
        $playbook = self::realPlaybook();
        $plans = self::plans($playbook, self::realServable($playbook));
        self::assertTrue($plans->isEmpty());
        $result = $this->group(self::realIndex($playbook), $plans);

        self::assertSame(
            'classification (family=movement, cadence=one_shot, side=opponent)',
            self::optionOf($result, 'play:charm-1')->group->label(),
        );
        self::assertSame(0, $result->report->optionsByLevel['play_step']);
        self::assertTrue($result->report->indexRead);
        $hand = (new HandQualityReader())->read(self::HAND, $plans, self::realIndex($playbook), true);
        self::assertSame(PlanState::NO_PLAY_SERVED, $hand['hand_quality']->reason);
        self::assertSame(PlanState::NO_PLAY_SERVED, $hand['card_status:' . self::CHARM]->reason);
    }

    /**
     * **`θ` et les classes déclarés filtrent, puis la dominance retire** — sous l'attaque (`θ` = 5, `relevant`), le
     * Charm de tempo est très pertinent, `develop` pertinent, la passe marginale et sort : `|A|` = 3, `|D|` = 2 ; la
     * dominance, classes mesurées, garde le seul Charm (même coût, gain sur la classe haute). Sous le contrôle
     * (`θ` = 3, `marginal`), les deux unités dégradent la main (classe moyenne) et sortent : `|A|` = 4, `|D|` = 2 ; ni
     * Charm ni la passe ne domine (Charm gagne la classe haute, la passe ne coûte rien) : l'étage rétrécit sans
     * trancher.
     */
    public function testThetaFiltersAndTheDominanceNarrowsDifferentlyUnderEachDeck(): void
    {
        [$attackSpace, $attackVerdict] = $this->decided('charm_attack');
        self::assertSame(3, \count($attackSpace->all));
        self::assertSame(2, $attackSpace->flexibility());
        self::assertTrue($attackSpace->thetaApplied());
        self::assertSame([self::ATTACK_STEP, self::DEVELOP_STEP], self::ids($attackSpace->retained));
        self::assertSame([8, 5, 3], self::levels($attackSpace));
        self::assertSame(StageStatus::Decided, $attackVerdict->status);
        self::assertSame([self::ATTACK_STEP], $attackVerdict->remaining);
        self::assertNull($attackVerdict->reason);

        [$controlSpace, $controlVerdict] = $this->decided('charm_control');
        self::assertSame(4, \count($controlSpace->all));
        self::assertSame(2, $controlSpace->flexibility());
        self::assertSame([self::CONTROL_STEP, self::PASS], self::ids($controlSpace->retained));
        self::assertSame([8, 0, 0, 3], self::levels($controlSpace));
        self::assertSame(StageStatus::Narrowed, $controlVerdict->status);
        self::assertSame([self::CONTROL_STEP, self::PASS], $controlVerdict->remaining);
    }

    /** Sous le Playbook réel, `θ` est un aveu : `D(S) = A(S)`, la pertinence est inconnue, la dominance est pure. */
    public function testUnderARealPlaybookThetaIsAnAvowalAndTheDominanceIsPure(): void
    {
        $playbook = self::realPlaybook();
        $plans = self::plans($playbook, self::realServable($playbook));
        $result = $this->group(self::realIndex($playbook), $plans);
        [$space, $verdict] = self::compare($result, $playbook->values, PertinenceScale::provisional());

        self::assertFalse($space->thetaApplied());
        self::assertSame(DeckValues::NOT_DERIVED, $space->theta->reason());
        self::assertSame(4, \count($space->all));
        self::assertSame(4, $space->flexibility());
        foreach ($space->pertinence as $level) {
            self::assertSame(OptionPertinence::CLASSES_PREFIX . DeckValues::NOT_DERIVED, $level->reason);
        }
        // dominance pure : Pit Rookie domine Wildclaw (même gain, moins de runes) ; les trois autres se tiennent
        self::assertSame(StageStatus::Narrowed, $verdict->status);
        self::assertSame('pure_dominance:importance_classes_' . DeckValues::NOT_DERIVED, $verdict->reason);
        self::assertCount(3, $verdict->remaining);
        self::assertNotContains(self::optionOf($result, 'play:wildclaw-1')->group->id(), $verdict->remaining);
        $this->dump(self::REAL_SLUG, $result, $space, $verdict);
    }

    private function grouped(string $slug): GroupingResult
    {
        $plans = self::plans(self::charmPlaybook($slug), self::charmServable($slug));

        return $this->group($this->charmIndex($slug), $plans);
    }

    private function group(DeckIndex $index, ServedPlaysState $plans): GroupingResult
    {
        $classification = (new InteractionIndex(self::interactionIndexPath()))->classification();

        return (new OptionGrouper())->group(
            new MainPhaseView(0, self::offer()),
            new DeclaredCardLookup(self::LOOKUP),
            $index,
            $classification,
            $plans->servedPlays(),
        );
    }

    /** @return array<string, Term> */
    private function handTerms(string $slug): array
    {
        $plans = self::plans(self::charmPlaybook($slug), self::charmServable($slug));
        self::assertSame(1, \count($plans->servedPlays()));

        return (new HandQualityReader())->read(self::HAND, $plans, $this->charmIndex($slug), true);
    }

    /** @return array{DecisionSpace, StageVerdict} */
    private function decided(string $slug): array
    {
        $result = $this->grouped($slug);
        [$space, $verdict] = self::compare($result, self::charmDeckValues($slug), self::charmScale($slug));
        $this->dump($slug, $result, $space, $verdict);

        return [$space, $verdict];
    }

    /**
     * `#les-etages` — la pertinence de chaque option (son représentant, la première action), `D(S)` sous `θ`, puis
     * la dominance sur `D(S)`.
     *
     * @return array{DecisionSpace, StageVerdict}
     */
    private static function compare(GroupingResult $result, DeckValues $deck, PertinenceScale $scale): array
    {
        $state = self::terms(self::STATE);
        $classes = ImportanceClasses::fromTerm($deck->importanceClasses);
        $candidates = [];
        $levels = [];
        foreach ($result->options as $option) {
            $representative = $option->actionIds[0];
            $candidate = new OptionCandidate(
                $option,
                self::terms(self::ARRIVAL[$representative]),
                self::cost(self::COST[$representative]),
                [],
            );
            $candidates[$candidate->id()] = $candidate;
            $levels[$candidate->id()] = (new OptionPertinence())->level($candidate->arrival, $state, $classes, $scale);
        }
        $space = (new DecisionSpaceBuilder())->build(
            $result->options,
            $levels,
            Theta::fromTerm($deck->theta, $scale),
            $result->report->excluded,
        );
        $retained = array_map(
            static fn (Option $option): OptionCandidate => $candidates[$option->group->id()],
            $space->retained,
        );

        return [$space, (new Dominance())->narrow($retained, $state, $deck)];
    }

    /** @return list<OfferedAction> */
    private static function offer(): array
    {
        $action = static fn (string $id, Kind $kind, ?string $instance): OfferedAction => new OfferedAction(
            $id,
            $kind,
            'fixture',
            [],
            $instance,
            null,
        );

        return [
            $action('play:charm-1', Kind::Play, 'charm-1'),
            $action('play:rookie-1', Kind::Play, 'rookie-1'),
            $action('play:wildclaw-1', Kind::Play, 'wildclaw-1'),
            $action('add:exhaust:rune-1', Kind::Add, 'rune-1'),
            $action('pass', Kind::Pass, null),
        ];
    }

    /** @param list<\App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play> $servable */
    private static function plans(DeckPlaybook $playbook, array $servable): ServedPlaysState
    {
        $seat = static fn (): SeatPublicFacts => new SeatPublicFacts(
            4,
            30,
            8,
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            null,
            0,
            [],
            [],
            [],
        );
        $facts = new PublicFacts([0 => $seat(), 1 => $seat()], [], [], new PublicTurn(3, 0, 'main'), []);

        return new ServedPlaysState($playbook, $servable, $facts, 0, []);
    }

    private static function realPlaybook(): DeckPlaybook
    {
        $playbook = (new DeckPlaybookLoader(self::DECKS))->load(self::REAL_SLUG);
        self::assertNotNull($playbook);
        self::assertSame([], $playbook->plays);

        return $playbook;
    }

    /** @return list<\App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play> */
    private static function realServable(DeckPlaybook $playbook): array
    {
        return (new PlayStore(self::REAL_PLAYS, new PlayReader()))->servableFor($playbook)->plays;
    }

    /** L'index suivi du deck réel, relu frais (`deck-index-check` le tient identique à sa recompilation). */
    private static function realIndex(DeckPlaybook $playbook): DeckIndex
    {
        $classification = (new InteractionIndex(self::interactionIndexPath()))->classificationVersion();
        self::assertNotNull($classification);
        self::assertNotNull($playbook->version);
        $index = (new DeckIndexReader())->readFresh(
            self::DECKS . '/' . self::REAL_SLUG . '.index.json',
            $playbook->version,
            $classification,
        );
        self::assertSame([], $index->usagesOf(self::CHARM));

        return $index;
    }

    private static function optionOf(GroupingResult $result, string $actionId): Option
    {
        foreach ($result->options as $option) {
            if (\in_array($actionId, $option->actionIds, true)) {
                return $option;
            }
        }
        self::fail(sprintf('No option carries %s.', $actionId));
    }

    /** @return list<string> */
    private static function stepsOf(DeckIndex $index, string $card): array
    {
        return array_map(static fn ($usage): string => $usage->step, $index->usagesOf($card));
    }

    /**
     * @param array<string, int> $values
     *
     * @return array<string, Term>
     */
    private static function terms(array $values): array
    {
        $terms = [];
        foreach ($values as $key => $value) {
            $terms[$key] = Term::measured($key, $value, 'difference');
        }

        return $terms;
    }

    /** @param array<string, int> $overrides */
    private static function cost(array $overrides): LineCostVector
    {
        return LineCostVector::fromArray($overrides + [
            'runes' => 0,
            'cards' => 0,
            'tempo' => 0,
            'flexibility' => 0,
            'commitment' => 0,
            'lost_development' => 0,
        ]);
    }

    /**
     * @param list<Option> $options
     *
     * @return list<string>
     */
    private static function ids(array $options): array
    {
        return array_map(static fn (Option $option): string => $option->group->id(), $options);
    }

    /** @return list<int|float|string|bool|null> les niveaux de pertinence, dans l'ordre de `A(S)` */
    private static function levels(DecisionSpace $space): array
    {
        return array_map(static fn (Option $option) => $space->pertinence[$option->group->id()]->value, $space->all);
    }

    private function dump(string $slug, GroupingResult $result, DecisionSpace $space, StageVerdict $verdict): void
    {
        if (false === getenv('CHARM_DUMP')) {
            return;
        }
        fwrite(\STDERR, sprintf("== %s : |A| = %d, |D| = %d\n", $slug, \count($space->all), $space->flexibility()));
        foreach ($space->all as $option) {
            $level = $space->pertinence[$option->group->id()];
            fwrite(\STDERR, sprintf(
                "  %s <- %s : pertinence %s%s\n",
                $option->group->label(),
                implode(' | ', $option->actionIds),
                json_encode($level->value ?? $level->reason),
                \in_array($option, $space->retained, true) ? ' (D)' : '',
            ));
        }
        fwrite(\STDERR, '  dominance ' . json_encode($verdict->toArray()) . "\n");
        fwrite(\STDERR, '  report ' . json_encode($result->report->toArray()) . "\n");
    }
}
