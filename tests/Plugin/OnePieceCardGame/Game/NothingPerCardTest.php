<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game;

use PHPUnit\Framework\TestCase;

/**
 * « Rien par carte » (CADRAGE.md#lecons, point 4): the engine executes what the CardAst artefact says, so no card
 * number and no card name is written under `Game/`. A card the engine cannot execute is a named gap, never a case in
 * the code.
 */
final class NothingPerCardTest extends TestCase
{
    /** Every printed form the corpus uses: `OP09-081`, `EB04-030`, `ST27-005`, `PRB02-015`, `P-001`. */
    private const string CARD_NUMBER = '/\b[A-Z]{1,4}\d{0,2}-\d{3}\b/';

    public function test_no_card_number_is_written_under_game(): void
    {
        $offenders = [];
        foreach ($this->gameFiles() as $file) {
            if (preg_match_all(self::CARD_NUMBER, (string) file_get_contents($file), $matches) > 0) {
                $offenders[$file] = $matches[0];
            }
        }

        self::assertSame([], $offenders);
    }

    public function test_the_pattern_matches_every_number_of_the_corpus(): void
    {
        foreach (array_keys($this->corpusNames()['numbers']) as $number) {
            self::assertMatchesRegularExpression(self::CARD_NUMBER, $number);
        }
    }

    public function test_no_string_literal_under_game_is_a_card_name(): void
    {
        $names = $this->corpusNames()['names'];
        $offenders = [];
        foreach ($this->gameFiles() as $file) {
            foreach (\PhpToken::tokenize((string) file_get_contents($file)) as $token) {
                $literal = $token->is(T_CONSTANT_ENCAPSED_STRING) ? substr($token->text, 1, -1) : null;
                if (null !== $literal && isset($names[$literal])) {
                    $offenders[] = $file . ': ' . $literal;
                }
            }
        }

        self::assertSame([], $offenders);
    }

    /** @return array{numbers: array<string, true>, names: array<string, true>} French and English names alike */
    private function corpusNames(): array
    {
        $path = dirname(__DIR__, 4) . '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';
        $corpus = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($corpus);
        self::assertIsArray($corpus['cards']);
        $numbers = [];
        $names = [];
        foreach ($corpus['cards'] as $card) {
            self::assertIsArray($card);
            self::assertIsString($card['number']);
            $numbers[$card['number']] = true;
            $english = is_array($card['english'] ?? null) ? $card['english'] : [];
            foreach ([$card['name'] ?? null, $english['name'] ?? null] as $name) {
                if (is_string($name) && '' !== $name) {
                    $names[$name] = true;
                }
            }
        }
        self::assertGreaterThan(2000, count($numbers));

        return ['numbers' => $numbers, 'names' => $names];
    }

    /** @return list<string> */
    private function gameFiles(): array
    {
        $files = [];
        $directory = dirname(__DIR__, 4) . '/src/Plugin/OnePieceCardGame/Game';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory)) as $file) {
            if ($file instanceof \SplFileInfo && 'php' === $file->getExtension()) {
                $files[] = $file->getPathname();
            }
        }
        self::assertNotEmpty($files);

        return $files;
    }
}
