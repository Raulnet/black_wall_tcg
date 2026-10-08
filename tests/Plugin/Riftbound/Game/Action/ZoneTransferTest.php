<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TrashReplacement;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **369.1 / 370.1.b — le passage obligé vers le Trash** (task-202, `ZoneTransfer` `#vers-le-trash`).
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | une carte qui irait au Trash de son propriétaire part au Bannissement, crié et noté | 370.1.b, 427, 427.3 |
 * | une carte qui vient du Main Deck n'est pas remplacée (« *other than your Main Deck* ») | 440.1, 370.1 |
 * | la source n'agit que sur le Trash de son contrôleur (« *your trash* ») | 127.1 |
 * | la source qui part elle-même au Trash s'applique à sa propre arrivée | 370.4 |
 * | un appelant qui passe un autre Trash que celui du propriétaire LÈVE | 127.1, 359.3.d |
 * | aucun site de `Game/` ne pose une carte au Trash sans passer ici | `#vers-le-trash` |
 */
final class ZoneTransferTest extends TestCase
{
    private const SOURCE = 'ven-022-166';

    public function test_a_discarded_card_is_banished_instead_while_the_source_is_on_the_board(): void
    {
        $game = $this->board();
        $source = $this->source($game, 0);
        $card = $this->inHand($game, 0);

        (new Discard($this->zones()))->fromHand($game, 0, $card->instanceId);

        self::assertSame(ZoneId::Banishment, $card->zone(), 'rule 370.1.b : banish it instead');
        self::assertSame(0, $game->player(0)->trash->count(), 'rien n’entre au Trash');
        self::assertSame(1, $game->player(0)->banishment->count());
        self::assertSame($source->instanceId, $card->banishedBy(), 'rule 427.3 : banni par la source');

        $events = array_map(static fn ($event): GameEvent => $event->event, $game->drainEvents());
        self::assertSame([GameEvent::Banish, GameEvent::CardDiscarded], $events, '427 : le Bannissement est crié');
    }

    public function test_a_card_from_the_main_deck_still_goes_to_the_trash(): void
    {
        $game = $this->board();
        $this->source($game, 0);
        $card = new CardInstance('p0:deck:0', 'ogn-175-298', 0, 0, ZoneId::MainDeck);
        $game->player(0)->mainDeck->add($card);
        $game->player(0)->mainDeck->remove($card->instanceId);

        $this->zones()->into($game, $card, ZoneId::Trash, $game->player(0)->trash);

        self::assertSame(ZoneId::Trash, $card->zone(), '« from anywhere other than your Main Deck »');
    }

    public function test_the_source_only_replaces_its_controllers_trash(): void
    {
        $game = $this->board();
        $this->source($game, 0);
        $card = $this->inHand($game, 1);

        (new Discard($this->zones()))->fromHand($game, 1, $card->instanceId);

        self::assertSame(ZoneId::Trash, $card->zone(), 'rule 127.1 : « your trash »');
    }

    public function test_the_source_leaving_for_the_trash_replaces_its_own_arrival(): void
    {
        $game = $this->board();
        $source = $this->source($game, 0);
        $game->player(0)->base->remove($source->instanceId);

        $this->zones()->into($game, $source, ZoneId::Trash, $game->player(0)->trash);

        self::assertSame(ZoneId::Banishment, $source->zone(), 'rule 370.4');
    }

    public function test_a_caller_that_passes_another_trash_is_refused(): void
    {
        $game = $this->board();
        $card = $this->inHand($game, 0);
        $game->player(0)->hand->remove($card->instanceId);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 127.1');

        (new ZoneTransfer())->into($game, $card, ZoneId::Trash, $game->player(1)->trash);
    }

    /**
     * Le `grep` que `#vers-le-trash` promet : une arrivée au Trash écrite à la main contournerait le
     * Replacement, sans qu'une ligne ne plante.
     */
    public function test_no_site_of_the_engine_places_a_card_in_a_trash_by_itself(): void
    {
        $root = dirname(__DIR__, 5).'/src/Plugin/Riftbound/Game';
        $offenders = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php' || $file->getFilename() === 'ZoneTransfer.php') {
                continue;
            }

            foreach (file($file->getPathname()) ?: [] as $number => $line) {
                if (preg_match('/->trash\)?->(add|insertAt)\(|moveTo\(ZoneId::Trash\)/', $line) === 1) {
                    $offenders[] = $file->getFilename().':'.($number + 1);
                }
            }
        }

        self::assertSame([], $offenders);
    }

    private function zones(): ZoneTransfer
    {
        $printed = $this->createStub(PrintedCharacteristics::class);
        $printed->method('trashReplacements')->willReturnCallback(
            static fn (string $cardId): array => $cardId === self::SOURCE ? [new TrashReplacement([ZoneId::MainDeck])] : [],
        );

        return new ZoneTransfer($printed);
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-zone-transfer', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }

    private function source(Boardgame $game, int $seat): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:riches:0', $seat), self::SOURCE, $seat, $seat, ZoneId::Base);
        $game->player($seat)->base->add($card);

        return $card;
    }

    private function inHand(Boardgame $game, int $seat): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:hand:0', $seat), 'ogn-175-298', $seat, $seat, ZoneId::Hand);
        $game->player($seat)->hand->add($card);

        return $card;
    }
}
