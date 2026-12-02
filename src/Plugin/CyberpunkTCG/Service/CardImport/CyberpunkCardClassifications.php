<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Core\Card\Entity\Card;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The classifications of a Cyberpunk printing, written in the Core's vocabulary (cyberpunk E1/1.3, ADR 0511, ADR 0512):
 * the card's `classifications` (`Corpo`, `Merc`, …) in category `tag`, its `card_type` (`Unit`, `Program`, …) in
 * category `cardType`, linked by `card_classification` to EVERY printing of the card.
 *
 * **This game's vocabulary only**: the rows are looked up and created with this game's `game_id`, so Riftbound's
 * `Unit` is never reused nor touched. The closed-vocabulary id of a term is its printed label, lowercased, every run of
 * other characters than a letter or a digit replaced by one `-` (`Tyger Claws` → `tyger-claws`); the label is kept as
 * printed. **Idempotent**: a link the corpus no longer carries is removed from the printing, one it carries is added,
 * and a run that changes nothing writes nothing. A row no printing carries any more is left in place — the vocabulary
 * is not pruned, as Riftbound's is not.
 *
 * The plugin's JSON column `card_cyberpunk.printed_classifications` stays: it is the corpus as printed, this is the
 * relation the Core's screens read.
 */
final class CyberpunkCardClassifications
{
    /** @var array<string, Classification> `category|originId` => row of this game */
    private array $vocabulary = [];

    private Game $game;

    /** @var list<string> `category|originId` of the rows created by this run */
    public array $created = [];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** Loads this game's vocabulary; to be called once per import, before any `sync()`. */
    public function prime(Game $game): void
    {
        $this->game = $game;
        $this->vocabulary = [];
        $this->created = [];
        $rows = $game->getId() === null
            ? []
            : $this->entityManager->getRepository(Classification::class)->findBy(['game' => $game]);
        foreach ($rows as $classification) {
            $this->vocabulary[self::keyOf($classification)] = $classification;
        }
    }

    /**
     * Brings the printing's links in line with its row; true when a link is to be added or removed.
     * A dry run only compares, and creates nothing.
     */
    public function sync(Card $card, CyberpunkCardRow $row, bool $write): bool
    {
        $wanted = self::wanted($row);
        $current = [];
        foreach ($card->getClassifications() as $classification) {
            $current[self::keyOf($classification)] = $classification;
        }
        $changed = array_diff_key($wanted, $current) !== [] || array_diff_key($current, $wanted) !== [];
        if (!$changed || !$write) {
            return $changed;
        }
        foreach (array_diff_key($current, $wanted) as $classification) {
            $card->removeClassification($classification);
        }
        foreach (array_diff_key($wanted, $current) as $key => [$category, $originId, $name]) {
            $card->addClassification($this->resolve((string) $key, $category, $originId, $name));
        }

        return true;
    }

    /**
     * @return array<string, array{string, string, string}> key => [category, originId, printed label]
     */
    private static function wanted(CyberpunkCardRow $row): array
    {
        $labels = [Classification::CATEGORY_CARD_TYPE => [(string) $row->characteristics['cardType']]];
        $tags = $row->characteristics['printedClassifications'];
        $labels[Classification::CATEGORY_TAG] = \is_array($tags) ? array_map('strval', $tags) : [];
        $wanted = [];
        foreach ($labels as $category => $names) {
            foreach ($names as $name) {
                $originId = self::originId($name);
                $wanted[self::key($category, $originId)] = [$category, $originId, $name];
            }
        }

        return $wanted;
    }

    private function resolve(string $key, string $category, string $originId, string $name): Classification
    {
        $classification = $this->vocabulary[$key] ?? null;
        if ($classification === null) {
            $classification = (new Classification())->setGame($this->game)->setCategory($category)
                ->setOriginId($originId)->setName($name);
            $this->entityManager->persist($classification);
            $this->vocabulary[$key] = $classification;
            $this->created[] = $key;
        }

        return $classification;
    }

    private static function originId(string $label): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($label)), '-');
    }

    private static function keyOf(Classification $classification): string
    {
        return self::key((string) $classification->getCategory(), (string) $classification->getOriginId());
    }

    private static function key(string $category, string $originId): string
    {
        return $category . '|' . $originId;
    }
}
