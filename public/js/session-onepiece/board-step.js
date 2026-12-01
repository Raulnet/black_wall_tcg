/*
 * LE LECTEUR DE PAS DU PLATEAU ONE PIECE, sa moitié PURE — one-piece E6/4.3 à E6/4.6, E6/4.8, E6/4.9, E6/4.13.
 * Éprouvé par `tests/js/unit/session-onepiece-step.test.js`, sans DOM.
 *
 * Un pas servi (`projection.step`, E5/4.6, `state.md#step`) devient une suite de TEMPS (`beats`), chacun une liste
 * d'appels de primitives joués ensemble ; les temps se jouent l'un après l'autre, dans l'ordre servi. `board-anim.js`
 * traduit chaque appel en une primitive du kit (`OpAnim`, `public/onepiece/ink-panel/op-anim.js`, non modifié) :
 *
 *   | mouvement servi                       | appel           | primitive du kit                       |
 *   |---------------------------------------|-----------------|----------------------------------------|
 *   | `move` d'une pile vers une zone posée | `enter`         | `enter` (la carte naît sur la pile)    |
 *   | `move` d'une zone posée vers une pile | `leave`         | `flip` si elle se retourne, `leave`    |
 *   | `move` d'une zone posée à une autre   | `move`          | `flip` si elle se retourne, `move`     |
 *   | `move` d'une pile à une pile          | `count`         | `count` des deux compteurs             |
 *   | `move` du deck au Trash (E6/4.13)     | `mill`          | `enter` de dos, `flip`, `leave`        |
 *   | `ko` (E5/4.20), son `don`, son `move` | `ko`            | `ko`, et ses DON!! rendues en même temps|
 *   | `reveal` (E5/4.20)                    | `reveal`        | `panel`, `enter`, puis `leave` rendue  |
 *   | `flip` (E5/4.20)                      | `flip`          | `flip` sur place                       |
 *   | `shuffle`                             | `shuffle`       | `shuffle`                              |
 *   | `designate`, `turn_order`             | `banner`        | `banner`                               |
 *   | `turn_start`                          | `banner`        | `banner` (« Game start » au tour 1)    |
 *   | `phase`                               | `phase`         | `phase`                                |
 *   | `don` (E5/4.8)                        | `don`           | `unbadge`, `enter`, `rest`, `count`    |
 *   | `don` donné, `active → given` (E5/4.10)| `don`           | `leave`, `badge`, `value`, `count`     |
 *   | `ready`                               | `ready`         | `rest`, en lot                         |
 *   | `no_draw`                             | `no_draw`       | `badge` sur le deck, puis `unbadge`    |
 *   | `expire` (E5/4.9)                     | `expire`        | `value` des puissances qui changent    |
 *   | `rest` (E5/4.13, 4.14)                | `rest`          | `rest`, en lot                         |
 *   | `attack` (E5/4.13, 4.14)              | `attack`        | `strike`, ou `redirect` si déjà posée  |
 *   | `move` de la main au Trash (E5/4.15)  | `present`       | `present`, `flip` si de dos, `leave`   |
 *   | `power` (E5/4.15)                     | `power`         | `value`, avec l'écart servi            |
 *   | (le combat servi, `battle.step`)      | `band`          | `phase`, `clash` ; `unstrike` à la fin |
 *   | `battle_step` (E5/5.2.2, E6/4.39)     | `band`          | `phase` à l'étape servie, une fois     |
 *   | `clash` (E5/4.16)                     | `clash`         | `clash`, puis `rebound` si l'attaque rate |
 *   | `move` de la Vie à la main ou au Trash| `life`          | `move` ou `leave`, `flip` si vue, `value`|
 *   | `move` de la Vie hors de toute zone   | `trigger`       | `present`, `flip`, `glow`              |
 *   | `move` d'hors de toute zone au Trash  | `release`       | `leave` du panneau « En jeu »          |
 *   | `move` d'hors de toute zone au terrain| `move`          | `move` du panneau « En jeu » (démo B7) |
 *   | (la carte payée d'un sixième, servie) | `shown`         | `present`, `flip` si de dos            |
 *   | `game_over` (E5/4.28)                 | `end`           | `play` du tampon, `refuse`, `banner`, `badge` |
 *   | `effect` (E5/4.19)                    | `effect`        | `panel`, `glow` ; `badge` « en attente »  |
 *   | `power` d'un effet (E5/4.21)          | `power`         | `value` avec l'écart, `panel` la durée  |
 *   | `cost` (E5/4.21, E6/4.14)             | `cost`          | `value` de la pastille, ou `badge`     |
 *   | `mark` (E5/4.21, E6/4.14)             | `mark`          | `badge` sur la carte ou le joueur      |
 *   | `expire` d'une marque, d'un coût      | `expire`        | `unbadge`, `value`                     |
 *   | (les effets en file, servis)          | `waiting`       | `badge` « en attente »                 |
 *   | `replace` (E5/4.27, E6/4.21)          | `replace`       | le fait remplacé à mi-course, qui revient |
 *   | `prevent` (E5/4.27, E6/4.21)          | `prevent`       | `badge` bouclier si absent, `deflect`  |
 *
 * Les piles sont le deck et la Défausse (`PILES`) : une carte y entre et en sort sans place dessinée. Les mouvements
 * qui se suivent avec le même trajet (ou les mélanges qui se suivent) forment UN temps : les deux mélanges du rang 1
 * se jouent ensemble, les deux mains de départ aussi, chaque carte décalée de son rang dans son siège (`index`).
 *
 * LA VIE a sa cadence (E6/4.4, ligne 1.8) : le serveur sert les cartes d'un siège puis celles de l'autre ; l'écran les
 * apparie par leur rang dans leur siège, un temps par paire — une carte à la fois, les deux sièges ensemble (les deux
 * Vies peuvent différer : 5 et 4, le dernier temps n'a qu'une carte) —, puis un temps `score` pose le score de la
 * gouttière, au nombre que l'état reçu SERT. Au début d'un tour, `ready` et les DON!! qui se redressent ne font qu'un
 * temps : « tout se redresse, en lot » (ligne 2.3).
 *
 * LA FIN D'UN TOUR (E6/4.5, lignes 2.8 et 2.9) : `expire` fait un temps à lui, un par mouvement servi — « en lot par
 * siège » ; le siège servi est celui de l'EFFET, les cartes nommées peuvent être de l'un ou l'autre terrain (E5/4.9,
 * question 1). Chaque carte y porte la puissance que l'état reçu SERT (`derived.power`) : c'est la primitive qui la
 * compare à celle qu'elle affiche, et ne joue rien quand elles sont égales (un mot-clef qui retombe ne change aucune
 * puissance : la pose suffit).
 *
 * DONNER DES DON!! (E6/4.6, lignes 3.9 et 3.10) : un mouvement `don {active → given}` est un temps ; il y porte ce que
 * l'état reçu SERT de la carte qui reçoit — son nombre de DON!! données (`total`, la languette) et sa puissance
 * (`power`) —, jamais un bonus compté ici.
 *
 * JOUER UN PERSONNAGE (E6/4.7, lignes 3.1 et 3.4) : le fait `play_card` sert `don {active → rested}` — le paiement, un
 * temps : les DON!! s'épuisent en lot puis glissent vers les épuisées — puis `move {hand → character}`, un temps : la
 * carte va à son emplacement et la marque « Played this turn » se pose (`played`, lu sur `arrived`). Chez l'adversaire,
 * la carte part de dos et se retourne (`revealed`). UN LIEU (E6/4.11, lignes 3.6 et 3.7) passe par les mêmes
 * primitives : le paiement, l'ancien Lieu au Trash par un simple trajet (`stage → trash`, `leave`), PUIS la pose
 * (`hand → stage`, sa marque). LE SIXIÈME PERSONNAGE (ligne 3.5) écrit deux rangs : le `play_card` ne sert que son
 * paiement, la carte restant en main sous la demande `discard_character` ; le fait `discard_character` sert les
 * DON!! de la carte défaussée (`given → rested`), son départ au Trash — un `leave`, JAMAIS le `ko` : il n'y a pas de
 * `clash` dans ce rang —, puis la pose de la carte payée (`hand → character`). ENTRE LES DEUX (E6/4.31, ADR 0429) : le
 * rang du paiement finit par un temps `shown` que le pas ne sert pas — la demande `discard_character` reçue, servie aux
 * deux sièges (E5/4.31), nomme une carte de la main que l'écran montre au panneau « En jeu » (`present`), retournée chez
 * l'adversaire, sa place servie (`at`) disant laquelle part ; la pose du rang suivant la prend au panneau. Ce n'est pas
 * un mouvement inventé : l'état reçu la montre au panneau, le temps n'en est que le trajet.
 *
 * UN ÉVÉNEMENT (E6/4.19, lignes 3.8 et 4.9) : son fait — `play_card` en phase Principale, `counter` à l'étape de
 * Contre — sert le paiement (`don {active → rested}`) puis UN `move {hand → trash}`, `revealed` pour l'autre siège
 * (E5/4.25) : la carte passe par « En jeu » (`present`, comme le Contre d'un Personnage), s'y retourne chez
 * l'adversaire, puis part au Trash. L'état l'y pose au rang du fait, avant son effet : il n'y a ni lieu `shown` ni
 * place `outside`. Son effet se résout au rang imposé suivant — `partial` s'il applique quelque chose (posé sans
 * voyage), servi VIDE et sans `partial` s'il n'applique rien : ce rang ne donne aucun appel, seule la pose le rend.
 *
 * ÊTRE ATTAQUÉ (E6/4.8, lignes 4.1, 4.2, 4.5, 4.8) : `rest` épuise des cartes du terrain (l'attaquant, le bloqueur), un
 * temps ; `attack` trace la flèche de l'attaquant à sa cible, ou la redirige quand une flèche est déjà posée (le
 * blocage) ; une carte de la main qui part au Trash (le Contre d'un Personnage, `move {hand → trash}`) passe par
 * « En jeu », s'y retourne si elle était de dos (`revealed`), puis part au Trash (`present`) ; `power` fait monter la
 * puissance SERVIE de la carte qui reçoit, avec l'écart servi (`amount`). Tout pas joué pendant un combat finit par un
 * temps `band` — la bande du combat (l'étape servie, `battle.step`, en suffixe de la phase, et le combat compact), que
 * la primitive ne joue que si l'écran ne la montre pas déjà ; le rang qui finit le combat (`clash`, ou la partie
 * finie) la referme, flèche rétractée.
 *
 * L'ÉTAPE DU COMBAT FRANCHIE (E6/4.39, E5/5.2.2, `state.md#etape-du-combat`) : un rang imposé qui passe de l'Attaque
 * au Blocage ou au Contre, ou du Blocage au Contre, sert `battle_step {step, from}`, le dernier de ses mouvements. Il
 * ne donne pas d'appel à sa place : c'est la bande de fin de pas qui le joue, à l'étape qu'il SERT (`step`), une
 * seule fois — jamais une seconde bande lue dans `battle.step` pour le même rang. Les mouvements de l'effet qui
 * s'ouvre, se clôt ou laisse son issue dans l'étape quittée (`effect`, `power`, la pioche `move {deck → hand}`) se
 * jouent avant, par leurs genres : le rang n'est plus `partial`.
 *
 * LE COMBAT ET SON EFFET DANS UN MÊME RANG (E6/4.40, E5/5.2.3, `state.md#fin-du-combat-et-effet`) : l'écran joue
 * l'ordre servi — l'effet de la fenêtre d'attaque avant le `clash`, l'`effect` d'un `[En cas de KO]` en tête du rang,
 * ses cartes après le K.O. Un combat GARDÉ à l'étape de Fin (l'effet que son K.O. ouvre attend sa cible) finit son
 * rang par la bande à l'étape servie, `end` ; la flèche, dont la cible vient d'être mise K.O. dans ce rang, s'y
 * rétracte d'abord (`retract`, démo B6) ; le rang qui lève le combat ne rejoue aucun choc.
 *
 * L'ÉVÉNEMENT ET LE COÛT DE SON EFFET (E6/4.40, E5/5.2.4) : un fait `play_card` ou `counter` d'Événement sert le
 * paiement, l'Événement, puis le coût de son effet. La carte du fait est le PREMIER `move {hand → trash}` servi
 * (`factCard()`) : elle seule passe par « En jeu » ; une seconde carte de la main au Trash (le coût d'OP06-115) part
 * après elle par un simple départ, retournée en route chez l'adversaire. Les DON!! renvoyées au deck DON!! (`DON!! −X`)
 * sont des `don` vers `don_deck`, joués par leur route.
 *
 * LES RANGS AUTOUR D'UN REMPLACEMENT ET D'UN `[DÉCLENCHEMENT]` (E6/4.41, E5/5.2.5, E5/5.2.6) : le rang qui pose la
 * demande d'un remplacement ne sert que `clash` — son verdict dit « touché » sans compter de Vie, la bande reste à
 * l'étape servie et la flèche tracée jusqu'au rang qui lève le combat ; au rang qui sert le K.O. après un refus, la
 * bande déjà à la Fin ne se réécrit pas mais la flèche s'y rétracte. L'effet d'un `[Déclenchement]` activé joue ses
 * mouvements, puis sa carte quitte le panneau « En jeu » : pour le Trash (`release`), ou pour son emplacement quand
 * l'effet la joue (« Play this card », `move`, démo B7).
 *
 * LE DÉGÂT ET LA FIN DU COMBAT (E6/4.9, lignes 4.11 à 4.14 et 4.21) : `clash` est un temps — les deux puissances
 * SERVIES entrent, le signe et le verdict que l'issue servie (`won`) nomme ; ratée, la valeur de l'attaquant rebondit.
 * Chaque carte de Vie prise (`life → hand`, `life → trash` sous `[Exil]`) est un temps à elle, dans l'ordre servi —
 * deux sous `[Double attaque]` —, puis un temps `score` pose le score de la gouttière au nombre SERVI ; le dessus de la
 * Vie est sa première carte (l'indice 0 de la zone servie), retournée à l'arrivée quand le siège la voit (`reveal`,
 * son numéro lu dans l'état reçu), restée de dos sinon. Le K.O. est le `ko` SERVI (E5/4.16, E5/4.20 ; depuis la
 * 4.13, le `clash` du rang ne le devine plus) ; ses DON!! (`don {given → rested}`) reviennent PENDANT le tampon (démo
 * B13, 5.3.9) — `board-moved.js`. La flèche
 * se rétracte (`band` sans combat) AVANT les `expire` « pendant ce combat », comme les démos B5 et B6, puis les bonus
 * retombent ; un rang sans `expire` (la partie finie, `battle` resté à `end`) la rétracte en dernier.
 *
 * LE `[DÉCLENCHEMENT]` (E6/4.20, lignes 4.17 à 4.19, démos B7 et B7b) : la carte de Vie demandée reste sur le dessus
 * de la Vie pendant la demande (E5/4.26), si bien que le rang qui la pose (A) ne sert que `clash` — un rang COUPÉ. Son
 * verdict dit quand même le dégât : le combat gagné contre un Leader, resté à l'étape de Dégât sans remplacement, a
 * pris `n` cartes de Vie — celles servies, celle qui attend sa réponse, et `battle.damages` qui restent. Activé (B),
 * la carte va de la Vie au panneau « En jeu » et s'y retourne (`trigger`), puis le score ; une fois son effet fini, elle
 * part du panneau au Trash (`release`), après les mouvements de l'effet (E5/5.2.6) ; jouée par son effet (« Play this
 * card »), elle va du panneau à son emplacement (`move`, démo B7). Refusé, c'est un
 * `life` (la 4.9). LE SECRET : chez l'adversaire, les trois rangs d'un refus jouent la suite exacte d'un dégât simple —
 * `clash`, `life`, `score`, la flèche, les `expire` — parce que le lecteur reçoit le plateau d'avant (`before`) : une
 * bande déjà montrée n'est pas rejouée, et un combat levé sans `clash` (le rang C) rétracte sa flèche avant les `expire`,
 * comme le rang d'un dégât simple.
 *
 * LA FIN DE PARTIE (E6/4.22, lignes 7.1 à 7.8, démos B10 à B10d) : `game_over`, le dernier mouvement du rang qui finit
 * la partie, est un temps `end` à lui — le tampon « KO! » sur le Leader battu sans Vie et le deck vide qui secoue,
 * puis la bannière qui reste, puis la marque de chaque côté perdant (`board-end.js`). Il se joue aussi dans un rang
 * `partial` (le coup final parti de l'étape d'Attaque, E5/4.28). Au coup final, la flèche se rétracte (`band` sans
 * combat) AVANT ce temps, comme la démo B10 (`unstrike`, puis le tampon). LE TOUR SUPPLÉMENTAIRE (7.6) : un
 * `turn_start` servi avec `extra: true` donne la variante de la bannière de tour, « Extra turn ».
 *
 * L'EFFET (E6/4.12, lignes 4.3, 4.4, 4.7, 5.2.2, 5.2.3, 6.13, démos B2, B6, B17) : un mouvement `effect` est un
 * temps à lui (`board-effect.js`) — la carte montrée au panneau « En jeu » avec sa fenêtre, illuminée selon son issue,
 * « Condition not met: nothing happens » quand la ligne neuve du rang est `effect.nothing` —, dans l'ordre servi : le
 * `[Jouée]` après l'arrivée, le `[En cas de KO]` avant le départ. Il se joue aussi dans un rang `partial` : ce n'est pas
 * un trajet. Les cartes qu'un effet en file marque « en attente » dans l'état reçu, et pas dans le plateau d'avant, la
 * reçoivent dans un dernier temps `waiting` (6.12, démo B9).
 *
 * LES CARTES DÉPLACÉES PAR UN EFFET (E6/4.13, lignes 5.1.1 à 5.4.7, démos B13, B15, B16) : un rang imposé sert ses
 * cartes dans l'ordre d'`EffectCards` (E5/4.20) — `board-moved.js` regroupe le `ko` et ce qu'il emporte, traduit
 * `reveal`, `flip` et le deck qui part au Trash (`mill`) ; chaque trajet reste celui de la table, avec ce que le serveur
 * sert à l'arrivée (`rested`, `position`). Une carte défaussée de la main par un effet part au Trash sans passer par
 * « En jeu » (5.1.3 : le panneau reste au Contre et à l'Événement) ; une carte qui entre dans la main adverse s'y
 * retourne ; une carte qui arrive sur le terrain depuis la Vie ou le Trash porte « Played this turn » comme depuis la
 * main.
 *
 * LES VALEURS, LES MARQUES ET LES DURÉES (E6/4.14, lignes 2.9, 3.12, 5.2.7 à 5.2.17, 8.4, démos B3, B4, B9, B15) :
 * `power`, `cost` et `mark` sont des temps à eux, dans l'ordre servi (`board-values.js`) ; `mark` se joue aussi dans un
 * rang `partial` (le `[Une fois par tour]` utilisé y est servi, ADR 0456 point 5) : ce n'est pas un trajet. Un
 * `expire` dit par son `modifies` ce qui retombe, sur des cartes ou sur un joueur.
 *
 * LES REMPLACEMENTS ET LA PROTECTION QUI JOUE (E6/4.21, lignes 5.2.15 et 5.2.18, `board-replace.js`) : `replace` est
 * un temps à lui, après l'`effect` qui remplace et avant les mouvements de son action — le fait remplacé, lu dans le
 * plateau d'AVANT, part à mi-course et revient, puis la suite servie se joue par ses genres. `prevent` est un temps à
 * lui après le `clash` : le bouclier de la carte encaisse, et le verdict du choc dit « Protected » au lieu de « Hit ».
 *
 * Il ne DÉCIDE rien (`.agent/plateau.md`) : aucun mouvement inventé, aucun retiré, sauf ceux d'un pas `partial` —
 * la différence de deux états, sans ordre garanti — dont l'écran ne joue que les bannières et la phase ; ses cartes
 * se posent sans voyager. Un genre connu mais pas encore joué (`KNOWN_UNPLAYED`) ne donne aucun appel ; tout autre
 * genre de mouvement inconnu lève (`unknown_move:…`) : `playStep()` l'écrit en console et
 * pose l'état sans animation. Le dernier appel d'un pas est TOUJOURS `pose` : l'état reçu, dessiné par le rendu de la
 * 4.2 — c'est ce qui rend l'écran après une animation égal au rendu direct du même état.
 */

import { PHASES } from './board-read.js';
import { waitingShown } from './board-discard.js';
import { GAME_OVER, endCall } from './board-end.js';
import { EFFECT, effectCall, waitingCall } from './board-effect.js';
import { FLIP, KO, REVEAL, flipCall, groupsOf, koCall, landed, millCall, returningOf, revealCall } from
    './board-moved.js';
import { CHOOSE, chooseCall } from './board-request.js';
import { PREVENT, REPLACE, preventCall, replaceCall } from './board-replace.js';
import { COST, MARK, costCall, expiring, expiringCard, lastingOf, markCall } from './board-values.js';

/** L'étape du combat franchie (E5/5.2.2, ADR 0477) : jouée par la bande de fin de pas (`bandOf()`), à l'étape servie. */
export const BATTLE_STEP = 'battle_step';

export const MOVE_KINDS = ['move', 'shuffle', 'designate', 'turn_order', 'turn_start', 'phase', 'don', 'ready',
    'no_draw', 'expire', 'rest', 'attack', 'power', 'clash', GAME_OVER, EFFECT, KO, REVEAL, FLIP, COST, MARK, CHOOSE, REPLACE,
    PREVENT, BATTLE_STEP];

/**
 * Les genres que le serveur sert et que l'écran CONNAÎT sans les jouer encore : un mouvement de ces genres ne lève
 * pas et ne donne aucun appel — son rang est posé par le rendu direct, comme les cartes d'un pas `partial`. Chacun
 * quitte cette liste pour `MOVE_KINDS` quand sa fiche d'écran le joue — `rest`, `attack` et `power` l'ont quittée à la
 * 4.8, `clash` à la 4.9, `game_over` (E5/4.28) à la 4.22, `effect` (E5/4.19) à la 4.12, `choose` (E5/4.23) à la 4.16
 * —, `ko`, `reveal` et `flip` (E5/4.20) à la 4.13, `cost` et `mark` (E5/4.21) à la 4.14. La liste est vide : tout
 * genre inconnu lève `unknown_move:…`.
 */
export const KNOWN_UNPLAYED = [];


/**
 * La place hors de toute zone (`outside`, 10.1.5.3, E5/4.26) : la carte de Vie d'un `[Déclenchement]` activé, montrée
 * dans le panneau « En jeu » (E6/4.20). Elle y entre depuis la Vie (`trigger`) et en sort pour le Trash (`release`),
 * ou pour le terrain quand son effet la joue (« Play this card », E5/5.2.6, E6/4.41) : du panneau à son emplacement par
 * un trajet (`move`, démo B7), « Played this turn » à l'arrivée. Toute autre route ne donne aucun appel.
 */
export const OUTSIDE = 'outside';

/** Les zones où une carte jouée depuis la main porte la marque « Played this turn » à son arrivée (E6/4.7). */
const PLAYED_INTO = ['character', 'stage'];

export const PILES = ['deck', 'trash'];

/**
 * @param {object|null} step le pas lu par `readStep()`
 * @param {object} after le modèle de plateau du rang reçu (`readBoard()`), où une carte vue se lit par son identité
 * @param {number} viewer le siège en bas
 * @param {object|null} before le modèle du plateau posé avant ce rang (E6/4.20) : la bande déjà montrée ne se rejoue
 *        pas, un combat levé sans `clash` rétracte sa flèche ; `null`, la bande ne se lit que dans le rang reçu
 * @param {Array<object>} lines les lignes neuves du journal (E6/4.12 : l'effet exécuté qui n'a rien changé)
 * @returns {Array<Array<object>>} les temps, chacun une liste d'appels
 */
export function planStep(step, after, viewer, before = null, lines = []) {
    const calls = [];
    const moves = step?.moves ?? [];
    const { absorbed, groups } = groupsOf(moves, step?.kind ?? null);
    for (const [at, move] of moves.entries()) {
        if (KNOWN_UNPLAYED.includes(move.kind) || absorbed.has(at)) {
            continue;
        }
        if (!MOVE_KINDS.includes(move.kind)) {
            throw new Error(`unknown_move:${move.kind}`);
        }
        const call = moveCall(move, groups.get(at) ?? null, { after, before }, viewer, step, lines);
        if (call !== null && !(step.partial && (isCard(call) || call.op === 'expire'))) {
            calls.push(call);
        }
    }
    const fx = waitingCall(after, before, calls);
    const planned = waited(scored(paced(beats(fx ? [...calls, fx] : calls), after), after), step, after, before);
    const band = bandOf(step, after, before);
    if (band === null) {
        return planned;
    }
    // La flèche se rétracte avant les bonus qui retombent (E6/4.9) et avant la fin de partie (E6/4.22, démo B10).
    const expiring = band.battle === null
        ? planned.findIndex((beat) => beat.some((call) => call.op === 'expire' || call.op === 'end')) : -1;

    return expiring < 0 ? [...planned, [band]]
        : [...planned.slice(0, expiring), [band], ...planned.slice(expiring)];
}

/**
 * L'appel d'un mouvement servi ; un départ du terrain qui emporte le `don` de ses DON!! (E6/4.13, 5.3.9) le porte en
 * `returning`, joué en même temps que lui.
 */
function moveCall(move, group, { after, before }, viewer, step, lines) {
    if (move.kind === REPLACE) {
        return replaceCall(move, numberOf(after, move.card), before);
    }
    if (move.kind === PREVENT) {
        return preventCall(move, numberOf(after, move.card));
    }
    if (move.kind === EFFECT) {
        return effectCall(move, numberOf(after, move.card), lines, step.sequence);
    }
    if (move.kind === KO) {
        return koCall(move, group);
    }
    if (move.kind === REVEAL) {
        return revealCall(move, group, viewer);
    }
    if (move.kind === BATTLE_STEP) {
        // L'étape franchie n'a pas d'appel à sa place : la bande de fin de pas la joue (`bandOf()`), une seule fois.
        return null;
    }
    if (move.kind === CHOOSE) {
        // La réponse à une demande d'effet (E6/4.16) : celle de l'adversaire s'enfonce, celle du joueur l'a été au clic.
        return chooseCall(move, viewer);
    }
    const call = callOf(move, after, viewer, step);

    return call !== null && group?.don ? { ...call, returning: returningOf(group.don) } : call;
}

/**
 * La carte payée d'un sixième Personnage portée au panneau (E6/4.31) : un temps `shown` à la fin du rang dont l'état
 * reçu la montre et que le plateau d'avant ne montrait pas ; posé sans voyage dans un pas `partial`.
 */
function waited(planned, step, after, before) {
    const shown = waitingShown(after);
    if (!shown || step?.partial || waitingShown(before)?.card.id === shown.card.id) {
        return planned;
    }

    return [...planned, [{ op: 'shown', seat: shown.seat, card: { id: shown.card.id, number: shown.card.number,
        at: shown.at }, from: { seat: shown.seat, zone: 'hand' }, index: 0 }]];
}

/**
 * La bande du combat à la fin du pas (E6/4.8) : l'étape servie tant que le combat l'est (et que la partie ne l'est pas,
 * `battleShown()`) ; `battle: null` dans le rang qui le finit (`clash`) ou qui finit la partie pendant un combat
 * (`battle` resté à `end`) ; sinon rien. Un `battle_step` servi (E6/4.39) donne l'étape de la bande : celle qu'il
 * nomme, jouée même quand le plateau d'avant montre déjà ce combat — l'étape a changé.
 */
function bandOf(step, after, before = null) {
    const crossed = (step?.moves ?? []).findLast((move) => move.kind === BATTLE_STEP);
    if (crossed && after?.battle && !after.outcome) {
        const { attacker, target } = after.battle;

        return { op: 'band', battle: { step: crossed.step, attacker, target }, index: 0 };
    }
    if (after?.battle && !after.outcome) {
        const { step: at, attacker, target } = after.battle;
        const shown = before?.battle && !before.outcome ? before.battle : null;
        const same = (battle) => battle.attacker === attacker && battle.target === target;
        // Le combat gardé (à la Fin, E6/4.40) dont la cible est mise K.O. dans ce rang : la flèche n'a plus de cible,
        // elle se rétracte après le K.O. (démo B6) au lieu d'être coupée par la pose.
        const retract = (step?.moves ?? []).some((move) => move.kind === KO && move.card === target);
        if (shown && shown.step === at && same(shown)) {
            // La même bande est déjà à l'écran (E6/4.20) : rien à écrire — sauf la flèche d'une cible mise K.O. dans
            // ce rang, le combat restant à la Fin (le K.O. que le refus d'un remplacement laisse partir, E6/4.41).
            return retract ? { op: 'band', battle: { step: at, attacker, target }, retract, index: 0 } : null;
        }
        if (shown && at === 'damage' && same(shown) && (step?.moves ?? []).some((move) => move.kind === 'clash')) {
            // Le rang coupé par un `[Déclenchement]` : la comparaison a écrit l'étape de Dégât, la bande est posée.
            return null;
        }

        return { op: 'band', battle: { step: at, attacker, target }, ...(retract ? { retract } : {}), index: 0 };
    }
    if (after?.battle || (step?.moves ?? []).some((move) => move.kind === 'clash')
        || (before?.battle && !before.outcome)) {
        return { op: 'band', battle: null, index: 0 };
    }

    return null;
}

function callOf(move, after, viewer, step = null) {
    switch (move.kind) {
        case 'clash':
            return clashCall(move, after, step);
        case GAME_OVER:
            return endCall(move, after);
        case 'rest':
            return { op: 'rest', seat: move.seat, cards: move.cards };
        case 'attack':
            return { op: 'attack', attacker: move.attacker, target: move.target };
        case 'power':
            return powerCall(move, after, step);
        case COST:
            return { ...costCall(move, costOf(after, move.card), lastingOf(after, move.card)),
                number: move.hidden ? null : numberOf(after, move.card) };
        case MARK:
            return { ...markCall(move, after), numbers: move.cards.map((id) => numberOf(after, id)) };
        case 'shuffle':
            return { op: 'shuffle', seat: move.seat, zone: move.zone };
        case 'designate':
            return { op: 'banner', key: move.seat === viewer ? 'banner.designated_mine' : 'banner.designated_theirs' };
        case 'turn_order':
            return { op: 'banner', key: move.first === viewer ? 'banner.first_mine' : 'banner.second_mine' };
        case 'turn_start':
            return turnBanner(move, after, viewer);
        case 'phase':
            return { op: 'phase', phase: move.phase, at: PHASES.indexOf(move.phase) };
        case 'don':
            return donCall(move, after);
        case 'ready':
            return { op: 'ready', seat: move.seat, cards: move.cards };
        case 'no_draw':
            return { op: 'no_draw', seat: move.seat };
        case 'expire':
            return expireCall(move, after);
        case FLIP:
            return flipCall(move, numberOf(after, move.card));
        default:
            return cardCall(move, after, viewer, step);
    }
}

/**
 * Une puissance servie (E5/4.15) ; posée par un effet (E5/4.21, E6/4.14), elle porte aussi sa base fixée, sa durée, ce
 * qui dure sur la carte et le numéro de la carte (le panneau la nomme). Le Contre d'un Personnage (E6/4.8) garde sa
 * carte au panneau : `quiet`, la valeur s'y pose sans le reprendre.
 */
function powerCall(move, after, step) {
    const call = { op: 'power', seat: move.seat, card: move.card, amount: move.amount,
        power: powerOf(after, move.card) };
    if (move.until === null && move.set === null) {
        return call;
    }

    return { ...call, set: move.set, until: move.until, modifies: 'power', number: numberOf(after, move.card),
        lasting: lastingOf(after, move.card), quiet: step?.kind === 'counter' };
}

/**
 * Un `expire` (E5/4.9) : la puissance que l'état reçu sert à chaque carte ; coupé par ce qui tombe (E5/4.21, ADR 0456
 * point 6), il dit aussi `modifies` et le joueur visé, et chaque carte ce qu'elle garde (E6/4.14, `board-values.js`).
 */
function expireCall(move, after) {
    if (move.modifies === null && move.player === null) {
        return { op: 'expire', seat: move.seat, cards: move.cards.map((id) => ({ id, power: powerOf(after, id) })) };
    }

    return { op: 'expire', seat: move.seat, ...expiring(move, after),
        cards: move.cards.map((id) => ({ id, power: powerOf(after, id), cost: costOf(after, id),
            ...expiringCard(after, id) })) };
}

/**
 * La comparaison (E5/4.16, ligne 4.11) : les deux puissances et l'issue SERVIES, recopiées ; les deux cartes nommées par
 * leur numéro lu dans l'état reçu (la carte K.O. y est au Trash). Le verdict dit ce que le rang sert après : rien
 * (ratée), le K.O., les cartes de Vie prises (leur nombre de mouvements), le coup final (la partie finie), sinon
 * « touché » — un `[Déclenchement]` qui coupe le rang, un remplacement. Rien n'est comparé ici.
 */
function clashCall(move, after, step) {
    const moves = step?.moves ?? [];
    const lives = moves.filter((one) => one.kind === 'move' && one.from.zone === 'life'
        && ['hand', 'trash', OUTSIDE].includes(one.to.zone)).length;
    const waiting = cutDamages(move, after);
    let verdict = { key: 'clash.hit', holes: {} };
    if (move.won === false) {
        verdict = { key: 'clash.failed', holes: {} };
    } else if (after?.outcome) {
        verdict = { key: 'clash.final', holes: {} };
    } else if (moves.some((one) => one.kind === PREVENT && one.card === move.target)) {
        // La protection qui joue (E6/4.21, 5.2.15) : le K.O. de la cible échoue, servi par son `prevent`.
        verdict = { key: 'clash.protected', holes: {} };
    } else if (moves.some((one) => one.kind === KO)) {
        verdict = { key: 'clash.ko', holes: {} };
    } else if (lives + waiting > 0) {
        verdict = { key: 'clash.damage', holes: { count: lives + waiting } };
    }

    return { op: 'clash', attacker: { id: move.attacker, number: numberOf(after, move.attacker) },
        target: { id: move.target, number: numberOf(after, move.target) }, attack: move.attack,
        defense: move.defense, won: move.won, verdict };
}

/**
 * Les dégâts d'un rang COUPÉ (E6/4.20) : le combat gagné contre un Leader reste à l'étape de Dégât, sans remplacement —
 * une carte de Vie attend la réponse à son `[Déclenchement]` (E5/4.26) —, donc elle et les `battle.damages` restants ;
 * 0 sinon. Des valeurs servies lues, aucune règle rejouée : à l'adversaire, la demande n'est pas servie.
 */
function cutDamages(move, after) {
    const battle = after?.battle;
    const leader = (after?.seats ?? []).some((seat) => seat.leader?.id === move.target);
    if (move.won !== true || after?.outcome || !leader || battle?.step !== 'damage' || battle.replacement !== null
        || battle.attacker !== move.attacker || battle.target !== move.target) {
        return 0;
    }

    return 1 + battle.damages;
}

/**
 * Un mouvement `don` ; donné à une carte, ou rendu au deck DON!! depuis une carte (`DON!! −X`, E6/4.15), il porte ce
 * que l'état reçu sert d'elle : sa languette, sa puissance.
 */
function donCall(move, after) {
    const call = { op: 'don', seat: move.seat, count: move.count ?? 0, from: move.from.zone, to: move.to.zone,
        card: move.card };
    if (move.to.zone !== 'given' && !(move.from.zone === 'given' && move.to.zone === 'don_deck')) {
        return call;
    }

    return { ...call, total: donOf(after, move.card), power: powerOf(after, move.card) };
}

/**
 * Le début d'un tour : la bannière parle au joueur (« Your turn », « Opponent's turn », écart 2 de la fiche 4.4), et
 * le premier tour est le début de partie (ligne 1.10). `gutter` dit à la gouttière le tour et à qui, avant la pose.
 */
function turnBanner(move, after, viewer) {
    const whose = move.seat === viewer ? 'mine' : 'theirs';
    const first = move.seat === after.firstPlayer ? '_first' : '';
    const gutter = { turn: move.turn, seat: move.seat, who: `turn.${whose}${first}` };
    if (move.turn === 1) {
        return { op: 'banner', key: 'banner.game_start', sub: `banner.start_${whose}`, subHoles: { turn: 1 }, gutter };
    }
    if (move.extra === true) {
        // Le tour supplémentaire (E5/4.28, ligne 7.6) : la variante de la bannière de tour.
        return { op: 'banner', key: 'banner.extra_turn', sub: `banner.start_${whose}`, subHoles: { turn: move.turn },
            gutter };
    }

    return { op: 'banner', key: 'turn.number', holes: { turn: move.turn }, sub: `banner.turn_${whose}`, gutter };
}

/**
 * Un `move` : le trajet décide de la primitive, la carte est nommée comme le siège la voit. Une carte que le mouvement
 * RÉVÈLE (`revealed`, le Personnage joué depuis la main adverse, E5/4.12) part de dos de sa place servie (`at`, le rang
 * que son nom de place porte) et se retourne à l'arrivée (`reveal`, son numéro lu dans l'état reçu) ; une carte jouée
 * de la main vers la zone de Personnage ou de Lieu porte `played` si l'état reçu la dit arrivée pendant ce tour.
 */
function cardCall(move, after, viewer, step = null) {
    const call = routeCall(move, after, viewer, step);

    return call === null ? null : landed(call, move);
}

function routeCall(move, after, viewer, step) {
    if (move.from.zone === 'life' && move.to.zone === OUTSIDE) {
        return triggerCall(move, after);
    }
    if (move.from.zone === OUTSIDE && move.to.zone === 'trash') {
        return { op: 'release', card: { id: move.card, number: numberOf(after, move.card) }, from: move.from,
            to: move.to };
    }
    if (move.from.zone === OUTSIDE && PLAYED_INTO.includes(move.to.zone)) {
        // « Play this card » (E6/4.41) : la carte, publique, quitte le panneau pour son emplacement.
        return played({ op: 'move', card: { id: move.card, hidden: false }, flip: false, from: move.from,
            to: move.to }, move, after);
    }
    if (move.from.zone === OUTSIDE || move.to.zone === OUTSIDE) {
        return null;
    }
    if (move.from.zone === 'hand' && move.to.zone === 'trash' && step?.kind !== 'imposed'
        && move === factCard(step)) {
        return presentCall(move, after, step?.kind ?? null);
    }
    if (move.from.zone === 'life' && ['hand', 'trash'].includes(move.to.zone)) {
        return lifeCall(move, after);
    }
    const fromPile = PILES.includes(move.from.zone);
    const toPile = PILES.includes(move.to.zone);
    const route = { from: move.from, to: move.to };
    if (move.from.zone === 'deck' && move.to.zone === 'trash') {
        return millCall(move, numberOf(after, move.card));
    }
    if (fromPile && toPile) {
        return { op: 'count', ...route };
    }
    if (fromPile) {
        const number = move.hidden ? null : numberOf(after, move.card);
        const faceDown = move.hidden || move.faceDown || number === null
            || (move.to.zone === 'hand' && move.to.seat !== viewer);

        return played({ op: 'enter', card: { id: move.card, number, faceDown }, ...route }, move, after);
    }
    // Une carte qui entre dans la main adverse s'y retourne (5.2.4) : le lecteur ne la voit plus.
    const flip = !move.hidden && (move.faceDown || (move.to.zone === 'hand' && move.to.seat !== viewer));
    const call = { op: toPile ? 'leave' : 'move', card: { id: move.card, hidden: move.hidden }, flip, ...route };
    if (move.revealed !== null) {
        // La carte qu'un effet défausse de la main adverse se retourne en route vers le Trash (5.1.3) ; celle qui
        // arrive sur le terrain depuis une zone cachée (la main adverse, la Vie, 5.4.7) se retourne à l'arrivée.
        const at = Number.parseInt(move.revealed.match(/-(\d+)$/)?.[1] ?? '', 10);
        call.card = { ...call.card, at: Number.isInteger(at) ? at : null, reveal: numberOf(after, move.card) };
    }
    if (toPile) {
        return call;
    }

    return played(call, move, after);
}

/**
 * Une carte qui arrive dans la zone de Personnage ou de Lieu porte `played` si l'état reçu la dit arrivée pendant ce
 * tour (E6/4.7) — jouée de la main, ou par un effet du Trash, du deck ou de la Vie (5.2.9, 5.4.7).
 */
function played(call, move, after) {
    if (!PLAYED_INTO.includes(move.to.zone) || move.from.zone === move.to.zone) {
        return call;
    }

    return { ...call, played: arrivedOf(after, move.card) === after.turn && Number.isInteger(after.turn) };
}

/**
 * La carte d'un fait joué de la main au Trash (E6/4.40) : le PREMIER `move {hand → trash}` servi — l'Événement, ou le
 * Personnage d'un Contre —, comme le journal la lit (`RankLines::fromHand()`, E5/5.2.4). Une seconde carte de la main
 * au Trash dans le même fait est le coût de l'effet de l'Événement (le `[Contre]` d'OP06-115) : elle part au Trash par
 * un simple départ, retournée en route chez l'adversaire (5.1.2, 5.1.3), sans passer par « En jeu ».
 */
function factCard(step) {
    return (step?.moves ?? []).find((one) => one.kind === 'move' && one.from?.zone === 'hand'
        && one.to?.zone === 'trash') ?? null;
}

/**
 * Une carte de la main qui part au Trash (le Contre d'un Personnage, E5/4.15, ligne 4.8) : elle passe par « En jeu »
 * (`present`), s'y retourne si elle était de dos — sa place servie (`at`) et son numéro lu dans l'état reçu (`reveal`) —,
 * puis part au Trash. `counter` dit que le fait est un Contre (l'étiquette du panneau).
 */
function presentCall(move, after, kind) {
    const call = { op: 'present', card: { id: move.card, hidden: move.hidden, number: numberOf(after, move.card) },
        from: move.from, to: move.to, counter: kind === 'counter' };
    if (move.revealed !== null) {
        const at = Number.parseInt(move.revealed.match(/-(\d+)$/)?.[1] ?? '', 10);
        call.card = { ...call.card, at: Number.isInteger(at) ? at : null, reveal: numberOf(after, move.card) };
    }

    return call;
}

/**
 * Une carte de Vie prise (E5/4.16, ligne 4.14 ; E5/4.26 : `[Exil]`, un `[Déclenchement]` refusé) : le dessus de la
 * Vie va à la main, ou au Trash. `number` est celui que l'état reçu montre au siège — la carte du joueur dans sa main,
 * une carte au Trash —, `null` pour une carte privée de l'adversaire, qui reste de dos.
 */
function lifeCall(move, after) {
    const number = move.hidden ? null : numberOf(after, move.card);

    return { op: 'life', seat: move.from.seat, card: { id: move.card, number }, from: move.from, to: move.to };
}

/**
 * Un `[Déclenchement]` activé (E5/4.26, ligne 4.17, démo B7) : le dessus de la Vie va au panneau « En jeu » et s'y
 * retourne, à tous — son numéro lu dans l'état reçu (la carte hors de toute zone y est servie, révélée) ; pour le siège
 * qui ne la voyait pas, sa place servie (`revealed`, `s0-life-00`) dit laquelle part.
 */
function triggerCall(move, after) {
    const at = Number.parseInt(move.revealed?.match(/-(\d+)$/)?.[1] ?? '', 10);

    return { op: 'trigger', seat: move.from.seat, card: { id: move.card, number: numberOf(after, move.card),
        at: Number.isInteger(at) ? at : null }, from: move.from, to: move.to };
}

/**
 * Après les cartes de Vie prises, un temps `score` : le score de la gouttière au nombre que l'état reçu SERT, pour
 * chaque siège dont la Vie a baissé ; rien quand le pas n'en prend aucune.
 */
function scored(planned, after) {
    const taken = (call) => call.op === 'life' || call.op === 'trigger';
    const last = planned.findLastIndex((beat) => beat.some(taken));
    if (last < 0) {
        return planned;
    }
    const seats = [...new Set(planned.flat().filter(taken).map((call) => call.seat))].sort();
    const score = seats.map((seat) => ({ op: 'score', seat, n: lifeOf(after, seat), index: 0 }));

    return [...planned.slice(0, last + 1), score, ...planned.slice(last + 1)];
}

/** Le tour d'arrivée que l'état reçu sert à une carte du terrain, `null` s'il n'est pas servi. */
function arrivedOf(model, id) {
    return onBoard(model, id)?.arrived ?? null;
}

function isCard(call) {
    return ['enter', 'leave', 'move', 'count', 'don', 'ready', 'rest', 'attack', 'power', 'present', 'life', 'ko',
        'trigger', 'release', 'mill', REVEAL, FLIP, COST, REPLACE].includes(call.op);
}

/** Les appels qui se suivent sur le même trajet font un temps ; chacun y porte son rang dans son siège. */
function beats(calls) {
    const out = [];
    let key = null;
    for (const call of calls) {
        const next = groupOf(call);
        if (next === null || next !== key) {
            out.push([]);
        }
        key = next;
        const beat = out[out.length - 1];
        const seat = seatOf(call);
        beat.push({ ...call, index: beat.filter((other) => seatOf(other) === seat).length });
    }

    return out;
}

function groupOf(call) {
    if (call.op === 'expire') {
        return null;
    }
    if (call.op === 'shuffle') {
        return 'shuffle';
    }
    if (call.op === 'ready' || (call.op === 'don' && call.from === 'rested' && call.to === 'active')) {
        return 'ready';
    }
    if (call.op === 'don') {
        return `don:${call.from}:${call.to}`;
    }
    if (call.op === FLIP) {
        return FLIP;
    }
    if (['rest', 'attack', 'power', 'clash', 'life', 'ko', 'trigger', 'release', EFFECT, 'waiting', REVEAL, COST,
        MARK, REPLACE, PREVENT].includes(call.op)) {
        return null;
    }
    if (call.returning) {
        // Un départ qui rend ses DON!! est un temps à lui : ses DON!! reviennent pendant qu'il part (5.3.9).
        return null;
    }
    if (isCard(call)) {
        return `${call.op}:${call.from.zone}:${call.to.zone}`;
    }

    return null;
}

function seatOf(call) {
    if (call.op === 'enter') {
        return call.to.seat;
    }
    if (['don', 'ready', 'no_draw', 'score', 'expire', 'rest', 'power', 'life', 'trigger', EFFECT, REVEAL, COST,
        MARK, REPLACE, PREVENT].includes(call.op)) {
        return call.seat;
    }

    return call.from?.seat ?? call.seat ?? null;
}

/** Les temps de la Vie, une paire de cartes chacun, puis le score ; les autres temps tels quels. */
function paced(planned, after) {
    const out = [];
    for (const beat of planned) {
        if (!beat.every((call) => call.op === 'enter' && call.to.zone === 'life')) {
            out.push(beat);
            continue;
        }
        const rounds = Math.max(...beat.map((call) => call.index)) + 1;
        for (let k = 0; k < rounds; k += 1) {
            out.push(beat.filter((call) => call.index === k).map((call) => ({ ...call, index: 0 })));
        }
        const seats = [...new Set(beat.map((call) => call.to.seat))].sort();
        out.push(seats.map((seat) => ({ op: 'score', seat, n: lifeOf(after, seat), index: 0 })));
    }

    return out;
}

/** La Vie que l'état reçu sert à un siège, `null` si elle n'est pas servie. */
function lifeOf(model, position) {
    return model?.seats?.find((seat) => seat.position === position)?.life.count ?? null;
}

/** La puissance que l'état reçu sert à une carte du terrain, par son identité ; `null` si elle n'est pas servie. */
export function powerOf(model, id) {
    return onBoard(model, id)?.power ?? null;
}

/** Le coût que l'état reçu sert à une carte du terrain ou de la main, par son identité ; `null` s'il n'est pas servi. */
export function costOf(model, id) {
    for (const seat of model?.seats ?? []) {
        const found = [seat.leader, seat.stage, ...seat.characters, ...seat.hand.cards].find((card) => card?.id === id);
        if (found) {
            return found.cost;
        }
    }

    return null;
}

/** Le nombre de DON!! données qu'une carte du terrain porte dans l'état reçu ; `null` si elle n'y est pas. */
export function donOf(model, id) {
    return onBoard(model, id)?.don ?? null;
}

function onBoard(model, id) {
    for (const seat of model?.seats ?? []) {
        const found = [seat.leader, seat.stage, ...seat.characters].find((card) => card?.id === id);
        if (found) {
            return found;
        }
    }

    return null;
}

/** Le numéro d'une carte vue dans le modèle du rang reçu, par son identité ; `null` si le siège ne la voit pas. */
export function numberOf(model, id) {
    for (const seat of model?.seats ?? []) {
        const cards = [seat.leader, seat.stage, ...seat.characters, ...seat.hand.cards, ...seat.trash.cards,
            ...seat.life.cards];
        const found = cards.find((card) => card?.id === id);
        if (found) {
            return found.number;
        }
    }

    return (model?.outside ?? []).find((card) => card?.id === id)?.number ?? null;
}

/**
 * Un pas joué : ses temps l'un après l'autre (les appels d'un temps ensemble), puis les lignes neuves du journal,
 * puis `pose` — toujours, même quand le pas porte un mouvement inconnu (`error`, puis `pose` sans animation).
 *
 * @param {object} prims `{shuffle, banner, phase, enter, leave, move, count, don, ready, no_draw, expire, score, rest,
 *        attack, power, present, band, clash, life, ko, trigger, release, shown, end, effect, waiting, replace,
 *        prevent, log, error, pose}`, chacun rendant une
 *        promesse ou rien
 * @param {object|null} before le plateau posé avant ce rang (`planStep()`)
 */
export async function playStep(step, after, viewer, lines, prims, before = null) {
    let planned = [];
    try {
        planned = planStep(step, after, viewer, before, lines);
    } catch (error) {
        prims.error(error);
        prims.pose();

        return;
    }
    for (const beat of planned) {
        await Promise.all(beat.map((call) => prims[call.op](call)));
    }
    if (lines.length > 0) {
        await prims.log(lines);
    }
    prims.pose();
}
