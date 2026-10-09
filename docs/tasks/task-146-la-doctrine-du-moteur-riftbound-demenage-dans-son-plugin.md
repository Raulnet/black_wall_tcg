# Task 146 — la doctrine du moteur Riftbound DÉMÉNAGE dans son plugin : `.agent/moteur.md` (54 000 tokens, 1 227 règles) devient générique, le Riftbound se consulte par ancre — cinq fichiers, zéro `src/` de code, zéro schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS par Raulnet le 2026-09-22 (« Ok, je confirme », options A)** —
> [ADR 0076](../adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md). La task
> s'INSÈRE dans le plan 23 au merge de la 143, **avant la 140** : la 143 tient une section de
> `.agent/moteur.md` non commitée, et toute task moteur suivante écrirait dans un fichier que
> celle-ci déplace.

**Cadrée le 2026-09-22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un seul
agent). **Documentation seule** : aucune ligne de code PHP/JS ne change, seuls des DOCBLOCKS
(les renvois `.agent/moteur.md#…` de `src/` et `tests/`) sont réécrits par script. Aucun schéma,
aucun ADR de plus que le 0076. **Aucune stack Docker n'est nécessaire** — les gardes de cette task
sont Python sur l'hôte (`make check-anchors`, `make rules-index`, `make context-size`,
`make adr-index`) — sauf pour rejouer `make test` en fin de task, qui vérifie qu'aucun test ne
lisait un chemin déplacé (grep montre 10 tests d'`Api/` citant `.agent/` en docblock seulement).

## Le fait — MESURÉ sur `main` `f41292dd` (2026-09-22, `make context-size`)

| Fichier importé | octets | tokens | citations de règles |
|---|---|---|---|
| `.agent/moteur.md` | 216 257 | 54 064 | 1 227 |
| `.agent/plateau.md` | 61 282 | 15 320 | 152 |
| `.agent/routing.md` | 59 203 | 14 801 | 223 |
| `.agent/database.md` | 53 157 | 13 289 | 134 |
| `.agent/plan-de-deck.md` | 16 012 | 4 003 | 6 |
| les huit autres + `CLAUDE.md` | 91 058 | 22 766 | 28 |
| **TOTAL importé** | **496 969** | **124 243** | **1 770** |

`docs/rules-citations.md` (généré par `make rules-index`) compte **1 440** citations sous la racine
`.agent` et **14** dans `CLAUDE.md` — ce dernier chiffre est déjà nommé comme une entorse à la règle
« ce fichier ne cite aucun numéro » du `CLAUDE.md` racine. `moteur.md` porte **85 ancres**
`<a id>`, citées par **102 fichiers** (dossiers de task, ADR, docblocks PHP de `src/` et `tests/`,
`.agent/*.md`). L'ADR 0001 (2026-09-01) l'avait ramené de 470 Ko à 216 Ko en sortant les
mesures ; il a repris **60 Ko** depuis, une section par task, et la 143 en ajoute une.

## La règle — celle que le dépôt écrit déjà

- `CLAUDE.md` racine, § « A game's rulebook is loaded only inside that game » : *« Each plugin owns
  its own rules document, its own index, and its own `CLAUDE.md` explaining how to search them —
  and a directory-scoped `CLAUDE.md` is loaded only when working inside that directory. »* et
  *« This file must not cite a rule number. The moment the root explains what some numbered rule
  does, a second game inherits a claim that is false for it. »*
- `.agent/conventions.md` § « Où va l'historique » : un fichier importé ne porte que la doctrine
  courante et des liens.
- [ADR 0001](../adr/0001-le-decoupage-de-moteur-md.md) : un déménagement se fait **mot pour mot**,
  aucune ancre ne bouge, les renvois sont redirigés.
- [ADR 0064](../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md) : l'outillage d'un
  plugin vit sous son nom ; ce qui se partage est le CONTRAT `make … GAME=…`.

## Ce qui s'écrit

1. **`src/Plugin/Riftbound/.agent/`** — un répertoire neuf, **non `@`-importé** : `moteur/`, UN
   FICHIER PAR MÉCANIQUE (précision Raulnet du 2026-09-22 : « *comme pour le document de règles,
   un `MOTEUR_INDEX.md` puis plusieurs fichiers pour différentes mécaniques* »), découpé sur les
   `###` et les ancres du fichier d'origine — le cycle de vie, le contrat d'état, les coûts (Total
   Cost, poches, universel, coûts additionnels), le ciblage, les conditions de plateau, les
   déclenchements, la charge utile d'un fait, la Chain, le play en résolution, les permissions, la
   structure du tour et le Cleanup, le masquage — quinze à vingt fichiers de 5 à 20 Ko, le grain
   de `document/sections/` ; puis `plateau.md`, `plan-de-deck.md` (entiers), `routing.md` et
   `database.md` (les blocs Riftbound seuls). Le corps est **recopié tel quel** : `git mv` pour les
   trois entiers, `tools/docs/move_blocks.py` (task-62) pour les blocs des deux mixtes. Seul
   l'en-tête de chaque fichier est composé (« ce fichier se consulte par ancre — voir
   `MOTEUR_INDEX.md` »). **Interdit** : résumer, reformuler, « améliorer », fusionner deux
   paragraphes, corriger un numéro de règle en passant — une entrée de ce fichier est une preuve.
2. **`tools/docs/anchor_index.py`** et la cible `make moteur-index GAME=riftbound` — le contrat de
   `make rules-index` : un fichier, une ligne par ancre `<a id>` et par titre `###` de CHAQUE
   fichier de `moteur/`, avec le fichier qui la porte, le premier membre de phrase en gras qui la
   suit (ce que chaque section annonce) et les numéros de règle cités dans son bloc. Écrit
   `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, généré, jamais tenu à la main — c'est le
   `RULES_INDEX.md` du moteur, le point d'entrée que le `CLAUDE.md` du plugin nomme ; `make moteur-check` régénère et compare (le `--check` de l'index du règlement).
   L'outil est générique (il lit n'importe quel Markdown) donc il vit sous `tools/docs/`, et la
   recette qui nomme le fichier Riftbound vit sous `tools/rules/riftbound/rules.mk` (ADR 0064).
3. **`src/Plugin/Riftbound/CLAUDE.md`** gagne une section « État du moteur » à côté de « Chercher
   une règle » : où sont les cinq fichiers, la règle **par ancre, jamais entier** (`grep -n
   '<a id=' …`, puis `sed -n`), l'index, et l'interdiction d'un `@`-import.
4. **`.agent/moteur.md` réécrit GÉNÉRIQUE**, ~100 lignes, **zéro numéro de règle** (garde :
   `grep -cE '\b[0-9]{3}(\.[0-9a-z]+)+' .agent/moteur.md` rend 0) : un pas = une chose qui se
   produit sans qu'on demande à personne, un snapshot par pas ; l'offre puis la validation, jamais
   une légalité dérivée ailleurs ; un refus nomme sa règle et son code fermé ([ADR 0009](../adr/0009-un-code-de-refus-en-vocabulaire-ferme.md)) ;
   absence ≠ vide ; jamais deux listes ; une question à réponse unique ne se pose pas ; mécanique
   et décision découplées ([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) ;
   écarter jamais en silence ; le masquage s'arrête à la projection. Chaque principe porte un lien
   vers l'ancre du plugin qui l'instancie. `.agent/plateau.md` et `.agent/plan-de-deck.md` de même,
   plus courts encore (le JS rend et envoie, [ADR 0014](../adr/0014-le-js-du-plateau-est-supprime-et-repris.md) ;
   le cycle du plan, [ADR 0037](../adr/0037-le-cycle-du-plan.md)).
5. **`.agent/routing.md` et `.agent/database.md` scindés** : le Core garde le contrat — `state` est
   un JSON opaque versionné par le plugin ; `awaiting.kind` est un vocabulaire fermé que le plugin
   possède et que le client imprime ; `session_decisions` stocke des identifiants qu'il ne lit
   pas — et un lien vers le fichier Riftbound pour chaque table déplacée (`awaiting.detail`,
   `projection`, `/api/decks/{id}/chains`, la table des versions de schéma 1.12 → 1.53, les valeurs
   de `decided_by`).
6. **Les renvois** : `tools/docs/redirect_anchors.py` avec une carte ancre → nouveau chemin
   (`src/Plugin/Riftbound/.agent/moteur.md`, etc.), sur `.md`, `.php`, `.js`, `.twig` ;
   `make check-anchors` VERT. Les trois lignes du `CLAUDE.md` racine et la table de
   `.agent/roadmap.md` § « Mis de côté » qui nomment `.agent/moteur.md` sont réécrites vers le
   nouveau chemin.
7. **La mesure** : `make context-size` avant/après, `make rules-index` (régénère
   `docs/rules-citations.md`, dont la racine `.agent`), `make check-anchors`, `make adr-index`,
   `make rules-check`, `make test`. Le dossier publie le tableau avant/après et le compte de
   citations restant sous `.agent/` — **la cible est zéro** sur les fichiers importés, et un reste
   se liste fichier par fichier plutôt que d'être corrigé en passant.

## ⚖️ — tous CONFIRMÉS en A par Raulnet le 2026-09-22

- **n°1, le grain** : **REVU le même jour par Raulnet** — la découpe par mécanique est dans la
  task, pas facultative (« *si c'est plus performant* » : oui, par la mesure du règlement — une
  section se `Read` pour ~760 tokens, le document entier pour ~87 000, et un fichier de 216 Ko
  sous le plugin resterait un piège pour qui le lit entier au lieu de `grep`). Le coût est nul :
  `redirect_anchors.py` prend déjà une carte ancre → chemin, donc chaque ancre pointe son
  fichier de mécanique dès la T1.
- **n°2, le périmètre** : A — les cinq fichiers, `moteur.md` en T1 pour que la task puisse
  s'ARRÊTER là. B — `moteur.md` seul.
- **n°3, les deux mixtes** : A — scindés, le Core garde le contrat et un lien. B — laissés.

## Ce qui existe, `fichier:ligne`

- `tools/docs/move_blocks.py` (déplacement par plages de lignes, retrait du seul préfixe
  d'indentation, ancres intactes — task-62), `tools/docs/redirect_anchors.py` (SPEC
  `{"source": "moteur.md", "moves": {"ancre": "chemin"}}`), `tools/docs/check_anchors.py`
  (`make check-anchors`, exclut `var`, `vendor`, `node_modules`, `.claude/worktrees`),
  `tools/docs/context_size.py` (`make context-size`) ;
- `tools/rules/riftbound/rules.mk` (la recette par plugin, chargée par `make rules-index GAME=`),
  `tools/rules/test_boundary.py` (aucun outil d'un plugin n'en importe un autre) ;
- `src/Plugin/Riftbound/CLAUDE.md:45-98` (« Chercher une règle » — le gabarit de la section à
  écrire), `document/RULES_INDEX.md` (le gabarit d'un index généré, avec sa commande en en-tête) ;
- `CLAUDE.md:134` (`@.agent/moteur.md`), `:264`, `:516` ; `.agent/roadmap.md:183-187` (la table) ;
- `docs/rules-citations.md` § « Par racine » (`.agent` 1 440, `CLAUDE.md` 14).

## Tranches

- **T1 — `moteur.md` → `moteur/`** : la découpe par mécanique avec `move_blocks.py` (une SPEC
  commitée dans le dossier, une plage de lignes par fichier, pour que le découpage soit rejouable
  et vérifiable : la concaténation des fichiers dans l'ordre de la SPEC rend l'original moins les
  en-têtes), la table ancre → fichier, `MOTEUR_INDEX.md` et sa recette, la section du `CLAUDE.md`
  du plugin, la réécriture générique de `.agent/moteur.md`, la redirection des 102 renvois,
  `check-anchors` VERT, `context-size` publié. **Commit à part** ; la task peut s'arrêter ici
  avec un dossier qui le dit.
- **T2 — `plateau.md` et `plan-de-deck.md`** : même geste, deux stubs génériques.
- **T3 — `routing.md` et `database.md`** : `move_blocks.py` sur les blocs Riftbound (une SPEC par
  fichier, commitée dans le dossier de task pour que le découpage soit rejouable), le Core garde
  le contrat et le lien.
- **T4 — la mesure** : le tableau avant/après, `rules-citations.md` régénéré, la liste des
  citations restantes sous `.agent/` (fichier, ligne), `make test` VERT, `## Journal des .agent`,
  le reporting.

## Sortie attendue

124 243 → **~30 000 tokens** importés ; racine `.agent` du recensement 1 440 → **0** sur les
fichiers importés (un reste est listé, pas corrigé) ; `check-anchors` VERT ; les 85 ancres
intactes ; `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` généré. Publié dans `## Mesures` : le
tableau, le compte de renvois redirigés par extension, et ce que la réécriture générique a laissé
dehors (un principe qu'on ne savait pas dire sans citer une règle est un principe Riftbound, et il
reste dans le plugin).

## Lancement — la recette, pour une session qui reprend après le merge de la 143

1. **Préalable** : la 143 est mergée sur `main` (sa section `#le-cout-additionnel-dune-carte` de
   `.agent/moteur.md` est donc commitée et fait partie de ce qui déménage), son worktree et sa
   stack `t143agent` retirés. `git status` sur `main` propre hormis les fichiers de Raulnet
   (`yi_proving_grounds.txt`, Cyberpunk `Cards/`), qu'on ne commite pas.
2. **Worktree** : `git worktree add .claude/worktrees/agent-task-146 -b worktree-agent-task-146 main`.
   **Pas de `.agentenv`, pas de `compose.agent.yaml`, pas de `docker compose up`** : tout tourne
   en Python sur l'hôte. Le seul geste qui demande le conteneur est `make test` en T4 ; s'il faut
   le rejouer, Fable le fait sur `main` après le merge plutôt que de monter une stack pour un
   déménagement de Markdown.
3. **Agent** : `opus-moteur`, effort medium, un seul agent, avec pour consigne CE dossier — les
   ⚖️ sont tranchés, la découpe par mécanique est obligatoire, le corps déménage mot pour mot,
   la seule partie éditoriale est la réécriture générique des trois fichiers `.agent/` et des
   contrats gardés dans `routing.md` / `database.md`. Commit par tranche, chemins explicites.
4. **Au rapport** : `make check-anchors`, `make context-size`, `make rules-check`,
   `make adr-index`, `make moteur-check GAME=riftbound` sur le worktree ; merge `--no-ff` sur
   `main` ; `make test` sur `main` (la batterie complète, `db-e2e` compris, puisque des docblocks
   de `src/` et `tests/` ont bougé) ; reporting ; retrait du worktree et de la branche. Puis la
   **140** part, sur une base où `.agent/moteur.md` est générique — son `## Journal des .agent`
   écrit donc dans `src/Plugin/Riftbound/.agent/moteur/…`, et c'est la première task à le faire.

## Livrée

Livrée le 2026-09-23 en quatre commits, un par tranche, sur `worktree-agent-task-146` (partie de
`main` `be3807e7`). **Aucune ligne de code PHP/JS n'a changé** hors des docblocks réécrits par
`redirect_anchors.py` ; aucun schéma, aucun ADR de plus que le 0076. `make test` n'est **pas**
rejoué dans le worktree (recette « Lancement », point 2) : il se rejoue sur `main` au merge.

- **T1** — `.agent/moteur.md` → `src/Plugin/Riftbound/.agent/moteur/`, **vingt** fichiers par
  mécanique (6,8 à 15,3 Ko), par `move_blocks.py` et la SPEC `spec-moteur.json` ;
  `tools/docs/anchor_index.py` et `MOTEUR_INDEX.md` (`make moteur-index` / `make moteur-check
  GAME=riftbound`) ; la section « État du moteur » du `CLAUDE.md` du plugin ; `.agent/moteur.md`
  réécrit générique ; 189 renvois redirigés dans 105 fichiers.
- **T2** — `plateau.md` et `plan-de-deck.md` déménagent **entiers** (`git mv`, en-tête composé),
  94 renvois vers `plateau.md` redirigés, aucun vers `plan-de-deck.md` ; deux stubs génériques.
- **T3** — `routing.md` et `database.md` scindés par `spec-routing.json` et `spec-database.json` :
  `projection`, `awaiting.detail` et `/api/decks/{id}/chains` d'un côté ; `deck_plan`, les valeurs
  de `decided_by` et la table des versions de schéma 1.12 → 1.53 de l'autre. Le Core garde le
  contrat et un lien par bloc.
- **T4** — la mesure, ce dossier, et deux correctifs d'outillage qu'elle a trouvés (ci-dessous).

**Rejouer le découpage** : `git show be3807e7:.agent/moteur.md > var/task146-orig/moteur.md`, puis
`python3 tools/docs/move_blocks.py <dossier>/spec-moteur.json --orig var/task146-orig --verify`
(idem pour `spec-routing.json` et `spec-database.json`, contre `.agent/{routing,database}.md` au
commit `3e26ea6a`). La concaténation des corps dans l'ordre du SPEC rend l'original **à l'octet
près, moins les en-têtes et hors les liens relatifs recalculés** — les `*-concat.diff` de ce
dossier ne portent que ces lignes-là.

## Mesures

<a id="mesures"></a>

<a id="context-size-146"></a>
### Ce que `CLAUDE.md` importe — `make context-size`, avant (`be3807e7`) et après

| Fichier | caractères avant | tokens avant | caractères après | tokens après | écart |
|---|---|---|---|---|---|
| `CLAUDE.md` | 37150 | 9288 | 37266 | 9316 | +28 |
| `.agent/architecture.md` | 8620 | 2155 | 8620 | 2155 | +0 |
| `.agent/conventions.md` | 4495 | 1124 | 4495 | 1124 | +0 |
| `.agent/plugin.md` | 4811 | 1203 | 4811 | 1203 | +0 |
| `.agent/routing.md` | 59203 | 14801 | 21383 | 5346 | -9455 |
| `.agent/frontend.md` | 5651 | 1413 | 5651 | 1413 | +0 |
| `.agent/database.md` | 54189 | 13547 | 26871 | 6718 | -6829 |
| `.agent/ai.md` | 13607 | 3402 | 13607 | 3402 | +0 |
| `.agent/lua.md` | 2456 | 614 | 2456 | 614 | +0 |
| `.agent/roadmap.md` | 14268 | 3567 | 14599 | 3650 | +83 |
| `.agent/moteur.md` | 221876 | 55469 | 8017 | 2004 | -53465 |
| `.agent/plan-de-deck.md` | 16012 | 4003 | 1583 | 396 | -3607 |
| `.agent/plateau.md` | 62553 | 15638 | 2210 | 552 | -15086 |
| **TOTAL** | **504891** | **126224** | **151569** | **37893** | **-88331** |

Relevés bruts : `context-size-before.json`, `context-size-after.json`. **L'avant n'est pas celui du
cadrage** (124 243 sur `f41292dd`) : la 143 a ajouté ~2 000 tokens entre-temps, dont sa section de
`moteur.md`. **L'après (37 893) dépasse la cible annoncée (~30 000)**, et l'écart est nommé : les
contrats gardés dans `routing.md` et `database.md` pèsent encore ~12 000 tokens à eux deux — la
part Core de ces fichiers (auth, session, rollback, `ai_profiles`, `optimizer_runs`,
`session_decisions`) n'était pas dans le périmètre du déménagement.

<a id="citations-146"></a>
### Le recensement — `docs/rules-citations.md`, racine `.agent`

| Racine | avant (`be3807e7`, régénéré) | après |
|---|---|---|
| `.agent` | 1 469 | **78** |
| `src/Plugin/Riftbound` | 17 344 | 18 737 |
| `CLAUDE.md` | 14 | 14 |
| **total** | 37 043 | 37 045 |

Le recensement suivi à `be3807e7` était déjà celui de ce total ; il est régénéré ici sur une copie
de l'arbre à ce commit (`git archive be3807e7`). **+2 au total** : l'exemple `grep -n '356.4'` de la
section « État du moteur » du `CLAUDE.md` du plugin en est un. **Ce dossier en ajoute 26 à la racine `docs`** — les numéros de la liste des restes ci-dessous —, d'où le 37 071 que le recensement suivi affiche après ce commit ; une liste de citations est elle-même un ensemble de citations. **`MOTEUR_INDEX.md` est exclu du
recensement** comme `RULES_INDEX.md` (`cite-rulebook.py`, `SOURCES`) : ses « numéros cités » sont la
projection de ceux des fichiers de `moteur/`, et les compter deux fois ferait bouger le compte à
chaque régénération d'un dérivé. Les en-têtes composés écrivent leurs plages de lignes « 418 à 551 »
et non « 418–551 », qu'une PLAGE du recensement lisait comme deux citations.

**78 restent sous `.agent`, et la cible zéro ne vaut que pour les fichiers importés** : 47 sont dans
`.agent/mesures.md`, qui n'est pas importé (un index généré). **31 restent dans des fichiers
importés — listés, pas corrigés** :

| Fichier | ligne : numéro |
|---|---|
| `.agent/ai.md` (11) | 64 : 142.4.b, 355.9.b, 190.3.a.1 — 65 : 414.1, 464.2.c, 163.1, 106, 137 — 66 : 338.1.b — 105 : 464.2.c — 106 : 190.3.a.1 |
| `.agent/routing.md` (8) | 24 : 103.2.b — 44 : 103.1.b — 85 : 108.7, 128 — 127 : 103.2.b — 129 : 103.2.b — 206 : 422 — 285 : 118 |
| `.agent/database.md` (6) | 64 : 103.2.b, 103.2.a.3, 103.2.b.1 — 292 : 117 — 310 : 422.1.a, 357.2 |
| `.agent/roadmap.md` (6) | 203 : 473, 480 — 219 : 449, 453 — 222 : 454, 458 |

`ai.md` et `roadmap.md` n'étaient pas dans le périmètre ; les restes de `routing.md` et
`database.md` sont dans des paragraphes Core gardés (le navigateur de règlement, le bloc « session »,
le retour arrière, `detail.scores`).

<a id="renvois-146"></a>
### Les renvois redirigés, par extension

| Source | `.md` | `.php` | `.js` | `.twig` | total |
|---|---|---|---|---|---|
| `moteur.md` (87 ancres, 105 fichiers) | 122 | 64 | 3 | 0 | 189 |
| `plateau.md` (22 ancres) | 57 | 14 | 21 | 2 | 94 |
| `plan-de-deck.md` | 0 | 0 | 0 | 0 | 0 |
| **total** | **179** | **78** | **24** | **2** | **283** |

`make check-anchors` : **1 396 références, 0 cassée** avant ; **1 501, 0 cassée** après (les liens
des fichiers déplacés comptent désormais, un lien relatif sortant du dépôt étant ignoré par le garde
au lieu d'être signalé). **Les 87 ancres n'ont pas bougé d'un caractère** — le cadrage en comptait
85, la 143 en a posé deux.

<a id="ce-qui-reste-au-plugin-146"></a>
### Ce que la réécriture générique a laissé au plugin

Un principe qu'on ne sait pas dire sans citer une règle est un principe Riftbound ; ceux-ci sont
restés dans `src/Plugin/Riftbound/.agent/`, et le stub générique n'en porte qu'un lien :

- le **Smart Pass** et les **trois passes** distinctes d'une fenêtre (`#le-smart-pass`) ;
- les **runes tapées avant ou après la pose**, jamais à la place du joueur, et l'ordre de dépense —
  poches fléchées d'abord, universel en dernier (`#les-poches-flechees`, `#luniversel-du-pool`) ;
- les **neuf arrêts** d'une résolution et l'énumérateur que chacun désigne
  (`#la-pile-de-continuations`, `#deux-couts-qui-demandent`) ;
- le **sujet** d'un déclenchement, ses clauses et son plafond d'ordre (`#le-sujet-est-un-objet`,
  `#une-condition-n-clauses`, `#le-plafond-dordre`) ;
- le vocabulaire fermé de la **charge utile** d'un fait, clef par clef (`#la-charge-utile-dun-fait`) ;
- le **Cleanup** et ce qu'il constate, la **structure du tour**, l'**état d'entrée** ;
- côté plateau, la **convention des touches**, l'ordre physique des Battlefields, la garnison et la
  HiddingZone ; côté plan, les **cinq motifs** qui écartent une chaîne.

<a id="ecarts-146"></a>
### Écarts au cadrage, nommés

- **Correctif d'outillage — `redirect_anchors.py` balayait `tools/` seul** : son `ROOT` remontait
  d'un répertoire de trop peu depuis son déménagement sous `tools/docs/`. Corrigé, avec deux ajouts :
  les worktrees d'agent sont exclus, et un renvoi RELATIF reste relatif au fichier citant (un lien
  Markdown écrit depuis `docs/tasks/` garde son préfixe `../../` devant le nouveau chemin).
- **`move_blocks.py` gagne un genre `file`** : l'original n'écrivait qu'un ADR ou un ajout de
  dossier, et dédentait puis rognait les blocs — ce qui interdit une concaténation à l'octet. Le
  genre `file` recopie la plage telle quelle et recalcule les liens relatifs, seule transformation.
- **Le corps n'est pas identique à l'octet** : 113 lignes de `moteur/`, 4 de `plateau.md`, 4 de
  `plan-de-deck.md`, 1 de `routing.md` et 44 de `database.md` portent un lien relatif recalculé —
  sans quoi le lien pointait hors du dépôt, ce que `check-anchors` ignore en silence.
- **50 lignes de docblock dépassent 120 caractères** après redirection (les chemins
  `src/Plugin/Riftbound/.agent/moteur/NN-*.md` sont longs). Aucun outil ne l'impose, 1 561 lignes le
  dépassaient déjà ; elles ne sont pas refondues.
- **Les mentions SANS ancre ne sont pas réécrites** : 67 lignes de `src/`, `tests/`, `public/js/`,
  `templates/` et `config/` nomment `.agent/moteur.md` (38), `.agent/plateau.md` (16) ou
  `.agent/plan-de-deck.md` (13) sans ancre, le plus souvent au passé (« `.agent/moteur.md` said since
  task-04 … »). Elles désignent désormais le stub générique, qui renvoie au plugin.
- **Les renvois nus `#ancre` en backticks** à l'intérieur des fichiers déplacés restent mot pour
  mot ; certains désignent désormais une ancre d'un AUTRE fichier de mécanique. Ce ne sont pas des
  liens et aucun garde ne les lit ; `MOTEUR_INDEX.md` dit où chacun vit.
- **`make moteur-check` n'entre dans aucun agrégat** : `rules-check` porte les gardes du
  règlement, pas de la doctrine. À lancer avant un merge qui touche `.agent/moteur/`.
- **`plateau.md` déménage entier (65 Ko)** : le cadrage ne demandait la découpe que pour
  `moteur.md`.
- **`CLAUDE.md:134`** (`@.agent/moteur.md`) reste importé et désigne le générique ; `:264` et `:516`
  pointent le plugin ; `:291` (`.agent/plan-de-deck.md`, « Le cycle du plan ») reste juste, la
  section existant dans le stub.

## Journal des .agent

- `.agent/moteur.md`, `.agent/plateau.md`, `.agent/plan-de-deck.md` : réécrits génériques, zéro
  numéro de règle (`grep -cE '\b[0-9]{3}(\.[0-9a-z]+)+'` rend 0 sur les trois), un lien vers
  l'instance Riftbound de chaque principe.
- `.agent/routing.md`, `.agent/database.md` : les blocs Riftbound partis, le contrat du Core gardé
  avec un lien par bloc.
- `.agent/roadmap.md` § « Mis de côté » : la table pointe les trois fichiers du plugin.
- `src/Plugin/Riftbound/.agent/` : `moteur/` (vingt fichiers), `MOTEUR_INDEX.md` (généré),
  `plateau.md`, `plan-de-deck.md`, `routing.md`, `database.md`.
- `src/Plugin/Riftbound/CLAUDE.md` : section « État du moteur — par ancre, jamais entier ».
