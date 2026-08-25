# Task 34 — deck-analyse : le profileur lit `determiner: self` de travers (15 cartes)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Pipeline **deck-analyse** (KPI), pas moteur :
une tranche, zéro schéma de partie, zéro CSS. Un KPI publié est **faux** aujourd'hui, et la
baseline suivie l'a dit : à la task-27, `resources/deck-baseline/riftbound.json` a bougé
(`combatModifiers.modifierCopies.byScope.self`, q3 5 → 6) pour un changement d'**un** artefact —
attribué à un défaut **préexistant** du profileur, non corrigé là parce qu'il aurait noyé un diff
d'artefact dans un diff de KPI de tout le corpus.

## Le fait

`RiftboundBoardKpi` (l. ~1424, `byScope = ['self', 'board', 'target']`) lit un `modifier` dont la
cible porte `determiner: 'self'` comme « la carte se grandit **elle-même** ». Or `self` est aussi la
forme que `TargetNodeFactory::forReference()` écrit sur **toute référence** (`reference.role:
target_binding`, `event_param`) — « *ready **it*** », « *give **that unit** +1* ». Mesuré à la
task-27 : **15 cartes** mal classées (14 `target_binding` + 1 `event_param`) rangées en `self` au
lieu de `target`.

## Références

- `docs/DECK_ANALYSE.md` (la couche générique), `src/Plugin/Riftbound/document/deck-analyse/`
  (`kpi-board.md` — le KPI concerné, `verification.md`, `limits.md`), `docs/tasks/task-27-…`
  section « livrée » (la mesure et l'attribution).
- `RiftboundBoardKpi`, `TargetNodeFactory::forReference()`, le schéma CardAst (`reference.role`).
- `riftbound:deck-analyse:remeasure` (429 valeurs), `app:deck:baseline` (le fichier suivi),
  `resources/deck-baseline/riftbound.json`.
- `docs/PROJECT_GUIDELINES.md` — un seuil est mesuré, jamais choisi ; une distribution qui bouge se
  publie avec sa cause.

## Spécification — une tranche

1. Le profileur distingue un **vrai** `self` (`reference.role: self`, ou aucune référence —
   « *I get +1* ») d'une **référence** (`role: target_binding` → `target` ; `event_param` → la
   portée du sujet de l'événement, à trancher par la lecture des 15 cartes) — par la **forme** de
   l'artefact, jamais par un nom de carte.
2. Un test sur fixtures qui tient les trois formes, et un test **daté** sur les 15 cartes réelles
   (elles sont nommées dans le dossier de la task-27).
3. `make deck-remeasure` : l'écart attendu est **non nul** et c'est le résultat — publié valeur par
   valeur (`kpi-board.md` gagne son paragraphe daté). `app:deck:baseline` régénérée et **committée**
   avec le diff expliqué ligne par ligne.
4. `riftbound:playbook:derive` : aucun playbook ne devrait bouger (les chaînes ne lisent pas ce
   KPI) — mesuré, un écart se publie.

## Décisions ⚖️

### ⚖️ n°1 — la portée d'un `event_param`

« *When you play a unit, give **it** +1* » : la cible est l'unité jouée — ni `self` ni une cible
désignée. **Option A** : `target` (c'est un autre objet que la carte) ; **Option B** : une quatrième
portée `event` (« l'objet de l'événement ») — un champ de plus dans un payload que la baseline
distribue, donc une montée de version du KPI. **Recommandation : A**, en nommant la perte (un
lecteur ne distingue plus « ciblé » de « désigné par l'événement ») dans `limits.md` — une seule
carte est concernée.

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

`remeasure` : N valeurs déplacées, toutes attribuées ; baseline : diff committé et expliqué ;
`make test` +N ; `deck` suite verte ; aucune autre distribution ne bouge que celles nommées.

## Hors périmètre — nommé

Les autres lectures du profileur (aucune n'a été mesurée fausse), le moteur, `ChainLink`.
