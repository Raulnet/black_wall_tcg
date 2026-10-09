<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Replace;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EntryStateShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-179 — UNL, rangs 3 à 25** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksThreeToTwentyFiveTest extends KernelTestCase
{
    private const BUFF = 'unl-t04';

    private const TOWERING_PAIROFANT = 'unl-008-219';

    private const RIGHT_OF_CONQUEST = 'unl-015-219';

    private const SCORCHCLAW = 'unl-016-219';

    private const MONSTER_HARPOON = 'unl-014-219';

    private const UNDYING_LEGION = 'unl-025-219';

    private const BRUSH = 'unl-t03';

    private const GREEN_FATHERS = ['unl-195-219', 'unl-233-219', 'unl-233-star-219'];

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 702.3 — le carton-rappel est la règle, que le moteur applique déjà : aucune restriction de plus. */
    public function test_the_buff_reminder_card_enters_without_an_effect_of_its_own(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::BUFF);

        self::assertTrue($compiled->isExecutable, 'rule 702.3 : le rappel de la règle n’est pas un chantier');
        self::assertNull($compiled->effect);
    }

    /** 369.3 / 370.3 — « *If a unit died this turn, I enter ready* », relu au registre du tour. */
    public function test_towering_pairofant_enters_ready_once_a_unit_died_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::TOWERING_PAIROFANT)->isExecutable);
        $condition = EntryStateShape::read($this->entryAbility(self::TOWERING_PAIROFANT), $this->printed())->condition;
        self::assertNotNull($condition);

        $board = $this->board();
        self::assertFalse($condition->isSatisfiedBy($board, 0, null), 'rule 370.3 : rien n’est mort ce tour');

        $dead = new CardInstance('p1:dead', self::VANILLA, 1, 1, ZoneId::Trash);
        $board->player(1)->trash->add($dead);
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, 1, 'p1:dead'));

        self::assertTrue(
            $condition->isSatisfiedBy($board, 0, null),
            'rule 369.3 : « a unit » — une unité ADVERSE morte suffit, la carte ne dit pas « friendly »',
        );
    }

    /** 824.1.b.1 / 370.3 — le Replacement d'entrée du `[Level 3]` lit l'XP du contrôleur. */
    public function test_scorchclaw_enters_ready_from_three_xp(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SCORCHCLAW)->isExecutable);
        $condition = EntryStateShape::read($this->entryAbility(self::SCORCHCLAW), $this->printed())->condition;
        self::assertNotNull($condition);

        $board = $this->board();
        $board->player(0)->addXp(2);
        self::assertFalse($condition->isSatisfiedBy($board, 0, null), 'rule 824.1.b.1 : 2 XP, sous le seuil');

        $board->player(0)->addXp(1);
        self::assertTrue($condition->isSatisfiedBy($board, 0, null), 'rule 824.1.b.1 : 3 XP, le seuil');
        self::assertFalse($condition->isSatisfiedBy($board, 1, null), 'rule 740.1.a : l’XP du contrôleur, pas l’autre');
    }

    /** 190.2 — « *draw 1 for each battlefield you or allies control* » : tous, sans exclure de source. */
    public function test_right_of_conquest_draws_one_plus_one_per_controlled_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::RIGHT_OF_CONQUEST)->effect;
        self::assertNotNull($effect, 'rule 190.2 : le compte se lit');

        $board = $this->board();
        $hand = static fn (): int => count($board->player(0)->hand->cards());

        $this->executor()->execute($board, 0, $effect);
        self::assertSame(1, $hand(), 'rule 190.2.b : aucun lieu contrôlé, la seule pioche fixe');

        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(1)->setController(0);
        $this->executor()->execute($board, 0, $effect);
        self::assertSame(4, $hand(), 'rule 190.2 : 1 + 2 lieux contrôlés');

        $board->battlefieldAt(1)->setController(1);
        $this->executor()->execute($board, 0, $effect);
        self::assertSame(6, $hand(), 'rule 190.2 : le lieu adverse ne compte pas');
    }

    /** 107.3.a / 422 — « *If you control a facedown card, deal 4 to it instead* » compile. */
    public function test_monster_harpoon_reads_a_facedown_card_without_a_written_zone(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::MONSTER_HARPOON)->isExecutable);
    }

    /** 366.1 / 812.1.c — le Trash s'ouvre à son coût alternatif, tant qu'une AUTRE carte a été finalisée. */
    public function test_undying_legion_is_offered_from_the_trash_once_legion_is_active(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::UNDYING_LEGION)->isExecutable);
        $cost = $this->compiler()->legionTrashCostOf(self::UNDYING_LEGION);
        self::assertNotNull($cost);
        self::assertSame([3, 1, ['fury']], [$cost->energy, $cost->power, $cost->domains]);
        self::assertNull($this->compiler()->legionTrashCostOf(self::VANILLA));
    }

    /** 439.1.a / 439.5 / 439.7.b — le lieu remplacé par un jeton, puis rendu à sa place. */
    public function test_a_battlefield_is_replaced_by_a_token_and_swapped_back(): void
    {
        $board = $this->board();
        $board->battlefieldAt(0)->setController(0);
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($unit);
        $replace = new Replace();

        self::assertTrue($replace->replace($board, 0, 'bf:0', self::BRUSH));
        $token = $board->battlefieldAt(0)->card;
        self::assertSame(['bf:0', self::BRUSH, true], [$token->instanceId, $token->cardId, $token->isToken], 'rule 438.1.a : le même Game Object');
        self::assertSame(0, $board->battlefieldAt(0)->controllerIndex(), 'rule 438.1 : le contrôle est hérité');
        self::assertNotNull($board->battlefieldAt(0)->units->find('p0:unit'), 'rule 438.1 : les unités présentes restent');

        $banished = $board->player(0)->banishment->cards();
        self::assertCount(1, $banished, 'rule 438.5 : le remplacé part au Bannissement de son propriétaire');
        self::assertSame([self::BATTLEFIELD, 'bf:0'], [$banished[0]->cardId, $banished[0]->replacedBy()], 'rule 438.5.a : Replaced, pas Banished');

        self::assertFalse($replace->swapBack($board, 'bf:1'), 'rule 438.7.c : ce lieu n’a rien remplacé');
        self::assertTrue($replace->swapBack($board, 'bf:0'));
        $back = $board->battlefieldAt(0)->card;
        self::assertSame(['bf:0', self::BATTLEFIELD, false], [$back->instanceId, $back->cardId, $back->isToken], 'rule 438.7.b');
        self::assertSame([], $board->player(0)->banishment->cards());
        self::assertFalse($replace->swapBack($board, 'bf:0'), 'rule 438.7.c : plus rien à échanger');
        self::assertFalse($replace->replace($board, 0, 'p0:unit', self::BRUSH), 'rule 359.3.e.6 : seul un lieu se remplace');
    }

    /** 439.3 / 439.7 — `Green Father` remplace le lieu du fait, `Brush` se rend lui-même. */
    public function test_green_father_and_brush_compile_to_a_replace_step(): void
    {
        $this->skipWithoutArtifacts();

        foreach (self::GREEN_FATHERS as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        self::assertTrue($this->compiler()->compile(self::BRUSH)->isExecutable);

        $father = $this->replaceStepOf(self::GREEN_FATHERS[0], 0);
        self::assertTrue($father->onEventObject, 'rule 383.4.a : « that battlefield »');
        self::assertSame(self::BRUSH, $father->token?->cardId, 'rule 438.3.b.1 : le jeton est décrit');

        $brush = $this->replaceStepOf(self::BRUSH, 1);
        self::assertTrue($brush->onSource, 'rule 438.7 : « replace this »');
        self::assertNull($brush->token, 'rule 438.7.b : le Swap Back ne crée rien');
    }

    private function replaceStepOf(string $cardId, int $ability): EffectStep
    {
        $effect = $this->compiler()->compileAbility($cardId, $ability)->effect;
        self::assertNotNull($effect);
        $pending = $effect->steps;

        while ($pending !== []) {
            $step = array_shift($pending);
            if ($step->effect === ExecutableEffect::Replace) {
                return $step;
            }
            if ($step->effect instanceof CostGatedInstruction) {
                $pending = [...$pending, ...$step->effect->then];
            }
        }

        self::fail(sprintf('« %s » n’a aucun pas Replace', $cardId));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-179', 'Alice', 'Bo', rngSeed: 179, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 10; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck:' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    /** @return array<string, mixed> */
    private function entryAbility(string $cardId): array
    {
        $artifact = $this->service(RiftboundCardAstReader::class)->read($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (is_array($ability) && EntryStateShape::reads($ability)) {
                return $ability;
            }
        }

        self::fail(sprintf('« %s » ne porte aucun état d’entrée', $cardId));
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::RIGHT_OF_CONQUEST) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
