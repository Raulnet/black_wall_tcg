# Task 62 — Le `CLAUDE.md` et les `.agent/*.md` ne portent plus d'historique : les décisions vont en ADR, les livraisons dans leur dossier, les mesures dans `mesures.md`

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
   0012-….md)* » ou « *> Livré : task-40 T3, [dossier](…)#…* » ou « *> Mesuré : [mesures.md#ancre]* ».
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
   bloc — et rien d'autre. Les **65 fichiers** qui renvoient `mesures.md#ancre` sont corrigés par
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
