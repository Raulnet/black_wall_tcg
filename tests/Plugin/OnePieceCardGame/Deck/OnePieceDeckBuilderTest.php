<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckBuilder;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use PHPUnit\Framework\TestCase;

/** The One Piece deck builder answers for its game only, and names its template and its two sections (E2/1.4). */
final class OnePieceDeckBuilderTest extends TestCase
{
    public function test_it_supports_one_piece_and_nothing_else(): void
    {
        $builder = new OnePieceDeckBuilder();

        self::assertTrue($builder->supports((new Game())->setName('OP')->setSlug(OnePieceGame::SLUG)));
        self::assertFalse($builder->supports((new Game())->setName('RB')->setSlug('riftbound')));
    }

    public function test_its_template_exists_and_its_context_names_the_sections(): void
    {
        $builder = new OnePieceDeckBuilder();

        self::assertFileExists(dirname(__DIR__, 4) . '/templates/' . $builder->template());
        self::assertSame(
            ['sections' => OnePieceDeckSection::cases(), 'donDeckSize' => 10],
            $builder->context(new Deck()),
        );
    }
}
