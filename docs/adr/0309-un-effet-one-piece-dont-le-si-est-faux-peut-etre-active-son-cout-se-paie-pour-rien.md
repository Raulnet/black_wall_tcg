# ADR 0309 — Un effet One Piece dont le « si » est faux peut être activé : son coût se paie, rien ne se passe

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, on suit Bandai* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

L'[ADR 0263](0263-un-effet-one-piece-dont-le-si-est-faux-n-est-pas-propose.md) ne proposait pas au joueur un effet
activé dont le « si » de tête est faux, et l'[ADR 0304](0304-un-effet-automatique-one-piece-dont-le-si-de-tete-est-faux-ne-se-declenche-pas.md)
ne déclenchait pas l'effet automatique dans le même cas. La FAQ officielle, importée par la fiche E4/5.4, répond le
contraire sur trois cartes :

- `OP02-070` « [Activate: Main] You may rest this Stage: If your Leader is [Emporio.Ivankov], draw 1 card and trash 1
  card from your hand. … » — « Can I activate this [Activate: Main] effect if my Leader is not [Emporio Ivankov]? » :
  « Yes, you can. In that case, this card is rested, but nothing happens according to the subsequent effect. »
- `OP02-066` « [Main] You may trash 2 cards from your hand: If your Leader has the {Impel Down} type, draw up to 2
  cards. » — « If my Leader does not have the {Impel Down} type, can I trash a card from my hand to pay the activation
  cost of this [Main] effect? » : « Yes, you can. In that case, you cannot draw 2 cards. »
- `OP03-033` — « If my Leader does not have the {East Blue} type, can I activate this [Trigger]? » : « Yes, you can. If
  you activate this [Trigger], you must trash this card without playing it. »

## Décision

On suit Bandai. Le « si » fait partie de l'effet et non de son activation : un effet dont le « si » est faux **peut être
activé**, son coût se paie, et rien ne se passe pour la clause que le « si » gouverne.

Cet ADR remplace les ADR 0263 et 0304.

## Conséquences

- Un effet activé par le joueur (`[Activate: Main]`, `[Main]` ou `[Counter]` d'un Événement, `[Trigger]`) dont le « si »
  de tête est faux est proposé ; activé, son coût est payé et `[Once Per Turn]` est retenu.
- Un effet automatique dont le « si » de tête est faux est activé ; son coût facultatif est demandé au joueur, qui peut
  le payer pour rien.
- Le moteur revient à la lecture qu'il écrivait avant l'ADR 0263 pour l'effet activé, et garde celle qu'il écrit pour
  l'effet automatique.
- Ne pas activer un effet pour rien est une décision du CPU, écrite dans sa politique et non dans la règle
  ([ADR 0065](0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
