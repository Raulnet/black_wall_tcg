# Task 152 — Second allègement du contexte auto-chargé : les treize fichiers repassent sous la limite, par la règle de la 62 et jamais par troncature

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

<a id="context-size-152"></a>
### `make context-size`, avant (`d008d422`) et après

La colonne « octets » de l'outil compte des **caractères** (`len(texte)`), pas des octets : l'arbre de
`architecture.md` porte des caractères de boîte multi-octets (8 221 caractères, 10 334 octets). Le
tableau publie la colonne de l'outil telle quelle.

| Fichier | Avant | Après | Écart |
|---|---|---|---|
| `CLAUDE.md` | 37 432 | 22 994 | −14 438 |
| `.agent/database.md` | 26 871 | 20 209 | −6 662 |
| `.agent/routing.md` | 21 383 | 16 432 | −4 951 |
| `.agent/roadmap.md` | 14 599 | 7 409 | −7 190 |
| `.agent/ai.md` | 13 607 | 8 819 | −4 788 |
| `.agent/architecture.md` | 8 620 | 8 221 | −399 |
| `.agent/moteur.md` | 8 017 | 8 017 | 0 |
| `.agent/frontend.md` | 5 651 | 5 651 | 0 |
| `.agent/plugin.md` | 4 811 | 4 811 | 0 |
| `.agent/conventions.md` | 4 495 | 4 495 | 0 |
| `.agent/lua.md` | 2 456 | 2 456 | 0 |
| `.agent/plateau.md` | 2 210 | 2 210 | 0 |
| `.agent/plan-de-deck.md` | 1 583 | 1 583 | 0 |
| **Total** | **151 735** | **113 307** | **−38 428** |

Tokens (approx., `len/4`) : 37 935 → 28 326. Cible du cadrage (≤ 120 000) atteinte avec une marge de
6 693 ; les sept petits fichiers n'ont pas été touchés, n'y ayant trouvé aucun récit daté manifeste.

<a id="mot-pour-mot-152"></a>
### Mot pour mot, vérifié

Sur `git diff -U0 d008d422..HEAD`, **670 lignes** retirées des treize fichiers importés ; **657**
se retrouvent à l'identique (au préfixe d'indentation près) dans une ligne ajoutée d'un ADR ou d'un
dossier de task. Les 13 autres sont nommées : les 8 lignes du doublon de `architecture.md` (la copie
conservée est dans le fichier), les 4 lignes du paragraphe amputé de `routing.md` (réparé et
reflué au présent), et la ligne `**14 today**` du `CLAUDE.md` racine (devenue `**7 today**`).

<a id="recensement-152"></a>
### Recensement des citations (`cite-rulebook.py`, dérivé, `docs/rules-citations.md` NON régénéré)

`make rules-check` était **déjà rouge** sur `d008d422` (le cadrage de cette task ajoutait 2
citations ; 39 198 suivies contre 39 200 dérivées). Dérivé avant → après :

| Racine / total | `d008d422` | Après |
|---|---|---|
| `CLAUDE.md` | 14 | 7 |
| `.agent` | 78 | 64 |
| `docs` | 9 808 | 9 844 |
| Citations retenues | 39 200 | 39 215 |
| Fichiers citants | 1 056 | 1 060 |

Le total monte de 15 : les en-têtes composés des ADR et les phrases de contrat réécrites citent des
codes que la grammaire compte (`422`, `404`, `409`), et un dossier de task commité en parallèle par
Raulnet (task-153) entre dans l'intervalle. Le recensement suivi reste à régénérer par
`make rules-index GAME=riftbound` — hors de cette task, sur consigne.

## Journal des .agent

**ADR créés** (numérotés à la suite, datés de la décision d'origine) :

| ADR | Date | Titre | Source |
|---|---|---|---|
| [0085](../adr/0085-la-revision-du-reglement-est-sur-game.md) | 2026-08-26 | La révision du règlement servie est sur `game`, pas sur `game_rules` | `database.md` |
| [0086](../adr/0086-cyberpunk-tcg-n-est-plus-importe.md) | 2026-09-04 | Cyberpunk TCG n'est plus importé en base | `database.md` |
| [0087](../adr/0087-un-behaviour-designe-un-profil-complet.md) | 2026-08-15 | Un `behaviour` désigne un PROFIL COMPLET | `database.md` |
| [0088](../adr/0088-rolled-back-from-est-une-provenance-d-etat.md) | 2026-08-15 | `rolled_back_from` : la provenance d'un état | `database.md` |
| [0089](../adr/0089-advance-fait-un-seul-pas.md) | 2026-08-11 | `/advance` fait UN seul pas | `routing.md` |
| [0090](../adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md) | 2026-08-30 | Le défaut du plugin ne nomme pas un profil `measured` | `roadmap.md` |
| [0091](../adr/0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md) | 2026-08-26 | L'optimiseur est synchrone, joue contre le défaut, trie au taux seul | `ai.md` |

**Dossiers qui ont reçu un journal** (section `## Journal des .agent`, créée pour 46, 47, 78) :
task-07, task-08, task-14, task-19, task-31, task-36, task-45, task-46, task-47, task-67, task-77,
task-78, task-103, et ce dossier-ci pour ce qui ne cite aucune task (six commentaires du bloc
`## Commands`, les deux paragraphes d'outils statiques, les listes jamais cochées des phases 1 à 4).

**Hors déménagement** : le paragraphe amputé de `POST /api/sessions/{id}/action` dans `routing.md`
est réparé au présent (sa tête, perdue depuis la suppression de `legalActions`, est réécrite contre
l'ADR 0003 ; « la lecture est ouverte » devenu faux par l'ADR 0036 est retiré) ; le doublon de titre
et de principe de `architecture.md` est retiré ; le compte de citations du racine passe à 7.

Les blocs qui suivent sont recopiés **mot pour mot** depuis les fichiers `@`-importés ; un commentaire
du bloc `## Commands` garde sa forme de commentaire bash, dans un bloc ```` ```bash ````.

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `deck-analyse:remeasure`

```bash
# Re-measure the deck-analysis numbers the documentation publishes, against the corpus as it
# stands now. The unit tests run on fixtures on purpose, so nothing else checks those numbers:
# a CardAst grammar fix has already moved a published value with no test going red. Needs the
# corpus in the database and the CardAst artifacts on disk.
```

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `app:deck:baseline`

```bash
# The corpus baseline — the only kind of threshold this project allows, because it is
# measured rather than chosen. `app:deck:baseline` distributes every comparable KPI field
# across a game's whole deck corpus into a TRACKED file (`resources/deck-baseline/{slug}.json`),
# and `app:deck:position` situates one deck in it. The file is tracked on purpose: a
# distribution that moves without a deck being added means a KPI answer moved, and the diff
# is the only thing that says so. Both commands are generic — no game is named in either.
# A position is a rank and its denominator, never a grade: there is no `severity`, no colour
# and no score anywhere in the payload, and a test asserts that absence.
```

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `riftbound:mulligan:measure`

```bash
# What a Mulligan policy actually does over N matches, against the closed form — a SIMULATED
# value, on its own axis, never written into a KPI field. KPI 3 and KPI 11 answer `after[0..2]`,
# three probabilities under a mulligan IMPOSED from outside and exact given that; a player
# decides m by looking at their hand, so this reports one number plus **the distribution of m**,
# which no hypergeometric produces. Every match is a real `RiftboundGameSetup` run, ~7000/s.
# It prints its own throughput so the next `--runs` is an argument rather than a guess.
# FOUR blocks: two seats x two sides of the turn order. The side keys a measurement rather than
# being averaged inside one, because 485.7 gives the seat going second an extra rune and the
# policy READS that number — so the same deck faces two different decisions. Measured: one rune
# is worth +0.25 keepable on one corpus deck, and the same list mulligans 1.44 cards instead of
# 1.83 when it has it. `onThePlay` therefore cannot be true for both seats of one match; the
# whole finding is in `document/deck-analyse/limits.md#on-the-play-deux-decks`.
```

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `riftbound:mulligan:oracle`

```bash
# Replays EVERY mulligan a hand allowed on the same shuffled deck — eleven branches, since
# setting one card aside means choosing which and two means choosing which two — and reports how
# far a policy fell short of the best of them. The oracle picks by looking at the deck: it is a
# CEILING, never a strategy, and the command warns so on every run. Only the gap means anything.
# Measured: `keep` costs +0.1404 turn-1 playability on one corpus deck, while
# `unplayable_first_turn` is optimal in hindsight on 100% of hands — and the criterion saturates
# by turn 2, which is the strongest argument for roadmap étape 10 (a criterion per deck plan).
```

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `riftbound:keywords:discover`

```bash
# The vocabulary's entry guard: every `[Term]` the corpus prints, and the ones no dictionary
# declares. A set arrives with new keywords and nothing announces them — `Empower` and
# `Empowered` came with Vendetta and were added by hand. Consults ALL THREE mechanic
# dictionaries (Keyword/Effect/Event), because `[Burn 1]` is a game action (rule 440) and
# reporting it as a missing keyword would create a duplicate under the wrong category.
# `--write` APPENDS the unknown ones as `defined: false` / `category: UNRESOLVED` and never
# rewrites an existing entry — a generated pass may add, never erase a human decision.
```

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `riftbound:kpi:coverage`

```bash
# And the exit guard, its counterpart: which of those mechanics any KPI payload ever mentions.
# 115 entries across the three vocabularies, 86 set aside today. Setting one aside is allowed;
# setting it aside in silence is not — see document/deck-analyse/limits.md#mecaniques-ecartees.
# EVERY run also writes `var/kpi-coverage-run.json` — counts and set-aside ids, nothing else —
# and that journal is what the home console displays. Same contract as `var/cardast-run.json`:
# the screen reads a measurement, it never recomputes one (this command analyses all 37 decks
# and scans all 1 180 artifacts). `--output` stays yours and writes elsewhere; the two paths
# are distinct on purpose, since `--output=var/kpi-coverage.json` is a documented line above.
```

### Depuis `CLAUDE.md` § Commands — un commentaire qui ne cite aucune task (task-152, 2026-09-24) — `make test`

```bash
# Tests — always through `make`, which runs them INSIDE the php container.
# The host PHP has no `pdo_pgsql`: `php bin/phpunit` from here reports
# `596 tests, 19089 assertions, 38 errors` — every one of them a `could not find driver`
# that reads exactly like a real failure. In the container: `596 tests, 19350 assertions, OK`.
# Those 261 assertions are the DB-backed tests, and on the host they never run at all, so a
# host run is not a weaker signal — it is a permanent red that would hide a real one.
# `make test` also passes APP_ENV=test explicitly; see the comment on the target for why
# the container's own APP_ENV=dev otherwise wins and kills every functional test.
#
# `SUITE=` ne lance QU'UN DOMAINE — quatre suites découpées par répertoire dans
# `phpunit.dist.xml` : `engine` (le moteur de partie, les sessions, `/api/sessions`),
# `cardast` (la grammaire, l'import de cartes, les commandes), `deck` (KPI, analyse,
# playbooks, légalité), `core` (cartes, règlement, Twig, Magic). Mesuré : `core` 0,9 s,
# `cardast` 2,0 s, `deck` 6,4 s, `engine` 54,9 s, contre 44,5 s pour tout (63 s à 1 824 tests).
# `make test` seul lance TOUTES les suites et reste le signal avant tout merge — `SUITE=`
# ne sert qu'à reboucler pendant une tranche. Le piège du découpage est un fichier rangé
# dans zéro suite (il ne rougit plus qu'au passage complet) ou dans deux (le total ment) :
# `make test-suites-check` compare la somme des suites au total et échoue dans les deux cas.
```

### Depuis `CLAUDE.md` § outils statiques — `phpstan-baseline.neon` (task-152, 2026-09-24)

**`phpstan-baseline.neon` is tracked on purpose**, the same reasoning as
`resources/deck-baseline/`: what matters is not its contents but that it moves. A baseline that
**grows** in a diff is a defect being introduced; one that shrinks is debt repaid. It froze 772
pre-existing findings at level 8 so that new code could be held to that level from day one —
and the code written since passes level 8 with nothing frozen.

### Depuis `CLAUDE.md` § outils statiques — PHP-CS-Fixer sans `@Symfony` (task-152, 2026-09-24)

**PHP-CS-Fixer deliberately does not use `@Symfony`.** That ruleset was measured first: it
rewrites 226 of the 286 PHP files, mostly opinion (`yoda_style` 165 files, `concat_space` 70),
and three of its rules actively damage this repository — `no_superfluous_phpdoc_tags` deletes
the array-shape annotations that are the only written record of a payload's shape, and
`phpdoc_to_comment` demotes docblocks to comments. In a project whose design reasoning lives in
docblocks, a formatter must not edit documentation. The retained set is whitespace, imports and
dead-annotation removal — 42 files, no docblock rule. `.php-cs-fixer.dist.php` carries this
reasoning next to the config, including why `php_unit_method_casing` stays off.

### Depuis `.agent/roadmap.md` — la liste d'origine, jamais cochée (task-152, 2026-09-24) — phase 1

### 1.1 Initialisation du projet
- [ ] Installation Symfony 8, Doctrine, Messenger, Twig
- [ ] Configuration base de données MySQL 8
- [ ] Structure des répertoires `src/Core/`, `src/Plugin/`, `resources/lua/`
- [ ] Fichiers `.agent/` et `CLAUDE.md` en place

### 1.2 Domaine Game et Card
- [ ] Entité `Game` + migration
- [ ] Entité `CardSet` + migration
- [ ] Entité abstraite `Card` (CTI Doctrine, discriminateur `game_type`)
- [ ] Entité `CardRiftbound extends Card` avec ses attributs spécifiques
- [ ] Entité `CardEffect`
- [ ] Entité `CardCombo`
- [ ] Fixtures : une ligne `games` pour Riftbound, un premier set, quelques cartes

### 1.3 Domaine Deck
- [ ] Entité `Deck`, `DeckCard`, `DeckProfile`
- [ ] Interface `DeckAnalyzerInterface`
- [ ] Implémentation `RiftboundDeckAnalyzer` (archétype, vitesse, courbe de mana, combos détectées)
- [ ] Déclenchement automatique du `DeckAnalyzer` à la création/modification du deck (event Symfony)
- [ ] Controller Twig + shell deck builder
- [ ] API `GET /api/deck/{id}/profile`

### 1.5 Browser de cartes
- [ ] `CardController` (Twig) — shell du browser
- [ ] API `GET /api/cards/{gameSlug}` — liste paginée et filtrée
- [ ] API `GET /api/cards/{gameSlug}/filters` — filtres disponibles par jeu (générés par le plugin)
- [ ] Ajout d'une méthode `getFilterableAttributes(): array` dans `GameRulesInterface` (ou une interface dédiée `CardBrowserInterface`)
- [ ] Implémentation `RiftboundCardBrowser` — retourne les filtres Riftbound
- [ ] JS : construction dynamique des filtres, appels async, pagination

### 1.4 Domaine User
- [ ] Entité `User`, authentification Symfony Security
- [ ] Pages login/register

### Depuis `.agent/roadmap.md` — la liste d'origine, jamais cochée (task-152, 2026-09-24) — phase 2

### 2.1 Contrats et plugin
- [ ] Interfaces `GameRulesInterface`, `AiStrategyInterface`, `CardScorerInterface`, `StateSerializerInterface`
- [ ] Implémentation `RiftboundRules` (règles de base, actions valides, fin de partie)
- [ ] `RiftboundPlugin` comme point d'entrée

### 2.2 Session et snapshots
- [ ] Entité `GameSession`, `GameSnapshot`, `AiDecisionLog`
- [ ] Service `StateSerializer` — sérialisation/désérialisation complète de l'état
- [ ] Prise de snapshot à chaque tour
- [ ] Controller Twig + shell de partie
- [ ] API `POST /api/session`, `GET /api/session/{id}/state`

### 2.3 Actions joueur
- [ ] API `POST /api/session/{id}/action`
- [ ] Validation des actions via `RiftboundRules`
- [ ] Résolution des effets PHP de base (dégâts, soin, pioche...)
- [ ] JS : chargement async de l'état, soumission des actions

### Depuis `.agent/roadmap.md` — la liste d'origine, jamais cochée (task-152, 2026-09-24) — phase 3

### 3.1 Heuristiques et profils
- [ ] Entité `AiProfile`, `HeuristicWeight`
- [ ] Fixtures : profils agressif, défensif, midrange, combo
- [ ] Fixtures : poids heuristiques initiaux pour les cartes Riftbound

### 3.2 BehaviorTree
- [ ] `NodeInterface`, `SelectorNode`, `SequenceNode`, `ConditionNode`, `ActionNode`
- [ ] `BehaviorTreeRunner`
- [ ] Arbre de comportement Riftbound (coup létal → défense critique → combo → archétype → défaut)

### 3.3 Scoring et décision
- [ ] `CardScorer` — calcul de valeur contextuelle (phase × board × combo × profil)
- [ ] `ActionEvaluator` — évaluation de toutes les actions possibles
- [ ] `RiftboundCardScorer` — implémentation spécifique
- [ ] `DecisionLogger` — production des `AiDecisionLog`
- [ ] `AiEngine` — point d'entrée, orchestre BehaviorTree + Scorer + Logger

### 3.4 Scripting Lua
- [ ] `LuaSanitizer` — validation liste noire
- [ ] `LuaScriptLoader` — chargement et cache des scripts
- [ ] `GameContext` — fonctions exposées aux scripts Lua
- [ ] Premiers scripts Lua pour les cartes Riftbound à effets custom

### Depuis `.agent/roadmap.md` — la liste d'origine, jamais cochée (task-152, 2026-09-24) — phase 4

- [ ] `ReplayEngine` — rechargement d'un snapshot
- [ ] API `GET /api/replay/{snapshotId}`, `POST /api/replay/{snapshotId}/what-if`
- [ ] Controller Twig + shell d'analyse de partie
- [ ] API `GET /api/session/{id}/decisions` — logs décisionnels IA
- [ ] Interface joueur : visualisation tour par tour, comparaison décisions IA vs joueur
