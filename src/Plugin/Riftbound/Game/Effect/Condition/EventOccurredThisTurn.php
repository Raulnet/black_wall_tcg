<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« *If an enemy unit has died this turn* »** (`Spoils of War`, task-151, ⚖️ n°3) — l'EXISTENCE, au
 * registre du tour (383.1.b, schéma 1.35), d'un fait dont l'OBJET satisfait un filtre.
 *
 * ```
 * 383.1.b. … Game Effects may reference events that have occurred earlier in the turn.
 * 428.1.b. [Killing] is an event that can be referenced by other Game Effects.
 * ```
 *
 * <a id="le-lecteur-de-la-144-generalise"></a>
 * ## Le lecteur de la 144, avec un filtre sur l'objet
 *
 * {@see CardDiscardedThisTurn} demande « *ce siège a-t-il fait ce fait* » ; celui-ci demande « *un
 * fait de ce genre est-il arrivé à un objet qui satisfait ce filtre* ». L'objet est l'instance que
 * le fait nomme (`sourceInstanceId`, 1.52), **retrouvée où qu'elle soit** — Trash compris, le
 * *look-back* de la 808.1.d.3 —, et le filtre est **borné à ce qui survit** au changement de zone :
 * le contrôleur (189), les types et les tags imprimés. C'est la borne que la 150 pose pour `Wraith
 * of Echoes` (`RiftboundTriggerDetector` `#le-nieme-objet-filtre`), et le compilateur refuse tout
 * autre critère par son nom (`EventOccurredConditionShape`).
 *
 * **« *enemy* » se lit relativement au siège qui pose la question** (740.1.a) : le contrôleur de
 * l'objet retrouvé, comparé à `$seatIndex`. **Un objet qu'on ne retrouve plus ne compte pas** — un
 * token a cessé d'exister (186.1) —, l'écart que la 150 nomme déjà pour le sujet filtré : la même
 * question, la même réponse.
 *
 * **Elle ne lit aucune Might**, donc la borne de la 478 ne la concerne pas.
 *
 * <a id="un-fait-du-siege"></a>
 * ## Trois champs de plus depuis la task-170, et chacun est une clause du corpus
 *
 * | Champ | La clause | Occupant |
 * |---|---|---|
 * | `$bySeat` | « ***you've** played* », « ***you've** chosen* » — le fait est celui du siège qui demande (le choisisseur d'un `chosen`, `GameEvent` `#un-cri-par-cible`) | `Emperor of the Sands`, `Prodigal Explorer` |
 * | `$atLeast` | « *… **twice** this turn* » — un COMPTE de faits, une cible ennemie choisie deux fois comptant deux (355.6) | `Prodigal Explorer` |
 * | `$causes` | « *with spells or **unit** abilities* » — la sorte de l'item qui a choisi (`EventFact` `#la-capacite-dune-unite`) | `Prodigal Explorer` |
 *
 * <a id="un-autre-que-le-designe"></a>
 * ## « *an opponent has played ANOTHER spell* » — deux champs de plus depuis la task-205
 *
 * ```
 * 420.4.b. Non-triggered abilities that check cards being played do so by means of referencing
 *          whether said cards have been Finalized.
 * 355.9.b. It meets all targeting restrictions.
 * ```
 *
 * `Crumbling Sands` (« *Counter a spell if an opponent has played another spell this turn* ») : le
 * sort que la carte contre est sur la Chain, donc **finalisé** — il est au registre et suffirait à
 * lui seul. `$excludesSubject` écarte le fait dont l'objet EST le sujet de la condition, c'est-à-dire
 * l'objet que l'instruction gardée a désigné (`ConditionalInstruction` `#le-sujet`), **par identité
 * d'instance** : un second exemplaire du même sort compte. `$byOpponent` dit « *an opponent has
 * played* » : le fait est celui d'un AUTRE siège que celui qui demande (740.1.a), le siège du fait
 * étant celui qui a joué (412.1) — la face ennemie de `$bySeat`.
 */
final readonly class EventOccurredThisTurn implements BoardPredicate
{
    /**
     * @param list<'spell'|'unit'> $causes `#un-fait-du-siege` — vide : toute cause
     */
    public function __construct(
        private GameEvent $event,
        private TargetRequirement $filter,
        private PrintedCharacteristics $printed,
        private bool $bySeat = false,
        private int $atLeast = 1,
        private array $causes = [],
        /*
         * <a id="pendant-votre-phase"></a>
         * 315 / 383.1.b (task-180) — « *during YOUR Beginning Phase this turn* » (`Shadow Watcher`) :
         * le fait compte s'il a été crié pendant cette phase (`TurnLedger` `#la-phase-dun-fait`) et
         * que le tour est celui du siège qui demande (« *your* », 304 — le registre ne porte que le
         * tour courant). `null` : toute phase.
         */
        private ?Phase $phase = null,
        /*
         * <a id="non-jeton"></a>
         * 185.1 (task-196) — « *a non-token unit* » (`Swain, Visionary`) : un jeton ne compte pas. L'identité
         * de jeton est celle de l'INSTANCE et survit au changement de zone, donc elle se relit sur un fait
         * passé.
         */
        private bool $excludesTokens = false,
        /** `#un-autre-que-le-designe` — le fait dont l'objet est le sujet ne compte pas. */
        private bool $excludesSubject = false,
        /** `#un-autre-que-le-designe` — le fait est celui d'un siège adverse. */
        private bool $byOpponent = false,
        /**
         * <a id="pose-a-un-battlefield"></a>
         * **355.2 (task-212) — le permanent a été posé à un BATTLEFIELD** (`Hold 'Em`) : le lieu que le fait
         * `card_played` note à la pose (`EventFact::At`, `battlefield:{rang}`), jamais celui où l'objet se trouve
         * ensuite. Une entrée qui ne porte aucun lieu (un sort) ne le satisfait pas.
         */
        private bool $atABattlefield = false,
    ) {
        if ($bySeat && $byOpponent) {
            throw new \LogicException('Rule 740.1.a: a fact is either the asking seat\'s or an opponent\'s.');
        }
    }

    public function rule(): string
    {
        return '383.1.b';
    }

    public function label(): string
    {
        return 'event_occurred:' . $this->event->value;
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        $count = 0;
        $ledger = $game->turnLedger();

        if ($this->phase !== null && $game->turnPlayerIndex() !== $seatIndex) {
            return false;
        }

        foreach ($ledger->entries() as $index => $entry) {
            if ($this->phase !== null && $ledger->phaseAt($index) !== $this->phase) {
                continue;
            }

            if ($entry->event !== $this->event || $entry->sourceInstanceId === null
                || ($this->bySeat && $entry->seatIndex !== $seatIndex)
                || ($this->byOpponent && $entry->seatIndex === $seatIndex)
                || ($this->excludesSubject && $entry->sourceInstanceId === $subject)
                || !$this->causedAsWritten($entry->facts)
                || ($this->atABattlefield && !str_starts_with($entry->facts->at() ?? '', ZoneId::Battlefield->value . ':'))
            ) {
                continue;
            }

            if ($this->admits($game, $seatIndex, $entry->sourceInstanceId) && ++$count >= $this->atLeast) {
                return true;
            }
        }

        return false;
    }

    private function admits(Boardgame $game, int $seatIndex, string $instanceId): bool
    {
        $instance = $game->findCard($instanceId);

        if ($instance === null || ($this->excludesTokens && $instance->isToken)) {
            return false;
        }

        $admitsController = match ($this->filter->controller) {
            TargetController::Friendly => $instance->controllerIndex() === $seatIndex,
            TargetController::Enemy => $instance->controllerIndex() !== $seatIndex,
            null => true,
        };

        if (!$admitsController || !$this->filter->admitsTags($this->printed->tagsOf($instance))) {
            return false;
        }

        foreach ($this->printed->cardTypesOf($instance) as $type) {
            if ($this->filter->admitsType($type)) {
                return true;
            }
        }

        return false;
    }

    /** `#un-fait-du-siege` — un sort (`cause_kind: spell`) ou la capacité d'une unité (`cause_unit`). */
    private function causedAsWritten(EventFacts $facts): bool
    {
        if ($this->causes === []) {
            return true;
        }

        $spell = in_array('spell', $this->causes, true) && $facts->causeKind() === ChainItemKind::Spell;
        $unit = in_array('unit', $this->causes, true) && $facts->flag(EventFact::CauseUnit) === true;

        return $spell || $unit;
    }
}
