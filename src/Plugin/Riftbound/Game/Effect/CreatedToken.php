<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Layers\GrantableKeyword;

/**
 * **Ce qu'un pas `create_object` a besoin de savoir du token qu'il produit** (439.3, task-55).
 *
 * ```
 * 439.3. An effect that Creates a Game Object will specify the state and nature of the Game
 *        Object created.
 * ```
 *
 * <a id="lidentite-vient-du-corpus-les-stats-de-la-regle"></a>
 * ## L'IDENTITÉ vient du corpus, les CARACTÉRISTIQUES viennent de la 187
 *
 * C'est le ⚖️ n°1 de la task-55, et les deux moitiés ne se mélangent pas :
 *
 * | Ce que la 187 écrit | Ce que le corpus donne |
 * |---|---|
 * | « *A **1 [M] Recruit token** is a domainless unit token with 1 Might and the Recruit tag* » | la **carte** `ven-t04`, que la projection sait décrire |
 *
 * Le `$cardId` n'est donc **pas** une source de statistiques : c'est une identité, celle qui donne
 * un nom, une illustration et une fiche à l'objet posé. Les stats restent celles que la règle écrit,
 * et l'appariement des deux se **vérifie** contre le corpus (`TokenIdentity` `#appariement`) plutôt
 * que de se supposer.
 *
 * **Sans lui, un token serait un carton invisible** : `RiftboundCardLocator` et les décrivants de
 * projection résolvent un `cardId` pour rendre `{name, image, cost}`, donc une instance qui n'en
 * porterait aucun serait servie vide à l'écran — le silence que ce dépôt refuse partout.
 *
 * <a id="quand-le-corpus-ne-decrit-rien"></a>
 * ## ⚠️ ET LE CORPUS NE DÉCRIT PAS TOUT — la moitié qui manquait (task-123)
 *
 * ```
 * 439.2. Created objects have the characteristics specified by the Game Effect that created them.
 * ```
 *
 * La table ci-dessus est vraie des **quatorze** cartes token du corpus, et fausse des **cinq**
 * familles qu'il n'illustre pas : le Mech, le Sand Soldier, le Shadow Clone, la Tentacle, la
 * Reflection. Pour celles-là, la 439.2 met les caractéristiques **dans l'effet** et nulle part
 * ailleurs — donc `$cardId` porte une identité **synthétique**
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity} `#lidentite-synthetique`)
 * et `$declared` porte ce que le nœud écrit.
 *
 * **Les deux champs sont EXCLUSIFS par construction et non par une garde** : un `cardId` de corpus
 * vient avec `$declared: null` parce que la base répond, un `cardId` synthétique vient avec un
 * `$declared` parce que rien d'autre ne peut répondre. La seule chose qui les tient d'accord est
 * qu'un **seul** site les écrit, `RiftboundEffectCompiler::createTokenStep()`.
 *
 * <a id="le-descripteur-ecrit-letat"></a>
 * ## `$entersReady` est CE QUE L'EFFET ÉCRIT, jamais une dérivation du type
 *
 * ```
 * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
 * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
 * 184.1.   The effect may state that the token enters ready or exhausted, IF THAT STATE IS
 *          CONTRARY TO THE DEFAULT for the token's type.
 * ```
 *
 * Les deux premières donnent le **défaut**, la 184.1 dit que l'effet peut le contredire — et le
 * descripteur du nœud porte exactement cette phrase, donc c'est LUI qu'on lit. Le dériver du type
 * aurait été juste des unités et **faux des Gold** : mesuré, les 32 nœuds Gold du corpus écrivent
 * `entersReady: false` et **trente** d'entre eux viennent d'une carte qui imprime « *play a Gold
 * gear token **exhausted*** », c'est-à-dire une 184.1 en toutes lettres. Un gear entré PRÊT y
 * serait tapable le tour même : le moteur appliquerait **plus** que la carte, le sens non sûr.
 *
 * **Les deux autres nœuds Gold sont muets** (`World Atlas`, `Cull` — leur `create_token` vit sous un
 * `repeat` que le compilateur refuse, donc ils n'atteignent jamais ce pas) et un `false` y serait de
 * toute façon du côté sûr : le token entre épuisé là où la carte ne dit rien.
 *
 * **`true` n'avait aucun occupant atteignable**, et il est honoré quand même plutôt que refusé :
 * ses treize occurrences étaient neuf Sprite et quatre Reflection, que le compilateur refusait plus
 * tôt (`unsupported_keyword: temporary`, `create_token:no_corpus_card`). Lire le champ ne coûte pas
 * une branche — refuser `true` en aurait coûté une, pour un cas que rien n'atteignait.
 *
 * **⚠️ ET IL EN A DEPUIS LA TASK-57** : les neuf Sprite ne sont plus refusés, donc un token entre
 * réellement **PRÊT** — le premier de ce dossier. C'est la 184.1 dans son sens littéral (« *if that
 * state is contrary to the default* ») : la 359.2.c fait entrer une unité **épuisée**, et ces
 * cartes-là écrivent le contraire. La branche existait, elle a maintenant un occupant, et c'est ce
 * que « lire le champ ne coûte pas une branche » promettait.
 *
 * <a id="pas-de-destination"></a>
 * ## Aucune destination : elle est décidée par la RÈGLE et pas par le nœud
 *
 * ```
 * 439.2.b.  If a zone is not specified by the effect, the Game Object will be created to the
 *           appropriate zone for its type.
 * ```
 *
 * Le périmètre de la task-55 n'ouvre que la **Base** — la destination que la 359.2.d fixe pour un
 * Gear et que dix nœuds d'unité écrivent explicitement (`base` / `owner: controller`). Les deux
 * autres formes que le corpus porte sont refusées par leur nom : une destination `null` sur une
 * **unité** est un CHOIX du contrôleur (439.2.b.1, « *at any location on the Board that they can be
 * played to* ») qu'aucune attente ne sert, et un `battlefield` est la Location de la **source**
 * (`reference.role: self`), qui demande de lire un objet que ce pas ne reçoit pas.
 *
 * Un champ « destination » qui ne pourrait valoir que `base` serait donc un champ qui ne dit rien —
 * la stance de `paidWith` retournée : ce qui n'a qu'une valeur ne s'écrit pas.
 *
 * <a id="les-mots-clefs-du-token"></a>
 * ## `$grantedKeywords` — ce que le token PORTE et que sa carte n'imprime pas (task-57)
 *
 * ```
 * 184.3. The effect may grant temporary abilities or modifications to the token.
 * ```
 *
 * La task-55 lisait le descripteur et **laissait ce champ de côté**, ce qui refusait les onze nœuds
 * Sprite par leur nom. Il est lu depuis : un token dont l'effet dit « *un Sprite 3 [M] avec
 * [Temporary]* » entre avec le mot-clef, et la carte `ven-t02` qui lui donne son nom ne l'imprime
 * nulle part — c'est bien l'**effet** qui définit la caractéristique, exactement comme la 184.3
 * l'écrit.
 *
 * **Ce sont des `GrantableKeyword` et non des chaînes**, pour la raison qui vaut partout ailleurs :
 * le registre appartient à ceux qui appliquent (`GrantableKeywords` `#une-seule-liste`). Un
 * mot-clef qu'aucune famille ne connaît n'est donc **pas porté** — il reste accepté par le contrôle
 * qu'un mot-clef imprimé passe déjà, et c'est le cas des sept nœuds `Bird`, dont le `[Deflect]` est
 * lu par le budget de la 809.1.c et jamais par la couche Ability.
 *
 * <a id="redondant-avec-la-carte-aujourdhui"></a>
 * ## ⚠️ Il ne change RIEN au corpus d'aujourd'hui, et il est lu quand même — mesuré
 *
 * Les deux descripteurs qui remplissent ce champ nomment un mot-clef que **la carte token imprime
 * déjà** : `unl-t02` (Bird) porte « *[Deflect] (Opponents must pay…)* » dans son propre texte, et
 * les deux cartes Sprite (`ogn-274-298`, `unl-t07`) impriment `[Temporary]`. Un token créé aujourd'hui
 * aurait donc la caractéristique **sans** ce champ, par `PrintedCharacteristics::hasKeyword()`.
 *
 * **Il est lu parce que la 184.3 le dit, pas parce que le corpus l'exige**, et c'est
 * `#lidentite-vient-du-corpus-les-stats-de-la-regle` appliqué jusqu'au bout : le `cardId` est une
 * **identité** et jamais une source de caractéristiques. S'appuyer sur ce que la carte imprime
 * ferait dépendre une règle d'une coïncidence — le jour où un descripteur accordera un mot-clef que
 * sa carte token n'imprime pas, le silence serait total.
 *
 * **Ils deviennent un `ActiveEffect` de la couche Ability et pas une propriété de `CardInstance`**
 * (⚖️ n°1 de la task-28, option B relue) : c'est ce que `KeywordsResolver::has()` lit déjà pour un
 * mot-clef accordé, donc le token est lu par le **même** chemin qu'une unité que `Fading Memories`
 * aurait rendue temporaire. Une seconde propriété aurait fait deux lectures d'un même fait.
 */
final readonly class CreatedToken
{
    /**
     * @param string $cardId la carte token du corpus qui DÉCRIT cet objet — jamais sa source de
     *                       statistiques, voir `#lidentite-vient-du-corpus-les-stats-de-la-regle`
     * @param bool $entersReady 184.1 — lu sur le DESCRIPTEUR, voir `#le-descripteur-ecrit-letat`
     * @param list<GrantableKeyword> $grantedKeywords 184.3 — ce que le token PORTE sans que sa
     *                                                carte l'imprime, voir `#les-mots-clefs-du-token`
     * @param DeclaredTokenCharacteristics|null $declared 439.2 — les caractéristiques que l'EFFET
     *                                                écrit, `null` quand le corpus décrit l'objet.
     *                                                Voir `#quand-le-corpus-ne-decrit-rien`
     */
    public function __construct(
        public string $cardId,
        public bool $entersReady,
        public array $grantedKeywords = [],
        public ?DeclaredTokenCharacteristics $declared = null,
        /**
         * 359.3.e.14 (task-168) — une instruction suivante CITE l'objet créé (« *ready it* »,
         * `Guards!`) : l'exécuteur note l'instance au rang (`EffectExecutor` `#le-token-cite`).
         */
        public bool $cited = false,
        /**
         * <a id="la-ou-le-move-est-parti"></a>
         * **420.1 / 197 — « *When I move from a location, play a Sprite THERE* »** (`Lillia, Fae Fawn`,
         * task-181) : la case est la Location que le Move du fait a QUITTÉE, lue sur sa charge utile
         * (`EventFact::MovedFrom`, schéma 1.63) à la résolution — Base comprise, une Base étant une
         * Location (197). Exclusif des deux autres lectures de la 439.2 (`choosesLocation`, « *here* »).
         */
        public bool $atTheMoveOrigin = false,
        /**
         * <a id="la-ou-le-fait-a-eu-lieu"></a>
         * **383.4.c / 383.4.d (task-208) — « *When you conquer or hold, … play a ready Reflection unit token THERE* »**
         * (`Deceiver`) : la case est le Battlefield conquis ou tenu, l'objet du fait (`EventIdentity::$instanceId`, la
         * carte du Battlefield — `CombatProcess`, `Holds`), lu à la résolution. Un fait sans Battlefield sur le Board
         * fait ignorer l'instruction (359.3.e.6). Exclusif des autres lectures de la 439.2.
         */
        public bool $atTheEventBattlefield = false,
        /**
         * <a id="au-battlefield-designe"></a>
         * **355.5 / 439.2.c (task-210) — « *Choose an occupied enemy battlefield. Play three 1 [M] Recruit unit tokens
         * THERE.* »** (`Rally for War`) : la case est le Battlefield qu'un rang ANTÉRIEUR a désigné, lu dans la table
         * figée (355.15) à ce rang. Parti du Board : l'instruction est ignorée (359.3.e.6). `null` partout ailleurs, et
         * exclusif des autres lectures de la 439.2.
         */
        public ?int $atTheDesignatedBattlefieldOfStep = null,
    ) {
        if (($atTheMoveOrigin ? 1 : 0) + ($atTheEventBattlefield ? 1 : 0) + ($atTheDesignatedBattlefieldOfStep === null ? 0 : 1) > 1) {
            throw new \LogicException('Rule 439.2: a created object is created at one location.');
        }
    }
}
