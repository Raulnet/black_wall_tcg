<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Ce que la partie attend d'un joueur — **le seul champ que l'interface consulte pour savoir quoi
 * afficher** (`docs/getdesign.md` §12.12).
 *
 * Vocabulaire **fermé**, au sens fort du projet : le front ne reçoit pas un nom d'état pour en
 * déduire ce qui est jouable, il reçoit une attente nommée et la liste des actions légales qui va
 * avec. Un `kind` qu'il ne connaît pas est une erreur bruyante, jamais un repli sur « plateau en
 * lecture seule » — un défaut silencieux masquerait un blocage de partie au lieu de le signaler.
 *
 * **Les neuf valeurs sont complètes par conception, et sept ont un producteur depuis la task-16.**
 * Les énumérer toutes est ce qui empêche d'en inventer une dixième en passant ; les deux autres
 * (`OrderTriggers`, `Choice`) supposent l'ordre des déclenchements d'un même siège (383.3.d) et les
 * modes à puces (355.3), dont aucune carte exécutable du corpus ne porte.
 * `producers()` dit lesquelles le moteur sait réellement produire aujourd'hui,
 * pour que la différence soit lisible dans le code plutôt que dans un commentaire : une valeur
 * sans producteur doit faire lever, pas figurer dans un `match` qui ne s'exécute jamais.
 *
 * **`Discretionary` est le troisième producteur, et sa liste s'allonge par le bas.** La Main
 * Phase (316.5.a) attend le joueur actif ; elle lui offre la règle 305 — ne rien faire, donc
 * finir la phase — et les **deux capacités de la 164.2** que porte toute rune de base :
 * l'épuiser pour de l'Energy, la recycler pour du Power. Jouer une carte n'en est toujours pas
 * une : il y faut un coût (444), une pile (325) et un exécuteur d'effets.
 *
 * Les capacités de rune ont pu arriver les premières pour une raison de règle et non de
 * facilité : une capacité `[Add]` **se résout dès qu'elle est finalisée et ne laisse passer ni
 * Priority ni Focus** (429.2, 429.2.a, 400.2, 337.2). Elle est donc la seule chose qu'un moteur
 * sans chaîne joue exactement comme le règlement le demande — voir `AddAbilities`.
 *
 * Chaque valeur cite sa règle, et c'est ce qui permet à l'écran d'afficher une puce `.rb-ruleref`
 * à côté de ce qu'il demande — donc de rendre vérifiable le fait que la demande est légitime.
 */
enum AwaitingKind: string
{
    /** 117 — le Mulligan de la mise en place, une fois par siège. */
    case Mulligan = 'mulligan';

    /** 410.1 — Neutral Open, le joueur prioritaire peut jouer discrétionnairement. */
    case Discretionary = 'discretionary';

    /** 309.1.a — Closed State : seules les Reactions sont ouvertes. */
    case Reaction = 'reaction';

    /** 308.1.a — Showdown Open : Action ou Reaction. */
    case Showdown = 'showdown';

    /** 355.8 — des choix valides doivent être faits pour toutes les cibles. */
    case Target = 'target';

    /** 444 — un coût composé doit être réglé. */
    case Pay = 'pay';

    /** 382 — plusieurs déclenchements simultanés doivent être ordonnés. */
    case OrderTriggers = 'order_triggers';

    /** 355.3 — un choix de mode dans une liste à puces. */
    case Choice = 'choice';

    /** Rien n'est attendu de personne ici : tour adverse, IA en calcul, ou partie finie. */
    case None = 'none';

    /**
     * Le numéro de règle qui fonde l'attente, ou `null` pour `none`, qui n'en demande aucune.
     */
    public function rule(): ?string
    {
        return match ($this) {
            self::Mulligan => '117',
            self::Discretionary => '410.1',
            self::Reaction => '309.1.a',
            self::Showdown => '308.1.a',
            self::Target => '355.8',
            self::Pay => '444',
            self::OrderTriggers => '382',
            self::Choice => '355.3',
            self::None => null,
        };
    }

    /**
     * Les valeurs que le moteur sait produire aujourd'hui.
     *
     * Elle existe pour être **assertée** : `AwaitingKindProducerTest` vérifie dans les deux sens
     * que cette liste et ce que `RiftboundSessionProjection` rend s'accordent, exactement comme
     * `RefusalCodeTest` confronte les codes aux sites de `throw`.
     *
     * **Ce test n'existait pas, et la liste avait dérivé** : la task-03 a donné un producteur à
     * `Pay` (444, un coût composé) sans l'ajouter ici, et rien ne l'a dit pendant une tranche
     * entière — le docblock annonçait une vérification que personne n'avait écrite. C'est
     * précisément le défaut contre lequel la liste existe, et il aura fallu qu'une cinquième valeur
     * arrive pour qu'on le voie.
     *
     * | Valeur | Producteur | Depuis |
     * |---|---|---|
     * | `Mulligan` (117) | la file de la 117 | task-02 |
     * | `Discretionary` (410.1) | la Main Phase en Neutral Open | task-02 |
     * | `Pay` (444) | un Pending Chain Item dont le coût a plusieurs paiements | task-03 |
     * | `Reaction` (309.1.a) | un sort Finalized sur la Chain — la fenêtre de la 359.3.c | task-04 |
     * | `Showdown` (308.1.a) | un Showdown ou un Combat ouvert — la fenêtre de la 347 | task-06 |
     * | `Target` (355.8) | un Pending Chain Item dont une instruction a plusieurs cibles légales | task-16 |
     * | `None` | tout le reste | — |
     *
     * **`Target` se lit AVANT `Pay` sur le même item**, et c'est le règlement qui l'ordonne : la 355
     * est l'étape 2 du Process of Play, la 357 l'étape 4. L'inverse rendrait le surcoût de
     * `[Deflect]` (356.2.a.2, un coût qui dépend de la cible) inexprimable pour toujours.
     *
     * @return list<self>
     */
    public static function producers(): array
    {
        return [
            self::Mulligan,
            self::Discretionary,
            self::Target,
            self::Pay,
            self::Reaction,
            self::Showdown,
            self::None,
        ];
    }

    public function hasProducer(): bool
    {
        return in_array($this, self::producers(), true);
    }
}
