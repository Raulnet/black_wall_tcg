<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\CountComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\CountMatches;
use App\Plugin\Riftbound\Game\Effect\Condition\EventLocatedPredicate;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use App\Plugin\Riftbound\Service\GameSetup\TriggerEventConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\UnreadableExistence;
use PHPUnit\Framework\TestCase;

/**
 * **383.2.a.1 — « *When you conquer, if you have 4+ units at **that** battlefield, draw 2* »**
 * (`Might of Demacia - Starter`, ogs-023-024).
 *
 * ```
 * 383.2.a.1. Any additional conditional statement immediately after the Condition must be true in
 *            order for the Condition to be fulfilled. Such a conditional statement is part of the
 *            Trigger Condition and not the Effect.
 * 469.1.     Conquer: A player gains Control of a Battlefield they did not yet Score this turn.
 * ```
 *
 * Ce fichier tient les DEUX moitiés de la tranche : le **relèvement** (la grammaire écrit le « if »
 * dans l'effet, la règle le met dans la Condition) et la **borne de lieu** (le Battlefield du fait,
 * lu à la détection et porté par aucun item — ⚖️ n°4, option A).
 */
final class TriggerConditionAtEventLocationTest extends TestCase
{
    private const MIGHT_OF_DEMACIA = 'ogs-023-024';
    private const UNIT = 'ogn-088-298';

    /**
     * **383.2.a.1 — la Condition est RELEVÉE, donc l'effet ne porte plus que le `draw`.**
     *
     * L'écart est observable : sous l'autre lecture la capacité partirait et ne ferait rien, ce qui
     * n'est pas ce que la règle décrit ({@see TriggerEventConditionShape} `#pourquoi-un-relevement`).
     */
    public function test_the_if_clause_becomes_the_trigger_condition(): void
    {
        $compiler = $this->compiler();
        $listeners = $compiler->listeners(self::MIGHT_OF_DEMACIA);

        self::assertNotSame([], $listeners);
        self::assertInstanceOf(EventLocatedPredicate::class, $listeners[0]->condition, 'rule 383.2.a.1');

        $compiled = $compiler->compileAbility(self::MIGHT_OF_DEMACIA, $listeners[0]->abilityIndex);

        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        self::assertSame(
            [ExecutableEffect::Draw],
            array_map(static fn (object $step): mixed => $step->effect, $compiled->effect->steps),
            'le `conditional` a quitté l’effet avec sa condition',
        );
    }

    /**
     * **469.1 — le compte porte sur le Battlefield du FAIT**, et sur aucun autre : deux unités ici,
     * quatre là-bas, et la condition reste fausse au lieu de sommer le Board.
     */
    public function test_the_count_is_bounded_to_the_battlefield_the_event_named(): void
    {
        $game = $this->board();

        $this->unitAt($game, 0, 0, 3);
        $this->unitAt($game, 0, 1, 4);

        $predicate = $this->countAtEventLocation();

        self::assertTrue(
            $predicate->atEventLocation(ZoneId::Battlefield->value . ':1')->isSatisfiedBy($game, 0, null),
            'quatre unités au lieu du fait',
        );
        self::assertFalse(
            $predicate->atEventLocation(ZoneId::Battlefield->value . ':0')->isSatisfiedBy($game, 0, null),
            'trois au lieu du fait : la condition est fausse',
        );
    }

    /**
     * **359.3.e.14.a — un fait qui ne nomme aucun Battlefield n'a pas de réponse vraie**, et
     * surtout pas celle qu'un compte à zéro donnerait.
     */
    public function test_an_event_without_a_battlefield_answers_false(): void
    {
        $game = $this->board();
        $this->unitAt($game, 0, 0, 4);

        self::assertFalse($this->countAtEventLocation()->atEventLocation(null)->isSatisfiedBy($game, 0, null));
    }

    /**
     * **740.1.a — « *you have 4+* » se lit relativement au contrôleur de la capacité**, jamais au
     * siège du fait.
     */
    public function test_the_camp_is_read_from_the_abilitys_controller(): void
    {
        $game = $this->board();
        $this->unitAt($game, 1, 1, 4);

        $predicate = $this->countAtEventLocation()->atEventLocation(ZoneId::Battlefield->value . ':1');

        self::assertTrue($predicate->isSatisfiedBy($game, 1, null));
        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'rule 740.1.a');
    }

    /**
     * **Un prédicat qui ne parle PAS du fait se rend lui-même** : se borner sans l'avoir demandé
     * ferait d'un « *you control 2 gear* » une question de lieu.
     */
    public function test_a_predicate_that_does_not_name_the_event_is_unchanged(): void
    {
        $plain = new CountMatches(
            new TargetRequirement(['unit']),
            CountComparison::AtLeast,
            1,
            false,
            new BoardPopulation(new DeclaredCharacteristics()),
        );

        self::assertSame($plain, $plain->atEventLocation(ZoneId::Battlefield->value . ':0'));
    }

    /**
     * **Le refus RESTE pour un `conditional` de RÉSOLUTION** (359.3.e) — là le fait est loin, et
     * `eventInstanceId` (schéma 1.52) ne nomme pas un Battlefield.
     */
    public function test_a_resolution_conditional_keeps_its_named_refusal(): void
    {
        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage('zone:role:event_param');

        ExistenceConditionShape::read($this->conditionNode(), new DeclaredCharacteristics());
    }

    /**
     * **Le relèvement est BORNÉ** : une capacité qui porte déjà une condition, un `else`, ou une
     * condition qui ne nomme pas le fait n'est pas touchée.
     */
    public function test_the_hoist_is_bounded_to_what_only_the_detection_can_read(): void
    {
        $conditional = ['kind' => 'conditional', 'condition' => $this->conditionNode(), 'then' => [], 'else' => null];

        self::assertNotNull(TriggerEventConditionShape::hoistable(['condition' => null, 'effect' => $conditional]));

        self::assertNull(TriggerEventConditionShape::hoistable([
            'condition' => ['kind' => 'named', 'conditionId' => 'is_at_battlefield'],
            'effect' => $conditional,
        ]), '383.2.a.1 n’en met qu’une');

        self::assertNull(TriggerEventConditionShape::hoistable([
            'condition' => null,
            'effect' => [...$conditional, 'else' => ['kind' => 'action', 'effectId' => 'draw']],
        ]), 'une branche alternative n’aurait plus de moment où s’exécuter');

        self::assertNull(TriggerEventConditionShape::hoistable([
            'condition' => null,
            'effect' => ['kind' => 'conditional', 'condition' => ['kind' => 'named'], 'then' => [], 'else' => null],
        ]), 'elle ne parle pas du fait');
    }

    /**
     * La condition de `Might of Demacia`, lue sur son artefact RÉEL.
     *
     * @return array<string, mixed>
     */
    private function conditionNode(): array
    {
        $artifact = (new RiftboundCardAstReader(
            __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst',
        ))->read(self::MIGHT_OF_DEMACIA) ?? [];

        $effect = $artifact['abilities'][0]['effect'] ?? null;
        $condition = is_array($effect) ? ($effect['condition'] ?? null) : null;

        self::assertIsArray($condition, 'l’artefact a bougé');

        return $condition;
    }

    private function countAtEventLocation(): EventLocatedPredicate
    {
        return new CountMatches(
            new TargetRequirement(['unit'], TargetController::Friendly),
            CountComparison::AtLeast,
            4,
            false,
            new BoardPopulation(new DeclaredCharacteristics([self::UNIT => 3], typesByCardId: [self::UNIT => ['unit']])),
            true,
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-demacia', 'Alice', 'Bo', rngSeed: 142, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);

        return $game;
    }

    private function unitAt(Boardgame $game, int $seat, int $index, int $count): void
    {
        for ($n = 0; $n < $count; ++$n) {
            $game->battlefieldAt($index)->units->add(new CardInstance(
                sprintf('p%d:bf%d:%d', $seat, $index, $n),
                self::UNIT,
                $seat,
                $seat,
                ZoneId::Battlefield,
            ));
        }
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $knowledge = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader($knowledge),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }
}
