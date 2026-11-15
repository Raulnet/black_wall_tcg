# ADR 0195 — La liste des cartes qui modifient la construction passe en 1.1

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, au lancement de la E2/3.1 (« *Inscris-la : passe le schéma en 1.1 pour admettre la règle `5.1.2` (le deck DON!!) avec un `kind` adapté* ») — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E2-construction-de-deck/3.1-onepiecedecklegality.md`

## Contexte

La liste suivie `src/Plugin/OnePieceCardGame/Resources/Dictionary/deck-construction-overrides.json` (schéma 1.0, E2/1.3)
fermait `rule` sur `5.1.2.1` → `5.1.2.3` et `kind` sur les deux formes de 5.1.2.4.1 (`allows`, `forbids`). La 1.3 a
laissé hors liste, comme douteuse, `OP15-058` (Ener, Leader), qui imprime « *Votre deck DON!! passe à 6 cartes selon les
règles.* » : elle remplace le nombre que fixe 5.1.2 (« *un deck DON!! de 10 cartes* »), mais 5.1.2.4.1 ne parle que de
« *le deck* », que 5.1.1 distingue du deck DON!!.

## Décision

Le schéma passe en **1.1** :

- `rule` admet `5.1.2`, pour le nombre de cartes du deck DON!! ;
- `kind` admet `resizes` — le deck DON!! passe à un autre nombre de cartes que celui de 5.1.2 ;
- les deux vont ensemble, et seulement ensemble : `rule` `5.1.2` exige `resizes`, et `resizes` exige `5.1.2`
  (`allOf` de deux `if`/`then`). Une entrée de 5.1.2.4.1 garde ses deux formes.

`OP15-058` est inscrite (six entrées). Comme les cinq autres, elle est **signalée, jamais appliquée** (⚖️ E2-4,
[ADR 0193](0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)).

## Conséquences

- Le contrôle d'information du deck DON!! de `OnePieceDeckLegality` dit « dix cartes (règle) » ; quand le Leader du
  deck est inscrit pour `5.1.2`, il renvoie au signalement de la carte au lieu d'affirmer dix.
- La liste ne dit pas que 5.1.2.4.1 couvre le deck DON!! : `resizes` est hors de ses deux formes, et c'est la raison
  d'un `kind` à part plutôt que d'un `allows`.
- Le test de clôture « selon les règles » de `DeckConstructionOverridesTest` passe de 5 inscrites + 6 écartées à
  6 + 5, toujours 11.
- **Ce qu'un document 1.0 signifie** : seul le fichier suivi en existait, réécrit en 1.1 ; le lecteur
  (`Deck/Legality/DeckConstructionOverrides`) refuse toute autre version.

## Origine

La consigne de Fable au lancement de la E2/3.1, le 2026-11-15, sur la douteuse relevée par la fiche 1.3 (§ Mesures).
