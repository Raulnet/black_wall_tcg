# ADR 0201 — Le dictionnaire des mots-clefs One Piece porte la forme anglaise, et l'extracteur lit la langue de la carte

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet ([ADR 0199](0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md), « le dictionnaire des mots-clefs porte la forme imprimée dans les deux langues ; l'identifiant est le même ») — forme du schéma rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/1.3.1-le-dictionnaire-des-mots-clefs-porte-la-forme-anglaise.md`

## Contexte

L'ADR 0199 fait entrer dans le corpus des cartes que seule la liste officielle anglaise sert. Leur texte imprime
`[Blocker]`, pas `[Bloqueur]` : sans forme anglaise, l'extracteur n'y reconnaît aucun mot-clef. `keywords.json`
(schéma 1.0) et `bracket-exclusions.json` (schéma 1.0) ne portent que la forme française.

## Décision

- `Keywords.schema.json` passe en **1.1** : chaque entrée porte un champ obligatoire `english`, soit
  `{printed, card, variants}` — la forme imprimée sur une carte anglaise, le numéro de cette carte témoin, et les
  graphies anglaises attestées chacune avec sa carte —, soit `null` quand aucune carte anglaise récoltée ne
  l'imprime. **Aucune forme n'est traduite ni devinée** : un `null` est un aveu mesuré.
- `BracketExclusions.schema.json` passe en **1.1** : chaque exclusion porte `english`, `{form, card}` ou `null` ;
  `BracketExclusions::of()` répond à la forme anglaise par la même exclusion.
- `OnePieceKeywordExtractor::extract($text, $trigger, $language)` prend la langue de la carte, `fr` par défaut (tous
  les appelants actuels inchangés) ; `en` lit `english`. Une langue inconnue lève. Une forme d'une langue n'est
  jamais essayée sur une carte de l'autre. La normalisation typographique est la même pour les deux langues.
- L'identifiant ne change pas : `[Bloqueur]` (`fr`) et `[Blocker]` (`en`) sont tous deux `blocker`.

## Conséquences

- Trois entrées ont `english: null` sur la récolte du 2026-11-15 (`rush_character`, `unblockable`,
  `end_of_opponents_turn`) ; une récolte qui les imprime les remplit, avec leur carte témoin.
- La forme anglaise non bracketée `Trash` se lit comme `Défausser` : sensible à la casse, mot entier ; le verbe en
  minuscule et la zone « your trash » ne sont pas lus — le même plafond que ⚖️ E1-12, mesuré dans la fiche.
- Le garde `onepiece:keywords:discover` sur le corpus anglais reste hors de cette décision (2.1.6).

## Origine

Fiche 1.3.1 de l'étape E1 du chantier One Piece, cadrée le 2026-11-15.
