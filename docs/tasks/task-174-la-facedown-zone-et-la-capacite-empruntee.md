# Task 174 — La Facedown Zone jouable, et la capacité empruntée

**Cadrée le 2026-09-30 (plan 28, troisième task)**, part au merge de la 173. Troisième famille des
questions sans geste : le moteur offre un geste sur une carte que l'écran **ne dessine pas**, ou
dont il compose mal l'identifiant.

## 1. La Facedown Zone (107.3, 421, 811)

Le moteur sait cacher (421), servir `battlefields[].facedown` (`{count}` aux deux sièges, `card`
au seul contrôleur du lieu, 107.3.f), et offrir `play:{instance}:battlefield:{n}` sur une carte
cachée depuis un tour antérieur (811.1.b), en Main Phase et dans les deux fenêtres (811.6).
**Aucun pixel ne la rend et aucun geste ne la joue** : `#garnison-et-hiddingzone`,
`#jouer-une-carte-cachee-au-navigateur`, `#la-case-hidden-fermee-par-un-saboteur`,
`#deux-cartes-cachees-au-navigateur`.

**La règle d'affichage est tranchée d'avance (Raulnet, `plateau.md`)** : une case occupée montre le
**dos officiel** `public/images/game/riftbound/back-blue.png`, par une `<img>`. Jamais l'art (la
zone est publique, la carte est privée), jamais le dos CSS des pioches, jamais `face()`.

Ce que la task écrit :

- **la case occupée** : un dos par carte cachée, `count` servi — donc deux dos sous Bandle Tree
  (107.3.b.1). L'adversaire voit le même dos, sans rien de plus ;
- **cacher** : le geste `hide:{instance}:battlefield:{n}` depuis la main, au glissé vers la case et
  au menu contextuel (un geste au glissé a toujours une alternative) ;
- **jouer depuis la case** : la case du contrôleur devient un nœud cliquable quand `gestures` porte
  l'entrée. La destination n'est **pas un choix** (811.1.d.1) : aucune affordance de destination.
  Le prix est zéro (356.1.b) et l'écran imprime le prix **servi** ;
- **dans une fenêtre** : la case reste atteignable quand `[data-playable]` atténue le plateau.

**⚖️ n°1** — ce que le contrôleur voit de sa propre carte cachée : **A**, le dos, et l'art au
survol ou par `I` (le détail d'une carte, UX §14), pour lui seul ; B, le dos seul, l'identité dans
le menu contextuel. **A** — le joueur doit pouvoir relire ce qu'il a caché sans ouvrir un menu.

**⚖️ n°2** — une case fermée par `Noxus Saboteur` : **A**, aucune marque, le geste est simplement
absent (c'est ce que le serveur sert) ; B, servir un motif, ce qui demande l'équivalent
d'`unplayable` sur une carte du Board. **A**, et B consigné comme remontée : il rejoint
`#pourquoi-pas-jouable`, la remontée la plus coûteuse de la liste.

## 2. La capacité empruntée (477.2)

`Heimerdinger, Inventor` offre `activate:{instance}:borrowed:{cardId}:{index}` et `gestures` porte
`borrowedCardId` à côté d'`abilityIndex`. Le menu contextuel compose `activate:{instance}:{index}`
sans lire cette clef : `POST /action` refuse (`action_not_offered`). `#emprunter-au-navigateur`.

Ce que la task écrit : le menu compose l'identifiant **avec** `borrowedCardId` quand la clef est
là, et nomme l'entrée par la **carte prêteuse** que le serveur sert — aucun libellé inventé. Deux
prêteurs qui portent une capacité de même rang donnent deux entrées distinctes.

## 3. Un coût additionnel déclaré (805, 820, 827, 356.2.b)

`gestures` porte `accelerate`, `repeat` et les coûts écrits par la carte ; le glissé envoie la forme
**nue**. Vérifier au lancement ce que le menu contextuel offre déjà (`session-activate.spec.js`,
`plateau.md` « déclarer un coût additionnel optionnel ») et fermer ce qui manque : chaque forme
servie a une entrée de menu, y compris `play:{instance}:repeat` **sans destination**.

## Ce qui existe (fichiers)

- `public/js/session/board.js` (`#la-hz-na-aucun-producteur`), `cards.js` (`#cardid-decide`),
  `drag.js` (`#la-case-compose`), `context-menu.js`, `preview.js`, `move.js` ;
- `RiftboundHideAction.php`, `RiftboundHideView.php`, `RiftboundHiddenCards.php`,
  `RiftboundBattlefieldView.php`, `RiftboundSeatGestures.php`, `RiftboundActivations.php` ;
- `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`, `.agent/plateau.md`.

## Tranches

- **T1** — la case occupée et le geste de cacher.
- **T2** — jouer depuis la case, en Main Phase et en fenêtre.
- **T3** — la capacité empruntée et les coûts additionnels déclarés au menu.
- **T4 — les parcours** : un plateau pré-monté où un siège humain cache, passe le tour, puis joue
  la carte cachée ; un parcours `Viktor Champion Deck` qui active une capacité empruntée ;
  `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation**.

## Sortie attendue

`[Hidden]` est jouable de bout en bout par un humain. Couverture des effets inchangée. Aucun
schéma, aucun ADR attendu.
