<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Exception\InvalidDeckIndex;

/**
 * **L'index d'un deck, en objets** (guideline §5.3, task E2/1.14) — ce que `Resources/Decks/{slug}.index.json`
 * porte (`DeckIndex.schema.json`, task 1.13) : par carte, ses usages ({@see CardUsage}), ce que la compilation a
 * refusé ({@see RefusedUsage}), les cartes que l'index général ne classe pas, et les Plays épinglés qui ne servent
 * pas ({@see UnservablePlay}, task 3.4 : un refus de Play n'a pas de carte, donc il n'est pas dans `refused`). La
 * décision (E3) lira cet objet et **jamais le Playbook ni l'AST** (§4) ; il vit donc sous `Game/Decision/`, que
 * `DecisionAnalysisBoundaryTest` garde.
 *
 * **« Aucun usage » est une réponse** : {@see self::usagesOf()} rend `[]` pour une carte absente comme pour une carte
 * listée sans usage, jamais une levée.
 *
 * Les invariants qu'un JSON Schema ne sait pas dire sont tenus ici ({@see InvalidDeckIndex#refus}) ; ceux qui
 * demandent la liste du deck ou le Play épinglé (une carte de `refused` est une carte du deck, une étape citée existe
 * dans le Play) sont ceux du compilateur (2.8, 3.4) et du lecteur (2.9). L'objet ne lit aucun fichier et ne compile
 * rien.
 */
final readonly class DeckIndex
{
    /** `formatVersion` de `DeckIndex.schema.json` — le lecteur (2.9) refuse toute autre valeur. */
    public const FORMAT_VERSION = 1;

    public string $deck;

    /** @var array<string, list<CardUsage>> */
    public array $cards;

    /**
     * @param array<string, list<CardUsage>> $cards        par `cardId` ; une carte sans usage a une liste vide
     * @param list<RefusedUsage>             $refused
     * @param list<string>                   $unclassified
     * @param list<UnservablePlay>           $unservable   les Plays épinglés qui ne servent pas (task 3.4)
     */
    public function __construct(
        string $deck,
        public DeckIndexVersion $version,
        array $cards,
        public array $refused,
        public array $unclassified,
        public array $unservable,
    ) {
        $this->deck = DeckIndexGuard::slug($deck, 'deck slug');
        $this->cards = self::checkedCards($cards);
        self::checkUnclassified($unclassified, $this->cards);
        self::checkRefused($refused, $this->cards, $unclassified);
        self::checkUnservable($unservable, $this->cards);
    }

    /** @return list<CardUsage> vide quand la carte est absente ou sans usage */
    public function usagesOf(string $cardId): array
    {
        return $this->cards[$cardId] ?? [];
    }

    /** @return list<string> les cartes qui servent l'étape `$stepId` du Play `$playId`, triées par `cardId` */
    public function servesStep(string $playId, string $stepId): array
    {
        $served = [];
        foreach ($this->cards as $cardId => $usages) {
            foreach ($usages as $usage) {
                if ($usage->serves($playId, $stepId)) {
                    $served[] = (string) $cardId;
                    break;
                }
            }
        }
        sort($served, \SORT_STRING);

        return $served;
    }

    /**
     * @param array<string, list<CardUsage>> $cards
     *
     * @return array<string, list<CardUsage>>
     */
    private static function checkedCards(array $cards): array
    {
        $checked = [];
        foreach ($cards as $cardId => $usages) {
            $cardId = DeckIndexGuard::cardId((string) $cardId);
            $seen = [];
            foreach ($usages as $usage) {
                $key = $usage->play->id . "\0" . $usage->step;
                if (isset($seen[$key])) {
                    throw InvalidDeckIndex::duplicateUsage($cardId, $usage->play->id, $usage->step);
                }
                $seen[$key] = true;
            }
            $checked[$cardId] = $usages;
        }

        return $checked;
    }

    /**
     * @param list<string>                   $unclassified
     * @param array<string, list<CardUsage>> $cards
     */
    private static function checkUnclassified(array $unclassified, array $cards): void
    {
        $seen = [];
        foreach ($unclassified as $cardId) {
            DeckIndexGuard::cardId($cardId);
            if (isset($seen[$cardId])) {
                throw InvalidDeckIndex::duplicateUnclassified($cardId);
            }
            $seen[$cardId] = true;
            if ([] !== ($cards[$cardId] ?? [])) {
                throw InvalidDeckIndex::unclassifiedWithUsage($cardId);
            }
        }
    }

    /**
     * @param list<RefusedUsage>             $refused
     * @param array<string, list<CardUsage>> $cards
     * @param list<string>                   $unclassified
     */
    private static function checkRefused(array $refused, array $cards, array $unclassified): void
    {
        foreach ($refused as $refusal) {
            foreach ($cards[$refusal->cardId] ?? [] as $usage) {
                if ($usage->serves($refusal->play, $refusal->step)) {
                    throw InvalidDeckIndex::refusedAndServed($refusal->cardId, $refusal->play, $refusal->step);
                }
            }
            $isUnclassified = \in_array($refusal->cardId, $unclassified, true);
            if (RefusalReason::CardUnclassified === $refusal->reason && !$isUnclassified) {
                throw InvalidDeckIndex::unclassifiedRefusalUnlisted($refusal->cardId);
            }
        }
    }

    /**
     * `duplicate_unservable`, `served_and_unservable` (task 3.4) : un Play épinglé est servi ou non, jamais les deux.
     *
     * @param list<UnservablePlay>           $unservable
     * @param array<string, list<CardUsage>> $cards
     */
    private static function checkUnservable(array $unservable, array $cards): void
    {
        $pins = [];
        foreach ($unservable as $play) {
            if (isset($pins[$play->pin()])) {
                throw InvalidDeckIndex::duplicateUnservable($play->reference->id, $play->reference->version);
            }
            $pins[$play->pin()] = true;
        }
        foreach ($cards as $cardId => $usages) {
            foreach ($usages as $usage) {
                if (isset($pins[$usage->play->id . '@' . $usage->play->version])) {
                    throw InvalidDeckIndex::servedAndUnservable($cardId, $usage->play->id, $usage->play->version);
                }
            }
        }
    }
}
