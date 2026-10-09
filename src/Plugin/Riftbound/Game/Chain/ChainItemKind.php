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
 * réinterprète pas ceux-là — et c'est ce que la task-03 a fait avec `Permanent`.
 *
 * <a id="permanent"></a>
 * **`Permanent` est le cas que la task-03 a ajouté, et il vient de la 351 et non du confort.** Le
 * règlement sépare explicitement les deux comportements d'une carte jouée :
 *
 * ```
 * 351.1. Permanents become Game Objects when Played.
 * 351.2. Spells create game effects that are executed, then the card is placed in the trash.
 * ```
 *
 * La conséquence est celle que la 337.2 tire : un **Unit** ou un **Gear** résout *dès qu'il est
 * finalisé*, sans que personne ne reçoive Priority — donc **sans fenêtre de Reaction**, exactement
 * comme une capacité `[Add]` (430.2). Un sort, lui, `lingers on the chain` (359.3) et la 359.3.c
 * ouvre la fenêtre. Ranger une unité sous `Spell` aurait donc fait passer la moitié du corpus par
 * une fenêtre que le règlement n'ouvre pas.
 *
 * Ce cas ne dit toujours pas **quelle sorte** de permanent : la 337.2 nomme Unit et Gear, et ce
 * qui les distingue (359.2.c contre 359.2.d, entrer épuisé à une Location contre entrer prêt à la
 * Base) est une propriété de la carte, résolue par le corpus au moment de jouer.
 */
enum ChainItemKind: string
{
    /** 328 / 349 — une carte jouée qui reste sur la Chain jusqu'à sa résolution (359.3, 430.2.b). */
    case Spell = 'spell';

    /** 351.1 / 337.2 — une carte jouée qui devient un Game Object dès sa finalisation. Voir `#permanent`. */
    case Permanent = 'permanent';

    /**
     * 399 / 401 — une capacité, qui devient un Finalized Chain Item « just like a Spell » (401.1).
     *
     * **Activée ou déclenchée, c'est le même `case`**, et c'est la 383.3 qui le dit : « *When a
     * Condition is met, a Triggered Ability **behaves like an Activated Ability** and is placed on
     * the Chain* ». Ce qui les distingue n'est pas ce qu'elles sont sur la Chain mais **comment
     * elles y arrivent** — un joueur active, le moteur détecte (§50) — et cette différence-là se
     * lit ailleurs : `ChainItem::awaitsItsController()`. Seule la seconde a un producteur
     * aujourd'hui (`RiftboundTriggerDetector`).
     */
    case Ability = 'ability';

    /** Le numéro de règle qui met cette sorte d'item sur la Chain. */
    public function rule(): string
    {
        return match ($this) {
            self::Spell => '328',
            self::Permanent => '351.1',
            self::Ability => '400',
        };
    }

    /**
     * 337.2 — cet item résout-il **dès sa finalisation**, sans que l'étape 2 ne s'ouvre ?
     *
     * C'est la seule question que la FEPR pose à ce vocabulaire, et elle décide s'il y a une
     * fenêtre de Reaction ou non. Une capacité y répond `false` **ici** et se résout quand même
     * immédiatement dans le cas `[Add]` — mais ça, c'est la 430.2, une propriété de ce que la
     * capacité *fait*, pas de ce qu'elle est ; `AddAbilities` ne touche jamais la Chain.
     */
    public function resolvesOnFinalize(): bool
    {
        return $this === self::Permanent;
    }
}
