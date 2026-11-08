<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Une étape d'un Play** — `$defs.Step` de `Play.schema.json` (task 1.8) : son identifiant, ce qui doit être vrai
 * pour la jouer (toutes ses préconditions), ce qu'elle réserve (un vecteur, ⚖️ E2-5) et les cartes qui la servent.
 * L'unicité de l'`id` dans le Play est tenue par {@see Play}, qui seul tient la liste.
 */
final readonly class PlayStep
{
    /**
     * @param list<Precondition> $preconditions vide : l'étape n'en a aucune
     */
    public function __construct(
        public string $id,
        public array $preconditions,
        public Reservation $reservation,
        public CardFilter $cards,
        string $path = 'steps[*]',
    ) {
        PlayGuard::slug($id, $path . '.id');
        PlayGuard::list($preconditions, $path . '.preconditions');
    }
}
