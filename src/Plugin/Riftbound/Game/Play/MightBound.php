<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * <a id="pourquoi"></a>
 * **La Might qu'une clause exige d'un objet** (355.9.b) — le NEUVIÈME champ de
 * {@see TargetRequirement}, et le premier dont la valeur de comparaison puisse être elle-même une
 * lecture du plateau.
 *
 * ```
 * 355.9.b.  … A unit is a valid target for a spell that refers to a "unit at a battlefield," "enemy
 *           unit," "unit you control," or "unit with Might 4 or greater" only if it meets the
 *           appropriate criteria.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities…
 *           This can usually be recognized by the presence of words like "here," "my," or "its."
 * 710.      Units on the board are evaluated according to their CURRENT Might.
 * 758.1.    If a Game Object becomes untargetable … after becoming its target and before it
 *           resolves, the spell or ability will mistarget on resolution.
 * ```
 *
 * <a id="le-jumeau-de-costbound"></a>
 * ## C'est {@see TargetCostBound} avec une différence, et elle décide de tout
 *
 * Les deux plafonnent un nombre lu sur la candidate. Celui-là lit un **coût imprimé** — du corpus,
 * donc lisible sur une carte au Trash et **immuable** —, celui-ci lit une **Might courante**, que la
 * 710 fait dépendre de toutes les couches de la 478 et qui bouge entre le choix (355.15) et la
 * résolution. C'est pourquoi cette borne est la seule de la classe à être **relue à la résolution**
 * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#la-borne-est-relue`), et la première à
 * donner un occupant à la 758.1 — que `RiftboundTargetView` `#untargetable` déclarait vide.
 *
 * <a id="trois-bornes"></a>
 * ## La borne a TROIS formes, et deux d'entre elles sont des lectures
 *
 * | Forme | Ce que la carte écrit | Ce que la borne vaut |
 * |---|---|---|
 * | `$constant` | « *a unit with 3 [M] or less* » | le nombre imprimé |
 * | `$ofSource` | « *a unit with less Might than me* » (359.3.f.1) | la Might COURANTE de la source de la capacité |
 * | `$ofStep` | « *…with less Might than it* » (359.3.e.14) | la Might courante de l'objet désigné à un rang ANTÉRIEUR |
 * | `$ofNotedStep` | « *a unit with less Might than that unit HAD* » (711) | la Might NOTÉE de cet objet avant son départ (`#la-might-notee`) |
 *
 * <a id="la-might-notee"></a>
 * **La quatrième forme (task-218, `Transpositionist`)** : la candidate est une carte en ZONE — sa Might imprimée (711)
 * — et le référent a quitté le Board au rang qui l'a désigné. Sa Might courante n'existe plus ; ce que la carte écrit
 * (« *had* ») est celle qu'il avait, NOTÉE sur l'item avant le départ (`ChainItem` `#la-might-notee`, la note de
 * `Death from Below`).
 *
 * **Exactement une des quatre est posée**, ce que le constructeur vérifie : deux bornes sur une même
 * comparaison décriraient un « et » que le corpus n'écrit nulle part, et zéro ne décrirait rien.
 *
 * <a id="un-referent-absent"></a>
 * **Un référent introuvable n'admet AUCUNE candidate**, et c'est un aveu et non un repli : la
 * 359.3.f.2.a dit qu'un référent qui ne trouve rien « *will return "null" and all instructions
 * related to it will be ignored* ». Une source morte ou un rang non encore désigné rendent donc la
 * clause insatisfaisable, ce qui applique MOINS que la carte — la stance de
 * `RiftboundTargetView` `#source-introuvable`.
 */
final readonly class MightBound
{
    public function __construct(
        public MightComparison $operator,
        /** Le nombre IMPRIMÉ, quand la carte en écrit un (355.9.b). */
        public ?int $constant = null,
        /** 359.3.f.1 — « *than me* » : la Might courante de la source de la capacité. */
        public bool $ofSource = false,
        /** 359.3.e.14 — « *than it* » : la Might courante de l'objet désigné à ce rang. */
        public ?int $ofStep = null,
        /**
         * <a id="une-marge"></a>
         * « *Might up to 1 MORE than the killed unit* » (`Baited Hook`, task-158) : la marge ajoutée
         * à la Might du référent. `0` partout ailleurs ; jamais posée sur une constante, que la carte
         * écrit déjà en chiffres.
         */
        public int $offset = 0,
        /** 711 / 808.1.d.3 — « *than that unit had* » : la Might NOTÉE au départ de l'objet de ce rang. */
        public ?int $ofNotedStep = null,
    ) {
        $posed = ($constant !== null ? 1 : 0) + ($ofSource ? 1 : 0) + ($ofStep !== null ? 1 : 0)
            + ($ofNotedStep !== null ? 1 : 0);

        if ($posed !== 1) {
            throw new \LogicException(sprintf(
                'Rule 355.9.b: a Might bound names exactly one reference, and %d were given.',
                $posed,
            ));
        }
    }

    /** 708 — « *Mighty* » : la seule borne de ce dossier qu'aucune carte n'écrive en chiffres. */
    public static function mighty(): self
    {
        return new self(MightComparison::AtLeast, constant: 5);
    }

    /**
     * **Cette Might-là satisfait-elle la clause ?** — `false` quand le référent est introuvable
     * (`#un-referent-absent`).
     *
     * @param int|null $might  la Might COURANTE de la candidate (710), `null` si ce n'est pas une
     *                         Unit — auquel cas la clause ne peut pas être satisfaite : elle parle
     *                         d'une caractéristique que cet objet n'a pas
     * @param int|null $bounded la Might courante du référent, quand la borne en nomme un
     */
    public function admits(?int $might, ?int $bounded): bool
    {
        if ($might === null) {
            return false;
        }

        $bound = $this->constant ?? ($bounded === null ? null : $bounded + $this->offset);

        if ($bound === null) {
            // 359.3.f.2.a — le référent n'a rien rendu : la clause est ignorée plutôt que devinée.
            return false;
        }

        return $this->operator->satisfiedBy($might, $bound);
    }

    /** Ce que la borne demande, dans une forme qu'un journal et un écran peuvent lire. */
    public function describe(): string
    {
        $bound = match (true) {
            $this->constant !== null => (string) $this->constant,
            $this->ofSource => 'source',
            $this->ofNotedStep !== null => 'noted:' . $this->ofNotedStep,
            default => 'step:' . $this->ofStep,
        } . ($this->offset === 0 ? '' : '+' . $this->offset);

        return $this->operator->value . ':' . $bound;
    }
}
