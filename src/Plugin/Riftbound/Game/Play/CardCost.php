<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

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
 */
final readonly class CardCost
{
    /**
     * @param int          $energy  356/163.1 — la part générique, sans domaine
     * @param int          $power   356/163.2 — combien de symboles de Power
     * @param list<string> $domains les domaines de la carte, dont le Power tire sa couleur
     */
    public function __construct(
        public int $energy,
        public int $power,
        public array $domains = [],
    ) {
        if ($energy < 0 || $power < 0) {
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

    public function isFree(): bool
    {
        return $this->energy === 0 && $this->power === 0;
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
}
