# Task 236 — Le convertisseur riftbound.gg → format du dépôt, et les huit listes d'Utrecht dans le corpus

**Étape :** phase-3/E0 · **Statut :** cadrée · **Dépend de :** task-235 · **Vague :** V2

**Cadrée le 2026-11-01** (Raulnet, au merge de la 235 : « *Cadre la 236, le convertisseur riftbound.gg* »). **Première task
de l'étape E0** à prendre la forme de la 235 : en-tête ligne 3, README d'étape
[`docs/tasks/phase-3/E0-prealables/README.md`](phase-3/E0-prealables/README.md), index régénéré. La guideline la
commande en toutes lettres (§9.4, décision Raulnet 2026-11-01) : « *Il faut donc un service de conversion et d'import du
format riftbound.gg vers le format de `RiftboundDeckListParser` : résolution par `publicCode`, section déduite du type de
la carte, champion choisi = l'unité du deck principal qui porte le tag de champion de la légende.* » Affectée à
`opus-moteur` **en worktree** (elle touche `src/`). Zéro `Game/`, zéro schéma d'état, zéro ADR obligatoire — les trois ADR
de §11.2 sont une **autre** task de E0.

Le fait qui la fonde : les huit listes du top 8 d'Utrecht sont la matière des **positions de référence** de la phase 3
(Utrecht-A et Utrecht-B en scénarios à l'étape E1, Q17 à l'étape E3), et elles sont hors dépôt, dans un format que rien
ici ne lit. Tant qu'elles n'entrent pas, `riftbound:game:init --deck1="…"` ne peut pas les nommer, et l'étape E1 n'a pas
sa première position.

<a id="entree-236"></a>
## Mesure d'entrée — faite au cadrage, à rejouer en T1

Sur `.local/deck_utchect/*.txt` (huit fichiers, 605 à 857 octets) contre `cards.normalized.json` (1 409 impressions) :

| Fait mesuré | Valeur |
|---|---|
| Lignes hors sideboard par liste | **44** partout = 1 légende + 3 champs de bataille + 40 cartes de deck principal (champion compris) |
| Runes par liste | **12** partout |
| Sideboard | 8 cartes sur sept listes ; **Annie n'en a pas** (aucun en-tête `Side Board:`) |
| Codes non résolus par `publicCode` | **0** sur les huit |
| Candidats champion (unité `champion` du deck principal portant le tag de la légende) | **exactement 1** sur les huit |
| Préfixes `SET-NNN` partagés par deux impressions dans tout le corpus | **1** : `OGN-189` (`Kayn, Unleashed`, `/000` et `/298`) — **même nom**, donc la même carte (132.1, 132.3) |

Ce que le format riftbound.gg écrit, ligne à ligne : `1 Viktor - Herald of the Arcane (OGN-265)` — une quantité, un nom
`Champion - Titre` (là où le corpus écrit `Viktor, Leader` et nomme une légende par son titre seul, `Herald of the
Arcane`), un code **sans le `/total`** (`OGN-265` pour `OGN-265/298`), aucune section, et un seul en-tête possible,
`Side Board:`. Les starters s'écrivent `Annie - Dark Child - Starter (OGS-017)`.

**Le nom ne sert à rien et le code sert à tout** : la résolution se fait sur le préfixe du `publicCode` avant `/`, et
le nom imprimé dans la liste n'est jamais lu pour résoudre — il ne sert qu'au message d'un refus. C'est ce qui rend la
conversion indépendante de la graphie `-` / `,`.

<a id="fichiers-236"></a>
## Ce qui existe, `fichier:ligne`

- `Service/DeckImport/RiftboundDeckListParser.php` — le format cible : `SECTIONS`, `HEADERS` (« tels qu'imprimés »),
  `EXPORT_ORDER` (Legend, Champion, MainDeck, Battlefields, Runes, Sideboard) ; **la sortie du convertisseur s'écrit avec
  `HEADERS` et `EXPORT_ORDER`**, jamais avec des chaînes à lui.
- `Service/DeckImport/RiftboundDeckCardResolver.php` — `prime(Game)` charge le corpus avec ses classifications ;
  `resolve(name)` par nom exact puis `<champion>, <titre>` ; `#une-impression-par-nom` (la préférence d'impression, ADR
  0113). **Il n'a pas d'index par `publicCode`** : c'est ce que la T2 lui ajoute, une seconde clef sur le même `prime()`.
- `Service/DeckBuild/RiftboundGroupResolver.php` — `deduce(card)` : la section depuis le type (`legend`, `battlefield`,
  `rune` ; `unit`/`spell`/`gear` → `main`), `null` pour un token ; `isChampionUnit(card)` ; `championTags(card)`. **La
  « section déduite du type » de la guideline existe déjà ici**, et la task la réutilise au lieu d'écrire une seconde table.
- `Service/DeckBuild/RiftboundImportReview.php` — le lecteur « qui collecte au lieu de lever » du deck builder : la forme
  à copier pour un convertisseur qui rend un **rapport** et non une exception à la première ligne.
- `Service/DeckImport/RiftboundDeckImporter.php` — l'import idempotent par `(game, name, imported)`, le rapport
  `unresolved` / `printingsChanged` ; `Command/RiftboundImportDecksCommand.php` — `glob('*.txt')` sur
  `Resources/Decks/`, donc **un fichier déposé est importé par `make db` sans rien câbler**.
- `Resources/Decks/*.txt` — **38 listes**, convention de nom de fichier `snake_case` → nom du deck par
  `deckNameFromPath()` (`viktor_top_2.txt` → `Viktor Top 2`) ; légendes écrites `<tag>, <titre>` (12 formes relevées,
  `Viktor, Herald of the Arcane`, `Annie, Dark Child` pour un starter), champion dans sa propre section `Champion:`,
  `MainDeck:` à 39 ; `best_of_ivern_rqutrecht.txt` est déjà une liste d'Utrecht au format du dépôt, hors top 8.
- `resources/deck-baseline/riftbound.json` — la ligne de base **suivie**, algorithme 3.4, régénérée à 38 decks le
  2026-10-15 (décision Raulnet) ; `make deck-baseline` la réécrit, `make deck-remeasure --fail-on-drift` compare les
  chiffres publiés dans la documentation au corpus.
- `Command/RiftboundDerivePlaybookCommand.php:272` — `findBy([])` : le dériveur lit **tous** les decks ; 28 sur 38
  portent un playbook (`src/Plugin/Riftbound/.agent/plan-de-deck.md:22`, `.agent/database.md:15,38` du plugin — deux
  phrases qui changent de dénominateur).
- `tests/Plugin/Riftbound/Service/DeckImport/RiftboundDeckListParserTest.php` — lit un fichier réel de `Resources/Decks/`
  et compte les sections : le modèle du test de T1.

<a id="tranches-236"></a>
## Tranches

**T1 — le lecteur du format riftbound.gg** (V2, pur).
Livre : `Service/DeckImport/RiftboundGgDeckListReader` — `read(string): list<array{quantity, name, code, side: bool}>`,
regex `^(\d+)\s+(.+?)\s+\(([A-Z]+-\d+[a-z]?\*?)\)$`, l'en-tête `Side Board:` bascule `side`, **toute autre ligne non
vide est un refus nommé** (`InvalidDeckListException`, numéro de ligne) — une ligne avalée serait un deck à 39 ; aucune
dépendance, aucun corpus. Test : les huit fichiers réels (déposés par la T4 — en T1 le test lit des chaînes recopiées
de deux d'entre eux, Viktor et Annie, et la T4 le fait pointer sur les fichiers), 44/12/8 et 44/12/0, une ligne
malformée, un en-tête inconnu.

**T2 — le convertisseur** (V2, pur à corpus donné).
Livre : `RiftboundDeckCardResolver::resolveByCode(string $code): ?CardRiftbound` — une seconde clef construite dans le
même `prime()`, préfixe du `publicCode` avant `/`, `*` et suffixe de variante conservés tels quels ; quand plusieurs
impressions partagent le préfixe, **elles doivent porter le même nom** (132.1) et `preferred()` choisit, sinon c'est un
refus (jamais arrivé sur 1 409 cartes, et le test le pose quand même). `Service/DeckImport/RiftboundGgDeckListConverter`
— `convert(Game, string $text): RiftboundGgConversionReport` avec `text` (la liste au format du dépôt), `refusals`
(liste nommée, ligne + raison, **jamais une exception à la première**, la forme de `RiftboundImportReview`) et
`notes` (une impression résolue par code qui n'est pas celle que le nom rendrait — information, pas défaut, la stance de
`printingsChanged`). La section vient de `RiftboundGroupResolver::deduce()` ; `side: true` → `sideboard` quelle que soit
la déduction ; `deduce() === null` (token) → refus. **Le champion** : parmi les lignes `main`, les unités
`isChampionUnit()` dont `championTags()` contient le tag de la légende ; **exactement une** → une copie passe en
`Champion:`, le reste de ses copies reste en `MainDeck:` ; zéro ou deux et plus → **refus nommé** qui liste les
candidats ([⚖️ n°3](#arbitrages-236)), jamais un choix. Zéro légende ou deux → refus. **La sortie** : `HEADERS` et
`EXPORT_ORDER` du parser, une section absente n'est pas imprimée (Annie n'a pas de `Sideboard:`), les lignes d'une
section dans l'ordre du fichier source, doublons de `(carte, section)` fusionnés ; une légende s'écrit `<tag>, <titre>`
avec ` - Starter` retiré ([⚖️ n°4](#arbitrages-236)), toute autre carte sous son nom de corpus exact. **Le test
d'aller-retour est le critère** : la sortie passe `RiftboundDeckListParser::parse()` sans erreur, chaque ligne se
résout par `RiftboundDeckCardResolver::resolve()` vers une carte **de même nom** que celle du code, et les comptes sont
1/1/39/3/12 (+ sideboard). Tests : Viktor et Annie bout en bout ; un code inconnu ; un token ; zéro et deux candidats
champion (listes construites) ; un sideboard sans deck principal.

**T3 — la commande** (V4).
Livre : `riftbound:decks:convert <fichier>... --from=riftbound.gg --out=<dossier> [--name=<slug>] [--dry-run]` — `--from`
n'a qu'une valeur et la refuse autrement (la place d'un second format, jamais une détection) ; `--name` nomme le
fichier de sortie pour un seul fichier d'entrée, sinon le slug du fichier d'entrée ; `--dry-run` imprime la liste
convertie et le rapport sans écrire ; un refus rend `FAILURE` et imprime la table des refus, **rien n'est écrit pour une
liste refusée** ; les notes s'impriment en `warning`. Pas de cible `make` : un geste à la demande, pas un geste de boucle.
Test de commande : un fichier converti écrit octet pour octet ce que T2 rend ; un refus n'écrit rien.

**T4 — les huit listes dans le corpus, et ce qu'elles déplacent** (V4, mesure).
Livre : les huit `.txt` convertis dans `Resources/Decks/` sous les noms du [⚖️ n°1](#arbitrages-236), **écrits par la
commande de T3 et non à la main** (la commande qui les produit est la preuve qu'elle marche) ; le test de T1 pointe sur
eux ; `riftbound:decks:import --dry-run` rend **46 decks, 0 non résolu** ; `make db` rejoué ; `riftbound:playbook:derive`
rejoué et le nombre de listes d'Utrecht qui reçoivent un playbook publié `N/8` ([⚖️ n°5](#arbitrages-236)) ;
`make deck-baseline` régénéré **38 → 46** et le diff publié par champ (combien de distributions gagnent une valeur,
combien de quantiles bougent — la forme du 2026-10-15) ; `make deck-remeasure` rejoué, et **chaque dérive est traitée** :
le chiffre publié est réécrit là où la documentation le porte, « 28 sur 38 » compris, une phrase par fichier importé ;
`riftbound:game:measure` sur la paire par défaut (`Lux Proving Grounds` / `Garen Proving Grounds`), **identique graine par
graine** à avant (rien de cette task ne touche une partie), et **une première mesure sur une paire d'Utrecht** — le
vainqueur contre le finaliste, Azir contre Viktor, `--runs=30`, `deck_plan` des deux côtés — publiée **sans verdict** :
c'est la ligne zéro des positions de référence, pas une évaluation de l'IA.

**Ordre** : T1 → T2 → T3 → T4. Les fichiers `.local/deck_utchect/*.txt` sont lus depuis l'arbre principal (le worktree
n'a pas de `.local/`) et **ne sont ni déplacés ni supprimés** : la source reste là où Raulnet l'a déposée.

<a id="arbitrages-236"></a>
## ⚖️ — posés avec recommandation, à confirmer par Raulnet avant lancement

1. **Le nom des huit fichiers**, donc des huit decks (`deckNameFromPath()`). Les noms déposés mélangent deux graphies
   (`utrech`, `utchect`) et deux formes (`azir_wins`, `viktor_top_2`). **Recommandation :**
   `utrecht_rq_{rang}_{champion}.txt` avec `rang` ∈ `1` (Azir), `2` (Viktor), `top4` (Diana, Sett), `top8` (Annie, Darius,
   Master Yi, Rek'Sai) — `utrecht_rq_1_azir.txt` → deck « Utrecht Rq 1 Azir ». Un préfixe commun fait que les huit se
   suivent dans `/decks` et dans `INDEX`, et le rang est dans le nom parce que c'est la seule information que la liste
   ne porte pas. `best_of_ivern_rqutrecht.txt` ne change pas de nom : ce n'est pas une liste du top 8.
2. **`Resources/Decks/` ou un dossier de test** (⚖️ n°3 de la guideline). **Recommandation : `Resources/Decks/`.**
   `game:init`, `game:measure` et les scénarios de E1 nomment un deck **en base**, et seul ce dossier y entre par `make db` ;
   un dossier de test n'y serait pas. Le coût est nommé et mesuré en T4 : la ligne de base passe à 46 et le dériveur les
   lit — c'est précisément ce que la ligne de base suivie est faite pour montrer par un diff.
3. **Deux unités candidates au champion** (⚖️ n°4 de la guideline). **Recommandation : refus nommé, jamais un choix**,
   avec une option `--champion="Nom"` sur la commande qui lève le refus pour une liste donnée en nommant la carte. C'est
   la politique du plugin depuis l'origine (`.junie/agent.riftbound.json` : *missing-data → ask rather than guess*). Le
   cas n'arrive sur aucune des huit — la règle s'écrit pour X, pas pour le cas imprimé.
4. **La graphie des légendes dans la sortie** : `<tag>, <titre>` comme les 38 fichiers (`Viktor, Herald of the Arcane`,
   `Annie, Dark Child`), ou le nom de corpus exact (`Herald of the Arcane`, `Dark Child - Starter`). **Recommandation :
   la convention des 38 fichiers.** Les deux se résolvent ; une seule se relit comme les autres listes du dossier, et le
   deck builder exporte dans cette forme.
5. **Dériver les playbooks des huit** dans cette task ou à l'étape E2. **Recommandation : dans cette task**, en T4 : le
   dériveur lit tous les decks de toute façon (`findBy([])`), un `make db` suivi d'un `derive` les produirait au prochain
   passage de quelqu'un d'autre, et le dépôt préfère que ce soit cette task qui publie `N/8` et corrige « 28 sur 38 »
   plutôt que de laisser un chiffre faux dans deux fichiers importés.
6. **Régénérer la ligne de base** à 46 dans cette task, ou la laisser à 38 jusqu'à une décision à part comme le
   2026-10-15. **Recommandation : régénérer en T4**, diff publié : une ligne de base suivie qui ne correspond plus au
   corpus est exactement le défaut que son suivi dans git existe pour rendre visible, et le remesurage dit où la
   documentation bouge.
7. **Coller une liste riftbound.gg dans le deck builder** (l'écran d'import). **Recommandation : hors périmètre, nommé**,
   et c'est pour cela que le convertisseur est une fonction texte → texte à corpus donné : `RiftboundImportReview` pourra
   l'appeler avant sa propre relecture sans qu'une ligne de T2 change. Aucun JS dans une task de moteur (décision
   Raulnet, 2026-09-15).

<a id="sortie-236"></a>
## Sortie attendue

`riftbound:game:init --deck1="Utrecht Rq 1 Azir" --deck2="Utrecht Rq 2 Viktor"` monte une partie ; `/decks` montre
46 decks dont huit préfixés `Utrecht Rq` ; une liste riftbound.gg quelconque se convertit en une commande et dit
pourquoi quand elle refuse ; la ligne de base et les chiffres publiés disent 46 ; `INDEX.md` montre E0 à `2/2` tasks.

## Hors périmètre — nommé

- **Les trois ADR de §11.2** et la réécriture de `.agent/ai.md` / `PROJECT_GUIDELINES.md` §6-8 : une autre task de E0.
- **L'import en base par la commande de conversion** : convertir écrit un fichier, importer est `decks:import` — deux
  gestes, parce que le second est rejoué par `make db` et le premier ne l'est jamais.
- **Un second format d'entrée** et la détection de format ; **l'écran** du deck builder (⚖️ n°7).
- **Un slug de deck en base** (la réciproque inexacte de `deckSlugFromName()`, nommée dans le parser) : les huit noms
  recommandés n'ont que des `_`, donc le défaut connu ne les touche pas.
- **Toute évaluation** de la paire Azir / Viktor : la mesure est publiée, le verdict appartient aux étapes E3 et E5.
- **Le sideboard de 8** : importé comme les autres (`UNGROUNDED_SECTIONS`), jamais compté dans une population.

## Mesures

*À remplir par la livraison : la mesure d'entrée rejouée par les tests de T1/T2 ; `decks:import --dry-run` 38 → 46 decks,
0 non résolu, impressions changées ; `make test` avant/après (total, suite `deck`) ; playbooks dérivés `N/8` ;
`make deck-baseline` diff par champ ; `make deck-remeasure` dérives et corrections ; `game:measure` Lux/Garen graine par
graine ; `game:measure` Azir/Viktor 30 parties ; `make stan`, `make cs-check`, `make docs-check`.*

## Journal des .agent

*À remplir par la livraison : les deux phrases « 28 sur 38 » (`src/Plugin/Riftbound/.agent/plan-de-deck.md`,
`src/Plugin/Riftbound/.agent/database.md`), `Resources/Decks/CLAUDE.md` si une ligne y va, le README de E0.*
