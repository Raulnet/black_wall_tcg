<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Information;

/**
 * **Les trois niveaux, comme préréglages de cases** — recopiés de la table de la guideline §2.2
 * (`docs/guideline-ia-coach.md#22-les-cases`). Un niveau n'est rien d'autre qu'une liste de
 * {@see InformationBox} : la case est le vocabulaire, le niveau en est un raccourci.
 *
 * | Niveau | Cases | Usage |
 * |---|---|---|
 * | 1 | sa decklist, sa main, l'information publique | un débutant |
 * | 2 | niveau 1, plus la decklist adverse, le comptage des cartes vues, les probabilités de pioche | l'IA normale |
 * | 3 | l'état complet | analyse seulement ; jamais cochable en partie |
 *
 * Le niveau 3 est **cumulatif** comme les deux autres : l'état complet contient tout ce que les niveaux 1 et
 * 2 lisent, et le préréglage le dit en cochant aussi leurs cases. Que `full_state` ne se coche jamais en
 * partie n'est pas tenu ici mais par l'ensemble validé (task 1.5) ; quel niveau un siège reçoit n'est câblé
 * nulle part (point d'extension, ⚖️ n°4 de la task A, câblé par D).
 */
enum InformationLevel: int
{
    case One = 1;

    case Two = 2;

    case Three = 3;

    /**
     * @return list<InformationBox>
     */
    public function boxes(): array
    {
        $one = [InformationBox::OwnDecklist, InformationBox::OwnHand, InformationBox::PublicInformation];
        $two = [
            ...$one,
            InformationBox::OpponentDecklist,
            InformationBox::SeenCardsCount,
            InformationBox::DrawProbabilities,
        ];

        return match ($this) {
            self::One => $one,
            self::Two => $two,
            self::Three => [...$two, InformationBox::FullState],
        };
    }
}
