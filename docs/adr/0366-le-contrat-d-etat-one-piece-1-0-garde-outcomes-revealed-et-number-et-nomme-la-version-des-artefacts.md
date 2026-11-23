# ADR 0366 — Le contrat d'état One Piece 1.0 garde `outcomes`, `revealed` et `number`, et chaque snapshot nomme la version des artefacts `CardAst`

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur les trois questions enregistrées par la fiche E5/1.4 — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md`,
`docs/tasks/one-piece/E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md`

## Contexte

La fiche E5/1.4 a figé le contrat d'état 1.0 (ADR 0365) et relevé trois points : `resolution.outcomes` et
`resolution.revealed` décrivent le dernier fait et non la partie ; `number` répète dans la file des effets le numéro que
l'identité de la carte donne déjà ; le snapshot ne dit pas quels artefacts `CardAst` ont joué la partie, alors qu'il nomme
des effets et des nœuds par les identifiants que le compilateur leur donne.

## Décision

1. `resolution.outcomes` et `resolution.revealed` **restent** dans le snapshot.
2. `number` **reste**.
3. **Chaque snapshot nomme la version des artefacts `CardAst`** qui jouent la partie : une clef de plus dans l'état.

## Conséquences

- Lecture de Fable : tant qu'aucun snapshot n'est écrit en base — c'est-à-dire avant la livraison de la fiche E5/4.3 — le
  contrat se complète **sans changer de numéro** : la clef de version des artefacts, et toute clef qu'un lot du moteur
  ajoute d'ici là, entrent dans la 1.0. À partir du premier snapshot stocké, toute clef nouvelle monte la version.
- La clef de version des artefacts s'écrit avec la fiche E5/4.3, qui crée l'état d'origine.
- Une partie dont les snapshots nomment une version d'artefacts que le moteur ne sert plus se relit, mais ne se reprend
  pas : la relecture le dit au lieu de mal lire.

## Corps

Le contrat d'état One Piece 1.0 garde `outcomes`, `revealed` et `number` ; chaque snapshot nomme la version des artefacts
`CardAst` qui jouent la partie.

## Origine

Réponses de Raulnet du 2026-11-23 aux trois questions de la fiche E5/1.4.
