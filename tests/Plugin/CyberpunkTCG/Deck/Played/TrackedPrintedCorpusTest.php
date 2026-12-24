<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Played;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\Played\PrintedCard;
use App\Plugin\CyberpunkTCG\Deck\Played\TrackedPrintedCorpus;
use App\Tests\Plugin\CyberpunkTCG\Support\CyberpunkRepository;
use PHPUnit\Framework\TestCase;

/** The port of the printed corpus served by `Cards/cards.json` — cyberpunk E8/2.2, without a database. */
final class TrackedPrintedCorpusTest extends TestCase
{
    public function test_every_card_of_the_tracked_corpus_is_served_by_its_key_and_its_name(): void
    {
        $decoded = json_decode((string) file_get_contents(CyberpunkRepository::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['cards']);
        $corpus = TrackedPrintedCorpus::fromArray($decoded);

        self::assertCount(156, $decoded['cards']);
        foreach ($decoded['cards'] as $entry) {
            self::assertIsArray($entry);
            $card = $corpus->card((string) $entry['slug']);
            self::assertSame($entry['display_name'], $card->displayName());
            self::assertSame($card, $corpus->named((string) $entry['display_name']));
            self::assertSame($entry['card_type'], $card->type);
        }
    }

    public function test_a_card_carries_its_name_subtitle_type_and_ram(): void
    {
        $corpus = CyberpunkRepository::tracked();

        $v = $corpus->named('v: streetkid');
        self::assertNotNull($v);
        self::assertSame(['V', 'Streetkid', 'Legend', true], [$v->name, $v->subtitle, $v->type, $v->isLegend()]);
        $recruits = $corpus->card('6th-street-recruits');
        self::assertNull($recruits->subtitle);
        self::assertFalse($recruits->isLegend());
        self::assertSame([CyberpunkColor::Red, 1], [$recruits->ram()?->color, $recruits->ram()?->amount]);
        self::assertNull($corpus->named("Guts: Rebecca's Carnage")?->ram(), 'ADR 0571: a card that prints no RAM');
        self::assertNull($corpus->named('No Such Card'));
    }

    public function test_an_unknown_key_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CyberpunkRepository::tracked()->card('no-such-card');
    }

    public function test_two_cards_of_one_name_are_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TrackedPrintedCorpus([
            new PrintedCard('a', 'Padre', 'Man of the Cross', 'Legend', CyberpunkColor::Red, 1),
            new PrintedCard('b', 'padre', 'man of the cross', 'Legend', CyberpunkColor::Red, 1),
        ]);
    }

    public function test_a_file_that_is_not_the_corpus_fails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TrackedPrintedCorpus::fromArray(['cards' => [['slug' => 'x']]]);
    }
}
