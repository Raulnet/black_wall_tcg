<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **Le déclencheur d'une source de ressources** — ce qui la fait produire : le premier des cinq axes de
 * {@see ResourceSource}. Il nomme ; il ne lit aucun artefact (E2 2.1).
 *
 * <a id="cas"></a>
 * ## Cinq cas, chacun lu sur un genre de capacité de l'AST
 *
 * - `on_play` — « *When you play me* » : un `triggered` sur `card_played` du sujet `self` (420, Play). L'événement
 *   ne se produit qu'une fois par jeu de la carte, donc la source ne revient pas (`#durabilite`).
 * - `on_awaken` — au début du tour, sans autre condition : un `triggered` sur `beginning_phase_started` (315, Start
 *   of Turn). Il revient chaque tour du contrôleur.
 * - `activated` — un coût payé à volonté, le plus souvent l'épuisement de l'objet (376 ; 415.5) : les gear de
 *   Raulnet. Il revient chaque fois que l'objet se prépare.
 * - `static` — une capacité passive en vigueur tant que la source l'est (363). La 430.2 ne fait **ajouter** que
 *   les capacités déclenchées, activées et les sorts : une source statique ne remplit jamais la réserve.
 * - `on_event` — tout autre événement **nommé** (382 : « *when a Condition is met* ») : `held`, `conquered`,
 *   `permanent_killed`… L'événement n'est pas recopié ici : il vit dans le nœud `trigger` de l'artefact, que la
 *   `condition` de la source désigne ({@see self::requiresCondition()}).
 *
 * **`held` est un `on_event` et non un `on_awaken`**, bien que le maintien se fasse au début du tour (315.2.b) :
 * il ne se produit que si le contrôleur tient un champ de bataille, et couper la condition coupe la source
 * (`docs/etude/fiches/07-bilan.md`, Q27, l'exemple de K'Sante).
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas est une **montée de version de l'index général** (section `classification`, E2 1.5).
 */
enum ResourceTrigger: string
{
    /** 420 — à la pose, une fois par jeu de la carte. */
    case OnPlay = 'on_play';

    /** 315 — au début de chaque tour du contrôleur. */
    case OnAwaken = 'on_awaken';

    /** 376 — à chaque activation payée. */
    case Activated = 'activated';

    /** 363 — en vigueur tant que la source l'est. */
    case Static = 'static';

    /** 382 — à un événement nommé, que la condition de la source désigne. */
    case OnEvent = 'on_event';

    /**
     * Les durabilités que ce déclencheur admet — l'une des deux moitiés de `ResourceSource#incoherences`.
     *
     * @return list<ResourceDurability>
     */
    public function durabilities(): array
    {
        return match ($this) {
            self::OnPlay => [ResourceDurability::OneShot, ResourceDurability::Permanent],
            self::OnAwaken, self::Activated => [ResourceDurability::Recurring],
            self::Static => [ResourceDurability::Permanent],
            self::OnEvent => [
                ResourceDurability::OneShot,
                ResourceDurability::Recurring,
                ResourceDurability::Permanent,
            ],
        };
    }

    /** Un `on_event` n'a de sens qu'avec le nœud qui nomme son événement : sa condition est obligatoire. */
    public function requiresCondition(): bool
    {
        return $this === self::OnEvent;
    }

    /** La règle qui définit le déclencheur — un numéro de `document/RULES_INDEX.md`. */
    public function rule(): string
    {
        return match ($this) {
            self::OnPlay => '420',
            self::OnAwaken => '315',
            self::Activated => '376',
            self::Static => '363',
            self::OnEvent => '382',
        };
    }
}
