<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le comptage des cartes adverses vues** — la case `seen_cards_count` du niveau 2 (guideline §2.2, « *le
 * comptage des cartes vues* »). Un service logique, pur : il lit un {@see PublicHistory} et rend des
 * {@see SeenCards}. Il ne tient ni `Boardgame`, ni `Player`, ni `Zone` : il lit des tableaux, ceux que le masque a
 * rendus (⚖️ D2, fiche 1.14 — l'historique public est la suite des projections masquées).
 *
 * <a id="vue"></a>
 * ## Ce que « vue » veut dire : le relevé des clefs du masque
 *
 * Une carte adverse est **vue** quand le masque (`RiftboundSessionProjection::project(..., $forSeat)`) l'a montrée
 * **par identifiant d'instance et de carte** (`instanceId`, `cardId`, la forme de `RiftboundHandView::describe()`).
 * Le compteur ne lit QUE les clefs suivantes, relevées dans le masque, et aucune autre — une clef qu'il ne nomme pas
 * (une `hand` adverse injectée, par exemple) n'est jamais lue :
 *
 * | Clef du masque | À qui la carte | Zone écrite |
 * |---|---|---|
 * | `seats[i].legend` (une carte) | le siège `i` | `legend_zone` |
 * | `seats[i].champion` (une carte) | le siège `i` | `champion_zone` |
 * | `seats[i].runes[]` | le siège `i` | `base` |
 * | `seats[i].permanents[]` | le siège `i` | `base` |
 * | `seats[i].permanents[].attachments[]` | son `controller` (718.5.e) | `base` |
 * | `seats[i].floating[]` (runes flottantes, 417) | le siège `i` | `rune_deck` |
 * | `seats[i].trash[]` (108.2.d) | le siège `i` | `trash` |
 * | `seats[i].banishment[]` (108.6.e) | le siège `i` | `banishment` |
 * | `battlefields[].units[]` | son `controller` | `battlefield` |
 * | `battlefields[].units[].attachments[]` | son `controller` | `battlefield` |
 * | `battlefields[].facedown.cards[]` (au seul siège qui peut la lire, 128.4) | `controller` du lieu | `facedown_zone` |
 * | `chain.items[].card` | le `controller` de l'item | `chain` |
 * | `shown[].cards[]`, `kind: banish` (428) | le `seat` de l'entrée | `banishment` |
 * | `shown[].cards[]`, `kind: reveal` (425.1) | le `seat` de l'entrée | `main_deck` (`#revele`) |
 *
 * Ce qui n'est **pas** lu, et pourquoi :
 *
 * - `seats[i].hand` — `null` pour l'adversaire (108.7, 128) ; pour soi, ce sont ses propres cartes ;
 * - `seats[i].adds[]` — un doublon de `runes` / `permanents` (les mêmes instances) ;
 * - `battlefields[].card` — le carton du lieu : le masque ne dit pas à qui il appartient, et son `controller` est
 *   celui du lieu (190.2.b), pas un propriétaire ;
 * - `battlefields[].facedown.count` — **une carte cachée (811) est une EXISTENCE, pas une carte** : le masque de
 *   l'adversaire n'en montre que le nombre, sans identifiant, donc rien n'en est compté ; le jour où elle sort
 *   (jouée, révélée), elle est vue là où elle apparaît, une fois ;
 * - `chain.items[].source`, `seats[i].conditions[].source`, `awaiting.detail.source` — la carte qui PORTE une
 *   capacité : soit elle est déjà dans une zone lue ci-dessus, soit son `instanceId` est `null` (393) ;
 * - tout le reste (`handCount`, `mainDeckCount`, `pockets`, `turn`…) — des comptes, pas des cartes.
 *
 * **Le propriétaire lu est celui que le masque dit** : l'index du siège pour ses zones, le `controller` pour une
 * unité, un attaché ou un item de Chain. Le masque ne sert aucun `owner` ; une unité adverse dont « soi » a pris le
 * contrôle (391.5.b) est donc lue comme la sienne tant qu'il la contrôle.
 *
 * <a id="copies"></a>
 * ## Une copie se reconnaît à son instance
 *
 * Le masque sert l'`instanceId` de chaque carte qu'il décrit : une même instance vue dans deux zones successives
 * (jouée, sur la Chain, puis au Trash) compte **une** ; deux instances d'une même carte comptent **deux**. Une entrée
 * sans `instanceId` ou sans `cardId` n'a pas d'identité et n'est pas comptée — rien n'est inventé à sa place.
 *
 * `firstZone` est la zone de la **première** apparition de la carte (toutes copies confondues), dans l'ordre des
 * pas, puis, au sein d'un pas, dans l'ordre du tableau ci-dessus.
 *
 * <a id="revele"></a>
 * ## Une révélation ne dit pas d'où
 *
 * `shown[].cards[]` porte l'instance et la carte, jamais la zone d'où elle a été révélée. Le compteur écrit
 * `main_deck` : une carte révélée qui reste ensuite dans une zone publique y est relevée au même pas (le tableau la
 * lit avant `shown`), et `main_deck` n'est retenu que pour une carte vue par la seule révélation.
 *
 * <a id="soi"></a>
 * ## Qui est l'adversaire
 *
 * `PublicHistory::$seatIndex` dit qui est « soi » ; en Duel (deux sièges, le seul mode du moteur) l'autre siège est
 * l'adversaire. Une carte lue comme celle de « soi » ne compte jamais.
 *
 * <a id="pli"></a>
 * ## Un pli, pas deux calculs
 *
 * {@see self::count()} est le pli de {@see self::extend()} sur les pas de l'historique (task 3.8) : le relevé
 * ({@see SeenTally}) garde les instances vues, donc un pas de plus s'y ajoute sans relire les précédents. Le service
 * de croyance prolonge la Connaissance par `extend()` et la recalcule par `tally()` — une seule logique, celle-ci.
 */
final readonly class SeenCardsCounter
{
    public function count(PublicHistory $history): SeenCards
    {
        return $this->tally($history)->seenCards();
    }

    /** Le relevé d'un historique entier : le pli de {@see self::extend()} sur ses pas, dans l'ordre (`#pli`). */
    public function tally(PublicHistory $history): SeenTally
    {
        if (!\in_array($history->seatIndex, [0, 1], true)) {
            throw new \InvalidArgumentException(sprintf('A Duel has seats 0 and 1, not %d.', $history->seatIndex));
        }

        $tally = new SeenTally(1 - $history->seatIndex);
        foreach ($history->steps as $step) {
            $tally = $this->extend($tally, $step);
        }

        return $tally;
    }

    /** Le relevé prolongé d'un pas : ce que ce pas montre de neuf s'ajoute, une instance déjà vue ne compte pas. */
    public function extend(SeenTally $tally, PublicStep $step): SeenTally
    {
        $seen = $tally->cards();
        foreach ($this->sightings($step->projection) as [$seat, $zone, $card]) {
            $instanceId = $card['instanceId'] ?? null;
            $cardId = $card['cardId'] ?? null;
            if ($seat !== $tally->opponentSeat || !self::isId($instanceId) || !self::isId($cardId)) {
                continue;
            }
            $seen[$cardId] ??= ['zone' => $zone, 'instances' => []];
            $seen[$cardId]['instances'][$instanceId] = true;
        }

        return new SeenTally($tally->opponentSeat, $seen);
    }

    /**
     * Chaque carte que le masque montre dans un pas, avec le siège à qui elle est lue et sa zone — dans l'ordre du
     * relevé (`#vue`). Public pour une seconde lecture du même relevé, celle des propres cartes d'un siège sorties
     * de son deck (`OwnOutOfDeck`, task 3.8) : une seule définition de « montrée par le masque ».
     *
     * @param array<string, mixed> $projection
     *
     * @return list<array{0: int|null, 1: ZoneId, 2: array<mixed>}>
     */
    public function sightings(array $projection): array
    {
        $out = [];
        foreach (self::listOf($projection['seats'] ?? null) as $seat) {
            $out = [...$out, ...$this->seatSightings($seat)];
        }
        foreach (self::listOf($projection['battlefields'] ?? null) as $battlefield) {
            $out = [...$out, ...$this->battlefieldSightings($battlefield)];
        }
        $chain = $projection['chain'] ?? null;
        foreach (self::listOf(\is_array($chain) ? ($chain['items'] ?? null) : null) as $item) {
            if (\is_array($item['card'] ?? null)) {
                $out[] = [self::seatOf($item['controller'] ?? null), ZoneId::Chain, $item['card']];
            }
        }
        foreach (self::listOf($projection['shown'] ?? null) as $shown) {
            $zone = 'banish' === ($shown['kind'] ?? null) ? ZoneId::Banishment : ZoneId::MainDeck;
            foreach (self::listOf($shown['cards'] ?? null) as $card) {
                $out[] = [self::seatOf($shown['seat'] ?? null), $zone, $card];
            }
        }

        return $out;
    }

    /**
     * @param array<mixed> $seat
     *
     * @return list<array{0: int|null, 1: ZoneId, 2: array<mixed>}>
     */
    private function seatSightings(array $seat): array
    {
        $index = self::seatOf($seat['index'] ?? null);
        $out = [];
        foreach (['legend' => ZoneId::LegendZone, 'champion' => ZoneId::ChampionZone] as $key => $zone) {
            if (\is_array($seat[$key] ?? null)) {
                $out[] = [$index, $zone, $seat[$key]];
            }
        }
        foreach (self::listOf($seat['runes'] ?? null) as $card) {
            $out[] = [$index, ZoneId::Base, $card];
        }
        foreach (self::listOf($seat['permanents'] ?? null) as $card) {
            $out[] = [$index, ZoneId::Base, $card];
            $out = [...$out, ...self::attachments($card, ZoneId::Base)];
        }
        $lists = ['floating' => ZoneId::RuneDeck, 'trash' => ZoneId::Trash, 'banishment' => ZoneId::Banishment];
        foreach ($lists as $key => $zone) {
            foreach (self::listOf($seat[$key] ?? null) as $card) {
                $out[] = [$index, $zone, $card];
            }
        }

        return $out;
    }

    /**
     * @param array<mixed> $battlefield
     *
     * @return list<array{0: int|null, 1: ZoneId, 2: array<mixed>}>
     */
    private function battlefieldSightings(array $battlefield): array
    {
        $out = [];
        foreach (self::listOf($battlefield['units'] ?? null) as $unit) {
            $out[] = [self::seatOf($unit['controller'] ?? null), ZoneId::Battlefield, $unit];
            $out = [...$out, ...self::attachments($unit, ZoneId::Battlefield)];
        }
        $facedown = $battlefield['facedown'] ?? null;
        $controller = self::seatOf($battlefield['controller'] ?? null);
        foreach (self::listOf(\is_array($facedown) ? ($facedown['cards'] ?? null) : null) as $card) {
            $out[] = [$controller, ZoneId::FacedownZone, $card];
        }

        return $out;
    }

    /**
     * @param array<mixed> $carrier
     *
     * @return list<array{0: int|null, 1: ZoneId, 2: array<mixed>}>
     */
    private static function attachments(array $carrier, ZoneId $zone): array
    {
        $out = [];
        foreach (self::listOf($carrier['attachments'] ?? null) as $attached) {
            $out[] = [self::seatOf($attached['controller'] ?? null), $zone, $attached];
        }

        return $out;
    }

    /** @return list<array<mixed>> */
    private static function listOf(mixed $value): array
    {
        if (!\is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, '\is_array'));
    }

    private static function seatOf(mixed $value): ?int
    {
        return \is_int($value) ? $value : null;
    }

    /** @phpstan-assert-if-true non-empty-string $value */
    private static function isId(mixed $value): bool
    {
        return \is_string($value) && '' !== $value;
    }
}
