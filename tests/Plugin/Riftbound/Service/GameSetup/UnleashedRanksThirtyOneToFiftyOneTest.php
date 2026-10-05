<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\TurnLedger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EntryStateShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivatedAdds;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-180 — UNL, rangs 31 à 51** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksThirtyOneToFiftyOneTest extends KernelTestCase
{
    private const COMBAT_EXPERIENCE = 'unl-031-219';

    private const SKYWARD_STRIKE = 'unl-038-219';

    private const WUJU_APPRENTICE = 'unl-040-219';

    private const HONEYFRUIT = 'unl-049-219';

    private const SHADOW_WATCHER = 'unl-037-219';

    private const BACK_OFF = 'unl-042-219';

    private const FRIENDSHIP = 'unl-046-219';

    /** `Daring Poro`, `Crimson Pigeons` (Bird), `Alpha Wildclaw` (Cat) — des unités taguées. */
    private const PORO = 'unl-225-219';

    private const BIRD = 'unl-154-219';

    private const CAT = 'unl-057-219';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 824.1.c / 158.2 — « *+1 [M]. [Level 6] Give it +3 [M] instead* » : UN pas, son nombre lu à la résolution. */
    public function test_combat_experience_gives_three_instead_of_one_from_six_xp(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::COMBAT_EXPERIENCE)->effect;
        self::assertNotNull($effect, 'rule 824.1.b.1 : le [Text] rejoint l’effet du sort');
        self::assertCount(1, $effect->steps, 'rule 158.2 : « instead » remplace, il ne s’ajoute pas');

        $board = $this->board();
        $unit = $this->unitAt($board, 'p0:unit', 0);
        $might = fn (): int => (int) $this->service(LayersResolver::class)->of($board, $unit);
        $printed = $might();

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:unit']);
        self::assertSame($printed + 1, $might(), 'rule 824.1.d : 0 XP, le +1 imprimé');

        $board->player(0)->addXp(6);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:unit']);
        self::assertSame($printed + 4, $might(), 'rule 824.1.c : 6 XP à la résolution, +3 au lieu de +1');
    }

    /**
     * ⚖️ n°1 de la task-180 (option A) — la cible du `[Level 6]` n'est demandée que si le seuil
     * tient au choix, et l'instruction n'agit que s'il tient encore à la résolution.
     */
    public function test_skyward_strike_asks_its_level_target_only_above_the_threshold(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SKYWARD_STRIKE)->effect;
        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps, 'rule 824.1.b.1 : Move, puis le Stun du niveau');
        self::assertSame(ExecutableEffect::Stun, $effect->steps[1]->effect);

        $board = $this->board();
        $this->unitAt($board, 'p1:a', 1);
        $stunned = $this->unitAt($board, 'p1:b', 1);

        self::assertSame([0], array_keys($effect->targetRequirements($board, 0)), 'rule 824.1.d : sous le seuil, une seule cible');
        self::assertSame([0, 1], array_keys($effect->targetRequirements()), 'sans plateau : la carte imprimée');

        $board->player(0)->addXp(6);
        self::assertSame([0, 1], array_keys($effect->targetRequirements($board, 0)), 'rule 824.1.c : deux cibles indépendantes');
        self::assertSame([0], array_keys($effect->targetRequirements($board, 1)), 'rule 824.1.c.1 : l’XP du contrôleur');

        $this->executor()->execute($board, 0, $effect, [1 => 'p1:b'], fromStep: 1);
        self::assertTrue($stunned->isStunned(), 'rule 423.1 : le seuil tient à la résolution');
    }

    /** 824.1.d / 359.3.e.6 — un seuil perdu entre le choix et la résolution fait ignorer le pas. */
    public function test_skyward_strike_ignores_its_level_step_once_below_the_threshold(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SKYWARD_STRIKE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $unit = $this->unitAt($board, 'p1:b', 1);
        $board->player(0)->addXp(5);

        $this->executor()->execute($board, 0, $effect, [1 => 'p1:b'], fromStep: 1);
        self::assertFalse($unit->isStunned(), 'rule 824.1.d : 5 XP, l’instruction n’existe pas');

        $board->player(0)->addXp(1);
        $this->executor()->execute($board, 0, $effect, [], fromStep: 1);
        self::assertFalse($unit->isStunned(), 'rule 359.3.e.6 : un seuil atteint après le choix n’ouvre pas de cible');
    }

    /** 383.2.c.1 / 824.1.c — « *[Level 6] When you play me, draw 1* » : le seuil est sur l'oreille. */
    public function test_wuju_apprentice_hears_its_play_only_above_the_threshold(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::WUJU_APPRENTICE)->isExecutable);
        $levelled = array_values(array_filter(
            $this->compiler()->listeners(self::WUJU_APPRENTICE),
            static fn ($listener): bool => $listener->condition !== null,
        ));
        self::assertCount(1, $levelled, 'rule 824.1.b.1 : la déclenchée du niveau, et elle seule');

        $board = $this->board();
        $condition = $levelled[0]->condition;
        self::assertNotNull($condition);
        self::assertFalse($condition->isSatisfiedBy($board, 0, null), 'rule 824.1.d : sous le seuil');

        $board->player(0)->addXp(6);
        self::assertTrue($condition->isSatisfiedBy($board, 0, null), 'rule 824.1.c');

        $draw = $this->compiler()->compileAbility(self::WUJU_APPRENTICE, 1)->effect;
        self::assertNotNull($draw, 'rule 383.4.a : le rang désigne la déclenchée nichée');
        self::assertSame(ExecutableEffect::Draw, $draw->steps[0]->effect);
    }

    /** 429.5 / 824.1.c — « *[Level 6] [E]: [Add] [1][A]* » : une Energy et un Power, un seul geste. */
    public function test_honeyfruit_adds_energy_alongside_its_power_from_six_xp(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::HONEYFRUIT)->isExecutable);
        $adds = $this->service(RiftboundActivatedAdds::class);
        $board = $this->board();

        $base = $adds->forCard(self::HONEYFRUIT, $board, 0);
        self::assertNotNull($base);
        self::assertSame([AddAbility::POWER, null, 1, 0], [$base->resource, $base->domain, $base->amount, $base->energyAlongside]);

        $board->player(0)->addXp(6);
        $levelled = $adds->forCard(self::HONEYFRUIT, $board, 0);
        self::assertNotNull($levelled);
        self::assertSame([AddAbility::POWER, null, 1, 1], [$levelled->resource, $levelled->domain, $levelled->amount, $levelled->energyAlongside]);
        self::assertSame(0, $adds->forCard(self::HONEYFRUIT, $board, 1)?->energyAlongside, 'rule 824.1.c.1');

        $player = $board->player(0);
        $this->service(AddAbilities::class)->add($board, 0, $levelled);
        self::assertSame([1, 1], [$player->energy(), $player->powerAvailable(AddAbility::UNIVERSAL_POWER)], 'rule 429.5');
        self::assertTrue($levelled->stillInPool($player));
        $player->setEnergy(0);
        self::assertFalse($levelled->stillInPool($player), 'l’annulation suit les DEUX ressources');
    }

    /** 315 / 369.3 — « *If a friendly unit died during your Beginning Phase this turn, I enter ready* ». */
    public function test_shadow_watcher_reads_the_phase_of_the_death(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SHADOW_WATCHER)->isExecutable);
        $condition = EntryStateShape::read($this->entryAbility(self::SHADOW_WATCHER), $this->printed())->condition;
        self::assertNotNull($condition);

        $died = function (Boardgame $board, string $instanceId, int $owner, Phase $phase): void {
            $board->setPhase($phase);
            $board->player($owner)->trash->add(new CardInstance($instanceId, self::VANILLA, $owner, $owner, ZoneId::Trash));
            $board->emit(new EmittedEvent(GameEvent::PermanentKilled, $owner, $instanceId));
        };

        $board = $this->board();
        $died($board, 'p0:main', 0, Phase::Main);
        self::assertFalse($condition->isSatisfiedBy($board, 0, null), 'rule 315.2 : morte en Main Phase');

        $died($board, 'p1:begin', 1, Phase::Beginning);
        self::assertFalse($condition->isSatisfiedBy($board, 0, null), 'rule 740.1.a : « friendly »');

        $died($board, 'p0:begin', 0, Phase::Beginning);
        self::assertTrue($condition->isSatisfiedBy($board, 0, null), 'rule 315.2 : amie, morte en Beginning Phase');
        self::assertFalse($condition->isSatisfiedBy($board, 1, null), 'rule 304 : « your » Beginning Phase');

        $ledger = TurnLedger::fromArray($board->turnLedger()->jsonSerialize());
        self::assertSame(Phase::Beginning, $ledger->phaseAt(2), 'schéma 1.77 : la phase voyage avec le fait');
        self::assertNull(TurnLedger::fromArray([['event' => 'permanent_killed', 'seatIndex' => 0]])->phaseAt(0), '1.76 : non notée');
    }

    /** 419.1.a / 811.3 — « *If you played this from your hand, draw 1* » : l'origine de l'item qui résout. */
    public function test_back_off_draws_only_when_played_from_the_hand(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::BACK_OFF)->effect;
        self::assertNotNull($effect);
        $hand = static fn (Boardgame $board): int => count($board->player(0)->hand->cards());

        foreach ([[ZoneId::Hand, 1], [ZoneId::FacedownZone, 0]] as [$origin, $drawn]) {
            $board = $this->board();
            $this->unitAt($board, 'p1:a', 1);
            $board->pushChainItem(new ChainItem('p0:spell', 0, ChainItemKind::Spell, origin: $origin));

            $this->executor()->execute($board, 0, $effect, [0 => 'p1:a'], sourceInstanceId: 'p0:spell');
            self::assertSame($drawn, $hand($board), sprintf('rule 811.3 : joué depuis %s', $origin->value));
        }
    }

    /** 355.9 / 150.2 — « *+1 [M] for each of the following tags among your units* » : des TAGS, pas des unités. */
    public function test_friendship_counts_distinct_tags_among_friendly_units(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::FRIENDSHIP)->effect;
        self::assertNotNull($effect);
        $step = $effect->steps[count($effect->steps) - 1];
        self::assertSame('tag_coverage:bird,cat,dog,poro:1x', $step->derivedAmount?->describe());

        $board = $this->board();
        $target = $this->unitAt($board, 'p0:target', 0);
        $might = fn (): int => (int) $this->service(LayersResolver::class)->of($board, $target);
        $printed = $might();
        // Deux Poro et un Bird amis, un Cat ADVERSE : Bird + Poro, deux tags et non trois unités.
        foreach (['p0:poro1' => [self::PORO, 0], 'p0:poro2' => [self::PORO, 0], 'p0:bird' => [self::BIRD, 0], 'p1:cat' => [self::CAT, 1]] as $id => [$card, $seat]) {
            $board->battlefieldAt($seat)->units->add(new CardInstance($id, $card, $seat, $seat, ZoneId::Battlefield));
        }

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:target'], sourceInstanceId: 'p0:spell');
        self::assertSame($printed + 2, $might(), 'rule 150.2 : les tags de la liste, chacun une fois, chez les amis seuls');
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

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
    }

    private function unitAt(Boardgame $board, string $instanceId, int $controller): CardInstance
    {
        $unit = new CardInstance($instanceId, self::VANILLA, $controller, $controller, ZoneId::Battlefield);
        $board->battlefieldAt($controller)->units->add($unit);

        return $unit;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-180', 'Alice', 'Bo', rngSeed: 180, firstPlayerIndex: 0);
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

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SKYWARD_STRIKE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
