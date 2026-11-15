# ADR 0193 — E2 de One Piece s'ouvre sur le palier A : importer un deck et le dire légal

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *OK, pour le cadrage de E2 on peut cadrer les tasks et les enchaîner* », après lecture de `CADRAGE.md` et de sa recommandation) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E2-construction-de-deck/README.md` (huit fiches cadrées le même jour)

## Contexte

`docs/tasks/one-piece/E2-construction-de-deck/CADRAGE.md` propose deux paliers — A : un deck s'importe d'une liste, se
lit et se dit légal ; B : le constructeur à l'écran devient celui de deux jeux — et six ⚖️ (`E2-1` → `E2-6`), chacun
avec une recommandation. Raulnet valide le cadrage sans amender une recommandation ni fournir de liste de deck.

## Décision

Les six ⚖️ sont tranchés sur leur recommandation. E2 s'ouvre sur le **palier A seul** ; le palier B se décide après
l'avoir vu, par un ADR.

## Conséquences

- **E2-1** : aucune ligne du constructeur de Riftbound ne change ; le critère de sortie « un deck se compose depuis le
  navigateur » de la roadmap n'est pas tenu par ce palier, et l'étape ne se ferme pas avant la décision sur B.
- **E2-2** : le deck DON!! est un fait du jeu, pas une section composée.
- **E2-3** : format `4xOP16-001` ou `4 OP16-001`, retenu sans liste réelle ; une liste d'outil qui ne se lit pas ouvre
  une fiche.
- **E2-4** : les cartes dont le texte modifie la construction sont signalées depuis une liste suivie, sans appliquer
  leur effet.
- **E2-5** : deux listes de démonstration composées depuis le corpus, nommées comme telles.
- **E2-6** : la saisie de la liste officielle reste un geste de Raulnet.
- La limite d'exemplaires et la légalité comptent par numéro de carte ([ADR 0191](0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md)).

## Origine

`docs/tasks/one-piece/E2-construction-de-deck/CADRAGE.md`, validé le 2026-11-15.
