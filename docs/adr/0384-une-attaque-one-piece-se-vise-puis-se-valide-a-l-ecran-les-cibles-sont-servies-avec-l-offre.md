# ADR 0384 — Une attaque One Piece se vise puis se valide à l'écran : les cibles sont servies avec l'offre

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.10-attaquer-a-l-ecran-l-attaquant-la-cible-la-validation.md`

## Contexte

Le moteur suit le règlement, qui fait deux actes : déclarer l'attaque épuise l'attaquant (`declare_attack`), puis la
demande `attack_target` offre les cibles. Avant la déclaration, l'offre ne nomme aucune cible. L'épreuve du plateau
(`.local/design/onepiece/op-anim-kit.html`) allume les cibles dès qu'on prend l'attaquant et ne déclare rien avant une
validation. Deux options étaient posées dans la fiche E6/4.10 :

- **Option A** : le serveur sert les cibles de chaque attaquant avec l'offre ; le joueur vise, valide, puis l'écran
  envoie la déclaration et la cible.
- **Option B** : l'écran suit les deux actes ; l'attaquant est épuisé avant que la cible soit choisie.

## Décision

**Option A, le geste de l'épreuve.** Le joueur clique un Personnage ou son Leader, puis la cible ; la flèche apparaît ;
la Demande propose « Attaquer » ou « Annuler ». Rien n'est envoyé au moteur avant « Attaquer ».

## Conséquences

- Le serveur sert, avec chaque offre `declare_attack`, les cibles de cet attaquant : une vue servie, aucun fait nouveau,
  aucun changement de l'identifiant de l'action.
- À la validation, l'écran envoie les deux réponses l'une après l'autre : la déclaration, puis la cible. Le moteur garde
  ses deux faits et ses deux rangs.
- « Annuler » ne laisse rien : ni rang, ni ligne de journal, ni carte épuisée.
- Si une carte ouvre une question entre la déclaration et la cible, l'écran pose cette question avant d'envoyer la
  cible.

## Corps

Le template .local/design/onepiece/op-anim-kit.html le fait très bien, si je clique sur un personnage/leader dans mon
board ensuite je clique sur la target la flèche apparaît et ensuite je choisis attaquer ou annuler.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, sur la question « quand la cible se choisit » de la fiche E6/4.10.
