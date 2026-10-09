# ADR 0045 — Schéma Boardgame 1.33 — `stunned`, l'état binaire de la 423

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 13 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-05
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-70, tranché **par la règle**
**Task** : `docs/tasks/task-70-stun.md`

## Contexte

La task-70 écrit le handler `stun` (423), et la question est où vit l'état qu'il pose. Trois sièges
existaient dans ce moteur pour un fait posé sur un objet : un champ de `CardInstance` (`buffed`
1.17, `empowered` 1.26), un `ActiveEffect` de la 473-480 sur le `Boardgame` (1.16), ou une
dérivation qui ne stocke rien (l'état Open/Closed d'un tour, « être Top-Most »).

```
423.1.     Stunning is the act of selecting one or more Units on the Board and rendering them
           Stunned.
423.1.a.   Stunned is a binary state. A Unit is Stunned or it isn't.
423.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of turn cleanup.
423.1.b.   A Stunned Unit does not contribute its might to damage in the combat damage step.
423.1.c.   A Stunned Unit must still have damage applied to it equal to, or greater than, its full
           might value to be killed.
```

## Décision

`CardInstance` gagne un champ à lui, `stunned: bool`, et le schéma monte en **1.33**.

## Conséquences

- **Rien ne le redérive**, donc il se stocke : c'est la doctrine « *on ne stocke que ce que rien ne
  redérive* » lue dans son sens positif, et c'est le même argument que la 1.26 pour `empowered`.
- **Ce n'est PAS une couche de la 477**, et la 423.1.c le dit mot pour mot : la Might reste
  « *full* » pour mourir. Un `ActiveEffect` de Might aurait fait redescendre la valeur servie, donc
  aurait tué l'unité à 1 dégât là où la règle en demande 5. Ce que le statut change est la **somme**
  de la 465.2.a/b — un lecteur, jamais la valeur.
- **Ce n'est pas non plus un `ActiveEffect` de durée** : la 423.1.a.2 nomme le **même** point du
  ménage que la 317.2.c (le 3d), mais pour une raison qui lui est propre, et une liste d'effets
  accepte deux entrées identiques là où la 423.1.a.1 en refuse une seconde. Le retrait vit donc dans
  le Cleanup, dans le pas que la règle nomme — deux règles, un pas.
- **Un payload 1.32 se lit « aucune unité n'est Stunned »**, ce qui est la lecture EXACTE : le
  compilateur refusait `stun` par son nom (`unsupported_effect: stun`, 11 cartes au premier refus),
  donc rien ne pouvait poser le statut.
- **La relecture ne LÈVE sur rien**, à la différence de la 1.30 et de la 1.32 : un booléen n'a pas
  de valeur inconnue à refuser. C'est la stance de `buffed`, d'`empowered` et d'`isToken`.
- **Il tombe en franchissant la ligne Board / Non-Board** (124.1 « *Statuses are cleared* », 124.2
  qui **nomme** Stunned parmi les statuses) — un cran plus direct que pour `empowered`, où il avait
  fallu la 441.2 (« *a state for Game Objects on the board* »).

## Corps

**Le ⚖️ n°1 de la task-70 est tranché PAR LA RÈGLE et pas par une préférence** : la 423.1.a écrit
« *Stunned is a **binary state**. A Unit is Stunned or it isn't.* » — la même phrase, au mot près,
que la 441.1.a pour Empowered, qui avait déjà donné le schéma 1.26. Là où `$buffed` avait dû
ARGUMENTER son booléen depuis la 702.3 (un compte borné à un), il n'y a ici rien à déduire : un
entier serait un état que la règle nomme impossible.

**Le statut est SERVI aux deux sièges** (`battlefields[].units[]` et `seats[i].base[]`), comme
`empowered` : le Board est de l'Information Publique (107.1.d) et la 124.2 nomme Stunned parmi les
statuses qu'un Game Object porte. **Aucun pixel ne le rend** — c'est la sixième ligne du tableau
`#unite-blessee` de `.agent/plateau.md`, et une remontée au design, pas une ligne de JS.
