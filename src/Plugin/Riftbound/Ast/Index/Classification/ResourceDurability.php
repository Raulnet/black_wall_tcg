<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La durabilité d'une source de ressources** — combien de temps ce qu'elle produit compte au revenu : le
 * troisième des cinq axes de {@see ResourceSource}.
 *
 * La distinction utile au tempo n'est pas ponctuel / récurrent mais **durable / transitoire**
 * (`docs/etude/fiches/07-bilan.md`, Q27, l'exemple de Stormclaw Ursine) : une rune canalisée relève le revenu pour
 * le reste de la partie, de l'Energy ajoutée ne vaut que le tour. D'où trois cas, et non les deux de la cadence :
 *
 * - `one_shot` — produit une fois, perdu en fin de tour : la réserve se vide (316.3, 317.2.d) ;
 * - `recurring` — produit à nouveau à chaque déclenchement : c'est ce qu'un retrait de la source coupe ;
 * - `permanent` — produit une fois, et ce qui est produit reste : une rune sur le plateau jusqu'à son recyclage
 *   (161.1.a), de l'XP marquée (729.1), ou une capacité statique en vigueur tant que la source l'est (363).
 *
 * <a id="cadence"></a>
 * ## Comment elle se déduit de la `Cadence`
 *
 * {@see Cadence} dit combien de fois une **capacité** agit ; la durabilité dit combien de temps son **produit**
 * compte. Elle se déduit de la cadence du nœud, corrigée par la forme et par l'événement :
 *
 * | `Cadence` (genre) | Durabilité |
 * |---|---|
 * | `repeatable` (`activated`, 376) | `recurring` — à chaque activation payée |
 * | `static` (`static`, 363) | `permanent` — en vigueur tant que la source l'est |
 * | `recurring` (`triggered`, 382), sur un événement qui revient (`beginning_phase_started`, `held`, `conquered`…) | `recurring` |
 * | `recurring` (`triggered`, 382), sur un événement qui ne se produit qu'une fois par objet (`card_played` de soi, `left_board`…) | comme `one_shot` ci-dessous |
 * | `one_shot` (`spell_effect`, 153) | `one_shot` si la forme va dans la réserve (`ResourceForm::isPooled()`), `permanent` sinon |
 *
 * La cadence `recurring` ne suffit donc pas : Stormclaw Ursine est un `triggered` et sa source est `permanent`,
 * parce que « *When you play me* » ne revient pas et qu'une rune reste. Lire l'événement est l'affaire du lecteur
 * (2.1) ; cet enum ne fait que nommer, et {@see ResourceSource} refuse ce qu'aucune ligne de la table ne produit.
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas est une **montée de version de l'index général** (section `classification`, E2 1.5).
 */
enum ResourceDurability: string
{
    /** Produit une fois, perdu en fin de tour (316.3). */
    case OneShot = 'one_shot';

    /** Produit à chaque déclenchement. */
    case Recurring = 'recurring';

    /** Produit une fois, et ce qui est produit reste (161.1.a, 729.1, 363). */
    case Permanent = 'permanent';
}
