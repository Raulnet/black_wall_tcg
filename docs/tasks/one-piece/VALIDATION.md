# Validation manuelle — One Piece Card Game

Fiche du chantier `one-piece`, cochée par Raulnet : dans le navigateur par `make checklist`, ou dans l'éditeur. Gabarit :
[`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md#gabarit-validation). Une section par scénario, numérotée, avec
l'étape qui le livre ; **une observation par ligne**. Les scénarios de E1 et E2 arrivent avec les tasks qui les
livrent.

Préalable commun à toute la fiche, sur une base fraîche (les identifiants de jeu sont alors `riftbound` = 1,
`magic` = 2, `one_piece` = 3 ; sur une autre base, prendre celui que le sélecteur de jeu affiche) :

```console
make start
make db
```

## 1. Le règlement One Piece s'ouvre dans `/rules` (E0)

Référence : E0/4.1, E0/5.1 ; `src/Controller/RuleController.php` (le jeu se choisit par `?game=<id>`)

- [ ] **La page du règlement sert le jeu**
  - Étant donné la base chargée par `make db`
  - Quand j'ouvre `/rules?game=3`
  - Alors le titre de la page est « One Piece Card Game rules »
  - Et la révision affichée est `28/08/2026`
  - Et la table des matières liste onze chapitres, de « 1 Présentation du jeu » à « 11 Divers »
- [ ] **Le jeu se choisit aussi par le sélecteur**
  - Étant donné la page `/rules?game=1` (Riftbound)
  - Quand je choisis One Piece Card Game dans le sélecteur de jeu
  - Alors la page affiche le règlement One Piece

## 2. Une règle se trouve par son numéro (E0)

Référence : E0/1.1.3 (numéros à points, ADR 0183), E0/5.1

- [ ] **Un numéro saisi ouvre sa fiche**
  - Étant donné la page `/rules?game=3`
  - Quand je saisis `7.1.3` dans le champ de recherche et valide
  - Alors j'arrive sur `/rules/7.1.3?game=3`
  - Et la fiche affiche « Étape de Contre »
  - Et sa sous-règle `7.1.3.1` est listée sous « Précisions »
- [ ] **Un mot-clef se trouve par la recherche**
  - Quand je saisis `Bloqueur` dans le champ de recherche et valide
  - Alors les résultats contiennent `10.1.4` « [Bloqueur] »
- [ ] **Le numéro à tirets du PDF n'est pas une adresse**
  - Quand j'ouvre `/rules/7-1-3?game=3`
  - Alors la page n'affiche pas la règle `7.1.3`

## 3. Une règle de profondeur 6 et son fil d'Ariane (E0)

Référence : E0/5.1.2 (fil d'Ariane, retrait de profondeur 6), ⚖️ E0-9

- [ ] **La règle la plus profonde se lit**
  - Quand j'ouvre `/rules/7.1.4.1.1.1?game=3`
  - Alors le texte commence par « Si l'adversaire n'a plus de Vie »
- [ ] **Le fil d'Ariane montre chaque ancêtre une fois**
  - Alors le fil d'Ariane commence par « 7 Attaques de carte et combats »
  - Et ce chapitre n'y apparaît qu'une fois
  - Et il se poursuit par `7.1`, `7.1.4`, `7.1.4.1`, `7.1.4.1.1`, puis `7.1.4.1.1.1`
- [ ] **Le retrait suit la profondeur**
  - Quand j'ouvre `/rules?game=3&section=7`
  - Alors `7.1.4.1.1.1` est plus en retrait que `7.1.4.1.1`

## 4. Un renvoi se suit d'un clic (E0)

Référence : E0/2.2 (les renvois du document), E0/5.1.2 (les liens)

- [ ] **Un renvoi du texte est un lien**
  - Quand j'ouvre `/rules/7.1.1.4?game=3`
  - Alors « 7.1.2 » et « 7.1.5 » sont des liens dans le texte de la règle
- [ ] **Le lien mène à la règle citée**
  - Quand je clique sur « 7.1.2 »
  - Alors j'arrive sur `/rules/7.1.2?game=3`
  - Et la fiche affiche « Étape de Blocage »
- [ ] **La règle citée sait qui la cite**
  - Alors le bloc « Voir aussi » de `7.1.2` indique que `7.1.1.4` cite cette règle

## 5. Le texte est en français (E0)

Référence : E0/1.2 (ADR 0180), E0/5.1, E0/5.1.2

- [ ] **La page sert la langue de référence du jeu**
  - Quand j'ouvre `/rules/1.2.1?game=3`
  - Alors le texte est « La partie se termine lorsque l'un des deux joueurs perd la partie. … »
  - Et aucun « Pas de texte pour la locale » n'apparaît
- [ ] **L'API dit la même langue**
  - Quand j'ouvre `/api/rules/one_piece/1.2.1`
  - Alors `meta.locale` vaut `fr_FR`
  - Et `data.text` est le texte français de la règle

## 6. Riftbound et Magic sont comme avant (E0)

Référence : E0/5.1 (22 URL identiques), E0/5.1.2 (⚖️ E0-8 : seule l'entrée répétée du fil d'Ariane de Magic disparaît)

- [ ] **Riftbound n'a pas bougé**
  - Quand j'ouvre `/rules/103.2.b?game=1`
  - Alors le texte de la règle est en anglais
  - Et la révision affichée est `2026-10-09`
- [ ] **Magic n'a perdu que son doublon de fil d'Ariane**
  - Quand j'ouvre `/rules/100.1?game=2`
  - Alors le texte de la règle est en anglais
  - Et « 100 General » n'apparaît qu'une fois dans le fil d'Ariane
- [ ] **Les renvois de Riftbound restent des liens**
  - Quand j'ouvre une règle Riftbound qui cite « rule N »
  - Alors le renvoi est un lien, comme avant

## 7. Le garde des règlements est vert (E0)

Référence : E0/1.1.1, E0/2.3, E0/2.4 (`tools/rules/onepiece/rules.mk`)

- [ ] **Les quatre gardes de One Piece passent**
  - Quand je lance `make rules-check GAME=onepiece` sur l'hôte
  - Alors la sortie dit `OnePiece_Regles_completes_fr_FR.md : à jour.`
  - Et elle dit `RULES_INDEX.md : à jour.`
  - Et elle dit que les 11 chapitres de `sections/` sont à jour
  - Et les tests de l'outillage finissent sur `OK`
- [ ] **Le garde d'avant-merge passe pour tous les jeux**
  - Quand je lance `make rules-check`
  - Alors la sortie finit sans erreur

## Limites connues, qui ne sont pas des écarts

- Le fil d'Ariane d'une entrée-intitulé sans titre (`1.2` « Fin de la partie », `7.1.4` « Étape de Dégâts ») n'y
  montre que son numéro ; l'intitulé se lit dans le bloc « Contexte » (⚖️ E0-9, ouvert).
- La barre de navigation reste en anglais (« Home, Games, Cards, Decks, Rules ») et `<html lang="en">` aussi : seul le
  texte des règles porte `lang="fr"` (E0/5.1.2).
- Le règlement de tournoi et les FAQ ne sont pas intégrés ; aucune seconde langue n'est chargée.
- Aucune carte One Piece n'est encore en base : le corpus est l'étape E1.

## Écarts constatés
