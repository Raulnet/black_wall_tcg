<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\NewChoicesInstruction;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-162, T3** — `Mystic Reversal` (191.3 / 751 / 752.1 / 753 / 754 / 755 : « *Gain control of a
 * spell. You may make new choices for it.* ») — le contrôle d'un sort change sur la Chain, et son
 * nouveau contrôleur en refait les cibles (`NewChoicesInstruction` `#un-arret-par-rang`).
 */
final class MysticReversalNewChoicesTest extends KernelTestCase
{
    private const MYSTIC_REVERSAL = 'ogn-080-298';

    /** `Blast of Power` — « *Kill a unit at a battlefield.* » */
    private const BLAST = 'ogs-012-024';

    /** `Shipyard Skulker`, une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_text_compiles_to_a_control_change_on_the_chain_then_new_choices(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::MYSTIC_REVERSAL);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        [$gain, $new] = $compiled->effect->steps;
        self::assertSame(ExecutableEffect::GainControl, $gain->effect);
        self::assertTrue($gain->requirement?->onChain, 'rule 355.9.a.2 : « a spell » est sur la Chain');
        self::assertInstanceOf(NewChoicesInstruction::class, $new->effect);
        self::assertSame(0, $new->effect->ofStep, 'rule 359.3.e.14 : « for IT »');
    }

    public function test_the_new_controller_retargets_the_spell_and_it_resolves_for_them(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);

        $blast = $board->chain()->items()[0];
        self::assertSame(0, $blast->controllerIndex, 'rule 191.3 : le sort change de contrôleur');
        self::assertSame(1, $blast->playedByIndex(), 'rule 420.4.a : il reste joué par le siège 1');
        self::assertSame(SuspensionStage::NewChoices, $board->suspendedResolution()?->stage);

        $ids = array_column($this->action()->pendingTargets($board), 'id');
        self::assertContains(RiftboundTargetActions::actionId(0, 'p1:theirs'), $ids, 'rule 751 : l’offre courante');
        self::assertContains(RiftboundTargetActions::keepId(0), $ids, 'rule 753 : garder est un sous-ensemble');

        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p1:theirs'), $this->base($board));
        self::assertTrue($this->action()->resumableResolution($board));
        $this->action()->resumeResolution($board);
        self::assertCount(1, $board->chain()->items(), 'Mystic Reversal a fini');

        $this->action()->resolve($board);

        self::assertTrue($board->player(1)->trash->contains('p1:theirs'), 'rule 429 : la nouvelle cible');
        self::assertSame('battlefield:0', $board->locationOf('p0:mine'));
        self::assertTrue($board->player(1)->trash->contains('p1:blast'), 'rule 359.3.d : au Trash de son PROPRIÉTAIRE');
    }

    public function test_keeping_the_former_target_is_a_new_choice_of_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);
        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::keepId(0), $this->base($board));
        $this->action()->resumeResolution($board);
        $this->action()->resolve($board);

        self::assertTrue($board->player(0)->trash->contains('p0:mine'), 'rule 753 : la cible d’origine');
        self::assertSame('battlefield:0', $board->locationOf('p1:theirs'));
    }

    public function test_a_rank_with_no_other_legal_target_is_kept_without_a_question(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(withTheirs: false);
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 753.2 : rien d’autre de légal, rien à demander');
        self::assertSame('p0:mine', $board->chain()->items()[0]->choice(ChainItem::TARGET_CHOICE_PREFIX . ':0'));
    }

    public function test_the_player_who_played_it_round_trips(): void
    {
        $item = new ChainItem('p1:blast', 1, ChainItemKind::Spell, ChainItemStatus::Finalized);
        $item->transferControl(0);
        $payload = json_decode((string) json_encode($item), true);
        \assert(is_array($payload));

        self::assertSame(1, $payload['playedBy'] ?? null, 'schéma 1.68');
        $read = ChainItem::fromArray($payload);
        self::assertSame(0, $read->controllerIndex);
        self::assertSame(1, $read->playedByIndex());

        $plain = json_decode((string) json_encode(new ChainItem('p1:blast', 1, ChainItemKind::Spell)), true);
        \assert(is_array($plain));
        self::assertArrayNotHasKey('playedBy', $plain, 'ABSENTE tant que le contrôle n’a pas changé');
        self::assertSame(1, ChainItem::fromArray($plain)->playedByIndex(), 'lecture EXACTE d’un 1.67');
    }

    /**
     * Le siège 1 a joué `Blast of Power` sur l'unité du siège 0 ; le siège 0 y répond par `Mystic
     * Reversal`, finalisé au-dessus.
     */
    private function board(bool $withTheirs = true): Boardgame
    {
        $board = Boardgame::newDuel('m-162-t3', 'Alice', 'Bo', rngSeed: 162, firstPlayerIndex: 1);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Battlefield));

        if ($withTheirs) {
            $board->battlefieldAt(0)->units->add(new CardInstance('p1:theirs', self::UNIT, 1, 1, ZoneId::Battlefield));
        }

        $board->chain()->zone->add(new CardInstance('p1:blast', self::BLAST, 1, 1, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p1:blast',
            1,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:mine'],
            origin: ZoneId::Hand,
        ));
        $board->chain()->zone->add(new CardInstance('p0:reversal', self::MYSTIC_REVERSAL, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p0:reversal',
            0,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p1:blast'],
            origin: ZoneId::Hand,
        ));

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::MYSTIC_REVERSAL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
