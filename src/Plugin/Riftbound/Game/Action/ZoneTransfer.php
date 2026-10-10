<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le point de passage d'un changement de zone** — `moveTo()` puis l'insertion dans la zone
 * d'arrivée, écrits UNE fois (task-55, ⚖️ n°4).
 *
 * <a id="pourquoi-un-point-de-passage"></a>
 * ## Ce que la 124.1 avait obtenu par chance, et que la 186.1 ne pouvait pas obtenir
 *
 * ```
 * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
 *        Modifications of all kinds cease to be tracked on it in all capacities.
 * 186.   Tokens are Created on the board or the Chain and cannot exist elsewhere.
 * 186.1. If a token is put into any Non-Board Zone besides the chain, it ceases to exist
 *        immediately after moving to its new zone.
 * ```
 *
 * La **124.1** est gratuite depuis toujours parce qu'elle porte sur l'OBJET : `CardInstance::moveTo()`
 * l'applique, donc n'importe quel appelant l'obtient sans le savoir (`ReturnToHand`
 * `#la-124-1-est-gratuite`). La **186.1** ne peut pas l'être — elle porte sur la **zone d'arrivée**,
 * c'est-à-dire sur la ligne d'après, celle que chacun des six appelants écrivait pour son compte :
 *
 * ```php
 * $zone->remove($card->instanceId);
 * $card->moveTo(ZoneId::Trash);            // 124.1, gratuite
 * $game->player($card->ownerIndex())->trash->add($card);   // et c'est ICI que la 186.1 vit
 * ```
 *
 * Écrite dans un seul handler, elle se tairait pour les cinq autres — un token défaussé
 * disparaîtrait et un token tué resterait au Trash, **sans qu'une ligne ne plante**. C'est le
 * défaut que `#grain-action` appelle un silence, et le ⚖️ n°4 le ferme en donnant à ce dépôt le
 * point de passage que la 124.1 avait obtenu par la structure plutôt que par une décision.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Il ne retire PAS de la zone de départ, et c'est une borne
 *
 * Chaque appelant sait d'où sa carte part, et il ne le sait pas de la même façon : `Discard` la
 * tient déjà par la main du siège (423.1.a), `PlayCard` par la Zone de la Chain (330.1), `Kill` et
 * `ReturnToHand` par un balayage du plateau (429.2.a, « *any zone on the board* »). Un helper qui
 * chercherait la zone de départ à leur place ferait un balayage là où deux appelants sur quatre ont
 * la réponse sous la main, et il devrait rendre un aveu que personne n'attend.
 *
 * <a id="pas-un-cas-par-zone"></a>
 * ## La condition est la RÈGLE, jamais une liste de zones
 *
 * `ZoneId::isOnBoard()` porte la scission 106/107/108 depuis toujours, et la 186.1 nomme
 * exactement son complément **moins la Chain** — que la 108.1 range en Non-Board alors qu'un token
 * y attend légitimement sa résolution (186 l'y autorise en toutes lettres). Le prédicat s'écrit
 * donc en une ligne à partir de la règle, plutôt qu'en énumérant Trash, Main Deck, Rune Deck,
 * Champion Zone, Banishment et la main — six cases dont on oublierait la sixième.
 *
 * <a id="quitter-le-board"></a>
 * ## Le cri de la sortie du Board est posé ICI, une fois pour toutes les actions (task-155)
 *
 * ```
 * 319.6. [A Cleanup becomes Outstanding] After any number of Game Objects enter or leave the Board
 * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
 *        Modifications of all kinds cease to be tracked on it in all capacities.
 * ```
 *
 * Le Kill (429), le Bannissement (428), le retour en main (124.1), le Recall vers une zone hors
 * Board, le recyclage et le placement dans une zone passent tous par ce point : `left_board` y est
 * crié une fois, et aucune action n'a à s'en souvenir — la stance de la 186.1 ci-dessus. Il part
 * **APRÈS** le déplacement (le fait est la sortie accomplie) et il regarde en arrière
 * (`GameEvent::LeftBoard` `#quitter-regarde-en-arriere`), le siège étant le contrôleur d'AVANT.
 *
 * **Une carte FACE CACHÉE n'est pas un Game Object qui quitte le Board** (422.3 : ses propriétés
 * sont celles que l'effet qui l'a posée définit, 107.3.e : une Facedown Zone n'est pas une
 * Location), donc la quitter ne crie rien. **Les deux chemins de rune** — le recyclage de la 164.2
 * et le Rune Deck de `AddAbilities` — ne passent pas ici et ne crient pas : l'unique écoutante du
 * corpus (`Treasure Trove`, « *When this leaves the board* ») n'écoute qu'elle-même, un gear.
 *
 * <a id="vers-le-trash"></a>
 * ## Toute arrivée au Trash traverse CE point, et un Replacement du Trash s'y lit (task-202)
 *
 * ```
 * 108.2.b. This space is where cards are placed when they are killed or discarded, when they finish being
 *          executed as spells, when they are moved to the trash as an effect, etc.
 * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
 * 370.4.   A Game Object can apply its Replacement Effects to any qualifying events that occur simultaneously
 *          with it leaving the zone that its Replacement Effect is active in.
 * ```
 *
 * Les sites qui posent une carte au Trash — `Discard` (423), `Kill` (429), `Burn` (441), `PlaceInZone`, la
 * sortie de la Chain (`LeaveChain`, 359.3.d / 426.1.a.1) et le retrait des cartes cachées (`Cleanup`, 468.5.c)
 * — passent TOUS ici depuis la task-202 (relevé au `grep` du lancement). « *If a card would go to your trash
 * from anywhere other than your Main Deck, banish it instead* » (`Endless Riches`,
 * {@see \App\Plugin\Riftbound\Game\Layers\TrashReplacement} `#le-trash-remplace`) se lit donc en UN point,
 * avec l'origine (la zone d'avant `moveTo()`) et le propriétaire (127.1) : la carte part au Bannissement de
 * son propriétaire, le Bannissement est crié (428, la Game Action qui remplace, 370.1.b) et la carte notée
 * bannie par la source (428.3). `left_board` reste crié — la carte quitte bien le Board —, et rien n'est crié
 * d'une entrée au Trash, qui n'a pas eu lieu.
 *
 * **Un site qui passerait une AUTRE zone que le Trash du propriétaire LÈVE** (127.1, 359.3.d : « *the Trash of
 * the owning player* ») : le Replacement lirait le mauvais propriétaire — la stance de `RevealFromDeck`
 * `#le-passage-oblige`. Un site qui contournerait ce point se verrait au `grep` (`ZoneTransferTest`, aucun
 * `->trash->add(` ni `moveTo(ZoneId::Trash)` ailleurs dans `Game/`).
 *
 * **Deux sources** (deux `Endless Riches`) : la 372 donne l'ordre au contrôleur de l'objet, et les deux ont le
 * même effet — la première trouvée s'applique, la seconde n'a plus d'événement à remplacer (370.2 : la carte va
 * au Bannissement, qu'aucune ne regarde). **La source elle-même** qui quitte le Board vers le Trash s'applique
 * à sa propre arrivée (370.4) : l'appelant l'a déjà retirée de sa zone, donc elle est relue sur la carte.
 */
final readonly class ZoneTransfer
{
    public function __construct(
        // 363 / 369.1 (task-202) — de quoi dire si une source remplace l'arrivée au Trash. `null` est le régime
        // d'un plateau monté à la main : rien n'y remplace une arrivée au Trash.
        private ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * **Déplace la carte vers `$to` et l'ajoute à la zone d'arrivée**, puis applique la 186.1.
     *
     * @param Zone $arrival la zone qui correspond à `$to` — le couple est passé plutôt que dérivé,
     *                      parce qu'un `ZoneId` ne dit pas DE QUI est la zone (127.1 : le Trash du
     *                      propriétaire, 108.7 : la main du propriétaire) et que ce choix-là
     *                      appartient à la règle qu'applique l'appelant
     */
    public function into(Boardgame $game, CardInstance $card, ZoneId $to, Zone $arrival): void
    {
        $by = null;

        if ($to === ZoneId::Trash) {
            $by = $this->trashReplacedBy($game, $card, $arrival);
        }

        if ($by !== null) {
            // 370.1.b / 428 — l'arrivée au Trash est remplacée par un Bannissement, crié avant le déplacement
            // comme celui de `Banish::announce()`, au siège du joueur qui bannit (le contrôleur de la source).
            $game->emit(new EmittedEvent(GameEvent::Banish, $by->controllerIndex(), $card->instanceId));
            $to = ZoneId::Banishment;
            $arrival = $game->player($card->ownerIndex())->banishment;
        }

        $seat = $this->leavesTheBoard($card, $to) ? $card->controllerIndex() : null;
        // 124.1 — dégâts, compteur de Buff, statut Empowered, Might observée et attache tombent
        // ici, quand la ligne Board / Non-Board est franchie.
        $card->moveTo($to);
        $arrival->add($card);
        // 428.3 — la carte est bannie PAR la source du Replacement (`CardInstance` `#banni-par`).
        if ($by !== null) {
            $card->markBanishedBy($by->instanceId);
        }

        $this->applyTokenCessation($game, $card, $to, $arrival);
        $this->announceDeparture($game, $card, $seat);
    }

    /**
     * **369.1 / 370.1.c — la source dont le Replacement envoie cette carte au Bannissement au lieu du Trash, ou
     * `null`** (`#vers-le-trash`). Lue AVANT le déplacement : la zone d'origine est encore celle de la carte.
     *
     * @throws \LogicException 127.1 / 359.3.d — l'appelant passe une autre zone que le Trash du propriétaire
     */
    public function trashReplacedBy(Boardgame $game, CardInstance $card, ?Zone $arrival = null): ?CardInstance
    {
        $owner = $game->player($card->ownerIndex());

        if ($arrival !== null && $arrival !== $owner->trash) {
            throw new \LogicException(sprintf(
                'Rule 127.1: card "%s" goes to a trash that is not its owner\'s.',
                $card->instanceId,
            ));
        }

        if ($this->printed === null) {
            return null;
        }

        // 370.4 — la source qui quitte elle-même le Board : l'appelant l'a retirée de sa zone, elle est relue ici.
        $itself = $card->zone()->isOnBoard() && $card->zone() !== ZoneId::FacedownZone ? [$card] : [];

        foreach ([...$itself, ...$this->boardObjectsOf($game, $owner->index)] as $source) {
            if ($source->controllerIndex() !== $owner->index) {
                continue;
            }

            foreach ($this->printed->trashReplacements($source->cardId) as $replacement) {
                if ($replacement->qualifies($card->zone())) {
                    return $source;
                }
            }
        }

        return null;
    }

    /**
     * **Le même geste, sous la pile** — 417.1.b / 185.2.e, le recyclage au fond du deck.
     *
     * La seule différence est l'insertion : `Recycle` remet au **fond** (`insertAt(0)`), et la
     * 185.2.e fait qu'un token y a une destination comme une carte (« *Token units, gear, and
     * spells will be recycled to the Main Deck* ») — donc il y passe par la 186.1 et cesse
     * d'exister, ce qui est ce que cette méthode existe pour ne pas oublier.
     */
    public function underneath(Boardgame $game, CardInstance $card, ZoneId $to, Zone $arrival): void
    {
        $seat = $this->leavesTheBoard($card, $to) ? $card->controllerIndex() : null;
        $card->moveTo($to);
        $arrival->insertAt(0, $card);

        $this->applyTokenCessation($game, $card, $to, $arrival);
        $this->announceDeparture($game, $card, $seat);
    }

    /**
     * **319.6 / 124.1 — ce transfert fait-il quitter le Board à un Game Object ?** (`#quitter-le-board`)
     *
     * La zone de départ est lue sur la carte AVANT `moveTo()`, qui la remplace.
     */
    private function leavesTheBoard(CardInstance $card, ZoneId $to): bool
    {
        $from = $card->zone();

        return $from->isOnBoard() && $from !== ZoneId::FacedownZone && !$to->isOnBoard();
    }

    /**
     * 107 — les objets du Board que ce siège contrôle : sa Base, sa Legend Zone, et ses unités et gears aux
     * Battlefields. Une carte face cachée n'a pas de texte (422.3), elle n'y est pas.
     *
     * @return list<CardInstance>
     */
    private function boardObjectsOf(Boardgame $game, int $seatIndex): array
    {
        $player = $game->player($seatIndex);
        $objects = [...$player->base->cards(), ...$player->legendZone->cards()];

        foreach ($game->battlefields() as $battlefield) {
            $objects = [...$objects, ...$battlefield->units->cards()];
        }

        return $objects;
    }

    /** Le cri `left_board`, après le déplacement, au siège du contrôleur d'avant. */
    private function announceDeparture(Boardgame $game, CardInstance $card, ?int $seat): void
    {
        if ($seat === null) {
            return;
        }

        $game->emit(new EmittedEvent(
            GameEvent::LeftBoard,
            $seat,
            $card->instanceId,
            attachedAtDeparture: TextCopies::attachedIdsOf($game, $card),
        ));
    }

    /**
     * **186.1 — un token qui atteint une Non-Board Zone autre que la Chain cesse d'exister.**
     *
     * « *immediately after moving to its new zone* » : il est donc bel et bien **arrivé** avant de
     * disparaître, ce qui n'est pas une subtilité de rédaction — un `[Deathknell]` a été annoncé
     * avant le déplacement (808.1.d.2) et un déclenchement sur la défausse crie après (423.1.b),
     * donc les deux faits se produisent sur un objet qui a réellement changé de zone. C'est
     * seulement la **trace** qui ne reste pas, et l'écrire dans l'autre ordre — ne jamais insérer —
     * ferait mentir la 124 (« *becomes a new object* ») sur un objet qui n'aurait jamais bougé.
     */
    private function applyTokenCessation(Boardgame $game, CardInstance $card, ZoneId $to, Zone $arrival): void
    {
        if (!$card->isToken || $to->isOnBoard() || $to === ZoneId::Chain) {
            return;
        }

        $arrival->remove($card->instanceId);

        // 808.1.d.3 (task-222) — un token TUÉ a été « *killed and sent to the Trash* » (808.1.d) : sa mort se traite
        // encore, donc l'objet reste trouvable le temps qu'elle se traite (`Boardgame` `#les-tokens-qui-ont-cesse`).
        if ($to === ZoneId::Trash) {
            $game->noteCeasedToken($card);
        }
    }
}
