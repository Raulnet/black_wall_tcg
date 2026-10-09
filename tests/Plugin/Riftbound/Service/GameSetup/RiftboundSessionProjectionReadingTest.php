<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundUnitState;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce que l'écran lit d'une unité, d'un joueur et du tour** — les projections de la task-177.
 *
 * Toutes dérivées, une seule adossée au schéma (1.71 : le « * » de la 738 et ce que le pas a
 * montré). Chaque test tient une clef que l'écran rend, et la moitié qui pourrait se perdre : une
 * clef servie aux DEUX sièges quand la règle en fait de l'Information Publique.
 */
final class RiftboundSessionProjectionReadingTest extends KernelTestCase
{
    /** `Cithria of Cloudfield` — Might 1, sans rien d'autre. */
    private const CITHRIA = 'ogn-139-298';

    /** `Tianna Crownguard` — « *While I'm at a battlefield, opponents can't score points* ». */
    private const TIANNA = 'sfd-060-221';

    /** `Temporal Portal` — une fenêtre du tour : « *Give the next spell you play this turn [Repeat]* ». */
    private const TEMPORAL_PORTAL = 'sfd-078-221';

    private const BATTLEFIELD = 'ogn-298-298';

    /** 143.1, 703, 142.4.b, 438.3 — une unité blessée et buffée À SA BASE se lit comme ailleurs. */
    public function test_a_unit_at_its_base_serves_its_damage_buffs_printed_might_causes_and_prevent(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p0:cithria', self::CITHRIA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $unit->placeBuff();
        $unit->markDamage(1);
        $board->addActiveEffect(new ActiveEffect('p0:ki', 'p0:cithria', EffectLayer::Ability, ModifierOperation::Prevent, 3, EffectDuration::ThisTurn));

        $served = $this->unitOf($this->project($board, 0)['seats'][0]['permanents'], 'p0:cithria');

        self::assertSame(1, $served['damage'], '143.1 — servi à la Base aussi');
        self::assertTrue($served['buffed']);
        self::assertSame(1, $served['buffs'], '426.1.b.2 — le COMPTE');
        self::assertSame(1, $served['printedMight'], '142.4.b — l’imprimée, que `might` ne dit plus');
        self::assertSame(2, $served['might']);
        self::assertSame(
            [['cause' => 'printed', 'amount' => 1, 'rule' => '142.4.b'], ['cause' => 'buff', 'amount' => 1, 'rule' => '703']],
            $served['mightCauses'],
        );
        self::assertSame(3, $served['prevent'], '437.3 — prévient encore 3');
    }

    /** `RiftboundUnitState` `#les-causes` — un attaché est nommé, le reste des couches ne l'est pas. */
    public function test_the_causes_name_each_attachment_and_leave_the_rest_undecomposed(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p0:cithria', self::CITHRIA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);

        $state = static::getContainer()->get(RiftboundUnitState::class);
        \assert($state instanceof RiftboundUnitState);
        $served = $state->of($board, $unit, 6, [['instanceId' => 'p0:blade', 'cardId' => 'sfd-095-221', 'name' => "Doran's Blade", 'mightBonus' => 2]]);

        self::assertSame(['printed', 'attachment', 'effects'], array_column($served['mightCauses'], 'cause'));
        self::assertSame("Doran's Blade", $served['mightCauses'][1]['source']['name']);
        self::assertSame(3, $served['mightCauses'][2]['amount'], '477 — la différence, jamais une cause inventée');
        self::assertNull($served['prevent'], 'aucun Prevent suivi : `null`, pas 0');
    }

    /** 738 — le « * » du tour courant est STOCKÉ (1.71) ; la file dit les suivants. */
    public function test_an_additional_turn_is_marked_and_the_queue_says_who_follows(): void
    {
        $board = $this->board();
        self::assertSame(['additional' => false, 'queue' => []], $this->turnOf($board));

        $board->insertAdditionalTurn(0);
        self::assertSame(
            ['additional' => false, 'queue' => [['seat' => 0, 'additional' => true], ['seat' => 1, 'additional' => false]]],
            $this->turnOf($board),
            'le tour où Time Warp est joué n’est pas inséré',
        );

        $board->advanceToNextTurn();
        self::assertSame(['additional' => true, 'queue' => [['seat' => 1, 'additional' => false]]], $this->turnOf($board));

        $board->advanceToNextTurn();
        self::assertSame(['additional' => false, 'queue' => []], $this->turnOf($board), 'la file épuisée : régulier');
    }

    /** 473.1 — un Score interdit se sert au siège PRIVÉ, avec sa source ; 108.6.e — le Bannissement aux deux. */
    public function test_a_forbidden_score_and_the_banishment_are_served_to_both_seats(): void
    {
        $board = $this->board();
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:tianna', self::TIANNA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->banishment->add(new CardInstance('p1:warp', 'ogn-122-298', 1, 1, ZoneId::Banishment));

        foreach ([0, 1] as $viewer) {
            $seats = $this->project($board, $viewer)['seats'];
            self::assertSame('score_points', $seats[0]['conditions'][0]['id'] ?? null, 'rule 471.1');
            self::assertSame('Tianna Crownguard', $seats[0]['conditions'][0]['source']['name']);
            self::assertSame([], $seats[1]['conditions'], 'le contrôleur de Tianna marque');
            self::assertSame(1, $seats[1]['banishmentCount']);
            self::assertSame('Time Warp', $seats[1]['banishment'][0]['name'], '108.6.e — public');
        }
    }

    /** 820.1.c — une fenêtre du tour se sert au siège qui la tient, par son identifiant. */
    public function test_a_turn_window_is_served_on_its_controller(): void
    {
        $this->skipWithoutArtifacts();
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);
        $delayed = $compiler->compileAbility(self::TEMPORAL_PORTAL, 0)->effect?->steps[0]->effect;
        self::assertInstanceOf(DelayedInstruction::class, $delayed);

        $board = $this->board();
        $board->addDelayedAbility(0, new EffectAddress(self::TEMPORAL_PORTAL, abilityIndex: 0), 0, $delayed->window, $delayed->quantifier);

        $seats = $this->project($board, 1)['seats'];
        self::assertSame(
            [['id' => 'grants_repeat', 'rule' => '820.1.c', 'source' => ['instanceId' => null, 'cardId' => self::TEMPORAL_PORTAL, 'name' => 'Temporal Portal']]],
            $seats[0]['conditions'],
        );
        self::assertSame([], $seats[1]['conditions']);
    }

    /** 425.1 / 428 — ce que le pas a montré voyage dans SON payload, et jamais dans celui d'après. */
    public function test_what_a_step_showed_is_served_once_then_forgotten(): void
    {
        $board = $this->board();
        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::CITHRIA, 0, 0, ZoneId::MainDeck));
        $board->emit(new EmittedEvent(GameEvent::Reveal, 0, null, ['p0:top']));

        $shown = $this->project($board, 1)['shown'];
        self::assertSame('reveal', $shown[0]['kind']);
        self::assertSame('424.1', $shown[0]['rule']);
        self::assertSame('Cithria of Cloudfield', $shown[0]['cards'][0]['name'], '424.1 — « to all players »');

        $reloaded = Boardgame::fromArray($this->state($board));
        self::assertNotSame([], $reloaded->shownByTheStep(), 'relu : le pas qui l’a écrit');
        self::assertArrayNotHasKey('shownThisStep', $this->state($reloaded), 'le pas suivant ne le reporte pas');
    }

    /** 144 — une unité que SEULE sa restriction empêche de bouger porte un `move` grisé, avec son motif. */
    public function test_a_unit_forbidden_to_move_carries_a_greyed_move_gesture(): void
    {
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:cithria', self::CITHRIA, 0, 0, ZoneId::Base));
        $board->addActiveEffect(new ActiveEffect(null, 'p0:cithria', EffectLayer::Ability, ModifierOperation::RestrictPermission, 0, EffectDuration::ThisTurn, permission: RestrictedPermission::Move));

        $served = $this->unitOf($this->project($board, 0)['seats'][0]['permanents'], 'p0:cithria');
        $move = array_values(array_filter($served['gestures'], static fn (array $g): bool => $g['kind'] === 'move'));

        self::assertCount(1, $move);
        self::assertSame('144', $move[0]['rule']);
        self::assertSame(['layer' => 'restricted', 'reason' => 'move_forbidden', 'rule' => '144', 'detail' => null], $move[0]['unavailable']);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-177', 'Alice', 'Bo', rngSeed: 177, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    /** @return array<string, mixed> */
    private function turnOf(Boardgame $board): array
    {
        $turn = $this->project($board, 0)['turn'];

        return ['additional' => $turn['additional'], 'queue' => $turn['queue']];
    }

    /**
     * @param list<array<string, mixed>> $cards
     *
     * @return array<string, mixed>
     */
    private function unitOf(array $cards, string $instanceId): array
    {
        foreach ($cards as $card) {
            if (($card['instanceId'] ?? null) === $instanceId) {
                return $card;
            }
        }

        self::fail(sprintf('"%s" n’est pas servi.', $instanceId));
    }

    /** @return array<string, mixed> */
    private function state(Boardgame $board): array
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return $state;
    }

    /** @return array<string, mixed> */
    private function project(Boardgame $board, int $viewer): array
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        return $projection->project(new GameSession(), (new GameSnapshot())->setSequence(0)->setState($this->state($board)), $viewer);
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::TEMPORAL_PORTAL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
