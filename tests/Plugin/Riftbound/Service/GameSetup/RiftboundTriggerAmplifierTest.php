<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;
use App\Plugin\Riftbound\Game\Trigger\TriggerAmplifier;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundOrderTriggersActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use App\Plugin\Riftbound\Service\GameSetup\TriggerAmplifierShape;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **383.1 — « *… trigger an additional time* »** (task-122, T2) : l'amplificateur ajoute un
 * `PendingTrigger` et jamais une résolution.
 *
 * ```
 * 383.1.    A Triggered Ability will trigger once for each time its condition is met.
 * 383.3.d.  … the player that controls the Abilities selects the order to place them on the Chain.
 * 808.1.d.  The Trigger for this and similar effects that trigger on their source's death …
 * 359.3.f.1 "here" refers to the location of the source.
 * 363.      Passive Abilities apply as long as their source is on the board.
 * ```
 *
 * Deux étages, la stance de {@see RiftboundPassiveGrantTest} `#deux-etages` : la **LECTURE** sur
 * les artefacts RÉELS (cinq cartes, trois textes), l'**APPLICATION** sur des artefacts écrits à la
 * main et des amplificateurs déclarés — donc un Set qui déplacerait `Karthus` ferait rougir la
 * première sans toucher aux critères.
 */
final class RiftboundTriggerAmplifierTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-amplifier-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /**
     * **Les CINQ cartes du corpus, trois textes**, et le critère que chacune impose.
     *
     * @return iterable<string, array{0: string, 1: GameEvent, 2: bool, 3: bool}>
     */
    public static function readAmplifiers(): iterable
    {
        yield 'Karthus, Eternal — « Your [Deathknell] effects »' => [
            'ogn-236-298', GameEvent::PermanentKilled, false, true,
        ];
        yield 'Blue Sentinel — « your hold effects for holding here »' => [
            'unl-087-219', GameEvent::Held, true, false,
        ];
        yield 'Blue Sentinel, seconde impression' => [
            'unl-087a-219', GameEvent::Held, true, false,
        ];
        yield 'Red Brambleback — « your conquer effects for conquering here »' => [
            'unl-029-219', GameEvent::Conquered, true, false,
        ];
        yield 'Red Brambleback, seconde impression' => [
            'unl-029a-219', GameEvent::Conquered, true, false,
        ];
    }

    #[DataProvider('readAmplifiers')]
    public function test_the_corpus_amplifiers_this_task_reads(
        string $cardId,
        GameEvent $event,
        bool $atSourceLocation,
        bool $onTheDeadObject,
    ): void {
        $amplifiers = $this->printed()->triggerAmplifiers($cardId);

        self::assertCount(1, $amplifiers);
        self::assertSame($event, $amplifiers[0]->event);
        self::assertSame($atSourceLocation, $amplifiers[0]->atSourceLocation, '359.3.f.1 — « here »');
        self::assertSame($onTheDeadObject, $amplifiers[0]->onTheDeadObject, '808.1.d — un Deathknell');
        self::assertSame(1, $amplifiers[0]->additionalTimes, '383.1 — « an additional time »');
    }

    /**
     * **Ce qu'aucun critère ne sait borner est refusé PAR SON NOM.** Zéro occupant au corpus pour
     * les trois formes : elles sont montées à la main, ce que
     * {@see RiftboundTriggerDetectorTest} `#pourquoi-invente` fait pour la même raison.
     *
     * @return iterable<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function namedRefusals(): iterable
    {
        yield 'un fait qu’aucun critère ne borne' => [
            ['eventId' => 'beginning_phase_started', 'locationScope' => null, 'additionalTimes' => 1],
            'static:trigger_amplifier:event:beginning_phase_started',
        ];
        yield 'une Location que la source ne nomme pas' => [
            ['eventId' => 'held', 'locationScope' => 'other_battlefield', 'additionalTimes' => 1],
            'static:trigger_amplifier:location_scope:other_battlefield',
        ];
        yield 'aucun montant' => [
            ['eventId' => 'held', 'locationScope' => null, 'additionalTimes' => null],
            'static:trigger_amplifier:additional_times:none',
        ];
    }

    /**
     * @param array<string, mixed> $modifier
     */
    #[DataProvider('namedRefusals')]
    public function test_what_no_criterion_bounds_is_refused_by_its_name(array $modifier, string $detail): void
    {
        $ability = ['kind' => 'static', 'condition' => null, 'modifier' => ['kind' => 'trigger_amplifier'] + $modifier];

        self::assertTrue(TriggerAmplifierShape::isAmplifier($ability));

        try {
            TriggerAmplifierShape::amplifiersIn($ability);
            self::fail('devait être refusée : ' . $detail);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame($detail, $refusal->detail);
        }
    }

    /**
     * **363 — une passive CONDITIONNÉE ne s'applique pas sans condition**, et l'ignorer
     * amplifierait en permanence. Zéro occupant au corpus.
     */
    public function test_a_conditioned_amplifier_is_refused(): void
    {
        $ability = [
            'kind' => 'static',
            'condition' => ['kind' => 'named', 'conditionId' => 'is_at_battlefield'],
            'modifier' => [
                'kind' => 'trigger_amplifier',
                'eventId' => 'held',
                'locationScope' => null,
                'additionalTimes' => 1,
            ],
        ];

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:trigger_amplifier:condition:is_at_battlefield');

        TriggerAmplifierShape::amplifiersIn($ability);
    }

    /**
     * **383.1 / 808.1.d — un Deathknell part DEUX fois**, et la copie suit immédiatement
     * l'original (383.3.d).
     */
    public function test_a_deathknell_fires_twice_under_karthus(): void
    {
        $this->artifact('knell', 'permanent_killed', 'self');

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:karthus', 'karthus'));
        // 808.1.d.3 — la carte morte est déjà au Trash, et c'est le *look-back* qui la rattrape.
        $board->player(0)->trash->add($this->instance('p0:knell', 'knell', ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:knell'));

        $fired = $this->firings($board, ['karthus' => [$this->deathknellAmplifier()]]);

        self::assertCount(2, $fired, '383.1 — « an additional time »');
        self::assertSame(['p0:knell', 'p0:knell'], array_map(
            static fn (\App\Plugin\Riftbound\Game\Trigger\PendingTrigger $t): ?string => $t->instanceId,
            $fired,
        ));
    }

    /**
     * **808.1.d — ce qui est amplifié est une capacité qui part de la mort de SA SOURCE.**
     *
     * « *When a friendly unit dies* » écoute le même fait et n'est PAS un Deathknell : le fait ne
     * nomme pas la source de la capacité, donc elle part une fois.
     */
    public function test_a_when_another_dies_trigger_is_not_a_deathknell(): void
    {
        $this->artifact('mourner', 'permanent_killed', 'any');

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:karthus', 'karthus'));
        $board->player(0)->base->add($this->instance('p0:mourner', 'mourner'));
        $board->player(0)->trash->add($this->instance('p0:dead', 'dead', ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:dead'));

        $fired = $this->firings($board, ['karthus' => [$this->deathknellAmplifier()]]);

        self::assertCount(1, $fired, '808.1.d — la capacité ne part pas de la mort de sa source');
    }

    /**
     * **740.1.a — « *YOUR* … effects »** : le contrôleur de la capacité amplifiée, jamais le siège
     * du fait. Une déclenchée adverse n'est pas amplifiée par notre passive.
     */
    public function test_an_enemy_trigger_is_not_amplified(): void
    {
        $this->artifact('knell', 'permanent_killed', 'self');

        $board = $this->board();
        $board->player(0)->base->add($this->instance('p0:karthus', 'karthus'));
        $board->player(1)->trash->add(new CardInstance('p1:knell', 'knell', 1, 1, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 1, 'p1:knell'));

        $fired = $this->firings($board, ['karthus' => [$this->deathknellAmplifier()]]);

        self::assertCount(1, $fired, '740.1.a — la capacité d’en face n’est pas la nôtre');
    }

    /**
     * **359.3.f.1 / 471.2 — « *for holding HERE* »** : le Hold est crié avec le Battlefield en
     * source, donc « ici » se compare à cette carte-là.
     */
    public function test_a_hold_is_amplified_only_at_the_amplifiers_own_location(): void
    {
        // « *When you hold here* », la forme de `Grove of the God-Willow` : un sujet non filtré et
        // le « *here* » de la 359.3.f.1, que le détecteur compare à la Location de l'écouteur.
        $this->artifact('holder', 'held', 'any', 'here');

        $amplifier = ['sentinel' => [$this->holdAmplifier()]];

        self::assertCount(
            2,
            $this->firings($this->holdBoard(amplifierAt: 0, held: 0), $amplifier),
            '359.3.f.1 — le Hold a eu lieu à la Location de la passive',
        );

        // La contre-épreuve : le MÊME fait, à l'autre lieu. L'écouteur y est, la passive non.
        self::assertCount(1, $this->firings($this->holdBoard(amplifierAt: 1, held: 0), $amplifier));
    }

    /**
     * **363 — une passive s'applique tant que sa source est SUR LE BOARD**, et pas après.
     *
     * Le *look-back* de la 808.1.d.3 rattrape l'oreille d'un mort ; il ne fait rien revivre d'une
     * passive tierce, et c'est ce que ce cas mesure : un amplificateur déjà au Trash n'ajoute rien.
     */
    public function test_an_amplifier_that_left_the_board_amplifies_nothing(): void
    {
        $this->artifact('knell', 'permanent_killed', 'self');

        $board = $this->board();
        $board->player(0)->trash->add($this->instance('p0:karthus', 'karthus', ZoneId::Trash));
        $board->player(0)->trash->add($this->instance('p0:knell', 'knell', ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 0, 'p0:knell'));

        self::assertCount(1, $this->firings($board, ['karthus' => [$this->deathknellAmplifier()]]));
    }

    /**
     * **383.3.d — DEUX COPIES D'UNE MÊME CAPACITÉ restent ensemble dans l'offre d'ordre**
     * ({@see RiftboundOrderTriggersActions} `#deux-copies-restent-ensemble`).
     *
     * Sans ce groupage, trois capacités doublées valent **six** entrées, donc 720 ordres, et le
     * plafond de la 383.3.d **lève** — c'est ce que 30 parties
     * `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` ont mesuré. Avec lui, ce qui est permuté
     * est le GROUPE : trois groupes, six ordres, et les six items atteignent la Chain.
     */
    public function test_two_copies_of_one_ability_are_ordered_as_one(): void
    {
        $batch = new PendingTriggers([
            $this->pending('p0:a', 0),
            $this->pending('p0:a', 0),
            $this->pending('p0:b', 1),
            $this->pending('p0:b', 1),
            $this->pending('p0:c', 2),
            $this->pending('p0:c', 2),
        ]);

        $orders = (new RiftboundOrderTriggersActions())->forBatch($batch);

        self::assertCount(6, $orders, '3! et non 6! — ce qui est permuté est le GROUPE');
        self::assertSame(
            [0, 1, 2, 3, 4, 5],
            $orders[0]['ranks'],
            '`#l-ordre-de-l-offre-est-l-aveu` — l’identité reste en tête',
        );

        // Chaque ordre offert est une permutation des trois PAIRES, jamais des six entrées : ce
        // que l'on vérifie est que les deux rangs d'un groupe restent voisins, quel que soit le
        // rang de leur groupe.
        foreach ($orders as $order) {
            $pairs = array_chunk($order['ranks'], 2);
            sort($pairs);

            self::assertSame([[0, 1], [2, 3], [4, 5]], $pairs, 'chaque copie suit son original');
        }
    }

    /**
     * **808.2.a — deux `[Deathknell]` d'un MÊME permanent restent DISTINCTS**, et c'est ce qui
     * empêche le groupage d'en avaler un : ce sont deux capacités, pas deux copies d'une seule.
     */
    public function test_two_abilities_of_one_permanent_stay_distinct(): void
    {
        $batch = new PendingTriggers([$this->pending('p0:a', 0), $this->pending('p0:a', 1)]);

        self::assertCount(2, (new RiftboundOrderTriggersActions())->forBatch($batch), '2! ordres');
    }

    /**
     * **Au-delà du plafond, N entrées et jamais une levée** (task-149, `RiftboundOrderTriggersActions`
     * `#au-dela-du-plafond`) : six `[Deathknell]` d'un siège — mesuré sur `Lux Infinite 1` /
     * `Leblanc Tempo Primer` — donnent l'identité puis chacun placé en premier.
     */
    public function test_beyond_the_ceiling_each_one_first_is_offered(): void
    {
        $batch = new PendingTriggers(array_map(fn (string $id): PendingTrigger => $this->pending($id, 0), ['p0:a', 'p0:b', 'p0:c', 'p0:d', 'p0:e', 'p0:f']));

        $orders = (new RiftboundOrderTriggersActions())->forBatch($batch);

        self::assertCount(6, $orders, 'N entrées et non 6!');
        self::assertSame([0, 1, 2, 3, 4, 5], $orders[0]['ranks'], 'l’identité en tête');
        self::assertSame([3, 0, 1, 2, 4, 5], $orders[3]['ranks'], 'le quatrième d’abord, le reste dans l’ordre de pose');
    }

    private function pending(string $instanceId, int $abilityIndex): PendingTrigger
    {
        return new PendingTrigger(
            $instanceId,
            0,
            $abilityIndex,
            AbilitySection::RulesText,
            GameEvent::PermanentKilled->value,
        );
    }

    /**
     * **Ce qui est PARTI, placé ou non** (383.3, 383.3.d).
     *
     * `detect()` rend ce qui a été **placé** sur la Chain, et il s'arrête devant un lot de
     * plusieurs capacités d'un même siège — que la 383.3.d fait ordonner par son contrôleur. Un
     * amplificateur produit précisément ce lot-là, donc compter les seuls items placés rendrait
     * **zéro** là où deux capacités sont parties. Ce que ces cas mesurent est le DÉPART (383.1),
     * pas la pose.
     *
     * @param array<string, list<TriggerAmplifier>> $amplifiers
     *
     * @return list<\App\Plugin\Riftbound\Game\Trigger\PendingTrigger>
     */
    private function firings(Boardgame $board, array $amplifiers): array
    {
        $placed = $this->detector($amplifiers)->detect($board);
        $waiting = $board->pendingTriggers()->triggers;

        // Les placés sont une narration (`cardId`, `instanceId`, …), les autres des
        // `PendingTrigger` : on rend les seconds, et les premiers sont relus du plateau.
        $fired = [];
        foreach ($board->chain()->items() as $item) {
            $fired[] = new \App\Plugin\Riftbound\Game\Trigger\PendingTrigger(
                $item->instanceId,
                $item->controllerIndex,
                $item->sourceAbilityIndex,
                $item->sourceAbilitySection,
                '',
            );
        }

        self::assertCount(count($placed), $fired, '383.3 — un item par capacité placée');

        return [...$fired, ...$waiting];
    }

    /** 808 — « *Your [Deathknell] effects trigger an additional time* ». */
    private function deathknellAmplifier(): TriggerAmplifier
    {
        return new TriggerAmplifier(GameEvent::PermanentKilled, false, true, 1);
    }

    /** 471.2 — « *Your hold effects for holding here trigger an additional time* ». */
    private function holdAmplifier(): TriggerAmplifier
    {
        return new TriggerAmplifier(GameEvent::Held, true, false, 1);
    }

    /**
     * Deux Battlefields, l'écouteur au lieu tenu et l'amplificateur où on le demande.
     */
    private function holdBoard(int $amplifierAt, int $held): Boardgame
    {
        $board = $this->board();
        $board->setBattlefields([
            new Battlefield($this->instance('bf:0', 'lieu-0', ZoneId::Battlefield)),
            new Battlefield($this->instance('bf:1', 'lieu-1', ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt($amplifierAt)->units
            ->add($this->instance('p0:sentinel', 'sentinel', ZoneId::Battlefield));
        $board->battlefieldAt($held)->units
            ->add($this->instance('p0:holder', 'holder', ZoneId::Battlefield));
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:' . $held, ['p0:holder']));

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-amplifier', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function instance(string $instanceId, string $cardId, ZoneId $zone = ZoneId::Base): CardInstance
    {
        return new CardInstance($instanceId, $cardId, 0, 0, $zone);
    }

    /**
     * Une capacité déclenchée écrite à la main : un fait, un sujet, aucun effet à exécuter.
     */
    private function artifact(string $cardId, string $event, string $object, string $location = 'any'): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode([
                'schemaVersion' => '2.150',
                'cardId' => $cardId,
                'abilities' => [[
                    'kind' => 'triggered',
                    'permissiveKeywordIds' => [],
                    'trigger' => [
                        'events' => [$event],
                        'logic' => null,
                        'reference' => ['role' => $object === 'self' ? 'self' : 'controller'],
                        'subject' => [
                            'object' => $object,
                            'filter' => null,
                            'location' => $location,
                            'direction' => null,
                            'restrictions' => [],
                        ],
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
                ]],
            ]),
        );
    }

    /**
     * @param array<string, list<TriggerAmplifier>> $amplifiers
     */
    private function detector(array $amplifiers): RiftboundTriggerDetector
    {
        $declared = new DeclaredCharacteristics(amplifiersByCardId: $amplifiers);

        return new RiftboundTriggerDetector(
            new RiftboundEffectCompiler(
                new RiftboundCardAstReader($this->dir),
                new AmbushPermission(),
                new LayersResolver(new DeclaredCharacteristics()),
                new RiftboundTokenIdentity(
                    __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
                ),
                new DeclaredCharacteristics(),
            ),
            new RiftboundHandView($this->createStub(EntityManagerInterface::class)),
            new KeywordsResolver(new DeclaredCharacteristics()),
            $declared,
        );
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        return new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        );
    }
}
