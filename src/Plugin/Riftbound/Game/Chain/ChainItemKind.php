<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

/**
 * Ce qu'un Chain Item **est** — vocabulaire fermé, et fermé sur ce que la 328 énumère.
 *
 * ```
 * 328.   The Chain is a Non-Board Zone that temporarily exists whenever a card is played or an
 *        ability is activated.
 * 328.1. Cards, abilities, and tokens are placed here as part of the process of being played.
 * ```
 *
 * **Deux cas et non trois, et le troisième est nommé plutôt qu'écrit.** La 328.1 cite aussi les
 * **tokens**, et ce moteur n'en crée aucun : rien ne les produit, donc rien ne les énumère (même
 * règle que `AwaitingKind::producers()` — une valeur sans producteur est une promesse d'API que
 * rien ne tient). Le jour où un effet en fabrique un, c'est un `case` de plus ici, pas un
 * `Spell` déguisé.
 *
 * **Ce que le kind ne dit PAS**, et qu'il faudra résister à lui faire dire :
 *
 * - **la catégorie de la carte.** La 337.2 fait résoudre immédiatement un **Unit** ou un **Gear**
 *   après finalisation ; c'est une propriété de la carte jouée, que la task-03 apporte avec le
 *   Process of Play. Un `case Unit` ici mélangerait « ce qui est sur la Chain » et « quelle sorte
 *   de carte » ;
 * - **le timing.** Qu'un item porte `[Reaction]` (813) décide s'il pouvait être **joué** en Closed
 *   State, pas ce qu'il est.
 *
 * Le vocabulaire est donc **extensible en task-03** au sens strict : on ajoute des cas, on ne
 * réinterprète pas ceux-là.
 */
enum ChainItemKind: string
{
    /** 328 / 349 — une carte jouée. Elle « lingers on the chain » jusqu'à sa résolution (429.2.b). */
    case Spell = 'spell';

    /** 398 / 400 — une capacité activée, qui devient un Finalized Chain Item « just like a Spell » (400.1). */
    case Ability = 'ability';

    /** Le numéro de règle qui met cette sorte d'item sur la Chain. */
    public function rule(): string
    {
        return match ($this) {
            self::Spell => '328',
            self::Ability => '400',
        };
    }
}
