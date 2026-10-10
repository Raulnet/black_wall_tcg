<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Un effet de jeu qui s'applique encore** — le seul morceau de la couche 475-482 que ce moteur
 * **stocke**, et il est stocké parce que rien ne le redérive.
 *
 * ```
 * 475.     Some effects change the characteristics of objects. These are applied in layers.
 * 482.1.   When an effect begins applying, it establishes a time for which it is compared against
 *          other Game Effects … as its Timestamp.
 * 482.1.a. Timestamps are not rote values.
 * 482.3.   Effects are applied such that the earliest Timestamp within each Layer and Sublayer
 *          applies first, followed by other Effects in that Layer and Sublayer in chronological
 *          order.
 * ```
 *
 * <a id="derive-ou-stocke"></a>
 * ## « Une caractéristique se dérive, un effet se stocke »
 *
 * C'est le principe qui découpe la task-23, et cette classe en est la seconde moitié. La Might
 * n'est jamais un champ : elle se recalcule à chaque lecture (`LayersResolver` `#pure`), et les
 * entrées de ce calcul sont soit déjà sur le plateau (la Might imprimée, un mot-clef imprimé, une
 * désignation posée par le Cleanup 323.2), soit **impossibles à retrouver** — un « *+2 [M] this
 * turn* » joué au tour 4 n'est écrit nulle part ailleurs. Cette liste-là entre donc dans le
 * snapshot, exactement comme `Showdown` y est entré à la 1.13 et pour la même raison.
 *
 * Elle ne porte **jamais** la Might qui en résulte : le résolveur la recompose, et un nombre rangé
 * ici serait la valeur d'avant le mot-clef, d'avant la désignation, ou d'avant un second effet.
 *
 * <a id="deux-couches"></a>
 * ## Elle porte DEUX couches depuis la tranche 4, et une seule liste
 *
 * ```
 * 479.3.b. Effects that use the words "give", "have", or "has" to describe keywords and abilities
 *          are Ability-Altering Effects.
 * ```
 *
 * « *Give a unit [Assault 2] this turn* » se stocke exactement comme « *+2 [M] this turn* » — même
 * cible, même durée, même expiration à la 3d, même chute à la 124.1 —, et c'est ce qui rend la
 * seconde couche gratuite en état : `layer` dit laquelle des deux, `keyword` dit lequel des deux
 * mots-clefs (807, 814), et `amount` porte son **X**. Une seconde liste sur `Boardgame` aurait
 * demandé un second ordre d'arrivée, donc un second timestamp à tenir d'accord avec le premier —
 * or la 482.3 en veut **un** pour tous les effets.
 *
 * Ce qui les sépare est ce que le résolveur en fait, et **pas** où ils sont rangés : la couche
 * Ability produit des mots-clefs que l'Arithmetic somme ensuite (`LayersResolver` `#ability`).
 *
 * <a id="la-quatrieme-sorte"></a>
 * ## Et une TROISIÈME couche depuis la task-149 — la Might POSÉE (479.2, schéma 1.59)
 *
 * `layer: trait` avec `operation: set_trait` : « *Its Might becomes 5 this turn* » range dans
 * `amount` le NOMBRE posé, arrêté à l'application (`EffectExecutor` `#snapshot`, qui lit la Might
 * d'un référent au même instant). Le résolveur l'applique AVANT les deux autres couches, la
 * dernière posée gagnant (`LayersResolver` `#la-derniere-posee-gagne`), et la même liste porte
 * l'ordre de pose — la 482 n'en veut qu'un. **Elle n'entre dans aucune somme** : `signedAmount()`
 * lève sur elle comme sur un mot-clef.
 *
 * <a id="familles"></a>
 * ## Et DEUX familles de mots-clefs depuis la task-28, dans le même champ
 *
 * ```
 * 807.2. If an object has multiple instances of Assault, the values are summed.
 * 810.2. Multiple instances of Ganking are redundant.
 * ```
 *
 * `keyword` porte désormais un `GrantableKeyword` et non un `MightKeyword` : la couche Ability
 * accorde aussi une **permission de Move** (810), que `StandardMove` lit et que le `LayersResolver`
 * ne voit jamais — il compare par `===` contre `MightKeyword::cases()`, donc un `MoveKeyword` ne
 * peut pas entrer dans une somme de Might (⚖️ n°1 de la task-28, option B).
 *
 * **Le champ ne se dédouble pas**, et c'est le même argument que `#deux-couches` un cran plus bas :
 * une seconde liste — ou un second champ — demanderait un second ordre d'arrivée à tenir d'accord
 * avec le premier, alors que la 482.3 en veut **un** pour tous les effets. Ce qui distingue les
 * familles est leur **type**, et `#coherence` en tire la seule conséquence arithmétique qui compte :
 * un mot-clef redondant n'a pas de X, donc son `amount` est 0.
 *
 * <a id="pas-d-attribut"></a>
 * ## Ce qu'elle ne porte pas, et pourquoi chaque absence est une décision
 *
 * | Absent | Pourquoi |
 * |---|---|
 * | l'**attribut** (`might`) | le compilateur refuse par leur nom tous les autres (`modifier:attribute:bonus_damage`), donc tout effet stocké est un effet de Might **par construction** — un champ à valeur unique se lirait comme une question ouverte |
 * | une **condition** (« *while I'm Mighty* », 479.3 / 481) | elle se **réévalue**, donc elle demande que quelque chose la relise à chaque lecture ; le compilateur refuse `modifier:duration:while_condition` (6 nœuds). Son absence ici est ce qui fait que le point fixe de la 478 se referme au second passage (`LayersResolver` `#point-fixe`) |
 * | la **limitation** (« *to a min of 1* ») | 479.4.b la fait « *remember* » **au niveau limité**, donc ce qui reste après elle est un montant : `amount` porte déjà `min(X, Might − minimum)`, calculé au moment de poser l'effet (`EffectExecutor` `#snapshot`, task-92). Porter le X et la borne jusqu'ici aurait demandé de re-limiter à chaque lecture, ce qui est l'inverse d'un snapshot |
 * | un **timestamp** | 482.1.a — « *not rote values* » : c'est une comparaison relative, et l'**ordre de la liste** la porte déjà. Un entier de plus serait une seconde vérité à tenir d'accord avec la première (⚖️ n°1 A, Raulnet 2026-08-25) |
 * | la **Might** résultante | voir `#derive-ou-stocke` |
 *
 * <a id="source"></a>
 * ## `sourceInstanceId` est écrit avant d'avoir son lecteur, et c'est délibéré
 *
 * Rien ne le lit aujourd'hui : le résolveur cherche par **cible**, et la 3d expire par durée. Il
 * est écrit quand même parce qu'il est un **fait de partie** qu'on ne peut pas retrouver après
 * coup — quelle carte a posé cet effet —, exactement comme `ChainItem::$origin` l'a été au schéma
 * 1.14, une sous-tranche avant que la reprise ne le relise. La doctrine « un champ que personne ne
 * lit ne dit pas s'il est juste » vise un champ **dérivable** qu'on écrit d'avance ; celui-ci ne
 * l'est pas, et ne pas l'écrire le perdrait.
 *
 * Ses lecteurs sont nommés : la 482.2 (« *When Rules Text becomes Inactive … it loses its
 * Timestamp* »), qui suppose des passives — tranche 4 —, et le journal d'une partie rejouée.
 *
 * @see LayersResolver                                  qui les applique
 * @see \App\Plugin\Riftbound\Game\Boardgame            qui les porte, dans l'ordre (`#effets-actifs`)
 * @see \App\Plugin\Riftbound\Game\Cleanup\Cleanup      la 3d qui en retire (317.2.c)
 */
final readonly class ActiveEffect implements \JsonSerializable
{
    /**
     * @param string|null $sourceInstanceId l'objet dont l'effet vient (`#source`). `null` quand la
     *                                      source n'est pas un objet de partie — aucun producteur
     *                                      ne l'écrit aujourd'hui, et le rendre non nullable
     *                                      interdirait un effet posé par une règle plutôt que par
     *                                      une carte
     * @param string $targetInstanceId      l'objet que l'effet modifie (355.8), la clef par
     *                                      laquelle le résolveur cherche
     * @param int    $amount                positif ou nul — le SENS est porté par `$operation`
     *                                      (`ModifierOperation` `#pas-un-signe`), jamais par le
     *                                      signe. Sous `grant_keyword` c'est le **X** du mot-clef
     *                                      (807.1.a), déjà résolu à 1 quand la carte l'omet
     *                                      (807.1.b.3) — la même valeur que celle qu'un imprimé
     *                                      rend, pour que la 807.2 puisse les sommer sans savoir
     *                                      d'où chacune vient. **`0` sur une famille redondante**
     *                                      (810.2, `#familles`) : un mot-clef sans X n'a pas de
     *                                      grandeur, et `1` s'y lirait comme l'implicite de la
     *                                      807.1.b.3
     * @param GrantableKeyword|null $keyword 479.3 — le mot-clef **accordé**, et `null` pour les deux
     *                                      opérations d'Arithmetic. Voir `#coherence`
     * @param RestrictedPermission|null $permission 144 — le droit **retiré** ({@see
     *                                      RestrictedPermission}), et `null` partout ailleurs.
     *                                      C'est la TROISIÈME sorte d'effet actif, et la seule qui
     *                                      n'entre dans aucune somme : ni `signedAmount()` ni la
     *                                      807.2 ne la lisent — son unique lecteur est la liste du
     *                                      Standard Move (`#la-troisieme-sorte`)
     */
    public function __construct(
        public ?string $sourceInstanceId,
        public string $targetInstanceId,
        public EffectLayer $layer,
        public ModifierOperation $operation,
        public int $amount,
        public EffectDuration $duration,
        public ?GrantableKeyword $keyword = null,
        public ?RestrictedPermission $permission = null,
        /**
         * <a id="la-capacite-accordee"></a>
         * **479.3.a — la capacité ACCORDÉE, adressée** (`ModifierOperation` `#grant-ability`,
         * task-169, schéma 1.73) : la carte dont le texte la porte et le rang du pas qui l'accorde
         * dans l'effet de cette carte. `null` partout ailleurs ; les deux vont ensemble.
         */
        public ?string $grantedCardId = null,
        public ?int $grantedIndex = null,
        /**
         * <a id="la-valeur-dun-autre-mot-clef"></a>
         * **479.3.b / 807.1.b.2 / 814.1.b.2 — un X qui n'est pas un nombre mais la valeur SOMMÉE d'un AUTRE
         * mot-clef de la cible** (`Pride of Nazumah`, task-214, schéma 1.97) : « *I have [Assault] equal to my
         * [Shield]* » accorde un texte que l'unité porte tant qu'il dure, donc le X se RELIT à chaque lecture
         * (`LayersResolver` `#un-x-lu-sur-un-autre`) — l'inverse du Double, arrêté à l'application (433.1.a).
         * `amount` vaut alors `0` ; `null` partout ailleurs, et la clef est ABSENTE du payload.
         */
        public MightKeyword|AdditionalCostKeyword|null $valueOf = null,
    ) {
        $this->assertCoherent();

        if ($amount < 0) {
            // 479.4.c — « *Players cannot increase a numeric attribute by a negative amount.* » Un
            // montant négatif rangé sous `increase` serait une baisse déguisée, donc appliquée dans
            // la mauvaise sous-couche de la 479.4.e. C'est du code moteur qui s'est trompé, jamais
            // un joueur qui a mal cliqué — d'où la `LogicException`, comme `EffectStep` `#coherence`.
            throw new \LogicException(sprintf(
                'Rule 479.4.c: an active effect carries a magnitude, never a sign, and %d is negative.',
                $amount,
            ));
        }
    }

    /**
     * <a id="coherence"></a>
     * **Les trois champs de couche ne peuvent pas se contredire**, et c'est vérifié à la
     * construction plutôt qu'à la lecture.
     *
     * Couche, opération et mot-clef disent la même chose sous trois formes : une opération
     * appartient à une couche (`ModifierOperation::layer()`), et un mot-clef accordé n'a de sens
     * que sous `grant_keyword`. Un effet incohérent est du **code moteur qui s'est trompé** — un
     * `grant_keyword` rangé en Arithmetic serait ignoré par les deux boucles du résolveur, sans
     * erreur et sans trace — d'où une `LogicException`, la distinction que ce dépôt tient partout.
     *
     * Elle vaut aussi à la **relecture** d'un snapshot : `fromArray()` passe par ce constructeur,
     * donc un payload dont le `keyword` et la `layer` divergeraient lève au lieu de se lire à
     * moitié.
     *
     * **Un quatrième contrôle depuis la task-28**, et c'est celui que le ⚖️ n°1 (option B) demandait
     * nommément : la **famille** du mot-clef accordé doit s'accorder avec son montant. Un
     * `MoveKeyword` porte une permission et jamais un X (810.2), donc un `amount` non nul y serait
     * une valeur qu'un lecteur pourrait sommer — la 807.2 appliquée à une règle qui dit l'inverse.
     * Le critère est le **type** et pas un prédicat, ce qui est toute la différence entre B et A.
     */
    private function assertCoherent(): void
    {
        if ($this->operation->layer() !== $this->layer) {
            throw new \LogicException(sprintf(
                'Rule 479: operation "%s" belongs to layer "%s", not to "%s".',
                $this->operation->value,
                $this->operation->layer()->value,
                $this->layer->value,
            ));
        }

        if (($this->operation === ModifierOperation::RestrictPermission)
            !== ($this->permission instanceof RestrictedPermission)
        ) {
            throw new \LogicException(sprintf(
                'Rule 144: operation "%s" and permission "%s" do not describe the same effect.',
                $this->operation->value,
                $this->permission instanceof RestrictedPermission ? $this->permission->value : 'none',
            ));
        }

        // 438.3.a — un Prevent Value à zéro « *is no longer being tracked* » : l'effet est retiré, jamais
        // stocké vide (`ModifierOperation` `#prevent`).
        if ($this->operation === ModifierOperation::Prevent && $this->amount < 1) {
            throw new \LogicException(sprintf('Rule 438.3.a: a tracked Prevent Value is positive, not %d.', $this->amount));
        }

        // 144 — une restriction n'a aucune grandeur, exactement comme un mot-clef redondant
        // (810.2) : `0` le dit, et toute autre valeur serait un X qu'un lecteur pourrait sommer.
        if ($this->permission instanceof RestrictedPermission && $this->amount !== 0) {
            throw new \LogicException(sprintf(
                'Rule 144: "%s" is a permission and carries no amount, but this effect holds %d.',
                $this->permission->value,
                $this->amount,
            ));
        }

        // 479.3.a (task-169) — une capacité accordée est ADRESSÉE, et seule cette opération l'est.
        if (($this->operation === ModifierOperation::GrantAbility)
            !== ($this->grantedCardId !== null && $this->grantedIndex !== null)
        ) {
            throw new \LogicException(sprintf(
                'Rule 479.3.a: operation "%s" and a granted ability address do not describe the same effect.',
                $this->operation->value,
            ));
        }

        // 479.3.b (task-214) — un X lu sur un autre mot-clef de la cible : un accord à X, d'une famille sommée, qui
        // ne se lit pas sur lui-même (le point fixe de la 478 ne s'y refermerait pas), et sans nombre posé.
        if ($this->valueOf !== null && ($this->operation !== ModifierOperation::GrantKeyword
            || !$this->keyword instanceof GrantableKeyword || !GrantableKeywords::carriesAValue($this->keyword)
            || $this->keyword === $this->valueOf || $this->amount !== 0)
        ) {
            throw new \LogicException('Rule 479.3.b: a keyword value read on another keyword is a valued grant of 0.');
        }

        if (($this->operation === ModifierOperation::GrantKeyword) !== ($this->keyword instanceof GrantableKeyword)) {
            throw new \LogicException(sprintf(
                'Rule 479.3: operation "%s" and keyword "%s" do not describe the same effect.',
                $this->operation->value,
                $this->keyword instanceof GrantableKeyword ? $this->keyword->value : 'none',
            ));
        }

        // 810.2 / 822.2 — un mot-clef d'une famille **redondante** n'a pas de X, donc aucune
        // grandeur à porter. `0` le dit ; n'importe quelle autre valeur serait un X qu'un lecteur
        // pourrait sommer, c'est-à-dire la 807.2 appliquée à une règle qui dit l'inverse. La
        // famille est le seul critère (`GrantableKeyword` `#pas-de-predicat`), et depuis la
        // task-91 la question est posée au registre plutôt qu'à un `instanceof MightKeyword` :
        // la 809.2 somme les Deflect Values comme la 807.2 somme les Assault
        // (`GrantableKeywords` `#un-x-ou-pas`).
        if ($this->keyword instanceof GrantableKeyword
            && !GrantableKeywords::carriesAValue($this->keyword)
            && $this->amount !== 0
        ) {
            throw new \LogicException(sprintf(
                'Rule %s: "%s" is a redundant keyword and carries no X, but this effect holds %d.',
                $this->keyword->rule(),
                $this->keyword->value,
                $this->amount,
            ));
        }
    }

    /**
     * Le montant tel qu'il s'ajoute à la Might — dérivé de l'opération, jamais stocké.
     *
     * Elle **lève** sur un effet de la couche Ability (`ModifierOperation` `#pas-que-l-arithmetique`),
     * et son seul appelant filtre déjà par la couche.
     */
    public function signedAmount(): int
    {
        return $this->operation->applyTo($this->amount);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'source' => $this->sourceInstanceId,
            'target' => $this->targetInstanceId,
            'layer' => $this->layer->value,
            'operation' => $this->operation->value,
            'amount' => $this->amount,
            'duration' => $this->duration->value,
            // 479.3 — `null` sur un effet d'Arithmetic, ce qui est ce que **tout** effet écrit
            // avant le schéma 1.18 était : voir `Boardgame::SCHEMA_VERSION`.
            'keyword' => $this->keyword?->value,
            // 144 — `null` partout sauf sur la troisième sorte, ce que **tout** effet écrit avant
            // le schéma 1.36 était : rien ne pouvait poser une restriction.
            'permission' => $this->permission?->value,
            // 479.3.a (schéma 1.73) — ABSENTES hors d'une capacité accordée (`#la-capacite-accordee`).
            ...($this->grantedCardId === null ? [] : [
                'grantedCardId' => $this->grantedCardId,
                'grantedIndex' => $this->grantedIndex,
            ]),
            // 479.3.b (schéma 1.97) — ABSENTE hors d'un X lu sur un autre mot-clef (`#la-valeur-dun-autre-mot-clef`).
            ...($this->valueOf === null ? [] : ['valueOf' => $this->valueOf->value]),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['source']) ? (string) $data['source'] : null,
            (string) ($data['target'] ?? ''),
            EffectLayer::from((string) ($data['layer'] ?? '')),
            ModifierOperation::from((string) ($data['operation'] ?? '')),
            (int) ($data['amount'] ?? 0),
            EffectDuration::from((string) ($data['duration'] ?? '')),
            // Un payload 1.17 n'a pas cette clef, et son absence se lit « cet effet est de
            // l'arithmétique » — la lecture EXACTE : le compilateur refusait la couche Ability
            // sous `modifier:layer:ability`, donc rien ne pouvait poser un mot-clef accordé.
            isset($data['keyword']) ? GrantableKeywords::from((string) $data['keyword']) : null,
            // Un payload 1.35 n'a pas cette clef, et son absence se lit « aucune unité n'est
            // interdite de Move » — la lecture EXACTE : le compilateur refusait
            // `modifier:operation:restrict_permission`, donc rien ne pouvait en poser une. La
            // relecture **LÈVE** sur une valeur inconnue, la stance de `GrantableKeywords::from()`.
            isset($data['permission']) ? RestrictedPermission::from((string) $data['permission']) : null,
            // Un payload 1.72 n'a pas ces clefs : aucune capacité n'était accordée, le compilateur
            // refusant `modifier:operation:grant_ability`. La lecture est EXACTE.
            isset($data['grantedCardId']) ? (string) $data['grantedCardId'] : null,
            isset($data['grantedIndex']) ? (int) $data['grantedIndex'] : null,
            // Un payload 1.96 n'a pas cette clef : aucun X n'était lu sur un autre mot-clef, la grammaire n'en
            // écrivant aucun (`grant did not match`). La lecture est EXACTE, et une valeur inconnue LÈVE.
            isset($data['valueOf']) ? self::valuedKeyword((string) $data['valueOf']) : null,
        );
    }

    /** 807.2 / 809.2 / 814.2 — une famille dont la règle SOMME les valeurs, ou une levée. */
    private static function valuedKeyword(string $written): MightKeyword|AdditionalCostKeyword
    {
        return MightKeyword::tryFrom($written) ?? AdditionalCostKeyword::from($written);
    }
}
