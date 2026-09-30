<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Ce que le moteur lit d'un ÉTAT** — le pendant d'{@see ActionFeature}, qui lit l'objet d'une action (task-176).
 *
 * <a id="pourquoi"></a>
 * ## Une lecture d'état, et pas un jugement
 *
 * Le ⚖️ n°2 de la task-176 (option A) note une réponse par **l'état qu'elle laisse** : le pas est joué sur une
 * COPIE de la partie ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundLookahead}), puis cet état est lu.
 * Chaque lecture ci-dessous est une **différence** — ce que le siège a, moins ce qu'a son adversaire — et chacune
 * cite la règle qui fait lire ce nombre au moteur. Aucune ne porte de seuil ; aucune polarité n'est choisie pour
 * son effet : « plus que l'adversaire » est la seule orientation, la même pour les quatre.
 *
 * Deux reprennent une lecture d'action, **agrégée** sur les unités du Board : `might` (142.4.b) et `on_board`
 * (106). Deux sont **neuves**, parce qu'une réponse qui fait piocher ou marquer n'aurait sinon rien à montrer :
 * `points` (194, le but du jeu) et `hand` (108.7). **Aucune n'a de poids `measured`** : le profil qui les lit est
 * `uniform`, tous les poids à 1 — l'absence de choix, jamais un réglage.
 *
 * <a id="ce-quelle-ne-lit-pas"></a>
 * **Ce qu'elle ne lit pas, et qui se voit dans la mesure** : l'état d'épuisement (414.1) — sa polarité serait un
 * choix —, les runes et l'Energy, la Facedown Zone. Une réponse dont le gain ne se voit qu'au-delà du pas simulé
 * (une unité accélérée, une carte cachée) n'a donc rien à gagner ici, et l'aveu de sa politique le dit.
 */
enum StateReading: string
{
    case Points = 'points';

    case Hand = 'hand';

    case Might = 'might';

    case OnBoard = 'on_board';

    public function rule(): string
    {
        return match ($this) {
            self::Points => '194',
            self::Hand => '108.7',
            self::Might => '142.4.b',
            self::OnBoard => '106',
        };
    }

    /**
     * Toutes les lectures à 1 — l'ABSENCE de choix, comme {@see ActionFeature::uniform()}.
     *
     * @return array<string, float>
     */
    public static function uniform(): array
    {
        $weights = [];
        foreach (self::cases() as $reading) {
            $weights[$reading->value] = 1.0;
        }

        return $weights;
    }
}
