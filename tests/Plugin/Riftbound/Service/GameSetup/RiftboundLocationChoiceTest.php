<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Decision\Location\FirstLocationPolicy;
use App\Plugin\Riftbound\Game\Decision\Location\LocationView;
use App\Plugin\Riftbound\Game\Decision\Location\OfferedLocation;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundLocationChoice;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

/**
 * **449.1 — ce qu'une DESTINATION demande, et à quoi on répond** (task-73 T1).
 *
 * Le quatrième énumérateur du genre `choice`, et ce fichier vérifie ce qui le **sépare** des trois
 * autres : ce qu'on désigne (une case, pas une carte), le préfixe qui le dit, et le fait qu'il ne
 * masque rien.
 *
 * Le plateau est monté à la main, comme celui de `RiftboundPredictChoiceTest` : `RiftboundHandView`
 * reçoit un `EntityManager` stub qui ne rend aucune carte, donc les noms de lieux retombent sur le
 * `cardId` — ce qui suffit à ce que ce test mesure (la FORME et le NOMBRE des cases, jamais leur
 * nom réel).
 */
final class RiftboundLocationChoiceTest extends TestCase
{
    /**
     * **449.1 / 446.1 — les cases offertes sont celles du Board moins l'origine**, et
     * l'identifiant les nomme en vocabulaire de `PlayLocation`.
     */
    public function test_the_question_offers_every_location_but_the_origin(): void
    {
        $board = $this->boardWithAUnitAt(0);
        $board->suspendResolution($this->naming(0));

        $outstanding = $this->choice()->outstanding($board, $this->moveEffect(), 'p0:source', [0 => 'p0:unit']);

        self::assertNotNull($outstanding);
        self::assertSame(
            ['location:0:base', 'location:0:battlefield:1'],
            array_map(static fn (array $a): string => $a['id'], $outstanding['actions']),
            'rule 446.1 : la Base et l\'AUTRE Battlefield',
        );
        self::assertSame('449.1', $outstanding['actions'][0]['rule']);
    }

    /**
     * **⚖️ n°2 — le `detail` porte des LOCATIONS et non des candidates**, et la Base y a ses deux
     * `null` ensemble : aucune carte ne la nomme (141.1).
     */
    public function test_the_detail_names_cases_and_the_base_has_no_index_nor_name(): void
    {
        $board = $this->boardWithAUnitAt(0);
        $board->suspendResolution($this->naming(0));

        $choice = $this->choice();
        $outstanding = $choice->outstanding($board, $this->moveEffect(), 'p0:source', [0 => 'p0:unit']);
        $locations = $choice->locationsOf($outstanding['actions'] ?? []);

        self::assertSame('base', $locations[0]['id']);
        self::assertNull($locations[0]['index'], 'rule 141.1 : aucune carte ne nomme la Base');
        self::assertNull($locations[0]['name'], 'rule 141.1 : les deux `null` tombent ensemble');
        self::assertSame('battlefield:1', $locations[1]['id']);
        self::assertSame(1, $locations[1]['index'], 'l\'index est SERVI, jamais compté par l\'écran');

        // Aucune clef `instanceId` ni `cardId` nulle part : on ne désigne pas un objet, on nomme
        // une case (`OfferedLocation`). Le contrôle porte sur les clefs SERVIES et non sur le type
        // déclaré — c'est ce qui rougirait le jour où une clef de plus s'y glisserait.
        self::assertSame(
            [['id', 'index', 'name'], ['id', 'index', 'name']],
            array_map(static fn (array $l): array => array_keys($l), $locations),
        );
    }

    /**
     * **Les trois arrêts de résolution ne répondent JAMAIS ensemble** — le discriminant vit sur
     * l'ARRÊT et pas dans un énumérateur (`SuspensionStage` `#jamais-les-deux`).
     */
    public function test_it_stays_silent_on_the_two_other_resolution_stops(): void
    {
        $board = $this->boardWithAUnitAt(0);
        $effect = $this->moveEffect();

        foreach ([SuspensionStage::Resolution, SuspensionStage::Predict] as $stage) {
            $board->clearSuspendedResolution();
            $board->suspendResolution(new SuspendedResolution('p0:source', 0, 0, 1, $stage));

            self::assertNull(
                $this->choice()->outstanding($board, $effect, 'p0:source', [0 => 'p0:unit']),
                sprintf('rule 449.1 : « %s » ne demande pas une case', $stage->value),
            );
        }
    }

    /**
     * **Une réponse répondue ne se repose pas** — la stance des trois autres énumérateurs.
     */
    public function test_an_answered_stop_offers_nothing(): void
    {
        $board = $this->boardWithAUnitAt(0);
        $board->suspendResolution($this->naming(0)->answered());

        self::assertNull($this->choice()->outstanding($board, $this->moveEffect(), 'p0:source', [0 => 'p0:unit']));
    }

    /**
     * **446.1 — une unité qui a quitté le Board n'offre aucune case**, ce que la 359.3.e.5 laisse
     * tomber plutôt que de refuser.
     */
    public function test_a_target_that_left_the_board_offers_nothing(): void
    {
        $board = $this->boardWithAUnitAt(0);
        $board->suspendResolution($this->naming(0));

        self::assertNull(
            $this->choice()->outstanding($board, $this->moveEffect(), 'p0:source', [0 => 'p0:disparue']),
            'rule 359.3.e.5',
        );
    }

    /**
     * **L'appartenance à l'offre est vérifiée par l'énumérateur**, avec un code fermé : un
     * identifiant bien formé n'est pas un identifiant offert (`#un-seul-lecteur`).
     */
    public function test_a_well_formed_identifier_outside_the_offer_is_refused_by_its_code(): void
    {
        $board = $this->boardWithAUnitAt(0);
        $board->suspendResolution($this->naming(0));

        $choice = $this->choice();
        $actions = $choice->outstanding($board, $this->moveEffect(), 'p0:source', [0 => 'p0:unit'])['actions'] ?? [];

        self::assertSame('base', $choice->locationFor('location:0:base', $actions)->id());

        try {
            // `battlefield:0` est l'ORIGINE : la case existe, l'offre ne la porte pas.
            $choice->locationFor('location:0:battlefield:0', $actions);
            self::fail('rule 446.1 : l\'origine n\'est pas une destination');
        } catch (\App\Core\Session\Exception\SessionActionRefusedException $e) {
            self::assertSame(RefusalCode::ActionNotOffered->value, $e->refusalCode);
        }
    }

    /**
     * **`first_location` prend la première case, la Base en tête** — l'onzième aveu du dossier, et
     * celui dont le coût est le plus visible (`FirstLocationPolicy` `#pire-cas`).
     */
    public function test_the_cpu_policy_takes_the_first_case_offered(): void
    {
        $policy = new FirstLocationPolicy();

        self::assertSame('first_location', $policy->name());
        self::assertSame('location:0:base', $policy->choose(new LocationView(0, 0, [
            new OfferedLocation('location:0:base', 0),
            new OfferedLocation('location:0:battlefield:1', 0),
        ])), 'rule 449.1');
    }

    /** **Une vue sans candidate n'existe pas** : l'arrêt ne s'ouvre que sur une liste non vide. */
    public function test_a_view_refuses_to_exist_without_a_case(): void
    {
        $this->expectException(\LogicException::class);

        new LocationView(0, 0, []);
    }

    /** L'arrêt qu'une résolution pose quand elle atteint un `move` sans destination écrite. */
    private function naming(int $stepIndex): SuspendedResolution
    {
        return new SuspendedResolution('p0:source', 0, $stepIndex, 1, SuspensionStage::Location);
    }

    /** Un effet à un seul pas : « *Move a friendly unit* » (449.1, `toZone` absent). */
    private function moveEffect(): CompiledEffect
    {
        return new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Move,
                requirement: new TargetRequirement(['unit']),
                choosesLocation: true,
            ),
        ]);
    }

    private function boardWithAUnitAt(int $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-location', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->battlefieldAt($battlefield)->units->add(
            new CardInstance('p0:unit', 'a-unit', 0, 0, ZoneId::Battlefield),
        );

        return $board;
    }

    private function choice(): RiftboundLocationChoice
    {
        $printed = new DeclaredCharacteristics();
        $move = new StandardMove(
            new Cleanup(new LayersResolver($printed), new Kill(new ZoneTransfer())),
            new KeywordsResolver($printed),
            new PermissionRestrictions($printed),
            new PermissionGrants($printed),
        );

        return new RiftboundLocationChoice($this->executorWith($move), $this->hands());
    }

    private function executorWith(StandardMove $move): \App\Plugin\Riftbound\Game\Effect\EffectExecutor
    {
        // L'exécuteur n'est interrogé QUE par `destinationsForStep()` ici, qui ne touche ni aux
        // Game Actions ni aux couches : tous ses autres collaborateurs sont donc laissés à un
        // double, ce qui garde ce test sans conteneur.
        $reflection = new \ReflectionClass(\App\Plugin\Riftbound\Game\Effect\EffectExecutor::class);
        $executor = $reflection->newInstanceWithoutConstructor();

        $property = $reflection->getProperty('standardMove');
        $property->setValue($executor, $move);

        return $executor;
    }

    private function hands(): RiftboundHandView
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn([]);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return new RiftboundHandView($entityManager);
    }
}
