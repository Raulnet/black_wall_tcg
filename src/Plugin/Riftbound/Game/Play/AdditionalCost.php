<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Chain\ChainItem;

/**
 * **Les coûts ADDITIONNELS de la 356.2** — ce qui s'ajoute au coût imprimé pour faire le Total
 * Cost, et que ce moteur sait appliquer.
 *
 * ```
 * 356.2.     Apply additional costs in any order.
 * 356.2.b.1. Optional Additional Costs … must be paid only if the player made the choice to pay
 *            them in step 2. … declares their intention to pay the additional cost in step 2,
 *            applies that additional cost in rule 356.2, … and discards a card to pay that
 *            additional cost in rule 357.2.
 * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
 * 805.1.b.   Accelerate is functionally short for "As you play me, you may pay [1][C] as an
 *            additional cost. If you do, I enter ready."
 * 805.2.     Accelerate is an Optional Additional Cost to be paid as a player plays the unit with
 *            the ability.
 * ```
 *
 * <a id="la-356-existe-enfin"></a>
 * ## La 356 vivait chez l'appelant, et elle vit ici
 *
 * `PlayCard` `#six` écrivait que l'étape 3 était « *l'appelant : c'est du corpus* », et c'était
 * exact tant que le Total Cost **était** le coût imprimé — `CardCost` `#source` le lit d'une
 * colonne du corpus, ce que `Game/` ne peut pas faire (§7.3). Ce que la 356 ajoute, elle, ne vient
 * d'aucune colonne : **c'est un montant que le règlement écrit**, `[1][C]`, plus un choix que le
 * joueur a fait à l'étape 2. Les deux sont lisibles depuis `Game/`, et c'est ce qui permet à
 * l'étape 3 d'entrer enfin dans le Process of Play.
 *
 * Le domaine, lui, ne demande pas non plus le corpus : `CardCost::$domains` porte déjà ceux de la
 * carte, et la 805.1.b.1 dit que la part Power se paie « *with a Power that matches one of the
 * domains of the unit* ». Le surcoût se dérive donc du coût imprimé et de rien d'autre.
 *
 * <a id="un-seul-calcul"></a>
 * ## Une seule fonction pour trois lecteurs — `#jamais-deux-listes`
 *
 * Trois passages veulent le Total Cost et doivent l'obtenir **au chiffre près** : l'offre (« ce
 * siège peut-il payer la forme accélérée ? »), le Process of Play (`PlayCard::complete()`, qui le
 * retire du pool) et l'attente `pay` (`RiftboundPlayCardAction::remainingCost()`, qui en publie le
 * reste dû). Deux additions écrites séparément divergeraient sur le seul chiffre qu'un joueur
 * regarde de près — celui qu'on lui demande de payer.
 *
 * `appliedTo()` est cette addition, et `totalOn()` la même appliquée à ce qu'un item **a déclaré**.
 *
 * <a id="declare-jamais-derive"></a>
 * ## Ce qu'un item porte est une DÉCISION, donc un `choice` (355, 355.15)
 *
 * La 356.2.b.1 situe la déclaration à l'**étape 2** — « *declares their intention to pay the
 * additional cost in step 2* » —, c'est-à-dire au même moment que la Location de la 355.2, et la
 * 355.15 interdit d'en changer ensuite. Elle se range donc là où `location` se range déjà :
 * `ChainItem::$choices`, dont le docblock `#choices` nommait « *coûts additionnels optionnels
 * (355.1.a)* » comme l'une de ses clefs futures depuis la task-03.
 *
 * **Aucun schéma ne monte, et c'est mesuré plutôt que décidé.** `choices` est par contrat un
 * tableau **opaque** dont les clefs sont un vocabulaire du Process of Play (`ChainItem`
 * `#choices`), et la task-16 y a ajouté les `target:{n}` le 2026-08-15 **sans** monter la version —
 * `Boardgame::SCHEMA_VERSION` n'en porte aucune trace. Un payload plus ancien se lit « aucun coût
 * additionnel n'a été déclaré », ce qui est la lecture **exacte** : rien ne pouvait en déclarer un.
 *
 * <a id="pourquoi-pas-grantable"></a>
 * ## Pourquoi ce n'est PAS une famille de `GrantableKeyword`
 *
 * `MightKeyword` (807/814), `MoveKeyword` (810) et `PlayKeyword` (822) sont des mots-clefs que le
 * `LayersResolver` **applique à un Game Object du Board** (479.3). La 805.3 dit l'inverse en une
 * phrase — « *Accelerate has no function while on the board* » — et le seul moment où il compte est
 * celui où la carte n'est **pas** un Game Object : elle est en main, puis sur la Chain (401).
 *
 * Conséquence assumée et mesurée : un `grant_keyword:accelerate` reste refusé par sa famille, comme
 * `grant_keyword:deflect` l'est aujourd'hui. Le corpus en porte **deux** nœuds (`Rek'Sai, Breacher`
 * et son tirage), tous deux sur une capacité `static` à `determiner: each` que ce moteur refuse par
 * ailleurs — donc aucune carte ne change de camp pour ce motif.
 *
 * <a id="un-seul-cas"></a>
 * ## Il y a DEUX cas, et ce qui reste dehors est nommé — remesuré le 2026-09-06 (task-82)
 *
 * Le corpus écrit **55 nœuds** de la 356.2 sur 55 cartes — 47 en capacité de sorte
 * `additional_cost`, 8 dans le champ `additionalCost` d'un `spell_effect`. Chacune porte son nom
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape}), et ce que chaque
 * famille attend est un travail distinct :
 *
 * | Forme | Corpus | État |
 * |---|---|---|
 * | **`[Accelerate]`** (805) | 39 | **écrit** — son montant vient de la règle |
 * | **`[Repeat]`** (820), une instance à coût de ressource | 19 | **écrit** — son montant vient de la carte (`#qui-ecrit-le-montant`) |
 * | **`[Repeat]`** à coût NON standard (`discard`, 357.2) | 1 | un coût qui pose une QUESTION à l'étape 2 |
 * | plusieurs `[Repeat]` sur une carte (820.3) | 1 | l'offre cesserait d'être une liste de formes pour devenir une liste de **combinaisons** (`RiftboundPlayableCard` `#au-plus-un`) |
 * | un optionnel en **ressources** hors mot-clef | 11 (+4 en XP) | il n'a pas de mot-clef qui le nomme, donc rien ne dit à l'offre qu'une carte le porte |
 * | un optionnel en `discard`, `kill`, `exhaust`, `spend_buff` | 15 | un coût qui **pose une question** à l'étape 2 (357.2) |
 * | un **obligatoire** (356.2.a.1) | 4 | tous les quatre sont un `kill` qui **cible** |
 *
 * **La carte la plus proche du prochain chantier est `Clockwork Keeper`** (ogn-044-298), celle que
 * la 356.4.f.1 prend elle-même en exemple : « *As you play me, you may pay [Calm] as an additional
 * cost. If you do, draw 1* ». C'est la **seule** du corpus dont le coût soit une ressource que la
 * 163 compte, sans cible et sans rien d'autre — et ce qui lui manque n'est plus le montant mais la
 * **conséquence**, exécutée à la résolution : là où un `[Repeat]` répète ce que la carte fait déjà,
 * elle ajoute une instruction que le compilateur devrait poser.
 *
 * <a id="le-montant-vient-de-la-regle"></a>
 * ## Ce qui sépare `[Accelerate]` de `[Repeat]` : QUI écrit le montant
 *
 * `appliedTo()` vit sous `Game/`, qui ne lit pas le corpus (§7.3), et il le peut pour
 * `[Accelerate]` parce que la 805.1.b écrit `[1][C]` **dans la règle**. Tout le reste écrit son
 * montant sur la carte — `[Repeat] [2]`, « *you may pay [Body] as an additional cost* » —, donc le
 * surcoût **arrive en argument** comme celui de `[Deflect]` (`PlayCard::complete()`
 * `$deflectSurcharge`, « *la Deflect Value est imprimée sur la carte visée, donc du corpus* »).
 *
 * C'était « la voie » et c'est désormais le chemin : `$written` traverse `totalOn()` puis
 * `appliedTo()`, et `writtenOnTheCard()` dit lequel des deux cas le lit. Un cas dont personne ne
 * fournirait le montant **lève** plutôt que de chiffrer une pose gratuite.
 *
 * @see PlayCard::begin()    l'étape 2 qui inscrit la déclaration
 * @see PlayCard::complete() l'étape 3 qui l'additionne, puis l'étape 4 qui la paie
 */
enum AdditionalCost: string
{
    /**
     * **805 — `[Accelerate]`, `[1][C]` pour entrer prêt (359.2.d).**
     *
     * La valeur de l'enum **est** l'identifiant du mot-clef imprimé (`keywordId: accelerate`) et
     * **est** la clef de choix posée sur l'item. Un seul vocabulaire pour les trois, parce que les
     * trois désignent la même chose : ce que la carte offre, ce que le joueur déclare, ce que le
     * moteur additionne. Trois littéraux auraient fini par diverger d'une lettre.
     */
    case Accelerate = 'accelerate';

    /**
     * <a id="repeat"></a>
     * **820 — `[Repeat] [coût]`, payer pour exécuter l'effet UNE FOIS DE PLUS.**
     *
     * ```
     * 820.1.     Repeat is an Optional Additional Cost keyword.
     * 820.1.b.   … a player may pay to execute the effect of their spells and abilities a second
     *            time.
     * 820.1.c.1. The Cost is an Additional Cost to be paid during the steps of playing the spell
     *            or ability.
     * 820.1.d.   … "You may pay [Cost] as an additional cost as you play this. If you do, execute
     *            the instructions of this chain item one additional time during resolution."
     * ```
     *
     * **Il est à `[Accelerate]` ce que la 356.2.b est à elle-même, à UN écart près** — celui que la
     * task-42 tranche 3 avait nommé et laissé ouvert : **QUI écrit le montant**. La 805.1.b écrit
     * `[1][C]` dans la RÈGLE, donc `appliedTo()` peut l'additionner sans rien lire ; la 820.1.c
     * laisse le montant à la CARTE (`[Repeat] [2]`, `[Repeat] [Chaos]`), donc il arrive **en
     * argument**, exactement comme la Deflect Value (`PlayCard::complete()` `$deflectSurcharge`).
     * C'est la voie que `#le-montant-vient-de-la-regle` décrivait, et rien d'autre n'a changé.
     *
     * **Ce qu'il fait n'est PAS une entrée en jeu mais une RÉPÉTITION** (820.1.d) : `entersReady()`
     * répond `false`, et ce que « payé » produit est lu par le **compilateur**, qui concatène les
     * instructions de l'item (`RiftboundEffectCompiler` `#repeat-paye`). C'est ce qui donne
     * gratuitement la salve de choix de la 820.2.a — les rangs sont dédoublés, donc `target:{rang}`
     * demande naturellement une seconde cible et `mode:{rang}` un second mode.
     *
     * **Il n'est PAS réservé aux unités**, à la différence d'`[Accelerate]` (805.1.a) : les 20 nœuds
     * du corpus sont sur des sorts comme sur des permanents, donc `play:{instance}:repeat` existe
     * **sans** Location (`RiftboundTurnActions::playActionId()`).
     */
    case Repeat = 'repeat';

    /**
     * <a id="card"></a>
     * **356.2.b.1 — le coût additionnel que la CARTE écrit, sans mot-clef pour le nommer.**
     *
     * ```
     * 355.1.a.   This includes the choice of whether or not to pay an Optional Additional Cost.
     * 356.2.b.1. Some Optional Costs … are Non-Mandatory, and must be paid only if the player made
     *            the choice to pay them in step 2. They use the phrase "as an additional cost" …
     * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
     * ```
     *
     * **Une seule clef pour toutes les formes, et c'est le ⚖️ n°1 de la task-143 (option A,
     * Raulnet 2026-09-22)** : ce que la carte demande — une ressource, de l'XP, une défausse, un
     * objet à épuiser, à tuer ou dont on dépense le Buff — est lu **sur la carte à la
     * compilation** ({@see \App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape::costOf()}),
     * donc la déclaration n'a rien à dire de plus que « oui ». Un `case` par verbe aurait dit ce
     * que la carte dit déjà, et une carte à deux verbes aurait demandé deux clefs pour **un** choix
     * — la 355.1.a en parle au singulier par carte.
     *
     * **Son montant est donc écrit sur la CARTE** (`#qui-ecrit-le-montant`), comme celui d'un
     * `[Repeat]` : il arrive en argument, et un appelant qui ne le fournirait pas lève.
     *
     * **Ce n'est PAS le coût OBLIGATOIRE de la 356.2.a** : celui-là ne se déclare pas, il
     * s'applique — il n'entre donc jamais dans cette enum, et l'offre le fond dans le coût imprimé
     * avant de chiffrer quoi que ce soit.
     */
    case Card = 'additional';

    /**
     * <a id="offert"></a>
     * **356.2.b.1 « *or another card* » — le coût optionnel qu'un AUTRE objet du Board offre à cette carte**
     * (task-206, schéma 1.92, `Dragon Roost` : « *Any player may pay [A][A] as an additional cost to play a
     * Dragon* »). Son montant est écrit sur l'objet qui l'offre et arrive en argument comme celui d'un
     * `[Repeat]` ; sa provenance voyage dans l'identifiant et sur l'item ({@see FormProvenance}), et sa
     * conséquence — la Location imposée (355.2.b) — est vérifiée par `PlayCard::begin()`.
     */
    case Offered = 'offered';

    /**
     * <a id="la-remise-declaree"></a>
     * **356.4.a « *by any other card* » — la remise qu'un AUTRE objet du Board OFFRE et que le joueur DÉCLARE**
     * (task-219, `Orianna, Mechanical Marvel` : « *Once each turn, while I'm at a battlefield, you may pay [1][A]
     * less to play a gear* »). Ce n'est pas un coût qui s'ajoute (356.2) mais une remise (356.4) qui ne s'applique
     * que si le joueur l'a choisie à l'étape 2 : la déclaration est la même que celle d'un coût optionnel — un
     * choix de l'étape 2 que la 355.15 fige — et c'est pourquoi elle est une valeur de cette enum. Sa provenance
     * (la source) voyage dans l'identifiant et sur l'item ({@see FormProvenance}) ; son montant est relu sur la
     * source par {@see CostResolver} `#la-remise-declaree`, qui la range avec les autres remises (356.4) sous le
     * plancher de la 356.6 — jamais par `appliedTo()`.
     *
     * **Au plus un coût déclaré par pose** ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard}
     * `#au-plus-un`) s'applique à elle comme aux autres : une remise déclarée ne se combine pas avec un
     * `[Accelerate]` ni avec un coût de carte — moins que la carte, borne nommée (task-219).
     */
    case Discount = 'discount';

    /**
     * <a id="un-montant-choisi"></a>
     * **204.2 / 356.2.a.1 — « *As an additional cost to play this, pay ANY AMOUNT of Power* »** (task-220,
     * `Chronobreak`) : un coût OBLIGATOIRE dont le MONTANT est un choix de l'étape 2. Zéro est un montant, et c'est la
     * forme nue ; chaque X ≥ 1 est une forme déclarée (`amount.{X}`, `#un-montant-par-forme`) dont le montant arrive
     * en argument comme celui d'un `[Repeat]` (`[A]` × X, 163.2). Le X déclaré est figé sur l'item
     * (`ChainItem::CHOSEN_AMOUNT`, 355.15) et relu par le compilateur, qui en tire le nombre de désignations de « *that
     * many* » (`ChosenAmountShape`). La 355.16 le borne par ce que la carte pourra désigner, l'offre par le pool.
     */
    case Amount = 'amount';

    /** 204.2 (task-220) — le préfixe de la clef d'une forme à montant choisi (`#un-montant-par-forme`). */
    private const AMOUNT_FORM = 'amount.';

    /**
     * <a id="un-montant-par-forme"></a>
     * **204.2 (task-220) — la clef d'une forme qui déclare le montant X** : `amount.3`. X = 0 n'a pas de clef, c'est
     * la forme nue (`#un-montant-choisi`).
     */
    public static function amountForm(int $amount): string
    {
        if ($amount < 1) {
            throw new \LogicException('Rule 204.2: a declared amount form names an amount of 1 or more.');
        }

        return self::AMOUNT_FORM . $amount;
    }

    /** `#un-montant-par-forme` — le X qu'une clef de forme déclare, ou `null` quand ce n'en est pas une. */
    public static function amountOfForm(string $form): ?int
    {
        return preg_match('/^amount\.([1-9]\d*)$/', $form, $match) === 1 ? (int) $match[1] : null;
    }

    /** 820.1.c.2 (task-206) — le préfixe de la clef d'une COMBINAISON d'instances de `[Repeat]`. */
    private const REPEAT_FORM = 'repeat.';

    /**
     * <a id="les-combinaisons"></a>
     * **820.1.c.2 / 820.3 — la clef d'une forme qui déclare CERTAINES instances de `[Repeat]`** (task-206) :
     * `repeat.0.2` pour la première et la troisième. Une carte à une seule instance garde `repeat`.
     *
     * @param list<int> $ranks les rangs des instances payées, dans l'ordre imprimé
     */
    public static function repeatForm(array $ranks): string
    {
        return self::REPEAT_FORM . implode('.', $ranks);
    }

    /**
     * Le coût qu'une clef de forme déclare — sa valeur, ou une combinaison de `[Repeat]` — ou `null` quand la
     * clef n'en nomme aucun (`#les-combinaisons`).
     */
    public static function ofForm(string $form): ?self
    {
        return self::tryFrom($form)
            ?? (self::instancesOfForm($form) !== null ? self::Repeat : (self::amountOfForm($form) === null ? null : self::Amount));
    }

    /**
     * Les rangs d'instances qu'une clef de combinaison nomme, ou `null` quand ce n'en est pas une.
     *
     * @return non-empty-list<int>|null
     */
    public static function instancesOfForm(string $form): ?array
    {
        if (preg_match('/^repeat((?:\.\d+)+)$/', $form, $match) !== 1) {
            return null;
        }

        $ranks = array_map(intval(...), explode('.', substr($match[1], 1)));

        return $ranks === array_values(array_unique($ranks)) ? $ranks : null;
    }

    /** La règle qui décrit ce surcoût — celle qu'un refus cite. */
    public function rule(): string
    {
        return match ($this) {
            self::Accelerate => '805.1.b',
            self::Repeat => '820.1.c.1',
            self::Card, self::Offered => '356.2.b.1',
            self::Discount => '356.4.a',
            self::Amount => '204.2',
        };
    }

    /**
     * <a id="qui-ecrit-le-montant"></a>
     * **Le montant de ce surcoût est-il écrit sur la CARTE plutôt que dans la règle ?**
     *
     * L'écart que la task-42 tranche 3 avait nommé sans l'ouvrir, devenu un prédicat parce qu'il
     * décide de deux choses : qui doit fournir `$written` à `appliedTo()`, et ce qu'un `null` y
     * signifie. `false` pour `[Accelerate]` (805.1.b écrit `[1][C]`), `true` pour `[Repeat]`
     * (820.1.c laisse le montant à la carte).
     */
    public function writtenOnTheCard(): bool
    {
        return match ($this) {
            self::Accelerate => false,
            // 356.2.b.1 — « *you may discard 1 as an additional cost* » : c'est la CARTE qui dit
            // quoi payer, comme la 820.1.c le laisse à la carte pour `[Repeat]` (`#card`).
            // 204.2 (task-220) — le X que l'étape 2 a choisi, en `[A]` (`#un-montant-choisi`).
            self::Repeat, self::Card, self::Offered, self::Amount => true,
            // 356.4.a (task-219) — le montant est écrit sur la SOURCE, relu par `CostResolver` et jamais passé.
            self::Discount => false,
        };
    }

    /**
     * **805.1.a — ce surcoût n'est-il déclarable que par une UNITÉ ?**
     *
     * « *Accelerate is a Unit ability* » le dit pour le premier ; la 820 ne dit rien de tel, et le
     * corpus le confirme — les 20 nœuds `[Repeat]` sont majoritairement des **sorts**. Le prédicat
     * existe parce que deux passages en tirent une conséquence : l'offre, qui ne l'énumère pas sur
     * une carte de la mauvaise sorte, et l'identifiant d'action, dont la forme change selon qu'une
     * Location existe ou non.
     */
    public function unitsOnly(): bool
    {
        return match ($this) {
            self::Accelerate => true,
            // 356.2 ne réserve rien : les 36 nœuds sans mot-clef du corpus sont sur des unités
            // comme sur des sorts, donc `play:{id}:additional` existe **sans** Location.
            self::Repeat, self::Card => false,
            // 204.2 (task-220) — un sort (`Chronobreak`) : aucune Location.
            self::Amount => false,
            // 355.2.b — « *they play it to this battlefield* » : la forme n'existe qu'avec la Location qu'elle
            // impose, donc son identifiant en porte toujours une.
            self::Offered => true,
            // 356.4.a (task-219) — « *to play a gear* » : la population est celle de la remise, et un sort n'a pas de
            // Location — l'identifiant existe sans elle.
            self::Discount => false,
        };
    }

    /**
     * **805.2 / 356.2.b** — ce surcoût est-il OPTIONNEL ?
     *
     * `true` pour le seul écrit aujourd'hui, et la méthode existe quand même : la 356.2.a.1 décrit
     * des coûts **obligatoires** (« *don't include the word "may"* »). Un obligatoire ne se déclare
     * pas — il s'applique —, donc les deux ne passent pas par le même chemin d'offre, et le
     * distinguer par un prédicat plutôt que par un nom est ce qui évitera de le lire de travers.
     *
     * **⚠️ La tranche 3 ne les a PAS fait entrer, et ce paragraphe le disait** — mesuré le
     * 2026-08-29 : les **quatre** obligatoires du corpus (`Cruel Patron`, `Stalking Wolf`,
     * `Heedless Resurrection`, `Sacrifice`) sont tous un `kill` qui **cible** une unité amie, donc
     * un coût qui pose une question de la 355.8 **avant** le paiement. La 356.7 les nomme comme
     * des coûts **non standard** et la 357.2.a cite `Cruel Patron` par son nom ; ce qui manque est
     * la question, jamais le geste (`Kill` est écrite depuis la task-16). Voir `#un-seul-cas`.
     */
    public function isOptional(): bool
    {
        return match ($this) {
            self::Accelerate => true,
            // 820.1 — « *Repeat is an **Optional** Additional Cost keyword* ».
            self::Repeat => true,
            // 356.2.b.1 — cette clef ne sert QU'à la forme non mandatory : un coût obligatoire
            // (356.2.a.1) ne se déclare pas, donc il n'atteint jamais cette enum (`#card`).
            self::Card => true,
            // 356.2.b.1 — « *Any player MAY pay* ».
            self::Offered => true,
            // 356.4.a (task-219) — « *you MAY pay … less* ».
            self::Discount => true,
            // 204.2 / 356.2.a.1 (task-220) — le coût est OBLIGATOIRE, mais son montant se DÉCLARE : X = 0 est la forme
            // nue, et seul un X ≥ 1 se déclare. La question que ce prédicat pose — « y a-t-il une forme à déclarer ? » —
            // a donc la réponse d'un optionnel (`#un-montant-choisi`).
            self::Amount => true,
        };
    }

    /**
     * **359.2.d / 805.6** — payer ce surcoût fait-il entrer l'unité **prête** ?
     *
     * ```
     * 805.6.  Accelerate generates a delayed replacement effect that replaces a unit entering the
     *         board exhausted with it entering ready. It does not enter exhausted and then become
     *         ready.
     * 805.6.a Accelerate will not interact with, or trigger, abilities that are affected by units
     *         becoming ready.
     * ```
     *
     * <a id="jamais-un-ready"></a>
     * **Un remplacement et pas une Game Action**, et c'est ce que la 805.6.a rend observable :
     * `PlayCard::enterTheBoard()` pose l'unité **non épuisée** au lieu de l'épuiser puis de la
     * redresser (416), donc rien n'émet `unit_readied` et aucune capacité qui écoute un redressement
     * ne part. Passer par `ReadyAll` ou par un `Ready` aurait été un chemin plus court et une règle
     * fausse.
     */
    public function entersReady(): bool
    {
        return match ($this) {
            self::Accelerate => true,
            // 820.1.d — payer un `[Repeat]` fait exécuter les instructions une fois de plus, et ne
            // touche à rien de la façon dont un permanent entre. Le `false` est un fait de la
            // règle, pas un défaut : un `true` ferait entrer prête une unité que la 359.2.c épuise.
            self::Repeat => false,
            // 356.2.b.1 — ce que payer ce coût produit est écrit sur la CARTE (une remise, une
            // instruction, un coût de base écrasé), jamais un état d'entrée : les 36 nœuds du
            // corpus sont mesurés, aucun n'écrit « *I enter ready* ». L'état d'entrée, lui, a ses
            // quatre sources nommées ({@see PlayCard} `#trois-lectures`).
            self::Card, self::Offered, self::Discount, self::Amount => false,
        };
    }

    /**
     * **356.2** — ce coût, additionné à celui qu'on lui passe.
     *
     * ```
     * 805.1.b.1. If the unit has one or more domains, the Power portion of the Accelerate cost can
     *            be paid only with a Power that matches one of the domains of the unit.
     * 805.1.b.2. If the unit has no domain, the Power portion of the Accelerate cost can be paid
     *            with [A] (a Power of any domain).
     * ```
     *
     * <a id="le-domaine-vient-du-cout"></a>
     * **Les domaines sont ceux du coût imprimé et ne bougent pas**, ce qui est exactement ce que la
     * 805.1.b.1 demande : le `[C]` d'Accelerate est un Power de la carte elle-même. `CardCost`
     * porte déjà cette liste, donc l'addition ne lit rien de neuf — c'est ce qui permet à la 356 de
     * vivre sous `Game/`.
     *
     * <a id="deux-formes-inexprimables"></a>
     * ## Une forme que ce moteur dit, une qu'il ne dit PAS
     *
     * | La carte | Ce que la règle demande | Ce qui se passe |
     * |---|---|---|
     * | **plusieurs** domaines | 805.1.b.1 : « *matches **one of** the domains* » — la 135.2.e.6.c, qui cite `Tibbers` en exemple | le coût garde « l'un ou l'autre » de l'imprimé (`CardCost` `#lun-ou-lautre`), donc il est représentable et payable (task-163) |
     * | **aucun** domaine | 805.1.b.2 : « *can be paid with [A]* » | `CardCost::isRepresentable()` répond `false`, et la forme accélérée n'est pas énumérée — offrir **moins** que la règle, ce qui est sûr |
     *
     * **Aucune n'a d'occupant exécuté aujourd'hui** : les 39 cartes à `[Accelerate]` sont des unités
     * à **exactement un** domaine, mesuré et non supposé — la première ligne est tenue pour le jour
     * où un effet accorde le mot-clef à une unité bi-domaine.
     */
    public function appliedTo(CardCost $printed, ?CardCost $written = null): CardCost
    {
        return match ($this) {
            // 805.1.b — « *pay [1][C]* » : un Energy générique (163.1) et un Power (163.2). Le
            // montant est celui de la RÈGLE et pas d'une colonne, donc il est écrit ici et non lu.
            self::Accelerate => $printed->withAmounts($printed->energy + 1, $printed->power + 1, $printed->anyPower),
            // 820.1.c — le montant est celui de la CARTE (`#repeat`), donc il ARRIVE. Un appelant
            // qui ne le fournirait pas chiffrerait une pose gratuite : bruyant plutôt que muet,
            // la stance de `EffectExecutor` `#suspendre`.
            self::Repeat => self::plus($printed, $written ?? throw new \LogicException(
                'Rule 820.1.c: the Repeat cost is written on the card and must be passed in.',
            )),
            // 356.2.b.1 — son coût a TROIS parts qui ne s'additionnent pas toutes (une composante
            // de base écrasée par la 356.1.b, des ressources ajoutées par la 356.2, une remise
            // bornée par la 356.6), donc il est appliqué **en entier** au site unique du Total Cost
            // ({@see CostResolver::totalFor()}) et jamais par cette addition
            // ({@see \App\Plugin\Riftbound\Game\Play\CardAdditionalCost} `#deux-moities`).
            self::Card => throw new \LogicException(
                'Rule 356.2.b.1: a card additional cost is applied by CostResolver, never by appliedTo().',
            ),
            // 356.2.b.1 (task-206) — le montant est écrit sur l'objet qui OFFRE (`#offert`), et il arrive.
            self::Offered => $printed->plus($written ?? throw new \LogicException(
                'Rule 356.2.b.1: the offered cost is written on the Board object that offers it and must be passed in.',
            )),
            // 204.2 (task-220) — X `[A]`, que l'offre a chiffré et qui arrive (`#un-montant-choisi`).
            self::Amount => self::plus($printed, $written ?? throw new \LogicException(
                'Rule 204.2: the chosen amount is declared at step 2 and must be passed in.',
            )),
            // 356.4.a (task-219) — une REMISE, rangée avec les autres par la 356.4 (`#la-remise-declaree`).
            self::Discount => throw new \LogicException(
                'Rule 356.4.a: a declared discount is applied by CostResolver, never by appliedTo().',
            ),
        };
    }

    /**
     * <a id="deux-domaines-ne-sont-pas-payables"></a>
     * **La somme de deux coûts, domaines COMPRIS** — et ce qu'elle rend quand ils diffèrent.
     *
     * Les deux listes de domaines sont **fondues**, jamais choisies (`CardCost` `#plus`) : un
     * `[Repeat] [Chaos]` sur une carte de domaine Chaos rend un coût à un domaine, donc
     * représentable et payable ; un `[Repeat]` d'un autre domaine que celui de sa carte rendrait un
     * Power « un de chaque », que {@see CardCost::isRepresentable()} refuse — et
     * `PaymentSolver::options()` rend alors la liste vide, donc la forme n'est pas offerte.
     *
     * C'est offrir **moins** que la règle, ce qui est sûr, et c'est la stance de la forme sans domaine
     * des `#deux-formes-inexprimables` d'`[Accelerate]`. **Aucune carte du corpus n'y tombe** : le seul
     * `[Repeat]` à Power du corpus (`Called Shot`, sfd-122-221) demande un Chaos sur une carte de
     * domaine Chaos, les dix-huit autres un Energy — mesuré, pas supposé.
     */
    private static function plus(CardCost $printed, CardCost $written): CardCost
    {
        // `CardCost` `#plus` — l'addition qui sait si « l'un ou l'autre » (135.2.e.6.c) survit. Le
        // `[A]` n'entre pas : ni l'imprimé ni un `[Repeat]` écrit n'en portent.
        // 820.1.c.2 (task-206) — un `[Repeat] [A]` existe (`Curtain Call`) : le `[A]` ÉCRIT entre désormais,
        // celui de l'imprimé reste hors du calcul comme avant (aucune carte n'en imprime).
        return $printed->withAmounts($printed->energy, $printed->power, 0)
            ->plus($written);
    }

    /**
     * **356.2 — le Total Cost d'un item : son coût imprimé, plus ce qu'il a DÉCLARÉ.**
     *
     * L'unique addition du dossier (`#un-seul-calcul`). Elle est indépendante de l'ordre, ce que la
     * 356.2 autorise en toutes lettres (« *in any order* ») : additionner des Energy et des Power
     * ne dépend pas de la suite dans laquelle on le fait.
     */
    public static function totalOn(CardCost $printed, ChainItem $item, ?CardCost $written = null): CardCost
    {
        $total = $printed;

        foreach (self::declaredOn($item) as $cost) {
            // 356.2.b.1 — le coût qu'une CARTE écrit est appliqué par `CostResolver::totalFor()`,
            // qui tient ses trois parts et le plancher de la 356.6 ({@see self::Card}). L'y
            // additionner ici le compterait **deux fois**.
            if ($cost === self::Card || $cost === self::Discount) {
                continue;
            }

            $total = $cost->appliedTo($total, $cost->writtenOnTheCard() ? $written : null);
        }

        return $total;
    }

    /**
     * **356.2.b.1 / 356.4.f.1 — ce que cet item a déclaré à l'étape 2**, dans l'ordre de l'enum.
     *
     * <a id="declare-vaut-paye"></a>
     * **« Payé » veut dire « décidé »**, et la 356.4.f.1 le dit mot pour mot : « *An optional
     * additional cost was "paid" if the player made the decision to pay it.* » C'est ce qui rend
     * cette lecture suffisante partout, y compris là où elle décide d'autre chose que d'un montant :
     * une remise d'un autre objet (356.4, sans producteur) qui ramènerait le surcoût à zéro ferait
     * quand même entrer l'unité **prête**, parce que la décision a été prise.
     *
     * **Une clef absente vaut `false` et jamais « je ne sais pas »** : la 356.2.b.1 fait de
     * l'absence de déclaration le cas par défaut — un coût optionnel non déclaré n'est pas payé.
     * C'est aussi ce qui rend un item écrit avant cette tranche lisible sans montée de schéma
     * (`#declare-jamais-derive`).
     *
     * @return list<self>
     */
    public static function declaredOn(ChainItem $item): array
    {
        $declared = [];

        foreach (self::cases() as $cost) {
            if ($item->choice($cost->value) === true) {
                $declared[] = $cost;
            }
        }

        return $declared;
    }
}
