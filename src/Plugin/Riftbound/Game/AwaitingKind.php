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
 * **Les neuf valeurs sont complètes par conception, et huit ont un producteur depuis la tranche 7b
 * de la task-19.** Les énumérer toutes est ce qui empêche d'en inventer une dixième en passant ; la
 * dernière (`OrderTriggers`) suppose l'ordre des déclenchements d'un même siège (383.3.d), dont
 * aucune paire n'existe au corpus. **`Choice` a changé de règle en gagnant son producteur** : elle
 * citait les modes à puces de la 355.3, qui n'en ont toujours aucun, et cite désormais la 423.1.a —
 * voir le `case`.
 * `producers()` dit lesquelles le moteur sait réellement produire aujourd'hui,
 * pour que la différence soit lisible dans le code plutôt que dans un commentaire : une valeur
 * sans producteur doit faire lever, pas figurer dans un `match` qui ne s'exécute jamais.
 *
 * **`Discretionary` est le troisième producteur, et sa liste s'allonge par le bas.** La Main
 * Phase (316.5.a) attend le joueur actif ; elle lui offre la règle 305 — ne rien faire, donc
 * finir la phase — et les **deux capacités de la 164.2** que porte toute rune de base :
 * l'épuiser pour de l'Energy, la recycler pour du Power. Jouer une carte n'en est toujours pas
 * une : il y faut un coût (445), une pile (325) et un exécuteur d'effets.
 *
 * Les capacités de rune ont pu arriver les premières pour une raison de règle et non de
 * facilité : une capacité `[Add]` **se résout dès qu'elle est finalisée et ne laisse passer ni
 * Priority ni Focus** (430.2, 430.2.a, 401.2, 337.2). Elle est donc la seule chose qu'un moteur
 * sans chaîne joue exactement comme le règlement le demande — voir `AddAbilities`.
 *
 * Chaque valeur cite sa règle, et c'est ce qui permet à l'écran d'afficher une puce `.rb-ruleref`
 * à côté de ce qu'il demande — donc de rendre vérifiable le fait que la demande est légitime.
 */
enum AwaitingKind: string
{
    /** 117 — le Mulligan de la mise en place, une fois par siège. */
    case Mulligan = 'mulligan';

    /** 411.1 — Neutral Open, le joueur prioritaire peut jouer discrétionnairement. */
    case Discretionary = 'discretionary';

    /** 309.1.a — Closed State : seules les Reactions sont ouvertes. */
    case Reaction = 'reaction';

    /** 308.1.a — Showdown Open : Action ou Reaction. */
    case Showdown = 'showdown';

    /** 355.8 — des choix valides doivent être faits pour toutes les cibles. */
    case Target = 'target';

    /** 445 — un coût composé doit être réglé. */
    case Pay = 'pay';

    /**
     * **383.3.d — plusieurs déclenchements simultanés d'un MÊME siège doivent être ordonnés.**
     *
     * <a id="382-ou-383-3-d"></a>
     * ## Elle a gagné son producteur sans changer de règle, et c'est la première
     *
     * `Choice` avait dû changer de numéro en gagnant le sien — elle citait la 355.3, dont rien ne
     * produit les modes à puces, et elle cite la 423.1.a depuis (`#pas-355-3`). Celle-ci garde
     * **382**, et c'est exact : la 382 est le titre de la section qui décrit les Triggered
     * Abilities, et la 383.3.d en est la sous-règle qui confie l'ordre au joueur. La règle qui pose
     * la question était déjà la bonne ; ce qui manquait était le producteur.
     *
     * **Elle ne se pose qu'à partir de DEUX**, ce que la règle dit en toutes lettres (« *multiple
     * Abilities* ») : une seule capacité est placée sans qu'un pas soit inséré, l'arbitrage d'une
     * cible unique (355.10.d.2) et d'un paiement que le pool couvre (445).
     */
    case OrderTriggers = 'order_triggers';

    /**
     * **423.1.a — le contrôleur d'une résolution désigne une carte de sa MAIN.**
     *
     * <a id="pas-355-3"></a>
     * ## Elle citait la 355.3, et c'était la règle d'un producteur qui n'existe pas
     *
     * `rule()` rendait `355.3` — les **modes à puces** d'une carte, choisis à l'étape 2 du Process
     * of Play. Aucune carte exécutable du corpus n'en porte, et la tranche 7b a donné à cette
     * attente un tout autre producteur : la 423.1.a, « *The player who is performing the action
     * chooses which cards to send to their **Trash**, and may use **Private Information** to do
     * so.* » Une attente doit citer la règle de l'**instruction qui pose la question**, comme
     * `play:` cite 353 ou 338.1.a selon la fenêtre ; la citer autrement enverrait un joueur lire un
     * numéro qui ne parle pas de ce qu'on lui demande.
     *
     * **Une seule valeur ici, et un jour peut-être plus.** Le numéro est porté par l'enum plutôt
     * que par le producteur parce qu'il n'y en a qu'un ; le jour où une seconde instruction fera
     * choisir — les modes de la 355.3 quand une carte exécutable en portera —, c'est le producteur
     * qui devra servir la règle, comme le Process of Play le fait déjà pour `play:`. L'écrire
     * contextuel aujourd'hui serait une vertèbre pour un seul cas.
     *
     * **Ce qu'elle a de singulier, et c'est le ⚖️ n°1 de la tranche** : c'est la première attente
     * dont le `detail` se **tait** devant l'autre siège. Les candidates sont la main du choisissant
     * (108.7, 128), pas le Board de la 355.8 — la 423.1.a dit « *may use Private Information* » mot
     * pour mot. « Il doit défausser » est public (la Chain, 328) ; *ce qu'il tient* ne l'est pas.
     */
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
            self::Choice => '422.1.a',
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
     * `Pay` (445, un coût composé) sans l'ajouter ici, et rien ne l'a dit pendant une tranche
     * entière — le docblock annonçait une vérification que personne n'avait écrite. C'est
     * précisément le défaut contre lequel la liste existe, et il aura fallu qu'une cinquième valeur
     * arrive pour qu'on le voie.
     *
     * | Valeur | Producteur | Depuis |
     * |---|---|---|
     * | `Mulligan` (117) | la file de la 117 | task-02 |
     * | `Discretionary` (411.1) | la Main Phase en Neutral Open | task-02 |
     * | `Pay` (445) | un Pending Chain Item dont le coût a plusieurs paiements | task-03 |
     * | `Reaction` (309.1.a) | un sort Finalized sur la Chain — la fenêtre de la 359.3.c | task-04 |
     * | `Showdown` (308.1.a) | un Showdown ou un Combat ouvert — la fenêtre de la 347 | task-06 |
     * | `Target` (355.8) | un Pending Chain Item dont une instruction a plusieurs cibles légales | task-16 |
     * | `Target` (355.5.b) | une capacité **déclenchée** Pending qui cible — la MÊME attente, une seconde source | task-40, 3 |
     * | `Choice` (423.1.a) | une **résolution suspendue** sur une instruction de défausse | task-19, 7b |
     * | `OrderTriggers` (383.3.d) | **plusieurs** capacités d'un même siège parties sur un même fait | task-40, 2b |
     * | `None` | tout le reste | — |
     *
     * **`OrderTriggers` se lit AVANT la Chain et après la suspension**, et les deux moitiés sont
     * une règle : ces capacités ne sont pas encore sur la Chain (325), donc rien de la Chain ne les
     * décrit ; et la 321 interdit un Cleanup pendant une résolution, donc les deux états ne peuvent
     * pas être ouverts ensemble. Voir `RiftboundTurnEngine` `#ordre-des-declenchements`.
     *
     * **`Target` se lit AVANT `Pay` sur le même item**, et c'est le règlement qui l'ordonne : la 355
     * est l'étape 2 du Process of Play, la 357 l'étape 4. L'inverse rendrait le surcoût de
     * `[Deflect]` (356.2.a.2, un coût qui dépend de la cible) inexprimable pour toujours.
     *
     * <a id="target-a-deux-sources"></a>
     * **`Target` a DEUX producteurs depuis la task-40 et n'apparaît qu'une fois dans cette liste**,
     * ce qui est voulu : la 355.5.b pose exactement la question de la 355.8, au même siège, avec le
     * même `detail` et la même action `target:{rang}:{instance}`. Ce qui diffère est invisible du
     * client — l'item est celui d'une capacité **déclenchée** et non d'une carte jouée — donc le
     * navigateur n'a **rien à distinguer**, et cette énumération non plus. C'est le précédent exact
     * de `Choice`, dont la task-39 a donné une seconde source (le coût de base de la 383.3.b) sans
     * qu'une ligne de front ne bouge.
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
            // 423.1.a — depuis la tranche 7b de la task-19 : une résolution qui rencontre une
            // instruction de défausse s'arrête et demande (`EffectExecutor` `#suspendre`).
            self::Choice,
            // 383.3.d — depuis la tranche 2b de la task-40 : plusieurs capacités d'un MÊME siège
            // partent sur un même fait, et c'est lui qui dit dans quel ordre elles gagnent la Chain
            // (`RiftboundTriggerDetector` `#l-ecart-est-ferme`).
            self::OrderTriggers,
            self::None,
        ];
    }

    public function hasProducer(): bool
    {
        return in_array($this, self::producers(), true);
    }
}
