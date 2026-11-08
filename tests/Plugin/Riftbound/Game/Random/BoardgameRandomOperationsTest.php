<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Random;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use App\Plugin\Riftbound\Game\Random\RandomOperation;
use App\Plugin\Riftbound\Game\Random\RandomOperations;
use App\Plugin\Riftbound\Game\Random\SeededRandomOperations;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSetupResult;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Task 3.5 — le `Boardgame` et la mise en place délèguent leurs opérations aléatoires au contrat
 * {@see RandomOperations}, et **rien n'a bougé** pour une partie seedée.
 *
 * La fixture `fixtures/seeded-setup-42.json` est le JSON d'une mise en place seedée (graine 42, les
 * deux sièges recyclant deux cartes au Mulligan : les flux 114, 115, 487.5 et 417.5 y passent tous)
 * écrit par le code d'AVANT le câblage, sur `main` `95891df7`. Le test le rejoue et le compare octet
 * pour octet : le schéma 1.106 ne change pas, et une partie seedée tire ce qu'elle tirait.
 *
 * **Chaque test tourne dans son propre processus, mesuré** : dans `make test SUITE=engine` en un seul
 * processus, cette classe présente fait mourir la suite en segfault (`Error 139`, parfois
 * `zend_mm_heap corrupted`) ~1 500 tests plus loin, pendant `PlaysEverythingTest` ; la suite sans elle
 * est verte (3 914 tests), elle-même et `PlaysEverythingTest` seules aussi. Aucun état laissé par le test
 * n'a été trouvé — voir la fiche 3.5, écart n°1.
 */
#[RunTestsInSeparateProcesses]
final class BoardgameRandomOperationsTest extends TestCase
{
    private const FIXTURE = __DIR__.'/fixtures/seeded-setup-42.json';

    public function testASeededSetupWritesTheSnapshotItWroteBeforeTheWiring(): void
    {
        $payload = json_encode($this->seededSetup()->game, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n";

        if (!is_file(self::FIXTURE)) {
            file_put_contents(self::FIXTURE, $payload);
            self::markTestIncomplete('Fixture écrite : elle se produit sur le code d’avant le câblage, jamais après.');
        }

        self::assertSame(file_get_contents(self::FIXTURE), $payload);
    }

    /**
     * `fromArray()` reconstruit le seedé AVEC les compteurs consommés : la partie reprise tire ce que
     * la partie ininterrompue tire, et son snapshot est le même octet pour octet.
     */
    public function testARestoredGameDrawsWhatTheUninterruptedOneDraws(): void
    {
        $game = $this->seededSetup()->game;
        $payload = json_encode($game, JSON_THROW_ON_ERROR);
        $restored = Boardgame::fromArray(json_decode($payload, true, 512, JSON_THROW_ON_ERROR));

        self::assertSame($payload, json_encode($restored, JSON_THROW_ON_ERROR));
        self::assertInstanceOf(SeededRandomOperations::class, $restored->random());

        $operation = RandomOperation::Recycle->qualified(PerformMulligan::REASON, 0);
        self::assertSame(
            $this->instanceIds($game->random()->shuffle($operation, $game->player(0)->hand->cards())),
            $this->instanceIds($restored->random()->shuffle($operation, $restored->player(0)->hand->cards())),
            'la seconde occurrence de recycle:mulligan:0 est la même des deux côtés',
        );
        self::assertSame($game->rngOperationCounts(), $restored->rngOperationCounts());
        self::assertSame(2, $restored->rngOperationCounts()[$operation]);
    }

    public function testRandomizerForIsTheSeededStream(): void
    {
        $game = Boardgame::newDuel('m', 'a', 'b', rngSeed: 7);

        self::assertSame(
            (new SeededRandomOperations(7))->randomizer('x')->getInt(0, 1000),
            $game->randomizerFor('x')->getInt(0, 1000),
        );
        self::assertSame(['x' => 1], $game->rngOperationCounts());
    }

    public function testASourceAndSeededCountsTogetherAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Boardgame::newDuel('m', 'a', 'b', 7, 0, ['turn_order' => 1], new SeededRandomOperations(7));
    }

    /**
     * La source de pioche déclarée : chaque deck dans l'ordre écrit (le dessus est la fin de la
     * liste, `Draw::fromMainDeck()`), l'ordre du tour et le champ de bataille aux index écrits.
     */
    public function testADeclaredSetupDealsExactlyTheWrittenOrder(): void
    {
        $orders = [];
        $codes = [];
        foreach ([0, 1] as $seat) {
            $main = array_reverse($this->ids('main', $seat, 39));
            $rune = array_reverse([...$this->ids('rune-fury', $seat, 6), ...$this->ids('rune-calm', $seat, 6)]);
            $orders[RandomOperation::ShuffleMain->qualified($seat)] = $main;
            $orders[RandomOperation::ShuffleRune->qualified($seat)] = $rune;
            foreach ([...$main, ...$rune] as $id) {
                $codes[$id] = $id;
            }
        }
        $picks = [
            RandomOperation::TurnOrder->qualified() => 1,
            RandomOperation::Battlefield->qualified(0) => 2,
            RandomOperation::Battlefield->qualified(1) => 0,
        ];

        $result = $this->gameSetup()->setUp(
            'm-declared',
            null,
            $this->buildDeck(0),
            $this->buildDeck(1),
            random: new DeclaredRandomOperations($orders, $picks, $codes),
        );
        $game = $result->game;

        self::assertSame(1, $game->firstPlayerIndex(), '115 : l’index écrit');
        self::assertSame([0 => 'field-0-2', 1 => 'field-1-0'], $result->selectedBattlefields, '487.5');
        foreach ([0, 1] as $seat) {
            $player = $game->player($seat);
            $main = $orders[RandomOperation::ShuffleMain->qualified($seat)];
            self::assertSame(array_slice($main, 0, 35), $this->cardIds($player->mainDeck->cards()), '114');
            self::assertSame(array_reverse(array_slice($main, 35)), $this->cardIds($player->hand->cards()), '116');
            self::assertSame(
                $orders[RandomOperation::ShuffleRune->qualified($seat)],
                $this->cardIds($player->runeDeck->cards()),
                '114 : le Rune Deck, séparément',
            );
        }

        self::assertSame([], $game->rngOperationCounts(), 'B1 : rien de déclaré n’entre dans un snapshot');
    }

    public function testADeclaredGameHasNoRandomizer(): void
    {
        $game = Boardgame::newDuel('m', 'a', 'b', null, random: new DeclaredRandomOperations([], [], []));

        $this->expectException(\LogicException::class);
        $game->randomizerFor(RandomOperation::Recycle->qualified('look', 0));
    }

    private function seededSetup(): RiftboundSetupResult
    {
        return $this->gameSetup()->setUp(
            'm-fixture',
            42,
            $this->buildDeck(0),
            $this->buildDeck(1),
            mulliganPolicies: [0 => new DeclaredMulliganPolicy([0, 1]), 1 => new DeclaredMulliganPolicy([2, 3])],
        );
    }

    private function gameSetup(): RiftboundGameSetup
    {
        return new RiftboundGameSetup(
            new RiftboundDeckCompositionBuilder(),
            new MulliganViewFactory(),
            new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
            new Draw(),
        );
    }

    /** @return list<string> */
    private function ids(string $prefix, int $seat, int $count): array
    {
        return array_map(
            static fn (int $i): string => sprintf('%s-%d-%02d', $prefix, $seat, $i),
            range(0, $count - 1),
        );
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<string>
     */
    private function cardIds(array $cards): array
    {
        return array_map(static fn (CardInstance $card): string => $card->cardId, $cards);
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<string>
     */
    private function instanceIds(array $cards): array
    {
        return array_map(static fn (CardInstance $card): string => $card->instanceId, $cards);
    }

    /** Une carte distincte par exemplaire, pour qu'un ordre déclaré se lise carte par carte. */
    private function buildDeck(int $seat): Deck
    {
        $deck = (new Deck())->setName("Test deck {$seat}")->setGame((new Game())->setSlug('riftbound'));
        foreach ($this->ids('main', $seat, 39) as $id) {
            $this->add($deck, 'main', $id);
        }
        foreach (['fury', 'calm'] as $domain) {
            foreach ($this->ids("rune-{$domain}", $seat, 6) as $id) {
                $this->add($deck, 'rune', $id, $domain);
            }
        }
        for ($i = 0; $i < 3; ++$i) {
            $this->add($deck, 'battlefield', "field-{$seat}-{$i}");
        }
        $this->add($deck, 'legend', "legend-{$seat}");
        $this->add($deck, 'champion', "champion-{$seat}");

        return $deck;
    }

    private function add(Deck $deck, string $section, string $originId, ?string $domain = null): void
    {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }
        $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity(1)->setSection($section));
    }
}
