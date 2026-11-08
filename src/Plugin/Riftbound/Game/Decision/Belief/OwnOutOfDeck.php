<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * **Le relevé « copies sorties du deck » d'un siège, pour ses propres cartes** — l'entrée `$ownOutOfDeck` de
 * `DrawProbabilityCalculator::forSeat()` (fiche 2.14, `DrawProbabilityCalculator.php#soi`), lue dans UN masque.
 *
 * <a id="lecture"></a>
 * ## Ce qui est lu
 *
 * Les cartes que le masque montre pour ce siège, par le relevé du compteur (`SeenCardsCounter::sightings()`, une
 * seule définition de « montrée ») — Trash, Bannissement, Base et attachés, runes, Legend Zone, Champion Zone,
 * unités et attachés des Battlefields, sa Facedown Zone, la Chain —, **plus sa main**, que le masque lui sert à lui
 * seul (108.7.c). Une carte révélée (`shown`, `kind: reveal`) est écartée : elle est restée dans le deck
 * (425.1.a.2). Une instance vue deux fois (dans `shown` puis au Trash) compte une. Seules les cartes du deck principal de la
 * composition sont rendues : runes, Legend, Battlefields et jetons n'entrent dans aucune population.
 *
 * Le relevé est **une fonction du dernier pas**, pas de l'historique : une copie recyclée dans le deck (117.3, 417)
 * n'y est plus montrée, donc elle n'est plus sortie — ce qui est exactement le compte que le calcul demande.
 *
 * <a id="clef"></a>
 * ## La clef de carte : l'identifiant servi, sans réconciliation par nom
 *
 * `RiftboundGameSetup::expand()` frappe chaque instance du deck principal depuis `$mainCards` de la composition,
 * avec la CLEF de la composition comme `cardId` : les arts alternatifs sont déjà fusionnés sous le premier
 * `originId` d'un nom avant que la première instance n'existe. Le `cardId` du masque EST donc la clef, et la table
 * `cardId → clef` est l'identité — à la condition, nommée, que la composition passée soit celle d'où la partie a été
 * montée. Un nom n'est jamais lu : le corpus partage un même nom entre plusieurs impressions (relevé dans la fiche 3.8,
 * `#reconciliation-3-8`), et une liste différente
 * de celle jouée se voit au refus du calculateur (plus de copies sorties que déclarées), pas dans un rapprochement.
 *
 * <a id="champion"></a>
 * ## Le Champion choisi
 *
 * Son exemplaire est mis de côté (103.3.a.1) et `$mainCards` ne le compte pas. Quand sa carte est aussi une clef du
 * deck principal (même `originId`), l'exemplaire est montré — Champion Zone, puis là où il a été joué — sous cette
 * clef : une copie est retirée du compte, la forme de `DrawProbabilityCalculator::CHAMPION_SET_ASIDE` pour
 * l'adversaire. Quand il est d'un autre art que ses copies du deck, son `cardId` n'est pas une clef et rien n'est
 * retiré. **Ce que le relevé ne distingue pas, nommé** : un Champion remis dans le deck par un effet n'est plus
 * montré, et la copie retirée en sous-compte une.
 */
final readonly class OwnOutOfDeck
{
    /** 103.3.a.1 — l'exemplaire du Champion choisi, jamais dans le deck principal. */
    private const CHAMPION_SET_ASIDE = 1;

    public function __construct(private SeenCardsCounter $counter)
    {
    }

    /**
     * @param array<string, mixed> $projection le masque de ce siège, un pas
     *
     * @return array<string, int> clef de `$mainCards` → copies hors du deck principal
     */
    public function of(array $projection, int $seat, RiftboundDeckComposition $ownDecklist): array
    {
        $instances = [];
        foreach ($this->counter->sightings($projection) as [$owner, $zone, $card]) {
            if ($owner === $seat && ZoneId::MainDeck !== $zone) {
                self::note($instances, $card);
            }
        }
        foreach (self::hand($projection, $seat) as $card) {
            self::note($instances, $card);
        }

        $out = [];
        foreach ($instances as $cardId) {
            if (isset($ownDecklist->mainCards[$cardId])) {
                $out[$cardId] = ($out[$cardId] ?? 0) + 1;
            }
        }
        $championId = $ownDecklist->chosenChampion?->getOriginId();
        if (null !== $championId && isset($out[$championId])) {
            $out[$championId] = max(0, $out[$championId] - self::CHAMPION_SET_ASIDE);
        }

        return $out;
    }

    /**
     * @param array<string, string> $instances instance → carte
     * @param array<mixed>          $card
     */
    private static function note(array &$instances, array $card): void
    {
        $instanceId = $card['instanceId'] ?? null;
        $cardId = $card['cardId'] ?? null;
        if (\is_string($instanceId) && '' !== $instanceId && \is_string($cardId) && '' !== $cardId) {
            $instances[$instanceId] = $cardId;
        }
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return list<array<mixed>>
     */
    private static function hand(array $projection, int $seat): array
    {
        foreach (\is_array($projection['seats'] ?? null) ? $projection['seats'] : [] as $entry) {
            if (\is_array($entry) && ($entry['index'] ?? null) === $seat && \is_array($entry['hand'] ?? null)) {
                return array_values(array_filter($entry['hand'], '\is_array'));
            }
        }

        return [];
    }
}
