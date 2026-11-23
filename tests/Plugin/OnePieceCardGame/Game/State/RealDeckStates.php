<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * A test builder: a state made of two of the four real lists of `Resources/Decks/`, each deck shuffled at a fixed
 * seed — no rule of the setup applied (fiche 2.1 does that). The shuffle here is the TEST's, so that the example
 * serialised state has hidden cards in a non-trivial order; it is not the engine's.
 */
final class RealDeckStates
{
    public const array REAL_LISTS = [
        'black_teach_sabotee_yp_11_08_2026',
        'koala_hand_cream_11_10_2026',
        'purple_kaido_shimomon_11_12_2026',
        'robin_dalen_11_12_2026',
    ];

    public static function shuffled(int $seed, string $list0, string $list1): GameState
    {
        [$leader0, $deck0] = self::read($list0);
        [$leader1, $deck1] = self::read($list1);
        $artefacts = (new ArtefactFiles())->version([$leader0, ...$deck0, $leader1, ...$deck1]);
        $state = NewGameState::from($seed, $artefacts, $leader0, $deck0, $leader1, $deck1);
        $randomizer = new \Random\Randomizer(new \Random\Engine\Xoshiro256StarStar($seed));
        foreach ($state->seats as $seat) {
            $shuffled = array_values($randomizer->shuffleArray($seat->zone(ZoneKind::Deck)->cards));
            $state = $state->withSeat($seat->withZone(new CardZone(ZoneKind::Deck, $shuffled)));
        }

        return $state;
    }

    /** @return array{0: string, 1: list<string>} the Leader and the 50 numbers, in list order */
    public static function read(string $list): array
    {
        $path = dirname(__DIR__, 5) . '/src/Plugin/OnePieceCardGame/Resources/Decks/' . $list . '.txt';
        $entries = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($entries) || count($entries) !== 2 + NewGameState::DECK_SIZE) {
            throw new \RuntimeException($list . ': a name, a Leader and 50 cards expected.');
        }
        $numbers = array_map(static fn (mixed $number): string => is_string($number) ? $number : '', $entries);

        return [$numbers[1], array_values(array_slice($numbers, 2))];
    }
}
