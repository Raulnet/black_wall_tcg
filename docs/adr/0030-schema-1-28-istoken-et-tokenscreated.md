# ADR 0030 — Schéma Boardgame 1.28 — `isToken` et `tokensCreated`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-31
**Statut** : acceptée
**Décideur** : tranché par les règles 180.1, 186.1 et 119
**Task** : `docs/tasks/task-55-create-token.md`

## Contexte

Un token demande deux choses qu'aucun plateau ne savait dire : qui il est, et combien on en a déjà fait.

## Décision

DEUX champs — un fait de l'INSTANCE, et un compteur DU PLATEAU.

## Conséquences

- `isToken` est un fait de l'instance et jamais une relecture du corpus : la 186.1 se lit au point de passage unique de la 124.1, donc elle demande la réponse SUR L'OBJET QUI TRAVERSE.
- Le compteur est du plateau et non par carte — un compteur par carte donnerait deux fois le même identifiant à deux Golds créés par deux sources, et la partie planterait un tour plus tard.
- Le compteur ne DÉCROÎT jamais : un token détruit cesse d'exister mais son numéro reste consommé.

## Corps

La **1.28** (task-55, 2026-08-31) a ajouté **deux** champs, et c'est la première montée de version
de ce dossier qui en porte plus d'un — parce qu'un token demande deux choses qu'aucun plateau ne
savait dire : **qui il est** et **combien on en a déjà fait**.

- **`CardInstance::$isToken`** — « *cet objet est un token* » (180.1). C'est un fait de
  l'**INSTANCE** et jamais une relecture du corpus, ce que `Game/` ne fait pas (§7.3) : la 186.1
  (« *a token in a Non-Board zone ceases to exist* ») se lit au point de passage unique de la 124.1
  (`Game/Action/ZoneTransfer`), donc elle demande la réponse **sur l'objet qui traverse**, au moment
  où il traverse. Le déduire d'un `cardId` obligerait ce passage à ouvrir un artefact ;
- **`Boardgame::$tokensCreated`** — le compteur qui numérote les identifiants (`t{n}:{cardId}`,
  119). Il est **du plateau** et non par carte, et c'est la collision de la task-43 tranche 2 lue à
  l'avance (`.agent/mesures.md#la-collision-didentifiants`) : un compteur par carte donnerait deux
  fois `t0:sfd-t03` à deux Golds créés par deux sources différentes, et rien ne le dirait — la
  partie planterait un tour plus tard, sur un `findCard()` qui rend le mauvais objet.

**Un payload 1.27 se lit « aucun objet n'est un token, et aucun token n'a été créé »**, ce qui est la
lecture **EXACTE** plutôt qu'un défaut : la 439.2.b réserve la création aux Game Effects, l'effet
`create_object` n'avait **aucun handler** (`unsupported_node: create_token` comptait 29 cartes), et
rien d'autre au règlement ne pose un token — aucun plateau 1.27 ne pouvait donc en porter un. Les
deux champs sont **toujours écrits**, `false` et `0` compris, la stance d'`awaitsController` (1.21) :
ici « ce n'est pas un token » et « la question ne se pose pas » sont la même réponse.

**Le compteur ne DÉCROÎT jamais**, et c'est ce qui le rend sûr : un token détruit cesse d'exister
(186.1) mais son numéro reste consommé, sans quoi le suivant reprendrait un identifiant que le
journal cite déjà. C'est la stance de `randomizerFor()` — un compteur d'occurrences qui voyage dans
le payload et ne se rejoue pas.

## Origine

`.agent/database.md` (lignes 888–913), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
