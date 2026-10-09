<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Phase;

/**
 * **Ce qui s'est produit CE TOUR, dans l'ordre** (383.1.b) — le registre qu'un « *the [Nth] time …
 * each turn* » interroge.
 *
 * ```
 * 383.1.   Triggered Abilities can usually be recognized by … the phrase "the [Nth] time" followed
 *          by a game action or event.
 * 383.1.b. If an ability triggers "the [Nth] time" something happens and that trigger condition is
 *          met multiple times simultaneously, the ability's controller picks one of those instances
 *          to serve as the trigger condition. The ability triggers only once …
 * ```
 *
 * <a id="pourquoi-stocke"></a>
 * ## Pourquoi il se STOCKE, là où presque tout se redérive
 *
 * `.agent/database.md` pose la règle — « *on ne stocke que ce que rien ne redérive* » — et ce
 * compte est précisément ce que rien ne redérive : un snapshot porte l'ÉTAT d'une partie, jamais
 * ce qui s'y est produit, et la file d'événements est vidée à chaque pas
 * ({@see \App\Plugin\Riftbound\Game\Boardgame} `#transitoire`). « Combien de fois cette unité
 * a-t-elle bougé ce tour ? » ne se lit donc sur aucun plateau, et se perdrait à la première
 * reprise de snapshot. C'est le raisonnement de `$scoredThisTurn` (472) et de `$pendingTriggers`
 * (383.3.d) — un registre de tour de plus, avec le même cycle de vie.
 *
 * <a id="pas-un-flux"></a>
 * ## Ce n'est PAS l'`events[]` que §12.12 interdit
 *
 * Le contrat d'état refuse un flux d'événements **à côté** de la suite des snapshots, parce que
 * cette suite EST déjà le flux d'une partie et que deux structures diraient la même chose. Celui-ci
 * est autre chose : il vit **dans** l'état, il ne porte que le tour courant (il est vidé au
 * suivant), et il n'est **jamais servi** — `projection` ne le porte pas, aucun pixel ne le lit. Ce
 * qu'il est est un **compteur de règle**, de la même nature que la liste des Battlefields déjà
 * scorés, et non une narration.
 *
 * <a id="a-lemission"></a>
 * ## Le « quand » est tranché par la règle : à l'ÉMISSION
 *
 * Une entrée est appendue là où l'événement est crié — un site et un seul,
 * `Boardgame::emit()` — et jamais au placement du déclenchement. La 383.1 compte des **faits**
 * (« *the [Nth] time [something] happens* »), pas des exécutions ; la 383.3.e, elle, compte des
 * exécutions de capacité et n'a rien à voir avec ce registre (hors périmètre, nommée dans
 * `docs/tasks/task-75-les-compteurs-par-tour.md`).
 *
 * <a id="avant-celui-ci"></a>
 * ## « La Nième fois » se lit AVANT l'événement courant, et c'est ce qui règle la 383.1.b
 *
 * Deux unités amies qui meurent au même Combat Damage Step crient **deux** `permanent_killed`, et
 * une capacité « *the first time … each turn* » ne doit partir qu'**une** fois. Le registre étant
 * rempli fait par fait dans l'ordre de la file, le premier des deux ne trouve rien avant lui
 * (0 = N − 1, il part) et le second en trouve un (1 ≠ 0, il ne part pas) : la règle est tenue par
 * l'ORDRE du registre, sans qu'aucune question soit posée à personne.
 *
 * **Le contrôleur ne choisit donc pas laquelle des deux instances sert de condition**, ce que la
 * 383.1.b lui accorde : c'est le premier de la file, un aveu nommé (⚖️ n°2 de la task-75,
 * option A). Aucune carte du corpus ne fait dépendre son EFFET de l'instance retenue —
 * `Wraith of Echoes` pioche 1 quelle que soit l'unité morte — donc la question n'aurait aucune
 * conséquence, et une question sans conséquence ne se pose pas.
 */
final class TurnLedger implements \JsonSerializable
{
    /**
     * @param list<EmittedEvent>        $entries     les faits du tour courant, dans l'ordre d'émission
     * @param array<string, list<int>>  $chosenModes `#les-modes-deja-choisis`
     * @param list<string>              $usedAbilities `#les-capacites-utilisees`
     * @param list<Phase|null>          $phases      `#la-phase-dun-fait`
     */
    public function __construct(
        private array $entries = [],
        /*
         * <a id="les-modes-deja-choisis"></a>
         * 355.3 — les modes qu'une capacité a déjà pris CE tour (task-154, ⚖️ n°1 option A, schéma
         * 1.63) : « {instance source}#{rang de capacité} » => liste des rangs de mode. « Choose one
         * you've not chosen this turn » (Udyr, Wildman) ne se relit sur rien d'autre — le Chain Item
         * qui portait le choix a quitté la Chain —, et c'est un fait du TOUR : il vit ici et tombe
         * avec le registre au Cleanup de fin de tour (`clear()`), jamais sur l'objet.
         */
        private array $chosenModes = [],
        /*
         * <a id="les-capacites-utilisees"></a>
         * 377.2.b — les capacités activées CE tour dont l'usage est borné à une fois par tour
         * (task-165, schéma 1.69, `Azir, Ascendant`) : « {instance source}#{rang de capacité} ». Un
         * fait du TOUR comme `$chosenModes`, vidé par `clear()`.
         */
        private array $usedAbilities = [],
        /*
         * <a id="la-phase-dun-fait"></a>
         * 315 / 383.1.b — la PHASE dans laquelle chaque fait a été crié, au même rang que
         * `$entries` (task-180, schéma 1.77). « *If a friendly unit died during your Beginning
         * Phase this turn* » (`Shadow Watcher`) ne se relit sur rien d'autre : le registre est
         * ordonné, mais aucun fait ne marque la fin de la Beginning Phase (315.3 n'en crie aucun),
         * donc l'ordre seul ne la borne pas. `null` pour un fait relu d'un payload 1.76, qui ne la
         * notait pas — lecture exacte : aucun lecteur ne la demandait (`event_occurred:phase`).
         */
        private array $phases = [],
    ) {
    }

    /**
     * `#la-phase-dun-fait` (task-185) — la phase dans laquelle CE fait a été crié, cherché par IDENTITÉ
     * (`#avant-celui-ci`), ou `null`.
     */
    public function phaseOf(EmittedEvent $event): ?Phase
    {
        return $this->phaseAt($this->positionOf($event));
    }

    /** `#la-phase-dun-fait` — la phase dans laquelle le fait de ce rang a été crié, ou `null`. */
    public function phaseAt(int $index): ?Phase
    {
        return $this->phases[$index] ?? null;
    }

    /** 377.2.b — CETTE capacité vient d'être utilisée (`#les-capacites-utilisees`). */
    public function recordAbilityUse(string $sourceInstanceId, int $abilityIndex): void
    {
        $this->usedAbilities[] = $sourceInstanceId . '#' . $abilityIndex;
    }

    /** 377.2.b — CETTE capacité a-t-elle déjà été utilisée ce tour-ci ? */
    public function abilityUsed(string $sourceInstanceId, int $abilityIndex): bool
    {
        return in_array($sourceInstanceId . '#' . $abilityIndex, $this->usedAbilities, true);
    }

    /** 377.2.b / 136.2.c (task-190) — COMBIEN de fois cette capacité a servi ce tour-ci (`#les-capacites-utilisees`). */
    public function abilityUses(string $sourceInstanceId, int $abilityIndex): int
    {
        return count(array_keys($this->usedAbilities, $sourceInstanceId . '#' . $abilityIndex, true));
    }

    /** 355.3 — CETTE capacité a retenu ce mode (`#les-modes-deja-choisis`). */
    public function recordChosenMode(string $sourceInstanceId, int $abilityIndex, int $mode): void
    {
        $key = $sourceInstanceId . '#' . $abilityIndex;
        $this->chosenModes[$key] = [...($this->chosenModes[$key] ?? []), $mode];
    }

    /** 355.3 — CETTE capacité a-t-elle déjà retenu ce mode ce tour-ci ? */
    public function modeChosen(string $sourceInstanceId, int $abilityIndex, int $mode): bool
    {
        return in_array($mode, $this->chosenModes[$sourceInstanceId . '#' . $abilityIndex] ?? [], true);
    }

    /** 355.3 / 136.2.c (task-190) — COMBIEN de fois cette capacité a retenu ce mode ce tour-ci. */
    public function modeChoices(string $sourceInstanceId, int $abilityIndex, int $mode): int
    {
        return count(array_keys($this->chosenModes[$sourceInstanceId . '#' . $abilityIndex] ?? [], $mode, true));
    }

    /** Un fait vient d'être crié — voir `#a-lemission`. */
    public function append(EmittedEvent $event, ?Phase $phase = null): void
    {
        $this->entries[] = $event;
        $this->phases[] = $phase;
    }

    /** Le tour change : le registre du tour écoulé n'a plus rien à compter. */
    public function clear(): void
    {
        $this->entries = [];
        $this->phases = [];
        $this->chosenModes = [];
        $this->usedAbilities = [];
    }

    /** @return list<EmittedEvent> */
    public function entries(): array
    {
        return $this->entries;
    }

    /**
     * **Les faits du même genre qui ont précédé celui-ci ce tour**, dans l'ordre — voir
     * `#avant-celui-ci`. Le lecteur d'un rang posé sur un sujet FILTRÉ (task-150,
     * `RiftboundTriggerDetector` `#le-nieme-objet-filtre`) : le registre porte des faits, et c'est
     * le détecteur qui redécrit leur objet par le même prédicat que pour le fait courant.
     *
     * @return list<EmittedEvent>
     */
    public function sameEventsBefore(EmittedEvent $event): array
    {
        return array_values(array_filter(
            array_slice($this->entries, 0, $this->positionOf($event)),
            static fn (EmittedEvent $entry): bool => $entry->event === $event->event,
        ));
    }

    /**
     * **Combien de fois le même fait s'est-il produit ce tour AVANT celui-ci ?** — voir
     * `#avant-celui-ci`.
     *
     * La portée est celle que le sujet du déclenchement emploie, et les seize cartes de la
     * task-75 n'en emploient que deux : l'**objet** (« *the first time **I** move each turn* »,
     * 383.4.a) ou le **siège** (« *your second card each turn* », `reference.role: controller`).
     * Une portée à `null` des deux côtés compte le genre d'événement sans le restreindre.
     *
     * **La position de l'événement courant se cherche par IDENTITÉ** et non par valeur : deux morts
     * simultanées produisent deux entrées indiscernables champ pour champ, et les compter par
     * valeur ferait répondre la même chose aux deux — c'est-à-dire exactement la 383.1.b manquée.
     * `emit()` appendant l'objet lui-même, l'identité est disponible tant que le pas dure, ce qui
     * est le seul moment où un déclenchement se détecte.
     *
     * Un événement introuvable au registre est compté comme **le dernier** : c'est la lecture
     * exacte de « il n'a pas été appendu », et la seule qui ne fabrique pas un rang.
     */
    public function occurrencesBefore(EmittedEvent $event, ?string $instanceId, ?int $seatIndex): int
    {
        $position = $this->positionOf($event);

        $seen = 0;
        foreach (array_slice($this->entries, 0, $position) as $entry) {
            if ($entry->event !== $event->event) {
                continue;
            }

            if ($instanceId !== null) {
                if ($entry->concerns($instanceId)) {
                    ++$seen;
                }

                continue;
            }

            if ($seatIndex === null || $entry->seatIndex === $seatIndex) {
                ++$seen;
            }
        }

        return $seen;
    }

    /**
     * <a id="la-812-1-c"></a>
     * **812.1.c — ce siège a-t-il Finalized une AUTRE carte que celle-ci, plus tôt dans ce tour ?**
     *
     * ```
     * 812.1.c. As long as a card different than the one with the Legion ability has been Finalized
     *          by you on the same turn then the Dependent Ability is Active on the card with Legion.
     * 812.2.   All instances of Legion on cards a player controls are satisfied by that player
     *          playing a single card.
     * ```
     *
     * **Une question et non un champ**, la stance d'`occurrencesBefore()` : rien n'est stocké pour
     * `[Legion]`, le registre porte des faits et la condition se relit à chaque détection — c'est
     * le régime d'une capacité dépendante ({@see \App\Plugin\Riftbound\Service\GameSetup\LevelAbility}).
     * La **812.2** est donc vraie sans une ligne : trois Legion du même siège lisent le même
     * registre et répondent la même chose.
     *
     * **Trois conditions, et chacune est un mot de la règle** — le fait est une FINALISATION
     * (329.3, jamais une résolution : {@see GameEvent::CardFinalized} `#finalisee-nest-pas-resolue`),
     * « *by you* » est le siège, et « *a card different* » est l'instance à exclure. La dernière
     * est ce qui empêche la carte de se compter elle-même : son propre `card_finalized` précède son
     * `card_played` au registre, donc sans elle toute Legion serait active dès sa première copie.
     *
     * **« AVANT celui-ci » est lu comme partout ici** (`#avant-celui-ci`) : la file d'événements
     * peut porter plusieurs faits, donc compter tout le registre ferait répondre « oui » à une
     * carte finalisée après celle qu'on interroge.
     */
    public function anotherCardFinalizedBefore(EmittedEvent $event, int $seatIndex, ?string $exceptInstanceId): bool
    {
        return self::findsAnotherFinalized(array_slice($this->entries, 0, $this->positionOf($event)), $seatIndex, $exceptInstanceId);
    }

    /**
     * <a id="la-812-1-c-hors-detection"></a>
     * **812.1.c — la même question, posée hors de toute détection** (task-144) : un modificateur
     * de coût (`Noxus Hopeful`, « *[Legion] — I cost [2] less* ») et une activée (`Sun Disc`,
     * `Hand of Noxus`) la posent à l'instant où l'on chiffre ou offre, donc sur le registre ENTIER
     * — il n'y a aucun fait « en cours » dont il faudrait borner l'avant.
     */
    public function anotherCardFinalized(int $seatIndex, ?string $exceptInstanceId): bool
    {
        return self::findsAnotherFinalized($this->entries, $seatIndex, $exceptInstanceId);
    }

    /**
     * **Ce siège a-t-il déjà fait CE fait-là ce tour ?** (383.1.b, task-144) — l'EXISTENCE d'un
     * fait au registre, la plus simple des trois lectures (la somme de `ResourceSpentThisTurn`, le
     * rang d'`occurrencesBefore()`). « *If you've discarded a card this turn* » (`Raging Soul`).
     */
    public function seatDid(GameEvent $event, int $seatIndex): bool
    {
        foreach ($this->entries as $entry) {
            if ($entry->event === $event && $entry->seatIndex === $seatIndex) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="compter-un-fait"></a>
     * **Combien de fois ce siège a-t-il fait CE fait-là ce tour ?** (356.4 / 420.4.b, task-164) — le
     * compte que `seatDid()` réduit à une existence, sur le registre ENTIER : un coût se chiffre hors
     * de toute détection (`#la-812-1-c-hors-detection`).
     */
    public function countFor(GameEvent $event, int $seatIndex): int
    {
        $count = 0;

        foreach ($this->entries as $entry) {
            if ($entry->event === $event && $entry->seatIndex === $seatIndex) {
                ++$count;
            }
        }

        return $count;
    }

    /** @param list<EmittedEvent> $entries */
    private static function findsAnotherFinalized(array $entries, int $seatIndex, ?string $exceptInstanceId): bool
    {
        foreach ($entries as $entry) {
            if ($entry->event !== GameEvent::CardFinalized || $entry->seatIndex !== $seatIndex) {
                continue;
            }

            if ($entry->sourceInstanceId !== null && $entry->sourceInstanceId !== $exceptInstanceId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Le rang de cet événement au registre — voir `#avant-celui-ci` pour la recherche par IDENTITÉ,
     * et pourquoi un événement introuvable compte comme **le dernier**.
     */
    private function positionOf(EmittedEvent $event): int
    {
        foreach ($this->entries as $index => $entry) {
            if ($entry === $event) {
                return $index;
            }
        }

        return count($this->entries);
    }

    /**
     * <a id="deux-formes"></a>
     * **1.63 — une LISTE tant qu'aucun mode n'a été retenu**, soit le payload 1.62 au caractère
     * près, et `{entries, chosenModes}` sinon : la clef est ABSENTE quand rien n'a été choisi, et
     * la relecture accepte les deux formes.
     *
     * @return list<array<string, mixed>>|array{entries: list<array<string, mixed>>, chosenModes?: array<string, list<int>>, usedAbilities?: list<string>}
     */
    public function jsonSerialize(): array
    {
        $entries = [];

        foreach ($this->entries as $index => $entry) {
            // 1.77 — `#la-phase-dun-fait` : la clef est ABSENTE quand la phase n'est pas notée.
            $phase = $this->phases[$index] ?? null;
            $entries[] = $phase === null ? $entry->jsonSerialize() : [...$entry->jsonSerialize(), 'phase' => $phase->value];
        }

        if ($this->chosenModes === [] && $this->usedAbilities === []) {
            return $entries;
        }

        $payload = ['entries' => $entries];

        if ($this->chosenModes !== []) {
            $payload['chosenModes'] = $this->chosenModes;
        }

        // 1.69 (task-165) — ABSENTE quand aucune capacité bornée n'a servi (`#les-capacites-utilisees`).
        if ($this->usedAbilities !== []) {
            $payload['usedAbilities'] = $this->usedAbilities;
        }

        return $payload;
    }

    /**
     * @param array<mixed> $data — un tableau au sens large : ce qui vient d'un payload JSON
     *                            n'est pas garanti d'être une liste, et les entrées non-tableaux
     *                            y sont ignorées plutôt que de faire échouer une relecture
     */
    public static function fromArray(array $data): self
    {
        $isList = array_is_list($data);
        $list = $isList ? $data : (is_array($data['entries'] ?? null) ? $data['entries'] : []);
        $entries = [];
        $phases = [];
        foreach ($list as $entry) {
            if (is_array($entry)) {
                $entries[] = EmittedEvent::fromArray($entry);
                // 1.77 — absente d'un état 1.76 (`#la-phase-dun-fait`) ; une phase inconnue LÈVE.
                $phases[] = isset($entry['phase']) ? Phase::from((string) $entry['phase']) : null;
            }
        }

        return new self(
            $entries,
            $isList ? [] : self::chosenModesFrom($data['chosenModes'] ?? []),
            $isList ? [] : self::usedAbilitiesFrom($data['usedAbilities'] ?? []),
            $phases,
        );
    }

    /**
     * 377.2.b (schéma 1.69) — absente d'un état 1.68, et « rien d'utilisé » en est la lecture EXACTE :
     * le compilateur refusait `activated:use_restriction:once_per_turn`. Une valeur mal formée LÈVE.
     *
     * @return list<string>
     */
    private static function usedAbilitiesFrom(mixed $data): array
    {
        if (!is_array($data) || !array_is_list($data) || array_filter($data, 'is_string') !== $data) {
            throw new \InvalidArgumentException('Rule 377.2.b: a used-ability entry is malformed.');
        }

        return $data;
    }

    /**
     * La stance de `GameEvent::from()` : une valeur mal formée LÈVE plutôt que de se relire à moitié
     * — un mode perdu serait un mode offert deux fois dans le tour.
     *
     * @return array<string, list<int>>
     */
    private static function chosenModesFrom(mixed $data): array
    {
        $chosen = [];

        foreach (is_array($data) ? $data : [] as $key => $modes) {
            if (!is_string($key) || !is_array($modes) || array_filter($modes, 'is_int') !== $modes) {
                throw new \InvalidArgumentException('Rule 355.3: a chosen-mode entry is malformed.');
            }

            $chosen[$key] = array_values($modes);
        }

        return $chosen;
    }
}
