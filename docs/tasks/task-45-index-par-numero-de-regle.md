# Task 45 — L'index du règlement s'ancre sur le numéro de règle, jamais sur la ligne

**Cadrée le 2026-08-26 (Raulnet + Claude, revue de `document/RULES_INDEX.md`).** Hors série : elle ne
traduit pas la guideline mais une **fragilité mesurée** de l'outillage qui sert toutes les autres tasks.
Première des trois tasks « règlement » (45 → 46 → 47) — celle-ci est le prérequis des deux autres :
un nouveau Set arrive dans deux mois avec un nouveau PDF, et tout ce qui repose sur des numéros de ligne
sera faux le jour où il arrive. Zéro moteur, zéro schéma, zéro CSS.

## Le fait

`RULES_INDEX.md` (355 lignes) indexe ~300 entrées par **numéro de ligne** dans
`RiftboundCoreRules_en_EN.md`. Trois conséquences, toutes vérifiées sur l'index actuel :

1. **Il se périme en silence.** Une ligne ajoutée en tête du règlement décale 300 entrées ; l'agent
   qui suit l'index lit alors la mauvaise règle **sans aucun signal** — `sed -n '1477,1495p'` renvoie
   toujours du texte. Le script de régénération en fin de fichier atténue le risque, il ne le supprime
   pas : rien ne vérifie que l'index correspond au document.
2. **La ligne est redondante avec le numéro.** Le numéro de règle est un identifiant stable, unique,
   en tête de ligne (convention « une règle = une ligne », `tools/rules/normalize-rulebook.py`).
   `grep -nE "^431\."` rend la règle et ses sous-règles ; il ne se périme jamais et survit à un
   changement de version. La colonne « Ligne » n'apporte rien que le numéro ne donne déjà.
3. **Une entrée sans description ne discrimine pas.** `143 Units / 144 Units / 145 Units / 146 Units`,
   `742–749 Counters` ×7 : l'agent qui cherche « les unités peuvent-elles porter plusieurs
   attachements ? » n'a aucun moyen de choisir entre quatre lignes identiques. Il ouvre tout, ou
   devine.

À côté, l'index porte ~60 lignes de **journal de décisions** (les trois conventions de nommage, le
piège `Quick-Draw`, la version antérieure qui curait trop). Précieux, mais lu à chaque recherche avant
d'atteindre les tables — leur place est dans le `CLAUDE.md` du plugin, pas dans l'outil de saut.

## Références

- `src/Plugin/Riftbound/document/RULES_INDEX.md` (l'existant : **refaire**, en gardant la doctrine
  « aucune curation, critère mécanique »), section « Régénération » (les cinq motifs `grep`/`awk` sont
  justes et sont la base du générateur).
- `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » (**mettre à jour** : les deux accès restent,
  le second change de forme).
- `tools/rules/normalize-rulebook.py` (**conserver** : le générateur vit à côté, même style — docstring
  qui dit pourquoi, `--check`, refus si le texte bouge).
- `src/Core/Rule/Import/NumberedMarkdownRulebookParser` : le parseur est **strictement ligne à ligne**
  et lit le fichier unique — c'est pourquoi cette task **ne découpe pas le fichier source**.
- `docs/tasks/README.md` § « Méthode de travail » : « Vérifier un numéro par `grep -nE "^NNN\."`,
  jamais de mémoire ».

## Spécification — trois tranches

### Tranche 1 — le générateur `tools/rules/index-rulebook.py`

1. Prend un règlement au format numéroté (`RiftboundCoreRules_en_EN.md`, mais aussi Cyberpunk : le
   parseur PHP sert les deux, le générateur aussi) et **écrit** `RULES_INDEX.md`. Le document reste
   la source unique ; l'index est un dérivé, avec l'en-tête « généré, ne pas éditer à la main » et la
   **date `#### Last Updated:` du règlement** recopiée — c'est le témoin de fraîcheur.
2. Les cinq formes de l'index actuel sont reprises telles quelles (sections `#`, règles en gras,
   titres nus, mots-clés sous `800`, actions sous `407`) — l'agent porte les motifs `grep`/`awk` de
   la section « Régénération » en Python, **et prouve l'équivalence** : même liste de numéros que
   l'index actuel, entrée pour entrée (`Quick-Draw`, `165 Rune Pools`, `363 Passive Abilities`
   inclus). Le contrôle « 0 ligne de forme inattendue » est repris et devient une assertion.
3. **La colonne « Ligne » disparaît.** Chaque entrée porte : numéro, nom, section parente, et une
   **description mécanique** — les N premiers mots du texte de la règle (ou de sa première
   sous-règle si la ligne est un titre nu), tronqués à ~80 caractères. Aucune curation : ce que
   le document dit, dans l'ordre du document.
4. `--check` : régénère en mémoire et **échoue** si le fichier sur disque diffère — c'est le contrôle
   que l'index actuel n'a pas, et ce qui rend la task-46 possible (un index périmé rougit).

### Tranche 2 — l'index lui-même et le `CLAUDE.md`

1. `RULES_INDEX.md` régénéré : en-tête (source, date, commande de régénération, les deux accès en
   trois lignes), les cinq tables, rien d'autre. L'agent mesure la taille avant/après : l'objectif
   est un index **plus court à lire et plus long en information** (la description remplace la ligne).
2. Le journal de décisions (conventions de nommage, pièges vérifiés, historique de la curation) migre
   dans `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle », condensé — ce qui engage l'agent
   (les trois conventions, `[^*]+` à cause de `Quick-Draw`) reste ; l'historique de ce qui a été
   essayé va dans le commit.
3. `CLAUDE.md` § « Chercher une règle » réécrit les deux accès : **numéro connu** →
   `grep -nE "^431\." document/…` (inchangé) ; **sujet ou mot-clé** → l'index donne le numéro, puis
   `grep -nE "^NNN\."`. Plus aucun `sed -n 'DÉBUT,FINp'` nulle part dans le dépôt (l'agent `grep`
   `sed -n` dans `.agent/`, `docs/`, `CLAUDE.md` : chaque occurrence liée au règlement se réécrit).
4. `docs/tasks/README.md` : la ligne « Références » de la grille pointe déjà sur l'index — vérifier
   qu'aucune task existante ne cite une **ligne** du règlement (l'agent `grep -nE "l(igne|\.) ?[0-9]{3,4}"`
   sur `docs/tasks/` ; ce qui remonte se réécrit en numéro de règle).

### Tranche 3 — `make` et la vérification continue

1. `make rules-index` (régénère) et `make rules-check` (`--check` sur l'index **et**
   `normalize-rulebook.py --check` sur le document). `rules-check` entre dans la cible d'agrégat que
   la CI ou `make test` appelle déjà pour les contrôles de forme (l'agent choisit la cible existante,
   il n'en crée pas une nouvelle).
2. Le même générateur tourne sur `RiftboundCoreRules_fr_FR.md` **en essai**, sans écrire : c'est la
   mesure qui documente l'écart FR/EN (le `RiftboundImportRulesCommand` parle de « 346 numéros que
   l'anglais n'a pas » — le générateur les liste, et ce listing est un livrable de la task-46, pas
   un correctif ici).

## Décisions ⚖️ — TRANCHÉES le 2026-08-26 (Raulnet)

**n°1 = A** (pas de vues par section) ; **n°2 = ~80 caractères, VALIDÉ SUR UN EXTRAIT** — l'agent livre la tranche 1 et la table « Concepts nommés » générée, Raulnet la relit, la tranche 2 suit. **Rythme** : en parallèle de la task-40 (zéro moteur).

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — des vues par section, en plus de l'index ?** **A (recommandée)** — non, pas dans cette
task : `grep -nE "^NNN\."` et un `Read` avec `offset` suffisent une fois qu'on a le numéro, et un
second jeu de fichiers dérivés est un second jeu de fichiers à garder synchronisés. **B** — un
répertoire `document/sections/` généré (un fichier par titre `####`, ~45 fichiers) pour permettre un
`Read` direct sans calcul. Se rouvre si, après la task-46, la lecture par `grep` s'avère
insuffisante **en pratique** — mesuré, pas supposé.

**⚖️ n°2 — longueur de la description mécanique.** 80 caractères est une proposition. À valider
avec Raulnet sur un extrait de l'index généré (la table « Concepts nommés ») avant d'écrire la
tranche 2.

## Critères d'acceptation

- `index-rulebook.py` sur le règlement actuel produit exactement la même **liste de numéros** que
  `RULES_INDEX.md` d'aujourd'hui, par table — un test le tient (fixture = l'index actuel).
- `--check` rougit si l'on modifie une règle nommée dans le document sans régénérer.
- Plus aucun numéro de ligne du règlement dans `RULES_INDEX.md`, `CLAUDE.md`, `.agent/`, `docs/`.
- `make rules-check` vert sur `main`.

## Hors périmètre — nommé

Le découpage du fichier source (le parseur est ligne à ligne sur un fichier unique ; rouvrir
seulement avec la ⚖️ n°1) ; le règlement FR (task-46 le mesure) ; les règles de tournoi
(`RiftboundTournamentRules_en_EN.md`, non indexé aujourd'hui, non indexé demain — à nommer dans
`roadmap.md`) ; toute modification du texte du règlement.
