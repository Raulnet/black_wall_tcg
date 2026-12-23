# Découper une feature — chantier, étape, task, tranche

**Le fichier qu'on ouvre pour cadrer une feature**, quelle qu'elle soit. Il dit comment le TRAVAIL est fait ; un
`.agent/*.md` dit comment le CODE est fait. Il n'est importé par aucun `CLAUDE.md`. Il est tenu par Fable, sur décision
Raulnet, et chaque changement de règle passe par un ADR —
[ADR 0160](../docs/adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), cadré par la
[task-235](../docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md#forme-235),
puis [ADR 0167](../docs/adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) (2026-11-07 : une task est un
contrat ou un service, numérotée dans sa vague ; les vagues disent la composition).

<a id="niveaux"></a>
## Les quatre niveaux

```
phase        .agent/roadmap.md                             une section, des cases [ ]
  étape      docs/tasks/{chantier}/E{n}-{slug}/README.md   objectif, critère de sortie, table des tasks, vagues
    task     docs/tasks/{chantier}/E{n}-{slug}/{vague}.{position}-{slug}.md   UN contrat ou UN service, numéroté dans sa vague — porte un EN-TÊTE d'une ligne
      tranche  « ## Tranches » de la task                   optionnelles, trois au plus, chacune un pas vérifiable seul
```

- **Une task à en-tête vit dans le dossier de son étape** ([ADR 0161](../docs/adr/0161-une-task-vit-dans-le-dossier-de-son-etape.md)) :
  son chemin et sa ligne d'en-tête disent la même étape, et `make tasks-index` refuse qu'ils divergent.
- **Une task se numérote dans sa vague, par étape** ([ADR 0167](../docs/adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md)) :
  `0.1`, `0.2`, `1.1`, `1.2`, `2.1`… — la vague est le premier chiffre, la position l'ordre dans la vague ; l'identifiant
  complet est `{chantier}/E{n}/{numéro}`, unique par construction. **Une task = un contrat ou un service, avec sa logique
  et ses tests** : trois services, c'est `2.1`, `2.2`, `2.3`. Les tasks livrées avant le 2026-11-07 (`task-235` → `239`,
  `237`) gardent leur numéro `task-NNN` et leur en-tête ; une task cadrée et jamais commencée se réécrit à la nouvelle forme ; l'index lit les deux formes. Les tasks d'avant toute forme
  restent à plat, sans en-tête.
- **`{chantier}`** nomme ce qui regroupe des étapes : `phase-3` ; un Set (`set-xxx`), un chantier d'écran ou un plugin
  en a un autre. **Une feature = une étape dans un chantier**, cadrée par le même README.
- **Ce qui se génère, ce sont les INDEX** (`make tasks-index`), jamais une fiche : le corps d'une task est son
  raisonnement et il s'écrit à la main. Il y a un index général, `docs/tasks/INDEX.md`, qui couvre tous les chantiers, et
  un par chantier, `docs/tasks/{chantier}/INDEX.md`, qui ne porte que ses étapes et ses tasks, sous un bilan par étape
  ([ADR 0899](../docs/adr/0899-chaque-chantier-a-son-index-des-tasks-dans-son-dossier.md)). `make tasks-check` les
  vérifie tous.
- Les tasks d'avant cette forme n'ont pas d'en-tête ; l'index les **compte** sans les lister. Une task reprise reçoit son
  en-tête le jour où elle reprend.

<a id="en-tete"></a>
## L'en-tête d'une task

La ligne 3 de la task, juste après le titre (`# 1.2 — {titre}`) et une ligne vide. C'est la **seule** chose que l'index
lit d'une task (avec son titre, ligne 1) :

```markdown
**Étape :** phase-3/E1 · **Task :** 1.2 · **Statut :** cadrée · **Dépend de :** 1.1, E0/task-236
```

| Champ | Valeurs |
|---|---|
| Étape | `{chantier}/E{n}` — l'étape doit avoir son `README.md` |
| Task | le numéro du fichier : `{vague}.{position}`, ou `{vague}.{position}.{insertion}` (`2.4.1`) ; la vague est le premier chiffre, `0` à `5` |
| Statut | `cadrée`, `en cours`, `livrée`, `abandonnée — {raison}` (la raison est obligatoire, règle 7) |
| Dépend de | `—`, ou des numéros séparés par `, ` : `1.2` dans la même étape, `E0/0.3` ou `E0/task-236` dans une autre étape du chantier |

Les tasks cadrées avant l'ADR 0167 gardent leur en-tête d'origine
(`**Étape :** … · **Statut :** … · **Dépend de :** task-NNN · **Vague :** V2`), que l'index lit aussi.

Une ligne 3 qui commence par `**Étape :**` sans respecter l'une de ces deux formes fait **échouer** la génération, et donc
`make docs-check` : un en-tête à moitié écrit est un défaut, pas une task sans en-tête.

<a id="vagues"></a>
## Les six vagues

Une vague dit ce qu'une task **compose** ([ADR 0167](../docs/adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md)) :
une V3 utilise des V2, une V4 expose une V3, une V5 consomme une V4. Elles se posent sur les couches que l'ADR 0065
sépare déjà (`Game/` applique des valeurs, `Game/Decision/` lit des vues, `Service/GameSetup/` arbitre).

| Vague | Contenu | Validation |
|---|---|---|
| **V0** questions ouvertes et décisions | les ⚖️ tranchés, les ADR écrits, la doctrine réécrite au présent, l'outillage de la méthode | l'ADR existe, `make adr-index` |
| **V1** contrats | interfaces, entités, objets valeur, enums, fixtures, schémas JSON versionnés, dictionnaires | relu, versionné |
| **V2** services logiques | un service qui ne compose que des contrats : pur, sans état externe | tests unitaires |
| **V3** services métier | un service qui compose des services logiques et lit l'état (snapshots, index, sessions — `Decision/` lit des vues) | tests sur fixtures |
| **V4** exposants | commande console, endpoint, politique dans `RiftboundSeatPolicyResolver` | `game:measure` rejoué, écart publié |
| **V5** consommateurs | le front, un worker, le scénario joué, l'e2e court | `VALIDATION.md` cochée par Raulnet |

<a id="regles"></a>
## Les huit règles

1. **Une task = un contrat ou un service, avec sa logique et ses tests**, sans « et » dans son titre ; ses tranches, s'il
   y en a, sont trois au plus et chacune un pas vérifiable seul. Une fiche qui en demande davantage est plusieurs tasks.
2. **Les dépendances ne vont que vers l'avant** : dans une étape, vers une vague inférieure ou égale ; dans un chantier,
   vers une étape inférieure ou égale — une task de `E2` ne dépend que de tasks de `E0`–`E2`, jamais de `E3`.
   `make tasks-index` refuse une dépendance vers l'arrière et nomme les deux tasks.
3. **Un contrat livré ne change que par version + ADR** : schéma, index, dictionnaire. Pas de modification silencieuse.
4. **Un service orphelin est normal** : une V2 livre un service que rien n'appelle, sa validation est son test.
5. **Pas de README d'étape vide** : si une vague n'a rien à livrer, le README le dit en une ligne et aucune task n'est
   créée.
6. **Les points d'extension se posent en V1** : chaque contrat dit ce que les étapes suivantes y ajouteront.
7. **On ne renumérote jamais, on insère** : entre `2.4` et `2.5` s'insère `2.4.1` ; un changement en V4 qui demande un
   nouveau contrat est une nouvelle task `1.N`, puis la chaîne se remonte (`2.N`, `3.N`…) ; une task abandonnée garde
   son fichier et passe `abandonnée — {raison}`.
8. **Mécanique et décision découplées** (ADR 0065) : une task de politique livre le mécanisme ; la valeur vient du plan
   ou des simulations.

<a id="cadrage"></a>
## La procédure de cadrage

1. Ouvrir le `README.md` de l'étape : objectif, critère de sortie, ⚖️ qui y tombent.
2. Écrire `docs/tasks/{chantier}/E{n}-{slug}/{vague}.{position}-{slug}.md`, dans le dossier de l'étape (grille de `docs/tasks/README.md` § « Comment lire une tâche »), **un contrat ou un service par fiche**, avec son en-tête
   ligne 3 au statut `cadrée`, sa mesure de fin, son hors périmètre — et ses tranches seulement s'il en faut.
3. Poser chaque ⚖️ **avec une recommandation** ; Raulnet confirme ou tranche autrement.
4. Ajouter la task à la table `## Tasks` du README et à sa vague ; `make tasks-index`.
5. L'agent reçoit la task **tranchée** : il ne rouvre aucun ⚖️. Il lit le README de l'étape avant la task, et ne touche
   ni `.claude/SUIVI.md`, ni les `INDEX.md` générés, ni les README d'étape.
6. Au merge, Fable passe le statut, régénère les index, met à jour `.claude/SUIVI.md`.

<a id="gabarit-readme-etape"></a>
## Gabarit — le README d'une étape

`docs/tasks/{chantier}/E{n}-{slug}/README.md`. Les six `##` ci-dessous, **dans cet ordre** : `make tasks-index` refuse un
README qui s'en écarte. La première ligne non vide de `## Objectif` est ce que l'index affiche.

```markdown
# {Chantier} — E{n} : {Nom}

**Chantier :** {chantier} · **Étape :** E{n} · **Source :** {lien vers la case de la roadmap, la section de la guideline}

## Objectif

> {la case de la roadmap, mot pour mot, sur une ligne}

## Critère de sortie

> {le texte de la source, mot pour mot}

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [2.1](2.1-….md) | … | V2 |

## Vagues

- **V0** questions ouvertes et décisions — 0.1 | rien de cadré
- … (les six, chacune nommée, vide ou non)

## ⚖️ à trancher au cadrage de l'étape

{les ⚖️ de la source qui tombent dans l'étape, mot pour mot, numéros d'origine — ou une ligne qui dit qu'il n'y en a pas}

## Hors périmètre

{ce que l'étape ne fait pas, nommé}
```

<a id="gabarit-validation"></a>
## Gabarit — la fiche de validation d'un chantier

`docs/tasks/{chantier}/VALIDATION.md`, **une par chantier** : c'est Raulnet qui coche, dans le navigateur
(`make checklist`, `tools/docs/checklist.py`) ou dans l'éditeur. Le Gherkin est en français.

```markdown
## {n}. {Titre du scénario} (E{k})

Référence : {la task, la règle, la section de la guideline}

- [ ] **{ce qu'on vérifie}**
  - Étant donné {l'état de départ}
  - Quand {le geste}
  - Alors {une observation}
  - Et {une autre observation}
```

- **Une observation par ligne** ; les pas commencent par `Étant donné`, `Quand`, `Alors`, `Et` ou `Mais`.
- La fiche se ferme par deux sections : `## Limites connues, qui ne sont pas des écarts` et `## Écarts constatés`, où
  chaque ligne est datée `- AAAA-MM-JJ : …` (le bouton « Ajouter un écart » de `make checklist` l'écrit).
- Les blocs de code ne sont jamais des cases : un exemple se met entre ```.
