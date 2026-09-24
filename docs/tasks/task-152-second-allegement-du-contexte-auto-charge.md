# Task 152 — Second allègement du contexte auto-chargé : les treize fichiers repassent sous la limite, par la règle de la 62 et jamais par troncature

**Cadrée le 2026-09-24 (demande Raulnet)**. Une task de DOCUMENTATION, zéro ligne de `src/`, sur
l'arbre principal (aucun worktree, aucune stack Docker : rien ici ne se teste par `make test`).
Elle est le **second passage** de la [task-62](task-62-alleger-le-contexte-auto-charge.md) : la règle
n'a pas changé, les fichiers ont regrossi.

## Le fait

Le harness refuse désormais de charger l'ensemble : « *13 instruction files add up to 151.7k chars,
over the 150.0k-char total limit · largest: CLAUDE.md (37.4k), .agent/database.md (26.9k),
.agent/routing.md (21.4k)* ». Mesuré le 2026-09-24 par `make context-size` :

| Fichier | Octets | Tokens (approx.) |
|---|---|---|
| `CLAUDE.md` | 37 432 | 9 358 |
| `.agent/database.md` | 26 871 | 6 718 |
| `.agent/routing.md` | 21 383 | 5 346 |
| `.agent/roadmap.md` | 14 599 | 3 650 |
| `.agent/ai.md` | 13 607 | 3 402 |
| `.agent/architecture.md` | 8 620 | 2 155 |
| `.agent/moteur.md` | 8 017 | 2 004 |
| `.agent/frontend.md` | 5 651 | 1 413 |
| `.agent/plugin.md` | 4 811 | 1 203 |
| `.agent/conventions.md` | 4 495 | 1 124 |
| `.agent/lua.md` | 2 456 | 614 |
| `.agent/plateau.md` | 2 210 | 552 |
| `.agent/plan-de-deck.md` | 1 583 | 396 |
| **Total** | **151 735** | **37 935** |

La limite de 150 000 caractères est celle de l'outil, pas un seuil choisi ici. **La cible est une
MARGE** : les tasks 147 → 151 ont chacune ajouté quelques lignes à ces fichiers, donc repasser à
149 000 rouvrirait la même panne au prochain merge. Viser **≤ 120 000 octets au total**, et
publier le chiffre atteint tel quel.

## Ce qui va où — la règle de la 62, inchangée

C'est `.agent/conventions.md` § « Où va l'historique », et **un fichier importé décrit l'INSTANT T** :

| Nature du bloc | Destination | Forme |
|---|---|---|
| une DÉCISION (`⚖️` tranché, « décision Raulnet », doctrine adoptée à une date) | `docs/adr/NNNN-titre.md`, numérotation continue à partir de **0085**, **Date = celle de la décision** | en-tête ADR composé (`docs/adr/0000-format-des-adr.md`) + texte d'origine **mot pour mot** |
| une LIVRAISON (« *ce qui a bougé* », « *depuis la task-NN* », un récit de tranche) | le dossier `docs/tasks/task-NN-*.md` de la task citée, section `## Journal des .agent` (créée si absente) | mot pour mot, jamais deux copies |
| une MESURE (« *Mesuré : …* », un avant/après, un compte, une durée) | le dossier de la task qui l'a produite, section `## Mesures`, ancre conservée | mot pour mot ; puis `make measures-index` |
| la DOCTRINE (contrat, invariant, état COURANT, tableau « écarté / pourquoi / ce qui débloque ») | **reste**, réécrite au présent en une ou deux phrases, suivie d'un lien | — |
| un bloc DOUTEUX | **reste**, et le rapport le nomme | — |

**Déplacer n'est pas résumer** : le corps déménagé est le texte d'origine. Ce qui se réécrit, c'est
la phrase de doctrine qui reste, jamais le récit qui part.

## Où le poids est, et ce que chaque fichier garde

À lire par `grep -n "^## \|^### \|^\*\*\|⚖️\|^# "` puis `sed -n` par tranches ≤ 80 lignes, jamais entier.

1. **`CLAUDE.md`, bloc `## Commands`** — le plus gros poste. Chaque commande garde **sa ligne et une
   phrase**, plus le lien vers le dossier de task qu'elle cite déjà (« *voir docs/tasks/task-NN* »).
   Tout le commentaire courant — les mesures (« *7 000 matches/s* », « *0,25 keepable* », « *17-13
   contre 16-14* »), les récits de `--mutation`, les « *⚠️ … LE PREMIER RUN RÉEL L'A MONTRÉ* », les
   explications de `--seat1/2`, du `playbook:derive`, du `mechanics:backlog` — part dans le dossier de
   la task citée (`## Journal des .agent` ou `## Mesures`). Une commande qui ne cite aucune task garde
   deux phrases au plus. Le paragraphe sur `phpstan-baseline.neon` et celui sur `@Symfony` gardent
   leur DOCTRINE (pourquoi le fichier est suivi, quelles trois règles sont exclues) en trois phrases ;
   les chiffres (`772`, `226 de 286`, `165`, `70`, `42`) vont dans la task qui les a mesurés ou, à
   défaut, dans `.php-cs-fixer.dist.php` qui « *porte déjà ce raisonnement* ».
   **Contrainte propre à ce fichier** : il ne doit pas gagner une citation de numéro de règle
   (`docs/rules-citations.md` en compte 14 aujourd'hui — le chiffre ne monte pas, il peut baisser).
2. **`.agent/database.md`** — garder les tables (`## Tables principales`, provenance, la table
   « demandé / accompli / répondu / accepté ») et une phrase de contrat par section. Les récits
   (`task-36`, `task-46`, `⚖️ task-07`, la genèse de `rolled_back_from`, « *treize remesures l'ont
   vérifié* », les deux paragraphes « *UN ZÉRO measured SUR UNE BASE FRAÎCHE* » et « *Le compte
   neutral SUIT LE VOCABULAIRE* ») partent en ADR ou en journal. Les décisions déjà en ADR
   (`0036`, `0012`, `0065`) ne se dupliquent pas : un lien.
3. **`.agent/routing.md`** — garder les deux tableaux de routes, le tableau des refus (401/403),
   le contrat en quatre phrases de `projection`, la règle `?game=`. Les longs paragraphes de
   `rollback`, `advance`, `journal`, `chains` gardent **une phrase de contrat + un lien** ; le
   raisonnement va dans l'ADR qui l'a décidé (en créer un s'il n'existe pas) ou dans
   `src/Plugin/Riftbound/.agent/routing.md` quand il est Riftbound. La ligne orpheline
   « *double-clic et l'arrivée désordonnée…* » (un paragraphe amputé) se répare ou se retire.
4. **`.agent/roadmap.md`** — les phases 1 à 4 sont des cases jamais cochées pour du code livré
   depuis des mois : les laisser telles quelles est une doctrine fausse (second amendement de la 62).
   **Ne pas les cocher à la main** — les remplacer par une phrase par phase renvoyant à ce qui existe
   (`.agent/architecture.md`, `.agent/ai.md`) ; la phase 5 garde ses cases et une phrase par
   résultat, ses deux récits (« *ET LE SECOND PASSAGE LE BAT* ») partent dans la task-44 et l'ADR de
   son ⚖️. La section « Mis de côté » garde sa table de renvoi ; les quatre blocs (Set, 94 citations,
   sept citations Recall, règlement de tournoi) vont chacun dans la task nommée (45, 47), une ligne
   de renvoi chacun.
5. **`.agent/ai.md`** — les paragraphes `**ÉTAT — …**` sont des livraisons (task-31, task-36) :
   une phrase d'état + lien, le reste en journal. Les trois écarts de l'optimiseur et le
   `--mutation` sont déjà des décisions de la task-36 : ADR.
6. **`.agent/architecture.md`** — le fichier porte **deux fois** son titre et son principe
   (lignes 1-15 et 20-30) : une seule copie. L'arbre `## Structure project` reste (c'est la cible),
   mais sans `FleshAndBlood/` s'il n'est nommé nulle part ailleurs — à vérifier par `grep -rn
   FleshAndBlood src/ .agent/` et laisser si la roadmap le nomme.
7. **`moteur.md`, `frontend.md`, `plugin.md`, `conventions.md`, `lua.md`, `plateau.md`,
   `plan-de-deck.md`** — déjà de la doctrine ; ne toucher que ce qui est manifestement un récit
   daté. `conventions.md` § « Où va l'historique » ne bouge pas d'un mot.

## Ce qui ne bouge pas

- **Aucun fichier sous `src/`**, y compris `src/Plugin/Riftbound/CLAUDE.md` et les `.agent/` du
  plugin — sauf pour y **ajouter** un paragraphe déménagé depuis `routing.md` ou `database.md`
  quand il est Riftbound (ajout en fin de section, mot pour mot, ancre conservée).
- **Aucun ADR existant** n'est réécrit ; `docs/adr/README.md` et `.agent/mesures.md` sont
  **générés** (`make adr-index`, `make measures-index`), jamais édités à la main.
- **Aucune ancre ne casse** : `make check-anchors` vert avant de rendre. Une ancre déménagée
  emmène ses références (`grep -rn '#ancre'` sur tout le dépôt, `docs/` et `src/` compris).
- La table « Ce que ce journal EST » et le dossier de la task-62 ne sont pas modifiés : cette task
  a son propre dossier.

## Mesure de fin

`make context-size` avant et après, tableau complet dans `## Mesures` ci-dessous, plus :
`make check-anchors`, `make adr-index`, `make measures-index`, `git diff --stat` (les fichiers
importés perdent, `docs/adr/` et `docs/tasks/` gagnent — un octet retiré d'un fichier importé sans
destination est une perte, et le rapport le nomme), et `wc -c docs/rules-citations.md`-équivalent :
le compte de citations de `CLAUDE.md` racine n'a pas monté.

**Commits** : `git add` par chemins explicites, `add` + `commit` dans un seul appel, un commit par
fichier importé allégé (sept au plus), message « Task-152 — {fichier} : {octets avant} → {après},
N ADR (0085-00NN), M journaux ». Raulnet édite en parallèle dans cet arbre : ne jamais stager un
fichier que la task n'a pas ouvert (`src/Plugin/CyberpunkTCG/Cards/*`,
`src/Plugin/Riftbound/Resources/Decks/*` sont à lui).

## Hors périmètre — nommé

- Les 14 citations de règle de `CLAUDE.md` racine : l'éditorial de `docs/rules-citations.md`, pas
  cette task. Ne pas les corriger en passant.
- Les `.agent/` du plugin Riftbound (non importés, consultés par ancre) : un autre poste, mesuré
  par une autre task si un jour il pèse.
- Le contenu de `.claude/agents/opus-moteur.md` et les hooks.

## Mesures

_(à remplir par la task)_

## Journal des .agent

_(à remplir par la task)_
