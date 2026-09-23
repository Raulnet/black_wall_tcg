<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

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
 * reprise de snapshot. C'est le raisonnement de `$scoredThisTurn` (470) et de `$pendingTriggers`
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
     * @param list<EmittedEvent> $entries les faits du tour courant, dans l'ordre d'émission
     */
    public function __construct(
        private array $entries = [],
    ) {
    }

    /** Un fait vient d'être crié — voir `#a-lemission`. */
    public function append(EmittedEvent $event): void
    {
        $this->entries[] = $event;
    }

    /** Le tour change : le registre du tour écoulé n'a plus rien à compter. */
    public function clear(): void
    {
        $this->entries = [];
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
     * @return list<array{event: string, seatIndex: int, sourceInstanceId: string|null, participantInstanceIds: list<string>}>
     */
    public function jsonSerialize(): array
    {
        return array_map(static fn (EmittedEvent $e): array => $e->jsonSerialize(), $this->entries);
    }

    /**
     * @param array<mixed> $data — un tableau au sens large : ce qui vient d'un payload JSON
     *                            n'est pas garanti d'être une liste, et les entrées non-tableaux
     *                            y sont ignorées plutôt que de faire échouer une relecture
     */
    public static function fromArray(array $data): self
    {
        $entries = [];
        foreach ($data as $entry) {
            if (is_array($entry)) {
                $entries[] = EmittedEvent::fromArray($entry);
            }
        }

        return new self($entries);
    }
}
