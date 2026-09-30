<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

/**
 * Les **genres** de geste que l'étape Execute ouvre (338.1) — le vocabulaire dans lequel une
 * politique de Reaction raisonne, et le seul.
 *
 * Le pendant exact de {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind} pour
 * la fenêtre, et il existe pour la raison que ce dernier écrit sous `#pourquoi-pas-le-prefixe` :
 * `Game/` ne connaît pas `Service/`, donc une politique ne découpe jamais un identifiant d'action.
 * `ReactionViewFactory` est l'unique traducteur.
 *
 * <a id="trois-et-pas-six"></a>
 * ## Trois valeurs, parce que la 338.1 n'en écrit que trois
 *
 * La Main Phase en a six : elle n'a **aucune structure** (316.5) et tout y est discrétionnaire.
 * L'étape Execute, elle, tient en une phrase de deux alinéas — « *Play a Card **or Activated
 * Ability** that is legally timed* » (338.1.a), « *Pass Priority* » (338.1.b) —, donc il n'y a rien
 * d'autre à nommer. Ni `Move` (144.3 le réserve à la Main Phase), ni `Add` ni `Undo` : la fenêtre
 * OFFRE les `add:` du plateau et leurs annulations (164.2, 429.3, `RiftboundTurnActions`
 * `#les-taps-du-showdown`), mais la 429.2 les résout hors de la Chain et la 429.2.a ne fait pas
 * passer la Priority — ce ne sont pas des réponses, et la vue d'une politique ne les reçoit pas
 * (`RiftboundReactionAction` `#un-tap-garde-la-priority`). Les trois absences sont des faits de
 * règle et non un périmètre.
 */
enum ReactionActionKind: string
{
    /**
     * 338.1.b — rendre Priority, la seconde moitié de l'étape Execute.
     *
     * La seule qui ne touche aucun objet, donc la seule qui ne porte aucune lecture
     * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature} `#absente`).
     */
    case Pass = 'pass';

    /** 338.1.a / 813.1.c.1 — jouer une carte que la fenêtre autorise, par le Process of Play (349). */
    case Play = 'play';

    /** 338.1.a / 813.1.c.2 — activer une capacité légalement timée, qui pose son propre item (401.1). */
    case Activate = 'activate';
}
