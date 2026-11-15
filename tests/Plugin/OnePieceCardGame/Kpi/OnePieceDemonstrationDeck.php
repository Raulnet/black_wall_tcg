<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;

/**
 * `Resources/Decks/demonstration-ace-rouge.txt` built in memory, with the characteristics of the tracked corpus
 * (`Cards/cards.normalized.json`) — the shared support of the KPI tests of one-piece E3 (extracted by the 2.4 from
 * the 2.3's `OnePieceDrawKpiTest`, so that every family measures the SAME deck).
 *
 * A test helper and not a class of `src/`: no database, no fixture, a `Deck` of entities handed to
 * `OnePieceDeckPopulation`, the Leader OP16-001 with a Life of 5.
 *
 * @phpstan-type Spec array{int, OnePieceCardCategory, ?int, ?int, list<string>, list<string>}
 */
final class OnePieceDemonstrationDeck
{
    public const BBB = 'Équipage de Barbe Blanche';

    /**
     * The 15 numbers of the list: copies, category, cost, Counter, types, keywords.
     *
     * @var array<string, Spec>
     */
    public const ACE_DECK = [
        'OP16-002' => [4, OnePieceCardCategory::Character, 1, 1000, ['Pays de Wano', self::BBB], ['on_play']],
        'OP16-010' => [4, OnePieceCardCategory::Character, 1, 2000, ['Hommes-poissons', self::BBB], ['on_play', 'ko']],
        'OP17-012' => [4, OnePieceCardCategory::Character, 2, 1000, [self::BBB], ['blocker', 'on_ko']],
        'OP17-016' => [4, OnePieceCardCategory::Character, 3, 2000, [self::BBB], ['on_play', 'ko']],
        'OP18-014' => [4, OnePieceCardCategory::Character, 3, null, ["Royaume d'Alabasta", self::BBB],
            ['when_attacking', 'rush']],
        'OP16-009' => [4, OnePieceCardCategory::Character, 4, 1000, [self::BBB], ['on_play', 'rush']],
        'OP17-009' => [4, OnePieceCardCategory::Character, 4, 1000, [self::BBB], ['opponents_turn', 'on_play', 'ko']],
        'OP16-118' => [4, OnePieceCardCategory::Character, 5, 1000, [self::BBB], ['on_play', 'on_ko']],
        'OP17-015' => [3, OnePieceCardCategory::Character, 5, 1000, [self::BBB], ['ko', 'on_ko']],
        'OP17-013' => [3, OnePieceCardCategory::Character, 6, 1000, [self::BBB], ['on_play']],
        'OP16-004' => [2, OnePieceCardCategory::Character, 7, 2000, [self::BBB], []],
        'OP16-003' => [2, OnePieceCardCategory::Character, 8, null, ['Quatre Empereurs', self::BBB],
            ['your_turn', 'double_attack', 'on_play']],
        'OP17-017' => [4, OnePieceCardCategory::Event, 1, null, ['Quatre Empereurs', self::BBB], ['counter']],
        'OP17-019' => [2, OnePieceCardCategory::Event, 1, null, ['Quatre Empereurs', self::BBB], ['main', 'trigger']],
        'OP16-021' => [2, OnePieceCardCategory::Stage, 1, null, [self::BBB], ['on_play', 'activate_main']],
    ];

    /**
     * The printed power and attribute of the numbers of the list, from the tracked corpus (added by the E3/2.7, read by
     * `OnePieceCompositionKpi` alone): a number absent from this map prints neither — the Events and the Stage.
     *
     * @var array<string, array{int, OnePieceAttribute}>
     */
    public const ACE_POWER = [
        'OP16-002' => [2000, OnePieceAttribute::Ranged], 'OP16-010' => [2000, OnePieceAttribute::Strike],
        'OP17-012' => [1000, OnePieceAttribute::Slash], 'OP17-016' => [2000, OnePieceAttribute::Strike],
        'OP18-014' => [5000, OnePieceAttribute::Special], 'OP16-009' => [5000, OnePieceAttribute::Slash],
        'OP17-009' => [5000, OnePieceAttribute::Slash], 'OP16-118' => [6000, OnePieceAttribute::Special],
        'OP17-015' => [6000, OnePieceAttribute::Special], 'OP17-013' => [6000, OnePieceAttribute::Special],
        'OP16-004' => [8000, OnePieceAttribute::Ranged], 'OP16-003' => [10000, OnePieceAttribute::Special],
    ];

    private int $nextId = 1;

    /**
     * The demonstration deck, its copies overridden by `$copies`; `$only` keeps the overridden numbers alone.
     *
     * @param array<string, int> $copies
     */
    public function ace(array $copies = [], bool $only = false, int $life = 5): OnePiecePopulation
    {
        $spec = [];
        foreach (self::ACE_DECK as $number => $row) {
            if ($only && !isset($copies[$number])) {
                continue;
            }
            $row[0] = $copies[$number] ?? $row[0];
            $spec[$number] = $row;
        }

        return $this->of($spec, $life);
    }

    /**
     * Any deck of the same shape, behind the Leader OP16-001 (Life 5 unless `$life` says otherwise). A card whose
     * keywords hold `trigger` prints a `[Déclenchement]` text, as OP17-019 does in the corpus (added by the E3/2.6).
     *
     * @param array<string, Spec> $spec
     */
    public function of(array $spec, int $life = 5): OnePiecePopulation
    {
        return (new OnePieceDeckPopulation())->of($this->deck($spec, $life));
    }

    /**
     * The `Deck` that {@see self::of()} measures — what the legality reads (added by the E3/2.7).
     *
     * @param array<string, Spec> $spec
     */
    public function deck(array $spec = self::ACE_DECK, int $life = 5): Deck
    {
        $deck = (new Deck())->setName('Essai')->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));
        $leader = $this->printing('OP16-001', OnePieceCardCategory::Leader)->setLife($life)->setPower(5000)
            ->setAttributes([OnePieceAttribute::Special]);
        $deck->addDeckCard((new DeckCard())->setCard($leader)->setQuantity(1)->setSection('leader'));
        foreach ($spec as $number => [$quantity, $category, $cost, $counter, $types, $keywords]) {
            $card = $this->printing($number, $category)->setCost($cost)->setCounter($counter)->setTypes($types)
                ->setKeywords($keywords);
            if (isset(self::ACE_POWER[$number])) {
                $card->setPower(self::ACE_POWER[$number][0])->setAttributes([self::ACE_POWER[$number][1]]);
            }
            if (\in_array('trigger', $keywords, true)) {
                $card->setTriggerText('Activez le [Principal] de cette carte.');
            }
            $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($quantity)->setSection('main'));
        }

        return $deck;
    }

    private function printing(string $number, OnePieceCardCategory $category): CardOnePiece
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors([OnePieceColor::Red]);
        $card->setName('Carte ' . $number)->setOriginId($number);
        (new \ReflectionProperty(Card::class, 'id'))->setValue($card, $this->nextId++);

        return $card;
    }
}
