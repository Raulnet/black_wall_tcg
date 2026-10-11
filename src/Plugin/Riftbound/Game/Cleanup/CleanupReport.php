<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

/**
 * Ce qu'un Cleanup a **constaté** — le rapport que la 322 lit pour savoir si elle doit recommencer.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi un rapport plutôt qu'un booléen
 *
 * Parce que la 322 et le journal posent deux questions différentes sur le même passage. La 322
 * demande « *repeating until a Cleanup occurs with no new change in the game's state* », donc un
 * booléen — `changedAnything()`. Le pas qui a provoqué le Cleanup, lui, doit pouvoir **narrer** ce
 * qui s'est produit : une unité qui meurt à la fin d'un pas est le genre de chose qu'un écran
 * anime et qu'un replay rejoue, et un booléen ne la nommerait pas.
 *
 * <a id="pas-un-evenement"></a>
 * **Ce n'est pas un `events[]`**, et la distinction est celle que `docs/getdesign.md` §12.12 pose :
 * ce rapport est la valeur de retour d'un appel, consommée par l'appelant du pas et rangée dans
 * son `detail`. Rien n'en est sérialisé à côté du snapshot — la suite des états reste le flux.
 */
final readonly class CleanupReport
{
    /**
     * @param int          $iterations    322 — combien de Cleanups il a fallu pour atteindre le
     *                                    point fixe. `1` est le cas ordinaire : un Cleanup qui ne
     *                                    constate rien
     * @param bool         $concluded     323.1/474 — la partie s'est terminée pendant ce Cleanup
     * @param list<string> $killed        323.4 — les `instanceId` partis au Trash de leur
     *                                    propriétaire (142.4, 429.2)
     * @param list<string> $deathTriggers 808.1.d.2 — les `instanceId` dont la mort a été annoncée
     *                                    **avant** le Kill (808.1.d.2)
     * @param list<string> $healed        3c/317.2.b — les `instanceId` dont les dégâts ont été
     *                                    effacés (419.1). Special Cleanup de fin de tour seulement
     * @param list<string> $recalled      323.6 — les `instanceId` rappelés ou retirés
     * @param list<int>    $poolsEmptied  3e/317.2.d — les sièges dont le Rune Pool a été vidé
     * @param list<string> $replaced      370.1.c — les `instanceId` dont la mort a été REMPLACÉE,
     *                                    donc qui ne sont ni annoncés ni tués. Une liste à part et
     *                                    non une absence : « cette unité avait des Lethal Damage et
     *                                    n'est pas morte » est un fait que seul ce champ dit, et la
     *                                    322 doit le compter comme un changement — le Replacement a
     *                                    bougé le plateau (un Recall, un Heal) sans qu'aucune des
     *                                    autres listes le porte
     * @param list<string> $contested     323.10 — les `cardId` des Battlefields dont le statut
     *                                    Contested a bougé, retiré (323.10) comme rappliqué
     *                                    (323.10.a). Les deux sens dans une seule liste, parce que
     *                                    la 322 ne pose qu'une question — l'état a-t-il changé —
     *                                    et qu'un rebond en est un autant qu'un retrait
     * @param bool         $promoted      323.13 — un Non-Combat Showdown est devenu un Combat Showdown
     *                                    (466.1, seconde voie). Un changement d'état que la 322 compte :
     *                                    c'est le tour de boucle suivant qui fait désigner les unités
     *                                    par la 323.2 (task-225, `Cleanup` `#la-promotion`)
     */
    public function __construct(
        public CleanupTrigger|SpecialCleanup $invokedBy,
        public int $iterations = 1,
        public bool $concluded = false,
        public array $killed = [],
        public array $deathTriggers = [],
        public array $healed = [],
        public array $recalled = [],
        public array $poolsEmptied = [],
        public array $contested = [],
        public array $replaced = [],
        public bool $promoted = false,
    ) {
    }

    /**
     * 322 — « *no new change in the game's state* ».
     *
     * `poolsEmptied` n'en fait **pas** partie, et c'est la seule ligne de cette classe qui demande
     * une explication : vider un Rune Pool est une étape **insérée** du Special Cleanup (3e), qui
     * ne tourne qu'une fois (324.2). La compter comme un changement ferait recommencer un Cleanup
     * à chaque fin de tour, pour rien.
     */
    public function changedAnything(): bool
    {
        return $this->concluded
            || $this->killed !== []
            || $this->deathTriggers !== []
            || $this->healed !== []
            || $this->recalled !== []
            || $this->contested !== []
            || $this->replaced !== []
            || $this->promoted;
    }

    /**
     * Le rapport tel qu'un pas le range dans son `detail` — **vide quand rien n'a été constaté**.
     *
     * Un Cleanup qui ne constate rien est un no-op imposé et invisible (task-05 §2) : il ne mérite
     * pas une ligne dans la narration d'un pas, et une clef `cleanup: {}` sur chaque pas de chaque
     * partie ferait exactement le bruit que §12.12 cherche à éviter.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if (!$this->changedAnything() && $this->poolsEmptied === []) {
            return [];
        }

        return array_filter([
            'invokedBy' => $this->invokedBy->value,
            'iterations' => $this->iterations > 1 ? $this->iterations : null,
            'concluded' => $this->concluded ?: null,
            'killed' => $this->killed ?: null,
            'deathTriggers' => $this->deathTriggers ?: null,
            'healed' => $this->healed ?: null,
            'recalled' => $this->recalled ?: null,
            'poolsEmptied' => $this->poolsEmptied ?: null,
            'contested' => $this->contested ?: null,
            'replaced' => $this->replaced ?: null,
            'promoted' => $this->promoted ?: null,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
