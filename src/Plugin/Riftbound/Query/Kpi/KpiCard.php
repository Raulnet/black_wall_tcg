<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

/**
 * Un KPI tel que la page le dessine (`getdesign.md` §12.7, « Anatomie d'une carte KPI »).
 *
 * L'ordre des champs est celui de la carte : numéro, nom de méthode, titre français, la
 * question, la valeur, la sparkline, le pied.
 *
 * **`$method` est l'identifiant, pas `$title`.** §12.7 le pose : le nom de méthode est ce
 * qui ne bouge pas entre le code, `KPI_INDEX.md` et l'écran, alors qu'un titre français est
 * une commodité de lecture. C'est donc lui qu'on affiche en mono, et lui qui sert d'ancre.
 *
 * **`$question` est reprise mot pour mot de `KPI_INDEX.md`** et ne doit jamais être
 * reformulée ici : la reformuler la ferait diverger de la définition, et l'écran finirait
 * par répondre à une autre question que celle que le calcul a mesurée.
 *
 * **`$value` peut être `null`, et c'est un état affichable**, pas un trou à masquer : un KPI
 * dont le paramètre d'entrée est vide (aucune combo déclarée) n'a pas de valeur, et le dire
 * vaut mieux que d'afficher zéro — qui serait un résultat, pas une absence.
 */
final readonly class KpiCard
{
    /**
     * @param int|null                    $number   `null` pour la borne d'usage, hors numérotation
     * @param list<string>                $params   paramètres d'appelant dont ce KPI dépend
     * @param list<string>                $rules    numéros de règle, tels que le modèle les cite
     */
    public function __construct(
        public ?int $number,
        public string $method,
        public string $title,
        public string $question,
        public ?string $value,
        public ?string $unit,
        public ?string $note,
        public ?KpiSparkline $sparkline = null,
        public array $params = [],
        public array $rules = [],
        public string $document = '',
        public bool $meta = false,
        public bool $notInjected = false,
    ) {
    }

    /**
     * L'ancre de la carte, pour que le rail et un lien extérieur désignent le même endroit.
     *
     * Bâtie sur la méthode et non sur le numéro : `#kpi-playability` reste lisible et
     * survivrait à une renumérotation, que `#kpi-10` ne ferait pas.
     */
    public function anchor(): string
    {
        return 'kpi-'.$this->method;
    }
}
