<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

/**
 * **Le niveau 1 de la Connaissance : ce que la règle rend public, rien d'autre** — guideline §2.2
 * (`docs/guideline-ia-coach.md#22-les-cases`), la case `public_information`. La liste et ses règles sont celles
 * que `InformationBox.php#publics` a vérifiées au règlement ; ce fichier les recopie, il ne les re-vérifie pas.
 *
 * Quatre faits sont communs aux deux sièges et vivent ici : les **Battlefields** (107.2.c), dont la position est
 * l'index que les {@see SeatPublicFacts} citent, le contenu de la **Chain** (108.1.b), le **tour**
 * ({@see PublicTurn} : 302, 304, 314) et le **tenant** de chaque Battlefield (190.2.b, `#tenant`). Le reste est par
 * siège.
 *
 * <a id="tenant"></a>
 * ## Le tenant d'un Battlefield est son contrôleur
 *
 * `battlefieldHolders` porte, par position, le siège qui **contrôle** le Battlefield, `null` si personne : 190.2.b le
 * dit « *Controlled by a specific player or Controlled by no one* », et c'est ce contrôle qui se **tient** — 471.2,
 * « *Hold: A player maintains Control of a Battlefield they did not yet Score this turn during their Beginning
 * Phase* », et 315.2.b.2, « *The Turn Player Holds all Battlefields they Control* ». Le tour, le tenant et les points
 * de {@see SeatPublicFacts} ne sont pas dans la liste de `InformationBox.php#publics` : leurs numéros ont été relus
 * au règlement par la task E2/1.6.1, et le masque les sert aux deux sièges.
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
     * @param array<int, ?int>            $battlefieldHolders 190.2.b, 471.2 — par position de Battlefield, le
     *                                                        siège qui le contrôle, `null` si personne (`#tenant`)
     */
    public function __construct(
        private array $seats,
        public array $battlefields,
        public array $chain,
        /** 302, 304, 314 — le numéro du tour, son Turn Player et sa phase. */
        public PublicTurn $turn,
        public array $battlefieldHolders,
    ) {
        if (array_keys($battlefieldHolders) !== array_keys($battlefields)) {
            throw new \InvalidArgumentException('190.2.b — one holder, or none, per battlefield in play.');
        }
        foreach ($battlefieldHolders as $position => $holder) {
            if (null !== $holder && !array_key_exists($holder, $seats)) {
                throw new \InvalidArgumentException(sprintf(
                    'Battlefield %d is held by seat %d, which has no public facts.',
                    $position,
                    $holder,
                ));
            }
        }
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
