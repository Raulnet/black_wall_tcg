<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **427.1.b.2 / 703 — plusieurs Buffs** (schéma 1.58, task-148) : `Lee Sin, Ascetic` écrit « *I can
 * have any number of buffs* », et le compteur est devenu un entier (`CardInstance` `#un-compteur`).
 */
final class SeveralBuffsTest extends TestCase
{
    public function test_a_unit_granted_the_permission_carries_several_buffs(): void
    {
        $game = Boardgame::newDuel('m-148-lee', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $lee = new CardInstance('p0:lee', 'lee', 0, 0, ZoneId::Base);
        $plain = new CardInstance('p0:plain', 'plain', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($lee);
        $game->player(0)->base->add($plain);

        $printed = new DeclaredCharacteristics(['lee' => 5, 'plain' => 2], grantsByCardId: ['lee' => [new PassiveGrant(
            GrantedPermission::MultipleBuffs,
            unitsOnly: false,
            friendlyOnly: null,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: true,
        )]]);
        $buff = new Buff(new PermissionGrants($printed));

        foreach ([1, 2, 3] as $expected) {
            self::assertTrue($buff->place($game, 0, $lee), '426.1.b.2 — « any number of buffs »');
            self::assertSame($expected, $lee->buffCount());
        }

        self::assertTrue($buff->place($game, 0, $plain));
        self::assertFalse($buff->place($game, 0, $plain), '702.3 — sans la permission, un seul');
        self::assertSame(1, $plain->buffCount());

        self::assertSame(8, (new LayersResolver($printed))->of($game, $lee), '703 — +1 [M] par compteur');

        self::assertTrue($buff->spend($game, 0, $lee));
        self::assertSame(2, $lee->buffCount(), '702.2.b — « a single Buff counter »');
    }

    public function test_the_count_serializes_and_a_legacy_flag_reads_as_one(): void
    {
        $unit = new CardInstance('p0:u', 'lee', 0, 0, ZoneId::Base);
        $unit->placeBuff();
        $unit->placeBuff(mayHaveSeveral: true);

        $payload = $unit->jsonSerialize();
        self::assertSame(2, $payload['buffs']);
        self::assertArrayNotHasKey('buffed', $payload);
        self::assertSame(2, CardInstance::fromArray($payload)->buffCount());

        unset($payload['buffs']);
        self::assertSame(1, CardInstance::fromArray([...$payload, 'buffed' => true])->buffCount(), '1.57 — true vaut UN');
        self::assertSame(0, CardInstance::fromArray([...$payload, 'buffed' => false])->buffCount());

        $this->expectException(\InvalidArgumentException::class);
        CardInstance::fromArray([...$payload, 'buffs' => true]);
    }
}
