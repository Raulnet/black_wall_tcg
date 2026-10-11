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
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-162, T3 ; task-226, RUP5** — `Mystic Reversal` (191.3 / 751 / 752.1 / 753 / 753.2 / 753.3 / 754 / 755 : « *Gain control of a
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
        self::assertContains(RiftboundTargetActions::actionId(0, 'p0:mine'), $ids, 'rule 753 : l’ancienne cible est une candidate');
        self::assertSame([], array_filter($ids, static fn (string $id): bool => str_ends_with($id, ':keep')), 'rule 753 : tout se refait, rien ne se garde');

        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p1:theirs'), $this->base($board));
        self::assertTrue($this->action()->resumableResolution($board));
        self::assertSame(['p1:theirs'], self::chosen($board), 'rule 754 : la nouvelle cible crie');
        $this->action()->resumeResolution($board);
        self::assertCount(1, $board->chain()->items(), 'Mystic Reversal a fini');

        $this->action()->resolve($board);

        self::assertTrue($board->player(1)->trash->contains('p1:theirs'), 'rule 429 : la nouvelle cible');
        self::assertSame('battlefield:0', $board->locationOf('p0:mine'));
        self::assertTrue($board->player(1)->trash->contains('p1:blast'), 'rule 359.3.d : au Trash de son PROPRIÉTAIRE');
    }

    /**
     * **Réécrit par la task-226** — il s'appelait `test_keeping_the_former_target_is_a_new_choice_of_nothing`
     * et répondait `target:0:keep` (l'ancienne 753, « *any subset* »). RUP5 : tout se refait, et rechoisir
     * l'ancienne cible est un choix de cible comme un autre — qui crie `chosen` (754).
     */
    public function test_rechoosing_the_former_target_is_a_choice_and_it_is_announced(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->resolve($board);
        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p0:mine'), $this->base($board));

        self::assertSame(['p0:mine'], self::chosen($board), 'rule 754 : même si elle visait déjà cet objet');
        $this->action()->resumeResolution($board);
        $this->action()->resolve($board);

        self::assertTrue($board->player(0)->trash->contains('p0:mine'), 'rule 753 : la même cible, rechoisie');
        self::assertSame('battlefield:0', $board->locationOf('p1:theirs'));
    }

    /**
     * **Réécrit par la task-226** — il s'appelait `test_a_rank_with_no_other_legal_target_is_kept_without_a_question`
     * (« *gardé* », l'ancienne 753.2). RUP5 : la seule candidate légale est REchoisie d'office (355.10.d.2), et le
     * choix crie (754).
     */
    public function test_the_former_target_alone_legal_is_rechosen_without_a_question_and_announced(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(withTheirs: false);
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 355.10.d.2 : une seule réponse, aucune question');
        self::assertSame('p0:mine', $board->chain()->items()[0]->choice(ChainItem::TARGET_CHOICE_PREFIX . ':0'));
        self::assertSame(['p0:mine'], self::chosen($board), 'rule 754 : rechoisie, elle crie');
    }

    /**
     * **753.2 (task-226, ⚖️ n°1 en A)** — la cible d'origine a quitté le Board et rien d'autre n'est légal :
     * l'instruction de nouveaux choix est NIÉE, l'item garde ses choix tels quels, rien ne crie.
     */
    public function test_no_legal_choice_negates_the_new_choices_and_the_item_keeps_its_own(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(withTheirs: false, withMine: false);
        $this->action()->resolve($board);

        $blast = $board->chain()->items()[0];
        self::assertNull($board->suspendedResolution(), 'rule 753.2 : aucune question');
        self::assertSame(0, $blast->controllerIndex, 'rule 191.3 : le contrôle a changé quand même');
        self::assertSame('p0:mine', $blast->choice(ChainItem::TARGET_CHOICE_PREFIX . ':0'), 'rule 753.2 : l’item garde ses choix');
        self::assertSame([], self::chosen($board), 'rule 754 : aucun nouveau choix, aucun cri');
        self::assertCount(1, $board->chain()->items(), 'Mystic Reversal a fini');
    }

    /**
     * **753.3 (task-226)** — une carte jouée depuis la face cachée garde sa borne (811.1.d.2) : ses nouveaux choix
     * se font parmi les objets du Battlefield d'où elle a été jouée.
     */
    public function test_a_spell_played_from_facedown_keeps_its_battlefield_for_the_new_choices(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(facedown: true);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:near', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:far', self::UNIT, 1, 1, ZoneId::Battlefield));
        $this->action()->resolve($board);

        $ids = array_column($this->action()->pendingTargets($board), 'id');
        self::assertContains(RiftboundTargetActions::actionId(0, 'p1:near'), $ids);
        self::assertContains(RiftboundTargetActions::actionId(0, 'p0:mine'), $ids);
        self::assertNotContains(RiftboundTargetActions::actionId(0, 'p1:far'), $ids, 'rule 753.3 : la borne de la 811.1.d.2 tient');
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
    private function board(bool $withTheirs = true, bool $withMine = true, bool $facedown = false): Boardgame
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
        if ($withMine) {
            $board->battlefieldAt(0)->units->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Battlefield));
        }

        if ($withTheirs) {
            $board->battlefieldAt(0)->units->add(new CardInstance('p1:theirs', self::UNIT, 1, 1, ZoneId::Battlefield));
        }

        $board->chain()->zone->add(new CardInstance('p1:blast', self::BLAST, 1, 1, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p1:blast',
            1,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:mine'] + ($facedown ? ['location' => 'battlefield:0'] : []),
            origin: $facedown ? ZoneId::FacedownZone : ZoneId::Hand,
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

    /**
     * 754 — les objets sur lesquels un `chosen` attend d'être lu.
     *
     * @return list<string>
     */
    private static function chosen(Boardgame $board): array
    {
        return array_values(array_map(
            static fn (EmittedEvent $event): string => (string) $event->sourceInstanceId,
            array_filter($board->pendingEvents(), static fn (EmittedEvent $event): bool => $event->event === GameEvent::Chosen),
        ));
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
