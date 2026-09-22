<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Action\AddAbility;

/**
 * Le Total Cost d'une carte (règle 356) — **l'Energy et le Power, et rien d'autre**.
 *
 * ```
 * 356.7.   Costs may be Energy costs, Power costs, or non-standard costs.
 * 357.1.   In total, pay the combined Energy cost (if any) and Power cost (if any).
 * ```
 *
 * <a id="source"></a>
 * ## D'où vient ce coût, et pourquoi pas du CardAst
 *
 * **De l'entité `CardRiftbound`**, c'est-à-dire du corpus normalisé, et c'est une décision à
 * justifier parce que la task-04 vient de trancher l'inverse pour les *effets* : le CardAst y est
 * la source unique. Les deux ne se contredisent pas, ils répondent à deux questions :
 *
 * | Question | Source | Pourquoi |
 * |---|---|---|
 * | que **fait** cette carte | le CardAst | son texte est compilé une fois, hors ligne — c'est la thèse du projet |
 * | que **coûte** cette carte | `CardRiftbound::$energy` / `$power` | le coût n'est **pas** dans le texte : c'est une donnée imprimée du corpus, que l'import écrit en colonnes |
 *
 * Le CardAst est un artefact du *texte de règles* (`computedFromRulesTextHash`), et le coût de base
 * n'y figure pas du tout — l'artefact d'un `Shipyard Skulker` est vide, coût 3 Energy compris. Le
 * lire là serait donc l'y ajouter, c'est-à-dire créer la seconde source de vérité qu'on cherche à
 * éviter. Ce que le CardAst porte et que ce coût ignore, ce sont les **modificateurs** de la 356 —
 * coûts additionnels (356.2), remises (356.4) —, qui sont bien du texte et qui arriveront par lui.
 *
 * <a id="domaine"></a>
 * ## Un Power, et le domaine que le corpus ne désambiguïse pas
 *
 * Le corpus normalise le coût en `energy` (un nombre) + `power` (un nombre), et les **domaines**
 * sont ceux de la carte (`Card::getDomains()`). Pour une carte mono-domaine c'est sans ambiguïté :
 * `power: 1`, `domains: [fury]` veut dire 1 Power Fury. Pour les **41 cartes bi-domaine à Power
 * non nul** du corpus, la donnée normalisée ne dit pas si le coût veut « 1 Power de l'un **ou**
 * l'autre » ou « un de chaque » — deux lectures qui ne paient pas le même prix.
 *
 * `isRepresentable()` répond donc `false` pour celles-là, et une carte non représentable **n'est
 * pas offerte** plutôt que jouée sur une supposition. Écarter est permis, écarter en silence ne
 * l'est pas : c'est nommé dans `.agent/roadmap.md`, et ce qui le débloque est une lecture du coût
 * imprimé (`publicCode`/l'image), pas un choix ici.
 *
 * <a id="any-power"></a>
 * ## Un TROISIÈME composant depuis la task-42 (tranche 2) — le Power SANS domaine
 *
 * ```
 * 809.1.c.   "Spells and abilities an opponent controls that target [me] cost an amount of Power
 *            equal to [Deflect Value] more to play as an additional cost for each time they
 *            choose [me]."
 * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
 * ```
 *
 * `$power` est un nombre de symboles **d'une couleur** — celle que `powerDomain()` lit sur la carte.
 * Le surcoût de la 809 n'en a aucune, et c'est la **première** fois que ce moteur doit dire « un
 * Power, quel qu'il soit ». Les deux ne peuvent pas partager le champ : ajouter le surcoût à
 * `$power` demanderait un Power du domaine de la CARTE, c'est-à-dire **plus** que ce que la règle
 * demande — et sur un sort bi-domaine à Power imprimé nul, ça ferait basculer
 * `isRepresentable()` à `false` et rendrait la carte injouable alors que rien ne l'interdit.
 *
 * **C'est un coût, jamais une source.** Le Power **Universal** de la 163.2.b est la question
 * symétrique — une RESSOURCE qui paie n'importe quelle couleur — et il a un producteur depuis la
 * task-112 : il vit dans le pool sous {@see AddAbility::UNIVERSAL_POWER}, donc il arrive **par
 * `$powerPool`** et jamais par ce champ-ci. Les deux `[A]` ne se rencontrent qu'ici, dans
 * {@see self::coveredBy()} : le symbole imprimé demande, la ressource répond.
 *
 * **Il ne pèse pas sur `isRepresentable()`**, et c'est ce qui le distingue de `$power` : un Power
 * sans domaine n'a rien à désambiguïser, donc il est lisible même sur une carte bi-domaine.
 */
final readonly class CardCost
{
    /**
     * @param int          $energy   356/163.1 — la part générique, sans domaine
     * @param int          $power    356/163.2 — combien de symboles de Power, du domaine de la carte
     * @param list<string> $domains  les domaines de la carte, dont le Power tire sa couleur
     * @param int          $anyPower 809.1.c.1 / 135.2.e.5 — combien de Power **de n'importe quel
     *                               domaine**. Deux écritures y mènent et elles disent la même
     *                               chose : le SURCOÛT qu'un `[Deflect]` ajoute à une cible
     *                               (809.1.c.1), et le symbole `[A]` qu'une carte IMPRIME dans son
     *                               coût d'activation (135.2.e.5.a, « *can be paid by Power of any
     *                               Domain* », task-102). Un seul champ pour les deux, donc un seul
     *                               chemin de paiement — deux auraient divergé sur la carte qui
     *                               porterait les deux
     */
    public function __construct(
        public int $energy,
        public int $power,
        public array $domains = [],
        public int $anyPower = 0,
    ) {
        if ($energy < 0 || $power < 0 || $anyPower < 0) {
            // 356.6 — « Energy and Power costs can't be reduced below 0 ». Un coût négatif serait
            // une remise mal appliquée, pas une carte qui rapporte.
            throw new \InvalidArgumentException('Rule 356.6: a cost cannot be negative.');
        }
    }

    /**
     * Le coût lu sur une carte du corpus, `null` valant zéro.
     *
     * `null` et `0` disent la même chose côté règle — la carte ne demande rien de cette
     * ressource-là — et l'import écrit `null` quand rien n'est imprimé.
     *
     * @param list<string> $domains
     */
    public static function printed(?int $energy, ?int $power, array $domains = []): self
    {
        return new self($energy ?? 0, $power ?? 0, $domains);
    }

    /**
     * <a id="plus"></a>
     * **356.2 — ce coût, PLUS un autre**, domaines fondus.
     *
     * L'unique addition de deux coûts du dossier, et elle est indépendante de l'ordre — ce que la
     * 356.2 autorise en toutes lettres (« *in any order* »). Les deux listes de domaines sont
     * **fondues** et jamais choisies : un coût additionnel d'un domaine que la carte ne porte pas
     * rend un coût à **deux** domaines, que {@see self::isRepresentable()} refuse déjà — « l'un OU
     * l'autre » n'est pas exprimable, donc `PaymentSolver::options()` rend la liste vide et la
     * forme n'est pas offerte. C'est offrir **moins** que la règle, ce qui est sûr.
     */
    public function plus(self $other): self
    {
        return new self(
            $this->energy + $other->energy,
            $this->power + $other->power,
            array_values(array_unique([...$this->domains, ...$other->domains])),
            $this->anyPower + $other->anyPower,
        );
    }

    public function isFree(): bool
    {
        return $this->energy === 0 && $this->power === 0 && $this->anyPower === 0;
    }

    /**
     * **809.1.c / 356.2.a.2** — ce coût, plus `$amount` Power de n'importe quel domaine.
     *
     * La 356.2 applique les coûts additionnels « *in any order* », donc cette addition commute avec
     * celle d'`AdditionalCost::totalOn()` et l'ordre des deux appels n'a aucune conséquence. Le
     * domaine ne bouge pas : le surcoût n'en nomme aucun (`#any-power`).
     */
    public function withAnyPower(int $amount): self
    {
        return $amount === 0
            ? $this
            : new self($this->energy, $this->power, $this->domains, $this->anyPower + $amount);
    }

    /**
     * Le domaine dans lequel le Power doit être payé, ou `null` quand il n'y a pas de Power.
     *
     * @throws \LogicException si le coût n'est pas représentable — l'appelant doit l'avoir demandé
     */
    public function powerDomain(): ?string
    {
        if ($this->power === 0) {
            return null;
        }

        if (!$this->isRepresentable()) {
            throw new \LogicException(
                'This Power cost names more than one Domain, and the normalized corpus does not say how it splits.',
            );
        }

        return $this->domains[0];
    }

    /** Voir `#domaine` — un Power à plus d'un domaine n'est pas lisible depuis le corpus normalisé. */
    public function isRepresentable(): bool
    {
        return $this->power === 0 || count($this->domains) === 1;
    }

    /**
     * **444.1 / 358.2 — ce Rune Pool suffit-il à payer ce coût ?**
     *
     * <a id="un-seul-lecteur"></a>
     * ## Une seule arithmétique pour deux questions qui doivent s'accorder
     *
     * `PlayCard::assertCovers()` la pose avant de payer (358.2) et l'offre la pose pour décider si
     * le pas va jusqu'au bout (`RiftboundPlayableCards::poolCoversPending()`). Les deux vivaient
     * séparément tant que le coût n'avait que deux composants ; le troisième (`#any-power`) les
     * aurait fait diverger sur exactement le cas où la question se pose — un refus au milieu d'une
     * pose que l'offre venait d'autoriser.
     *
     * **L'ordre du calcul est celui du paiement** (`PlayCard::payAnyPower()` `#apres-le-domaine`) :
     * la part qui nomme un domaine se sert d'abord, le reste du pool répond du `anyPower`.
     *
     * @param array<string, int> $powerPool le Power flottant, par domaine
     */
    public function coveredBy(int $energy, array $powerPool): bool
    {
        if (!$this->isRepresentable() || $energy < $this->energy) {
            return false;
        }

        $domain = $this->powerDomain();

        // 163.2.b — **le Power UNIVERSEL sert la couleur demandée** : « *may be spent as Power of
        // any Domain* ». Il est compté en RENFORT du domaine et jamais à sa place, ce qui est
        // l'ordre que `Player` `#luniversel-en-dernier` applique en dépensant — la lecture et le
        // geste ne peuvent donc pas diverger.
        if ($domain !== null
            && ($powerPool[$domain] ?? 0) + ($powerPool[AddAbility::UNIVERSAL_POWER] ?? 0) < $this->power
        ) {
            return false;
        }

        // 809.1.c.1 — ce qui reste au pool une fois la couleur servie, sans regarder laquelle.
        // `array_sum()` porte déjà l'universel : c'est une colonne du pool comme une autre, et la
        // 163.2.b en fait la plus fongible de toutes.
        return array_sum($powerPool) - ($domain === null ? 0 : $this->power) >= $this->anyPower;
    }
}
