# ADR 0341 — Un permis One Piece de permanent est une modification `can`, jamais stockée

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0341 → 0344), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.22-le-corpus-entier-cinquieme-lot.md`

## Contexte

Cinq cartes impriment « [DON!! x1] This Character can also attack [your opponent's] active Characters ». La règle 7.1.1.2
ne donne pour cible d'une attaque que le Leader adverse et un Personnage adverse épuisé, « sauf indication contraire » :
la carte est cette indication. Le moteur en Draft savait lire une **interdiction** de permanent (« This Leader cannot
attack », la modification `cannot` relue à chaque instant par `Effect/CurrentKeywords::forbids()`), pas un **permis**.
Le vocabulaire des modifications (`State/ModifiedValue`) est aussi celui des effets en cours, que l'état sérialise.

## Décision

Un permis de permanent est une modification de genre `can`, nommée par le verbe qu'elle permet (`attack`), produite
par la seule lecture des permanents (`Effect/PermanentReading#peut-aussi-attaquer`) et relue à chaque instant
(`Effect/CurrentKeywords::allows()`), comme l'interdiction l'est. Elle n'est jamais écrite dans un effet en cours : aucun
état stocké ne la porte, et le contrat d'état ne change pas de version.

## Conséquences

- `Battle/AttackRights::targets()` ajoute les Personnages adverses actifs aux cibles d'un attaquant qu'un permis valide
  autorise ; le permis suit les restrictions de son permanent (`[DON!! x1]`).
- Un effet résolu qui donnerait ce permis pour une durée (« gains the ability to attack active Characters during this
  turn ») n'est pas lu : il demanderait d'écrire `can` dans un effet en cours, donc une montée de version de l'état.

## Corps

Un permis de permanent est une modification `can`, relue à chaque instant et jamais stockée.

## Origine

Rédigé pour la fiche 3.6.22 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#peut-aussi-attaquer`).
