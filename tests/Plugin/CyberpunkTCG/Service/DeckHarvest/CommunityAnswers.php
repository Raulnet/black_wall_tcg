<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\DeckHarvest;

/**
 * The source's two answers, from the reduced fixtures whose author is a dummy, with the fields a test overrides.
 */
final class CommunityAnswers
{
    public const string FOLDER = __DIR__.'/../../Fixtures/community-decks';

    /** The deck of `deck.sample.json`, a valid `standard` one. */
    public const string ID = '9d33727f-9d58-4a0a-91eb-0044337d083f';

    public const string OTHER_ID = '11111111-2222-4333-8444-555555555555';

    /**
     * @param array<string, mixed> $with
     *
     * @return array<string, mixed>
     */
    public static function deck(array $with = []): array
    {
        return array_replace(self::read('deck.sample.json'), $with);
    }

    /** @param list<array<string, mixed>> $decks */
    public static function page(array $decks, int $total): string
    {
        return self::json(['items' => $decks, 'total' => $total, 'limit' => 24, 'offset' => 0]);
    }

    /** @param array<string, mixed> $answer */
    public static function json(array $answer): string
    {
        return json_encode($answer, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
    }

    /** @return array<string, mixed> */
    private static function read(string $file): array
    {
        /** @var array<string, mixed> $answer */
        $answer = json_decode((string) file_get_contents(self::FOLDER.'/'.$file), true, 512, \JSON_THROW_ON_ERROR);

        return $answer;
    }
}
