<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

/**
 * Une famille de KPI — c'est-à-dire **une population tirée**, pas un thème.
 *
 * `KPI_INDEX.md` : « le découpage suit la population tirée, pas le thème : c'est cette
 * frontière-là qui rend visible une couture entre deux KPI qui échantillonnent la même
 * chose. » D'où `$population`, qui est un champ obligatoire et non un sous-titre décoratif :
 * §12.7 impose qu'elle s'affiche sous le nom de la famille, dans le rail comme dans le
 * titre de section. Regrouper par « consistance / vitesse / pression » serait plus vendeur
 * et effacerait exactement ce que le découpage sert à voir.
 */
final readonly class KpiFamily
{
    /**
     * @param list<KpiCard> $cards
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $population,
        public string $document,
        public array $cards,
    ) {
    }

    public function anchor(): string
    {
        return 'famille-'.$this->key;
    }

    /**
     * Le compte affiché dans le rail.
     *
     * La borne d'usage n'est pas numérotée et n'a pas de carte : elle affiche « — » plutôt
     * que « 1 », parce qu'elle n'est pas un vingt-huitième KPI mais un autre axe.
     */
    public function count(): string
    {
        return $this->cards === [] ? '—' : (string) count($this->cards);
    }
}
