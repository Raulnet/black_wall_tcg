# Task 18 — Les émetteurs des événements de combat

**En file (Raulnet, 2026-08-16 soir) — derrière la task-17.** Pur moteur.

## Le fait

La task-06 a créé les FAITS (les désignations Attacker/Defender assignées par la 323.2, les
Conquers, les Moves) sans écrire les ÉMETTEURS d'événements correspondants. Résultat mesuré :
**136 cartes refusées sous `unemitted_event`** — `conquered` ×30, `move_completed` ×19 (côté
écouteurs), `gains_attacker_designation` ×16, `gains_defender_designation` ×9, etc. Cas
motivant, trouvé par Raulnet en partie : `Overzealous Fan` (« *When I defend…* ») — injouable
parce que rien n'émet « je deviens défenseur », alors que le Cleanup l'assigne déjà.

## Ce que la task fait

Émettre les événements depuis les faits existants — la même mécanique que `PlayCard::begin()`
(353) et `ScoreHolds` (469.2) : `EmittedEvent` + la file transitoire de `Boardgame`, jamais
sérialisée. Les sites sont les producteurs de faits : la 323.2 (désignations), le Scoring
(Conquer), `StandardMove` (le Move côté écouteurs — vérifier ce qui est déjà émis par la
319.8 et ce qui manque aux triggers). Chaque événement avec sa règle, vérifiée au grep.

## Réserve honnête

L'émetteur est nécessaire, pas toujours suffisant : l'effet de la carte doit AUSSI être
exécutable (`Overzealous Fan` enchaîne un choix optionnel + un kill de soi + un move ciblé —
elle touchera peut-être `choose`/ciblage ensuite). La mesure avant/après d'`effects:coverage`
dit ce qui s'ouvre réellement ; les cartes qui restent refusées changent de motif, jamais ne
disparaissent en silence.

## Critères

- `effects:coverage` avant/après par motif ; la liste jouable ne gagne que des cartes dont
  l'effet complet est exécutable.
- Un scénario rejouable où un événement de combat déclenche réellement une capacité en partie.
- `make test`/`stan`/`cs` verts ; roadmap et doc à jour dans le même geste.
