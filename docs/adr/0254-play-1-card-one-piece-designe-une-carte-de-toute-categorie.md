# ADR 0254 — « Play 1 card » d'un effet One Piece désigne une carte de toute catégorie

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *Il doit jouer une "Carte" de type "Whitebeard Pirates" avec un coup de 1* » ; puis, sur l'Événement :
« *Si là carte événement rentre dans la fenêtre de condition elle devrais pouvoir être jouer. On pourrais avoir une carte qui dit
"On KO play one event from your trash with cost 1"* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

Deux effets des listes en place jouent une « card » sans nommer de catégorie : `OP17-012` (« [On K.O.] Play up to 1 card
with a cost of 1 and a type including "Whitebeard Pirates" from your hand. ») et `OP16-048` (« play up to 1 [Prisoner of
Impel Down] card from your hand »). Deux Événements des listes passent le filtre du premier (`OP17-017`, `OP17-019`).
Le règlement ne définit « jouer » un Événement que comme s'acquitter de son coût et l'activer (`4.7.1`, `2.7.3`). Le
moteur en Draft sautait ces deux effets avec la question pour manque.

## Décision

Le texte se lit comme il est écrit : l'effet joue une **carte** — de toute catégorie — qui passe son filtre (ici le type
« Whitebeard Pirates » et le coût 1). Le mot « card » n'est pas réduit à « Character card ».

Un Événement qui entre dans la condition de l'effet **peut être joué** par cet effet — depuis la main, ou depuis la
Défausse si l'effet le dit —, qu'il imprime un `[Main]` ou un `[Counter]`. Le moteur ne l'écarte pas de l'offre.

## Conséquences

- Un Événement que le filtre retient est offert au joueur de l'effet, à côté des Personnages et des Lieux.
- La carte ainsi jouée ne paie pas son coût ([ADR 0252](0252-une-carte-one-piece-jouee-par-un-effet-ne-paie-pas-son-cout.md)).
- Par la règle : jouer un Événement par un effet l'active (`8.5.2`) puis le met à la Défausse. Son `[Main]` se résout
  (`10.2.3.1.1` : `[Principale]` peut être activé par d'autres effets). Son `[Counter]` ne se résout **jamais** par ce
  chemin, même pendant une étape de Contre (`10.2.4.1.2` : `[Contre]` ne peut pas être activé par un effet autre qu'un
  effet indiquant « activez [Contre] »). Un Événement qui n'imprime qu'un `[Counter]` reste offert et va à la Défausse
  sans effet : c'est le choix du joueur. La première rédaction de cet ADR faisait résoudre le `[Counter]` pendant une
  étape de Contre ; la règle dit le contraire, relevé à la livraison de la fiche 3.6.6.
