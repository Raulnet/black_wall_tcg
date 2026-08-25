<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * A specific physical card IN PLAY - distinct from CardAst (the parsed,
 * static rules text of a card definition) and from CardKnowledge (offline
 * metrics/synergy, per PROJECT_GUIDELINES.md principle 5's offline/runtime
 * split). Two copies of the same named card are two different CardInstances
 * sharing the same $cardId.
 *
 * Deliberately thin for the MVP: identity, location, and the handful of
 * state flags every card type needs (exhausted, buffs). Layer-resolved
 * effective stats (rule 473-480, e.g. current Might after Attached
 * modifiers) are NOT stored here - PROJECT_GUIDELINES §7.3 requires a
 * separate LayersResolver component to compute those on demand from this
 * object plus whatever is Attached to it, never a cached/stale number
 * sitting on the instance itself.
 *
 * **Le `LayersResolver` existe depuis la task-23, et cette classe n'a pas changé de doctrine** :
 * ce qu'elle porte est ce qui ENTRE dans le calcul de la 477 — les dégâts marqués (417.1.b),
 * l'épuisement (414), les désignations que le Cleanup pose (323.2) et, depuis la tranche 3, le
 * compteur de Buff (426, 702). Aucun n'est une caractéristique résolue ; chacun est un fait du
 * plateau que rien d'autre ne dérive. Voir `$buffed` `#frontiere-7-3`, qui écrit la frontière une
 * fois pour toutes.
 */
final class CardInstance implements \JsonSerializable
{
    /** @var list<string> free-form status/buff markers (rule GameStructure.json "Buffs and status markers") - kept as opaque strings for the MVP; a real Buff value object comes later once LayersResolver needs to interpret them, not before. */
    private array $statusMarkers = [];

    /**
     * Rule 417.1.b — damage MARKED on this unit, which is the whole of what "dealing damage" does
     * (417.1.c: "Damage is marked on each unit separately").
     *
     * **Marked damage is not lost Might.** Rule 473-480's effective Might is computed by the
     * LayersResolver this class refuses to pre-compute, and comparing the two is the task-05
     * question (does this unit die?), not this property's. What is stored here is exactly the
     * number the rulebook says to mark, and nothing derived from it.
     */
    private int $damage = 0;

    /**
     * **702.3 / 426.1.b — le compteur de Buff posé sur cette unité**, et il n'y en a qu'un.
     *
     * ```
     * 702.2.a. To Buff a Unit, a player chooses a Unit and then places a buff on it. That Unit is
     *          Buffed for as long as the buff remains on it.
     * 702.3.   There can only be one Buff on a Unit at a time.
     * 702.3.a. If a Buff is added, or instructed to be added, on a Unit that already has a Buff,
     *          it is not placed instead.
     * 703.     Each Buff individually contributes +1 Might to a Unit.
     * ```
     *
     * <a id="un-booleen"></a>
     * ## Un booléen et non un entier, parce que la règle en donne un
     *
     * La 702.3 borne le compte à un, et la 426.1.b.1 en fait une propriété du geste plutôt qu'une
     * conséquence arithmétique — « *it does not get another one* ». Un entier autoriserait donc un
     * état que la règle ne connaît pas, et la 703 (« *Each Buff individually* ») cesserait d'être
     * la même phrase. **La 426.1.b.2 nomme l'exception** (« *Some effects may grant a Game Object
     * permission to be Buffed multiple times* ») ; aucune carte exécutable du corpus n'accorde
     * cette permission, et le jour où l'une le fera, c'est ce champ qui deviendra un compteur — un
     * élargissement, pas une reprise.
     *
     * <a id="frontiere-7-3"></a>
     * ## Pourquoi il a le droit d'être ici, là où une Might ne l'a pas
     *
     * §7.3 refuse à cette classe les **statistiques résolues par couches**, et la Might en est une
     * (`LayersResolver`). Un Buff n'en est pas une : la 704 en fait un **Game Object** posé sur
     * l'unité — « *Buffs are Game Objects and may be referenced, counted, or affected by other
     * effects* » —, donc une **entrée** du calcul de la 477.3 et non son résultat, exactement
     * comme `damage` (417.1.b) et `exhausted` (414). La frontière n'est pas « ce qui touche à la
     * Might reste dehors » mais « ce qui se **dérive** ne se range pas » : ce compteur ne se
     * dérive de rien, il est posé par un geste (426) et rien d'autre ne l'écrit.
     *
     * Il vit sur l'instance plutôt que sur `Boardgame::$activeEffects` pour la même raison qu'il
     * n'est pas un `ActiveEffect` : ce que la 426 pose n'est pas un effet à durée mais un objet
     * attaché à celui-ci, que la 705 retire quand l'unité quitte le jeu et que la 317.2.c ne
     * regarde pas.
     */
    private bool $buffed = false;

    public function __construct(
        public readonly string $instanceId,
        public readonly string $cardId,
        private int $ownerIndex,
        private int $controllerIndex,
        private ZoneId $zone,
        private bool $exhausted = false,
        private ?string $attachedToInstanceId = null,
    ) {
    }

    public function ownerIndex(): int
    {
        return $this->ownerIndex;
    }

    /**
     * Rule 189: Control, distinct from Owner (rule 127.1) - can change
     * during play (e.g. a Battlefield becoming Contested/re-Controlled,
     * rule 190) while ownership never does.
     */
    public function controllerIndex(): int
    {
        return $this->controllerIndex;
    }

    public function setController(int $playerIndex): void
    {
        $this->controllerIndex = $playerIndex;
    }

    public function zone(): ZoneId
    {
        return $this->zone;
    }

    /**
     * Rule 124.1 — crossing the Board/Non-Board line (106) **clears marked damage**.
     *
     * "Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     * Modifications of all kinds cease to be tracked on it in all capacities. _Examples:_ Damage
     * is cleared." Board-to-board keeps it (a unit moving between Locations is the same object);
     * anything else does not, because 124 makes it a NEW object.
     *
     * **Le compteur de Buff part avec, depuis la tranche 3 de la task-23** — et c'est la 705 qui le
     * dit, pas la 124.1 :
     *
     * ```
     * 705.   If a Unit leaves play, remove all Buffs from it.
     * 705.1. Champions do not retain Buffs in the Champion Zone, even if they return there somehow.
     * ```
     *
     * <a id="705-ici"></a>
     * La règle est **plus précise** que la 124.1 et dit exactement la même frontière : « quitter le
     * jeu » est le franchissement de la ligne Board / Non-Board (106, 107 contre 108), donc la
     * condition écrite ci-dessus la porte déjà mot pour mot — Base ↔ Battlefield la garde (c'est le
     * même objet qui marche), le Trash, la main et la Champion Zone la retirent. La 705.1 est
     * couverte par la même ligne : la Champion Zone est une zone hors Board (108.3), donc elle
     * tombe du bon côté sans qu'il y ait un `case` à écrire pour elle.
     *
     * **C'est le producteur que l'ancien paragraphe attendait**, et il tenait en une phrase :
     * « *Damage is cleared because damage arrived with this rule; the rest joins it when it gets a
     * producer* ». La 124.1 nomme aussi les compteurs, et un compteur de Buff en est le premier de
     * ce moteur — les `$statusMarkers`, eux, restent dehors pour la raison inchangée : ce sont des
     * chaînes opaques dont le seul écrivain est le Cleanup 323.2, qui les repose à chaque passage.
     *
     * <a id="deux-sieges"></a>
     * ## Un effet actif tombe AILLEURS, et ce n'est pas une incohérence
     *
     * Un `ActiveEffect` de la 473-480 tombe au **ménage** (`Cleanup` `#effets-tombes`) et non ici,
     * parce qu'il vit sur une liste du `Boardgame` qu'une `CardInstance` ne connaît pas (§7.3). Un
     * compteur de Buff vit **sur l'objet**, donc son retrait n'a besoin de rien d'autre que de
     * l'objet : deux règles de la même famille, deux sièges, chacun le plus proche de la donnée
     * qu'il efface. Les deux sont sûres pour la même raison — la 319 rend un Cleanup Outstanding
     * après chaque Move, résolution et transition, donc rien ne franchit la ligne sans être vu.
     */
    public function moveTo(ZoneId $zone): void
    {
        if (!$this->zone->isOnBoard() || !$zone->isOnBoard()) {
            $this->damage = 0;
            // 705 — voir `#705-ici`.
            $this->buffed = false;
        }

        $this->zone = $zone;
    }

    public function isExhausted(): bool
    {
        return $this->exhausted;
    }

    /**
     * Rule 415 (Ready) / the many "exhaust"/"ready" CostNode and
     * ActionEffectNode kinds CardAst already models - this is the single
     * flag both of those ultimately flip at runtime.
     */
    public function setExhausted(bool $exhausted): void
    {
        $this->exhausted = $exhausted;
    }

    /** Rule 417.1.b — the damage currently marked on this unit. */
    public function damage(): int
    {
        return $this->damage;
    }

    /**
     * Rule 417.1.b — mark damage, which accumulates: 417.1.c keeps it per unit, and nothing in 417
     * caps it. A unit past its Might is a task-05 question (the Cleanup that kills it), not a
     * reason to stop counting here.
     */
    public function markDamage(int $amount): void
    {
        if ($amount < 1) {
            // 417.1.e/417.1.e.1 — only Valid Damage is Dealt, so this is not "mark zero".
            return;
        }

        $this->damage += $amount;
    }

    /**
     * Rule 418.1 — clear damage. `null` clears all of it, which is what "Heal a unit" says; a
     * number clears that much and stops at zero, since negative marked damage is not a thing 417
     * can represent.
     */
    public function healDamage(?int $amount = null): void
    {
        $this->damage = $amount === null ? 0 : max(0, $this->damage - $amount);
    }

    /** 702.2.a — cette unité porte-t-elle un compteur de Buff ? (`#un-booleen`) */
    public function isBuffed(): bool
    {
        return $this->buffed;
    }

    /**
     * **426.1.b** — poser le compteur « *if it does not have one already* », et dire si on l'a posé.
     *
     * <a id="ce-que-le-retour-dit"></a>
     * Le booléen rendu n'est pas une commodité : la 426.1.c en fait un **fait de la partie**.
     *
     * ```
     * 426.1.c. Units with Buff Counters can still be chosen for actions that Buff units, but will
     *          not be Buffed as part of the execution. Example: A unit reads "When you buff me,
     *          ready me." If that unit is chosen for a game effect that would buff it and it is
     *          already buffed, its ability will not trigger.
     * ```
     *
     * Désigner une unité déjà buffée est donc **légal** — elle reste une cible que la 355.9 offre —
     * et l'exécution ne la Buffe pas. « Rien ne s'est passé » et « le compteur a été posé » sont
     * deux issues que la règle distingue par ce que le second déclenche, d'où un retour plutôt
     * qu'un `void` : c'est `Buff::place()` qui en tire l'annonce ou son absence.
     */
    public function placeBuff(): bool
    {
        if ($this->buffed) {
            // 426.1.b.1 — « *it does not get another one* ». 702.3.a le redit du côté du compteur.
            return false;
        }

        return $this->buffed = true;
    }

    public function attachedToInstanceId(): ?string
    {
        return $this->attachedToInstanceId;
    }

    public function attachTo(?string $instanceId): void
    {
        $this->attachedToInstanceId = $instanceId;
    }

    /** @return list<string> */
    public function statusMarkers(): array
    {
        return $this->statusMarkers;
    }

    public function addStatusMarker(string $marker): void
    {
        if (!in_array($marker, $this->statusMarkers, true)) {
            $this->statusMarkers[] = $marker;
        }
    }

    public function removeStatusMarker(string $marker): void
    {
        $this->statusMarkers = array_values(array_filter(
            $this->statusMarkers,
            static fn (string $m): bool => $m !== $marker,
        ));
    }

    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'cardId' => $this->cardId,
            'ownerIndex' => $this->ownerIndex,
            'controllerIndex' => $this->controllerIndex,
            'zone' => $this->zone->value,
            'exhausted' => $this->exhausted,
            'attachedToInstanceId' => $this->attachedToInstanceId,
            'statusMarkers' => $this->statusMarkers,
            'damage' => $this->damage,
            // 702 — le compteur de la 426, un booléen parce que la 702.3 en borne le compte à un.
            'buffed' => $this->buffed,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $instance = new self(
            instanceId: $data['instanceId'],
            cardId: $data['cardId'],
            ownerIndex: $data['ownerIndex'],
            controllerIndex: $data['controllerIndex'],
            zone: ZoneId::from($data['zone']),
            exhausted: $data['exhausted'] ?? false,
            attachedToInstanceId: $data['attachedToInstanceId'] ?? null,
        );
        foreach ($data['statusMarkers'] ?? [] as $marker) {
            $instance->addStatusMarker($marker);
        }

        // Written directly rather than through `markDamage()`: reading a snapshot is not dealing
        // damage, and 417.1.e's "only Valid Damage is Dealt" would silently drop a stored 0.
        $instance->damage = max(0, (int) ($data['damage'] ?? 0));

        // Écrit directement plutôt que par `placeBuff()`, pour la raison de la ligne au-dessus :
        // relire un snapshot n'est pas Buffer une unité, et la 426.1.b.1 ferait rendre `false` là
        // où l'état stocké dit `true`. Un payload 1.16 n'a pas la clef et se lit « aucun compteur »,
        // ce qui est la lecture EXACTE — rien ne posait de Buff avant la tranche 3 de la task-23.
        $instance->buffed = (bool) ($data['buffed'] ?? false);

        return $instance;
    }
}
