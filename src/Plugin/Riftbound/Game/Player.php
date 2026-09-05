<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * One player's state: their per-player zones (rule GameStructure.json -
 * every zone with isPerPlayer()=true on ZoneId), current Energy/Power pool
 * (rule 317.2.d: both are lost at the Expiration Step, so tracked as
 * "available this turn" counters rather than a persistent resource), Points
 * (rule 468/472, compared against Boardgame's victoryScore to win), and XP
 * (rule 728-733: NOT itself a Game Object, unlike every card-backed zone
 * here, but still a per-player counter the engine must track).
 *
 * $index is this player's position in Boardgame::$players (0 or 1 for the
 * MVP) - used throughout CardAst's runtime-facing ReferenceNode roles
 * (controller/opponent/all_opponents) to resolve "you"/"an opponent" without
 * re-deriving it from identity each time.
 */
final class Player implements \JsonSerializable
{
    public readonly Zone $hand;
    public readonly Zone $mainDeck;
    public readonly Zone $runeDeck;
    public readonly Zone $trash;
    public readonly Zone $base;
    public readonly Zone $legendZone;
    public readonly Zone $championZone;
    public readonly Zone $banishment;

    /** @var array<string, int> domain id (e.g. 'fury', 'calm') => available Power symbols this turn. Empty/absent domain = 0 available, not an error. */
    private array $powerPool = [];

    public function __construct(
        public readonly int $index,
        public readonly string $displayName,
        private int $energy = 0,
        private int $points = 0,
        private int $xp = 0,
    ) {
        $this->hand = new Zone(ZoneId::Hand, ordered: false);
        $this->mainDeck = new Zone(ZoneId::MainDeck, ordered: true);
        $this->runeDeck = new Zone(ZoneId::RuneDeck, ordered: true);
        $this->trash = new Zone(ZoneId::Trash, ordered: false);
        $this->base = new Zone(ZoneId::Base, ordered: false);
        $this->legendZone = new Zone(ZoneId::LegendZone, ordered: false);
        $this->championZone = new Zone(ZoneId::ChampionZone, ordered: false);
        $this->banishment = new Zone(ZoneId::Banishment, ordered: false);
    }

    /** @return list<Zone> every per-player zone this player owns, for callers that need to search "any zone I control" without listing them all by hand. */
    public function zones(): array
    {
        return [$this->hand, $this->mainDeck, $this->runeDeck, $this->trash, $this->base, $this->legendZone, $this->championZone, $this->banishment];
    }

    public function findZoneOf(string $instanceId): ?Zone
    {
        foreach ($this->zones() as $zone) {
            if ($zone->contains($instanceId)) {
                return $zone;
            }
        }

        return null;
    }

    public function energy(): int
    {
        return $this->energy;
    }

    public function setEnergy(int $energy): void
    {
        $this->energy = max(0, $energy);
    }

    public function spendEnergy(int $amount): bool
    {
        if ($amount > $this->energy) {
            return false;
        }
        $this->energy -= $amount;

        return true;
    }

    public function powerAvailable(string $domainId): int
    {
        return $this->powerPool[$domainId] ?? 0;
    }

    /** @return array<string, int> */
    public function powerPool(): array
    {
        return $this->powerPool;
    }

    public function addPower(string $domainId, int $amount = 1): void
    {
        $this->powerPool[$domainId] = ($this->powerPool[$domainId] ?? 0) + $amount;
    }

    public function spendPower(string $domainId, int $amount = 1): bool
    {
        if ($this->powerAvailable($domainId) < $amount) {
            return false;
        }
        $this->powerPool[$domainId] -= $amount;

        return true;
    }

    /** Rule 317.2.d: unspent Energy and Power are lost at the Expiration Step. */
    public function clearExpiringResources(): void
    {
        $this->energy = 0;
        $this->powerPool = [];
    }

    public function points(): int
    {
        return $this->points;
    }

    /**
     * Les DEUX portes par lesquelles un joueur gagne un point, et elles n'ont rien en commun.
     *
     * ```
     * 194.1.a/b. [Players can gain points via] Holding / Conquering a Battlefield.
     * 194.1.c.   [… via] Spells, Triggered Abilities and Activated Abilities that instruct them
     *            to gain one or more points.
     * 194.4.     Players cannot have less than 0 points.
     * ```
     *
     * La 468 (un Score, donc la 469 — conquérir ou tenir) est un **fait de plateau** : trois
     * appelants la portent (`ScoreHolds`, `BurnOut` pour la 431.3.c, `CombatProcess`). La 194.1.c
     * est l'autre porte — un **texte de carte** qui l'instruit, et qui arrive ici par
     * `EffectExecutor` (`ExecutableEffect::GainPoint` `#pas-un-score`) sans qu'aucun Battlefield ne
     * change de main.
     *
     * **Le plancher est celui de la 194.4**, et il vaut pour les deux : rien ne fait descendre un
     * total sous zéro.
     */
    public function addPoints(int $amount): void
    {
        $this->points = max(0, $this->points + $amount);
    }

    public function xp(): int
    {
        return $this->xp;
    }

    /** Rule 728-733: XP has no upper limit and is never lost at the Expiration Step, unlike Energy/Power. */
    public function addXp(int $amount): void
    {
        $this->xp = max(0, $this->xp + $amount);
    }

    /**
     * **730.2 — dépenser de l'XP**, le miroir d'`addXp()` et son contraire sur un point.
     *
     * ```
     * 730.2. To Spend XP, reduce the value of XP marked on the Player.
     * ```
     *
     * <a id="elle-leve"></a>
     * **Elle LÈVE plutôt que de borner à zéro**, là où `addXp()` borne — et l'asymétrie est
     * délibérée. Un gain négatif est une arithmétique dont le plancher est une règle de ressource ;
     * une **dépense** est un COÛT, et un coût qu'on ne peut pas payer ne doit pas se payer à moitié
     * (358.2). L'offre a déjà vérifié que le solde couvre (`RiftboundActivations` `#completable`),
     * donc atteindre ce refus veut dire qu'on a contourné la liste — la stance des deux gardes de
     * `PlayCard::assertLocation()` `#deux-gardes`.
     */
    public function spendXp(int $amount): void
    {
        if ($amount < 0) {
            throw new \LogicException('Rule 730.2: spending a negative amount of XP is a gain (730.1).');
        }

        if ($amount > $this->xp) {
            throw new \LogicException(
                sprintf('Rule 730.2: player %d cannot spend %d XP with %d marked.', $this->index, $amount, $this->xp),
            );
        }

        $this->xp -= $amount;
    }

    public function jsonSerialize(): array
    {
        return [
            'index' => $this->index,
            'displayName' => $this->displayName,
            'energy' => $this->energy,
            'powerPool' => $this->powerPool,
            'points' => $this->points,
            'xp' => $this->xp,
            'hand' => $this->hand,
            'mainDeck' => $this->mainDeck,
            'runeDeck' => $this->runeDeck,
            'trash' => $this->trash,
            'base' => $this->base,
            'legendZone' => $this->legendZone,
            'championZone' => $this->championZone,
            'banishment' => $this->banishment,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $player = new self(
            index: $data['index'],
            displayName: $data['displayName'],
            energy: $data['energy'] ?? 0,
            points: $data['points'] ?? 0,
            xp: $data['xp'] ?? 0,
        );
        foreach ($data['powerPool'] ?? [] as $domainId => $amount) {
            $player->addPower($domainId, $amount);
        }
        foreach (['hand', 'mainDeck', 'runeDeck', 'trash', 'base', 'legendZone', 'championZone', 'banishment'] as $zoneName) {
            foreach (Zone::fromArray($data[$zoneName])->cards() as $card) {
                $player->{$zoneName}->add($card);
            }
        }

        return $player;
    }
}
