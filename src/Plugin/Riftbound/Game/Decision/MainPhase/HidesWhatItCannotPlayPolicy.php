<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * **422 — cacher ce qu'on ne peut pas jouer ce tour**, après tout ce que la politique de base aurait fait
 * (task-176, le premier occupant CPU de la Facedown Zone).
 *
 * <a id="la-condition"></a>
 * ## Une condition lue dans l'offre, et aucun seuil
 *
 * La politique de base répond d'abord ; quand elle rendrait la main (`null`, la passe de la 305), celle-ci cache
 * la première carte `[Hidden]` que l'offre permet de cacher (422.2.a) et **qu'aucun `play:` n'offre** — une carte
 * jouable ce tour se joue, elle ne se cache pas. Le Battlefield est celui de l'offre, donc un Battlefield contrôlé
 * avec une case libre : c'est le moteur qui le vérifie, pas cette classe.
 *
 * **Pourquoi pas le score d'un état « après »** : cacher sort une carte de la main vers une zone qu'aucune
 * {@see \App\Plugin\Riftbound\Game\Decision\Scoring\StateReading} ne lit — le gain (la jouer pour [0] à un tour
 * suivant, 422.3) est au-delà du pas simulé. La lecture l'aurait donc toujours refusé ; la condition est celle que
 * le cadrage de la task-176 écrit, et la JOUER depuis la case, quand elle est offerte, reste la décision de la
 * politique de base et du score.
 *
 * Son nom dit les deux moitiés : `{base}+hides_what_it_cannot_play`.
 */
final readonly class HidesWhatItCannotPlayPolicy implements MainPhasePolicy
{
    public const SUFFIX = '+hides_what_it_cannot_play';

    public function __construct(
        private MainPhasePolicy $base,
    ) {
    }

    public function name(): string
    {
        return $this->base->name() . self::SUFFIX;
    }

    public function choose(MainPhaseView $view): ?string
    {
        return $this->base->choose($view) ?? $this->hideable($view);
    }

    private function hideable(MainPhaseView $view): ?string
    {
        $playable = [];
        foreach ($view->actions as $action) {
            if ($action->kind === MainPhaseActionKind::Play && $action->instanceId !== null) {
                $playable[$action->instanceId] = true;
            }
        }

        foreach ($view->actions as $action) {
            if (
                $action->kind === MainPhaseActionKind::Hide
                && $action->instanceId !== null
                && !isset($playable[$action->instanceId])
            ) {
                return $action->id;
            }
        }

        return null;
    }
}
