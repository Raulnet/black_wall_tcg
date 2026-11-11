<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Ce qu'un Duel fait quand le temps d'une ronde est atteint — le règlement de **tournoi**
 * (`document/RiftboundTournamentRules_en_EN.md`, section 408 « End of Match Procedure »), pas le règlement de jeu.
 *
 * **C'est le seul endroit du dépôt où ces nombres s'écrivent** (guideline §6.3, RFT-IA-006 : « *ces valeurs sont des
 * paramètres du mode, lues et jamais codées* »). Une politique, un lecteur ou le moteur les lit d'ici, par
 * `ModeParameters` ; un `3` ou un `2` d'overtime écrit ailleurs est un défaut.
 *
 * - `standard_408_2` — 408.2 : le joueur dont c'est le tour le finit ; 408.2.a : puis **trois** tours supplémentaires ;
 *   408.2.b : à leur terme, une avance de **deux** points ou plus gagne, sinon la partie est **nulle** ; 408.2.d : entre
 *   deux parties, aucune nouvelle partie ne commence.
 * - `single_elimination_408_4` — 408.4 : la variante **optionnelle** (« *can be used* ») des rondes à élimination
 *   directe chronométrées ; 408.4.b-c : le tour en cours puis **trois** tours ; 408.4.c.1 : le plus de points gagne,
 *   **sans écart** requis ; 408.4.c.3 : à égalité, on joue jusqu'au point suivant (mort subite) ; 408.4.d : une nouvelle
 *   partie de match commencée au temps reçoit **cinq** tours supplémentaires.
 *
 * Le règlement de tournoi n'est pas indexé (`RULES_INDEX.md` est celui du règlement de jeu) : le test vérifie chaque
 * nombre par motif sur sa ligne. Le Bo3 (408.3) est hors v1 ; `additionalTurnsInNewGame()` n'a donc aucun lecteur
 * moteur, et il est écrit ici pour que le nombre de 408.4.d n'ait pas, lui non plus, de second endroit.
 */
enum OvertimeRule: string
{
    case Standard408_2 = 'standard_408_2';
    case SingleElimination408_4 = 'single_elimination_408_4';

    /** 408.2.a « three additional turns » ; 408.4.c « three additional turns ». */
    public function additionalTurns(): int
    {
        return match ($this) {
            self::Standard408_2, self::SingleElimination408_4 => 3,
        };
    }

    /** 408.2.b « a point lead of two or more » ; 408.4.c.1 « the most points » — aucun écart, d'où `null`. */
    public function winningLead(): ?int
    {
        return match ($this) {
            self::Standard408_2 => 2,
            self::SingleElimination408_4 => null,
        };
    }

    /** 408.2.b « the game is a draw » ; 408.4.c.3 : l'égalité ne finit pas, elle passe en mort subite. */
    public function drawWhenUndecided(): bool
    {
        return match ($this) {
            self::Standard408_2 => true,
            self::SingleElimination408_4 => false,
        };
    }

    /** 408.4.c.3 « players continue to play until the next point is scored ». */
    public function suddenDeathWhenTied(): bool
    {
        return match ($this) {
            self::Standard408_2 => false,
            self::SingleElimination408_4 => true,
        };
    }

    /** 408.2.d « no new game is started » (`null`) ; 408.4.d « five additional turns » — match en Bo3, hors v1. */
    public function additionalTurnsInNewGame(): ?int
    {
        return match ($this) {
            self::Standard408_2 => null,
            self::SingleElimination408_4 => 5,
        };
    }

    /**
     * Le fait de fin d'une partie que l'overtime termine **au terme des tours supplémentaires** (task 3.3) : 408.2.b
     * (une avance de deux points, sinon la nulle) ; 408.4.c.1 (le plus de points). Le nom porte la règle qui a tranché,
     * pour que l'état, le journal et l'écran disent pourquoi la partie s'est arrêtée.
     */
    public function ending(): string
    {
        return match ($this) {
            self::Standard408_2 => 'overtime_408_2_b',
            self::SingleElimination408_4 => 'overtime_408_4_c_1',
        };
    }

    /** 408.4.c.3 — le fait de fin d'une partie que le point suivant a tranchée en mort subite ; `null` sous 408.2. */
    public function suddenDeathEnding(): ?string
    {
        return match ($this) {
            self::Standard408_2 => null,
            self::SingleElimination408_4 => 'sudden_death_408_4_c_3',
        };
    }

    /**
     * Les numéros du règlement de tournoi qui donnent ces nombres.
     *
     * @return list<string>
     */
    public function rules(): array
    {
        return match ($this) {
            self::Standard408_2 => ['408.2', '408.2.a', '408.2.b', '408.2.d'],
            self::SingleElimination408_4 => ['408.4', '408.4.c', '408.4.c.1', '408.4.c.3', '408.4.d'],
        };
    }
}
