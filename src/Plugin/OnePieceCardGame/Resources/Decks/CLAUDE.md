# Les listes de deck One Piece — le format suivi

Ce dossier porte une liste de deck par fichier, dans le format ci-dessous
([fiche E2/1.2](../../../../../docs/tasks/one-piece/E2-construction-de-deck/1.2-les-sections-d-un-deck-one-piece-et-son-format-de-liste.md),
[ADR 0193](../../../../../docs/adr/0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)).
Les sections stockées sont celles de `Deck/OnePieceDeckSection` : `leader` et `main` (Règles complètes 5.1.2).

- Un fichier `.txt` par deck, en UTF-8 ; la première ligne non vide est `# Nom du deck`.
- Une ligne par carte : `4xOP16-001` ou `4 OP16-001` — la quantité, puis le numéro de carte. Un nom après le numéro
  est toléré et ignoré (`4xOP16-001 Nom`).
- Les lignes vides et celles qui commencent par `//` sont ignorées.
- Le Leader est la carte dont la catégorie est Leader, où qu'elle soit dans la liste.
- Aucune ligne ne nomme une DON!! : le deck DON!! (dix cartes, 5.1.2) est un fait du jeu, pas une section.
- Un numéro désigne la **carte**, jamais une impression : `OP16-001_p1` est refusé
  ([ADR 0191](../../../../../docs/adr/0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md)).

Une liste exportée d'un outil de la communauté qui ne se lit pas ouvre une fiche ; le format ne s'élargit pas en
silence (⚖️ E2-3).
