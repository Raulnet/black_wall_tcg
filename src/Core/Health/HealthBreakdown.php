<?php

declare(strict_types=1);

namespace App\Core\Health;

/**
 * Un tableau d'état de l'écran d'accueil — ce qu'un {@see HealthCheck} ne sait pas porter.
 *
 * `HealthCheck` répond « une chose, une valeur, une sévérité » : c'est la bonne forme pour
 * « 17 / 101 » ou « 1 180 / 1 180 ». Elle ne l'est pas pour une **répartition** — neuf motifs
 * de refus, leurs comptes et leurs têtes —, et l'y forcer aurait produit neuf lignes de santé
 * dont aucune ne serait un état : ce ne sont pas neuf choses qui se dégradent, c'est une seule
 * mesure vue par ses parts.
 *
 * D'où un second contrat (`PipelineBreakdownInterface`) à côté du premier plutôt qu'une
 * extension : un plugin qui n'a rien à répartir n'a rien à implémenter.
 *
 * **Tout y est une chaîne opaque**, la stance de `HealthCheck` : le titre, le résumé et les
 * lignes viennent du plugin, et le Core ne sait ni ce qu'est un motif de refus ni ce qu'est
 * une carte. `$summary` porte donc aussi bien le total que sa DATE — un chiffre sans sa date
 * laisserait croire qu'il vaut pour le code d'aujourd'hui, alors qu'il est lu dans un journal
 * qu'une commande a écrit.
 *
 * **`$command` est TOUJOURS présente, même quand le tableau est plein**, et c'est ce qui la
 * distingue de celle de `HealthCheck` (posée seulement quand il y a quelque chose à réparer,
 * §14.3) : ici la commande n'est pas un correctif, c'est la **source** du tableau — celle qui
 * l'a écrit, celle qui le réécrira, et celle qui en sort le détail carte par carte. §8.4
 * demande que chaque chiffre affiché mène à sa source ; quand la source n'est pas un écran,
 * c'est la commande exacte (§14.3).
 *
 * **`$anchor` est SERVIE et jamais composée par le gabarit**, la stance du `rank` de
 * `awaiting.detail` (`.agent/routing.md`) : un identifiant dérivé du titre changerait le jour
 * où le titre change, et une ligne de santé qui pointe vers ce bloc (task-50) tomberait alors
 * dans le vide sans qu'une ligne ne plante. C'est le plugin qui la pose, donc c'est lui qui
 * tient les deux bouts.
 */
final readonly class HealthBreakdown
{
    /**
     * @param list<HealthBreakdownRow> $rows vide quand la mesure n'a jamais été prise ici
     */
    public function __construct(
        public string $anchor,
        public string $title,
        public string $summary,
        public array $rows,
        public string $command,
    ) {
    }
}
