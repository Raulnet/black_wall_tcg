# ADR 0167 — Une task est un contrat ou un service avec sa logique, numérotée dans sa vague ; les vagues disent la composition

**Date** : 2026-11-07
**Statut** : acceptée — remplace les ⚖️ n°1 (« un livrable sans *et* » sur la tranche) et n°5 (le contenu des vagues) de l'[ADR 0160](0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), et le point « la numérotation `task-NNN` reste unique » de l'[ADR 0161](0161-une-task-vit-dans-le-dossier-de-son-etape.md) pour les tasks cadrées après ce jour
**Décideur** : Raulnet (six messages du 2026-11-07, recopiés dans le corps, puis quatre points fixés sur recommandation)
**Task** : `docs/tasks/phase-3/E1-etage-information/0.1-l-index-lit-la-numerotation-par-vague.md` (l'outillage) ; la task-240, jamais commencée, est supprimée et réécrite en `E1/1.1` → `E1/3.4`

## Contexte

La task A de E1 avait été cadrée le 2026-11-06 en **une** fiche de sept tranches (`6c77bce4`, task-240) : l'enveloppe
Core, deux contrats et leurs résolveurs, le vocabulaire des cases, deux contextes, un test de frontière, la doctrine et
la mesure. L'ADR 0160 le permettait — la task restait l'unité, la règle « un livrable sans *et* » ne valait que pour la
tranche, et les vagues étaient décrites par leur pureté (« noyau pur », « lecture de l'état »). Raulnet l'a trouvée
trop grande et a redit le modèle qu'il avait demandé en adaptant Galactic Citizen : des tasks simples qui s'enchaînent,
une par service, numérotées dans leur vague, les vagues disant ce qu'une task **compose**.

## Décision

Une task est **un contrat ou un service, avec sa logique et ses tests**, sans « et » dans son titre. Dans une étape, les
tasks se numérotent **par vague et par position** — `0.1`, `0.2`, `1.1`, `1.2`, `2.1`… — et s'insèrent sans renuméroter
(`2.4.1` entre `2.4` et `2.5`) ; un changement tardif qui demande un nouveau contrat est une nouvelle task `1.N`, puis
la chaîne se remonte (`2.N`, `3.N`…). Les vagues sont : V0 questions ouvertes et décisions ; V1 contrats (interfaces,
entités, fixtures, enums, objets valeur) ; V2 services logiques ; V3 services métier, qui composent les V2 ; V4 exposants
(endpoint, commande) ; V5 consommateurs (front, worker, scénario).

## Conséquences

- Le fichier d'une task est `docs/tasks/{chantier}/E{n}-{slug}/{vague}.{position}-{slug}.md`, son identifiant complet
  `{chantier}/E{n}/{vague}.{position}`, unique par construction ; la vague se déduit du numéro et l'en-tête ne la répète
  pas.
- Les tasks déjà **livrées** sous `task-NNN` (235 à 239, 237) **gardent leur numéro** : on ne renumérote jamais. L'index
  lit les deux formes. Une task cadrée et jamais commencée se supprime et se réécrit à la nouvelle forme.
- Une dépendance s'écrit `1.2` dans l'étape et `E0/task-236` ou `E0/0.3` hors de l'étape ; elle ne va que vers l'avant —
  vague croissante dans une étape, étape croissante dans un chantier — et `make tasks-check` refuse le reste.
- L'outil d'index (`tools/docs/tasks_index.py`) apprend la nouvelle forme par une task **0.1 de E1**, affectée à
  `opus-moteur` : la première task de la forme la valide.
- Les tranches restent possibles à l'intérieur d'une task, **trois au plus**, chacune un pas vérifiable seul ; une fiche
  qui en demande davantage est plusieurs tasks.
- `.claude/DECOUPAGE.md` est réécrit sur ces points (niveaux, en-tête, vagues, règles 1, 2 et 7, gabarit du README).
- La task-240 est supprimée et réécrite en treize tasks de E1 (`1.1` → `3.4`), cadrées le jour même ; l'index ne les lit
  qu'à la livraison de la 0.1, qui les valide.

## Corps

Les messages de Raulnet du 2026-11-07, mot pour mot, dans l'ordre :

> la task 240 n'est pas trop grande ?

> J'avais demande de suivre le même decoupage que pour le project galactic_citizen, avoir justement des task simple qui
> s'enchaine

> Normalement, les Etapes ou Wagues on pour numéro 0 = OQ, 1 contract(interface, entity, fixtures, enum, etc...), 2 pour
> les service logic, 3 service métier (qui utilise les service logic), 4 exposant (endpoint, command, etc...) 5 consomer
> (FRont, worker, etc..)

> Et chaque task doit contenir sa logic, donc si on as plusieur service on va avoir 1.1, 1.2, 1.3, etc...

> Numerotation ici nous somme sur la Phase 3, les task sont numéroté par étape. 0.1-blablabbla, 0.2, ..., 1.1, 1.2, 1.3,
> etc... Important si on doit fair eune modif en 4 et que çà inclus un nouveaux contract, refaire une nouvelle task en
> 1.4 puis remonté la chaine. Si on à besoin de refaire une task intermediare entre 2.4 et 2.5 on fait 2.4.1, 2.4.2,
> etc...

> On va redefinir le decoupage avant de poursuivre. Sinon on va faire des update dasn les task au milieux du travail

> Au besoin supprimer les task qui non pas été commncer et les récrire avec la nouvelle numerotation et decoupage

Puis les quatre points fixés le même jour, chacun sur la recommandation de Fable :

1. **La forme du fichier et de l'identifiant** : `E1/1.1-slug.md`, identifiant `phase-3/E1/1.1`.
2. **Les tasks déjà cadrées sous `task-NNN`** gardent leur numéro ; la nouvelle forme commence à E1.
3. **L'outillage** : une task 0.1 de E1, par `opus-moteur`.
4. **La notation d'une dépendance** : `1.2` dans l'étape, `E0/0.3` ailleurs.

## Origine

Conversation du 2026-11-07 (session Fable), consignée le jour même ; la fiche à sept tranches qu'elle recoupe est le
commit `6c77bce4` (task-240).
