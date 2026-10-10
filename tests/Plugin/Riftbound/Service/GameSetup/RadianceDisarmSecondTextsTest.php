<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-223 T3 — les seconds textes des cartes `[Disarm]`** : le `[Reaction]` accordé en main sous une condition de
 * source (813.4, `Kai'Sa, Rebel` ×2 — rad-063 dont le rappel se ferme par « ). »), et l'entrée prête « *if you control
 * no other units* » (369.3, `Disposal Expert`).
 */
final class RadianceDisarmSecondTextsTest extends KernelTestCase
{
    private const KAISA = 'rad-sp4-005';

    /** La même carte, dont le corpus ferme le rappel par « ). » (`AbilitySegmenter` `#le-rappel-ferme-par-un-point`). */
    private const KAISA_TYPO = 'rad-063-167';

    private const DISPOSAL = 'rad-093-167';

    /** `Ahri, Confident` — `[Disarm]` + « *When you reduce the Might of an enemy unit here by 1 or more, give me +1 [M] this turn* ». */
    private const AHRI = 'rad-038-167';

    /** `Progress Day` — « *Draw 4.* », un sort sans `[Reaction]`. */
    private const SPELL = 'ogn-114-298';

    private const VANILLA = 'ogn-175-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_both_printings_compile_and_the_typo_reminder_is_read_as_the_keyword(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::KAISA, self::KAISA_TYPO, self::DISPOSAL] as $cardId) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
        }

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::KAISA_TYPO);
        self::assertSame('keyword', $artifact['abilities'][0]['kind'] ?? null, 'le rappel « ). » est retiré comme « .) »');
        self::assertSame('disarm', $artifact['abilities'][0]['keywordId'] ?? null);
        self::assertSame([], $artifact['diagnostics'] ?? []);
    }

    /** 813.4 — « *your spells have [Reaction]* » tant que, et seulement tant que, Kai'Sa est dans un Showdown. */
    public function test_kaisa_gives_reaction_to_her_controllers_spells_in_hand_only_while_in_a_showdown(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::KAISA, self::KAISA_TYPO] as $kaisa) {
            $board = $this->board();
            $board->battlefieldAt(0)->units->add(new CardInstance('p0:kaisa', $kaisa, 0, 0, ZoneId::Battlefield));
            $permissions = $this->service(PlayPermissions::class);

            self::assertFalse($permissions->grantsReaction($board, 0, 'p0:spell'), '813.4 : pas de Showdown, pas de [Reaction]');

            $board->beginShowdown(new Showdown(1));
            self::assertFalse($permissions->grantsReaction($board, 0, 'p0:spell'), '344.1 : un Showdown AILLEURS');

            $board->endShowdown();
            $board->beginShowdown(new Showdown(0));
            self::assertTrue($permissions->grantsReaction($board, 0, 'p0:spell'), $kaisa . ' — 813.4 : « while I’m in a showdown »');
            self::assertFalse($permissions->grantsReaction($board, 0, 'p0:unit'), '« your SPELLS »');
            self::assertFalse($permissions->grantsReaction($board, 1, 'p1:spell'), '740.1.a : « YOUR spells »');
        }
    }

    /** 369.3 — « *I enter ready if you control no other units* » : tout le Board du contrôleur, la source exclue. */
    public function test_disposal_expert_enters_ready_only_when_its_controller_has_no_other_unit(): void
    {
        $this->skipWithoutArtifacts();

        $resolver = $this->service(EntryStateResolver::class);
        $board = $this->board();
        $expert = new CardInstance('p0:expert', self::DISPOSAL, 0, 0, ZoneId::Base);
        $board->player(1)->base->add(new CardInstance('p1:other', self::VANILLA, 1, 1, ZoneId::Base));

        self::assertTrue($resolver->writtenFor($board, 0, $expert, false), 'rule 369.3 : aucune autre unité amie');

        $board->player(0)->base->add($expert);
        self::assertTrue($resolver->writtenFor($board, 0, $expert, false), '« OTHER » : elle-même ne compte pas');

        $board->battlefieldAt(1)->units->add(new CardInstance('p0:far', self::VANILLA, 0, 0, ZoneId::Battlefield));
        self::assertNull($resolver->writtenFor($board, 0, $expert, false), 'une unité amie ailleurs suffit : pas de lieu écrit (≠ 740.2.a)');
    }

    /** 479.4 — Ahri se donne +1 quand SON `[Disarm]` réduit une ennemie ici ; ni ailleurs, ni par l'adversaire. */
    public function test_ahri_hears_her_own_disarm_reduce_an_enemy_unit_here(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::AHRI, 'rad-sp1-005'] as $cardId) {
            self::assertTrue($this->service(RiftboundEffectCompiler::class)->compile($cardId)->isExecutable, $cardId);
        }

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:ahri', self::AHRI, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:far', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $disarm = $this->service(RiftboundEffectCompiler::class)->compileKeywordAbility(TriggeredKeyword::Disarm, self::AHRI)->effect;
        self::assertNotNull($disarm);

        $this->service(EffectExecutor::class)->execute($board, 0, $disarm, [0 => 'p1:enemy'], sourceInstanceId: 'p0:ahri');
        $cries = array_values(array_filter($board->pendingEvents(), static fn (EmittedEvent $e): bool => $e->event === GameEvent::MightReduced));
        self::assertCount(1, $cries, 'rule 479.4 : un effet a réduit une Might');
        self::assertSame(0, $cries[0]->seatIndex, '« YOU reduce »');
        self::assertSame(1, $cries[0]->facts->count(EventFact::ReducedBy));

        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertSame(['p0:ahri'], array_column($placed, 'instanceId'), 'rule 479.4 : « an enemy unit here by 1 or more »');
        self::assertSame(1, $placed[0]['abilityIndex']);

        $elsewhere = $this->board();
        $elsewhere->battlefieldAt(0)->units->add(new CardInstance('p0:ahri', self::AHRI, 0, 0, ZoneId::Battlefield));
        $elsewhere->battlefieldAt(1)->units->add(new CardInstance('p1:far', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $elsewhere->battlefieldAt(0)->units->add(new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->service(EffectExecutor::class)->execute($elsewhere, 0, $disarm, [0 => 'p1:far'], sourceInstanceId: 'p0:ahri');
        self::assertSame([], $this->service(RiftboundTriggerDetector::class)->detect($elsewhere), '« HERE » : une ennemie d’ailleurs');

        $theirs = $this->board();
        $theirs->battlefieldAt(0)->units->add(new CardInstance('p0:ahri', self::AHRI, 0, 0, ZoneId::Battlefield));
        $theirs->battlefieldAt(0)->units->add(new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $theirs->battlefieldAt(0)->units->add(new CardInstance('p1:other', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->service(EffectExecutor::class)->execute($theirs, 1, $disarm, [0 => 'p1:other'], sourceInstanceId: 'p1:enemy');
        self::assertSame([], $this->service(RiftboundTriggerDetector::class)->detect($theirs), '« YOU reduce » : pas l’adversaire');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-223-t3', 'Alice', 'Bo', rngSeed: 223, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->hand->add(new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->player(1)->hand->add(new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Hand));

        return $board;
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
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::KAISA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
