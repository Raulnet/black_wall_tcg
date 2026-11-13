<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\VictoryScore;

/**
 * Les Battlefields tels qu'un siège les voit — le champ, son contrôleur, qui le conteste, et la
 * **garnison** présente, chaque unité avec ses dégâts marqués et sa Might **courante**.
 *
 * <a id="la-dette"></a>
 * ## La dette que ce champ paie, vue de trois endroits
 *
 * `projection` ne décrivait pas les battlefields **du tout**, et `.agent/moteur.md` (fin de « le
 * masquage s'arrête à `projection` ») nommait la conséquence depuis le 2026-08-16 : le plateau
 * lisait `state.battlefields[i].units` — le snapshot **brut** — pour dessiner les unités
 * présentes, faute d'autre source. Ce n'était pas une fuite (107.1.d fait des Battlefields une
 * zone publique), c'était une dépendance, et deux autres endroits l'ont rencontrée depuis :
 * `move.js destinationLabel()` ne peut nommer un lieu que par son rang, et l'emphase d'un
 * Showdown n'a rien à lire.
 *
 * ⚖️ n°3 de la task-23 (Raulnet, 2026-08-25), option A : le champ arrive à la **tranche 0**, parce
 * que sans lui rien de ce que cette task change ne serait visible dans un navigateur — la Might
 * dérivée se vérifierait en base, ce qui est exactement la situation d'`Incinerate` en session 2.
 *
 * <a id="might"></a>
 * ## `might` est SERVIE et jamais recalculée par l'écran
 *
 * Elle vient du `UnitMight` du moteur — donc du `LayersResolver`, donc de la couche 0 aujourd'hui
 * et des trois couches de la 479 demain. C'est la raison d'être du champ : le jour où un
 * `[Assault 2]` ou un `+2 [M] this turn` s'applique, l'écran affiche la valeur **que le Cleanup
 * compare aux dégâts** (142.4.b), et pas une valeur imprimée qu'il aurait relue du corpus.
 *
 * La clef `might` d'une carte décrite est donc **écrasée** ici, et ce n'est pas une seconde
 * vérité : `RiftboundHandView` sert la Might imprimée, ce qui est **exact** en main puisque la
 * 711 dit qu'un objet hors du Board porte sa Might imprimée. Une clef, une question — « combien de
 * Might a cet objet » —, deux réponses parce que la règle en donne deux selon l'endroit.
 *
 * <a id="pas-une-unite"></a>
 * ## `damage` et `might` valent `null` sur ce qui n'est pas une Unit
 *
 * Le carton du Battlefield lui-même en est un : la 142.4.b ne parle que des **Units**, et rien
 * d'autre ne porte de dégâts marqués (143.1) ni ne meurt au 323.4. `damage: 0` sur un lieu
 * affirmerait qu'il peut être blessé ; `null` dit que la question ne se pose pas, exactement le
 * sens qu'`UnitMight` `#null` donne déjà à son `null`.
 *
 * Une unité de la garnison, elle, porte toujours un `damage` entier — 0 est un **fait** — et une
 * `might` qui peut être `null` si le corpus ne connaît pas la carte, ce qui est le même aveu que
 * le moteur applique en refusant de la tuer.
 *
 * <a id="public"></a>
 * ## Un seul masquage, et la 107.3.f le nomme
 *
 * 107.1.d met les Battlefields et ce qui s'y trouve sur le **Board**, zone publique ; la 141.1.a.1
 * y met les unités des deux joueurs au même endroit. Tout ce champ est donc servi **identique aux
 * deux sièges**, comme `chain` (328) — `controller` et `contestedBy` suivent : la 190.2.b et la
 * 190.3 décrivent l'état d'un lieu que les deux joueurs regardent.
 *
 * <a id="la-facedown-zone"></a>
 * **`facedown` est la SEULE exception, et elle est portée par la RÈGLE** (task-134) :
 *
 * ```
 * 107.3.f. Facedown Zones are Public Zones, though facedown cards located there are Private.
 * ```
 *
 * La phrase coupe elle-même en deux, et le champ suit : `{count}` voyage aux **deux** sièges — `0`
 * est un fait, jamais une absence de réponse —, et `cards` n'est **posée que pour le siège qui
 * contrôle le lieu** (107.3.c le rend seul capable d'y cacher quoi que ce soit). Pour l'autre, la
 * clef est **ABSENTE** : « pas ta question », la stance du `detail` d'une défausse
 * (`.agent/routing.md`) et jamais un `null`, qui se lirait « on a regardé, il n'y a rien ».
 *
 * **La clef `facedown` elle-même est TOUJOURS présente** : « cette zone est vide » est une réponse,
 * et la 107.3.a en associe une à **chaque** Battlefield.
 *
 * **Le spectateur voyage donc jusqu'ici**, ce qui n'était pas le cas avant : `of()` prend un
 * `?int $forSeat` — `null` pour un spectateur, qui ne contrôle aucun lieu et ne voit donc aucune
 * carte cachée. C'est le **seul** argument de siège de cette classe, et le lecteur unique en est
 * `describeFacedown()`.
 *
 * **L'écran la rend** (`src/Plugin/Riftbound/.agent/plateau.md#la-case-hidden`) : un dos officiel par carte, `count`
 * servi, et la case du contrôleur devient cliquable quand une carte porte un `play:` dans ses `gestures`.
 *
 * **Le côté d'une unité se lit sur `controller` et jamais sur sa position** dans la liste : c'est
 * ce que `board.js` fait déjà, et une convention de position serait juste jusqu'au premier Combat.
 *
 * <a id="buffed"></a>
 * ## `buffed` est servi À CÔTÉ de `might`, et il ne la répète pas
 *
 * ```
 * 703. Each Buff individually contributes +1 Might to a Unit.
 * 704. Buffs are Game Objects and may be referenced, counted, or affected by other effects.
 * ```
 *
 * Un compteur de Buff vaut déjà +1 dans la `might` ci-dessus — le résolveur l'y applique
 * (`LayersResolver` `#buff`) — donc le champ ne sert pas à recomposer un total. Il sert à dire
 * qu'un **objet** est posé sur cette unité (704), ce qu'aucun nombre ne dit : deux unités à Might 4
 * dont l'une est buffée et l'autre non sont dans deux états différents que la 702.2.b, la 705 et
 * tout déclenchement qui écoute `unit_buffed` distinguent.
 *
 * **Il est PUBLIC comme le reste de ce champ** : un compteur est posé sur le Board (107.1.d), les
 * deux joueurs le voient sur la table, et la 704.1 rappelle que c'est un objet — pas une
 * information privée. Aucune branche par siège, comme partout ici (`#public`).
 *
 * <a id="stunned"></a>
 * ## `stunned` est le SIXIÈME état servi, et le premier qui pèse sur un nombre AILLEURS
 *
 * ```
 * 424.1.a. Stunned is a binary state. A Unit is Stunned or it isn't.
 * 424.1.b. A Stunned Unit does not contribute its might to damage in the combat damage step.
 * 424.1.c. A Stunned Unit must still have damage applied to it equal to, or greater than, its full
 *          might value to be killed.
 * 124.2.   A Game Object can have any of the following statuses (non-exhaustive): … Stunned …
 * ```
 *
 * **La `might` servie à côté reste ENTIÈRE**, et c'est le seul piège de ce champ : la 424.1.c
 * l'exige (« *its full might value to be killed* »), donc l'écran ne doit pas lire `stunned` comme
 * un « 0 ». Ce que le statut retire est la **contribution à la somme** de la 467.2.a/b, calculée
 * par `CombatProcess::totalMight()` `#stun-ne-compte-pas`, que ce payload ne sert pas — servir un
 * `might: 0` ici aurait affiché une unité qu'un seul dégât tue.
 *
 * **Il est PUBLIC comme le reste de ce champ** : la 424.1 stunne des Units « *on the Board* », zone
 * publique (107.1.d), et la 124.2 nomme Stunned parmi les statuses d'un Game Object. Aucune branche
 * par siège, comme partout ici (`#public`).
 *
 * **La clef est TOUJOURS présente**, `false` compris, comme `buffed`, `empowered` et `exhausted`.
 *
 * <a id="empowered"></a>
 * ## `empowered` est servi À CÔTÉ de `buffed`, et il ne dit PAS la même chose
 *
 * ```
 * 442.1.a. Empowered is a binary state. A Game Object is Empowered or it isn't.
 * 442.2.   "Empowered" is a state for Game Objects on the board that other game effects and
 *          abilities can reference.
 * ```
 *
 * Un compteur de Buff est un **objet** posé sur l'unité (704) et il vaut +1 dans la `might`
 * ci-dessus ; le statut Empowered n'est ni l'un ni l'autre — il ne pèse sur **aucun** nombre de ce
 * payload, et c'est précisément pour ça qu'il doit être servi : rien d'autre ne le dirait. Ce
 * qu'il change est ce qu'une carte **fait** (828.1.b.1, « *While I have the Empowered status, this
 * card gains …* »), donc deux unités identiques sur toutes les colonnes ne jouent pas pareil.
 *
 * **Il est PUBLIC comme le reste de ce champ** : la 442.2 le borne aux Game Objects « *on the
 * board* », zone publique (107.1.d). Aucune branche par siège, comme partout ici (`#public`).
 *
 * **La clef est TOUJOURS présente**, `false` compris, comme `buffed` et `exhausted` : ici « il ne
 * l'est pas » et « la question ne se pose pas » sont la même chose — la 442.1.a ne connaît que
 * deux états.
 *
 * <a id="pas-de-marqueur"></a>
 * ## Ce que la donnée permet et que le thème ne sait pas dessiner — remontée nommée
 *
 * Aucun composant du thème ne marque une unité **blessée** (`damage` non nul), ni une Might
 * modifiée, ni un compteur de Buff (`buffed`), ni le statut **Empowered** (442.1.a). Les quatre
 * sont servis quand même, parce que la
 * donnée est ce que cette task rend et que le rendu est une décision de design : l'inventer dans `app.css` est ce que `.agent/frontend.md`
 * interdit. C'est la remontée de la tranche 0, et elle est écrite dans `.agent/plateau.md`.
 */
final readonly class RiftboundBattlefieldView
{
    public function __construct(
        private RiftboundHandView $cards,
        private UnitMight $might,
        private PrintedCharacteristics $printed,
        // task-177 — ce qu'une unité porte, servi par la même source qu'à la Base
        // (`RiftboundUnitState` `#une-seule-source`).
        private RiftboundUnitState $state,
        // task-181 — la permission de lire les cartes cachées d'un autre (`#lire-par-permission`).
        private DelayedAbilityReader $delayed,
    ) {
    }

    /**
     * 194.3.a (task-159) — le Victory Score COURANT, servi par la projection : une passive de
     * Battlefield l'altère (`Aspirant's Climb`, {@see VictoryScore} `#le-score-courant`), donc la
     * piste de score se lit ici et jamais sur le nombre du Mode seul.
     */
    public function victoryScoreOf(Boardgame $board): int
    {
        return (new VictoryScore($this->printed))->of($board);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function of(Boardgame $board, ?int $forSeat = null): array
    {
        $battlefields = $board->battlefields();

        // Un seul lot pour TOUS les lieux et toute leur garnison — le motif que
        // `RiftboundHandView::resolve()` impose partout : c'est la boucle qui décide du nombre
        // d'allers en base, pas le nombre de battlefields du jour.
        $instances = [];
        foreach ($battlefields as $battlefield) {
            $instances[] = $battlefield->card;
            foreach ($battlefield->units->cards() as $unit) {
                $instances[] = $unit;
            }
        }

        $described = [];
        foreach ($this->cards->describe($instances) as $position => $card) {
            // 185 / 440.2 — un jeton synthétique sert les types de sa création (`RiftboundBaseView`
            // `#un-jeton-sur-le-plateau`).
            $card['types'] = RiftboundBaseView::typesOf($card, $instances[$position]);
            $described[$instances[$position]->instanceId] = $card;
        }

        $out = [];
        foreach ($battlefields as $index => $battlefield) {
            $out[] = [
                // Le rang, celui-là même que `PlayLocation` écrit (`battlefield:2`) et que
                // `RiftboundCardLocator::at()` compose. Servi plutôt que déduit de la position
                // dans le tableau : un écran qui compterait ses propres lignes redériverait ce
                // que le moteur nomme.
                'index' => $index,
                'card' => $this->describeCard($battlefield, $described),
                // 190.2.b — `null` est un état légal, « contrôlé par personne ».
                'controller' => $battlefield->controllerIndex(),
                // 190.3.a.1 / 466.2.c.1 — QUI conteste, et pas seulement « c'est contesté » : la
                // règle en fait l'Attacker d'un Combat, donc l'index est ce qui compte.
                'contestedBy' => $battlefield->contestedBy(),
                'units' => $this->describeUnits($board, $battlefield, $described),
                // 107.3.f — la ZONE est publique, sa carte est privée (`#la-facedown-zone`).
                'facedown' => $this->describeFacedown($battlefield, $forSeat, $this->looksAtFacedownCards($board, $forSeat)),
            ];
        }

        return $out;
    }

    /**
     * <a id="decrire-la-facedown-zone"></a>
     * **107.3.f — ce que la Facedown Zone de ce lieu dit, et à qui** (`#la-facedown-zone`).
     *
     * `count` est servi aux deux sièges, `cards` au seul contrôleur du lieu, et la clef `cards` est
     * **ABSENTE** pour l'autre. Chaque entrée porte l'identifiant de corpus et le tour d'arrivée
     * (811.1.b, schéma 1.50), privé au même titre que le premier.
     *
     * <a id="une-liste-et-non-une-carte"></a>
     * **Une LISTE, dans l'ordre de la zone, et non plus la seule première carte** (task-174) :
     * `Bandle Tree` porte l'occupation maximale à deux (107.3.b.1), et une clef `card` qui ne
     * décrivait que `$cards[0]` laissait la seconde carte cachée sans instance — donc sans geste,
     * injouable depuis l'écran alors que le moteur l'offre. La liste suit `count` : autant
     * d'entrées que de cartes, jamais un second champ qui répéterait la première.
     *
     * **Elle ne passe PAS par `RiftboundHandView::describe()`**, à la différence de tout le reste
     * de ce champ : cette lecture-là coûte un aller en base par lot, et la servir ici l'ajouterait
     * à **chaque** requête de partie pour une carte qu'aucun pixel ne rend
     * (`src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone`). Le jour où l'écran la dessinera, la décrire
     * demandera de la joindre au lot que `of()` construit déjà — pas une seconde requête.
     *
     * @return array<string, mixed>
     */
    private function describeFacedown(Battlefield $battlefield, ?int $forSeat, bool $permitted = false): array
    {
        $cards = $battlefield->facedownZone->cards();

        $facedown = ['count' => count($cards)];

        // 107.3.c — seul le contrôleur du lieu peut y cacher, donc lui seul a une carte à lire.
        // `null` pour un spectateur, qui n'en contrôle aucun. `#lire-par-permission` — sauf qu'une
        // carte en donne le droit à un autre siège pour le tour.
        if ($forSeat === null || ($battlefield->controllerIndex() !== $forSeat && !$permitted) || $cards === []) {
            return $facedown;
        }

        return [
            ...$facedown,
            'cards' => array_map(static fn ($card): array => [
                'instanceId' => $card->instanceId,
                'cardId' => $card->cardId,
                'hiddenAtTurn' => $card->hiddenAtTurn(),
            ], $cards),
        ];
    }

    /**
     * <a id="lire-par-permission"></a>
     * **128.4 / 129.4 — ce siège peut-il lire les cartes cachées d'un autre ce tour ?** (task-181,
     * `Scuttle Crab` : « *You can look at their facedown cards this turn* »). Une carte face cachée est
     * Private et seul son contrôleur la lit (128.4) ; la permission est une passive retardée posée sur
     * le siège de l'entrée ({@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction}
     * `#regarder-les-cartes-cachees`), qui ouvre `cards` pour lui sur CHAQUE Facedown Zone. « *their* »
     * (l'adversaire choisi) n'est pas porté par l'artefact ; en Duel il n'y a qu'un adversaire, donc
     * toute carte cachée qu'il ne contrôle pas est la sienne. Un spectateur n'en a jamais.
     */
    private function looksAtFacedownCards(Boardgame $board, ?int $forSeat): bool
    {
        if ($forSeat === null) {
            return false;
        }

        foreach ($board->delayedAbilities() as $entry) {
            if ($entry->controllerIndex === $forSeat && $this->delayed->read($entry)?->looksAtFacedownCards === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * Le carton du lieu — décrit comme une carte, avec les deux `null` de `#pas-une-unite`.
     *
     * @param array<string, array<string, mixed>> $described
     *
     * @return array<string, mixed>
     */
    private function describeCard(Battlefield $battlefield, array $described): array
    {
        $card = $described[$battlefield->card->instanceId] ?? [];

        return [
            ...$card,
            'damage' => null,
            'might' => null,
        ];
    }

    /**
     * 141.1.a.1 — les Units présentes ici, chacune avec ce qui bouge d'un état au suivant.
     *
     * @param array<string, array<string, mixed>> $described
     *
     * @return list<array<string, mixed>>
     */
    private function describeUnits(Boardgame $board, Battlefield $battlefield, array $described): array
    {
        $units = [];

        foreach ($battlefield->units->cards() as $unit) {
            // 435.1.b / 719.3 — une carte ATTACHÉE est au même endroit que son porteur, donc elle
            // est dans cette zone ; elle n'est pas une ligne de plus (`#attachments`).
            if ($unit->attachedToInstanceId() !== null) {
                continue;
            }

            $attachments = $this->describeAttachments($board, $unit, $described);
            $might = $this->might->of($board, $unit);

            $units[] = [
                ...($described[$unit->instanceId] ?? []),
                // 141.1.a.1 / 190 — à qui elle appartient, ce qui décide du côté du plateau où
                // l'écran la dessine. Jamais sa position dans cette liste (`#public`).
                'controller' => $unit->controllerIndex(),
                // 416.1.a — l'épuisement vit sur l'INSTANCE et non sur la carte, comme dans
                // `RiftboundBaseView::describe()`. Sans lui, une unité épuisée à un Battlefield
                // se dessinerait droite.
                'exhausted' => $unit->isExhausted(),
                // 142.4.b / 475-482 — la Might COURANTE, servie par le résolveur (`#might`).
                'might' => $might,
                // 143.1, 427/703 (`#buffed`), 142.4.b, 438.3 — `damage`, `buffed`, `buffs`,
                // `printedMight`, `mightCauses`, `prevent` : la même source qu'à la Base
                // (`RiftboundUnitState` `#une-seule-source`, task-177).
                ...$this->state->of($board, $unit, $might, $attachments),
                // 442.1.a / 442.2 — le statut Empowered (`#empowered`). Un booléen, parce que la
                // règle écrit « *binary state* ».
                'empowered' => $unit->isEmpowered(),
                // 424.1.a / 124.2 — le statut Stunned (`#stunned`). Un booléen, parce que la règle
                // écrit « *binary state* », et TOUJOURS servi : `false` est un fait.
                'stunned' => $unit->isStunned(),
                // 718 / 719 — ce qui lui est ATTACHÉ, décrit (`#attachments`).
                'attachments' => $attachments,
            ];
        }

        return $units;
    }

    /**
     * **718 / 719 — les cartes ATTACHÉES à cette unité**, décrites comme tout le reste.
     *
     * ```
     * 719.   A Top-Most Card is a card that has one or more cards linked to it through Attaching.
     * 435.1.b. …physically laying the Top-Most card on top of the other or others such that all
     *          Effect Texts and Might Bonuses are showing, but nothing else.
     * 718.5.e. Attached cards may have different Controllers from their Top-Most card.
     * ```
     *
     * <a id="attachments"></a>
     * ## Une carte attachée n'est PAS une ligne de plus de la garnison
     *
     * La 719.3 la met à la **même Location** que son porteur, donc elle est bel et bien dans
     * `$battlefield->units` — et un écran qui lirait cette zone à plat dessinerait deux cartes
     * côte à côte là où la 435.1.b en décrit une posée **sur** l'autre. `describeUnits()` la retire
     * donc de la liste et la range ici : une seule carte est rendue, avec ce qu'elle porte.
     *
     * C'est le même geste que `RiftboundCardLocator` fait pour une source de capacité — le serveur
     * dit **où** est une carte plutôt que de laisser le navigateur le déduire d'une zone.
     *
     * <a id="pas-de-might"></a>
     * ## Elle porte `mightBonus` et **pas** `might`, et la 137.3.b dit pourquoi
     *
     * Un Equipment est un Gear (150.4), donc il n'a **aucune** Might (`UnitMight` `#null`) et
     * `might` y vaudrait `null` sur toutes les lignes — une clef qui répète la même absence. Ce
     * qu'il a est un **Might Bonus** (137), c'est-à-dire le nombre que le porteur a déjà dans sa
     * `might` : servi ici pour dire **d'où** vient l'écart, jamais pour être additionné par
     * l'écran. C'est le précédent de `buffed`, mot pour mot — « le compteur vaut déjà +1 dans la
     * `might`, donc le champ dit qu'un objet est posé ».
     *
     * `null` reste « cette carte n'a pas de Might Bonus » et se distingue du `+0` de la 137.2
     * (`PrintedCharacteristics` `#bonus`) : un Gear non-Equipment attaché est un état que la 435
     * autorise, et lui prêter un `0` affirmerait qu'il en a un.
     *
     * **`controller` est servi et il n'est pas décoratif** : la 718.5.e autorise un attaché dont le
     * contrôleur diffère de celui du porteur, et la 718.5.f garantit qu'un changement de contrôle
     * de l'un ne touche pas l'autre. Le déduire du porteur serait faux dans le seul cas où la
     * question se pose.
     *
     * **Servi aux DEUX sièges**, comme le reste du champ : 107.1.d met les Battlefields sur le
     * Board, et la 435.1.b pose l'attache face visible. Il n'y a pas de branche par siège à
     * oublier parce qu'il n'y a rien à masquer.
     *
     * @param array<string, array<string, mixed>> $described
     *
     * @return list<array<string, mixed>>
     */
    private function describeAttachments(Boardgame $board, CardInstance $unit, array $described): array
    {
        $attachments = [];

        foreach ($board->attachedTo($unit->instanceId) as $attached) {
            $attachments[] = [
                // Déjà dans le lot : la 719.3 met l'attaché à la même Location, donc il est dans
                // `$battlefield->units` et `of()` l'a décrit avec le reste — aucun aller de plus.
                ...($described[$attached->instanceId] ?? []),
                // 718.5.e — le sien, jamais celui du porteur (`#attachments`).
                'controller' => $attached->controllerIndex(),
                // 416.1.a / 719.4 — « *The Exhausted and Ready state of the Top-Most card does not
                // affect nor change the status of the Attached cards* » : deux états distincts.
                'exhausted' => $attached->isExhausted(),
                // 137 — ce qu'il ajoute à la `might` du porteur, jamais une Might à lui
                // (`#pas-de-might`).
                'mightBonus' => $this->printed->mightBonusOf($attached),
            ];
        }

        return $attachments;
    }
}
