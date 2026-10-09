<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **428.3 — « *if there are four spells banished with me* »** (`Virtuoso`, task-186) : un COMPTE
 * des cartes que la SOURCE a bannies, lues au Bannissement de son contrôleur.
 *
 * ```
 * 428.3.   Cards and effects can refer to cards that were banished by the same object.
 * 428.3.a. Separate instances of an object or effect banishing cards do not reference other
 *          banished cards by objects of the same name …
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities.
 * ```
 *
 * <a id="le-sujet-est-la-source"></a>
 * Le sujet est la SOURCE (« *with me* », 359.3.f.1) : la marque `banishedBy` (`CardInstance`
 * `#banni-par`) porte l'instance qui a banni, donc la 428.3.a est tenue par l'identifiant et non par
 * un nom — une seconde `Virtuoso` ne compte pas les cartes de la première. Le type se lit à la
 * couche 0 (`cardTypesOf()`), jamais une seconde définition de « ce qu'est un sort ». Rien n'est
 * stocké : la marque l'était déjà.
 */
final readonly class BanishedWithTheSource implements BoardPredicate
{
    public function __construct(
        private PrintedCharacteristics $printed,
        /** Le type imprimé compté (« *spells* »), `null` pour toute carte. */
        private ?string $cardType,
        private CountComparison $comparison,
        private int $quantity,
    ) {
    }

    public function rule(): string
    {
        return '427.3';
    }

    public function label(): string
    {
        return 'banished_with_me:' . $this->comparison->value . ':' . $this->quantity;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        // 359.3.f.2.a — sans source, « *with me* » ne désigne rien : la question n'a pas de réponse vraie.
        if ($subject === null) {
            return false;
        }

        return $this->comparison->satisfiedBy(count(self::banishedBy($game, $subject, $this->printed, $this->cardType)), $this->quantity);
    }

    /**
     * Les cartes du Bannissement (des deux sièges — 428.2 ne borne pas le propriétaire) que
     * `$source` a bannies, filtrées par type imprimé. Partagée avec le Return de ces mêmes cartes
     * (`PlaceInZone` `#bannies-avec-moi`), pour qu'une seule lecture dise « bannie avec moi ».
     *
     * @return list<CardInstance>
     */
    public static function banishedBy(Boardgame $game, string $source, PrintedCharacteristics $printed, ?string $cardType): array
    {
        $found = [];

        foreach ($game->players() as $player) {
            foreach ($player->banishment->cards() as $card) {
                if ($card->banishedBy() !== $source) {
                    continue;
                }

                if ($cardType !== null && !in_array($cardType, $printed->cardTypesOf($card), true)) {
                    continue;
                }

                $found[] = $card;
            }
        }

        return $found;
    }
}
