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
 * 805.1.a.   Accelerate is functionally short for "As you play me, you may pay [1][C] as an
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
 * carte, et la 805.1.a.1 dit que la part Power se paie « *with a Power that matches one of the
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
 * `LayersResolver` **applique à un Game Object du Board** (477.2). La 805.3 dit l'inverse en une
 * phrase — « *Accelerate has no function while on the board* » — et le seul moment où il compte est
 * celui où la carte n'est **pas** un Game Object : elle est en main, puis sur la Chain (400).
 *
 * Conséquence assumée et mesurée : un `grant_keyword:accelerate` reste refusé par sa famille, comme
 * `grant_keyword:deflect` l'est aujourd'hui. Le corpus en porte **deux** nœuds (`Rek'Sai, Breacher`
 * et son tirage), tous deux sur une capacité `static` à `determiner: each` que ce moteur refuse par
 * ailleurs — donc aucune carte ne change de camp pour ce motif.
 *
 * <a id="un-seul-cas"></a>
 * ## Pourquoi il n'y a toujours QU'UN cas, mesuré le 2026-08-29 (task-42, tranche 3)
 *
 * Le corpus écrit **55 nœuds** de la 356.2 sur 55 cartes — 47 en capacité de sorte
 * `additional_cost`, 8 dans le champ `additionalCost` d'un `spell_effect` — et **54 cartes** sont
 * refusées sous ce motif (la 55e, `Akshan, Mischievous`, bute plus tôt sur `[Weaponmaster]`).
 * Chacune porte désormais son nom ({@see \App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape}),
 * et **aucune n'entre** — ce qui n'est pas une prudence mais un résultat :
 *
 * | Ce que la tranche 3 visait | Corpus | Ce qui bloque, mesuré |
 * |---|---|---|
 * | un optionnel en **ressources**, déclaré à l'étape 2 | 11 (+4 en XP) | son montant est écrit sur la CARTE (`#le-montant-vient-de-la-regle`) |
 * | **`[Repeat]`** (820) | 20 | la 820.1.d.1 exécute l'effet une fois DE PLUS, et la 820.2.a lui donne sa PROPRE salve de choix |
 * | un optionnel en `discard`, `kill`, `exhaust`, `spend_buff` | 15 | un coût qui **pose une question** à l'étape 2 (357.2) |
 * | un **obligatoire** (356.2.a.1) | 4 | tous les quatre sont un `kill` qui **cible** |
 *
 * **La carte la plus proche est `Clockwork Keeper`** (ogn-044-298), celle que la 356.4.f.1 prend
 * elle-même en exemple : « *As you play me, you may pay [Calm] as an additional cost. If you do,
 * draw 1* ». C'est la **seule** du corpus dont le coût soit une ressource que la 163 compte, sans
 * cible et sans rien d'autre — et il lui manque exactement les deux moitiés que cette tranche n'a
 * pas écrites, le montant lu sur la carte et la conséquence exécutée à la résolution.
 *
 * **Pour les autres, la conséquence n'y change rien** : la 356.4.f.1 n'est atteinte que si le coût
 * a pu être déclaré, donc les nœuds à conséquence sont bloqués par leur coût avant de l'être par
 * elle.
 *
 * <a id="le-montant-vient-de-la-regle"></a>
 * ## Ce qui sépare `[Accelerate]` de tout le reste : QUI écrit le montant
 *
 * `appliedTo()` vit sous `Game/`, qui ne lit pas le corpus (§7.3), et il le peut parce que la
 * 805.1.a écrit `[1][C]` **dans la règle**. Les 54 autres écrivent leur montant sur la carte —
 * `[Repeat] [2]`, « *you may pay [Body] as an additional cost* » —, donc leur surcoût devrait
 * arriver **en argument** comme celui de `[Deflect]` (`PlayCard::complete()` `$deflectSurcharge`,
 * « *la Deflect Value est imprimée sur la carte visée, donc du corpus* »).
 *
 * C'est la voie, et elle est nommée plutôt qu'ouverte : ajouter un cas dont `appliedTo()` ne saurait
 * pas rendre le montant produirait un coût **offert et impayable**, c'est-à-dire la machinerie sans
 * entrée que la task-04 a écrite puis retirée une fois.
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

    /** La règle qui décrit ce surcoût — celle qu'un refus cite. */
    public function rule(): string
    {
        return match ($this) {
            self::Accelerate => '805.1.a',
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
     * redresser (415), donc rien n'émet `unit_readied` et aucune capacité qui écoute un redressement
     * ne part. Passer par `ReadyAll` ou par un `Ready` aurait été un chemin plus court et une règle
     * fausse.
     */
    public function entersReady(): bool
    {
        return match ($this) {
            self::Accelerate => true,
        };
    }

    /**
     * **356.2** — ce coût, additionné à celui qu'on lui passe.
     *
     * ```
     * 805.1.a.1. If the unit has one or more domains, the Power portion of the Accelerate cost can
     *            be paid only with a Power that matches one of the domains of the unit.
     * 805.1.a.2. If the unit has no domain, the Power portion of the Accelerate cost can be paid
     *            with [A] (a Power of any domain).
     * ```
     *
     * <a id="le-domaine-vient-du-cout"></a>
     * **Les domaines sont ceux du coût imprimé et ne bougent pas**, ce qui est exactement ce que la
     * 805.1.a.1 demande : le `[C]` d'Accelerate est un Power de la carte elle-même. `CardCost`
     * porte déjà cette liste, donc l'addition ne lit rien de neuf — c'est ce qui permet à la 356 de
     * vivre sous `Game/`.
     *
     * <a id="deux-formes-inexprimables"></a>
     * ## Deux formes que ce moteur ne sait PAS dire, et elles tombent sur la même garde
     *
     * | La carte | Ce que la règle demande | Ce qui se passe |
     * |---|---|---|
     * | **plusieurs** domaines | 805.1.a.1 : « *matches **one of** the domains* » | `CardCost::isRepresentable()` répond `false` — un Power « de l'un OU l'autre » est la forme que `#domaine` refuse déjà |
     * | **aucun** domaine | 805.1.a.2 : « *can be paid with [A]* » | même `false`, et le Power Universal (163.2.b) n'a **aucun producteur** (`PaymentSolver` `#groupsPaying`) |
     *
     * Les deux rendent un coût **non représentable**, donc `PaymentSolver::options()` rend la liste
     * vide et l'offre n'énumère pas la seconde forme. C'est offrir **moins** que la règle, ce qui
     * est sûr ; l'inverse aurait fait payer un Power d'un domaine que la carte ne nomme pas.
     *
     * **Aucune des deux n'a d'occupant au corpus** : les 39 cartes à `[Accelerate]` sont des unités
     * à **exactement un** domaine, mesuré et non supposé.
     */
    public function appliedTo(CardCost $printed): CardCost
    {
        return match ($this) {
            // 805.1.a — « *pay [1][C]* » : un Energy générique (163.1) et un Power (163.2). Le
            // montant est celui de la RÈGLE et pas d'une colonne, donc il est écrit ici et non lu.
            self::Accelerate => new CardCost($printed->energy + 1, $printed->power + 1, $printed->domains),
        };
    }

    /**
     * **356.2 — le Total Cost d'un item : son coût imprimé, plus ce qu'il a DÉCLARÉ.**
     *
     * L'unique addition du dossier (`#un-seul-calcul`). Elle est indépendante de l'ordre, ce que la
     * 356.2 autorise en toutes lettres (« *in any order* ») : additionner des Energy et des Power
     * ne dépend pas de la suite dans laquelle on le fait.
     */
    public static function totalOn(CardCost $printed, ChainItem $item): CardCost
    {
        $total = $printed;

        foreach (self::declaredOn($item) as $cost) {
            $total = $cost->appliedTo($total);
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
