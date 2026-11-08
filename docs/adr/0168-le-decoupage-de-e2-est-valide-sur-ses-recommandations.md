# ADR 0168 — Le découpage de E2 est validé A → D, ses neuf ⚖️ sur leur recommandation

**Date** : 2026-11-08
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour le cadrage E2, tu peux écrire les fiches* », après lecture de `CADRAGE.md` : le découpage et les neuf ⚖️ pris sur leur recommandation)
**Task** : `docs/tasks/phase-3/E2-chaine-offline/CADRAGE.md` (le découpage proposé ; les trente-deux fiches `1.1` → `5.2` se cadrent dans ce dossier le même jour)

## Contexte

L'étape E2 de la phase 3 (la chaîne offline, guideline §14 point 2) a eu son découpage **proposé** le 2026-11-08
(`CADRAGE.md`, commit `08f98cc6`), pendant que la 5.1 de E1 se livrait : quatre blocs A → D, trente-deux tasks au grain
de l'ADR 0167, le ⚖️ n°7 de la guideline et huit ⚖️ `E2-1` → `E2-9` que le découpage faisait apparaître, chacun avec une
recommandation.

## Décision

Le découpage A (l'index général élargi) → B (le Play) → C (le Playbook v2) → D (l'index du deck) est validé tel quel,
et les neuf ⚖️ sont tranchés sur leur recommandation.

## Conséquences

- **n°7 (guideline), les noms** : la classification vit dans `Ast/Index/Classification/` ; le Play, son magasin et le
  compilateur dans `Service/Playbook/` ; les objets valeur que la décision lira (`DeckIndex`, `CardUsage`, la v2 de
  `DeckPlaybook`, les objets du Play) dans `Game/Decision/Playbook/`, sous le test de frontière de E1. L'« interpréteur du
  Playbook » est le compilateur plus le lecteur ; l'évaluateur et l'arbitre se nomment en E3.
- **E2-1** : la classification vit dans `InteractionIndex.json`, section `classification`, schéma 1.2 → 1.3, un 1.2
  restant lisible ; le fichier reste gitignoré et reconstruit.
- **E2-2** : la version de classification est le couple schéma de l'index × empreinte `sha256` du JSON canonique de la
  section ; exposée par le lecteur, **enregistrée nulle part en E2** — E3 l'écrit dans `session_decisions.detail` avec la
  première politique qui lit l'index du deck.
- **E2-3** : les trois familles de `08-6-4` sont écrites en E2 comme Plays `common` / `candidate`, à la main, préconditions
  limitées au vocabulaire de E2, contenu stratégique minimal et dit.
- **E2-4** : le vocabulaire des préconditions est un enum fermé, réduit aux variables observées que `PublicFacts` et le
  Playbook savent servir ; les dérivées s'insèrent en E3 (règle 7 de `DECOUPAGE.md`) ; un Play qui nomme un cas absent est
  refusé à la lecture.
- **E2-5** : le vecteur de réservation a les quatre dimensions de §5.1 (`energy`, `power`, `cards`, `might`), enum fermé,
  extension par version + ADR.
- **E2-6** : le magasin est `Resources/Plays/{id}.json`, suivi dans git, schéma dans `Resources/Schema/Play.schema.json` ;
  le `PlayStore` distingue « aucun Play référencé » de « aucun Play dans le magasin ».
- **E2-7** : les sept données du deck de §5.2 sont déclarées par le schéma v2 et écrites en **aveux** (`Term`
  `unavailable` / `not_derived`, `derivedFrom.values` avec `measure: none`) ; aucune valeur avant E3.
- **E2-8** : les 34 Playbooks passent en v2 en une task, 34 diffs relus ; la preuve que la v2 englobe la v1 est
  `game:measure` identique graine par graine ; un fichier v1 reste en fixture.
- **E2-9** : `riftbound:deck-index:build` est une commande séparée, câblée après `playbook:derive` dans `make deck-index`,
  jamais dans `make db` ; `make deck-index-check` recompile et rougit sur un diff, appelé par `make rules-check`.
- L'ordre des tasks est celui des vagues (`1.1` → `5.2`), un seul agent à la fois ; chaque task rejoue les deux
  `riftbound:game:measure` et publie l'écart, qui doit être nul graine par graine sur toute l'étape.
