# ADR 0264 — Le coût d'un effet One Piece se propose avant son « si », qui se lit après le coût

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Alors dans ce cas, (You "may" trash) donc le jouer à le choix, ensuite si il a 10 carte en trash applique
l'effect. Donc is le joueur au debut a 9 cartes en Trash il peu choisir de trash une carte pour effectuer l'effet. Si il à d&jà 10
ou + carte en Trash il gagne l'effect Grauitrement. Il peut aussi choisir de trash la cartes avec 0 carte en Trash pour justement
construire çà Trash. C'est une mecanique de Gameplay un peu comme dans Riftbound (Discard, Flow)* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.14-le-cout-avant-le-si.md`

## Contexte

`EB05-046` imprime « [On Your Opponent's Attack] You may trash 1 card from your hand: If you have 10 or more cards in
your trash, your Leader's base power becomes 7000 during this turn. ». Fable demandait si, la condition étant fausse à
l'ouverture, le moteur devait encore proposer le coût, et recommandait que non — par extension de
l'[ADR 0263](0263-un-effet-one-piece-dont-le-si-est-faux-n-est-pas-propose.md). Raulnet répond par le jeu : payer ce
coût est un choix du joueur, et un choix utile même quand la condition ne tient pas.

## Décision

Quand un effet imprime un coût facultatif AVANT ses deux points et un « si » APRÈS :

- le coût est **toujours proposé** au joueur, quelle que soit la condition — il peut défausser avec neuf cartes à la
  Défausse pour atteindre dix, ou avec zéro pour construire sa Défausse ;
- le « si » se lit **après** le coût, sur l'état que le coût a produit.

Défausser est une mécanique de jeu en soi, pas seulement le prix d'un effet.

## Conséquences

- L'ADR 0263 (« un effet dont le « si » est faux n'est pas proposé ») ne vaut que pour un effet SANS coût devant ses
  deux points : rien ne peut alors rendre la condition vraie. Un effet activé qui porte un coût avant son « si » est
  proposé, et sa condition se lit après le coût.
- **Le coût est obligatoire pour déclencher l'effet** — confirmé par Raulnet, qui corrige sa première phrase (« il gagne
  l'effet gratuitement ») : « *J'ai commis une erreur, Le trash de la carte est obligatoire pour declancher l'effect, Si on à
  déjà 10 cartes en trash on est obliger de Discard une carte quand même pour payer le cout* ». Le joueur qui ne règle pas
  le coût n'obtient pas l'effet, même si la condition tient déjà (`8.3.1.4`).
