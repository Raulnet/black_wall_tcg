<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;

/**
 * **Une capacité qui est PARTIE et qui n'est pas encore sur la Chain** (383.3) — l'entre-deux que
 * la 383.3.d rend observable.
 *
 * <a id="pourquoi-un-entre-deux"></a>
 * ## Il n'existait pas, et c'est la 383.3.d qui l'exige
 *
 * ```
 * 383.3.   … put them on the Chain …
 * 383.3.d. If a player has multiple Abilities triggering at the same time, the player that
 *          controls the Abilities selects the order to place them on the Chain.
 * 383.3.d.1. … starting with the Turn Player and proceeding in Turn Order.
 * ```
 *
 * Jusqu'à la task-40, `RiftboundTriggerDetector::detect()` posait chaque item **au moment où il le
 * trouvait** : la détection et la pose étaient un seul geste, donc il n'y avait aucun instant où
 * une capacité soit « partie mais pas encore placée ». La 383.3.d demande précisément cet
 * instant-là — c'est entre les deux que le joueur choisit.
 *
 * <a id="ce-que-ce-n-est-pas"></a>
 * ## Ce n'est ni un `ChainItem`, ni une décision déjà prise
 *
 * Un `ChainItem` est **sur** la Chain (325) : il a un statut (329), il ferme l'état (310.2), il
 * peut être répondu (338.1). Rien de tout ça n'est vrai ici — la Chain n'a pas encore reçu ces
 * capacités, et c'est justement ce que le joueur est en train d'ordonner. Poser les items puis les
 * **réordonner** aurait été l'autre forme possible, et elle est fausse pour une raison de règle :
 * la 329 ne connaît pas d'item « posé provisoirement », et la 337.2 fait résoudre certains items
 * dès leur finalisation — donc le premier posé aurait pu résoudre avant que l'ordre soit choisi.
 *
 * **Les quatre premiers champs sont ceux d'un `ChainItem` à venir**, et rien de plus : l'objet qui
 * porte la capacité, son contrôleur, le rang de cette capacité, et de laquelle des deux listes de
 * l'artefact ce rang parle (136, `AbilitySection` `#un-rang-ne-suffit-plus`).
 *
 * <a id="le-siege-est-ici"></a>
 * **Le siège est porté par CHAQUE entrée et non par la file**, parce que la file en contient
 * plusieurs : la 383.3.d.1 ordonne les joueurs entre eux, donc une même détection peut faire partir
 * des capacités des deux camps et `PendingTriggers` les garde toutes (`#tout-le-reste`). C'est ce
 * champ qui découpe la file en lots, un par siège.
 */
final readonly class PendingTrigger implements \JsonSerializable
{
    /**
     * @param string         $instanceId l'objet dont la capacité est partie — c'est lui que le
     *                                   `ChainItem` portera (401 : une capacité ne bouge pas sa
     *                                   source)
     * @param int            $seatIndex  383 — le contrôleur de la capacité, celui que la 383.3.d
     *                                   interroge. Voir `#le-siege-est-ici`
     * @param int|null       $abilityIndex le rang dans la liste que `$section` désigne, `null` pour une capacité SYNTHÉTISÉE (816.1.b)
     * @param TriggeredKeyword|null $keyword le mot-clef qui ÉCRIT la capacité, quand aucun artefact ne la porte
     * @param AbilitySection $section    136 — `abilities` ou `effectTextAbilities`, et un rang seul
     *                                   a cessé d'être une adresse au schéma 1.22
     * @param string         $event      l'identifiant du fait qui l'a fait partir, gardé pour la
     *                                   **narration** du pas et pour ce que la projection affiche.
     *                                   Aucune règle ne le relit : la capacité est déjà partie
     * @param EventFacts     $facts      la CHARGE UTILE du fait qui l'a fait partir (task-98) —
     *                                   l'Energy payée, l'excédent assigné, la sorte de la cause.
     *                                   Elle voyage ici parce qu'une condition d'EFFET se lit à la
     *                                   RÉSOLUTION (359.3.e) et que le fait, lui, ne se relit plus :
     *                                   le registre du tour se vide (1.35) et le plateau ne garde
     *                                   rien d'un excédent ({@see EventFacts} `#voyage`)
     */
    public function __construct(
        public ?string $instanceId,
        public int $seatIndex,
        public ?int $abilityIndex,
        public AbilitySection $section,
        public string $event,
        public EventFacts $facts = new EventFacts(),
        public ?TriggeredKeyword $keyword = null,
        public ?EffectAddress $delayedAddress = null,
        public ?int $delayedStepIndex = null,
        /**
         * **L'IDENTITÉ du fait qui l'a fait partir** (412.1, 383.4.a — schéma 1.52).
         *
         * Elle voyage ici pour la raison qui y met déjà `$facts` : le fait ne se relit plus quand
         * la capacité résout, la file d'événements étant drainée à la détection. Ce qu'elle porte
         * en plus des NOMBRES de la 1.42 est **qui** et **à quoi**
         * ({@see EventIdentity} `#a-cote-des-nombres`).
         *
         * Vide sur tout ce qu'un mot-clef SYNTHÉTISE et sur les cinq capacités que le règlement
         * écrit : aucune d'elles ne lit le siège ni l'objet du fait, et une identité posée sans
         * lecteur serait un champ que personne ne saurait relire.
         */
        public EventIdentity $identity = new EventIdentity(),
        /**
         * <a id="accordee"></a>
         * **479.3.a — la carte dont le texte porte une capacité ACCORDÉE** (`AbilitySection`
         * `#accordee`, task-169, schéma 1.73) : `$section` vaut alors `granted` et `$abilityIndex` le
         * rang du pas qui l'accorde. `null` partout ailleurs, ABSENTE du payload.
         */
        public ?string $borrowedCardId = null,
        /**
         * 393 (task-209, schéma 1.94) — l'IDENTITÉ de la capacité retardée qui part : l'entrée qui l'a fait partir,
         * recopiée jusqu'à la pose ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem} `#lidentite-dun-retarde`).
         * `null` partout ailleurs, ABSENTE du payload.
         */
        public ?string $delayedId = null,
    ) {
        if ($this->delayedId !== null && $this->delayedAddress === null) {
            throw new \LogicException('Rule 392: only a delayed ability carries the identity of its entry.');
        }

        if (($this->instanceId === null) !== ($this->delayedAddress !== null)) {
            // 393 — une capacité SANS source est une retardée, et rien d'autre
            // ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem} `#sans-source`).
            throw new \LogicException('Rule 392: only a delayed ability is pending with no source.');
        }
    }

    /**
     * @return array{instanceId: string|null, seatIndex: int, abilityIndex: int|null, section: string, event: string, facts: array<string, int|bool|string>, keyword: string|null, delayedCardId: string|null, delayedSection: string|null, delayedAbilityIndex: int|null, delayedChoices: array<string, mixed>|null, delayedStepIndex: int|null, eventSeat?: int, eventInstanceId?: string, borrowedCardId?: string, delayedId?: string}
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'instanceId' => $this->instanceId,
            'seatIndex' => $this->seatIndex,
            'abilityIndex' => $this->abilityIndex,
            'section' => $this->section->value,
            'event' => $this->event,
            // task-98 — la charge utile du fait, recopiée telle quelle jusqu'à la pose (schéma
            // 1.42). Écrite même vide ici, à la différence d'{@see EmittedEvent} : une file de
            // déclenchements ne compte jamais plus de quelques entrées, et la clef constante rend
            // la relecture indiscernable d'un état 1.41.
            'facts' => $this->facts->jsonSerialize(),
            // 816.1.b — voir `ChainItem` `#capacite-synthetisee`. `null` dit « cette capacité se
            // lit dans un artefact », ce qui est le cas de toutes sauf celles qu'un mot-clef ÉCRIT.
            'keyword' => $this->keyword?->value,
            // 391.2 — la recette d'une capacité retardée, recopiée telle quelle jusqu'à la pose.
            'delayedCardId' => $this->delayedAddress?->cardId,
            'delayedSection' => $this->delayedAddress?->section->value,
            'delayedAbilityIndex' => $this->delayedAddress?->abilityIndex,
            'delayedChoices' => $this->delayedAddress?->choices,
            'delayedStepIndex' => $this->delayedStepIndex,
            // schéma 1.52 — les deux clefs sont ABSENTES quand aucun fait ne les pose, à la
            // différence de `facts` : celle-là est une table (un `{}` se relit comme une absence),
            // celles-ci sont des valeurs, et un `null` servi affirmerait un siège qu'on aurait lu.
            ...$this->identity->jsonSerialize(),
        ];

        // 479.3.a (schéma 1.73) — `#accordee`, ABSENTE ailleurs.
        if ($this->borrowedCardId !== null) {
            $payload['borrowedCardId'] = $this->borrowedCardId;
        }

        // schéma 1.94 — ABSENTE ailleurs que sur une capacité retardée.
        if ($this->delayedId !== null) {
            $payload['delayedId'] = $this->delayedId;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        // 391.2 — absente d'un état 1.38, `null` en est la lecture EXACTE : aucune capacité
        // retardée ne pouvait partir, le compilateur les refusant par leur nom.
        $delayedAddress = isset($data['delayedCardId']) && is_string($data['delayedCardId'])
            ? new EffectAddress(
                $data['delayedCardId'],
                AbilitySection::from((string) ($data['delayedSection'] ?? AbilitySection::RulesText->value)),
                isset($data['delayedAbilityIndex']) ? (int) $data['delayedAbilityIndex'] : null,
                is_array($data['delayedChoices'] ?? null) ? $data['delayedChoices'] : [],
            )
            : null;

        return new self(
            instanceId: isset($data['instanceId']) && is_string($data['instanceId']) ? $data['instanceId'] : null,
            seatIndex: (int) $data['seatIndex'],
            // 816.1.b — `null` sous un `keyword`, faute de liste où compter un rang.
            abilityIndex: isset($data['abilityIndex']) ? (int) $data['abilityIndex'] : null,
            // La stance d'`AbilitySection::from()` : une valeur inconnue LÈVE. Résoudre la
            // mauvaise liste attacherait un gear là où il faut piocher, sans erreur et sans trace.
            section: AbilitySection::from((string) $data['section']),
            event: (string) $data['event'],
            // Absente d'un état 1.41, et une table vide en est la lecture EXACTE : aucun cri ne
            // portait de charge utile.
            facts: EventFacts::fromArray($data['facts'] ?? null),
            // Absent d'un état 1.28, et `null` en est la lecture EXACTE : aucune capacité
            // synthétisée n'avait de producteur. La relecture LÈVE sur une valeur inconnue, la
            // stance d'`AbilitySection::from()` juste au-dessus.
            keyword: isset($data['keyword']) ? TriggeredKeyword::from((string) $data['keyword']) : null,
            delayedAddress: $delayedAddress,
            delayedStepIndex: isset($data['delayedStepIndex']) ? (int) $data['delayedStepIndex'] : null,
            // Absente d'un état 1.51, et une identité VIDE en est la lecture EXACTE : aucune
            // capacité ne lisait le siège ni l'objet de son fait (ADR 0073). La relecture LÈVE sur
            // un `eventInstanceId` qui ne désigne rien ({@see EventIdentity} `#ce-que-la-leve-controle`).
            identity: EventIdentity::fromArray($data),
            // Absente d'un état 1.72 : aucune capacité n'était accordée. Lecture EXACTE.
            borrowedCardId: isset($data['borrowedCardId']) ? (string) $data['borrowedCardId'] : null,
            // Absente d'un état 1.93 : aucune capacité retardée ne nommait son entrée. Lecture EXACTE.
            delayedId: is_string($data['delayedId'] ?? null) ? $data['delayedId'] : null,
        );
    }
}
