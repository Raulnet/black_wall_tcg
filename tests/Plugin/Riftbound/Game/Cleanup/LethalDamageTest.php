<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\LethalDamage;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectHasLethalDamage;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **142.4.b — une définition des Lethal Damage, deux lecteurs** (task-144,
 * {@see LethalDamage} `#un-seul-lecteur`) : le Cleanup (323.4) et « *If this kills it* ».
 */
final class LethalDamageTest extends TestCase
{
    private const UNIT = 'a-unit';

    /** Atteindre la Might COURANTE tue ; rester en dessous non. */
    public function test_damage_reaching_the_might_is_lethal(): void
    {
        [$game, $unit, $might] = $this->board(3);

        $unit->markDamage(2);
        self::assertFalse(LethalDamage::isMarkedOn($might, $game, $unit));

        $unit->markDamage(1);
        self::assertTrue(LethalDamage::isMarkedOn($might, $game, $unit), 'rule 142.4.b');
    }

    /** **« *a non-zero amount* »** — une unité à 0 Might et 0 dégât ne meurt pas d'exister. */
    public function test_zero_damage_is_never_lethal(): void
    {
        [$game, $unit, $might] = $this->board(0);

        self::assertFalse(LethalDamage::isMarkedOn($might, $game, $unit), 'rule 142.4.b');
    }

    /** **Le prédicat lit la MÊME définition**, sur l'objet que le rang lié nomme. */
    public function test_the_predicate_reads_the_same_definition(): void
    {
        [$game, $unit, $might] = $this->board(3);
        $predicate = new BoundObjectHasLethalDamage($might);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, $unit->instanceId));
        $unit->markDamage(3);
        self::assertTrue($predicate->isSatisfiedBy($game, 0, $unit->instanceId), 'rule 323.5');
        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'un sujet absent répond non');
        self::assertFalse($predicate->isSatisfiedBy($game, 0, 'gone'), 'rule 124.1');
    }

    /** @return array{Boardgame, CardInstance, LayersResolver} */
    private function board(int $might): array
    {
        $game = Boardgame::newDuel('m-lethal', 'Alice', 'Bo', rngSeed: 144);
        $game->setBattlefields([new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield))]);
        $unit = new CardInstance('p1:unit', self::UNIT, 1, 1, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($unit);

        return [$game, $unit, new LayersResolver(new DeclaredCharacteristics([self::UNIT => $might]))];
    }
}
