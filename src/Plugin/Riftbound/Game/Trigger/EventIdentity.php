<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **L'IDENTITÉ d'un fait — quel siège l'a produit, quel objet il nommait** (412.1, 383.4.a),
 * portée jusqu'à la RÉSOLUTION de la capacité qu'il a fait partir (schéma 1.52).
 *
 * ```
 * 412.1.   Game Actions may be the responsibility of up to one player. The player that performs
 *          the Game Action is responsible for it.
 * 383.4.a. … the object that the event happened to …
 * 359.3.e.6. Instructions that can't be followed because of illegal targets … are Ignored.
 * ```
 *
 * <a id="a-cote-des-nombres"></a>
 * ## C'est {@see EventFacts} pour l'IDENTITÉ, et les deux ne se rangent pas ensemble
 *
 * La task-98 a fait voyager la CHARGE UTILE d'un fait jusqu'à la résolution (schéma 1.42) parce
 * qu'une condition d'effet se lit à la 359.3.e et que le fait, lui, ne se relit plus : la file
 * d'événements est drainée à la détection ({@see \App\Plugin\Riftbound\Game\Boardgame}
 * `#transitoire`). Ce que cette classe porte est la même donnée à une nature près — `EventFacts`
 * est un vocabulaire **fermé** de six clefs qui portent des NOMBRES et des booléens, et ni un
 * siège ni un identifiant d'instance n'y ont leur place :
 *
 * - une clef de plus dans `EventFacts` serait un FAIT mesuré du même genre que les six autres, et
 *   « qui » et « quoi » ne sont pas des mesures — ce sont les deux coordonnées du fait lui-même ;
 * - `EventFacts::fromArray()` **LÈVE** sur une clef inconnue, ce qui est juste pour un vocabulaire
 *   de mesures et faux pour une identité : un siège n'a pas de nom de clef.
 *
 * <a id="deux-champs-deux-questions"></a>
 * ## Les deux champs répondent à deux questions, et jamais l'un à la place de l'autre
 *
 * | Champ | La question | Qui le lit |
 * |---|---|---|
 * | `seat` | **qui** a accompli l'action qui a produit le fait (412.1) | {@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#le-siege-du-fait-accomplit` |
 * | `instanceId` | **à quoi** le fait est arrivé (383.4.a), source ou participant retenu | {@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#lobjet-du-fait` |
 *
 * **`null` n'est pas un défaut** : un fait de phase n'a aucun objet (`beginning_phase_started` et
 * sa famille), et un item qu'un joueur a joué lui-même n'a été fait partir par **rien** — sa
 * `seat` et son `instanceId` sont donc tous deux absents. C'est la stance de `facts`, vide sur
 * tout item qui n'est pas une capacité déclenchée.
 *
 * **Une instance qui a quitté le plateau reste NOMMÉE**, et c'est ce qui rend le champ sûr à
 * relire : la 359.3.e.6 fait ignorer l'instruction qui la vise, exactement comme une liaison morte
 * (359.3.e.14.a). L'effacer à la sortie de zone aurait demandé un balayage à chaque Cleanup pour
 * un résultat que le lecteur produit déjà.
 */
final readonly class EventIdentity implements \JsonSerializable
{
    /**
     * @param list<string> $lot `#le-lot` — les objets d'un même ACTE quand l'écouteur est de groupe, au moins deux ;
     *                          `[]` partout ailleurs, `$instanceId` disant alors seul l'objet du fait
     */
    public function __construct(
        public ?int $seat = null,
        public ?string $instanceId = null,
        public array $lot = [],
    ) {
        if (count($lot) === 1) {
            // Un lot d'un objet est l'objet du fait : deux champs pour une réponse se contrediraient un jour.
            throw new \LogicException('Rule 383.4.e.2.a: a lot of one object is the object of the fact, never a lot.');
        }
    }

    /**
     * <a id="le-lot"></a>
     * **383.4.e / 383.4.e.2.a — les objets du fait** (task-227, schéma 1.103) : « *When one or more friendly units
     * attack here, give ONE OF THEM +2 [M]* » (`Demacian Standard`). Un écouteur de GROUPE part une fois pour les
     * objets d'un même acte (`TriggerListener` `#un-sujet-de-groupe`), et « *them* » est ce lot — que la désignation
     * offre (`TargetRequirement` `#parmi-les-objets-du-fait`). Le lot est l'objet du fait seul quand il n'y en a qu'un,
     * rien quand le fait n'en nomme aucun.
     *
     * @return list<string>
     */
    public function objects(): array
    {
        return $this->lot !== [] ? $this->lot : ($this->instanceId === null ? [] : [$this->instanceId]);
    }

    /** Un item qu'aucun fait n'a fait partir — un sort, une activée, un coût de base. */
    public static function none(): self
    {
        return new self();
    }

    public function isEmpty(): bool
    {
        return $this->seat === null && $this->instanceId === null;
    }

    /**
     * **412.1** — le siège qui accomplit, ou le contrôleur quand aucun fait ne nomme personne.
     *
     * Le repli est celui d'{@see \App\Plugin\Riftbound\Game\Effect\EffectStep::actingSeat()} mot
     * pour mot : une désignation ignorée ne fait pas lever, elle laisse l'instruction retomber sur
     * son cas ordinaire.
     */
    public function seatOr(int $controllerIndex): int
    {
        return $this->seat ?? $controllerIndex;
    }

    /**
     * @return array{eventSeat?: int, eventInstanceId?: string}
     */
    public function jsonSerialize(): array
    {
        $payload = [];

        // Les deux clefs sont ABSENTES quand rien ne les pose, jamais `null` servi : un payload
        // 1.51 se relit « aucun item ne porte l'identité de son fait », ce qui est EXACT — aucune
        // carte ne la lisait (ADR 0073).
        if ($this->seat !== null) {
            $payload['eventSeat'] = $this->seat;
        }

        if ($this->instanceId !== null) {
            $payload['eventInstanceId'] = $this->instanceId;
        }

        // 1.103 (task-227) — `#le-lot`, ABSENT quand le fait n'a qu'un objet : un payload 1.102 se lit « aucun fait
        // n'avait de lot », lecture exacte.
        if ($this->lot !== []) {
            $payload['eventLot'] = $this->lot;
        }

        return $payload;
    }

    /**
     * **La relecture LÈVE sur un `eventInstanceId` qui ne DÉSIGNE rien** — une valeur posée qui
     * n'est pas un identifiant d'instance.
     *
     * ```
     * 359.3.e.6.   Instructions that can't be followed because of illegal targets … are Ignored.
     * 359.3.e.14.a. … If the earlier linked instruction is Ignored, the later linked instruction is Ignored.
     * ```
     *
     * <a id="ce-que-la-leve-controle"></a>
     * **Ce qu'elle contrôle est la FORME et non l'appartenance au plateau**, et c'est une règle qui
     * le décide : un objet que le fait nommait peut légitimement avoir quitté le Board entre le
     * fait et la résolution — une unité tuée dans la fenêtre de la 338.1, un token qui cesse
     * d'exister (179). La 359.3.e.14.a en fait une instruction **ignorée**, donc un contrôle
     * d'appartenance ferait lever sur un état parfaitement légal. Ce qui ne peut pas être légal est
     * une clef posée sur autre chose qu'un identifiant : elle ne désignerait rien, ni maintenant ni
     * jamais, et la lire ferait exécuter l'instruction sur un objet fabriqué.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $seat = $data['eventSeat'] ?? null;
        $instanceId = $data['eventInstanceId'] ?? null;

        if ($instanceId !== null && (!is_string($instanceId) || $instanceId === '')) {
            throw new \LogicException(
                'Rule 383.4.a: the identity of a fact carries an instance identifier, never an empty or malformed value.',
            );
        }

        $lot = $data['eventLot'] ?? [];

        if (!is_array($lot) || !array_is_list($lot) || count($lot) === 1
            || array_filter($lot, static fn (mixed $id): bool => !is_string($id) || $id === '') !== []
        ) {
            throw new \LogicException('Rule 383.4.e.2.a: the lot of a fact is a list of at least two instance identifiers.');
        }

        return new self(
            is_int($seat) || (is_string($seat) && ctype_digit($seat)) ? (int) $seat : null,
            $instanceId,
            array_map(strval(...), $lot),
        );
    }
}
