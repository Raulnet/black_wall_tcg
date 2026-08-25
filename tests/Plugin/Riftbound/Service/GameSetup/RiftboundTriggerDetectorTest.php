<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

/**
 * **Ce qui part, ce qui ne part pas, et dans quel ordre** (§50, 383.3).
 *
 * <a id="pourquoi-invente"></a>
 * Les artefacts sont écrits à la main dans un répertoire temporaire, comme dans
 * `RiftboundEffectCompilerTest` et pour la même raison : chaque forme de sujet doit avoir un cas,
 * y compris celles qu'aucune carte d'aujourd'hui ne produit. Le corpus réel est éprouvé ailleurs —
 * `GameSessionTriggerTest` joue `Cloud Drake`, `Grove of the God-Willow` et
 * `Lady of Luminosity - Starter` sur le chemin HTTP, avec leurs vrais artefacts.
 *
 * <a id="anti-defaut"></a>
 * **Le test qui compte est `test_a_self_trigger_does_not_fire_when_another_card_is_played`.** C'est
 * le défaut que toute la tranche 2 existe pour empêcher : avant que le CardAst porte le sujet d'un
 * déclenchement, « *when you play **me*** » et « *when you play a card* » étaient le même nœud, et
 * un moteur qui les croyait faisait piocher `Cloud Drake` à chaque carte jouée par son contrôleur.
 */
final class RiftboundTriggerDetectorTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-trigger-detector-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** 383.4.a — « when you play me » part quand c'est bien **elle** qui a été jouée. */
    public function test_a_self_trigger_fires_when_its_own_source_is_the_event_object(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered);
        self::assertSame('p0:drake', $triggered[0]['instanceId']);
        self::assertSame(0, $triggered[0]['abilityIndex']);
        self::assertCount(1, $board->chain()->items(), 'rule 383.3 : un Pending de plein droit');
        self::assertSame(ChainItemKind::Ability, $board->chain()->items()[0]->kind);
        self::assertSame(0, $board->chain()->items()[0]->sourceAbilityIndex);
    }

    /**
     * **Le test anti-défaut** — voir `#anti-defaut`.
     */
    public function test_a_self_trigger_does_not_fire_when_another_card_is_played(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:autre-chose'));

        self::assertSame([], $this->detector()->detect($board));
        self::assertTrue($board->chainIsEmpty());
    }

    /**
     * 359.3.f.1 — « here » désigne **ce** battlefield, et le Hold en émet un par battlefield tenu.
     *
     * Le défaut historique : `Grove of the God-Willow` partait deux fois, une par battlefield tenu.
     */
    public function test_a_here_trigger_fires_once_for_its_own_battlefield(): void
    {
        $this->artifact('grove', $this->trigger('held', $this->subject('any', 'here')));

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield($this->instance('bf:grove', 'grove', ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield($this->instance('bf:autre', 'grove', ZoneId::Battlefield), controllerIndex: 0),
        ]);
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:grove'));
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:autre'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(2, $triggered, 'deux battlefields, deux capacités, chacune sur la sienne');
        self::assertSame(['bf:grove', 'bf:autre'], array_column($triggered, 'instanceId'));

        // Et le contre-épreuve : un seul Hold ne fait partir que la capacité de CE battlefield.
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:grove'));
        $again = $this->detector()->detect($board);
        self::assertSame(['bf:grove'], array_column($again, 'instanceId'));
    }

    /** 383 — `reference.role: controller` : le fait doit être arrivé au contrôleur de la capacité. */
    public function test_a_controller_trigger_ignores_what_happened_to_the_opponent(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('any', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:autre'));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * **383.3.d.1 — l'ordre entre joueurs part du joueur du tour**, et il est dérivé de l'ordre du
     * tour plutôt que stocké.
     *
     * Le siège 1 est le joueur du tour ici : sa capacité entre sur la Chain avant celle du siège 0,
     * alors que l'ordre naïf des index dirait l'inverse.
     */
    public function test_abilities_enter_the_chain_starting_with_the_turn_player(): void
    {
        $this->artifact('any', $this->trigger('held', $this->subject('any', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:any', 'any'));
        $board->player(1)->base->add($this->instance('p1:any', 'any'));
        // 317.3 — le tour passe au siège 1 ; `held` est émis pour les deux sièges.
        $board->advanceToNextTurn();
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf'));
        $board->emit(new EmittedEvent(GameEvent::Held, 1, 'bf'));

        $triggered = $this->detector()->detect($board);

        self::assertSame(['p1:any', 'p0:any'], array_column($triggered, 'instanceId'), 'rule 383.3.d.1');
        self::assertSame(
            ['p1:any', 'p0:any'],
            array_map(static fn (object $i): string => $i->instanceId, $board->chain()->items()),
        );
    }

    /**
     * **Un sujet filtré est évalué sur ce qui a déclenché** — le cas de
     * `Lady of Luminosity - Starter` : « a spell with Energy cost 5 or more ».
     */
    public function test_a_filtered_subject_compares_the_printed_cost_of_what_triggered(): void
    {
        $this->artifact('lady', $this->trigger('card_played', $this->filtered(['spell'], 5)));

        foreach ([['gros', 6, true], ['petit', 4, false]] as [$id, $energy, $expected]) {
            $board = $this->board();
            $board->player(0)->legendZone->add($this->instance('p0:lady', 'lady', ZoneId::LegendZone));
            $board->player(0)->base->add($this->instance('p0:' . $id, $id));
            $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:' . $id));

            $detector = $this->detector([$id => ['spell', $energy]]);

            self::assertSame($expected, $detector->detect($board) !== [], $id);
        }
    }

    /** Une classification hors du filtre ne déclenche pas, même à coût suffisant. */
    public function test_a_filtered_subject_refuses_a_card_of_the_wrong_type(): void
    {
        $this->artifact('lady', $this->trigger('card_played', $this->filtered(['spell'], 5)));

        $board = $this->board();
        $board->player(0)->legendZone->add($this->instance('p0:lady', 'lady', ZoneId::LegendZone));
        $board->player(0)->base->add($this->instance('p0:unite', 'unite'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:unite'));

        self::assertSame([], $this->detector(['unite' => ['unit', 9]])->detect($board));
    }

    /**
     * **`drainEvents()` lit ET vide** — la propriété qui rend une double détection impossible.
     *
     * Un second passage sur le même plateau ne rend rien, et c'est structurel : ce n'est pas le
     * détecteur qui se souvient d'avoir tourné, c'est la file qui n'a plus rien à donner.
     */
    public function test_draining_the_queue_makes_a_second_detection_impossible(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:drake', 'drake'));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake'));

        self::assertTrue($board->hasPendingEvents());
        self::assertCount(1, $this->detector()->detect($board));
        self::assertFalse($board->hasPendingEvents());
        self::assertSame([], $this->detector()->detect($board));
        self::assertCount(1, $board->chain()->items(), 'une seule capacité, pas deux');
    }

    /**
     * **La main n'écoute pas** (`RiftboundTriggerDetector` `#ou`) : une capacité n'est active que
     * depuis la zone où elle l'est (383.2.c.1), et aucune ne l'est depuis la main.
     */
    public function test_a_card_in_hand_never_listens(): void
    {
        $this->artifact('drake', $this->trigger('card_played', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->hand->add($this->instance('p0:drake', 'drake', ZoneId::Hand));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake'));

        self::assertSame([], $this->detector()->detect($board));
    }

    /**
     * 190.2.b — un battlefield que personne ne contrôle ne satisfait aucun `role: controller`.
     *
     * C'est l'état dans lequel `RiftboundGameSetup` pose les deux battlefields d'une partie neuve,
     * donc le cas ordinaire et non un cas limite.
     */
    public function test_an_uncontrolled_battlefield_never_listens(): void
    {
        $this->artifact('grove', $this->trigger('held', $this->subject('any', 'here')));

        $board = $this->board();
        $board->setBattlefields([new Battlefield($this->instance('bf:grove', 'grove', ZoneId::Battlefield))]);
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:grove'));

        self::assertSame([], $this->detector()->detect($board));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-trigger', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function instance(string $instanceId, string $cardId, ZoneId $zone = ZoneId::Base): CardInstance
    {
        return new CardInstance($instanceId, $cardId, 0, 0, $zone);
    }

    /**
     * @param array<string, array{0: string, 1: int}> $corpus `cardId => [classification, énergie]`
     */
    private function detector(array $corpus = []): RiftboundTriggerDetector
    {
        return new RiftboundTriggerDetector(
            new RiftboundEffectCompiler(new RiftboundCardAstReader($this->dir), new AmbushPermission()),
            new RiftboundHandView($this->entityManager($corpus)),
        );
    }

    /**
     * Un `EntityManagerInterface` qui rend le corpus demandé et rien d'autre.
     *
     * **Le corpus est une donnée du test et non de la base**, ce qui garde ce fichier sans base de
     * données : le détecteur ne consulte l'entité que pour un sujet **filtré**, et seulement pour
     * deux lectures — la classification et le coût imprimé.
     *
     * @param array<string, array{0: string, 1: int}> $corpus
     */
    private function entityManager(array $corpus): EntityManagerInterface
    {
        $cards = [];
        foreach ($corpus as $originId => [$type, $energy]) {
            $card = (new CardRiftbound())->setEnergy($energy);
            $card->setOriginId((string) $originId);
            $card->setName((string) $originId);
            $card->addClassification((new Classification())->setOriginId($type));
            $cards[] = $card;
        }

        // Des `stub` et non des `mock` : rien n'est *attendu* de ces deux objets, ils rendent une
        // donnée. PHPUnit 12 le signale, et il a raison — un mock sans attente est un stub qui
        // s'ignore.
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn($cards);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return $entityManager;
    }

    /**
     * @param array<string, mixed> $subject
     */
    private function artifact(string $cardId, array $subject): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode(['schemaVersion' => '2.150', 'cardId' => $cardId, 'abilities' => [$subject]]),
        );
    }

    /**
     * Un sujet **non filtré** : les deux axes de `TriggerSubject`, et rien d'autre.
     *
     * @return array<string, mixed>
     */
    private function subject(string $object, string $location): array
    {
        return ['object' => $object, 'filter' => null, 'location' => $location];
    }

    /**
     * @param array<string, mixed> $subject
     *
     * @return array<string, mixed>
     */
    private function trigger(string $event, array $subject): array
    {
        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => [$event],
                'logic' => null,
                'reference' => ['role' => 'controller'],
                'subject' => $subject,
                'filters' => [],
            ],
            'condition' => null,
            'effect' => [
                'kind' => 'action',
                'effectId' => 'draw',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => null,
                'source' => null,
                'fromZone' => null,
                'toZone' => null,
                'resource' => null,
                'domain' => null,
                'attribute' => null,
                'attributeB' => null,
                'enterExhausted' => null,
                'ignoresCost' => null,
                'costReduction' => null,
                '_unparsedContext' => [],
            ],
        ];
    }

    /**
     * @param list<string> $cardTypeIds
     *
     * @return array<string, mixed>
     */
    private function filtered(array $cardTypeIds, int $energyFloor): array
    {
        return [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'zone' => null,
                'reference' => null,
                'filter' => [
                    'cardTypeIds' => $cardTypeIds,
                    'statComparisons' => [[
                        'kind' => 'comparison',
                        'operator' => 'greater_than_or_equal',
                        'left' => [
                            'kind' => 'stat_ref',
                            'stat' => 'energy_cost',
                            'of' => ['reference' => ['role' => 'filtered_object']],
                            'aggregation' => null,
                        ],
                        'right' => ['kind' => 'constant', 'amount' => $energyFloor],
                    ]],
                ],
            ],
            'location' => 'any',
        ];
    }
}
