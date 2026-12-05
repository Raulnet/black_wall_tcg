# Un deck Cyberpunk TCG — ses sections et son format de liste

Le contrat de la construction de deck de ce plugin ([cyberpunk E4/1.1](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/1.1-les-sections-d-un-deck-cyberpunk-et-son-format-de-liste.md),
[ADR 0563](../../../../../docs/adr/0563-le-constructeur-de-deck-cyberpunk-l-ecran-tout-de-suite-standard-sideboard-la-carte-seule-le-constructeur-commun.md)).
Le texte d'une liste se lit par `Deck/CyberpunkDeckListParser` (task 2.1, [plus bas](#le-parseur)) et s'écrit en base
par `Service/DeckImport/CyberpunkDeckImporter` (task 3.2, [plus bas](#limporteur)) ; sa légalité est la checklist de
`Deck/CyberpunkDeckLegality` (task 3.1, [plus bas](#la-checklist-de-legalite)).

## Les sections

`DeckCard::$section` est une chaîne opaque du Core ; ce plugin y accepte les trois valeurs de
`Deck/CyberpunkDeckSection`, et aucune autre.

| Valeur | Ce qu'elle porte | Règle |
|---|---|---|
| `legends` | les trois Legends, deux jamais du même nom ; elles donnent au deck ses limites de RAM | 7.3, 7.3.1, 3.20.3 à 3.20.5 |
| `main` | le main deck : 40 à 50 cartes qui ne sont pas des Legends, au plus 3 exemplaires d'un même nom et sous-titre, chacune dans les limites de RAM de sa couleur | 7.3, 7.3.2 à 7.3.4 |
| `sideboard` | le « side deck », gardé par l'ADR 0563 | 1.7.1 |

**Le main deck est imprimé en trois sous-sections** (`Units`, `Gears`, `Programs`) : c'est une présentation par type
de carte, pas trois sections — les trois s'enregistrent `main`.

**Les six dés (7.2) ne sont pas une section** : toujours un d4, d6, d8, d10, d12 et d20, rien à construire
(ADR 0563).

### Ce que le règlement ne dit pas du sideboard

La règle 1.7.1 le nomme une seule fois (« *You "own" the pieces you bring to the game (your deck, side deck, Gig dice,
etc.)* ») et aucune autre règle ne le définit : ni sa taille, ni ce qu'il peut contenir, ni quand on s'en sert. La FAQ
officielle (révision du 9 novembre 2026) n'en dit rien non plus : `grep -i "side"` n'y trouve que « considered » et
« sides » d'un dé. Le plugin le lit donc comme **une section libre, comptée, sans contrôle de légalité propre**
(lecture A, livrée, en attente de Raulnet) : elle accepte toute carte, Legend comprise, et ses exemplaires
**s'additionnent** à ceux du main deck pour la règle 7.3.3 (lecture A de la task 2.3, livrée, en attente de Raulnet ;
[plus bas](#les-exemplaires)).

## Le format de liste

Un fichier `.txt` par deck, en UTF-8, sous `Resources/Decks/`. Le deck de référence est
[`gig_control.txt`](../../Resources/Decks/gig_control.txt), la liste « au format officiel » que Raulnet a donnée le
2026-12-05, copiée à l'octet :

```
# gig control

// Legends (3)
1 Hanako Arasaka: Daughter of the Emperor
1 Kerry Eurodyne: Axe, Attitude, Audience
1 Padre: Man of the Cross

// Units (15)
3 Corpo Security
…
// Gears (12)
// Programs (13)
```

- **Le titre** : la première ligne non vide est `# nom du deck`, et en donne le nom.
- **Un en-tête** : `// Mot (compte)`, où `Mot` est l'un des en-têtes de la table ci-dessous et le compte la somme des
  quantités qui le suivent jusqu'au prochain en-tête.
- **Une ligne de carte** : `quantité Nom: Sous-titre`, ou `quantité Nom` quand la carte n'a pas de sous-titre ; la
  quantité est un entier d'au moins 1. Aucun numéro de collection, aucun Set, aucune impression.
- **Les lignes vides** séparent les sections et ne portent rien.
- **Un commentaire** est une ligne `//` qui n'a pas la forme d'un en-tête (`// joué contre les Gigs`) : il est lu et
  ignoré. Un seul mot après `//` est toujours un en-tête, donc refusé s'il n'est pas connu (`// TODO`).

| En-tête | Section |
|---|---|
| `Legends` | `legends` |
| `Units`, `Gears`, `Programs` | `main` |
| `Sideboard` | `sideboard` |

**Un sideboard s'écrit `// Sideboard (N)`** (lecture livrée, en attente de Raulnet) : le deck de référence n'en a pas,
et aucun exemple officiel n'a été vu.

### Toléré

- la casse et les espaces autour d'un en-tête (`//legends (3)`, `// UNITS(15)`) ;
- un en-tête sans compte (`// Units`) : le compte n'est qu'un contrôle ;
- une carte du main deck sous le « mauvais » en-tête de type (un Gear sous `Units`) : les sous-sections sont une
  présentation ;
- la même carte sur deux lignes d'une même section : les quantités s'additionnent (`DeckCard` est unique par deck,
  carte et section) ;
- les espaces en fin de ligne, et la casse du nom de carte.

### Refusé

- une liste sans titre `#`, ou une ligne de carte avant le premier en-tête ;
- un en-tête inconnu (`// Eddies (5)`), ou un en-tête connu mal formé (`// Units 15`, `// Units (x)`) — les lignes de
  carte qui le suivent sont refusées aussi, jamais rangées sous l'en-tête précédent ;
- une quantité absente, nulle ou qui n'est pas un entier ;
- un nom qui ne se résout vers aucune carte du corpus (l'importeur, task 3.2) ;
- une Legend sous un en-tête du main deck, ou une carte qui n'est pas une Legend sous `Legends` : la règle 7.3 définit
  ces deux sections par le type (l'importeur, task 3.2).

**Un compte annoncé qui n'est pas la somme des quantités de son en-tête est RAPPORTÉ, pas refusé** (fiche 2.1 : « l'écart
est rapporté sans refuser la liste ») : le compte n'est qu'un contrôle.

Un refus nomme sa ligne ; il ne se répare jamais en silence.

### Le parseur

`Deck/CyberpunkDeckListParser` est un service pur : un texte → `CyberpunkDeckList` (titre, en-têtes avec compte annoncé et
compte lu, lignes de carte avec quantité, nom et sous-titre, lignes refusées avec leur numéro et
`CyberpunkDeckListRefusalReason`, lignes ignorées). **Chaque ligne du texte a exactement un sort** — lue, ignorée ou
refusée — et un test le tient sur chaque cas. Il ne lit ni la base ni le corpus : le nom reste tel qu'imprimé, et
une liste sans titre n'a pas de ligne refusée, elle est dite par un titre `null`.

## Les limites de RAM

`Deck/CyberpunkRamLimits` (task 2.2) est un service pur : la RAM de chaque Legend (`CyberpunkRam`, une couleur et un
nombre, `null` pour une Legend qui n'en imprime pas) → la limite de chacune des quatre couleurs, 0 par défaut (3.20.4),
la somme des RAM des Legends dans la couleur (3.20.5.1) ; puis, pour une carte, sa couleur et sa RAM comparées à la
limite de sa couleur (3.20.5.2) : `within`, `over`, ou **`no_ram`** pour une carte qui n'imprime pas de RAM — dite
telle, et admise par la lecture livrée en attente de Raulnet (la règle ne parle que d'une carte « *with RAM* », la FAQ
n'en dit rien). La couleur d'une RAM est celle de la carte (3.20.1.2). Le nombre de Legends n'est pas contrôlé ici :
c'est la règle 7.3, la légalité (3.1).

## Les exemplaires

`Deck/CyberpunkCopyLimit` (task 2.3) est un service pur : des lignes (`CyberpunkCopyEntry` : section, nom, sous-titre,
quantité, aucun numéro) → les manquements (`CyberpunkCopyViolation`, chacun avec sa règle).

- **7.3.3** : au plus trois exemplaires d'un même `Nom: Sous-titre`, toutes impressions confondues ; le main deck et
  le sideboard comptent ensemble (lecture A, livrée). Un même nom avec un autre sous-titre est une autre carte (3.10.2).
- **7.3.1** : pas deux Legends du même NOM, le sous-titre n'en faisant pas partie (3.9.4) — Goro Takemura, Jackie
  Welles et V ont chacun deux Legends dans le corpus ; un nom à esperluette en porte trois (3.9.3). Une Legend et une
  Unit du même nom ne se gênent pas : la règle ne parle que des Legends.
- **7.3.5** : aucune carte du corpus ni question de la FAQ n'imprime une restriction ou une exception aux règles de
  construction ; un test relit le texte de chaque carte et rougit le jour où une carte en imprime une, qui entrera
  alors dans une liste suivie du plugin.

## Un deck porte la carte, pas une impression

L'ADR 0563 : « *la carte seul par default (le FR est utiliser avec les trad)* ». Une ligne se résout **par le nom et
le sous-titre** — le nom affiché de la carte, `Nom: Sous-titre` (`display_name` du corpus), unique sur les 154 cartes
(le cadrage l'a mesuré : aucun couple nom + sous-titre n'est porté par deux cartes). La règle 7.3.3 compte d'ailleurs
les exemplaires par nom et sous-titre « *even if they have different card numbers* » : une impression n'a pas de sens
pour la construction.

`DeckCard` référence une ligne `card`, et Cyberpunk en a une **par impression** (ADR 0502). La ligne de deck
s'attache donc à **l'impression par défaut** de la carte (`CardCyberpunk::$defaultPrinting`, une par carte, anglaise,
ADR 0509) : elle désigne la carte sans ambiguïté, son `Card::$name` est exactement le nom de la liste, et le français
se montre par les traductions à l'affichage. Aucune colonne ne s'ajoute au Core.

## L'importeur

`Service/DeckImport/CyberpunkDeckImporter` (task 3.2) écrit une liste lue en un `Deck` importé (`Deck::$imported`, sans
propriétaire) et ses `DeckCard`, retrouvé par (jeu, nom, importé) — le jeu d'abord.

- **Chaque ligne se résout par `Nom: Sous-titre`**, sans la casse, vers l'impression par défaut de la carte
  (`Service/DeckImport/CyberpunkDeckCardResolver`) ; un nom qu'aucune impression par défaut du jeu ne porte, ou que
  plusieurs portent, est un refus.
- **Le type contre la section** (7.3) : une Legend sous `Units`, `Gears` ou `Programs`, ou une carte qui n'est pas une
  Legend sous `Legends`, est un refus ; le sideboard prend toute carte.
- **Un refus refuse la liste entière** : une liste sans titre ou dont le parseur a refusé une ligne, un nom inconnu ou
  ambigu, une carte hors de sa section. Rien n'est écrit, un deck existant garde sa composition, et chaque refus nomme
  sa ligne (`CyberpunkDeckImportIssueReason`, six cas). Un deck n'est jamais importé à moitié.
- **Idempotent** : une composition identique n'écrit rien (`unchanged`), une autre est remplacée en place ; la même
  carte sur deux lignes d'une section s'additionne.
- La légalité n'est pas son affaire : un deck de 39 cartes s'importe tel qu'écrit, et la checklist le dit.

## La checklist de légalité

`Deck/CyberpunkDeckLegality` (task 3.1) implémente `DeckLegalityInterface` : le Core la résout par
`DeckLegalityService` pour le jeu `cyberpunk_tcg`. Chaque ligne cite sa règle, relue dans le règlement par un test.

| Ligne (`subject`) | Règle | Ce qu'elle dit |
|---|---|---|
| `legends` | 7.3 | exactement 3 cartes sous `legends`, toutes des Legends ; accuse celles qui n'en sont pas |
| `legendNames` | 7.3.1 | pas deux Legends du même nom, le sous-titre ne comptant pas (`CyberpunkCopyLimit`) |
| `mainSize` | 7.3.2 | un main deck de 40 à 50 cartes |
| `mainLegends` | 7.3 | aucune Legend dans le main deck ; accuse celles qui y sont |
| `copies` | 7.3.3 | 3 exemplaires au plus par `Nom: Sous-titre`, le sideboard compté avec le main deck (lecture A de la 2.3) |
| `ramLimits` | 7.3.4 | les limites de RAM des Legends, couleur par couleur (3.20) ; accuse les cartes au-dessus, dit celles sans RAM (admises, lecture A de la 2.2) |
| `formatLegality` | 7.3.6 | chaque carte, toutes sections, légale dans le format demandé, **`standard` par défaut** (ADR 0563) |
| `sideboard` | — | **OPEN**, seulement quand le deck en a un : compté, non contrôlé (lecture A de la 1.1) |
| `unread` | — | **OPEN**, seulement quand une ligne n'est d'aucune section du plugin ou porte la carte d'un autre jeu |

**La légalité d'un format est celle de la source du corpus** : la colonne `card_cyberpunk.legalities`
(`CardCyberpunk::$legalities`), que l'import des cartes dérive du champ `legalities` de chaque carte et réécrit à chaque
passage, comme son coût. `legal` passe, `not-legal` rougit et accuse la carte ; une carte dont la source ne dit rien
pour ce format laisse la ligne OPEN (un format que la source ne connaît pas n'est pas « tout légal »). Ce n'est pas la
liste par format du Core, saisie à la main et qu'aucun import n'écrit : cette ligne ne la lit pas.

## La page d'un deck

`/decks/{id}` passe par le chemin commun du Core (`DeckController::show()`) et prend la main sur deux gabarits du jeu,
par le mécanisme `deck/{slug}/…` que One Piece a ouvert ; aucun contrat ni ligne du Core n'est ajouté
([cyberpunk E4/5.1](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/5.1-decks-lit-un-deck-cyberpunk.md)) :

- `templates/deck/cyberpunk_tcg/cards.html.twig` — les Legends (7.3), les **limites de RAM** couleur par couleur
  (3.20.5.1), le main deck sous les en-têtes de la liste officielle (`Units`, `Gears`, `Programs`, une autre catégorie
  en dernier sous son nom), puis le sideboard s'il y en a un (1.7.1) ; chaque groupe porte sa règle en lien vers
  `/rules`. La vue Texte est le format de liste, que `cyberpunk:decks:import` relit ;
- `templates/deck/cyberpunk_tcg/_legality_rule.html.twig` — la règle de chaque ligne de la checklist, en lien vers
  `/rules/{numéro}?game=…` ; une ligne sans règle (OPEN) garde `§20`, comme pour tout jeu.

Ce que les gabarits demandent au plugin passe par `Twig/CyberpunkDeckExtension` : `cyberpunk_ram_limits()` rend les
limites que la ligne 7.3.4 compare (`CyberpunkRamCheck::limits()`, un seul calcul pour la page et la checklist), et
`cyberpunk_main_groups()` range le main deck par type.

## Le serveur du constructeur

Le constructeur d'un deck Cyberpunk a ses services à lui, sous `Deck/Build/` (chemin B du relevé de la task 0.1,
[ADR 0564](../../../../../docs/adr/0564-le-constructeur-de-deck-a-une-base-commune-au-core-et-des-vues-assets-controleurs-et-services-dedies-par-jeu.md)) ;
ils n'écrivent aucune règle de lecture ni de légalité, ils appellent celles des sections précédentes.

- **Le catalogue** (`CyberpunkBuildCatalog`, task 3.3) — les critères de `/cards` (`Query/`), le jeu en premier filtre,
  **une carte une fois, par son impression par défaut** (`printing=all` est ignoré, une carte trouvée par une variante
  est rendue par son impression par défaut) ; une Legend n'est offerte qu'à `legends`, toute autre carte à `main` et
  `sideboard` ; chaque carte hors Legend est jugée par les limites de RAM du deck (`CyberpunkRamLimits::check()`, les
  limites de la ligne 7.3.4), admise ou refusée avec sa raison (3.20.5.2) ; une carte sans RAM est admise et dite
  `no_ram` (lecture A de la 2.2). Le refus vaut pour le main deck : le sideboard n'est pas borné par la RAM (7.3.4).
- **Les gestes** (`CyberpunkDeckMutator`, task 3.4) — ajouter, retirer, fixer la quantité d'une carte dans une
  section, vider une section ou le deck, renommer ; une ligne porte l'impression par défaut de la carte. Il ne connaît
  que les sections : il refuse une Legend hors de `legends` et une autre carte sous `legends` (7.3), un deck importé ou
  d'un autre joueur, une carte d'un autre jeu ; un quatrième exemplaire ou une quatrième Legend sont écrits, et la
  checklist les dit. Chaque geste qui change le deck fait bouger sa révision ; aucun ne flushe.
- **L'état** (`CyberpunkDeckSerializer`, task 3.5) — ce que l'écran reçoit : les trois sections, le main deck rangé
  comme sur la page d'un deck (`Deck/CyberpunkMainGroups`), les quantités, les limites de RAM, la checklist ligne par
  ligne avec sa règle, les lignes que la checklist accuse, et une version (`ETag`) qui change avec la révision ou la
  composition du deck et jamais sans.
- **La revue d'une liste collée** (`CyberpunkImportReview`, task 3.6) — la liste lue par le parseur et résolue par
  `CyberpunkDeckImporter::resolve()`, sans rien écrire : ce qui serait importé section par section, chaque refus à sa
  ligne, les écarts de compte ; le titre y est facultatif, et une Legend sous `Sideboard`, que l'import d'un fichier
  accepte, y est refusée comme le refuseraient les gestes. L'application écrit par les gestes, en remplacement ou en
  fusion, tout ou rien.
- **L'API** (task 4.2) — ces quatre services servis sous `/api/cyberpunk/decks/{id}` par deux contrôleurs de
  `src/Api/` (`CyberpunkDeckBuildController`, `CyberpunkDeckListController`) qui ne portent aucune règle : l'état et
  son `ETag` à chaque réponse, `If-Match` et `409` avec l'état, `Idempotency-Key`, l'import en `dryRun` puis
  `replace` ou `merge` — la table des routes est dans
  [la fiche](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/4.2-l-api-du-constructeur-cyberpunk.md#routes).
