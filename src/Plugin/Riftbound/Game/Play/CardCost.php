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
 * ## Un Power, et les domaines qui peuvent le payer (135.2.e.6.c)
 *
 * ```
 * 135.2.e.6.   Power of a domain corresponding to a card's own Domain is not represented by a symbol
 *              […]. Its shorthand is [C].
 * 135.2.e.6.c. A [C] shorthand on a card with multiple Domains is processed as any power of that
 *              card's Domains.
 * ```
 *
 * Le corpus normalise le coût en `energy` (un nombre) + `power` (un nombre), et les **domaines**
 * sont ceux de la carte (`Card::getDomains()`). Le Power imprimé est donc un nombre de `[C]`, et
 * `$domains` dit **quels domaines paient chacun d'eux** : un seul pour une carte mono-domaine
 * (`power: 1`, `domains: [fury]` = 1 Power Fury), **l'un ou l'autre** pour une carte bi-domaine —
 * `Siphon Power` (Mind / Order, `[2][C]`) se paie avec 1 Power Mind **ou** 1 Power Order, et un
 * `Stormbringer` à deux `[C]` avec n'importe quel mélange des deux (task-163).
 *
 * <a id="lun-ou-lautre"></a>
 * ### `$anyOfDomains` — ce que la liste veut dire, et pourquoi elle ne le dit pas seule
 *
 * Une liste de deux domaines a **deux lectures** qui ne paient pas le même prix : « l'un ou
 * l'autre » (un `[C]` sur une carte bi-domaine) et « un de chaque » (deux coûts de couleurs
 * différentes additionnés). `$anyOfDomains` porte la première, et **seul `printed()` la pose** —
 * c'est le seul site où la 135.2.e.6.c s'applique. Toute addition qui mêlerait deux ensembles de
 * domaines différents (`#plus`) la perd, et le coût redevient **non représentable** : un Power
 * « un de chaque » reste la forme que ce moteur n'offre pas plutôt que de la payer au rabais.
 *
 * `isRepresentable()` répond donc `false` pour un Power à plusieurs domaines **sans** ce drapeau,
 * et pour un Power sans domaine du tout (135.2.e.6.b le lirait `[A]`, sans occupant) ; une carte
 * non représentable **n'est pas offerte** plutôt que jouée sur une supposition.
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
     * @param int          $energy       356/163.1 — la part générique, sans domaine
     * @param int          $power        356/163.2 — combien de symboles de Power `[C]`, payés dans
     *                                   les domaines de `$domains`
     * @param list<string> $domains      les domaines de la carte, dont le Power tire sa couleur
     * @param int          $anyPower     809.1.c.1 / 135.2.e.5 — combien de Power **de n'importe quel
     *                                   domaine**. Deux écritures y mènent et elles disent la même
     *                                   chose : le SURCOÛT qu'un `[Deflect]` ajoute à une cible
     *                                   (809.1.c.1), et le symbole `[A]` qu'une carte IMPRIME dans son
     *                                   coût d'activation (135.2.e.5.a, « *can be paid by Power of any
     *                                   Domain* », task-102). Un seul champ pour les deux, donc un seul
     *                                   chemin de paiement — deux auraient divergé sur la carte qui
     *                                   porterait les deux
     * @param bool         $anyOfDomains 135.2.e.6.c — chaque `[C]` se paie dans **l'un ou l'autre**
     *                                   des `$domains` (`#lun-ou-lautre`) ; sans lui, une liste de
     *                                   plusieurs domaines se lit « un de chaque » et n'est pas
     *                                   représentable
     */
    public function __construct(
        public int $energy,
        public int $power,
        public array $domains = [],
        public int $anyPower = 0,
        public bool $anyOfDomains = false,
        /**
         * <a id="un-ou-l-autre-en-moins"></a>
         * **356.4 — « *cost [1] or [A] less* »** (`Irelia, Graceful`, `Ezreal, Prodigy`, task-168) :
         * combien de remises « une Energy OU un Power » restent à placer. Le choix est celui du
         * joueur, et il le fait en PAYANT : {@see self::variants()} rend chaque répartition, le
         * `PaymentSolver` offre la réunion de leurs options, et le paiement retient la première que
         * le pool couvre ({@see self::settledBy()}). Une remise de Power tombe sur le `[C]` avant
         * le `[A]` : retirer la part colorée domine (un `[A]` se paie de toute rune).
         */
        public int $eitherDiscount = 0,
        /**
         * <a id="lune-ou-lautre-forme"></a>
         * **827.1.c.3 — « *Pay either cost* »** (`Legion Marauder`, « *[Empower] — [1] or [Body]* », task-196) :
         * les AUTRES formes du coût, celle-ci étant la première. Le choix est celui du joueur et il le
         * fait en PAYANT, exactement comme la remise « *[1] or [A]* » ci-dessus : {@see self::variants()}
         * rend chaque forme, le `PaymentSolver` offre la réunion de leurs options, et le paiement retient
         * la première forme que le pool couvre ({@see self::settledBy()}, l'ordre du texte). Vide pour
         * tout coût à une seule forme — la réponse ordinaire. **Un rechiffrage (`withAmounts()`) ne porte
         * que sur la première forme et laisse tomber les autres** : offrir moins que la règle est sûr, et
         * le compilateur refuse une remise imprimée sur un coût à formes (`activated_cost:cost_choice:discount`).
         *
         * @var list<self>
         */
        public array $alternatives = [],
    ) {
        if ($energy < 0 || $power < 0 || $anyPower < 0 || $eitherDiscount < 0) {
            // 356.6 — « Energy and Power costs can't be reduced below 0 ». Un coût négatif serait
            // une remise mal appliquée, pas une carte qui rapporte.
            throw new \InvalidArgumentException('Rule 356.6: a cost cannot be negative.');
        }
    }

    /**
     * Le coût lu sur une carte du corpus, `null` valant zéro.
     *
     * `null` et `0` disent la même chose côté règle — la carte ne demande rien de cette
     * ressource-là — et l'import écrit `null` quand rien n'est imprimé. **Le seul site qui pose
     * `$anyOfDomains`** : le Power imprimé d'une carte bi-domaine est un `[C]`, que la 135.2.e.6.c
     * lit « l'un ou l'autre » (`#lun-ou-lautre`).
     *
     * @param list<string> $domains
     */
    public static function printed(?int $energy, ?int $power, array $domains = []): self
    {
        return new self($energy ?? 0, $power ?? 0, $domains, 0, count($domains) > 1);
    }

    /**
     * <a id="plus"></a>
     * **356.2 — ce coût, PLUS un autre**, domaines fondus.
     *
     * L'unique addition de deux coûts du dossier, et elle est indépendante de l'ordre — ce que la
     * 356.2 autorise en toutes lettres (« *in any order* »). Les deux listes de domaines sont
     * **fondues** et jamais choisies. « L'un ou l'autre » (`#lun-ou-lautre`) **survit** quand toute
     * la part colorée tient dans un même ensemble de domaines — l'`[Accelerate]` d'un `Tibbers`,
     * que la 135.2.e.6.c cite en exemple — et **tombe** sinon : un coût additionnel d'un domaine
     * que la carte ne porte pas rend un Power « un de chaque », que {@see self::isRepresentable()}
     * refuse, donc `PaymentSolver::options()` rend la liste vide et la forme n'est pas offerte.
     * C'est offrir **moins** que la règle, ce qui est sûr.
     */
    public function plus(self $other): self
    {
        // `#lune-ou-lautre-forme` — (A ou B) + C = (A + C) ou (B + C) : la 356.2 additionne un coût à
        // CHAQUE forme, jamais à la seule première.
        if ($this->alternatives !== [] || $other->alternatives !== []) {
            return $this->distributedPlus($other);
        }

        // 163.2 / 820.1.c (task-206) — un côté qui ne porte AUCUN Power n'apporte pas ses domaines quand l'autre en
        // porte : « *[Repeat] [2][Chaos]* » accordé à un sort Mind sans Power se paie en Chaos, et fondre le Mind de
        // la carte en aurait fait un Power « un de chaque » que personne ne demande. Deux côtés sans Power fondent
        // leurs domaines comme avant — un `[Accelerate]` posé ensuite (805.1.a) les lit.
        $colored = array_values(array_unique([
            ...($this->power > 0 ? $this->domains : []),
            ...($other->power > 0 ? $other->domains : []),
        ]));
        $domains = $colored !== [] ? $colored : array_values(array_unique([...$this->domains, ...$other->domains]));

        return new self(
            $this->energy + $other->energy,
            $this->power + $other->power,
            $domains,
            $this->anyPower + $other->anyPower,
            $this->keepsAnyOf($domains) && $other->keepsAnyOf($domains),
            $this->eitherDiscount + $other->eitherDiscount,
        );
    }

    /**
     * `#lune-ou-lautre-forme` — l'addition distribuée sur les formes des deux coûts.
     */
    private function distributedPlus(self $other): self
    {
        $sums = [];

        foreach ($this->forms() as $mine) {
            foreach ($other->forms() as $theirs) {
                $sums[] = $mine->plus($theirs);
            }
        }

        return self::eitherOf($sums);
    }

    /**
     * `#lune-ou-lautre-forme` — un coût dont le joueur paie l'UNE des formes, dans l'ordre du texte
     * (827.1.c.3) ; une seule forme rend cette forme.
     *
     * @param list<self> $forms
     */
    public static function eitherOf(array $forms): self
    {
        $first = array_shift($forms) ?? throw new \LogicException('Rule 827.1.c.3: a cost has at least one form.');

        if ($forms === []) {
            return $first;
        }

        return new self(
            $first->energy,
            $first->power,
            $first->domains,
            $first->anyPower,
            $first->anyOfDomains,
            $first->eitherDiscount,
            $forms,
        );
    }

    /**
     * `#lune-ou-lautre-forme` — chaque forme de ce coût, sans les alternatives qu'elle porte ; `[$this]`
     * pour un coût à une seule forme.
     *
     * @return list<self>
     */
    public function forms(): array
    {
        if ($this->alternatives === []) {
            return [$this];
        }

        return [
            new self($this->energy, $this->power, $this->domains, $this->anyPower, $this->anyOfDomains, $this->eitherDiscount),
            ...$this->alternatives,
        ];
    }

    /** `#un-ou-l-autre-en-moins` / `#lune-ou-lautre-forme` — ce coût se paie-t-il de plus d'une façon ? */
    public function hasVariants(): bool
    {
        return $this->eitherDiscount > 0 || $this->alternatives !== [];
    }

    public function isFree(): bool
    {
        foreach ($this->variants() as $variant) {
            if ($variant->energy === 0 && $variant->power === 0 && $variant->anyPower === 0) {
                return true;
            }
        }

        return false;
    }

    /** `#un-ou-l-autre-en-moins` — ce coût, avec `$count` remises « [1] or [A] » de plus. */
    public function withEitherDiscount(int $count): self
    {
        return $count === 0
            ? $this
            : new self($this->energy, $this->power, $this->domains, $this->anyPower, $this->anyOfDomains, $this->eitherDiscount + $count);
    }

    /**
     * `#un-ou-l-autre-en-moins` — chaque répartition des remises « [1] or [A] » entre l'Energy et le
     * Power, l'Energy d'abord, sans doublon ; `[$this]` quand il n'y en a aucune.
     *
     * @return list<self>
     */
    public function variants(): array
    {
        // `#lune-ou-lautre-forme` — chaque forme, puis les répartitions de chacune.
        if ($this->alternatives !== []) {
            $variants = [];

            foreach ($this->forms() as $form) {
                foreach ($form->variants() as $variant) {
                    $variants[] = $variant;
                }
            }

            return $variants;
        }

        if ($this->eitherDiscount === 0) {
            return [$this];
        }

        $variants = [];

        for ($onEnergy = $this->eitherDiscount; $onEnergy >= 0; --$onEnergy) {
            $onPower = $this->eitherDiscount - $onEnergy;
            $power = max(0, $this->power - $onPower);
            $variant = new self(
                max(0, $this->energy - $onEnergy),
                $power,
                $this->domains,
                max(0, $this->anyPower - max(0, $onPower - $this->power)),
                $this->anyOfDomains,
            );
            $variants[$variant->energy . '/' . $variant->power . '/' . $variant->anyPower] = $variant;
        }

        return array_values($variants);
    }

    /**
     * `#un-ou-l-autre-en-moins` — le coût que CE pool paie : la première répartition qu'il couvre
     * (l'Energy d'abord), ou ce coût tel quel quand aucune ne l'est — la 358.2 refusera alors.
     *
     * @param array<string, int> $powerPool
     */
    public function settledBy(int $energy, array $powerPool): self
    {
        foreach ($this->variants() as $variant) {
            if ($variant->coveredBy($energy, $powerPool)) {
                return $variant;
            }
        }

        return $this;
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
        if ($amount === 0) {
            return $this;
        }

        // `#lune-ou-lautre-forme` — le surcoût s'ajoute à CHAQUE forme (356.2.a.2).
        if ($this->alternatives !== []) {
            return self::eitherOf(array_map(static fn (self $form): self => $form->withAnyPower($amount), $this->forms()));
        }

        return $this->withAmounts($this->energy, $this->power, $this->anyPower + $amount);
    }

    /**
     * Ce coût, avec d'autres montants et les **mêmes** domaines — lus de la même façon
     * (`#lun-ou-lautre`). Le seul chemin pour rechiffrer un coût sans perdre ce que ses domaines
     * veulent dire : une remise (356.4), une dispense (356.1.b) ou un `[Accelerate]` (805.1.a)
     * changent un nombre, jamais une couleur.
     */
    public function withAmounts(int $energy, int $power, int $anyPower): self
    {
        return new self($energy, $power, $this->domains, $anyPower, $this->anyOfDomains, $this->eitherDiscount);
    }

    /**
     * Le domaine dans lequel le Power doit être payé, ou `null` quand il n'y a pas de Power — la
     * lecture d'un coût à **un seul** domaine.
     *
     * @throws \LogicException si le Power a plus d'un domaine possible — l'appelant qui peut en
     *                         rencontrer un lit {@see self::powerDomains()}
     */
    public function powerDomain(): ?string
    {
        $domains = $this->powerDomains();

        if (count($domains) > 1) {
            throw new \LogicException('This Power cost may be paid in more than one Domain (135.2.e.6.c).');
        }

        return $domains[0] ?? null;
    }

    /**
     * **135.2.e.6.c — les domaines dont chaque `[C]` peut être payé**, triés ; vide quand il n'y a
     * pas de Power.
     *
     * @return list<string>
     *
     * @throws \LogicException si le coût n'est pas représentable — l'appelant doit l'avoir demandé
     */
    public function powerDomains(): array
    {
        if ($this->power === 0) {
            return [];
        }

        if (!$this->isRepresentable()) {
            throw new \LogicException(
                'This Power cost names more than one Domain, one of each, and this engine does not pay that form.',
            );
        }

        $domains = $this->domains;
        sort($domains);

        return $domains;
    }

    /** Voir `#domaine` — un Power « un de chaque », ou sans domaine, n'est pas représentable. */
    public function isRepresentable(): bool
    {
        return $this->power === 0
            || count($this->domains) === 1
            || ($this->anyOfDomains && count($this->domains) > 1);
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
     * **L'ordre du calcul est celui du paiement** (`RunePoolPayment` `#apres-le-domaine`) : la part
     * qui nomme des domaines se sert d'abord — dans l'un OU l'autre de ses domaines pour un `[C]`
     * bi-domaine (135.2.e.6.c), la somme de leurs colonnes —, le reste du pool répond du `anyPower`.
     *
     * @param array<string, int> $powerPool le Power flottant, par domaine
     */
    public function coveredBy(int $energy, array $powerPool): bool
    {
        // `#un-ou-l-autre-en-moins` / `#lune-ou-lautre-forme` — couvert si UNE répartition l'est.
        if ($this->hasVariants()) {
            return $this->settledBy($energy, $powerPool) !== $this;
        }

        if (!$this->isRepresentable() || $energy < $this->energy) {
            return false;
        }

        $colored = 0;
        foreach ($this->powerDomains() as $domain) {
            $colored += $powerPool[$domain] ?? 0;
        }

        // 163.2.b — **le Power UNIVERSEL sert la couleur demandée** : « *may be spent as Power of
        // any Domain* ». Il est compté en RENFORT des domaines et jamais à leur place, ce qui est
        // l'ordre que `Player` `#luniversel-en-dernier` applique en dépensant — la lecture et le
        // geste ne peuvent donc pas diverger.
        if ($this->power > 0 && $colored + ($powerPool[AddAbility::UNIVERSAL_POWER] ?? 0) < $this->power) {
            return false;
        }

        // 809.1.c.1 — ce qui reste au pool une fois la couleur servie, sans regarder laquelle.
        // `array_sum()` porte déjà l'universel : c'est une colonne du pool comme une autre, et la
        // 163.2.b en fait la plus fongible de toutes.
        return array_sum($powerPool) - $this->power >= $this->anyPower;
    }

    /**
     * `#plus` — ce côté d'une addition laisse-t-il « l'un ou l'autre » intact sur `$merged` ? Oui
     * s'il ne demande aucun Power (ses domaines ne colorent rien), ou si sa part colorée se lit
     * déjà dans exactement ces domaines-là : « l'un ou l'autre » posé, ou un domaine unique égal à
     * l'ensemble fondu.
     *
     * @param list<string> $merged
     */
    private function keepsAnyOf(array $merged): bool
    {
        if ($this->power === 0) {
            return true;
        }

        $own = $this->domains;
        sort($own);
        sort($merged);

        return $own === $merged && ($this->anyOfDomains || count($own) === 1);
    }
}
