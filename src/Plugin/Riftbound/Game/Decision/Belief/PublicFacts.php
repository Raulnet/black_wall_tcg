<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

/**
 * **Le niveau 1 de la Connaissance : ce que la règle rend public, rien d'autre** — guideline §2.2
 * (`docs/guideline-ia-coach.md#22-les-cases`), la case `public_information`. La liste et ses règles sont celles
 * que `InformationBox.php#publics` a vérifiées au règlement ; ce fichier les recopie, il ne les re-vérifie pas.
 *
 * Deux faits sont communs aux deux sièges et vivent ici : les **Battlefields** (107.2.c), dont la position est
 * l'index que les {@see SeatPublicFacts} citent, et le contenu de la **Chain** (108.1.b). Le reste est par siège.
 *
 * <a id="prives"></a>
 * ## Ce qui n'y est pas
 *
 * La main, l'ordre du Main Deck et celui du Rune Deck (108.7.c, 108.4.e, 108.5.d) : privés, aucun champ ne les
 * porte. L'état d'un objet du Play Area (109 — épuisé, dégâts, Might courante) n'est pas porté non plus : ce sont
 * des identifiants, et un état d'objet demandera un type à lui le jour où une lecture le consommera.
 *
 * Un objet porté, jamais calculé : il est rempli par `BeliefService` (task 3.8) depuis l'historique public.
 */
final readonly class PublicFacts
{
    /**
     * @param array<int, SeatPublicFacts> $seats       par index de siège
     * @param list<string>                $battlefields 107.2.c — les Battlefields en jeu, l'index = leur position
     * @param list<string>                $chain        108.1.b — le contenu de la Chain, du bas vers le haut
     */
    public function __construct(
        private array $seats,
        public array $battlefields,
        public array $chain,
    ) {
        foreach ($seats as $index => $facts) {
            foreach ($facts->battlefieldIndexes() as $battlefield) {
                if (!array_key_exists($battlefield, $battlefields)) {
                    throw new \InvalidArgumentException(sprintf(
                        'Seat %d names battlefield %d, which is not in play.',
                        $index,
                        $battlefield,
                    ));
                }
            }
        }
    }

    /** Les faits publics d'un siège ; un siège inconnu est refusé, jamais rendu vide. */
    public function seat(int $index): SeatPublicFacts
    {
        return $this->seats[$index]
            ?? throw new \OutOfBoundsException(sprintf('No public facts for seat %d.', $index));
    }

    /** @return list<int> */
    public function seatIndexes(): array
    {
        return array_keys($this->seats);
    }
}
