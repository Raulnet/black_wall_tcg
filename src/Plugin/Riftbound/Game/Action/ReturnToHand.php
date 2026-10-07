<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le *bounce* — une carte du Board repart dans la main de son PROPRIÉTAIRE** (task-53).
 *
 * <a id="aucune-game-action"></a>
 * ## C'est la seule action de ce dossier dont le règlement ne nomme PAS le verbe
 *
 * Les onze autres classes de `Game/Action/` portent le nom d'une Game Action numérotée (413 Draw,
 * 422 Discard, 428 Kill, 434 Attach, 441 Empower…). Celle-ci n'en a aucune : le corpus imprime
 * « *return it to its owner's hand* » et le dictionnaire d'effets le nomme `return`, mais le
 * règlement ne définit ce mot nulle part — la **454-458** ne couvre que le **Recall**, qui va
 * toujours à la **Base** et que la 456 déclare explicitement ne pas être un Move.
 *
 * Ce que ce moteur cite est donc la règle du **fait** plutôt que celle du verbe :
 *
 * ```
 * 124.   A Game Object that changes zones to or from a Non-Board Zone becomes a new object for
 *        the purposes of tracking that object.
 * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
 *        Modifications of all kinds cease to be tracked on it in all capacities.
 * 108.7. [a player's Hand is Private Information]
 * ```
 *
 * <a id="la-124-1-est-gratuite"></a>
 * ## La 124.1 n'est pas écrite ici, et c'est le point
 *
 * `CardInstance::moveTo()` la porte depuis toujours : franchir la ligne Board / Non-Board efface
 * les dégâts (417.1.b), le compteur de Buff (705), le statut Empowered (441.2), la Might observée
 * (709) et l'attache (719.3). Cette classe n'ajoute **aucune** ligne de ménage — elle appelle le
 * geste, et la règle s'applique. Un test le constate plutôt que de le supposer : c'est exactement
 * ce que la 124 veut dire, « *becomes a new object* ».
 *
 * <a id="le-proprietaire"></a>
 * ## La main du PROPRIÉTAIRE, jamais celle du contrôleur
 *
 * `ownerIndex()` et non `controllerIndex()`, comme `Kill::toTrash()` (127.1) : la distinction est
 * vide tant que rien ne change de contrôleur (189) et l'écrire juste coûte un appel. Le corpus la
 * porte d'ailleurs explicitement — 31 des 40 nœuds `return` écrivent
 * `toZone.owner.role: owner_of_binding`, c'est-à-dire « *its owner's hand* ».
 *
 * <a id="le-cri-apres"></a>
 * ## Le cri part APRÈS le geste, à l'inverse du Kill
 *
 * `Kill::byInstruction()` annonce **avant** de déplacer (808.1.d.2), parce qu'un `[Deathknell]` vit
 * sur la carte qui meurt et que la 808.1.d.3 fait relire sa localisation. Rien de tel ici : les
 * trois écoutantes du corpus sont un **Battlefield** et deux `replacement`, aucune n'est la carte
 * qui part, et `GameEvent::looksBack()` ne concède le *look-back* qu'à la mort. Crier après le
 * déplacement est donc à la fois plus simple et plus juste — le fait est accompli quand on
 * l'annonce (`GameEvent::Returned` `#apres-le-geste`).
 */
final readonly class ReturnToHand
{
    public function __construct(
        // 186.1 (task-55) — le point de passage d'un changement de zone. Il porte le `moveTo()` que
        // cette classe écrivait, plus la cessation d'un token, et c'est ce qui empêche la 186.1
        // d'être écrite dans un handler et muette dans les cinq autres.
        private ZoneTransfer $zones,
    ) {
    }

    /**
     * **Renvoie la carte dans la main de son propriétaire**, et crie le fait s'il a eu lieu.
     *
     * @return bool `false` quand la carte n'était sur aucune zone du plateau — la 359.3.e.2 traite
     *              une cible qui a changé de zone comme une instruction qu'on ne peut pas suivre,
     *              et le cri ne part pas (`GameEvent::Returned` `#apres-le-geste`)
     */
    public function perform(Boardgame $game, CardInstance $card): bool
    {
        $zone = $this->zoneHolding($game, $card);

        if ($zone === null) {
            return false;
        }

        // <a id="depuis-une-facedown-zone"></a>
        // 421.4 — « *If a facedown card would change zones … its owner reveals it to all
        // players* » (`Pack of Wonders`, task-155) : le cri de la révélation est posé AVANT le
        // déplacement, la forme de `Cleanup` `#la-421-4` — la carte est encore face cachée à
        // l'instant où elle est présentée (424.1). Le retour libère l'occupation (107.3.b).
        if ($zone->id === ZoneId::FacedownZone) {
            $game->emit(new EmittedEvent(GameEvent::Reveal, $card->ownerIndex(), null, [$card->instanceId]));
        }

        // <a id="dou-part-le-retour"></a>
        // 359.3.f.1 (task-187) — la Location QUITTÉE, notée avant le déplacement : « *When a unit HERE
        // is returned to a player's hand* » (`Ripper's Bay`) la relit, la carte étant déjà en main
        // quand le détecteur regarde (`EventFact` `#dou-part-le-move`). Absente hors d'une Location.
        $from = $game->locationOf($card->instanceId);

        $zone->remove($card->instanceId);
        // 124.1 — dégâts, compteur, statut, Might observée et attache tombent ici
        // (`#la-124-1-est-gratuite`) ; 186.1 — un TOKEN cesse d'y exister, et c'est le point de
        // passage qui le porte plutôt que cette ligne ({@see ZoneTransfer}).
        // 108.7 / 127.1 — la main du PROPRIÉTAIRE (`#le-proprietaire`).
        $this->zones->into($game, $card, ZoneId::Hand, $game->player($card->ownerIndex())->hand);

        // 108.7 / 127.1 (task-187) — le joueur du fait est celui dans la MAIN duquel la carte arrive,
        // son propriétaire : « *returned to a player's hand, THAT PLAYER may …* » (`Ripper's Bay`).
        $game->emit(new EmittedEvent(
            GameEvent::Returned,
            $card->ownerIndex(),
            $card->instanceId,
            facts: $from === null ? EventFacts::none() : EventFacts::none()->with(EventFact::MovedFrom, $from),
        ));

        return true;
    }

    /**
     * La zone qui tient cette carte, ou `null` si aucune.
     *
     * `allZones()` balaie le plateau entier, la stance de `Kill::zoneHolding()` : une liste de zones
     * que chaque appelant tiendrait à jour finirait par en oublier une.
     */
    private function zoneHolding(Boardgame $game, CardInstance $card): ?Zone
    {
        foreach ($game->allZones() as $zone) {
            if ($zone->contains($card->instanceId)) {
                return $zone;
            }
        }

        return null;
    }
}
