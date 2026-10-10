<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * A Battlefield in the shared Battlefield Zone (rule 172: their COUNT
 * is dictated by Mode of Play, e.g. rule 487.4's "2" for the 1v1 Duel MVP
 * mode). Wraps a CardInstance (a Battlefield IS a card, per
 * GameStructure.json's cardTypes list) rather than duplicating identity/zone
 * tracking, adding only the battlefield-specific state rule 190 describes:
 * Control (nullable - rule 190.2.b, "Controlled by no one" is a legal
 * state), Contested status (rule 190.3), its own Facedown Zone (rule
 * GameStructure.json: "Each Battlefield has a Facedown Zone with a maximum
 * occupancy of one card") — and, since the task-06 slice, **the Units
 * present here**.
 *
 * <a id="units"></a>
 * ## `$units` — la zone qui manquait, et ce qu'elle débloque
 *
 * La 141.1.a.1 est explicite : « *Units are at one of several **Locations** while on the Board: a
 * Battlefield or their Base.* » Une des deux moitiés existait (`Player::$base`), l'autre non — et
 * son absence était le blocage nommé de **cinq** sous-étapes du Cleanup (323.5, 323.7, 323.8,
 * 323.9, 323.10), du Standard Move (144) et du Combat tout entier. C'est un `Zone` et pas une
 * liste, parce que c'en est une : `ZoneId::Battlefield` existait déjà dans le vocabulaire fermé et
 * la 107.2 la met **sur le Board**, donc une unité qui s'y trouve est un Game Object comme un
 * autre — inventoriée par le Cleanup, trouvable par `Boardgame::findCard()`, tuable par la 323.4.
 *
 * <a id="contested"></a>
 * ## Contested porte QUI l'a appliqué, et ce n'est pas un confort
 *
 * Le champ était un booléen ; il est devenu l'index du siège, parce que **trois règles distinctes
 * demandent le nom** et qu'aucune ne peut s'en passer :
 *
 * ```
 * 190.3.a.1.  Units moving to or being played to a battlefield apply Contested status if that
 *             battlefield is not already Contested and that Unit's controller does not already
 *             control that battlefield.
 * 323.7.a.    The Showdown remains Staged … as long as it is Contested and has units present
 *             controlled by the player that applied Contested.
 * 323.10.     Remove Contested status from each Battlefield without Units controlled by the player
 *             who applied Contested to that Battlefield…
 * 466.2.c.1.  The Attacker is the player whose unit(s) applied the Contested status.
 * ```
 *
 * La dernière est celle qui tranche le ⚖️ n°1 de la spec : **il n'y a pas de déclaration d'attaque
 * en Duel**. Un Combat est Staged par la simple co-présence (463) et les désignations se
 * *dérivent* de ce champ — donc un booléen aurait rendu Attacker et Defender indiscernables.
 *
 * `isContested()` en dérive plutôt que de vivre à côté : deux champs pourraient se contredire, une
 * dérivation ne le peut pas (même discipline que `TurnState`).
 */
final class Battlefield implements \JsonSerializable
{
    public readonly Zone $facedownZone;

    /**
     * 141.1.a.1 / 107.2 — les Units présentes **ici**. Voir `#units`.
     *
     * Non ordonnée : la 146.1 fait d'une Location une appartenance, pas un rang. Rien dans les
     * règles du Combat ne lit un ordre de présence — la 467.2.c ordonne l'**assignation** de
     * dégâts, ce qui est une décision du joueur qui assigne et non une propriété de la zone.
     */
    public readonly Zone $units;

    public function __construct(
        public readonly CardInstance $card,
        private ?int $controllerIndex = null,
        private ?int $contestedBy = null,
    ) {
        $this->facedownZone = new Zone(ZoneId::FacedownZone, ordered: false);
        $this->units = new Zone(ZoneId::Battlefield, ordered: false);
    }

    /** Rule 190.2.b: null means "Controlled by no one", a legal state. */
    public function controllerIndex(): ?int
    {
        return $this->controllerIndex;
    }

    public function setController(?int $playerIndex): void
    {
        $this->controllerIndex = $playerIndex;
    }

    /** Rule 190.3: temporary status while a Unit not belonging to the current controller is present. */
    public function isContested(): bool
    {
        return $this->contestedBy !== null;
    }

    /**
     * 190.3.a.1 / 466.2.c.1 — le siège qui a appliqué Contested, `null` si le Battlefield ne l'est
     * pas. Voir `#contested` : c'est ce champ qui décide de l'Attacker.
     */
    public function contestedBy(): ?int
    {
        return $this->contestedBy;
    }

    /**
     * 190.3.a.1 — un siège conteste, **si personne ne conteste déjà** et s'il ne contrôle pas déjà
     * ce Battlefield.
     *
     * Les deux gardes sont dans la règle et pas des précautions : « *if that battlefield is **not
     * already Contested** and that Unit's controller does **not already control** that
     * battlefield* ». La première est ce qui fait qu'un Battlefield n'a jamais qu'un contestataire,
     * donc jamais deux Attackers.
     */
    public function applyContested(int $seatIndex): void
    {
        if ($this->contestedBy !== null || $this->controllerIndex === $seatIndex) {
            return;
        }

        $this->contestedBy = $seatIndex;
    }

    /** 323.10 / 468.5.a — le statut tombe. */
    public function clearContested(): void
    {
        $this->contestedBy = null;
    }

    /**
     * Les sièges qui ont au moins une Unit **ici**, dans l'ordre des index.
     *
     * @return list<int>
     */
    public function occupyingSeats(?PrintedCharacteristics $printed = null): array
    {
        $seats = [];

        foreach ($this->units->cards() as $unit) {
            if (self::standsAlone($unit, $printed)) {
                continue;
            }

            $seats[$unit->controllerIndex()] = true;
        }

        ksort($seats);

        return array_map(intval(...), array_keys($seats));
    }

    /**
     * Les Units de ce siège **ici** ; avec un lecteur de caractéristiques, sans les gears non-unité non attachés
     * (`#un-gear-n-occupe-rien`).
     *
     * @return list<CardInstance>
     */
    public function unitsOf(int $seatIndex, ?PrintedCharacteristics $printed = null): array
    {
        return array_values(array_filter(
            $this->units->cards(),
            static fn (CardInstance $unit): bool => $unit->controllerIndex() === $seatIndex
                && !self::standsAlone($unit, $printed),
        ));
    }

    /**
     * <a id="un-gear-n-occupe-rien"></a>
     * **170.11.a / 190.4 — un gear non-unité NON ATTACHÉ est à ce Battlefield sans l'occuper** (task-222).
     *
     * ```
     * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
     * 190.4.a.  If a player controls Units at a Battlefield, outside of Combat, they maintain Control …
     * 152.1.    A Gear's Location is the Base or Battlefield it currently occupies.
     * ```
     *
     * La zone `units` porte tout ce qui est À ce Battlefield (152.1, comme la Base porte unités et gears), donc les
     * questions qui ne parlent que d'UNITÉS — occupation, contrôle, Contested, Showdown, Combat, ses participants —
     * filtrent le gear `[Deploy]` posé là (830.1.b.1), le seul producteur durable d'un gear non-unité non attaché à un
     * Battlefield. **Un gear ATTACHÉ garde la lecture d'avant** : il voyage avec son porteur (719.3.a) et ne change
     * jamais l'ensemble des sièges présents. **Sans lecteur** (`null`, un plateau monté à la main), rien n'est filtré :
     * la Might nulle d'un identifiant que le corpus ne décrit pas n'est pas un type (`Cleanup` `#pas-la-might`).
     */
    private static function standsAlone(CardInstance $card, ?PrintedCharacteristics $printed): bool
    {
        if ($printed === null || $card->attachedToInstanceId() !== null) {
            return false;
        }

        $types = $printed->cardTypesOf($card);

        return in_array('gear', $types, true) && !in_array('unit', $types, true);
    }

    /**
     * **323.7 / 323.7.a** — un Showdown est-il **Staged** ici ?
     *
     * ```
     * 323.7.   Mark a Showdown as Staged at each Battlefield that Contested was applied to.
     * 323.7.a. The Showdown remains Staged at that Battlefield as long as it is Contested and has
     *          units present controlled by the player that applied Contested.
     * ```
     *
     * <a id="derive"></a>
     * **Dérivé et jamais marqué, et c'est la doctrine de `TurnState` appliquée telle quelle.** La
     * 323.7 dit « marquer » et la 323.7.a donne aussitôt la condition sous laquelle la marque
     * *survit* — c'est-à-dire que la marque n'est que le nom de cette condition. Un champ stocké
     * pourrait contredire les unités présentes ; une dérivation ne le peut pas, et la 463.2 (« *If
     * Staged Combats stop being Staged before the Steps of Combat are initiated, they are not
     * resolved* ») tombe alors gratuitement au lieu d'être un effacement à ne pas oublier.
     */
    public function showdownIsStaged(?PrintedCharacteristics $printed = null): bool
    {
        return $this->contestedBy !== null && $this->unitsOf($this->contestedBy, $printed) !== [];
    }

    /**
     * **323.8 / 323.9 / 463** — un Combat est-il **Staged** ici ?
     *
     * ```
     * 323.8.   Mark a Combat as Staged at each Battlefield that Contested was applied to that have
     *          Units present controlled by opposing players, and that has no ongoing Combat.
     * 323.9.   7a. If Units of two opposing players are no longer present at a Battlefield that has a
     *          Combat Staged before it has opened, …
     * 463.     Combat is considered Staged if there are units controlled by two opposing players at
     *          a Battlefield but the Steps of Combat have not been initiated.
     * ```
     *
     * **La 463 est ce qui tranche le ⚖️ n°1** : la co-présence suffit, il n'existe aucune
     * déclaration d'attaque distincte du Move. Dérivé pour la raison de `showdownIsStaged()`
     * (`#derive`), ce qui rend la 323.9 (« cesse d'être Staged ») vraie sans une ligne.
     */
    public function combatIsStaged(?PrintedCharacteristics $printed = null): bool
    {
        return $this->contestedBy !== null && count($this->occupyingSeats($printed)) >= 2;
    }

    /**
     * <a id="le-meme-objet"></a>
     * **439.1.a — le même Battlefield, sous une autre carte** (task-179) : « *The replacing token is
     * treated as the same Game Object as the card or token it replaced* ». Le contrôle, Contested,
     * les unités présentes et la Facedown Zone sont ceux du LIEU et voyagent tels quels ; seule la
     * carte change, et `{@see \App\Plugin\Riftbound\Game\Action\Replace}` lui garde l'identifiant
     * d'instance — c'est ce qui fait hériter les effets et statuts posés sur elle (439.1, 439.7.b).
     */
    public function withCard(CardInstance $card): self
    {
        $replaced = new self($card, $this->controllerIndex, $this->contestedBy);

        foreach ($this->facedownZone->cards() as $hidden) {
            $replaced->facedownZone->add($hidden);
        }

        foreach ($this->units->cards() as $unit) {
            $replaced->units->add($unit);
        }

        return $replaced;
    }

    public function jsonSerialize(): array
    {
        return [
            'card' => $this->card,
            'controllerIndex' => $this->controllerIndex,
            'contestedBy' => $this->contestedBy,
            'facedownZone' => $this->facedownZone,
            'units' => $this->units,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $battlefield = new self(
            card: CardInstance::fromArray($data['card']),
            controllerIndex: $data['controllerIndex'] ?? null,
            // 1.11 → 1.12 : `contested` était un booléen, et son absence ici est la lecture EXACTE
            // d'un payload 1.11 plutôt qu'un défaut — rien n'appliquait Contested avant cette
            // tranche (aucun appelant de l'ancien `setContested()`), donc aucun 1.11 ne peut porter
            // `contested: true`. Même raisonnement que le `sourceAbilityIndex` de la 1.10.
            contestedBy: isset($data['contestedBy']) ? (int) $data['contestedBy'] : null,
        );
        foreach (Zone::fromArray($data['facedownZone'])->cards() as $card) {
            $battlefield->facedownZone->add($card);
        }
        // Absente d'un payload 1.11 : aucune zone n'y portait d'unité, donc « vide » est ce que ce
        // plateau disait, pas ce qu'on suppose.
        if (isset($data['units'])) {
            foreach (Zone::fromArray($data['units'])->cards() as $unit) {
                $battlefield->units->add($unit);
            }
        }

        return $battlefield;
    }
}
