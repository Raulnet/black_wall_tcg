<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Decision\Choice\BestScoreChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Choice\FirstCardInHandPolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\BestScoreMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\BestScoreReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Target\BestScoreTargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatWeights;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Un `behaviour` devient un profil qui note** — la moitié « lecture » de la tranche 2, éprouvée
 * contre la base plutôt que contre une constante.
 *
 * <a id="une-seule-liste"></a>
 * Ce que ce fichier tient et qu'aucun test unitaire ne peut dire : **la liste que le client peut
 * demander et la liste que le résolveur sait résoudre sont la MÊME**, parce que les deux viennent de
 * `heuristic_weights`. Deux listes à tenir d'accord auraient fini par diverger — c'est le motif qui
 * a fait retirer `legalActions` de la projection (`#jamais-deux-listes`), appliqué ici à des profils.
 */
final class RiftboundSeatWeightsTest extends KernelTestCase
{
    public function test_the_uniform_profile_weighs_every_reading_at_one(): void
    {
        $weights = $this->weights()->named(SeatWeights::UNIFORM);

        self::assertInstanceOf(SeatWeights::class, $weights);
        self::assertSame(ActionFeature::uniform(), $weights->weights);
        self::assertSame('best_score:uniform', $weights->decidedBy());
    }

    /**
     * <a id="l-ordre-est-celui-du-vocabulaire"></a>
     * **L'ORDRE des poids vient d'`ActionFeature` et jamais de Postgres**
     * ({@see RiftboundSeatWeights} `#l-ordre-vient-du-vocabulaire`).
     *
     * ## Ce que ce test répare, et pourquoi il n'est pas redondant avec celui du dessus
     *
     * L'assertion ci-dessus compare `ActionFeature::uniform()` par `assertSame()`, donc les clefs
     * **et leur ordre** — et cet ordre venait des lignes que `heuristic_weights` rendait. Or cette
     * table porte **une ligne par lecture** et **aucune colonne de rang** (`.agent/database.md`) :
     * son ordre ne veut rien dire, et une requête sans `ORDER BY` rend celui que le moteur de base a
     * sous la main. Le test du dessus était donc **intermittent** — vert en isolation sur une base
     * fraîche, rouge après un passage complet de la suite, ce que le commit `ce30db9` avait mesuré
     * et laissé ouvert.
     *
     * Ce test-ci nomme la propriété au lieu de la subir : ce n'est pas « les mêmes clefs » mais
     * « **dans l'ordre du vocabulaire du plugin** ». Il rougirait si le tri disparaissait, là où
     * l'autre ne rougirait qu'un jour sur deux.
     *
     * **Le tri ne pouvait PAS vivre dans le repository du Core** : `feature` y est un identifiant
     * opaque du plugin, donc un `ORDER BY feature` n'y produirait qu'un ordre **alphabétique** —
     * stable, et différent de celui qu'`ActionFeature::uniform()` publie. Seul le plugin connaît son
     * vocabulaire, donc c'est lui qui le range.
     */
    public function test_the_weights_are_ordered_by_the_plugin_vocabulary(): void
    {
        $weights = $this->weights()->named(SeatWeights::UNIFORM);

        self::assertInstanceOf(SeatWeights::class, $weights);
        self::assertSame(
            array_map(static fn (ActionFeature $f): string => $f->value, ActionFeature::cases()),
            array_keys($weights->weights),
            'l’ordre est celui du vocabulaire, jamais celui des lignes rendues par la base',
        );
    }

    /**
     * **Un profil de conception ne pondère que deux lectures**, et les quatre autres sont
     * **absentes** — le Core n'invente aucun poids par défaut, donc elles ne contribuent pas plutôt
     * que de contribuer d'une valeur que personne n'a écrite.
     */
    public function test_a_design_profile_arrives_with_only_what_the_document_publishes(): void
    {
        $weights = $this->weights()->named('defensive');

        self::assertInstanceOf(SeatWeights::class, $weights);
        self::assertCount(2, $weights->weights);
        self::assertSame(0.7, $weights->weights[ActionFeature::InCombat->value]);
        self::assertSame(0.2, $weights->weights[ActionFeature::ContestedBattlefield->value]);
        self::assertArrayNotHasKey(ActionFeature::Might->value, $weights->weights);
    }

    /**
     * **Un profil inconnu rend `null` et jamais un vecteur vide**
     * ({@see RiftboundSeatWeights} `#absent-n-est-pas-vide`) : un vecteur vide noterait tout à zéro,
     * donc l'ordre de l'offre trancherait tout — ce serait `first_*` sous un autre nom, écrit dans
     * `decided_by`, et une mesure ne pourrait plus le distinguer.
     */
    public function test_an_unknown_profile_is_null(): void
    {
        self::assertNull($this->weights()->named('a_profile_nobody_declared'));
    }

    /**
     * **Le résolveur remplace les QUATRE genres notés et rien d'autre.** C'est ce qui rend une
     * mesure lisible : le mulligan, le paiement et la passe du Showdown restent ceux de `deck_plan`,
     * donc l'écart mesuré est imputable au score et pas à une main d'ouverture différente.
     *
     * **Le quatrième est la fenêtre de Reactions** (338.1, task-74) : elle a rejoint les trois
     * autres le jour où elle a eu une **vue**, donc quelque chose à noter
     * ({@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView} `#pourquoi-une-vue`).
     * Ce test est ce qui empêche un cinquième d'y entrer sans qu'on le décide.
     */
    public function test_a_scored_behaviour_swaps_exactly_the_four_scored_genres(): void
    {
        $profile = $this->resolver()->resolve(
            RiftboundSeatPolicyResolver::SCORED . SeatWeights::UNIFORM,
            null,
            0,
            true,
        );

        self::assertInstanceOf(BestScoreMainPhasePolicy::class, $profile->mainPhase);
        self::assertInstanceOf(BestScoreTargetPolicy::class, $profile->target);
        self::assertInstanceOf(BestScoreChoicePolicy::class, $profile->choice);
        self::assertInstanceOf(BestScoreReactionPolicy::class, $profile->reaction);

        // Les autres genres sont ceux du défaut, à l'identique — la passe du Showdown reste un aveu
        // (347.2), et c'est le jumeau nommé hors périmètre par la task-74.
        self::assertSame('most_runes_ready', $profile->payment->name());
        self::assertSame('pass_focus_always', $profile->showdown->name());
    }

    /**
     * **Le défaut de Main Phase A CHANGÉ, et il a changé sur un chiffre** — ⚖️ n°3 de la task-69,
     * `docs/tasks/task-69-un-siege-cpu-qui-active.md#mesures`. Ce test est ce qui le rend vrai
     * plutôt que promis, et il dit toujours la même chose qu'avant : le défaut est celui que la
     * dernière mesure a retenu, pas celui qu'on préférerait.
     *
     * **Le ⚖️ n°1 de la task-31 n'est pas défait pour autant** : le défaut n'est toujours pas un
     * profil qui NOTE (`best_score:*` perd, et n'a pas été remesuré ici). Ce qui a bougé est
     * l'ordre d'un aveu, pas la nature de ce qui décide.
     */
    public function test_the_default_profile_keeps_its_three_admissions(): void
    {
        $profile = $this->resolver()->resolve(RiftboundSeatPolicyResolver::DEFAULT, null, 0, true);

        self::assertInstanceOf(OrderedMainPhasePolicy::class, $profile->mainPhase);
        self::assertSame(OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE, $profile->mainPhase->name());
        self::assertInstanceOf(FirstLegalTargetPolicy::class, $profile->target);
        self::assertInstanceOf(FirstCardInHandPolicy::class, $profile->choice);
    }

    /**
     * **Ce que le client peut demander est exactement ce que la base porte** (`#une-seule-liste`).
     * `GameSessionController::assertBehavioursExist()` compare le `behaviour` reçu à cette liste et
     * refuse en `422` à la CRÉATION — « pendant que le client est encore devant son formulaire ».
     */
    public function test_every_offered_behaviour_resolves_and_no_other_does(): void
    {
        $offered = [];
        foreach ($this->sessionSetup()->seatBehaviours() as $behaviour) {
            $offered[] = $behaviour->id;
        }

        self::assertContains(RiftboundSeatPolicyResolver::SCORED . SeatWeights::UNIFORM, $offered);
        self::assertContains(RiftboundSeatPolicyResolver::SCORED . 'aggressive', $offered);

        foreach ($offered as $id) {
            if (!str_starts_with($id, RiftboundSeatPolicyResolver::SCORED)) {
                continue;
            }

            $name = substr($id, strlen(RiftboundSeatPolicyResolver::SCORED));
            self::assertInstanceOf(
                SeatWeights::class,
                $this->weights()->named($name),
                $id . ' est offert et ne se résout pas',
            );
        }

        self::assertNotContains(
            RiftboundSeatPolicyResolver::SCORED . 'a_profile_nobody_declared',
            $offered,
        );
    }

    protected function setUp(): void
    {
        self::bootKernel();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        if (!$entityManager->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']) instanceof Game) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }
    }

    private function weights(): RiftboundSeatWeights
    {
        $weights = self::getContainer()->get(RiftboundSeatWeights::class);
        \assert($weights instanceof RiftboundSeatWeights);

        return $weights;
    }

    private function resolver(): RiftboundSeatPolicyResolver
    {
        $resolver = self::getContainer()->get(RiftboundSeatPolicyResolver::class);
        \assert($resolver instanceof RiftboundSeatPolicyResolver);

        return $resolver;
    }

    private function sessionSetup(): RiftboundSessionSetup
    {
        $setup = self::getContainer()->get(RiftboundSessionSetup::class);
        \assert($setup instanceof RiftboundSessionSetup);

        return $setup;
    }
}
