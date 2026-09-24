<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **Les prédicats NOMMÉS qu'un sujet de déclenchement puisse porter** (383.4.a,
 * `filter.namedConditions`) — vocabulaire fermé, CINQ valeurs, chacune citant sa règle.
 *
 * <a id="pourquoi-pas-targetstate"></a>
 * ## Pourquoi un enum de plus, et où il DÉLÈGUE
 *
 * {@see TargetState} est le vocabulaire des états qu'une **cible** peut exiger (task-76) : deux
 * valeurs, les deux binaires que le plateau stocke. Le sujet d'un déclenchement en demande une
 * troisième que la 179 ne range pas parmi les états — `is_token` est une **identité** et non un
 * état (185.1, « *an intrinsic category of Game Objects* ») — et une quatrième, `is_buffed`, que la
 * 704 pose comme un objet sur la carte.
 *
 * Les rendre tous les quatre lisibles par `TargetState` aurait élargi le vocabulaire d'une
 * **cible** pour un besoin qui n'est pas le sien : `RiftboundTargetView` s'en servirait sans
 * qu'aucune carte ne le demande. L'inverse — recopier `is_stunned` ici — aurait fait **deux**
 * façons de répondre à la même question, ce que `#jamais-deux-listes` refuse. D'où la forme
 * retenue : un vocabulaire à part qui **délègue** à `TargetState` ce que `TargetState` sait déjà
 * dire.
 *
 * <a id="ce-qui-tombe"></a>
 * ## Deux des quatre TOMBENT au changement de zone, et le compilateur le sait
 *
 * `CardInstance::moveTo()` remet `buffed` (705) et `stunned` (124.1) à zéro dès qu'un objet quitte
 * le Board. Une capacité qui les lirait sur un fait de *look-back* (808.1.d.3 — une unité tuée est
 * déjà au Trash quand le détecteur regarde) ne partirait **jamais**, en silence : c'est
 * `RiftboundEffectCompiler` `#un-etat-qui-tombe` qui refuse cette combinaison, à la compilation,
 * plutôt que ce lecteur qui répondrait faux. `is_token`, lui, est une identité et survit à tout.
 */
enum SubjectCondition: string
{
    /** 423.1.a — l'état binaire du Stun, lu par le prédicat d'une cible (`#pourquoi-pas-targetstate`). */
    case Stunned = 'is_stunned';

    /** 414.1 — l'autre binaire que le plateau stocke, zéro occupant au corpus sur ce lecteur. */
    case Exhausted = 'is_exhausted';

    /** 704 / 426 — un compteur de Buff est posé SUR la carte, et la 705 l'emporte avec la zone. */
    case Buffed = 'is_buffed';

    /** 179 / 185.1 — être un token est une catégorie intrinsèque, jamais un état (schéma 1.28). */
    case Token = 'is_token';

    /**
     * <a id="mighty"></a>
     * 708 / 710 / 711 — « *When you play a [Mighty] unit* » (`Relentless Storm`, task-158) : Might
     * 5 ou plus, lue sur la Might COURANTE sur le Board (710) et sur l'IMPRIMÉE hors du Board (711)
     * — une unité jouée est sur la Chain quand elle part, donc son imprimée. Les deux lectures sont
     * celles de `LayersResolver::of()` (`#hors-board`) ; ce prédicat reçoit le nombre et ne le
     * calcule pas, parce qu'un enum ne lit pas un plateau.
     */
    case Mighty = 'is_mighty';

    /** La règle qui fonde ce prédicat comme critère de sujet. */
    public function rule(): string
    {
        return match ($this) {
            self::Stunned, self::Exhausted => $this->asTargetState()->rule(),
            self::Buffed => '704',
            self::Token => '185.1',
            self::Mighty => '708',
        };
    }

    /**
     * **Ce prédicat survit-il au changement de zone ?** — voir `#ce-qui-tombe`.
     *
     * Sa seule lectrice est la compilation, qui refuse la combinaison « prédicat qui tombe » ×
     * « fait qui se lit au look-back ». Le poser ici plutôt que dans le compilateur garde la
     * réponse à côté de ce qu'elle décrit : c'est une propriété de l'ÉTAT, pas du refus.
     */
    public function survivesAZoneChange(): bool
    {
        return match ($this) {
            self::Token => true,
            // 711 — hors du Board, « *Mighty* » se lit sur l'imprimée, que rien ne fait tomber.
            self::Mighty => true,
            // 414.1 — `exhausted` n'est PAS remis à zéro par `moveTo()`, mais aucune carte du
            // corpus ne l'écoute sur un fait de look-back : la réponse est écrite pour la règle.
            self::Exhausted => true,
            self::Stunned, self::Buffed => false,
        };
    }

    /**
     * <a id="note-par-le-fait"></a>
     * **Ce prédicat est-il NOTÉ par le fait quand l'objet quitte le Board ?** — `Stunned` sur
     * `permanent_killed` depuis le schéma 1.57 (task-148, `EventFact` `#stunned`) : le Kill pose
     * l'état AVANT le déplacement, donc le look-back le relit dans la charge utile.
     *
     * @param list<GameEvent> $events
     */
    public function isRecordedByTheFact(array $events): bool
    {
        // 705 (task-157) — `Buffed` est noté par le Kill comme `Stunned` (`EventFact` `#buffed`).
        if ($this !== self::Stunned && $this !== self::Buffed) {
            return false;
        }

        foreach ($events as $event) {
            if ($event->looksBack() && $event !== GameEvent::PermanentKilled) {
                return false;
            }
        }

        return true;
    }

    /**
     * L'objet du fait satisfait-il ce prédicat, lu sur le plateau à l'instant de la détection ?
     *
     * Un objet qui a QUITTÉ le Board se lit dans la charge utile du fait pour un état que le fait
     * note (`#note-par-le-fait`) : son instance l'a perdu (124.1).
     */
    public function admits(CardInstance $instance, ?EventFacts $facts = null, ?int $might = null): bool
    {
        // `#mighty` — la Might que l'appelant a lue (710 / 711) ; `null` n'est pas une Unit.
        if ($this === self::Mighty) {
            return $might !== null && MightBound::mighty()->admits($might, null);
        }

        if ($this === self::Stunned && $facts !== null && !$instance->zone()->isOnBoard()) {
            return $facts->flag(EventFact::Stunned) === true;
        }

        if ($this === self::Buffed && $facts !== null && !$instance->zone()->isOnBoard()) {
            return $facts->flag(EventFact::Buffed) === true;
        }

        return match ($this) {
            self::Stunned, self::Exhausted => $this->asTargetState()->admits($instance),
            self::Buffed => $instance->isBuffed(),
            self::Token => $instance->isToken,
        };
    }

    /**
     * Les deux valeurs que {@see TargetState} porte déjà — la délégation de
     * `#pourquoi-pas-targetstate`, écrite une fois plutôt qu'à chaque `match`.
     */
    private function asTargetState(): TargetState
    {
        return match ($this) {
            self::Stunned => TargetState::Stunned,
            self::Exhausted => TargetState::Exhausted,
            self::Buffed, self::Token, self::Mighty => throw new \LogicException(sprintf(
                'Rule 355.9: "%s" is not a target state; it has no TargetState counterpart.',
                $this->value,
            )),
        };
    }
}
