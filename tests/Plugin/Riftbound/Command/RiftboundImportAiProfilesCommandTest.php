<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\AI\Entity\AiProfile;
use App\Core\AI\Entity\HeuristicWeight;
use App\Core\AI\Repository\AiProfileRepository;
use App\Core\AI\Repository\HeuristicWeightRepository;
use App\Core\AI\WeightProvenance;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\DesignedProfiles;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`ai_profiles` et `heuristic_weights` ont enfin un écrivain** — et il se comporte comme
 * `{jeu}:rules:import`, pas comme une saisie à la main.
 *
 * <a id="ce-qu-il-garde"></a>
 * Trois affirmations, et la troisième est celle qui compte le plus pour ce dépôt :
 *
 * - l'import est **idempotent** — deux passages laissent le même nombre de lignes, comme les trois
 *   autres imports de `make db` ;
 * - il **retire** ce que sa source ne déclare plus, parce qu'un poids qui survivrait à sa
 *   déclaration se lirait comme un poids courant (le défaut que `riftbound:playbook:derive` a payé
 *   une fois) ;
 * - **AUCUN poids de ce dépôt n'est mesuré**, et c'est un chiffre plutôt qu'une phrase
 *   ({@see WeightProvenance} `#pourquoi-une-colonne`). Le jour où l'optimiseur génétique en écrira
 *   un, ce test rougira — et ce sera la bonne nouvelle.
 */
final class RiftboundImportAiProfilesCommandTest extends KernelTestCase
{
    public function test_the_import_writes_every_declared_profile(): void
    {
        $this->import();

        $game = $this->game();
        $profiles = $this->profiles()->forGame($game);

        self::assertCount(count(DesignedProfiles::all()), $profiles);

        $names = array_map(static fn (AiProfile $p): ?string => $p->getName(), $profiles);
        foreach (DesignedProfiles::all() as $declared) {
            self::assertContains($declared['name'], $names);
        }
    }

    /** Deux passages, le même compte — le contrat des trois autres imports de `make db`. */
    public function test_running_it_twice_changes_nothing(): void
    {
        $this->import();
        $before = $this->countWeights();

        $this->import();

        self::assertSame($before, $this->countWeights());
    }

    /**
     * **Un poids qui n'est plus déclaré s'en va.** L'idempotence en insertion ne suffit pas : un
     * orphelin se lirait comme un poids courant, et `RiftboundSeatWeights` ne saurait pas faire la
     * différence.
     */
    public function test_a_weight_the_source_no_longer_declares_is_removed(): void
    {
        $this->import();

        $entityManager = $this->entityManager();
        $uniform = $this->profiles()->findNamed($this->game(), SeatWeights::UNIFORM);
        self::assertInstanceOf(AiProfile::class, $uniform);

        $intruder = (new HeuristicWeight())
            ->setGame($this->game())
            ->setFeature('a_reading_no_rule_founds')
            ->setWeight(42.0)
            ->setProvenance(WeightProvenance::Design)
        ;
        $uniform->addWeight($intruder);
        $entityManager->persist($intruder);
        $entityManager->flush();

        $this->import();

        $features = [];
        foreach ($this->reload($uniform)->getWeights() as $weight) {
            $features[] = $weight->getFeature();
        }

        self::assertNotContains('a_reading_no_rule_founds', $features);
        self::assertCount(count(ActionFeature::cases()), $features);
    }

    /**
     * **`uniform` pondère les six lectures à 1, et sa provenance dit `neutral`** — pas « non
     * mesuré » au sens d'un manque : il n'y a rien à mesurer, puisqu'il n'y a aucune opinion.
     */
    public function test_the_uniform_profile_is_neutral_and_complete(): void
    {
        $this->import();

        $uniform = $this->profiles()->findNamed($this->game(), SeatWeights::UNIFORM);
        self::assertInstanceOf(AiProfile::class, $uniform);

        self::assertCount(count(ActionFeature::cases()), $uniform->getWeights());
        foreach ($uniform->getWeights() as $weight) {
            self::assertSame(1.0, $weight->getWeight());
            self::assertSame(WeightProvenance::Neutral, $weight->getProvenance());
        }
    }

    /**
     * **Les quatre profils de `.agent/ai.md` ne pondèrent que DEUX lectures**, parce que ce tableau
     * ne publie que deux nombres par profil — `preferred_phase` n'en est pas un
     * ({@see DesignedProfiles} `#deux-nombres-seulement`).
     *
     * Les quatre autres lectures sont **absentes**, et l'absence est la réponse : le Core n'invente
     * aucun poids par défaut, donc elles ne contribuent pas plutôt que de contribuer d'une valeur
     * que personne n'a écrite.
     */
    public function test_a_design_profile_weighs_only_what_the_document_publishes(): void
    {
        $this->import();

        $aggressive = $this->profiles()->findNamed($this->game(), 'aggressive');
        self::assertInstanceOf(AiProfile::class, $aggressive);

        $weights = [];
        foreach ($aggressive->getWeights() as $weight) {
            $weights[(string) $weight->getFeature()] = $weight->getWeight();
            self::assertSame(WeightProvenance::Design, $weight->getProvenance());
        }

        self::assertSame(
            [ActionFeature::ContestedBattlefield->value, ActionFeature::InCombat->value],
            $this->sorted(array_keys($weights)),
        );
        self::assertSame(0.3, $weights[ActionFeature::InCombat->value], 'attack_threshold');
        self::assertSame(0.8, $weights[ActionFeature::ContestedBattlefield->value], 'risk_tolerance');

        self::assertStringContainsString('CONCEPTION', (string) $aggressive->getDescription());
        self::assertStringContainsString('JAMAIS confronté', (string) $aggressive->getDescription());
    }

    /**
     * <a id="zero-mesure"></a>
     * **L'IMPORT n'écrit jamais un poids `measured`** — donc une valeur DÉRIVÉE d'un fichier de code
     * ne peut pas se faire passer pour une mesure.
     *
     * <a id="ce-quil-garde-depuis-la-36"></a>
     * **Ce test disait autre chose jusqu'au 2026-08-26, et la phrase a cessé d'être vraie ce
     * jour-là.** Il affirmait « *aucun poids de ce dépôt n'est mesuré* » et datait ce qui le ferait
     * bouger : « *l'optimiseur génétique de la phase 5* ». Cet optimiseur existe
     * ({@see \App\Core\Optimizer\Service\WeightUpdater}), donc ce que le zéro décrivait — une
     * colonne sans producteur — n'est plus le sujet.
     *
     * Ce qu'il garde depuis est plus durable et vaut autant : `riftbound:ai:profiles:import`
     * reconstruit cinq profils depuis `DesignedProfiles`, un fichier de code, et **aucun** de ses
     * poids ne peut porter l'étiquette qui certifie un taux de victoire. Un `measured` ne s'obtient
     * que par un run, avec sa graine, ses réglages et sa paire de decks
     * ({@see \App\Core\Optimizer\Entity\OptimizerRun} `#pourquoi-elle-existe`).
     *
     * **Le compte de la BASE, lui, n'est plus affirmé ici** : il dépend désormais des runs qu'on y a
     * gardés, ce qui est une propriété de l'installation et non du dépôt. L'assertion porte donc sur
     * les profils que l'import déclare, et sur eux seuls.
     */
    public function test_the_import_can_never_forge_a_measured_weight(): void
    {
        $this->import();

        foreach (DesignedProfiles::all() as $declared) {
            $profile = $this->profiles()->findNamed($this->game(), $declared['name']);
            self::assertInstanceOf(AiProfile::class, $profile);

            foreach ($profile->getWeights() as $weight) {
                self::assertNotSame(
                    WeightProvenance::Measured,
                    $weight->getProvenance(),
                    'un poids mesuré ne s’obtient que par un run, jamais par un import',
                );
            }
        }
    }

    private function import(): void
    {
        $kernel = self::bootKernel();

        $tester = new CommandTester(
            (new Application($kernel))->find('riftbound:ai:profiles:import'),
        );
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
    }

    private function countWeights(): int
    {
        return $this->weights()->countByProvenance($this->game(), WeightProvenance::Design)
            + $this->weights()->countByProvenance($this->game(), WeightProvenance::Neutral)
            + $this->weights()->countByProvenance($this->game(), WeightProvenance::Measured);
    }

    private function reload(AiProfile $profile): AiProfile
    {
        $this->entityManager()->clear();
        $found = $this->profiles()->findNamed($this->game(), (string) $profile->getName());
        self::assertInstanceOf(AiProfile::class, $found);

        return $found;
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private function sorted(array $names): array
    {
        sort($names);

        return $names;
    }

    private function game(): Game
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']);
        if (!$game instanceof Game) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }

        return $game;
    }

    private function profiles(): AiProfileRepository
    {
        $repository = self::getContainer()->get(AiProfileRepository::class);
        \assert($repository instanceof AiProfileRepository);

        return $repository;
    }

    private function weights(): HeuristicWeightRepository
    {
        $repository = self::getContainer()->get(HeuristicWeightRepository::class);
        \assert($repository instanceof HeuristicWeightRepository);

        return $repository;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
