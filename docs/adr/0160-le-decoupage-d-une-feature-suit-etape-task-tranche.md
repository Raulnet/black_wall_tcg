# ADR 0160 — Le découpage d'une feature suit étape → task → tranche, l'index se génère, la fiche s'écrit

**Date** : 2026-11-01
**Statut** : acceptée — son point « les tasks restent plates » est remplacé par [ADR 0161](0161-une-task-vit-dans-le-dossier-de-son-etape.md) ; ses ⚖️ n°1 (« un livrable sans *et* » sur la tranche) et n°5 (le contenu des vagues) sont remplacés par [ADR 0167](0167-une-task-est-un-service-numerote-dans-sa-vague.md)
**Décideur** : Raulnet (six ⚖️ de la task-235 confirmés le 2026-11-01, chacun sur sa recommandation)
**Task** : `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md`

## Contexte

La phase 3 de `.agent/roadmap.md` est écrite en six étapes, mais rien dans le dépôt ne portait le niveau « étape » entre
la task (234 dossiers plats) et la phase (une section de la roadmap), et le suivi des plans 24 → 34 vivait hors dépôt,
dans `.local/last_task_reporting.md`.

## Décision

Une feature se découpe en chantier → étape (un `README.md` par étape sous `docs/tasks/{chantier}/`) → task (plate,
numérotée, avec un en-tête d'une ligne) → tranche ; l'index `docs/tasks/INDEX.md` se génère depuis les en-têtes et les
README, le corps d'une task s'écrit à la main.

## Conséquences

- La task reste l'unité (dossier, numéro, mesure) ; la règle « un livrable sans *et* » s'applique à la **tranche**
  (⚖️ n°1).
- Les tasks d'avant la forme ne sont pas rétro-taguées : l'index les compte en une ligne sans les lister (⚖️ n°2).
- `tools/docs/checklist.py` est rapatrié de Galactic Citizen et adapté ; la fiche `VALIDATION.md` d'un chantier se coche
  par `make checklist` (⚖️ n°3).
- Le suivi vit dans `.claude/SUIVI.md`, une page ; l'historique des plans 24 → 34 est recopié mot pour mot dans
  `docs/tasks/journal-plans-24-a-34.md` (⚖️ n°4).
- Les six vagues se nomment `V0`–`V5`, avec les contenus de ce dépôt (⚖️ n°5).
- Un seul `docs/tasks/INDEX.md`, une table par chantier, vérifié par `make tasks-check` dans `make docs-check` (⚖️ n°6).
- La méthode — niveaux, en-tête, vagues, huit règles, gabarits, procédure de cadrage — vit dans `.claude/DECOUPAGE.md` ;
  aucun des trois fichiers `INDEX.md`, `SUIVI.md`, `DECOUPAGE.md` n'est importé par un `CLAUDE.md`.

## Corps

`docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md`, commit `23c9363b`, section
« La forme retenue », mot pour mot :

<a id="forme-235"></a>
## La forme retenue — quatre niveaux, dont un seul est nouveau

```
phase        .agent/roadmap.md                          existe : une section, des cases [ ]
  étape      docs/tasks/{chantier}/E{n}-{slug}/README.md   NOUVEAU : objectif, critère de sortie, table des tasks, vagues vides
    task     docs/tasks/task-NNN-*.md                   existe : plat, numéroté, stable — reçoit un EN-TÊTE d'une ligne
      tranche  « ## Tranches » de la task                existe : T1, T2… ; T2.1 s'insère, jamais ne renumérote
```

**Les tasks restent plates et numérotées.** Déplacer 234 fichiers dans des dossiers casserait des centaines de liens par
ancre (`check_anchors` les tient) pour un gain nul : l'appartenance d'une task à une étape est une **ligne d'en-tête**,
lue par l'index, pas un chemin. `{chantier}` est le nom du chantier qui regroupe les étapes — `phase-3` ici ; un Set
(`set-xxx`), un chantier d'écran ou un plugin en auront un autre, et c'est ce qui rend la forme réutilisable pour les
**futures features** : une feature = une étape dans un chantier, cadrée par le même README.

**L'en-tête d'une task**, une ligne après le titre, la seule chose que l'index lit :

```markdown
**Étape :** phase-3/E1 · **Statut :** cadrée | en cours | livrée | abandonnée · **Dépend de :** task-236, task-237 · **Vague :** V2
```

**Les six vagues**, renommées pour ne pas prétendre être l'outil d'un autre projet, et posées sur les couches que
l'ADR 0065 sépare déjà (`Game/` applique des valeurs, `Game/Decision/` lit des vues, `Service/GameSetup/` arbitre) :

| Vague | Contenu | Validation |
|---|---|---|
| **V0** décisions | les ⚖️ de la guideline tranchés, les ADR écrits, la doctrine réécrite au présent | l'ADR existe, `make adr-index` |
| **V1** contrats | interfaces Core, schémas JSON versionnés, dictionnaires, enveloppes, fixtures et scénarios | relu, versionné |
| **V2** noyau pur | services sans état externe (croyance, évaluateur, `D(S)`) | tests unitaires |
| **V3** lecture de l'état | services qui lisent snapshots, index, sessions — `Decision/` lit des vues | tests sur fixtures |
| **V4** exposition | commande console, politique dans `RiftboundSeatPolicyResolver`, API | `game:measure` rejoué, écart publié |
| **V5** écran et scénario | la vue, l'e2e court, le scénario joué | `VALIDATION.md` cochée par Raulnet |

**Les règles, adaptées** (elles vont dans `.claude/DECOUPAGE.md`, voir [T1](#tranches-235)) :

1. **Une tranche = un livrable vérifiable seul**, sans « et » dans son titre ; une task en a plusieurs et se ferme quand
   toutes le sont ou sont nommées hors périmètre.
2. **Les dépendances ne vont que vers l'avant** : une task de `E2` ne dépend que de tasks de `E0`–`E2`, jamais de `E3`.
3. **Un contrat livré ne change que par version + ADR** : schéma, index, dictionnaire. Pas de modification silencieuse.
4. **Un service orphelin est normal** : une V2 livre un service que rien n'appelle, sa validation est son test.
   L'`EffectExecutor` de la task-04 l'a été pendant quinze tasks.
5. **Pas de README d'étape vide** : si une vague n'a rien à livrer, le README le dit en une ligne et aucune task n'est créée.
6. **Les points d'extension se posent en V1** : chaque contrat dit ce que les étapes suivantes y ajouteront.
7. **On ne renumérote jamais, on insère** : une task garde son numéro (c'est déjà vrai depuis la 01), une tranche
   insérée est `T2.1`, une task abandonnée garde son fichier et passe `abandonnée` avec sa raison.
8. **Mécanique et décision découplées** (ADR 0065) : une task de politique livre le mécanisme ; la valeur vient du plan
   ou des simulations. C'est la règle que Galactic Citizen n'a pas et que ce dépôt ne peut pas omettre.

**Origine** : `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md#forme-235`, commit `23c9363b` ; les six ⚖️ confirmés par Raulnet le 2026-11-01, consignés ici le jour même.
