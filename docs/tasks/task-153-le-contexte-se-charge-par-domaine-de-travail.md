# Task 153 — Le contexte auto-chargé se découpe par DOMAINE DE TRAVAIL, et deux gardes empêchent qu'il regrossisse

**Cadrée le 2026-09-24 (décision Raulnet : « *il faut redécouper ces fichiers en domaines de
travail* », puis « *cadre la task-153 avec les deux gardes* »)**. Une task de DOCUMENTATION et
d'OUTILLAGE (`tools/docs/`, `Makefile`, `.claude/agents/`), zéro ligne de `src/` hors un
`CLAUDE.md` scoped ajouté dans des répertoires qui n'en ont pas. Sur l'arbre principal, sans
worktree ni Docker. **Après le merge de la [task-152](task-152-second-allegement-du-contexte-auto-charge.md)** :
les deux touchent le bloc `@` de `CLAUDE.md`, et la 153 mesure ce que la 152 laisse.

## Le fait

Le harness charge, à chaque tour, `CLAUDE.md` racine et les douze `.agent/*.md` qu'il importe,
**quel que soit le travail en cours** : une task de grammaire charge `lua.md` et `plateau.md`, une
task de plateau charge `ai.md` et `roadmap.md`. Mesuré le 2026-09-24, avant la 152 :

| Ce qu'une session charge | Octets |
|---|---|
| racine : `CLAUDE.md` + 12 imports | 151 735 |
| sous `src/Plugin/Riftbound/` : la racine **plus** `src/Plugin/Riftbound/CLAUDE.md` | 151 735 + 28 491 = **180 226** |
| sous `src/Plugin/CyberpunkTCG/` : la racine plus son `CLAUDE.md` | 151 735 + 9 783 = 161 518 |
| limite de l'outil | 150 000 |

**Ce n'est pas d'abord une croissance** : à la fin de la task-62 le total racine était de
251 670 octets, l'ADR 0076 l'a ramené vers 157 000 en déménageant `moteur`, `plateau` et
`plan-de-deck` dans le plugin, et il n'est **jamais** passé sous la limite. Depuis la 62 il a gagné
8,8 k nets — dont 5,5 k sur `CLAUDE.md` racine en douze commits de task — et la cause est toujours
la même : le dernier commit d'une task (« *la mesure … et la documentation* ») écrit un paragraphe
d'état dans un fichier importé. Trois raisons, chacune adressée ci-dessous :

1. la règle « Où va l'historique » (`.agent/conventions.md`) est éditoriale, rien ne la tient au
   commit → **garde n°1** ;
2. `make context-size` est « une mesure, jamais un seuil », donc rien ne rougit → **garde n°1** ;
3. le brief d'`opus-moteur` dit « documente » sans dire où → **garde n°2**.

Et la raison structurelle, que ni l'une ni l'autre ne règle : **tout est importé à la racine**.
Le mécanisme d'un `CLAUDE.md` par répertoire existe déjà (celui du plugin) et c'est lui qu'on
généralise.

## Ce que fait un `CLAUDE.md` scoped — le mécanisme, pour ne pas le deviner

Le harness charge au démarrage les `CLAUDE.md` du répertoire courant jusqu'à la racine, et charge
**à la lecture** le `CLAUDE.md` d'un sous-répertoire dès qu'un fichier de ce répertoire est ouvert.
Un `@chemin` dans un `CLAUDE.md` se résout **relativement à ce fichier**. Donc :

- un `.agent/X.md` ne bouge pas de place (des dizaines à des centaines de fichiers citent chacun
  par son chemin : `moteur` 193, `database` 202, `routing` 148, `plateau` 127, `roadmap` 76, `ai` 64) ;
- ce qui change est **qui l'importe** : la racine, ou un `CLAUDE.md` de répertoire qui le fait par
  `@../../.agent/X.md`.

## ⚖️ n°1 — ce qui reste importé à la racine (Raulnet)

**Option A (recommandée) — le socle seul reste à la racine, le reste se charge où il sert :**

| Fichier | Importé par | Pourquoi là |
|---|---|---|
| `architecture.md`, `conventions.md`, `plugin.md` | racine | le socle : vrai pour tout travail, y compris cadrer une task |
| `database.md` | racine | 202 citations, et tout schéma qui monte (plugin) comme toute entité (Core) le lit |
| `routing.md` | `src/Api/`, `src/Controller/`, `templates/`, `public/`, `src/Core/Session/` | le contrat HTTP et le bloc « session » |
| `frontend.md` | `templates/`, `public/` | Bootstrap, thème, pas de chaîne d'assets |
| `ai.md` | `src/Core/AI/`, `src/Core/Optimizer/`, `src/Plugin/Riftbound/Game/Decision/` | scorer, profils, optimiseur |
| `moteur.md` | `src/Plugin/Riftbound/Game/`, `src/Core/Session/`, `src/Api/` | la doctrine commune du moteur |
| `plateau.md` | `templates/`, `public/` | la doctrine commune du front de partie |
| `plan-de-deck.md` | `src/Core/Deck/`, `src/Plugin/Riftbound/Kpi/`, `src/Plugin/Riftbound/Resources/Decks/` | le cycle du plan |
| `roadmap.md` | `docs/tasks/` | il sert à CADRER, donc quand on ouvre un dossier de task |
| `lua.md` | **nulle part** tant que ni `resources/lua/` ni `src/Core/Lua/` n'existent ; le fichier reste, `architecture.md` le cite | une couche non implémentée ne se charge pas à chaque tour |

Un répertoire qui reçoit plusieurs imports a **un** `CLAUDE.md` de trois lignes (une phrase disant
pourquoi ces fichiers se chargent ici, puis les `@`). `src/Plugin/Riftbound/CLAUDE.md` existe déjà
et **n'importe rien de plus** : ses sous-répertoires (`Game/`, `Game/Decision/`, `Kpi/`) portent
les leurs.

**Option B — socle minimal** : la racine ne garde que `architecture`, `conventions`, `plugin`
(≈ 20 k) ; `database` et `routing` se scopent aussi (`src/Core/`, `migrations/`, `src/Plugin/*/`).
Plus léger au tour, mais `database.md` est le contrat que presque tout ouvre, et il se
rechargerait par trois chemins.

**Option C — rien ne bouge de place, seules les gardes** : c'est ce que la 152 laisse, et la
prochaine série de tasks refait le même chemin.

## Garde n°1 — `make context-check` échoue au-dessus de la limite de l'outil

`tools/docs/context_size.py` gagne deux choses, et le script reste la source unique de la mesure :

- **`--cwd DIR`** (répétable, défaut : chaque répertoire du dépôt qui porte un `CLAUDE.md`, fixtures
  exclues — `tools/rules/*/fixtures/`) : additionne la **chaîne** des `CLAUDE.md` de la racine à `DIR`
  et leurs `@`-imports, chacun compté **une fois** même s'il est importé deux fois sur la chaîne. Il
  imprime un tableau par répertoire : c'est la mesure de « ce qu'une session charge quand elle
  travaille là », que le tableau du fait ci-dessus ne pouvait qu'additionner à la main ;
- **`--limit N`** : sort en code non nul si un répertoire dépasse `N`. `make context-check` l'appelle
  avec `CONTEXT_LIMIT ?= 150000`, et **le commentaire de la cible dit d'où vient le nombre** : c'est
  la limite du harness (« *over the 150.0k-char total limit* »), pas un seuil choisi ici — la même
  stance que `--fail-on-drift` sur `deck-remeasure`. `make context-size` reste la mesure sans
  verdict.

**Ce que la garde suppose, et qui n'est pas mesurable de l'intérieur** : on ne sait pas si l'outil
compte un `CLAUDE.md` de sous-répertoire dans le même total de 150 k ou dans un budget à part. La
garde prend le **pire cas** (la somme) et le dit dans son docblock ; si un jour le message de l'outil
prouve le contraire, la garde se relâche par une ligne, pas l'inverse.

**Où elle se branche** : `make rules-check` est déjà « la porte d'avant-merge » ; `context-check`
et `check-anchors` la rejoignent dans une cible `docs-check` que `rules-check` appelle, pour qu'un
seul geste tienne les trois. Un test PHP n'est pas le bon endroit : un fichier de documentation ne
doit pas faire rougir `make test`.

## Garde n°2 — le brief d'`opus-moteur` dit OÙ va la documentation

`.claude/agents/opus-moteur.md` gagne un point de discipline, entre « toute mesure se REJOUE » et
« un refus ne se supprime jamais » :

> - **la documentation d'une task va dans SON dossier** (`docs/tasks/task-NN-*.md`, sections
>   `## Mesures` et `## Journal des .agent`) et dans les `.agent/` **du plugin** consultés par ancre ;
>   un fichier `@`-importé par un `CLAUDE.md` (racine ou scoped) ne reçoit **au plus qu'une phrase au
>   présent et un lien**, jamais un récit, un chiffre daté ni un `⚠️ … LE 2026-…` ; `make docs-check`
>   avant de rendre, et un rouge dessus est un défaut de la task, pas du garde.

Et `.agent/conventions.md` § « Où va l'historique » gagne **une phrase** qui nomme la garde
(`make docs-check`), pas un paragraphe : c'est la doctrine, elle renvoie à l'outil.

## Ce qui ne bouge pas

- **Le contenu des fichiers** : c'est la 152. Cette task déplace des lignes `@`, elle ne réécrit
  aucun paragraphe.
- **Les `.agent/` du plugin Riftbound** (206 935 octets, consultés par ancre, jamais importés) et
  `src/Plugin/Riftbound/CLAUDE.md` : hors périmètre, sauf si l'option retenue l'exige.
- **`.agent/mesures.md`**, `docs/adr/README.md` : générés.
- **Aucune ancre ne casse** (`make check-anchors`), aucun fichier `.agent/` ne change de chemin.

## Mesure de fin

- `make context-size` **avant** (racine seule, l'état laissé par la 152) et `context-size --cwd`
  **après** pour chaque répertoire porteur : le tableau complet dans `## Mesures`, avec la colonne
  « ce qu'une session y chargeait avant » calculée par la même règle (racine + chaîne). Le pire
  répertoire après doit être sous la limite ; **le chiffre est publié même s'il ne l'est pas**.
- `make docs-check` vert ; `make rules-check` vert (il l'appelle).
- Un ADR pour le ⚖️ n°1 (numérotation continue après ceux de la 152, date 2026-09-24, décideur
  Raulnet), corps : la table de l'option retenue.
- **Commits** par chemins explicites, `add` + `commit` en un appel : (1) l'outil et la cible,
  (2) les `CLAUDE.md` scoped et le bloc `@` de la racine, (3) le brief et la phrase de
  `conventions.md`, (4) l'ADR, le dossier et les index régénérés. Raulnet édite en parallèle dans
  cet arbre : ne jamais stager `src/Plugin/CyberpunkTCG/Cards/*` ni
  `src/Plugin/Riftbound/Resources/Decks/*`.

## Hors périmètre — nommé

- Alléger `src/Plugin/Riftbound/CLAUDE.md` (28 491 octets) : il se charge sur toute task de plugin,
  c'est le prochain poste si le pire répertoire reste au-dessus — une task à part, par la règle de
  la 62.
- Les quatorze citations de règle de `CLAUDE.md` racine (`docs/rules-citations.md`).
- Les mémoires de session (`~/.claude/projects/…/memory/`) : hors dépôt.

## Mesures

<a id="context-size-153"></a>
### Par répertoire de travail, avant (mesuré sur `7c0b7df3`, l'état 152) et après

Mesuré par `tools/docs/context_size.py --cwd …` (la même règle des deux côtés : la chaîne des
`CLAUDE.md` de la racine au répertoire, plus leurs `@`-imports, chaque fichier compté une fois).
La colonne « avant » est prise après le commit de l'outil (`7c0b7df3`) et avant celui des
`CLAUDE.md` scoped : à cet instant aucun répertoire nouveau ne portait de `CLAUDE.md`, donc une
session y chargeait la racine seule, ou la racine plus le `CLAUDE.md` du plugin. Caractères, pas
octets (la convention de l'outil depuis la task-62, et celle de la limite du harness).

| Répertoire de travail | Avant (chaîne + imports, fichiers) | Après (fichiers) | Écart | `.agent/` chargés après |
|---|---|---|---|---|
| `.` | 113 307 (13) | 61 432 (5) | −51 875 | architecture, conventions, plugin, database |
| `src/Plugin/CyberpunkTCG` | 122 830 (14) | 70 955 (6) | −51 875 | architecture, conventions, plugin, database |
| `src/Plugin/Riftbound` | 141 133 (14) | 89 258 (6) | −51 875 | architecture, conventions, plugin, database |
| `src/Api` | 113 307 (13) | 86 062 (8) | −27 245 | architecture, conventions, plugin, database, routing, moteur |
| `src/Controller` | 113 307 (13) | 77 972 (7) | −35 335 | architecture, conventions, plugin, database, routing |
| `templates` | 113 307 (13) | 85 917 (9) | −27 390 | architecture, conventions, plugin, database, routing, frontend, plateau |
| `public` | 113 307 (13) | 85 917 (9) | −27 390 | architecture, conventions, plugin, database, routing, frontend, plateau |
| `src/Core/Session` | 113 307 (13) | 86 035 (8) | −27 272 | architecture, conventions, plugin, database, routing, moteur |
| `src/Core/AI` | 113 307 (13) | 70 348 (7) | −42 959 | architecture, conventions, plugin, database, ai |
| `src/Core/Optimizer` | 113 307 (13) | 70 348 (7) | −42 959 | architecture, conventions, plugin, database, ai |
| `src/Core/Deck` | 113 307 (13) | 63 126 (7) | −50 181 | architecture, conventions, plugin, database, plan-de-deck |
| `src/Plugin/Riftbound/Game` | 141 133 (14) | 97 373 (8) | −43 760 | architecture, conventions, plugin, database, moteur |
| **`src/Plugin/Riftbound/Game/Decision`** | 141 133 (14) | **106 333** (10) | −34 800 | architecture, conventions, plugin, database, moteur, ai |
| `src/Plugin/Riftbound/Kpi` | 141 133 (14) | 90 955 (8) | −50 178 | architecture, conventions, plugin, database, plan-de-deck |
| `src/Plugin/Riftbound/Resources/Decks` | 141 133 (14) | 90 958 (8) | −50 175 | architecture, conventions, plugin, database, plan-de-deck |
| `docs/tasks` | 113 307 (13) | 68 960 (7) | −44 347 | architecture, conventions, plugin, database, roadmap |

Pire répertoire après : `src/Plugin/Riftbound/Game/Decision`, **106 333 / 150 000** (marge 43 667).
Avant, le pire était tout répertoire sous `src/Plugin/Riftbound/` à **141 133** — sous la limite
en caractères, parce que la 152 avait déjà retiré 38 428 caractères de la racine ; les 180 226
**octets** du fait du cadrage étaient mesurés avant la 152, et en octets.

<a id="context-size-racine-153"></a>
### `make context-size`, la racine seule

| Fichier | Avant (152) | Après | Écart |
|---|---|---|---|
| `CLAUDE.md` | 22 994 | 23 520 | +526 |
| `.agent/conventions.md` | 4 495 | 4 671 | +176 |
| `.agent/architecture.md`, `plugin.md`, `database.md` | 33 241 | 33 241 | 0 |
| huit `.agent/` désormais scoped | 52 577 | — | −52 577 |
| **Total racine** | **113 307** | **61 432** | **−51 875** |

`CLAUDE.md` gagne la phrase qui dit où les huit se chargent (et perd huit lignes `@`) ;
`conventions.md` gagne la phrase qui nomme `make docs-check`.

<a id="docs-check-153"></a>
### Les gardes

- `make context-check` : vert, 16 répertoires porteurs découverts par défaut (racine, deux plugins,
  treize scoped ; `tools/rules/riftbound/fixtures/repo/` exclu), pire 106 333 / 150 000.
- `make docs-check` (context-check + check-anchors) : vert.
- `make rules-check` (appelle docs-check) : vert.
- Recensement des citations régénéré (`cite-rulebook.py --write`, sur un arbre HEAD + les fichiers de
  la task, sans les éditions parallèles de Raulnet — dérivé identique à l'arbre vivant) : citations
  retenues 39 418 → 39 421 (+3, `docs` 10 047 → 10 050 — le tableau ci-dessus cite « 152 », pris pour
  un numéro de règle Gear), candidats non classés 5 675 → 5 702 ; `CLAUDE.md` racine reste à 7
  citations, seules leurs lignes bougent (−8 : le bloc `@` raccourci).

## Journal des .agent

- **`CLAUDE.md` racine** : le bloc `@` passe de douze lignes à quatre (`architecture`, `conventions`,
  `plugin`, `database`) et gagne une phrase qui dit où se chargent les huit autres, avec le lien vers
  l'ADR 0092. Aucun autre paragraphe touché.
- **Treize `CLAUDE.md` scoped créés** (une phrase, puis les `@` relatifs) : `src/Api/` (routing,
  moteur), `src/Controller/` (routing), `templates/` et `public/` (routing, frontend, plateau),
  `src/Core/Session/` (routing, moteur), `src/Core/AI/` et `src/Core/Optimizer/` (ai),
  `src/Core/Deck/` (plan-de-deck), `src/Plugin/Riftbound/Game/` (moteur),
  `src/Plugin/Riftbound/Game/Decision/` (ai), `src/Plugin/Riftbound/Kpi/` et
  `src/Plugin/Riftbound/Resources/Decks/` (plan-de-deck), `docs/tasks/` (roadmap).
- **`.agent/lua.md`** n'est plus importé nulle part ; il reste en place, cité par `architecture.md`.
- **`.agent/conventions.md`** § « Où va l'historique » : une phrase qui nomme `make docs-check`.
- **`.claude/agents/opus-moteur.md`** : le point de discipline de la garde n°2, mot pour mot.
- **Outillage** : `tools/docs/context_size.py` gagne `--cwd` et `--limit` ; `Makefile` gagne
  `context-check` (`CONTEXT_LIMIT ?= 150000`, la limite du harness) et `docs-check`, que
  `rules-check` appelle en premier.
- **ADR** : [0092](../adr/0092-le-contexte-se-charge-par-domaine-de-travail.md), index régénéré.
- Aucun fichier `.agent/` ne change de chemin ; `src/Plugin/Riftbound/CLAUDE.md` n'est pas touché.
