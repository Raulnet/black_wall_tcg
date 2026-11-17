<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A test builder for the setup: the tracked corpus read once, the lists of `Resources/Decks/` by name, and a game
 * started from two of them at a seed.
 */
final class SetupGames
{
    public const array LISTS = [
        'black_teach_sabotee_yp_11_08_2026',
        'demonstration-ace-rouge',
        'demonstration-luffy-vert-bleu',
        'koala_hand_cream_11_10_2026',
        'purple_kaido_shimomon_11_12_2026',
        'robin_dalen_11_12_2026',
    ];

    private static ?TrackedCorpus $corpus = null;

    public static function corpus(): TrackedCorpus
    {
        return self::$corpus ??= new TrackedCorpus();
    }

    public static function text(string $list): string
    {
        $path = dirname(__DIR__, 5) . '/src/Plugin/OnePieceCardGame/Resources/Decks/' . $list . '.txt';

        return (string) file_get_contents($path);
    }

    public static function referee(): Referee
    {
        return DraftRules::referee(self::corpus());
    }

    public static function origin(int $seed, string $list0, string $list1): GameState
    {
        return DraftRules::origin(self::corpus(), $seed, self::text($list0), self::text($list1));
    }

    public static function started(int $seed, string $list0, string $list1): LiveGame
    {
        return self::referee()->start(self::origin($seed, $list0, $list1));
    }

    public static function bytes(GameState $state): string
    {
        return json_encode($state->toArray(), JSON_THROW_ON_ERROR);
    }
}
