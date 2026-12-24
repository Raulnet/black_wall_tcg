<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkServedWords;
use PHPUnit\Framework\TestCase;

/**
 * The words of an option in the journal follow what the service serves of it — cyberpunk E14/0.3: its printed text when
 * the seat sees the source of the effect, its rank alone when that source is hidden, as `detail.effect.text` is withheld.
 */
final class CyberpunkServedWordsTest extends TestCase
{
    /** The request of the case « choose_option, la source sous un deck » of `journal-vector.json`, as it is stored. */
    private const array EFFECT = ['card' => 'pyramid-song', 'line' => 0, 'at' => 'effects.0'];

    public function test_an_option_is_said_by_its_text_when_its_source_is_seen(): void
    {
        self::assertSame('Give a rival Unit -4 power this turn.', $this->option(false));
    }

    public function test_an_option_is_said_by_its_rank_when_its_source_is_hidden(): void
    {
        self::assertSame('Option 1', $this->option(true));
    }

    private function option(bool $hidden): string
    {
        $piece = ['id' => 'o0', 'hidden' => $hidden, 'card' => null, 'seat' => null, 'zone' => null, 'die' => null];
        $words = new CyberpunkServedWords(new CyberpunkPrintedCards(), ['Player 1', 'Player 2']);

        return $words->of($piece, self::EFFECT);
    }
}
