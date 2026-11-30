# ADR 0486 — Cinq réponses de Raulnet sur les remplacements et la protection qui joue (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.27` de `docs/tasks/one-piece/E5-moteur/`

## Contexte

La E5/4.27 sert les mouvements et les lignes de journal d'un remplacement appliqué (« au lieu d'être mis K.O., … ») et d'une protection qui joue. Sa livraison a enregistré cinq questions, le code portant l'option A de chacune.

## Décision

Les cinq questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Les deux lignes.** A — `effect.replace` « {cardname}: instead » / « {cardname} : à la place », `effect.prevent` « {cardname} is protected » / « {cardname} est protégé » ; B — une autre formulation, dont `effect.replace` qui nomme le fait remplacé (« … à la place du K.O. »). Réponse : « B, à la place du K.O. ».
2. **Où sert `replace` quand l'action demande encore.** A — au rang où le siège applique le remplacement, avec `effect.replace`, les mouvements de l'action au rang de la dernière désignation ; B — au rang où le K.O. est remplacé, juste avant les mouvements. Réponse : « A ».
3. **Les champs de `prevent`.** A — `seat` le siège de la carte protégée, `by` le nom de l'effet en cours ; B — `seat` le siège dont le K.O. échoue, `by` la carte source de la protection ; ou les deux, A gardé et la carte source ajoutée. Réponse : « les deux ».
4. **La ligne d'un refus suivi du K.O.** A — `effect.decline` seule ; B — `effect.decline` puis `battle.ko` ou `effect.ko`. Réponse : « B ».
5. **L'ordre dans le rang d'un remplacement appliqué.** A — `effect` (`executed`), `replace`, puis les mouvements ; B — `replace` d'abord. Réponse : « A ».

## Conséquences

- `effect.replace` nomme le fait remplacé : « {cardname} : à la place du K.O. » en français, « {cardname}: instead of the K.O. » en anglais. Lecture de Fable, dite à Raulnet le même jour et non contredite : quand le fait remplacé n'est pas un K.O., la ligne nomme ce fait de la même façon ; `effect.prevent` garde son texte.
- `replace` reste servi au rang où le siège applique le remplacement, et l'ordre `effect`, `replace`, mouvements ne bouge pas.
- `prevent` garde `seat` (le siège de la carte protégée) et `by` (le nom de l'effet en cours) et porte en plus la carte source de la protection.
- Un refus suivi du K.O. écrit deux lignes : le refus, puis le K.O.
- Une task E5 applique les points 1, 3 et 4 ; l'écran lit le champ nouveau de `prevent` par une task E6 s'il le montre.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
