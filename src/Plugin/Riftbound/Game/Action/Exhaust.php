<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * Rule 415 — Exhausting, **le point de passage unique** de la Game Action et de son cri (task-211).
 *
 * ```
 * 415.1.   Exhausting is an action that marks a non-spell Game Object on the board as "spent."
 * 415.1.c. If a Game Object is instructed to be Exhausted while it is already Exhausted, nothing
 *          additional happens.
 * 415.2.   "Exhausted" is a state for Game Objects on the board that other game effects and rules
 *          can reference.
 * 415.3.a. Most Exhaust actions will be costs for Activated Abilities or Discretionary Actions.
 * ```
 *
 * <a id="le-jumeau-de-ready"></a>
 * ## Le jumeau exact de {@see Ready}, et pour la même raison
 *
 * « *When I become exhausted* » (`Riven, Broken Blade`, `Resplendent Rostrum`, `Seraphine, Not Alone`)
 * écoute la TRANSITION, quel que soit ce qui l'a produite : la 415.3.a écrit que la plupart des Exhaust
 * sont des **coûts** — d'une capacité activée (la `[exhaust]` de `Resplendent Rostrum`, qui le fait donc
 * partir elle-même), d'un Standard Move (144.2), d'un coût désigné —, les autres viennent d'un effet
 * ou d'un Replacement. Un cri posé dans un seul de ces sites se tairait pour les autres, sans erreur et
 * sans trace : c'est la leçon de `became_mighty` que `Ready` `#un-seul-point-de-passage` nomme, et
 * chaque site qui épuise un objet du Board passe donc par ici.
 *
 * <a id="pas-un-add"></a>
 * **Un `[Add]` n'y passe PAS, et c'est nommé** : son coût est bien un Exhaust (415.3.a), mais la 445.2.a laisse défaire
 * le paiement qu'il sert (`AddAbilities` `#undo`) — une rune tapée puis rendue n'a pas été épuisée, et crier ferait
 * partir une capacité sur un fait que la règle reprend. C'est la stance de `GameEvent::AbilityActivated`
 * `#pas-un-add`, lue pour l'épuisement : rien du corpus n'écoute l'épuisement d'une rune, et le jour où une carte le
 * fera, c'est ce silence qu'il faudra rouvrir.
 *
 * <a id="la-transition-seule"></a>
 * **Il ne crie que sur la transition** (415.1.c, « *nothing additional happens* ») : épuiser ce qui
 * l'est déjà n'est pas un fait. **Une carte qui ENTRE épuisée n'est pas épuisée** — elle arrive dans
 * cet état (`PlayCard` `#etat-dentree`, `Channel`, `CreateToken`), aucune Game Action ne l'a marquée :
 * ces sites gardent leur `setExhausted()` et ne crient rien.
 *
 * <a id="le-siege-est-le-controleur"></a>
 * **Le siège crié est le CONTRÔLEUR de l'objet** (`Ready` `#le-siege-est-le-controleur`), lu sur
 * l'objet : contrairement au Readying de la 416.3.a, aucun appelant ne boucle par siège.
 *
 * <a id="un-acte"></a>
 * ## Un ACTE d'épuisement, et sa taille sur son dernier cri (task-232)
 *
 * ```
 * 144.3.c.     The Costs of Exhausting the Units are also paid Simultaneously.
 * 370.1.a.2.   An event can occur simultaneously with other events only when those events are all the result of the
 *              same Game Action or change in state occurring.
 * ```
 *
 * « *when you exhaust THREE OR MORE friendly units AT THE SAME TIME* » (`Seraphine, Inspiring`) compte l'ACTE, la
 * stance de la pioche (`Draw` `#la-taille-de-lacte`) : un cri par objet, et le DERNIER cri de l'acte porte sa taille
 * (`EventFact::ActSize`) — lui seul, donc une écoute par acte part une fois ({@see
 * \App\Plugin\Riftbound\Game\Effect\Condition\ActOfAtLeast}). Les cris d'un acte partagent aussi son identifiant
 * (`EmittedEvent` `#un-acte`), pour un écouteur de groupe. **Un épuisement seul est un acte de 1** ({@see self::apply()}) ;
 * un site qui épuise PLUSIEURS objets en une Game Action passe par {@see self::act()} : le Standard Move simultané
 * (`StandardMove` `#le-move-simultane`), une instruction `each` (`Unchecked Power`, `EffectExecutor`), et le coût de la
 * remise de `Starry-Eyed Songstress` (« *exhaust me and three friendly units* », `PlayCard` `#la-remise-qui-se-paie`),
 * dont les trois désignations ne portent pas de taille et la source, épuisée la dernière, porte celle des quatre.
 *
 * <a id="le-siege-qui-agit"></a>
 * **La taille est celle de l'acte du siège QUI AGIT, et seulement sur ses propres objets** : « *YOU exhaust* » nomme
 * l'acteur (412.1). Un épuisement qu'un AUTRE siège accomplit sur mes unités (un sort adverse « *exhaust all enemy
 * units* ») crie bien `unit_exhausted` à mon siège — la transition a eu lieu (`#la-transition-seule`) — mais sans
 * taille : ce n'est pas un acte que J'ai accompli, et `Seraphine` ne part pas. `$by` à `null` dit « le contrôleur de
 * l'objet agit » — un coût, un Standard Move, un Replacement de sa propre source.
 */
final class Exhaust
{
    /**
     * Épuise un objet du Board et crie s'il était prêt — un acte de 1 (`#un-acte`).
     *
     * @param int|null $by      412.1 — le siège qui accomplit, `null` pour le contrôleur de l'objet (`#le-siege-qui-agit`)
     * @param bool     $endsAct `false` pour un cri qui n'est pas le dernier d'un acte plus grand (`#un-acte`) : aucune taille
     *
     * @return bool `true` si l'objet a changé d'état — c'est-à-dire si un `unit_exhausted` est parti
     */
    public static function apply(Boardgame $game, CardInstance $card, ?int $by = null, bool $endsAct = true, int $actSize = 1): bool
    {
        // 415.1.c — « *nothing additional happens* » : pas de changement, pas de cri.
        if ($card->isExhausted()) {
            return false;
        }

        $card->setExhausted(true);
        $acting = $by === null || $by === $card->controllerIndex();

        $game->emit(new EmittedEvent(
            GameEvent::UnitExhausted,
            $card->controllerIndex(),
            $card->instanceId,
            facts: $endsAct && $acting ? EventFacts::none()->with(EventFact::ActSize, $actSize) : new EventFacts(),
        ));

        return true;
    }

    /**
     * **144.3.c / 370.1.a.2 — épuise ces objets en UNE Game Action** (`#un-acte`) : chaque objet prêt est épuisé et
     * crie, tous les cris partagent un acte, et le dernier cri des objets du siège qui agit porte leur nombre.
     *
     * @param list<CardInstance> $cards
     * @param int|null           $by    `#le-siege-qui-agit`
     *
     * @return list<CardInstance> ceux qui ont changé d'état, dans l'ordre donné
     */
    public static function act(Boardgame $game, array $cards, ?int $by = null): array
    {
        $ready = array_values(array_filter($cards, static fn (CardInstance $card): bool => !$card->isExhausted()));

        if ($ready === []) {
            return [];
        }

        $act = $game->newAct();
        $acting = array_values(array_filter(
            $ready,
            static fn (CardInstance $card): bool => $by === null || $by === $card->controllerIndex(),
        ));
        $last = $acting === [] ? null : $acting[count($acting) - 1];

        foreach ($ready as $card) {
            $card->setExhausted(true);
            $game->emit(new EmittedEvent(
                GameEvent::UnitExhausted,
                $card->controllerIndex(),
                $card->instanceId,
                facts: $card === $last ? EventFacts::none()->with(EventFact::ActSize, count($acting)) : new EventFacts(),
                act: $act,
            ));
        }

        return $ready;
    }
}
