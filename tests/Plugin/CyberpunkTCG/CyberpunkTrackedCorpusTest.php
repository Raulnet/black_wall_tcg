<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusBuilder;
use PHPUnit\Framework\TestCase;

/**
 * The TRACKED corpus as the harvest of 2026-12-02 wrote it (cyberpunk E1/1.1): a new harvest that moves these counts
 * is a result to publish, not a defect — the test says what it pins so the diff is read, not silenced.
 */
final class CyberpunkTrackedCorpusTest extends TestCase
{
    public function test_the_corpus_carries_every_printing_of_every_card(): void
    {
        $corpus = $this->corpus();
        $languages = [];
        $sets = [];
        foreach ($corpus['cards'] as $card) {
            self::assertNotSame([], $card['printings'], $card['external_id']);
            foreach ($card['printings'] as $printing) {
                $languages[$printing['language']] = ($languages[$printing['language']] ?? 0) + 1;
                $sets[$printing['set']['code']] = true;
                self::assertSame($printing['id'] . '.webp', $printing['image']);
            }
        }
        ksort($languages);

        self::assertSame(154, $corpus['total']);
        self::assertSame(867, $corpus['printings']);
        self::assertSame(['en' => 596, 'fr' => 271], $languages);
        self::assertCount(24, $sets);
    }

    public function test_the_corpus_holds_no_signed_url_and_is_written_as_the_builder_writes_it(): void
    {
        $raw = (string) file_get_contents($this->path());

        self::assertSame(1, substr_count($raw, 'https://'), 'only the source URL');
        self::assertStringNotContainsString('Signature', $raw);
        self::assertSame(CyberpunkCorpusBuilder::encode($this->corpus()), $raw);
    }

    /**
     * @return array{total: int, printings: int, cards: list<array{external_id: string, printings: list<array{
     *     id: string, language: string, image: string, set: array{code: string}}>}>}
     */
    private function corpus(): array
    {
        /** @var array{total: int, printings: int, cards: list<array{external_id: string, printings: list<array{
         *     id: string, language: string, image: string, set: array{code: string}}>}>} $corpus */
        $corpus = json_decode((string) file_get_contents($this->path()), true, 512, \JSON_THROW_ON_ERROR);

        return $corpus;
    }

    private function path(): string
    {
        return \dirname(__DIR__, 3) . '/' . CyberpunkGame::CORPUS_PATH;
    }
}
