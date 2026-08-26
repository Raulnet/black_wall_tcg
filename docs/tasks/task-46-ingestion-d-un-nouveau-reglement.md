# Task 46 — Ingérer un nouveau règlement : le chemin PDF → document → diff → base, répétable

**Cadrée le 2026-08-26.** Hors série, **préparatoire** : un nouveau Set Riftbound sort dans environ
deux mois (≈ fin octobre 2026) avec un nouveau PDF de règles. Aujourd'hui l'ingestion d'un règlement
est un savoir-faire **non écrit** : la conversion PDF → Markdown a été faite hors dépôt, la
normalisation existe (`normalize-rulebook.py`), l'import en base existe (`riftbound:rules:import`),
mais rien ne relie les trois, rien ne dit **ce qui a changé** entre deux versions, et rien ne dit
à quoi ressemble un règlement « accepté ». Cette task écrit le chemin **avant** le PDF, et le
prouve sur le règlement actuel rejoué contre lui-même puis contre sa version FR. Dépend de la
task-45 (l'index se régénère et se vérifie). Zéro moteur.

## Le fait

```
Aujourd'hui                          Ce que le nouveau PDF va demander
──────────────────────────────────   ─────────────────────────────────────────────────────
PDF (hors dépôt) ──?──▶ .md          la conversion : quel outil, quelles retouches manuelles ?
.md ──normalize──▶ .md               existe, --check
.md ──index (task-45)──▶ INDEX       existe après la 45
.md ──rules:import──▶ base           existe ; écrase — aucune trace de l'ancienne version
                                     le diff : quelles règles nouvelles / renumérotées / réécrites ?
                                     l'impact : qui, dans le code et la doc, cite une règle touchée ? (task-47)
```

Le risque n'est pas la conversion, c'est la **renumérotation**. Le projet cite ~centaines de numéros
de règles dans les docblocks du plugin, les `.agent/*.md`, les 44 tasks, `AwaitingKind`, les
dictionnaires `Resources/Knowledge/*.json`. Si le nouveau PDF insère une règle `431a` ou décale
`432 → 433`, chaque citation devient silencieusement fausse. Un diff **par numéro et par texte** est
la seule chose qui rende ce risque visible.

## Références

- `tools/rules/normalize-rulebook.py` (**conserver**, le style et le contrat « refus si le texte
  bouge » sont le modèle des scripts de cette task).
- `src/Core/Rule/Import/` : `NumberedMarkdownRulebookParser`, `RulebookImporter`,
  `AbstractImportRulesCommand` (**conserver** ; l'agent lit ce que l'import fait des 201 renvois
  `_See_ rule NNN_` — le diff doit savoir si un renvoi pointe vers un numéro qui n'existe plus).
- `src/Plugin/Riftbound/Command/RiftboundImportRulesCommand.php` : le docblock **mesure** l'écart
  FR/EN (« trails by a revision, 346 numbers ») — c'est le premier cas de test du diff.
- `src/Plugin/Riftbound/document/` : `RiftboundCoreRules_{en_EN,fr_FR}.{pdf,md}`,
  `RiftboundTournamentRules_en_EN.{pdf,md}`. Le PDF EN fait 43 Mo, le FR 38 Mo — **les PDF sont
  suivis dans git** ; l'agent le constate et le nomme (⚖️ n°2).
- `.junie/agent.riftbound.json` (« l'anglais fait foi, le français est traduction »).
- `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » (mettre à jour : un nouveau §
  « Mettre à jour le règlement »).

## Spécification — quatre tranches

### Tranche 1 — le diff `tools/rules/diff-rulebook.py`

1. Prend deux règlements au format numéroté et rend, **par numéro de règle** (la clé) :
   `added` (numéro absent de l'ancien), `removed` (absent du nouveau), `changed` (même numéro, texte
   différent — comparé sur les mots, comme `normalize-rulebook.py`, pour ignorer les retouches de
   ponctuation d'une conversion), `renamed` (même numéro, même texte de sous-règles, nom en gras
   différent), `unchanged`. Plus une détection de **décalage** : un bloc de N règles consécutives
   dont le texte se retrouve à `numéro + k` dans le nouveau — c'est LE cas dangereux, il est nommé
   à part avec son `k`.
2. Sortie double : un tableau lisible (`--format=md`, destiné à être collé dans la task qui
   accompagnera le Set) et un JSON (`--format=json`, consommé par la task-47).
3. Les renvois : chaque `_See_ rule NNN_` du nouveau document est résolu ; un renvoi vers un numéro
   absent est une **erreur de conversion** (pas une règle), listée à part.
4. **Preuve** : `diff-rulebook.py EN EN` → tout `unchanged`, zéro autre ligne. `diff-rulebook.py EN FR`
   → l'agent compare le résultat au docblock de la commande d'import (les 346 numéros) ; l'écart
   entre les deux mesures est un résultat à expliquer, pas à corriger.

### Tranche 2 — la conversion PDF → Markdown, écrite et rejouable

1. L'agent retrouve **comment** le `.md` actuel a été produit (Raulnet le sait ; l'historique git de
   `document/` aussi) et l'écrit dans `tools/rules/README.md` : outil, version, options, retouches
   manuelles connues (la conversion actuelle a produit trois conventions de nommage — titre `#`,
   nom en gras, titre nu — l'index en dépend ; une conversion différente en produirait d'autres).
2. Si l'outil est scriptable (`pdftotext`, `marker`, `pymupdf4llm`…), `make rules-convert
   PDF=… OUT=…` l'enchaîne avec `normalize-rulebook.py --write` puis `index-rulebook.py --check`.
   Si la conversion actuelle n'est pas reproductible, l'agent le **mesure** en reconvertissant le
   PDF EN actuel avec l'outil candidat et en passant le résultat dans `diff-rulebook.py` contre le
   `.md` suivi : le nombre de `changed` dit si l'outil est acceptable. **Critère** : zéro `added`
   / `removed` / décalage, et les `changed` restants tous expliqués par des artefacts de conversion
   (guillemets, tirets, gras).
3. Contrôle de forme **avant** tout diff : `normalize --check` vert, « 0 ligne de forme inattendue »
   (l'assertion de la task-45), tous les renvois résolus. Un règlement qui ne passe pas ces trois
   contrôles n'entre pas dans `document/`.

### Tranche 3 — l'import garde une trace

1. `riftbound:rules:import` écrase aujourd'hui `game_rules` sans mémoire. L'agent ajoute **la date
   `Last Updated` du document** à l'entité de jeu (ou à la table des règles — il lit le schéma et
   choisit le lieu le moins invasif, ⚖️ n°1) et l'expose dans `/rules` et `/api/rules/riftbound` :
   quelle version du règlement la base sert. Une migration.
2. `--dry-run` sur la commande d'import : le nombre de règles, de renvois résolus / non résolus, sans
   écrire. C'est ce que `make db` affichera après un nouveau règlement.

### Tranche 4 — le runbook, dans le `CLAUDE.md` du plugin

Un § « Mettre à jour le règlement », **court**, dans l'ordre :

```
1. Déposer le PDF dans document/ (nom daté), convertir : make rules-convert
2. Contrôles de forme : make rules-check (normalize + index + renvois) — rouge = on s'arrête
3. Diff contre la version suivie : make rules-diff OLD=… NEW=… > docs/rules-diff-YYYY-MM-DD.md
4. Impact (task-47) : make rules-impact → la liste des citations touchées, à traiter AVANT l'import
5. Import : make db (ou riftbound:rules:import), --dry-run d'abord
6. Régénérer l'index, commettre document + index + diff + impact ensemble
```

Chaque étape nomme sa commande et son critère de vert. Le nouveau PDF ne remplace **jamais**
l'ancien `.md` avant l'étape 4 : le diff a besoin des deux.

## Décisions ⚖️ — TRANCHÉES le 2026-08-26 (Raulnet)

**n°1 = A** (`rules_version` sur `Game`) ; **n°2 = les PDF RESTENT** (déjà dans l'historique, R&D local) — et ceux du prochain Set ne sont PAS déposés : le `.md` et un lien vers la source ; **n°3** : le diff EN/FR mesure, cette task ne branche pas l'import FR.

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — où vit la version du règlement en base ?** **A (recommandée)** — une colonne
`rules_version` (la date `Last Updated`) sur `Game`, remplie par l'import ; une seule information,
une seule migration. **B** — une table `rulebook_versions` avec historique : plus que le besoin
d'aujourd'hui, se rouvre si l'on veut servir deux versions (mode « règles du Set précédent »).

**⚖️ n°2 — les PDF (80 Mo) dans git.** À poser à Raulnet, pas à trancher par l'agent : les laisser
(ils sont déjà là), passer en LFS, ou les sortir et ne garder que le `.md` + un lien. La task ne
dépend pas de la réponse.

**⚖️ n°3 — le règlement FR.** L'import FR n'est pas branché (écart de révision). Quand le nouveau
Set arrive, le FR arrivera aussi, peut-être aligné. Le diff EN/FR de la tranche 1 est ce qui
permettra de **décider** de brancher l'import FR — ce n'est pas cette task qui le branche.

## Critères d'acceptation

- `diff-rulebook.py` : EN vs EN = tout `unchanged` ; un test avec deux fixtures synthétiques
  (une règle insérée en 431 → décalage `k=1` détecté sur 432–444).
- `make rules-convert` sur le PDF EN actuel reproduit le `.md` suivi à des artefacts de conversion
  près, tous listés dans `tools/rules/README.md`.
- `/api/rules/riftbound` répond avec la version du règlement servie.
- Le § « Mettre à jour le règlement » du `CLAUDE.md` est exécutable de bout en bout par un agent
  qui ne connaît pas le projet — l'agent le prouve en le rejouant sur le PDF actuel dans un
  worktree, sans autre instruction.

## Hors périmètre — nommé

La propagation du diff dans le code et la doc (task-47) ; le règlement de tournoi (même chemin,
pas de citation dans le code — à traiter si un jour il en a) ; brancher l'import FR ; servir deux
versions de règles à la fois ; toute règle nouvelle du Set (chaque règle nouvelle est **une task**,
tarifée par `effects:coverage` comme les 44 précédentes).

---

## Tranche 1 — LIVRÉE (2026-08-26)

`tools/rules/diff-rulebook.py`, `tools/rules/test_diff_rulebook.py`, deux fixtures synthétiques,
et `make rules-diff`. Python 3 de la bibliothèque standard, sur l'HÔTE comme les deux autres
outils du règlement.

### Ce que la preuve demandée rend

**`EN vs EN` — tout `unchanged`, zéro autre ligne.** 2 381 numéros, 0 ajouté, 0 retiré, 0 modifié,
0 renommé, 0 bloc décalé, 0 doublon, et **201 renvois résolus / 0 cassé** — le 201 que
`RuleReferenceExtractor` publie depuis qu'il a été écrit, retrouvé par un second lecteur qui
recopie son motif sans recopier son code.

**`EN vs FR` — et les DEUX mesures antérieures sont reproduites AU CHIFFRE PRÈS**, ce qui est le
vrai résultat de cette confrontation : le diff n'ajoute pas une troisième vérité, il tombe sur les
deux qui existaient.

| Ce que le diff mesure | Ce qui l'avait déjà mesuré |
|---|---|
| `added` **346** (numéros du FR absents de l'EN) | le docblock de `RiftboundImportRulesCommand` (« *trails by a revision, 346 numbers* ») |
| `removed` **640** (numéros de l'EN absents du FR) | la task-45 tranche 3, qui l'avait publié la première |
| `changed` 1 701 + `renamed` 29 + `unchanged` 11 = **1 741** communs | `riftbound:rules:import --locale=fr_FR --dry-run` : **1 741 textes attachés, 346 non appariés** |

**Il n'y a donc AUCUN écart à expliquer entre les trois mesures**, et c'est ce que le cadrage
demandait de vérifier plutôt qu'un résultat espéré. Les 29 `renamed` sont les titres de section
traduits (`Golden and Silver Rules` → `Règles d'or et d'argent`), et les 11 `unchanged` sont les
onze lignes dont le texte survit à la traduction parce que c'est un nom propre (`426` *Buff*,
`806`, `815`, `817`, `825` — des mots-clefs).

### ⚠️ Ce que la mesure a trouvé et que personne n'avait publié

**Le document FRANÇAIS porte trois pseudo-règles numérotées `1`, `2` et `3`.** Ce sont les trois
étapes de la résolution d'une dépendance, que l'anglais garde **sur la même ligne** que sa règle
(`479.2. … 1. Identify … 2. Apply … 3. Apply …`) et que la conversion française a coupées en trois
lignes, lesquelles commencent donc par `1. `, `2. ` et `3. `.

C'est une **erreur de conversion**, exactement la famille que la tranche 2 devra tarifer, et elle
n'est visible d'aucun des trois rapports CardAst — ils ne lisent pas ce document. Elle a une
conséquence mesurée côté PHP : `NumberedMarkdownRulebookParser` les lit comme des **règles de
tête** numérotées 1, 2 et 3, et l'import FR les range dans ses 346 non appariés.

Et elle corrige une phrase de la task-45, qui écrivait que « *le français n'a AUCUNE règle de tête
que l'anglais n'ait pas* ». Il en a trois — et aucune n'est une règle.

**Rien n'est corrigé ici** : le document français n'est pas branché (⚖️ n°3), et réparer une
conversion est le travail de la tranche 2.

### ⚠️ Trois décalages RÉELS entre EN et FR, dont celui que la task-45 avait nommé

| Ancien (EN) | Nouveau (FR) | k |
|---|---|---|
| `#### 160. Runes` | `### 159. Runes` | −1 |
| `316.7. **Combat**` | `316.4. **Combat**` | **−3** |
| `#### 459. Combat` | `### 454. Combat` | −5 |

Le second est celui qui compte : la task-45 avait démontré à la main que la numérotation **glisse
à l'intérieur** de règles de tête communes aux deux documents, en vérifiant `316` un par un. Le
diff le retrouve **sans qu'on lui dise où regarder**, et c'est exactement ce pour quoi la
détection existe.

**Ces trois-là sont pourtant une mauvaise épreuve du décalage, et il faut le dire** : un décalage
se reconnaît à un texte qui se retrouve ailleurs **mot pour mot**, ce qui ne survit presque jamais
à une traduction — les trois trouvés sont les seuls dont le texte soit un nom propre (*Runes*,
*Combat*). Entre deux révisions d'une **même** langue, qui est le cas d'usage réel, la détection
voit tout le bloc. C'est ce que les fixtures synthétiques éprouvent, et c'est pourquoi elles
existent.

### La forme retenue, et les deux décisions qui la portent

**Le décalage porte sur N'IMPORTE QUEL segment du numéro, pas sur le dernier.** Une règle de tête
insérée renumérote tout un sous-arbre — `432 → 433` emporte `432.1 → 433.1` et `432.1.a → 433.1.a`
—, donc ne décaler que la queue aurait vu les quatre têtes bouger en laissant leurs sous-règles
passer pour « modifiées ». Mesuré sur la fixture : le bloc compte **neuf** numéros et non quatre.

**Les blocs RECOUVRENT la classification et ne la remplacent pas.** Un bloc décalé de `k` produit
`N−1` `changed` (chaque numéro porte le texte de son voisin) plus un `added` en queue et un
`removed` en tête de sous-arbre ; les effacer ferait mentir le compte. Un test vérifie que les
cinq classes partitionnent exactement l'union des deux documents.

### Mesuré

`make rules-check` vert : index à jour (227 entrées), document déjà normalisé (2 332 règles), et
**39 tests** `unittest` en 0,29 s — les 21 de la task-45 plus **18** pour le diff. `make rules-diff`
refuse sans `NEW=` plutôt que de comparer le règlement à lui-même en silence.

### Écarté nommément

Le rapprochement de deux textes qui ne partagent pas de numéro (un renommage de numéro complet,
`431` → `620`) : il demanderait un appariement par similarité, donc un seuil que rien ne mesure —
et le cas ne s'est jamais produit dans ce document. La conversion PDF (tranche 2). L'import FR
(⚖️ n°3).

---

## Tranche 3 — LIVRÉE (2026-08-26)

`game.rules_version` (⚖️ n°1, option A), sa migration `Version20260826120000`, l'écriture par
l'import, `GET /api/rules/{gameSlug}`, et la puce de version sur les deux écrans de `/rules`.

### ⚠️ ÉCART AU CADRAGE : `--dry-run` EXISTAIT DÉJÀ

Le point 3.2 demandait de l'écrire ; il est sur `AbstractImportRulesCommand` depuis le commit qui
a créé cette classe, **le 2026-08-03**, et `CLAUDE.md` en publiait même un exemple
(`--locale=fr_FR --dry-run`). Il ne manquait donc que ce qu'il **rapporte**, et c'est ce qui a été
ajouté : les renvois **résolus ET cassés sur la même ligne** (« 0 cassé » et « 0 cassé sur 0
résolu » ne disent pas la même chose — le second est un motif qui a cessé de trouver quoi que ce
soit), et la révision du document.

Mesuré sur la base de test, sans écrire une ligne :

```
  Rules           0         2381      0
  Texts (en_EN)   0         2381      -
 201 cross-reference(s) resolved, 0 dangling.
 Rulebook revision: 2026-07-16.
```

### Où vit la version, et qui a le droit de l'écrire

**Sur `Game` et pas sur `game_rules`** : c'est une information par jeu. Par règle, elle serait
recopiée 2 332 fois et un import interrompu porterait deux révisions à la fois — un état qu'aucun
document ne décrit.

**Une chaîne et jamais une date.** Les trois règlements chargés écrivent la leur dans trois
formats — `2026-07-16`, `2026-08-02`, `June 19, 2026` — et rien ne calcule avec. Un type date
aurait forcé l'import à deviner une locale pour pouvoir en rejeter un.

**La locale de RÉFÉRENCE l'écrit, et elle seule.** Le français de Riftbound déclare `30/03/2026` :
le laisser écrire ferait dépendre la réponse de l'ordre des imports, et une base répondrait
`30/03/2026` sur une hiérarchie de numéros anglaise **sans qu'une ligne ne plante**. Une
traduction **rapporte** sa révision (le rapport la porte) sans l'**établir** (la colonne ne bouge
pas) — les deux moitiés ont leur test. Vérifié sur le document réel : `--locale=fr_FR --dry-run`
imprime `Rulebook revision: 30/03/2026` à côté de ses 346 numéros non appariés.

**Un document de référence qui ne déclare rien REMET la colonne à `null`** plutôt que de laisser
la révision d'avant : le champ dit ce que le document **courant** déclare, et garder l'ancienne
valeur ferait servir une date que plus aucun fichier ne porte.

### Ce que le parseur a dû apprendre, et pourquoi c'est lui

**Seul le parseur connaît le format**, donc `RulebookParseResult` gagne un quatrième champ.
Les documents à markdown numéroté l'écrivent en **titre**, Magic en **phrase** dans son préambule
— la seule ligne que `MagicRulebookParser` lise hors du corps qu'il borne, et délibérément : elle
est au-dessus de la table des matières, donc `bodyBounds()` l'exclut par construction.

**Ni le rang du titre ni la langue ne sont supposés**, et les deux ont coûté une mesure : Riftbound
écrit `####`, sa traduction `###`, et le français de Cyberpunk pose une espace avant le
deux-points. Un motif qui n'aurait connu que la forme anglaise aurait rendu `null` sur la moitié
du dossier **en silence**, `null` étant une réponse légitime ici.

### La route, et ce qu'elle refuse

`GET /api/rules/riftbound` rend `{game, name, rulesVersion, rules}`. La clef `rulesVersion` est
**toujours** présente, `null` compris : « ce document ne déclare pas de révision » est une réponse,
et une clef absente se lirait « pas ta question » sur une route dont c'est le seul sujet.

**Un jeu sans règle est un `404 NO_RULEBOOK` et pas un payload de zéros** — la stance
d'`UNSUPPORTED_GAME` sur `/api/decks/{id}/chains` : « aucun règlement chargé » et « un règlement
vide » ne seraient distingués par rien dans un `{rules: 0}`. Un test vérifie en plus que la
nouvelle route **ne masque pas** `/{gameSlug}/{index}`, les deux vivant sous le même préfixe et ne
se distinguant que par leur nombre de segments.

Sur les deux écrans de `/rules`, la version est une `.rb-label` de plus dans `.rb-pagehead__meta`,
à côté de la locale — un composant du thème, aucun CSS écrit, aucun `style=""`. **Absente** quand
le jeu n'en déclare aucune : une puce vide se lirait comme une version qu'on n'a pas su afficher.

### Mesuré

`make test` **2 021 → 2 034** (38 877 assertions), `test-suites-check` 2 034 = 1222+212+499+101,
`make stan` [OK] No errors (729 fichiers, baseline inchangée), `make cs` 0 fichier sur 729,
`make rules-check` vert. La migration a été appliquée à la base de test et
`riftbound:rules:import` rejoué : `game.rules_version` y vaut `2026-07-16`.

**Le compte de départ est 2 021 et non les 2 009 du message de la task-36** : ce commit-là est
antérieur aux tasks 37 à 40, et la task-45 n'a pas remesuré (elle ne touchait aucune ligne de PHP).

### Écarté nommément

L'option B du ⚖️ n°1 — une table `rulebook_versions` avec historique : elle dépasse le besoin
d'aujourd'hui et se rouvrira le jour où l'on voudra servir deux versions à la fois, ce que le hors
périmètre nomme déjà. Brancher l'import FR (⚖️ n°3) : la tranche mesure l'écart, elle ne décide
pas. Une locale sur la route (`/api/rules/{jeu}?locale=`) : la révision est celle de la
**structure**, donc du document de référence, et un paramètre de langue y suggérerait le contraire.

### À vérifier au merge

`make js-e2e`, `make js-test` et `make db-e2e` n'ont pas été rejoués : aucune ligne de JS ni de CSS
ne bouge, et les deux gabarits touchés n'ont aucun parcours Playwright. **`make db-e2e` devra être
rejoué une fois** — la base e2e monte son schéma par les migrations et n'a pas encore la colonne
(une prédiction, pas une mesure). Les trois rapports CardAst ne sont pas concernés : ni la
grammaire ni le corpus ne bougent.
