<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;

/**
 * **Ce qu'un fait porte en plus de lui-même** — la table clefée par {@see EventFact}, et rien
 * d'autre (task-98, ⚖️ n°1).
 *
 * <a id="absente"></a>
 * ## Une clef ABSENTE dit « non mesuré », et c'est le contrat entier
 *
 * Les trois accesseurs rendent `null` sur une clef absente, et **aucun appelant n'a le droit d'y
 * lire un `0` ni un `false`** : « personne n'a regardé » et « on a regardé, il n'y avait rien » sont
 * deux réponses opposées, et c'est la seule chose qu'un lecteur de ces faits doit savoir. Un
 * prédicat qui interroge une clef absente répond **`false`** — la 359.3.e.6 sous une autre forme,
 * exactement comme un sujet qu'on ne sait pas décrire ne déclenche pas.
 *
 * <a id="voyage"></a>
 * ## Elle voyage TROIS fois, et la troisième est ce que la 71 nommait « famille F »
 *
 * | Où | Pourquoi | Qui la lit |
 * |---|---|---|
 * | {@see EmittedEvent} | le fait lui-même, dans la file du pas et dans le registre du tour (1.35) | le détecteur, pour les CIRCONSTANCES (`event_qualifier`) |
 * | {@see PendingTrigger} | la capacité est partie, le fait qui l'a fait partir ne se relit plus | la pose |
 * | {@see \App\Plugin\Riftbound\Game\Chain\ChainItem} | une condition d'EFFET se lit à la RÉSOLUTION (359.3.e), donc sur l'item et jamais sur le plateau | {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate} |
 *
 * **Mesuré avant d'être écrit** (point 2 du cadrage) : `PendingTrigger` ne portait que
 * l'IDENTIFIANT du fait (`event`, une chaîne, « *aucune règle ne le relit* ») et `ChainItem` n'en
 * portait rien du tout. Le `reference.role: event_param` de la task-80 se lit chez le **détecteur**,
 * sur l'objet du fait, et ne quitte donc jamais l'instant de la détection. Rien n'était porté : les
 * `facts` voyagent donc à côté, sous la même version de schéma (1.42).
 *
 * <a id="immuable"></a>
 * **Immuable, et `with()` rend une NOUVELLE table** : un fait est daté du pas qui l'a crié, et une
 * table qu'on modifierait après coup ferait mentir le registre du tour, qui la garde.
 */
final readonly class EventFacts implements \JsonSerializable
{
    /** @var array<string, int|bool|string> */
    private array $values;

    /**
     * @param array<string, int|bool|string> $values clefées par la valeur d'un {@see EventFact}
     *
     * @throws \InvalidArgumentException sur une clef inconnue ou une valeur du mauvais type
     */
    public function __construct(array $values = [])
    {
        $checked = [];

        foreach ($values as $key => $value) {
            // La stance de `SuspensionStage::from()` : une valeur inconnue LÈVE. Un plateau écrit
            // par un moteur qui porterait une septième clef ne doit pas se relire à moitié — une
            // charge utile silencieusement perdue ferait répondre `false` à une condition que la
            // carte remplit, sans erreur et sans trace.
            $fact = EventFact::from((string) $key);

            if (!$fact->accepts($value)) {
                throw new \InvalidArgumentException(sprintf(
                    'Rule %s: fact "%s" does not carry that kind of value.',
                    $fact->rule(),
                    $fact->value,
                ));
            }

            $checked[$fact->value] = $value;
        }

        $this->values = $checked;
    }

    /** La table vide — « aucun fait mesuré », le cas de la très grande majorité des cris. */
    public static function none(): self
    {
        return new self();
    }

    /** Une table de plus, cette clef posée (`#immuable`). */
    public function with(EventFact $fact, int|bool|string $value): self
    {
        return new self([...$this->values, $fact->value => $value]);
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    public function has(EventFact $fact): bool
    {
        return array_key_exists($fact->value, $this->values);
    }

    /** Un compte, ou `null` quand la clef est absente (`#absente`). */
    public function count(EventFact $fact): ?int
    {
        $value = $this->values[$fact->value] ?? null;

        return is_int($value) ? $value : null;
    }

    /** Un booléen, ou `null` quand la clef est absente (`#absente`). */
    public function flag(EventFact $fact): ?bool
    {
        $value = $this->values[$fact->value] ?? null;

        return is_bool($value) ? $value : null;
    }

    /** 421.1 — la Location qu'un Move a quittée, ou `null` quand le fait n'en porte aucune. */
    public function movedFrom(): ?string
    {
        $value = $this->values[EventFact::MovedFrom->value] ?? null;

        return is_string($value) ? $value : null;
    }

    /** 355.8 (task-159) — la Location de l'objet choisi au moment du choix (`EventFact` `#le-lieu-du-choix`). */
    public function chosenAt(): ?string
    {
        $value = $this->values[EventFact::ChosenAt->value] ?? null;

        return is_string($value) ? $value : null;
    }

    /** 204.4.b (task-229) — la Location dont ce Move a payé la taxe (`EventFact` `#la-taxe-payee`). */
    public function appliedCostPaidAt(): ?string
    {
        $value = $this->values[EventFact::AppliedCostPaid->value] ?? null;

        return is_string($value) ? $value : null;
    }

    /** 355.10.c (task-230) — l'objet que le coût additionnel du play a désigné (`EventFact` `#lobjet-du-cout-paye`). */
    public function paidDesignation(): ?string
    {
        $value = $this->values[EventFact::PaidDesignation->value] ?? null;

        return is_string($value) ? $value : null;
    }

    /** 383.4.a (task-181) — la Location de l'objet du fait au moment du fait (`EventFact` `#la-ou-le-fait-est-arrive`). */
    public function at(): ?string
    {
        $value = $this->values[EventFact::At->value] ?? null;

        return is_string($value) ? $value : null;
    }

    /** 811.1.d.2 (task-175) — le Battlefield où le permanent joué était caché (`EventFact` `#joue-depuis-la-face-cachee`). */
    public function hiddenAt(): ?string
    {
        $value = $this->values[EventFact::HiddenAt->value] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * 832.1.c.2 (task-224) — la décision de `[Show Off]` : `null` quand la carte n'en a pas (clef absente),
     * `false` quand rien n'a été montré, `true` sinon (`EventFact` `#lobjet-montre`).
     */
    public function showedOff(): ?bool
    {
        $value = $this->values[EventFact::ShownOff->value] ?? null;

        return $value === null ? null : $value !== false;
    }

    /** 832.1.d.1 (task-224) — la NOTE de l'objet que l'instance `$rank` a montré, ou `null`. */
    public function shownOffAt(int $rank): ?ShownOffNote
    {
        $value = $this->values[EventFact::ShownOff->value] ?? null;
        $notes = is_string($value) ? json_decode($value, true) : null;

        return is_array($notes) && isset($notes[$rank]) ? ShownOffNote::fromArray($notes[$rank]) : null;
    }

    /** 355.9.a.2 — la sorte de l'item qui a causé le fait, ou `null` quand rien ne l'a causé. */
    public function causeKind(): ?ChainItemKind
    {
        $value = $this->values[EventFact::CauseKind->value] ?? null;

        return is_string($value) ? ChainItemKind::tryFrom($value) : null;
    }

    /**
     * @return array<string, int|bool|string>
     */
    public function jsonSerialize(): array
    {
        return $this->values;
    }

    /**
     * @param mixed $data la table telle qu'un payload la porte — absente vaut vide
     */
    public static function fromArray(mixed $data): self
    {
        if (!is_array($data)) {
            return self::none();
        }

        /** @var array<string, int|bool|string> $data */
        return new self($data);
    }
}
