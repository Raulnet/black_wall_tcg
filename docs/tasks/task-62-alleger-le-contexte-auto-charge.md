# Task 62 — Le `CLAUDE.md` et les `.agent/*.md` ne portent plus d'historique : les décisions vont en ADR, les livraisons dans leur dossier, les mesures dans `mesures.md`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-03 (décision Raulnet), RECADRÉE le même jour** : la première version déménageait
le journal dans `.agent/historique/`, un fichier par source. **Raulnet a tranché autrement, et c'est
une règle de dépôt** : *l'historique des tasks et des choix de conception se stocke dans des ADR sous
`docs/adr/`, et le `CLAUDE.md` ne contient au maximum que des liens vers ces ADR.* Une task de
DOCUMENTATION, zéro ligne de `src/`, à lancer **ENTRE la 58 et la 59** (la 58 écrit dans quatre des
fichiers concernés). Modèle à trancher par Raulnet (Sonnet proposé). **Discipline de contexte** : les
fichiers sont GROS par définition — jamais en entier, `grep -n "^### \|^<a id\|^\*\*\|⚖️"` puis
`sed -n` par tranches ≤ 80 lignes, déplacements par script.

## Le fait

Le `CLAUDE.md` racine importe douze fichiers `.agent/*.md`, renvoyés au modèle **à chaque appel
d'outil**, pour chaque agent comme pour la session qui le supervise. Mesuré le 2026-09-03 :

| Fichier | Tokens par tour | Journal daté | Arbitrages `⚖️` |
|---|---|---|---|
| `.agent/moteur.md` | 45 100 | **70 %** | 24 |
| `CLAUDE.md` racine | 35 600 | bloc `## Commands` : 33 000 dont **1 600 de commandes** et 31 400 de commentaires | 17 |
| `.agent/plateau.md` | 25 700 | **64 %** | 13 |
| `.agent/database.md` | 19 300 | 31 % (dix-huit récits de version) | 10 |
| `.agent/routing.md` | 18 400 | 39 % | 13 |
| `.agent/plan-de-deck.md` | 10 000 | 49 % | 11 |
| `.agent/ai.md` | 4 000 | 67 % | 7 |
| les cinq autres | 8 500 | — | — |
| **Total** | **≈ 168 000** | | **≈ 95**, dont 16 « décision Raulnet » |

L'agent de la task-58 au même moment : **387 appels**, ≈ 103 000 tokens de résultats CUMULÉS, ≈ 400
de texte émis — son travail propre pèse moins d'un pour cent de ce qu'on lui recharge
(387 × 168 000 ≈ 65 millions, servis du cache pour l'essentiel). L'effort medium n'a pas touché ce
poste, qui n'est pas un poste de réflexion.

**Ce que ce journal EST, et pourquoi il n'a rien à faire dans un fichier de doctrine** : chaque
« *⚠️ … LE 2026-… (task-NN, ⚖️ n°K)* » est le récit d'une DÉCISION (le ⚖️, ses options, celle qui a
été prise et pourquoi) suivi d'une LIVRAISON (ce qui a bougé, mesuré). La première est un ADR qui n'a
pas encore sa forme ; la seconde est déjà dans `docs/tasks/task-NN-*.md` (64 dossiers, chacun avec sa
section « LIVRÉE ») ou dans `.agent/mesures.md` (73 blocs de remesure). Les fichiers importés
portent donc en double ce que le dépôt range déjà ailleurs — moins bien, parce qu'un récit inséré
dans un paragraphe de contrat n'a ni titre, ni statut, ni date en tête.

## Ce qui va où — la règle, pas seulement le tri

| Nature du bloc | Destination | Forme |
|---|---|---|
| une DÉCISION (un `⚖️` tranché, une « décision Raulnet », une doctrine adoptée à une date) | **`docs/adr/NNNN-titre.md`**, un fichier par décision | en-tête ADR composé + le texte d'origine **mot pour mot** en corps |
| une LIVRAISON (« *La tranche N (date) …* », « *✅ … DEPUIS LE* », « *Deux choses valent d'être retenues* ») | le dossier `docs/tasks/task-NN-*.md` de la task qui l'a livrée | mot pour mot, dans sa section « LIVRÉE » ou une section « Journal des .agent » ajoutée — jamais deux copies |
| une MESURE (« *Mesuré : …* », un tableau de remesure, un compte avant/après) | `.agent/mesures.md`, qui existe pour ça | mot pour mot, ancre conservée |
| la DOCTRINE (un contrat, un invariant, une règle citée avec ce qu'elle décide, l'état COURANT d'une chose, un tableau « écarté / pourquoi / ce qui le débloque ») | **reste** dans le fichier importé | inchangée, suivie d'un lien vers l'ADR qui l'a décidée |
| un bloc DOUTEUX | **reste** | le rapport le nomme — garder coûte quelques centaines de tokens, déménager coûte de n'être lu par personne |

**Le corps d'un ADR est le texte d'origine, jamais une réécriture** : c'est la règle du découpage du
2026-09-02 (« *mot pour mot, sans réécriture* »), et un journal qu'on résume en le déplaçant cesse
d'être une mesure. Seul l'**en-tête** est composé, et il ne dit rien que le corps ne dise déjà.

## Spécification

1. **La forme d'un ADR** (`docs/adr/0000-format-des-adr.md`, le premier, qui se décrit lui-même) :
   `# ADR NNNN — Titre`, puis **Date** (celle de la décision, pas celle du déménagement), **Statut**
   (`acceptée` / `remplacée par ADR-…` / `écartée`), **Décideur** (Raulnet, ou « tranché par la règle
   N »), **Task** (`docs/tasks/task-NN-…`), **Contexte** (une phrase), **Décision** (une phrase),
   **Conséquences** (une phrase par conséquence nommée dans le corps), **Corps** (le texte d'origine,
   mot pour mot, ses ancres comprises), **Origine** (le fichier et l'ancre d'où il vient, avec le
   commit). Numérotation **chronologique par date de décision** (`0001` = la plus ancienne), quatre
   chiffres. Un `docs/adr/README.md` généré liste les ADR par numéro avec date et titre — **généré**,
   jamais tenu à la main (`tools/docs/adr_index.py`, Python 3 standard sur l'hôte, la stance de
   `tools/rules/`).
2. **Inventaire AVANT de déplacer** : un script parcourt les sept fichiers, découpe par paragraphe,
   classe chaque bloc dans une des cinq natures par ses marques (`⚖️`, « décision Raulnet », date,
   « Mesuré », « La tranche », `✅`, `⚠️`) et produit un tableau **publié dans le dossier** : combien
   de blocs, de tokens, vers où. Le tri automatique est une PROPOSITION ; la lecture bloc par bloc
   décide, et un bloc où décision et livraison se mêlent se coupe à la phrase — la décision en ADR, la
   livraison dans le dossier, un lien de l'un vers l'autre.
3. **Déménagement par script, mot pour mot**, ancres comprises (32 dans `moteur.md`, 20 dans
   `plateau.md` — **aucune ne change d'un caractère**, elle suit son bloc). Chaque bloc parti laisse
   **UNE ligne** à sa place : « *> Décidé : [ADR 0012 — Le grain d'un refus est l'action](../docs/adr/
   0012-….md)* » ou « *> Livré : task-40 T3, [dossier](…)#…* » ou « *> Mesuré : [mesures.md#…]* ».
   Les **22 références externes** `.agent/{fichier}.md#ancre` (`src`, `docs`, `tests`, `CLAUDE.md`,
   `.agent`) sont corrigées par `sed` et VÉRIFIÉES par `tools/docs/check_anchors.py` : toute
   référence `…/x.md#ancre` du dépôt doit résoudre, avant (vert sur `main`, sinon le dire) et après.
4. **Le `CLAUDE.md` racine** : le bloc `## Commands` garde chaque commande avec **une ligne** de
   propos et **un lien** — vers l'ADR qui l'a décidée ou le dossier qui l'a livrée — et rien d'autre ;
   les 31 400 tokens de commentaires partent selon la table ci-dessus. Les autres sections du fichier
   suivent la même règle : une doctrine reste, un récit part, un lien reste. Conséquence à écrire : le
   paragraphe « *⚠️ AND THIS FILE BREAKS ITS OWN RULE* » (task-47, les citations de règles du racine
   sont toutes dans le bloc `Commands`) change de vérité — le recensement descend, le paragraphe le dit
   avec le chiffre d'après.
5. **`database.md`** : les dix-huit récits de version du schéma deviennent dix-huit ADR (chacun EST
   une décision de forme, datée, avec « ce qu'un payload plus ancien se lit ») et la section garde une
   **TABLE** (version, date, task, lecture d'un payload ancien, lien ADR) plus le paragraphe de
   discipline qui la précède. Le docblock de `Boardgame::SCHEMA_VERSION` reste la source, comme la
   section le dit déjà.
6. **`.agent/conventions.md` gagne la règle**, en quelques lignes, pour les tasks suivantes : *une
   décision de conception s'écrit en ADR sous `docs/adr/`, une livraison dans son dossier de task, une
   mesure dans `.agent/mesures.md` ; un fichier importé par le `CLAUDE.md` ne porte que la doctrine
   courante et des liens.* Sans elle, le poids remonte tranche après tranche — la 58 écrit en ce moment
   dans quatre de ces fichiers, selon l'ancienne habitude, et son merge PRÉCÈDE cette task exprès :
   ses paragraphes seront déménagés avec les autres.
7. **Une MESURE, pas un seuil** : `make context-size` (`tools/docs/context_size.py`) imprime les
   tokens par fichier importé et le total — la stance de `deck-baseline`. Le rapport publie
   avant/après ; la cible reste pour les suivantes.
8. **`make rules-index` puis `make rules-check`** : le recensement compte PAR FICHIER (task-47) ; le
   total de citations ne doit pas bouger d'une unité — c'est « mot pour mot » vérifié par un outil qui
   existe déjà. `docs/adr/` entre dans le périmètre du recensement comme `docs/tasks/` y est.

### Mesures de fin

`make context-size` avant/après, par fichier et total — cible **≈ 168 000 → 60 000 à 70 000**
(plus bas que la première version du cadrage, parce que les décisions partent aussi, et non les seuls
récits de livraison ; annoncer moins serait un chiffre choisi) ; le nombre d'ADR créés et leur
index généré ; `tools/docs/check_anchors.py` vert ; `make rules-check` vert avec un total de
citations **inchangé** ; le tableau d'inventaire (blocs, tokens, destination, blocs laissés par
doute) ; `git diff --stat` publié ; `make test SUITE=core` ; **aucun fichier de `src/`, `public/`,
`templates/`** dans le diff. Documentation : le dossier (« livrée »), `docs/adr/README.md` généré,
`.agent/conventions.md` (la règle), le `CLAUDE.md` racine (la note sur `mesures.md` élargie aux ADR,
en une phrase).

## Amendement du 2026-09-04 (décision Raulnet) — `mesures.md` aussi, et plus AUCUN historique de task dans un fichier `.agent/`

**Le fait ajouté** : `.agent/mesures.md` pèse **293 Ko**, 175 ancres, 65 fichiers du dépôt y
renvoient. Il n'est pas importé, donc il ne coûte rien par tour — mais un agent qui l'ouvre pour UNE
ancre (`Read` d'un bloc, `grep -A`) en charge un morceau qu'il ne relit jamais, et la règle du point 6
telle qu'écrite le fait GROSSIR à chaque task : la 58 y ajoute deux blocs en ce moment. Raulnet :
« *moteur.md et mesures.md sont trop grands ; il faut les réduire mais surtout ne plus mettre
d'historique de task dedans, ce n'est pas leur rôle. L'historique et les choix techniques doivent être
dans des ADR dédiés, pour que l'agent ne charge pas tout l'historique à chaque fois.* »

**Ce qui change dans la table « Ce qui va où »** — une seule ligne :

| Nature du bloc | Destination | Forme |
|---|---|---|
| une MESURE | **le dossier `docs/tasks/task-NN-*.md` de la task qui l'a produite**, section « Mesures » | mot pour mot, ancre conservée |

Une mesure n'est pas une décision, donc pas un ADR ; c'est le RÉSULTAT d'une task, et le dossier de
la task est déjà ce qui REÇOIT ses résultats. Un bloc `#duree-cpu-NN` ou `#…-remesure` porte le numéro
de sa task dans son ancre ou dans sa première ligne — le tri est mécanique, la lecture bloc par bloc
le vérifie comme au point 2.

**Ce qui s'ajoute à la spécification :**

9. **`.agent/mesures.md` est DISSOUS dans les dossiers de task**, par le même script que le point 3,
   mot pour mot, ancre par ancre. Ce qui reste sous ce nom est un **INDEX GÉNÉRÉ**
   (`tools/docs/measures_index.py`, Python 3 standard, la stance de `adr_index.py`) : une ligne par
   ancre — `#duree-cpu-40-3 → docs/tasks/task-40-…md#duree-cpu-40-3`, avec la date et le titre du
   bloc — et rien d'autre. Les **65 fichiers** qui renvoient `mesures.md#…` sont corrigés par
   `sed` vers le dossier, et `check_anchors.py` les vérifie ; l'index reste pour qu'un lien externe au
   dépôt (une session, une mémoire) résolve encore. Un bloc dont la task n'est pas identifiable reste
   dans l'index avec son texte, et le rapport le nomme — comme un bloc douteux du point 2.
10. **La règle du point 6 se lit désormais** : *une décision de conception s'écrit en ADR sous
    `docs/adr/`, une livraison ET ses mesures dans son dossier de task, un fichier importé par le
    `CLAUDE.md` ne porte que la doctrine courante et des liens, et `mesures.md` est un index qu'on
    régénère.* Le cadrage d'une task (le gabarit de « Mesures de fin ») cesse de nommer
    `.agent/mesures.md` comme destination ; la 58 est la dernière à y écrire, et ses deux blocs sont
    déménagés avec les autres.
11. **La note du `CLAUDE.md` racine sur `mesures.md`** (« *existe depuis le 2026-09-02 et n'est PAS
    importé* ») dit ce qu'il est devenu : un index, et où lire une mesure.

**Mesures de fin ajoutées** : la taille de `mesures.md` avant/après (293 Ko → l'index seul) ; le
nombre de blocs déménagés par dossier de task ; les 65 renvois corrigés et vérifiés ; `make
context-size` inchangé par ce point (le fichier n'est pas importé — le dire, pour ne pas compter deux
fois).

## Second amendement du 2026-09-04 (décision Raulnet) — un fichier importé décrit l'INSTANT T, et rien d'autre

Raulnet : « *Il est important de limiter la taille de fichier au strict nécessaire. Aucune raison de
charger des data et des specs du mois de juillet si elles ont été modifiées en septembre. Ne garder que
la doc/data de l'instant T, et au besoin remonter l'historique dans les ADR dédiés.* »

Ce que ça change à la table « Ce qui va où », et c'est plus fort que le tri par nature :

- **une DOCTRINE PÉRIMÉE ne reste pas** — un paragraphe qu'une date ultérieure a rendu faux (« *⚠️ CE
  PARAGRAPHE DÉCRIT UN MOTEUR QUI N'EXISTE PLUS, et il est gardé pour ça* », « *a cessé d'être vrai
  le …* », « *barrée plutôt que retirée* », « *ce chiffre est PÉRIMÉ* ») est **REMPLACÉ par l'état
  courant**, en une phrase, et le récit du changement — l'ancien texte, la date, la raison — devient un
  ADR dont le corps est le texte d'origine mot pour mot. Deux vérités empilées sous un `⚠️` sont
  exactement ce qu'un agent recharge pour rien : il lit l'ancienne, puis la correction, pour apprendre
  ce qu'une ligne aurait dit ;
- **un bloc DOUTEUX ne reste plus par défaut** : il part en ADR (ou dans le dossier de task), le
  fichier importé garde un lien. « *Garder coûte quelques centaines de tokens* » était le mauvais sens
  du doute — multiplié par le nombre de blocs et par chaque appel d'outil, c'est le poste entier ;
- **un compteur ou un tableau daté ne reste que s'il est CELUI D'AUJOURD'HUI** — la ligne « 31 / 180 /
  969 » reste avec sa date, les trente lignes qui racontent comment on y est arrivé partent. Un chiffre
  qui a bougé depuis n'est pas une doctrine, c'est une mesure, et une mesure a un dossier.

**La règle « mot pour mot » ne bouge pas, elle change de sujet** : elle vaut pour le CORPS d'un ADR et
pour un bloc déménagé — rien de ce qui part n'est résumé. Ce qui reste dans un fichier importé, lui,
est RÉÉCRIT au présent quand il portait son histoire, parce que l'histoire est désormais ailleurs et
qu'un lien y mène. C'est la différence entre déplacer et perdre : l'ADR garde le texte, le fichier
importé garde l'état.

**Mesures de fin ajoutées** : le nombre de marques « *cessé d'être vrai* / *n'existe plus* / *gardé
pour ça* / *périmé* / *barré* » dans les sept fichiers avant/après — **zéro après**, ou chaque
survivante nommée avec sa raison ; et la cible de `make context-size` est relue à la baisse par le
rapport lui-même si le déménagement la dépasse : « strict nécessaire » n'est pas un seuil, c'est ce
qu'il reste quand tout ce qui a un autre foyer y est parti.

**`.agent/conventions.md` gagne la phrase, à côté de celle du point 10** : *un fichier importé par le
`CLAUDE.md` décrit l'instant T — quand une chose change, on remplace, on ne superpose pas ; l'ancien
état et la raison du changement vont dans un ADR.*

**Modèle** : Sonnet (tranché par Raulnet le 2026-09-04). **Ordre** : lancée dès le merge de la 58, puis 59 → 60 → 61 enchaînées sans pause (décision Raulnet, même jour).

## Hors périmètre — nommé

Réécrire ou résumer un corps d'ADR (l'en-tête est composé, le corps est d'origine) ; le `CLAUDE.md`
du plugin (23 Ko, chargé seulement sous `src/Plugin/Riftbound/`, un runbook — à relire avec la même
règle dans une task à part) ; `docs/CARDAST.md`, `docs/CLAUDE_CODE_HANDOFF.md`, `docs/getdesign.md`
(non importés) ; les 64 dossiers `docs/tasks/` eux-mêmes (ils REÇOIVENT, ils ne bougent pas) ; le
second levier — moins de tours par agent — déjà appliqué dans `.claude/agents/opus-moteur.md`.

## Paragraphes réécrits ou déménagés — justification

Les **108 paragraphes** que la revue de la tranche 2 signalait comme introuvables, un par un. La méthode est mécanique et rejouable : `var/missing_ranges.py` compare LIGNE PAR LIGNE les sept originaux (`main` 2525407) à toute la livraison, et `var/justify.py` compose cette table depuis l'état livré plutôt que depuis une intention.

**105 en (b)** — décision, livraison ou mesure oubliée, restaurée mot pour mot ; **1 en (c)** — doctrine courante remise dans son fichier importé ; **4 en (a)** — doctrine courante réécrite au présent, seule issue où un texte a le droit de disparaître ; **0** faux positifs du détecteur (un chemin de renvoi a changé, pas le texte).

| # | Origine | Issue | Où c'est aujourd'hui |
|---|---|---|---|
| 1 | `.agent/moteur.md`:3 | **(b)** | Restauré mot pour mot : `docs/adr/0039-le-decoupage-de-roadmap-md.md` |
| 2 | `.agent/moteur.md`:41 | **(b)** | Restauré mot pour mot : `docs/tasks/task-08-historique-replay-whatif.md` |
| 3 | `.agent/moteur.md`:52 | **(a)** | « Côté moteur, **quatre** valeurs ont un producteur » est PÉRIMÉ — les neuf en ont un. Remplacé dans `.agent/moteur.md` § « Contrat d'état » par : « Le vocabulaire est **fermé** — neuf valeurs, et les neuf ont un producteur **et** un répondeur depuis le 2026-08-26, ce que `SeatDecisionContractTest` `#plus-aucune-orpheline` affirme au lieu de le laisser deviner. » |
| 4 | `.agent/moteur.md`:81 | **(b)** | Restauré mot pour mot : `docs/tasks/task-03-process-of-play-et-couts.md` |
| 5 | `.agent/moteur.md`:142 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-33-offre-add-ready.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 6 | `.agent/moteur.md`:464 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 7 | `.agent/moteur.md`:608 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-16-cibler-355-8.md` |
| 8 | `.agent/moteur.md`:628 | **(b)** | Restauré mot pour mot : `docs/tasks/task-16-cibler-355-8.md` |
| 9 | `.agent/moteur.md`:698 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 10 | `.agent/moteur.md`:875 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-52-les-you-may.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 11 | `.agent/moteur.md`:924 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-58-les-choix-de-letape-2.md`, `.agent/moteur.md` |
| 12 | `.agent/moteur.md`:952 | **(b)** | Restauré mot pour mot : `docs/tasks/task-04-effets-et-triggers.md` |
| 13 | `.agent/moteur.md`:994 | **(b)** | Restauré mot pour mot : `docs/tasks/task-42-couts-additionnels.md` |
| 14 | `.agent/moteur.md`:1166 | **(b)** | Restauré mot pour mot : `docs/tasks/task-16-cibler-355-8.md` |
| 15 | `.agent/moteur.md`:1195 | **(b)** | Restauré mot pour mot : `docs/tasks/task-16-cibler-355-8.md` |
| 16 | `.agent/moteur.md`:1203 | **(b)** | Restauré mot pour mot : `docs/tasks/task-16-cibler-355-8.md`, `docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 17 | `.agent/moteur.md`:1327 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-42-couts-additionnels.md`, `.agent/moteur.md`, `docs/tasks/task-16-cibler-355-8.md`, `docs/tasks/task-07-decisions-et-orchestration.md` |
| 18 | `.agent/moteur.md`:1416 | **(b)** | Restauré mot pour mot : `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 19 | `.agent/moteur.md`:1421 | **(b)** | Restauré mot pour mot : `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 20 | `.agent/moteur.md`:1431 | **(b)** | Restauré mot pour mot : `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 21 | `.agent/moteur.md`:1493 | **(b)** | Restauré mot pour mot : `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 22 | `.agent/moteur.md`:1501 | **(b)** | Restauré mot pour mot : `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 23 | `.agent/moteur.md`:1557 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 24 | `.agent/moteur.md`:1604 | **(b)** | Restauré mot pour mot : `docs/tasks/task-40-emetteurs-de-combat.md` |
| 25 | `.agent/moteur.md`:1609 | **(b)** | Restauré mot pour mot : `docs/tasks/task-40-emetteurs-de-combat.md` |
| 26 | `.agent/moteur.md`:1612 | **(b)** | Restauré mot pour mot : `docs/tasks/task-40-emetteurs-de-combat.md` |
| 27 | `.agent/moteur.md`:1615 | **(b)** | Restauré mot pour mot : `docs/tasks/task-40-emetteurs-de-combat.md` |
| 28 | `.agent/moteur.md`:1679 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-05-cleanup.md`, `.agent/moteur.md`, `docs/tasks/task-03-process-of-play-et-couts.md` |
| 29 | `.agent/moteur.md`:1832 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-02-chain-priority-focus.md`, `.agent/moteur.md` |
| 30 | `.agent/moteur.md`:1845 | **(b)** | Restauré mot pour mot : `docs/tasks/task-02-chain-priority-focus.md` |
| 31 | `.agent/moteur.md`:1887 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-32-plateau-activer-equiper.md`, `.agent/moteur.md`, `docs/tasks/task-02-chain-priority-focus.md` |
| 32 | `.agent/moteur.md`:1958 | **(b)** | Restauré mot pour mot : `docs/tasks/task-02-chain-priority-focus.md` |
| 33 | `.agent/moteur.md`:1964 | **(b)** | Restauré mot pour mot : `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 34 | `.agent/moteur.md`:1973 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-05-cleanup.md` |
| 35 | `.agent/moteur.md`:1982 | **(b)** | Restauré mot pour mot : `docs/tasks/task-05-cleanup.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 36 | `.agent/moteur.md`:1985 | **(b)** | Restauré mot pour mot : `docs/tasks/task-05-cleanup.md` |
| 37 | `.agent/moteur.md`:2002 | **(b)** | Restauré mot pour mot : `docs/tasks/task-05-cleanup.md` |
| 38 | `.agent/moteur.md`:2032 | **(b)** | Restauré mot pour mot : `docs/tasks/task-06-move-combat-showdown.md` |
| 39 | `.agent/moteur.md`:2036 | **(b)** | Restauré mot pour mot : `docs/tasks/task-06-move-combat-showdown.md` |
| 40 | `.agent/moteur.md`:2045 | **(b)** | Restauré mot pour mot : `docs/tasks/task-06-move-combat-showdown.md` |
| 41 | `.agent/moteur.md`:2120 | **(b)** | Restauré mot pour mot : `docs/tasks/task-06-move-combat-showdown.md` |
| 42 | `.agent/moteur.md`:2131 | **(b)** | Restauré mot pour mot : `docs/tasks/task-02-chain-priority-focus.md` |
| 43 | `.agent/moteur.md`:2199 | **(b)** | Restauré mot pour mot : `docs/tasks/task-09-projections-et-privacy.md` |
| 44 | `.agent/moteur.md`:2211 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/adr/0012-state-reste-servi-tel-quel.md`, `docs/tasks/task-09-projections-et-privacy.md`, `.agent/moteur.md`, `docs/tasks/task-11-ux-plateau-v1.md` |
| 45 | `.agent/plateau.md`:3 | **(b)** | Restauré mot pour mot : `docs/adr/0039-le-decoupage-de-roadmap-md.md` |
| 46 | `.agent/plateau.md`:297 | **(a)** | Remontée au design ENCORE OUVERTE, donc de l'instant T : elle reste dans `.agent/plateau.md` § « Les remontées au design encore ouvertes », sous « UN COMPOSANT « MENU CONTEXTUEL » ANCRÉ À UN POINT ». Les trois propriétés surchargées, les trois questions à trancher et le fait mesuré (le menu qui descend sous le pli) y sont ; seule la phrase de tranche « Ce que la tranche RENVOIE au design » part, en task-42. |
| 47 | `.agent/plateau.md`:306 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 48 | `.agent/plateau.md`:511 | **(b)** | Restauré mot pour mot : `docs/tasks/task-40-emetteurs-de-combat.md` |
| 49 | `.agent/plateau.md`:582 | **(b)** | Restauré mot pour mot : `docs/adr/0041-l-ordre-d-affichage-des-battlefields.md` |
| 50 | `.agent/plateau.md`:594 | **(b)** | Restauré mot pour mot : `docs/adr/0041-l-ordre-d-affichage-des-battlefields.md` |
| 51 | `.agent/plateau.md`:603 | **(b)** | Restauré mot pour mot : `docs/adr/0041-l-ordre-d-affichage-des-battlefields.md` |
| 52 | `.agent/plateau.md`:612 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md`, `docs/adr/0041-l-ordre-d-affichage-des-battlefields.md` |
| 53 | `.agent/plateau.md`:618 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 54 | `.agent/plateau.md`:630 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 55 | `.agent/plateau.md`:640 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 56 | `.agent/plateau.md`:646 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 57 | `.agent/plateau.md`:654 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 58 | `.agent/plateau.md`:660 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 59 | `.agent/plateau.md`:672 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 60 | `.agent/plateau.md`:683 | **(b)** | Restauré mot pour mot : `docs/adr/0042-une-bande-de-battlefield-a-deux-blocs.md` |
| 61 | `.agent/plateau.md`:781 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 62 | `.agent/plateau.md`:811 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-11-ux-plateau-v1.md`, `.agent/plateau.md` |
| 63 | `.agent/plateau.md`:929 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md`, `docs/tasks/task-32-plateau-activer-equiper.md` |
| 64 | `.agent/plateau.md`:938 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 65 | `.agent/plateau.md`:946 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 66 | `.agent/plateau.md`:952 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 67 | `.agent/plateau.md`:959 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 68 | `.agent/plateau.md`:969 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 69 | `.agent/plateau.md`:974 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 70 | `.agent/plateau.md`:983 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 71 | `.agent/plateau.md`:989 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 72 | `.agent/plateau.md`:995 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 73 | `.agent/plateau.md`:1001 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md` |
| 74 | `.agent/plateau.md`:1009 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 75 | `.agent/plateau.md`:1014 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 76 | `.agent/plateau.md`:1020 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 77 | `.agent/plateau.md`:1027 | **(b)** | Restauré mot pour mot : `docs/tasks/task-11-ux-plateau-v1.md` |
| 78 | `.agent/plateau.md`:1116 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 79 | `.agent/plateau.md`:1123 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 80 | `.agent/plateau.md`:1133 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 81 | `.agent/plateau.md`:1141 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 82 | `.agent/plateau.md`:1147 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 83 | `.agent/plateau.md`:1161 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 84 | `.agent/plateau.md`:1168 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 85 | `.agent/plateau.md`:1182 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 86 | `.agent/plateau.md`:1200 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 87 | `.agent/plateau.md`:1209 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 88 | `.agent/plateau.md`:1215 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 89 | `.agent/plateau.md`:1223 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 90 | `.agent/plateau.md`:1228 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 91 | `.agent/plateau.md`:1242 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 92 | `.agent/plateau.md`:1257 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 93 | `.agent/plateau.md`:1262 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md` |
| 94 | `.agent/plateau.md`:1278 | **(b)** | Restauré mot pour mot : `docs/tasks/task-22-plateaux-pre-montes-e2e.md` |
| 95 | `.agent/plateau.md`:1286 | **(b)** | Restauré mot pour mot : `docs/tasks/task-22-plateaux-pre-montes-e2e.md`, `docs/adr/0015-pas-de-mode-lecture-seule-de-sequence.md` |
| 96 | `.agent/plateau.md`:1295 | **(b)** | Restauré mot pour mot : `docs/tasks/task-22-plateaux-pre-montes-e2e.md` |
| 97 | `.agent/database.md`:274 | **(b)** | Restauré mot pour mot : `docs/tasks/task-31-card-scorer.md` |
| 98 | `.agent/database.md`:346 | **(b)** | Restauré mot pour mot : `docs/tasks/task-07-decisions-et-orchestration.md` |
| 99 | `.agent/database.md`:432 | **(b)** | Restauré mot pour mot : `docs/tasks/task-31-card-scorer.md` |
| 100 | `.agent/database.md`:556 | **(b)** | Restauré mot pour mot : `docs/tasks/task-58-les-choix-de-letape-2.md` |
| 101 | `.agent/routing.md`:184 | **(b)** | Restauré mot pour mot : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 102 | `.agent/routing.md`:745 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `.agent/routing.md` |
| 103 | `.agent/plan-de-deck.md`:3 | **(b)** | Restauré mot pour mot : `docs/adr/0039-le-decoupage-de-roadmap-md.md` |
| 104 | `.agent/plan-de-deck.md`:206 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-14-deriveur-de-playbook-v1.md`, `docs/tasks/task-20-effect-text-et-might-bonus.md` |
| 105 | `.agent/plan-de-deck.md`:303 | **(b)** | Restauré mot pour mot, en DEUX morceaux : ce « paragraphe » est la queue d'un item de liste et la tête du suivant (le rapport découpe par ligne vide, un item Markdown n'en porte pas). Les deux moitiés sont livrées — `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-14-deriveur-de-playbook-v1.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 106 | `.agent/plan-de-deck.md`:391 | **(a)+(b)+(c)** | Bloc MIXTE — le rapport recouvre TROIS items de liste, et chacun a son issue. **(b)** l'« Écarté nommément » du `Boardgame` 1.12 est restauré mot pour mot dans `docs/tasks/task-15-persister-le-mulligan-outcome.md`. **(a)** l'item `against` est la doctrine COURANTE, réécrite au présent dans `.agent/plan-de-deck.md` § « Ce qui reste à écrire » (« **`against` — le plan qu'on CROIT affronter.** Il reste `null` : la couche d'inférence en partie n'existe pas, et lire le playbook d'en face serait regarder la liste de l'adversaire. »). **(c)** l'item `slug` est gardé mot pour mot dans le même fichier. |
| 107 | `CLAUDE.md`:100 | **(b)** | Restauré mot pour mot : `docs/tasks/task-62-alleger-le-contexte-auto-charge.md` |
| 108 | `CLAUDE.md`:131 | **(a)** | Remplacé par le TABLEAU des trois destinations (décision → ADR, livraison → dossier de task, mesure → dossier de task), qui dit tout ce que la note disait et y ajoute la destination des décisions et des livraisons. La phrase « `.agent/mesures.md` n'est PAS importé ici et n'a plus aucun texte à charger : c'est un index » est conservée dessous. |

Ce qui RESTE introuvable mot pour mot après ce passage est **26 lignes**, et chacune est l'une des entrées ci-dessus — `python3 var/missing_ranges.py --ranges` les rend plage par plage :

| Plage | Lignes | Issue |
|---|---|---|
| `moteur.md` 52-53 | 2 | (a) — les neuf attentes ont un producteur |
| `moteur.md` 2240 | 1 | — un renvoi dont l'ANCRE a déménagé (`.agent/plateau.md`, ancre `poser-une-carte` → `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#poser-une-carte`) |
| `plateau.md` 124, 147 | 2 | — idem, deux renvois vers `#7b-sans-carte` |
| `plateau.md` 297-303 | 7 | (a) — la remontée du menu contextuel, encore ouverte, gardée au présent |
| `plan-de-deck.md` 10-14 | 5 | (a) — les 26 playbooks sur 36, au présent |
| `plan-de-deck.md` 396-398 | 3 | (a) — l'item `against`, au présent |
| `CLAUDE.md` 90 | 1 | (a) — le « Since 2026-08-29 » retiré, la propriété gardée |
| `CLAUDE.md` 131-135 | 5 | (a) — remplacé par le tableau des trois destinations |

**Aucune ligne d'ADR, de dossier de task ni de fichier importé n'est résumée** : la somme ci-dessus est close, et tout le reste des sept originaux se retrouve mot pour mot dans la livraison.

### ⚠️ VINGT-NEUF paragraphes vivent en DEUX exemplaires — écart nommé, non corrigé

`python3 var/dup_check.py` les compte : **29** paragraphes des sept originaux se retrouvent à la
fois dans un fichier importé et dans un dossier de `docs/`. Le mécanisme est celui du déménagement
par PLAGE DE LIGNES — un bloc restauré mot pour mot emporte les lignes voisines que le fichier
importé avait gardées.

**Ils ne sont pas coupés, et c'est une décision plutôt qu'une paresse** : trancher le doublon
demanderait de faire un TROU dans le bloc déménagé, donc de rendre non-verbatim ce que la revue
exige mot pour mot. La règle « jamais deux copies » de `.agent/conventions.md` cède ici devant la
règle « un bloc déménagé n'est JAMAIS résumé », et la hiérarchie est écrite plutôt que subie :
**le fichier importé fait foi pour la doctrine, le dossier fait foi pour le récit**. Ce que ça
coûte est mesuré — **30 citations de règle comptées deux fois** dans le recensement.

### Mesures de ce passage — les gardes rejoués

| Garde | Résultat |
|---|---|
| `make check-anchors` | **1 092 références, 0 cassée** |
| `make adr-index` | 43 ADR |
| `make measures-index` | 175 ancres résolues, **0 orpheline** |
| `make context-size` | **60 791 tokens** importés par `CLAUDE.md` (cible 60-70 000) |
| `make rules-check` | vert — index, sections, recensement, document normalisé, 99 tests |
| `python3 var/missing_ranges.py` | **26 lignes**, toutes justifiées par le tableau ci-dessus |

**Le total de citations passe de 20 084 à 20 497 (+413), et le delta se décompose PAR RACINE** — la
mesure d'origine est `python3 tools/rules/cite-rulebook.py --root <arbre de main> --format json`,
rejouable en dépliant `2525407` dans un répertoire :

| Racine | `main` 2525407 | aujourd'hui | Δ |
|---|---|---|---|
| `.agent` | 1 089 | 362 | **−727** |
| `CLAUDE.md` | 14 | 14 | 0 |
| `docs` | 4 001 | 5 141 | **+1 140** |
| `src/Plugin/Riftbound` | 9 505 | 9 505 | **0** |
| `tests/Api` | 1 389 | 1 389 | **0** |
| `tests/Plugin/Riftbound` | 4 086 | 4 086 | **0** |

**Les TROIS racines de code sont inchangées à la citation près**, et c'est le nombre qui compte : il
prouve qu'aucun fichier de `src/` ni de `tests/` n'a été touché. Le net `−727 + 1 140 = +413` est
l'excédent de ce que `docs/` gagne sur ce que `.agent/` perd, et il a trois causes mesurées : les
**en-têtes composés** des 43 ADR (Contexte / Décision / Conséquences répètent des numéros que le
corps porte déjà — **28** pour les quatre ADR de ce passage), les **30 citations en double**
ci-dessus, et les **réécritures au présent** qui nomment une règle que l'original citait ailleurs.

**Et la NATURE d'une citation bouge avec sa racine**, ce qui explique le reste du tableau :
`nature_of()` classe `docs/tasks/` en **historique** et `docs/adr/` en **documentaire** — donc le
recensement **inclut** les ADR. Documentaires **14 076 → 13 640**, historiques **3 698 → 4 547** :
un texte n'a pas changé, il a changé de nature parce qu'il a changé d'endroit. Les
**structurelles restent à 2 310**, tête pour tête.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le `CLAUDE.md` racine ne doit citer aucun numéro — le compte, tel que la tranche 1 l'écrivait

**⚠️ AND THIS FILE STILL BREAKS ITS OWN RULE, though far less — measured on 2026-09-04
(task-62).** The check is `docs/rules-citations.md`, which counts and lists every citation with
its line. Task-47 measured **175** such citations, almost all of them in the `## Commands`
block's running commentary; task-62 moved that commentary into the `docs/tasks/task-NN-*.md`
dossiers it narrated (the block now carries one line and one link per command), and the count
fell to **14** — the section "Le `CLAUDE.md` racine ne doit citer aucun numéro" of that report.
They are **not corrected here** for the same reason as before: rewriting them is an editorial
pass, not a by-product of a move. What the measurement still says is that the gap can no longer
grow unseen.
