# Task 62 — Alléger le contexte auto-chargé : le journal déménage, la doctrine reste

**Cadrée le 2026-09-03 (décision Raulnet, sur mesure), à lancer ENTRE la 58 et la 59 — une task de
DOCUMENTATION, zéro ligne de `src/`.** Modèle à trancher par Raulnet (Sonnet suffit à un
déménagement mot pour mot ; le précédent du 2026-09-02 était Opus). **Discipline de contexte** : les
fichiers à déménager sont GROS par définition — ne jamais en lire un en entier, travailler par
`grep -n "^### \|^<a id\|^\*\*"` puis `sed -n` par tranches ≤ 80 lignes, déplacer par script et
non par copier-coller à la main. **Elle attend le merge de la 58**, qui écrit dans quatre des
fichiers concernés (`moteur.md`, `routing.md`, `database.md`, `CLAUDE.md`) — la lancer avant
produirait un conflit sur chacun.

## Le fait

Le `CLAUDE.md` racine importe douze fichiers `.agent/*.md`, et cet ensemble est renvoyé au modèle
**à chaque appel d'outil**, pour chaque agent comme pour la session qui le supervise. Mesuré le
2026-09-03 sur `main` `9bd778d` :

| Fichier | Tokens par tour (≈ octets / 4) | Part de journal daté |
|---|---|---|
| `.agent/moteur.md` | 45 100 | **70 %** |
| `CLAUDE.md` racine | 35 600 | le bloc `## Commands` seul : **33 000**, dont 1 600 de commandes et **31 400 de commentaires** |
| `.agent/plateau.md` | 25 700 | **64 %** |
| `.agent/database.md` | 19 300 | 31 % (les dix-huit versions du schéma) |
| `.agent/routing.md` | 18 400 | 39 % |
| `.agent/plan-de-deck.md` | 10 000 | 49 % |
| `.agent/ai.md` | 4 000 | 67 % |
| les cinq autres | 8 500 | — |
| **Total** | **≈ 168 000** | |

L'agent de la task-58, mesuré au même moment : **387 appels d'outils**, ≈ 103 000 tokens de
résultats CUMULÉS (aucun au-dessus de 8 Ko), ≈ 400 tokens de texte émis. Son travail propre pèse
moins d'un pour cent de ce qu'on lui recharge : 387 × 168 000 ≈ **65 millions** de tokens d'entrée,
servis du cache pour l'essentiel, comptés quand même. Passer l'effort en medium n'a pas touché ce
poste, parce que ce n'est pas un poste de réflexion.

**Le précédent est le découpage du 2026-09-02** (décision Raulnet du 2026-09-01) : les 73 blocs de
remesure de `moteur.md` ont déménagé MOT POUR MOT dans `.agent/mesures.md`, non importé, consulté par
`grep` sur son ancre — 470 Ko → 176 Ko. Cette task fait la même chose une couche plus loin, sur les
sept fichiers, avec la même règle : **rien n'est résumé, reformulé ni « amélioré » en passant**. Un
journal qu'on réécrit en le déplaçant cesse d'être une mesure.

## Le critère de tri — ce qui reste, ce qui part

**Reste** (la doctrine) : un contrat (la forme d'un champ servi, une clef et sa règle), un invariant
(« *jamais deux listes* », « *une version dit ce qu'un payload peut PORTER* »), un « ne jamais », une
règle citée avec ce qu'elle décide, l'**état courant** d'une chose (la version du schéma d'aujourd'hui,
les neuf attentes et leur règle, la liste des commandes et ce que chacune fait en trois lignes), et
les tableaux « écarté / pourquoi / ce qui le débloque ».

**Part** (le journal) : tout paragraphe qui raconte UNE tranche à UNE date — « *La tranche N
(2026-…) …* », « *⚠️ … LE 2026-…* », « *✅ … DEPUIS LE …* », « *Mesuré : …* », les remesures, les
« *Deux choses valent d'être retenues* » d'une livraison, les dix-huit récits de montée de version de
`database.md` (chacun réduit à UNE ligne dans la table des versions : le numéro, la task, ce qu'un
payload plus ancien se lit), et le journal de chantier du bloc `## Commands`.

**Un bloc DOUTEUX reste en place.** Le sens sûr est de garder : déménager un paragraphe de doctrine
lui coûte d'être lu par personne, garder un paragraphe de journal coûte quelques centaines de tokens.
Le rapport nomme les blocs laissés par doute.

## Spécification

1. **Destinations, NON importées** (la stance de `mesures.md`) : un répertoire `.agent/historique/`
   avec un fichier par source — `moteur.md`, `plateau.md`, `database.md`, `routing.md`,
   `plan-de-deck.md`, `ai.md`, et `commandes.md` pour le bloc du `CLAUDE.md` racine. `mesures.md` ne
   bouge pas (il est déjà là où il doit être) ; un renvoi vers lui reste un renvoi vers lui.
2. **Déménagement MOT POUR MOT, par script** : chaque bloc déplacé est copié tel quel, ses ancres
   `<a id="…">` comprises (32 dans `moteur.md`, 20 dans `plateau.md` — **aucune ne change d'un
   caractère**), et laisse derrière lui **UNE ligne de renvoi** dans le fichier d'origine, à
   l'endroit exact : « *> Journal : [.agent/historique/plateau.md#ancre](…) — déménagé le
   2026-09-… .* ». Une ancre qui n'a pas de bloc à elle en reçoit une avant de partir.
3. **Les 22 références externes** (`src`, `docs`, `tests`, `CLAUDE.md`, `.agent`) qui citent
   `.agent/{fichier}.md#ancre` sont corrigées par `sed`, jamais à la main, et VÉRIFIÉES : un script
   `tools/docs/check_anchors.py` (Python 3 standard, sur l'hôte, la stance de `tools/rules/`) liste
   toute référence `.agent/…#ancre` du dépôt et échoue si l'ancre n'existe pas dans le fichier cité
   — il est lancé AVANT le déménagement (il doit être vert sur `main`, sinon le dire) et après.
4. **Le bloc `## Commands`** garde chaque commande et un commentaire de **trois lignes au plus** —
   ce qu'elle fait, ce qu'elle ne fait pas, où lire le reste — et pointe vers
   `.agent/historique/commandes.md` par section. Conséquence à écrire : le paragraphe « *⚠️ AND THIS
   FILE BREAKS ITS OWN RULE* » (task-47 — les citations de règles du `CLAUDE.md` racine sont TOUTES
   dans ce bloc) change de vérité : les citations partent avec le journal, le compte du recensement
   descend, et le paragraphe le dit avec le chiffre d'après plutôt que d'être supprimé.
5. **`database.md`** : la section des versions du schéma devient une TABLE (version, task, date, ce
   qu'un payload plus ancien se lit, où lire le récit) + le paragraphe de discipline qui la précède ;
   les dix-huit récits partent. Le docblock de `Boardgame::SCHEMA_VERSION` reste la source du
   raisonnement, comme la section le dit déjà.
6. **`.agent/mesures.md` et `CLAUDE.md`** : la note « *`.agent/mesures.md` existe depuis le
   2026-09-02 et n'est PAS importé* » s'élargit au répertoire `historique/`, en une phrase.
7. **Une MESURE, pas un seuil** : une cible `make context-size` (`tools/docs/context_size.py`)
   imprime les tokens par fichier importé et le total — la stance de `deck-baseline` : ce dépôt
   n'écrit pas de plafond choisi, il publie un nombre et le diff dit s'il a bougé. Le rapport de la
   task publie avant/après ; la cible reste pour les suivantes.
8. **`make rules-index` puis `make rules-check`** : le recensement des citations compte PAR FICHIER
   (task-47), donc déplacer des paragraphes qui citent des règles le déplace — régénérer, et
   vérifier que le TOTAL de citations ne bouge pas (un journal déménagé cite autant qu'avant) : c'est
   l'assertion « mot pour mot » vérifiée par un outil qui existe déjà.

### Mesures de fin

`make context-size` avant/après, par fichier et total — cible **≈ 168 000 → 80 000 à 90 000** (la
doctrine de `moteur.md` et `plateau.md` est réellement longue ; annoncer 60 000 serait un chiffre
choisi) ; `tools/docs/check_anchors.py` vert ; `make rules-check` vert avec un total de citations
inchangé ; `git diff --stat` : les fichiers importés perdent, `historique/` gagne, la somme des
lignes déplacées est publiée ; `make test SUITE=core` (les tests Twig lisent des gabarits, aucun ne
lit `.agent/`, le vérifier) ; **aucun fichier de `src/`, `public/`, `templates/`, `tests/`** dans le
diff hors `tests/` si un test d'ancres y est posé. Documentation : le dossier (« livrée », les blocs
laissés par doute), le `CLAUDE.md` racine (la note du point 6), `.agent/conventions.md` (une ligne :
un journal daté vit dans `historique/`, une doctrine dans le fichier importé — la règle pour les
tasks suivantes, sans quoi le poids remonte tranche après tranche).

## Hors périmètre — nommé

Toute RÉÉCRITURE (un paragraphe déménagé garde ses fautes) ; le `CLAUDE.md` du plugin (23 Ko, chargé
seulement sous `src/Plugin/Riftbound/`, et c'est un runbook) ; `docs/CARDAST.md` et
`docs/CLAUDE_CODE_HANDOFF.md` (non importés) ; les dossiers `docs/tasks/` ; le second levier — moins
de tours par agent — qui est une ligne dans `.claude/agents/opus-moteur.md` et pas une task.
