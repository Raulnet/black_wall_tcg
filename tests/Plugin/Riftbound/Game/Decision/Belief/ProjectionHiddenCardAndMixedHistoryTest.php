<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce que la projection masquée fait d'une carte cachée, et un historique qui mêle deux projections** (task E3/3.1).
 *
 * ```
 * 811.1.b  … hide this facedown at a battlefield you control …
 * 107.3.f  Facedown Zones are Public Zones, though facedown cards located there are Private.
 * ```
 *
 * La carte cachée est posée sur une position réelle de `PlayedSessionFixture` (Lux contre Garen, graine 38, rang 50) :
 * la projection de l'ADVERSAIRE ne sert que `facedown.count` — ni l'instance, ni une Might —, et `PublicFacts` la
 * compte dans `hiddenAt` sans entrée `unitMight` ; celle du CONTRÔLEUR sert l'instance, la carte et le tour, jamais
 * une Might (`RiftboundBattlefieldView::describeFacedown()`, `#decrire-la-facedown-zone`).
 *
 * L'historique mêlé est le même historique réel dont l'avant-dernier pas a perdu `might` et `exhausted` — la forme
 * d'une projection qui ne les servirait pas : la lecture rend `null`, puis la valeur (`PublicFactsReader.php#non-servi`).
 */
final class ProjectionHiddenCardAndMixedHistoryTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;
    private const RANK = 50;
    private const HIDDEN = 'p0:hidden:3-1';

    public function testTheOpponentSeesTheCountAndNothingOfTheHiddenCard(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->withHiddenCard($session, $this->snapshotAt($session, self::RANK))[0];
        $mask = $this->projection()->project($session, $snapshot, 1);

        self::assertSame(['count' => 1], $mask['battlefields'][0]['facedown']);
        self::assertStringNotContainsString(self::HIDDEN, (string) json_encode($mask));

        $before = (new PublicFactsReader())->read(
            $this->projection()->project($session, $this->snapshotAt($session, self::RANK), 1),
        )->seat(0);
        $after = (new PublicFactsReader())->read($mask)->seat(0);

        self::assertContains(0, $after->hiddenAt);
        self::assertNotContains(0, $before->hiddenAt);
        self::assertArrayNotHasKey(self::HIDDEN, $after->unitMight);
        // la carte cachée n'ajoute AUCUNE entrée de Might, ni nommée ni anonyme (`?b.n`)
        self::assertSame($before->unitMight, $after->unitMight);
        self::assertSame($before->unitBattlefields, $after->unitBattlefields);
        self::assertSame($before->units, $after->units);
    }

    public function testTheControllerSeesItsHiddenCardWithoutAMight(): void
    {
        $session = $this->playedSession(self::STEPS);
        [$snapshot, $cardId] = $this->withHiddenCard($session, $this->snapshotAt($session, self::RANK));
        $mask = $this->projection()->project($session, $snapshot, 0);

        $facedown = $mask['battlefields'][0]['facedown'];
        self::assertSame(1, $facedown['count']);
        self::assertCount(1, $facedown['cards']);
        self::assertSame(self::HIDDEN, $facedown['cards'][0]['instanceId']);
        self::assertSame($cardId, $facedown['cards'][0]['cardId']);
        self::assertArrayNotHasKey('might', $facedown['cards'][0]);

        $own = (new PublicFactsReader())->read($mask)->seat(0);
        self::assertContains(0, $own->hiddenAt);
        self::assertArrayNotHasKey(self::HIDDEN, $own->unitMight);
    }

    public function testAMixedHistoryReadsNullThenTheValue(): void
    {
        $session = $this->playedSession(self::STEPS);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);
        $real = $histories->forSeat($session, 0, self::RANK);
        $previous = $real->steps[\count($real->steps) - 2];

        $history = new PublicHistory(0, [
            new PublicStep($previous->rank, self::withoutMightAndExhausted($previous->projection)),
            $real->last(),
        ]);

        $reader = new PublicFactsReader();
        $old = $reader->read($history->steps[0]->projection);
        $new = $reader->read($history->last()->projection);
        $places = 0;
        foreach ($new->seatIndexes() as $seat) {
            $where = sprintf('seat %d', $seat);
            foreach ($old->seat($seat)->unitMight as $might) {
                self::assertNull($might, $where);
            }
            foreach ($old->seat($seat)->runeStates as $state) {
                self::assertNull($state, $where);
            }
            self::assertNotContains(null, $new->seat($seat)->unitMight, $where);
            self::assertNotContains(null, $new->seat($seat)->runeStates, $where);
            self::assertNotSame([], $old->seat($seat)->runes, $where);
            self::assertNull($old->seat($seat)->readyRunes(), $where);
            self::assertIsInt($new->seat($seat)->readyRunes(), $where);
            foreach (array_unique($old->seat($seat)->unitBattlefields) as $battlefield) {
                self::assertNull($old->seat($seat)->mightAt($battlefield), $where);
                self::assertIsInt($new->seat($seat)->mightAt($battlefield), $where);
                ++$places;
            }
        }
        // le test porte sur au moins un lieu occupé, pas sur des sommes de zéro unité
        self::assertGreaterThan(0, $places);
    }

    /**
     * Le snapshot `$original` rejoué avec une carte de la main du siège 0 cachée au Battlefield 0, qu'il contrôle
     * (811.1.b, 107.3.c) — une copie non persistée ; la partie n'avance pas, donc le Cleanup ne la révèle pas.
     *
     * @return array{0: GameSnapshot, 1: string}
     */
    private function withHiddenCard(GameSession $session, GameSnapshot $original): array
    {
        /** @var array<string, mixed> $state */
        $state = json_decode((string) json_encode($original->getState()), true);
        $board = Boardgame::fromArray($state);
        $hand = $board->player(0)->hand->cards();
        self::assertNotSame([], $hand, 'le siège 0 a une carte à cacher au rang 50');
        $cardId = $hand[0]->cardId;

        $battlefield = $board->battlefieldAt(0);
        self::assertSame(0, $battlefield->facedownZone->count());
        $battlefield->setController(0);
        $hidden = new CardInstance(self::HIDDEN, $cardId, 0, 0, ZoneId::FacedownZone);
        $hidden->markHiddenAt($board->turnNumber());
        $battlefield->facedownZone->add($hidden);

        /** @var array<string, mixed> $written */
        $written = json_decode((string) json_encode($board), true);
        $snapshot = (new GameSnapshot())
            ->setSession($session)
            ->setSequence($original->getSequence())
            ->setState($written)
            ->setSchemaVersion($original->getSchemaVersion())
            ->setTurnNumber($original->getTurnNumber());

        return [$snapshot, $cardId];
    }

    /**
     * La projection telle qu'un contrat qui ne servait ni `might` ni `exhausted` l'aurait écrite.
     *
     * @param array<mixed> $projection
     *
     * @return array<mixed>
     */
    private static function withoutMightAndExhausted(array $projection): array
    {
        unset($projection['might'], $projection['exhausted']);
        foreach ($projection as $key => $value) {
            if (\is_array($value)) {
                $projection[$key] = self::withoutMightAndExhausted($value);
            }
        }

        return $projection;
    }

    private function projection(): RiftboundSessionProjection
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        return $projection;
    }
}
