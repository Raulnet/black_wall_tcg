<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;

/**
 * **Une CIRCONSTANCE du fait lui-même** — la famille F du sujet des déclenchements (task-71),
 * confrontée à la charge utile que le fait porte ({@see EventFacts}).
 *
 * <a id="pourquoi-typé"></a>
 * ## Une question par valeur, et la question vit ICI
 *
 * Les cinq autres genres de restriction (`turn_owner`, `window`, `ordinal`, `origin`,
 * `designation`) se posent au **plateau** ou au **registre** ; ces quatre-ci se posent au **fait**,
 * et à rien d'autre. La confrontation est donc portée par l'énumération plutôt que par un `if` chez
 * le détecteur — un qualifier de plus arriverait avec sa question, et le `match` de `from()`
 * refuserait de compiler ce qui n'en a pas.
 *
 * <a id="absente-ne-declenche-pas"></a>
 * **Une clef ABSENTE ne satisfait AUCUN qualifier**, et c'est la 359.3.e.6 sous une autre forme :
 * un fait dont personne n'a mesuré la circonstance ne prouve pas qu'elle soit remplie. Le moteur
 * offre donc **moins** que la règle plutôt que plus, ce qui est le côté sûr — un
 * `permanent_killed` crié par des dégâts létaux (323.4) n'a aucune cause, donc « *when you kill a
 * unit **with a spell*** » ne part pas, ce qui est exactement la lettre.
 *
 * **`of_gear` n'est PAS ici**, et c'est mesuré : le classifieur le connaît, **aucune carte du
 * corpus ne l'écrit** (zéro occupant), donc le compilateur le refuse par son nom
 * (`event_qualifier:of_gear`). Un `case` qu'aucun artefact n'atteint serait une branche que rien
 * n'exerce.
 */
enum EventQualifier: string
{
    /** 355.9.a.2 — « *When you kill a unit **with a spell*** » (`Immortal Phoenix`, `Jae Medarda`). */
    case WithSpell = 'with_spell';

    /** 466.2.c — « *When I conquer **after an attack*** » (`Tryndamere`, `Sivir, Ambitious`). */
    case AfterAttack = 'after_attack';

    /** 170.11.c — « *When I conquer **an open battlefield*** » (`Yone, Blademaster`). */
    case OpenBattlefield = 'open_battlefield';

    /**
     * 170.11.b (task-214) — « *When I conquer **a battlefield that was uncontrolled*** » (`Yone, Blademaster`
     * rad-181-167) : le contrôle d'AVANT le Conquer (348.2.a le change), occupé ou non — la moitié de l'« open ».
     */
    case WasUncontrolled = 'was_uncontrolled';

    /** 708 — « *When you conquer here **with one or more [Mighty] units*** » (`Sunken Temple`). */
    case WithMightyUnits = 'with_mighty_units';

    /** 377.2.a (task-171) — « *an activated ability OF A GEAR* » (`Prize of Progress`). */
    case OfGear = 'of_gear';

    /** Le numéro de règle que ce qualifier lit — cité par le journal comme par un refus. */
    public function rule(): string
    {
        return match ($this) {
            self::WithSpell => '355.9.a.2',
            self::AfterAttack => '466.2.c',
            self::OpenBattlefield => '170.11.c',
            self::WasUncontrolled => '170.11.b',
            self::WithMightyUnits => '708',
            self::OfGear => '377.2.a',
        };
    }

    /**
     * **Ce fait remplit-il cette circonstance ?** — voir `#absente-ne-declenche-pas` pour le seul
     * cas qui compte, celui de la clef qui manque.
     */
    public function isSatisfiedBy(EventFacts $facts = new EventFacts()): bool
    {
        return match ($this) {
            // 355.9.a.2 — « *"Spell" and "ability" refer to objects on the Chain* » : ce qui a
            // causé le fait était un SORT, et pas une capacité ni un permanent.
            self::WithSpell => $facts->causeKind() === ChainItemKind::Spell,
            self::AfterAttack => $facts->flag(EventFact::AfterAttack) === true,
            self::OpenBattlefield => $facts->flag(EventFact::OpenBattlefield) === true,
            self::WasUncontrolled => $facts->flag(EventFact::WasUncontrolled) === true,
            // « *one or more* » — un COMPTE lu par `>= 1`, ce qui laisse une carte qui dirait
            // « *two or more* » se lire sans un mot de plus au vocabulaire.
            self::WithMightyUnits => ($facts->count(EventFact::MightyParticipants) ?? 0) >= 1,
            self::OfGear => $facts->flag(EventFact::OfGear) === true,
        };
    }
}
