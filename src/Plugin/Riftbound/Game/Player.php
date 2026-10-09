<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;

/**
 * One player's state: their per-player zones (rule GameStructure.json -
 * every zone with isPerPlayer()=true on ZoneId), current Energy/Power pool
 * (rule 317.2.d: both are lost at the Expiration Step, so tracked as
 * "available this turn" counters rather than a persistent resource), Points
 * (rule 470/474, compared against Boardgame's victoryScore to win), and XP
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

    /**
     * @var array<string, int> domain id (e.g. 'fury', 'calm') => available Power symbols this turn.
     *                         Empty/absent domain = 0 available, not an error.
     *
     * <a id="luniversel-est-une-colonne"></a>
     * **Une colonne de plus depuis le schéma 1.47** : {@see AddAbility::UNIVERSAL_POWER}, le Power
     * **Universel** de la 163.2.b, « *may be spent as Power of any Domain* ». Il est rangé sous son
     * nom et jamais réparti sur un domaine — lui en inventer un le rendrait dépensable pour celui-là
     * seul, c'est-à-dire MOINS que la règle —, et ce qui le distingue est la DÉPENSE :
     * {@see self::spendPowerFor()} le sert en dernier, après le domaine demandé.
     */
    private array $powerPool = [];

    /**
     * <a id="les-poches"></a>
     * **Les POCHES FLÉCHÉES de ce Rune Pool** (377.2.b, 430.1, 002 ; schéma 1.45), clefées par
     * leur BORNE et jamais par la carte qui les a remplies ({@see ResourcePurpose} `#la-clef`).
     *
     * Ce qui est au-dessus est le pool **LIBRE** : tout ce qu'il porte paie n'importe quoi (166),
     * ce qui était la seule lecture possible jusqu'ici. Six cartes du corpus écrivent le
     * contraire — « *Use only to play spells* », « *Spend this Energy only during showdowns* » —,
     * et ce qu'elles ajoutent atterrit ici.
     *
     * **La 316.3 les vide avec le reste** : « *Each player's Rune Pool empties* » ne connaît pas
     * de poche, donc `clearExpiringResources()` n'a pas une ligne de plus à écrire.
     *
     * @var array<string, RunePocket>
     */
    private array $pockets = [];

    /**
     * <a id="les-droits-retires"></a>
     * **Schéma 1.54 — les droits retirés à ce JOUEUR pour le tour** ({@see PlayerRestriction},
     * task-145). Une liste sans doublon, vidée à la 317.2.c ; ABSENTE du payload quand elle est
     * vide, ce qui garde un snapshot sans `Brynhir` byte pour byte identique à un payload 1.53.
     *
     * @var list<PlayerRestriction>
     */
    private array $restrictions = [];

    /**
     * <a id="le-power-depense"></a>
     * **445.1 — le Power que ce joueur a RETIRÉ de son Rune Pool depuis le début du tour** (schéma
     * 1.72, task-168, [ADR 0106](../../../../docs/adr/0106-schema-1-72-le-power-depense-ce-tour.md)),
     * tous domaines confondus, pour quoi que ce soit — un sort, une unité, une activation, un coût
     * payé en résolution. Le pool se vide (167, 316.3) ; ce qui en a été DÉPENSÉ reste un fait du tour,
     * que « *If you've spent at least [A][A] this turn* » (`Sivir, Mercenary`) lit.
     *
     * Tenu au SEUL geste qui paie du Power ({@see self::spendPowerFor()}, que `RunePoolPayment`
     * appelle pour tout paiement) et remis à zéro avec le registre du tour (`Boardgame`
     * `#le-power-depense`). Retirer un `[Add]` annulé (`AddAbilities` `#lannulation-suit-la-ressource`)
     * n'est pas une dépense et n'y entre pas. ABSENT du payload à zéro.
     */
    private int $powerSpentThisTurn = 0;

    /**
     * <a id="lxp-gagnee"></a>
     * **730.1 — l'XP que ce joueur a GAGNÉE depuis le début du tour** (schéma 1.80, task-182), la somme
     * de chaque gain réellement posé par {@see self::addXp()}. L'XP marquée sur le joueur ne la dit pas :
     * une dépense (730.2) la fait redescendre dans le même tour, et « *If you've gained XP this turn* »
     * (`Wily Newtfish`) reste vrai après. Remise à zéro avec le registre du tour (`Boardgame`
     * `#le-power-depense`), ABSENTE du payload à zéro.
     */
    private int $xpGainedThisTurn = 0;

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

    /**
     * <a id="les-poches-aussi"></a>
     * Rule 317.2.d: unspent Energy and Power are lost at the Expiration Step.
     *
     * **Et les poches partent avec** (316.3, task-104) : « *Each player's Rune Pool empties. Any
     * unspent Energy and Power are lost* » ne distingue pas ce qui était fléché de ce qui ne
     * l'était pas — une poche est une part du pool et non une seconde zone ({@see RunePocket}
     * `#une-poche`). Une poche qui survivrait au tour serait une ressource que rien ne fait
     * expirer, et aucune carte du corpus n'écrit « *until end of your next turn* » sur un `[Add]`.
     */
    public function clearExpiringResources(): void
    {
        $this->energy = 0;
        $this->powerPool = [];
        $this->pockets = [];
    }

    /** @return list<RunePocket> `#les-poches` — dans l'ordre où elles ont été ouvertes. */
    public function pockets(): array
    {
        return array_values($this->pockets);
    }

    /**
     * **430.1 — la poche de CETTE borne**, ouverte si elle ne l'était pas.
     *
     * Deux `[Add]` qui flèchent la même chose remplissent la même poche ({@see ResourcePurpose}
     * `#la-clef`) : ce que la carte borne est la ressource, pas la capacité qui l'a produite.
     */
    public function pocketFor(ResourcePurpose $purpose): RunePocket
    {
        return $this->pockets[$purpose->key()] ??= new RunePocket($purpose);
    }

    /** La poche de cette borne si elle existe — sans en ouvrir aucune, pour les lecteurs. */
    public function existingPocketFor(ResourcePurpose $purpose): ?RunePocket
    {
        return $this->pockets[$purpose->key()] ?? null;
    }

    /**
     * <a id="dependable"></a>
     * **445.1 / 054 — l'Energy réellement dépensable pour CE geste** : le pool libre, plus les
     * poches dont la borne admet ce paiement.
     *
     * `null` n'est pas un geste mais l'absence de question (`#null-est-sûr` de {@see Payable}) :
     * un lecteur qui ne paie rien voit le pool libre seul, ce qui est le côté sûr.
     */
    public function spendableEnergy(?Payable $for): int
    {
        $total = $this->energy;

        foreach ($this->pockets as $pocket) {
            if ($pocket->admits($for)) {
                $total += $pocket->energy();
            }
        }

        return $total;
    }

    /**
     * `#dependable`, côté Power — la même somme par domaine.
     *
     * @return array<string, int>
     */
    public function spendablePower(?Payable $for): array
    {
        $pool = $this->powerPool;

        foreach ($this->pockets as $pocket) {
            if (!$pocket->admits($for)) {
                continue;
            }

            // `RunePocket` `#une-seule-place` — par clef de POOL, donc l'universel (163.2.b) est
            // additionné sous son nom comme un domaine : une poche le range dans `$anyPower`, et
            // cette somme n'a pas à le savoir.
            foreach ($pocket->powerByPoolKey() as $poolKey => $amount) {
                $pool[$poolKey] = ($pool[$poolKey] ?? 0) + $amount;
            }
        }

        return $pool;
    }

    /**
     * <a id="les-poches-dabord"></a>
     * **054 — les poches applicables paient EN PREMIER, et ce n'est pas un choix offert au joueur.**
     *
     * Une poche fléchée qui resterait pendant qu'une ressource libre part serait un choix fait
     * **contre** le contrôleur : le libre paie tout, le fléché ne paie que ceci, donc dépenser le
     * fléché d'abord ne lui coûte jamais rien et lui garde ce qui est encore négociable. Le joueur
     * n'a donc aucune question à répondre — l'option B du ⚖️ n°3 de la task-104 aurait ajouté une
     * attente sans occupant.
     */
    public function spendEnergyFor(int $amount, ?Payable $for): bool
    {
        if ($amount > $this->spendableEnergy($for)) {
            return false;
        }

        foreach ($this->pockets as $pocket) {
            if ($amount <= 0) {
                break;
            }

            if ($pocket->admits($for)) {
                $amount -= $pocket->takeEnergy($amount);
            }
        }

        $this->energy -= $amount;

        return true;
    }

    /**
     * `#les-poches-dabord`, côté Power — **et le Power UNIVERSEL paie EN DERNIER** (163.2.b).
     *
     * <a id="luniversel-en-dernier"></a>
     * ## Pourquoi en dernier, et pourquoi personne ne le demande
     *
     * ```
     * 163.2.b. Universal Power … may be spent as Power of any Domain.
     * ```
     *
     * C'est la ressource la **plus libre** du pool : la dépenser avant un Power du domaine demandé
     * priverait le contrôleur d'un choix futur sans rien lui rendre, exactement le raisonnement de
     * `#les-poches-dabord` lu dans l'autre sens — là une poche fléchée passe d'abord parce qu'elle
     * ne peut payer que ceci, ici l'universel passe en dernier parce qu'il peut tout payer. Les deux
     * ordres sont donc **imposés** et non offerts : « une question à réponse unique ne se pose pas »
     * (⚖️ n°2 de la task-112, décision Raulnet du 2026-09-14), et une attente de plus pour ce choix
     * n'aurait eu aucun occupant.
     *
     * **Il ne se sert jamais lui-même** : demander de l'universel ne retombe pas sur l'universel,
     * sans quoi le repli se lirait deux fois sur la même colonne.
     */
    public function spendPowerFor(string $domainId, int $amount, ?Payable $for): bool
    {
        $spendable = $this->spendablePower($for);
        $own = $spendable[$domainId] ?? 0;
        $universal = $domainId === AddAbility::UNIVERSAL_POWER
            ? 0
            : ($spendable[AddAbility::UNIVERSAL_POWER] ?? 0);

        if ($amount > $own + $universal) {
            return false;
        }

        $fromDomain = min($amount, $own);
        $this->takePowerFor($domainId, $fromDomain, $for);
        // `#luniversel-en-dernier` — ce que le domaine ne couvrait pas, et rien de plus.
        $this->takePowerFor(AddAbility::UNIVERSAL_POWER, $amount - $fromDomain, $for);
        // 445.1 — `#le-power-depense`.
        $this->powerSpentThisTurn += max(0, $amount);

        return true;
    }

    /** 445.1 — `#le-power-depense`. */
    public function powerSpentThisTurn(): int
    {
        return $this->powerSpentThisTurn;
    }

    /** 445.1 — le tour change : `#le-power-depense` repart de zéro (`Boardgame` `#le-power-depense`). */
    public function forgetPowerSpent(): void
    {
        $this->powerSpentThisTurn = 0;
        // 730.1 — `#lxp-gagnee`, le même cycle de vie.
        $this->xpGainedThisTurn = 0;
    }

    /**
     * `#les-poches-dabord` appliqué à UNE colonne du pool — les poches applicables d'abord, le pool
     * libre ensuite. L'appelant a déjà vérifié que la colonne porte `$amount`.
     */
    private function takePowerFor(string $poolKey, int $amount, ?Payable $for): void
    {
        if ($amount <= 0) {
            return;
        }

        foreach ($this->pockets as $pocket) {
            if ($amount <= 0) {
                break;
            }

            if ($pocket->admits($for)) {
                $amount -= $pocket->takePower($poolKey, $amount);
            }
        }

        if ($amount > 0) {
            // Jamais une colonne posée à zéro qui n'existait pas : `powerPool()` est servi tel quel
            // à l'écran, et un domaine apparu sans qu'aucun Power n'y soit jamais arrivé serait un
            // fait fabriqué.
            $this->powerPool[$poolKey] = $this->powerAvailable($poolKey) - $amount;
        }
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
     * La 470 (un Score, donc la 471 — conquérir ou tenir) est un **fait de plateau** : trois
     * appelants la portent (`ScoreHolds`, `BurnOut` pour la 432.3.c, `CombatProcess`). La 194.1.c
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
        // 730.1 — `#lxp-gagnee` : seul un gain en est un.
        $this->xpGainedThisTurn += max(0, $amount);
    }

    /** 730.1 — `#lxp-gagnee`. */
    public function xpGainedThisTurn(): int
    {
        return $this->xpGainedThisTurn;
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

    /** 054.1 — retirer ce droit jusqu'à la fin du tour (317.2.c). Deux fois le même n'en fait qu'un. */
    public function restrict(PlayerRestriction $restriction): void
    {
        if (!in_array($restriction, $this->restrictions, true)) {
            $this->restrictions[] = $restriction;
        }
    }

    /** @return list<PlayerRestriction> */
    public function restrictions(): array
    {
        return $this->restrictions;
    }

    /**
     * <a id="peut-jouer"></a>
     * **054.1 / 353 — ce joueur peut-il JOUER une carte de ces classifications ?** Le lecteur unique
     * ({@see PlayerRestriction} `#un-lecteur`), et il rend le droit qui refuse, ou `null`.
     *
     * @param list<string> $cardTypeIds
     */
    public function forbiddenToPlay(array $cardTypeIds): ?PlayerRestriction
    {
        foreach ($this->restrictions as $restriction) {
            if ($restriction->forbids($cardTypeIds)) {
                return $restriction;
            }
        }

        return null;
    }

    /** 317.2.c — « *All "this turn" effects expire simultaneously* ». */
    public function clearRestrictions(): void
    {
        $this->restrictions = [];
    }

    public function jsonSerialize(): array
    {
        return [
            'index' => $this->index,
            'displayName' => $this->displayName,
            'energy' => $this->energy,
            'powerPool' => $this->powerPool,
            // Schéma 1.45 — `#les-poches`. ABSENTE quand il n'y en a aucune, ce qui garde tout
            // snapshot d'une partie sans `[Add]` fléché byte pour byte identique à un payload 1.44.
            ...($this->pockets === [] ? [] : ['pockets' => array_values($this->pockets)]),
            // Schéma 1.54 — `#les-droits-retires`, ABSENTE quand aucun droit n'est retiré.
            ...($this->restrictions === [] ? [] : ['restrictions' => array_map(
                static fn (PlayerRestriction $restriction): array => [
                    'permission' => $restriction->value,
                    'duration' => 'this_turn',
                ],
                $this->restrictions,
            )]),
            // Schéma 1.72 — `#le-power-depense`, ABSENT à zéro.
            ...($this->powerSpentThisTurn === 0 ? [] : ['powerSpentThisTurn' => $this->powerSpentThisTurn]),
            // Schéma 1.80 — `#lxp-gagnee`, ABSENTE à zéro.
            ...($this->xpGainedThisTurn === 0 ? [] : ['xpGainedThisTurn' => $this->xpGainedThisTurn]),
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
        // Schéma 1.45 — une borne inconnue LÈVE ({@see ResourcePurpose::fromArray()}) : un payload
        // 1.44 n'a pas la clef et se relit « tout ce que le pool porte est librement dépensable »,
        // ce qui est la lecture EXACTE de ce que le moteur savait alors écrire.
        foreach (is_array($data['pockets'] ?? null) ? $data['pockets'] : [] as $pocket) {
            $read = RunePocket::fromArray(is_array($pocket) ? $pocket : []);
            $player->pockets[$read->purpose->key()] = $read;
        }
        // Schéma 1.54 — un payload 1.53 n'a pas la clef et se relit « aucun joueur n'est interdit
        // de rien », la lecture EXACTE : le compilateur refusait `play_cards` et `play_spells` par
        // leur nom. Une valeur ou une durée inconnue LÈVE, jamais un droit lu à moitié.
        foreach (is_array($data['restrictions'] ?? null) ? $data['restrictions'] : [] as $restriction) {
            if (!is_array($restriction) || ($restriction['duration'] ?? null) !== 'this_turn') {
                throw new \InvalidArgumentException('Rule 317.2.c: a player restriction lasts this turn, and nothing else.');
            }

            $player->restrict(PlayerRestriction::from((string) ($restriction['permission'] ?? '')));
        }
        // Schéma 1.72 — un payload 1.71 n'a pas la clef et se lit « ***rien de dépensé ce tour*** »,
        // lecture EXACTE : le compilateur refusait `resource_spent:power`, rien ne lisait ce fait. Une
        // valeur qui n'est pas un entier positif LÈVE.
        $spent = $data['powerSpentThisTurn'] ?? 0;

        if (!is_int($spent) || $spent < 0) {
            throw new \InvalidArgumentException('Rule 444.1: the Power spent this turn is a count.');
        }

        $player->powerSpentThisTurn = $spent;
        // Schéma 1.80 — un payload 1.79 n'a pas la clef et se lit « *aucune XP gagnée ce tour* »,
        // lecture EXACTE : le compilateur refusait `has_gained_xp_this_turn`. Une valeur qui n'est pas
        // un entier positif LÈVE.
        $gained = $data['xpGainedThisTurn'] ?? 0;

        if (!is_int($gained) || $gained < 0) {
            throw new \InvalidArgumentException('Rule 730.1: the XP gained this turn is a count.');
        }

        $player->xpGainedThisTurn = $gained;

        foreach (['hand', 'mainDeck', 'runeDeck', 'trash', 'base', 'legendZone', 'championZone', 'banishment'] as $zoneName) {
            foreach (Zone::fromArray($data[$zoneName])->cards() as $card) {
                $player->{$zoneName}->add($card);
            }
        }

        return $player;
    }
}
