<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * **740.1.a lue à l'envers et 479.4.b lue sur une passive — `Leona, Zealot`** (ogn-079-298,
 * task-148) : « *Stunned enemy units here have -8 [M], to a minimum of 1 [M]* ».
 *
 * Deux choses que la collecte de `LayersResolver` ne faisait pas : une passive qui descend dans le
 * camp d'EN FACE (`FriendlyGrant` `#un-camp-ennemi`), et une baisse de passive bornée par un
 * plancher relu à chaque passe (`#le-plancher-dune-passive`).
 */
final class EnemyGrantWithAFloorTest extends TestCase
{
    private int $placed = 0;

    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    public function test_leona_compiles_an_enemy_population_with_a_floor(): void
    {
        $raw = json_decode((string) file_get_contents(self::CORPUS . '/ogn-079-298.json'), true);
        self::assertIsArray($raw);
        $ability = $raw['abilities'][1];
        self::assertIsArray($ability);

        $grants = PassiveAbility::friendlyGrantsIn($ability, new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        ));

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->enemyOnly, '740.1.a — « enemy units »');
        self::assertSame(1, $grants[0]->minimum, '479.4.b — « to a minimum of 1 »');
        self::assertSame(8, $grants[0]->grant->amount);
        self::assertSame(TargetState::Stunned, $grants[0]->state);
        self::assertTrue($grants[0]->atSourceLocation, '359.3.f.1 — « here »');
    }

    public function test_a_stunned_enemy_here_loses_up_to_its_might_minus_the_floor(): void
    {
        $game = $this->board();
        $this->place($game, 'leona', 0, 0);
        $big = $this->place($game, 'big', 1, 0);
        $small = $this->place($game, 'small', 1, 0);
        $calm = $this->place($game, 'big', 1, 0);
        $away = $this->place($game, 'big', 1, 1);
        $friend = $this->place($game, 'big', 0, 0);

        foreach ([$big, $small, $away, $friend] as $stunned) {
            $stunned->stun();
        }

        $resolver = $this->resolver();

        self::assertSame(2, $resolver->of($game, $big), '10 − 8');
        self::assertSame(1, $resolver->of($game, $small), '479.4.b — 3 ne descend pas sous 1');
        self::assertSame(10, $resolver->of($game, $calm), '« Stunned »');
        self::assertSame(10, $resolver->of($game, $away), '« here »');
        self::assertSame(10, $resolver->of($game, $friend), '740.1.a — « enemy »');
        self::assertSame(6, $resolver->of($game, $this->place($game, 'leona', 0, 1)), 'la source n’est pas visée');
    }

    private function resolver(): LayersResolver
    {
        return new LayersResolver(new DeclaredCharacteristics(
            ['leona' => 6, 'big' => 10, 'small' => 3],
            friendlyGrantsByCardId: [
                'leona' => [new FriendlyGrant(
                    new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Decrease, null, 8),
                    unitsOnly: true,
                    excludesSource: false,
                    atSourceLocation: true,
                    state: TargetState::Stunned,
                    enemyOnly: true,
                    minimum: 1,
                )],
            ],
        ));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-leona', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'another-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $game;
    }

    private function place(Boardgame $game, string $cardId, int $seat, int $battlefield): CardInstance
    {
        $card = new CardInstance(sprintf('i-%s-%d', $cardId, ++$this->placed), $cardId, $seat, $seat, ZoneId::Battlefield);
        $game->battlefieldAt($battlefield)->units->add($card);

        return $card;
    }
}
