<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Evaluation\Term;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StockReader;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Un jeton unité est une unité pour les faits publics** (task E3/1.1.1) — 185, 440.2.
 *
 * Un jeton que le corpus ne décrit pas (`token:{nom}:{types}:{might}`) est posé sur une position réelle de
 * `PlayedSessionFixture` (Lux contre Garen, graine 38, rang 50), à la Base puis à un Battlefield, et la projection
 * de l'ADVERSAIRE est relue par `PublicFactsReader` et `StockReader` : un jeton unité compte dans `base_units` et
 * `might`, ou dans `battlefield_units` et `battlefield_might` ; un jeton Gear ne compte dans aucun stock d'unités.
 * La projection lui servait `types: []` à la Base, et la Base ne comptait que `types` ∋ `unit`
 * (`RiftboundBaseView` `#un-jeton-sur-le-plateau`).
 */
final class ProjectionTokenUnitTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;
    private const RANK = 50;
    private const MECH = 'token:mech:unit:3';
    private const GEAR = 'token:widget:gear:none';
    private const UNIT_STOCKS = [
        'base_units', 'might', 'battlefield_units:0', 'battlefield_might:0',
        'battlefield_units:1', 'battlefield_might:1',
    ];

    public function testAUnitTokenAtTheBaseCountsInBaseUnitsAndMight(): void
    {
        [$before, $after, $mask] = $this->stocksWith(self::MECH, self::mech(), null);

        self::assertSame(['unit'], self::entry($mask, 't9:token')['types']);
        self::assertSame(self::value($before, 'base_units') + 1, self::value($after, 'base_units'));
        self::assertSame(self::value($before, 'might') + 3, self::value($after, 'might'));
    }

    public function testAUnitTokenAtABattlefieldCountsThere(): void
    {
        [$before, $after, $mask] = $this->stocksWith(self::MECH, self::mech(), 0);

        self::assertSame(['unit'], self::entry($mask, 't9:token')['types']);
        self::assertSame(self::value($before, 'battlefield_units:0') + 1, self::value($after, 'battlefield_units:0'));
        self::assertSame(self::value($before, 'battlefield_might:0') + 3, self::value($after, 'battlefield_might:0'));
        self::assertSame(self::value($before, 'might') + 3, self::value($after, 'might'));
        self::assertSame(self::value($before, 'base_units'), self::value($after, 'base_units'));
    }

    public function testAGearTokenCountsInNoUnitStock(): void
    {
        foreach ([null, 0] as $battlefield) {
            [$before, $after, $mask] = $this->stocksWith(self::GEAR, self::gear(), $battlefield);
            $where = null === $battlefield ? 'base' : 'battlefield';

            self::assertSame(['gear'], self::entry($mask, 't9:token')['types'], $where);
            foreach (self::UNIT_STOCKS as $stock) {
                self::assertSame(self::value($before, $stock), self::value($after, $stock), $where . ' ' . $stock);
            }
        }
    }

    /**
     * Les stocks du siège 0 lus dans la projection du siège 1, sans puis avec le jeton.
     *
     * @return array{0: array<string, Term>, 1: array<string, Term>, 2: array<string, mixed>}
     */
    private function stocksWith(string $cardId, DeclaredTokenCharacteristics $declared, ?int $battlefield): array
    {
        $session = $this->playedSession(self::STEPS);
        $original = $this->snapshotAt($session, self::RANK);
        $mask = $this->projection()->project(
            $session,
            $this->withToken($session, $original, $cardId, $declared, $battlefield),
            1,
        );
        $reader = new PublicFactsReader();
        $stocks = new StockReader();

        return [
            $stocks->read($reader->read($this->projection()->project($session, $original, 1)), 0),
            $stocks->read($reader->read($mask), 0),
            $mask,
        ];
    }

    /** Le snapshot rejoué avec un jeton du siège 0 à sa Base (`null`) ou au Battlefield donné, non persisté. */
    private function withToken(
        GameSession $session,
        GameSnapshot $original,
        string $cardId,
        DeclaredTokenCharacteristics $declared,
        ?int $battlefield,
    ): GameSnapshot {
        /** @var array<string, mixed> $state */
        $state = json_decode((string) json_encode($original->getState()), true);
        $board = Boardgame::fromArray($state);
        $token = new CardInstance(
            't9:' . $cardId,
            $cardId,
            0,
            0,
            null === $battlefield ? ZoneId::Base : ZoneId::Battlefield,
            isToken: true,
            declared: $declared,
        );
        if (null === $battlefield) {
            $board->player(0)->base->add($token);
        } else {
            $board->battlefieldAt($battlefield)->units->add($token);
        }

        /** @var array<string, mixed> $written */
        $written = json_decode((string) json_encode($board), true);

        return (new GameSnapshot())
            ->setSession($session)
            ->setSequence($original->getSequence())
            ->setState($written)
            ->setSchemaVersion($original->getSchemaVersion())
            ->setTurnNumber($original->getTurnNumber());
    }

    /**
     * @param array<string, mixed> $mask
     *
     * @return array<string, mixed>
     */
    private static function entry(array $mask, string $prefix): array
    {
        $entries = [];
        foreach ($mask['seats'] as $seat) {
            $entries = [...$entries, ...$seat['permanents']];
        }
        foreach ($mask['battlefields'] as $battlefield) {
            $entries = [...$entries, ...$battlefield['units']];
        }
        foreach ($entries as $entry) {
            if (str_starts_with((string) ($entry['instanceId'] ?? ''), $prefix)) {
                return $entry;
            }
        }

        self::fail('the token is served by the projection');
    }

    /** @param array<string, Term> $terms */
    private static function value(array $terms, string $name): mixed
    {
        self::assertArrayHasKey($name, $terms);

        return $terms[$name]->value;
    }

    private static function mech(): DeclaredTokenCharacteristics
    {
        return new DeclaredTokenCharacteristics(['unit'], 3, ['mech']);
    }

    private static function gear(): DeclaredTokenCharacteristics
    {
        return new DeclaredTokenCharacteristics(['gear'], null);
    }

    private function projection(): RiftboundSessionProjection
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        return $projection;
    }
}
