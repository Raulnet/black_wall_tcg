<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardRow;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckCardResolver;

/**
 * The tracked corpus read by display name, without a database: each card's default printing, as the entity the card
 * import would write, never persisted. Names are compared as {@see CyberpunkDeckCardResolver} compares them in base.
 */
final class CyberpunkPrintedCards
{
    /** @var array<string, CardCyberpunk>|null */
    private ?array $cards = null;

    public function __construct(private readonly string $projectDir)
    {
    }

    public function find(string $displayName): ?CardCyberpunk
    {
        $this->cards ??= $this->load();

        return $this->cards[CyberpunkDeckCardResolver::key($displayName)] ?? null;
    }

    /** @return array<string, CardCyberpunk> */
    private function load(): array
    {
        $body = (string) file_get_contents($this->projectDir.'/'.CyberpunkGame::CORPUS_PATH);
        $corpus = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $cards = [];
        foreach (\is_array($corpus) ? (array) ($corpus['cards'] ?? []) : [] as $card) {
            foreach (\is_array($card) ? (array) ($card['printings'] ?? []) : [] as $printing) {
                if (!\is_array($printing) || true !== ($printing['is_default'] ?? null)) {
                    continue;
                }
                $row = CyberpunkCardRow::from($card, $printing);
                $entity = (new CardCyberpunk())->setCharacteristics($row->characteristics);
                $entity->setName($row->name);
                $cards[CyberpunkDeckCardResolver::key($row->name)] = $entity;
            }
        }

        return $cards;
    }
}
