<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Core\Deck\Service\DeckSheetService;
use App\Core\Deck\Sheet\DeckSheetSlot;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSheet;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Cyberpunk provider of the deck sheet's pieces (cyberpunk E6/5.2, ADR 0634): handed out for Cyberpunk and for no
 * other game, every slot of the sheet filled with a template that exists. Its pages are `DeckCyberpunkSheetTest`.
 */
final class CyberpunkDeckSheetTest extends KernelTestCase
{
    public function test_it_is_the_provider_of_cyberpunk_and_of_no_other_game(): void
    {
        $sheets = static::getContainer()->get(DeckSheetService::class);
        \assert($sheets instanceof DeckSheetService);

        self::assertInstanceOf(CyberpunkDeckSheet::class, $sheets->provider((new Game())->setSlug(CyberpunkGame::SLUG)));
        foreach (['riftbound', 'one_piece', 'magic'] as $slug) {
            self::assertNull($sheets->provider((new Game())->setSlug($slug)), $slug);
        }
    }

    public function test_every_slot_is_filled_with_a_template_that_exists(): void
    {
        $sheet = static::getContainer()->get(CyberpunkDeckSheet::class);
        \assert($sheet instanceof CyberpunkDeckSheet);
        $templates = $sheet->templates();

        self::assertSame(
            array_map(static fn (DeckSheetSlot $slot): string => $slot->value, DeckSheetSlot::cases()),
            array_keys($templates),
        );
        foreach ($templates as $slot => $template) {
            self::assertFileExists(\dirname(__DIR__, 4) . '/templates/' . $template, $slot);
        }
    }
}
