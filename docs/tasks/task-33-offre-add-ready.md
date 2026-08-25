# Task 33 — l'offre `add:ready:` sur une ressource déjà consommée (429.1, 164.2)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Moteur, **une tranche**, zéro schéma, zéro CSS,
zéro JS. Un défaut d'**offre** trouvé par la task-31 : `best_score:uniform` choisissait
`add:ready:` — annuler un tap —, le moteur le refusait (429.1), et le siège rechoisissait
indéfiniment. La politique a été corrigée (`MainPhaseActionKind::Undo` retiré des candidates) ;
**l'offre, elle, ment toujours**, et un humain le rencontre en `422`.

## Le fait

`RiftboundTurnActions::addActions()` offre `add:ready:{id}` pour **toute** rune épuisée du siège,
que l'Energy qu'elle a produite soit encore dans le Rune Pool ou déjà dépensée. La 429.1 (l'annulation
d'un `[Add]` — vérifier le numéro exact et le texte) ne l'autorise que tant que la ressource est là ;
`AddAbilities` `#undo` applique cette garde à l'exécution (la même que la reprise 444.2.a, ⚖️ de la
5.1.5 : « reviennent les runes dont le produit est ENCORE dans le pool »). L'offre et l'exécution ne
sont donc pas d'accord, ce que `.agent/moteur.md` `#plus-de-legalactions` interdit : « *`POST /action`
vérifie l'appartenance à l'offre* » suppose que l'offre soit vraie.

Même question pour `add:takeback:` (le recyclage repris, 164.2.b) — à mesurer.

## Références

- `RiftboundTurnActions::addActions()` (l. ~418), `MainPhaseViewFactory` (« les deux verbes qui
  défont »), `AddAbilities` `#undo`, `MainPhaseActionKind::Undo`, `RefusalCode`.
- `docs/tasks/task-31-card-scorer.md` (le défaut trouvé, « reste ouvert et nommé »),
  `docs/tasks/task-19-…` §5.1.5 (le ⚖️ « produit encore dans le pool »).
- `.agent/moteur.md` entrée `discretionary` (la 164.2), `pay`.

## Spécification — une tranche

1. `addActions()` n'offre `add:ready:` / `add:takeback:` **que** si la garde de `#undo` répond oui —
   la **même** fonction, jamais une seconde lecture du pool (`#jamais-deux-listes`).
2. `assertLegal` inchangé : le refus 429.1 reste pour qui contourne la liste, avec son code.
3. Tests : offre avant/après un paiement partiel (une rune tapée, son Energy dépensée par une carte
   → `add:ready:` disparaît ; une rune tapée pour rien → il reste) ; un test d'API ; le journal
   (`alternatives`) cesse de lister une annulation impossible — mesuré sur une partie CPU.
4. `unplayable` de la main : inchangé (les runes ne sont pas des cartes de main).

## Décisions ⚖️

### ⚖️ n°1 — le journal des parties passées

Les `alternatives` consignées avant cette task portent des `add:ready:` que le siège ne pouvait pas
prendre. **Option A** : ne rien réécrire (un snapshot est immuable, `.agent/database.md` — et une
alternative fausse est un fait daté) ; le dossier le dit. **Option B** : une migration qui les
retire — une réécriture de l'histoire. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

`make test` +N, Lux/Garen : identique attendu (aucune politique ne prend une annulation ;
`best_score` les retire déjà) — un écart serait un défaut ; `alternatives` par décision de Main
Phase : compte avant/après sur 30 parties (le chiffre qui dit ce que l'offre mentait).

## Hors périmètre — nommé

La politique de paiement (`most_runes_ready`), la 444 (elle lit une autre offre), `unplay:`.
