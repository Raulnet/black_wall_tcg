<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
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

    /**
     * **718.3 / 136.2.d — « *me* » désigne le PORTEUR, pas le gear qui porte le texte.**
     *
     * ```
     * 718.3.   While in this state, Abilities in the card's Effect Text are appended to the Rules
     *          Text of the Top-Most Card.
     * 136.2.d. Effect Text may refer to "this" … Doing so refers to the Attached game object and
     *          not the Top-Most Card.
     * ```
     *
     * C'est le test qui distingue les deux lectures, et rien d'autre ne peut le faire : l'événement
     * nomme le **porteur**, donc un détecteur qui comparerait « *me* » au gear ne déclencherait
     * jamais. L'exemple de `Brutalizer` que la 136.2.d donne dit la même chose dans l'autre sens —
     * « *If **this** was attached to **me** this turn* », deux cartes dans une phrase.
     */
    public function test_an_effect_text_trigger_reads_me_as_the_bearer(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = $this->instance('p0:gear', 'gear');
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        // 718.3 — le fait arrive au PORTEUR, et c'est lui que « me » désigne.
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered, 'rule 718.3');
        // 136.2.d — l'item porte le GEAR : c'est son artefact qui contient le texte.
        self::assertSame('p0:gear', $triggered[0]['instanceId']);

        $item = $board->chain()->items()[0];
        self::assertSame(AbilitySection::EffectText, $item->sourceAbilitySection, '`#un-rang-ne-suffit-plus`');
        self::assertSame(0, $item->sourceAbilityIndex);
    }

    /**
     * **Le test anti-défaut du précédent** : le fait arrive au GEAR, et rien ne part.
     *
     * Sans lui, un détecteur qui comparerait « *me* » à la carte qui porte le texte passerait le
     * test ci-dessus par accident dès que les deux `instanceId` se confondraient. Ici ils sont
     * distincts et l'événement vise le mauvais, donc la seule réponse juste est le silence.
     */
    public function test_an_effect_text_trigger_does_not_fire_when_the_gear_itself_is_the_object(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = $this->instance('p0:gear', 'gear');
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:gear'));

        self::assertSame([], $this->detector()->detect($board), 'rule 718.3 : « me » est le porteur');
        self::assertTrue($board->chainIsEmpty());
    }

    /**
     * **136.2.b — la section est INACTIVE hors attachement**, donc un gear détaché n'écoute rien.
     *
     * Le même plateau que le premier test, à un `attachTo()` près. C'est la moitié qui rend la
     * condition vraie : une section qui écouterait toujours ferait d'un gear posé à la Base un
     * objet qui répond à des faits que la règle ne lui laisse pas entendre.
     */
    public function test_a_detached_gear_never_listens_by_its_effect_text(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:unit', 'unit'));
        $board->player(0)->base->add($this->instance('p0:gear', 'gear'));

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        self::assertSame([], $this->detector()->detect($board), 'rule 136.2.b');
    }

    /**
     * **135.4 — une carte attachée n'écoute PAS par son Rules Text**, qui devient Inactive.
     *
     * L'attache échange une liste contre l'autre, elle n'en ajoute pas une seconde
     * (`RiftboundTriggerDetector` `#lecoute-dun-attache`). L'artefact de ce test met la capacité
     * dans `abilities` et le gear est attaché : la règle veut le silence.
     */
    public function test_an_attached_gear_stops_listening_by_its_rules_text(): void
    {
        $this->artifact('gear', $this->trigger('permanent_killed', $this->subject('any', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = $this->instance('p0:gear', 'gear');
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        self::assertSame([], $this->detector()->detect($board), 'rule 135.4');
    }

    /**
     * **718.5.e / 383 — un gear ADVERSE attaché à une unité amie écoute pour l'AMI.**
     *
     * La 718.5.e autorise explicitement les deux contrôleurs à différer, et la 718.3 donne la
     * capacité au porteur : c'est donc son contrôleur que la 383 compare au siège de l'événement.
     * Sans ce choix, la capacité écouterait pour le siège d'en face — le seul cas où la question se
     * pose, et celui que la règle prend la peine de nommer.
     */
    public function test_an_enemy_gear_listens_for_the_seat_that_controls_the_bearer(): void
    {
        $this->effectTextArtifact('gear', $this->trigger('permanent_killed', $this->subject('self', 'any')));

        $board = $this->board();
        $unit = $this->instance('p0:unit', 'unit');
        $gear = new CardInstance('p1:gear', 'gear', 1, 1, ZoneId::Base);
        $gear->attachTo('p0:unit');
        $board->player(0)->base->add($unit);
        $board->player(0)->base->add($gear);

        // Le fait arrive au siège 0 — celui qui contrôle le PORTEUR.
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:unit'));

        $triggered = $this->detector()->detect($board);

        self::assertCount(1, $triggered, 'rule 718.5.e');
        self::assertSame(0, $triggered[0]['seatIndex'], 'rule 718.3 : le siège du porteur');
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
            new RiftboundEffectCompiler(new RiftboundCardAstReader($this->dir), new AmbushPermission(), new LayersResolver(new DeclaredCharacteristics())),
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
     * Le MÊME artefact, la capacité rangée dans la seconde liste (136, schéma CardAst 2.151).
     *
     * `abilities` reste **vide** et c'est ce qui rend les tests lisibles : ce qui écoute ne peut
     * venir que de la section 136, donc aucune assertion n'a besoin de dire laquelle.
     *
     * @param array<string, mixed> $subject
     */
    private function effectTextArtifact(string $cardId, array $subject): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode([
                'schemaVersion' => '2.151',
                'cardId' => $cardId,
                'abilities' => [],
                'effectTextAbilities' => [$subject],
            ]),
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
