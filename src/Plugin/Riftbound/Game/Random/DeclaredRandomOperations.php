<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Exception\DeclaredOrderMismatch;
use App\Plugin\Riftbound\Exception\NoDeclaredOrder;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * La source de pioche d'un scénario derrière le contrat {@see RandomOperations} — task 2.4,
 * `docs/tasks/phase-3/E1-etage-information/2.4-declaredrandomoperations.md`, guideline §9.1 :
 * « *l'ordre du deck principal et du deck de runes, écrit dans le scénario* ». Un mélange rend
 * l'ordre écrit, un tirage rend l'index écrit ; **rien n'est tiré** : la classe n'a aucune graine,
 * et une opération que le scénario ne déclare pas est un refus ({@see NoDeclaredOrder}), jamais un
 * repli sur le hasard.
 *
 * **Une carte se nomme par son CODE** (⚖️ B2) : `OGN-123`, le préfixe du `publicCode` avant `/`,
 * la clef de `RiftboundDeckCardResolver::resolveByCode()`. Une `CardInstance` ne porte que son
 * `cardId` (`ogn-123-298`), et le code ne s'en DÉRIVE pas — les impressions étoilées
 * (`ogn-299-star-298` a pour code `OGN-299*`, étoile comprise) le montrent : la table `cardId → publicCode` est donc
 * fournie à la construction, par qui a lu les cartes. Les deux côtés sont normalisés comme
 * `codeKey()` (préfixe avant `/`, majuscules), si bien que `OGN-123/298` et `ogn-123` désignent la
 * même carte.
 *
 * **Deux copies d'un même code sont indiscernables par la déclaration** : elles prennent les places
 * déclarées dans l'ordre où le moteur les a reçues.
 *
 * **Une déclaration par nom d'opération qualifié**, la forme des `orders` et `picks` du schéma 1.10.
 * Une seconde occurrence du même nom (un second recyclage `recycle:mulligan:0`) est refusée : le
 * schéma n'a pas de clef pour elle, et une convention inventée ici devrait d'abord y entrer.
 *
 * **⚖️ B1** : une partie déclarée n'est jamais persistée — rien de cette classe ne s'écrit dans un
 * snapshot. Câblée par la task 3.5 (`RiftboundGameSetup::setUp(random: …)`), sous une graine `null` et
 * construite dans `src/` par la seule fabrique `DeclaredInputs`, qui refuse tout sauf `APP_ENV=test` (3.6).
 */
final class DeclaredRandomOperations implements RandomOperations
{
    /** @var array<string, list<string>> */
    private readonly array $orders;

    /** @var array<string, string> */
    private readonly array $codeByCardId;

    /** @var array<string, int> combien de fois chaque nom d'opération a été demandé */
    private array $requested = [];

    /**
     * @param array<string, list<string>> $orders       opération qualifiée → codes, dans l'ordre produit
     * @param array<string, int>          $picks        opération qualifiée → index tiré
     * @param array<string, string>       $codeByCardId `cardId` → `publicCode` (ou son préfixe)
     */
    public function __construct(
        array $orders,
        private readonly array $picks,
        array $codeByCardId,
    ) {
        $this->orders = array_map(
            static fn (array $codes): array => array_map(self::codeKey(...), $codes),
            $orders,
        );
        $this->codeByCardId = array_map(self::codeKey(...), $codeByCardId);
    }

    public function shuffle(string $operation, array $cards): array
    {
        $this->request($operation, $this->orders, 'order');
        $declared = $this->orders[$operation];

        $byCode = [];
        foreach ($cards as $card) {
            $byCode[$this->codeOf($operation, $card)][] = $card;
        }
        $this->assertSameCards($operation, $byCode, $declared);

        $ordered = [];
        foreach ($declared as $code) {
            $ordered[] = array_shift($byCode[$code]);
        }

        /** @var list<CardInstance> $ordered */
        return $ordered;
    }

    public function pickOne(string $operation, int $count): int
    {
        $this->request($operation, $this->picks, 'pick');
        $index = $this->picks[$operation];
        if ($index < 0 || $index >= $count) {
            throw DeclaredOrderMismatch::forIndex($operation, $index, $count);
        }

        return $index;
    }

    /**
     * Compte la demande, et refuse une opération sans déclaration ou une seconde occurrence.
     *
     * @param array<string, mixed> $declarations
     * @param 'order'|'pick'       $kind
     */
    private function request(string $operation, array $declarations, string $kind): void
    {
        $occurrence = $this->requested[$operation] ?? 0;
        $this->requested[$operation] = $occurrence + 1;
        if (!array_key_exists($operation, $declarations)) {
            throw NoDeclaredOrder::for($operation, $kind);
        }
        if ($occurrence > 0) {
            throw NoDeclaredOrder::secondOccurrence($operation, $occurrence);
        }
    }

    private function codeOf(string $operation, CardInstance $card): string
    {
        return $this->codeByCardId[$card->cardId]
            ?? throw DeclaredOrderMismatch::uncodedCard($operation, $card->instanceId, $card->cardId);
    }

    /**
     * Les mêmes codes des deux côtés, copie pour copie — sinon les manquants et les excédentaires.
     *
     * @param array<string, list<CardInstance>> $byCode
     * @param list<string>                      $declared
     */
    private function assertSameCards(string $operation, array $byCode, array $declared): void
    {
        $balance = array_map(count(...), $byCode);
        foreach ($declared as $code) {
            $balance[$code] = ($balance[$code] ?? 0) - 1;
        }

        $missing = [];
        $extra = [];
        foreach ($balance as $code => $difference) {
            for ($i = 0; $i < $difference; ++$i) {
                $missing[] = (string) $code;
            }
            for ($i = 0; $i < -$difference; ++$i) {
                $extra[] = (string) $code;
            }
        }
        if ([] !== $missing || [] !== $extra) {
            throw DeclaredOrderMismatch::forCards($operation, $missing, $extra);
        }
    }

    /** La clef de `RiftboundDeckCardResolver::codeKey()` : le préfixe avant `/`, en majuscules. */
    private static function codeKey(string $code): string
    {
        return strtoupper(trim(explode('/', $code, 2)[0]));
    }
}
