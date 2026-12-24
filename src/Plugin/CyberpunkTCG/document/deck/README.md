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
| `sideboard` | le « side deck », gardé par l'ADR 0563 : de 0 à 7 cartes qui ne sont pas des Legends (ADR 0566, ADR 0570) | 1.7.1 |

**Le main deck est imprimé en trois sous-sections** (`Units`, `Gears`, `Programs`) : c'est une présentation par type
de carte, pas trois sections — les trois s'enregistrent `main`.

**Les six dés (7.2) ne sont pas une section** : toujours un d4, d6, d8, d10, d12 et d20, rien à construire
(ADR 0563).

### Ce que le règlement ne dit pas du sideboard

La règle 1.7.1 le nomme une seule fois (« *You "own" the pieces you bring to the game (your deck, side deck, Gig dice,
etc.)* ») et aucune autre règle ne le définit : ni sa taille, ni ce qu'il peut contenir, ni quand on s'en sert. La FAQ
officielle (révision du 9 novembre 2026) n'en dit rien non plus : `grep -i "side"` n'y trouve que « considered » et
« sides » d'un dé. Ce que le plugin en fait vient donc des décisions de Raulnet : le sideboard contient **de 0 à 7
cartes** ([ADR 0570](../../../../../docs/adr/0570-le-sideboard-d-un-deck-cyberpunk-contient-de-0-a-7-cartes.md)),
**aucune Legend** — des Units, des Gears et des Programs
([ADR 0566](../../../../../docs/adr/0566-une-legend-n-entre-pas-au-sideboard-d-un-deck-cyberpunk.md)) —, et ses
exemplaires **s'additionnent** à ceux du main deck pour la règle 7.3.3
([ADR 0569](../../../../../docs/adr/0569-les-trois-exemplaires-se-comptent-sur-le-main-deck-et-le-sideboard-reunis.md),
[plus bas](#les-exemplaires)).

## Le format de liste

Un fichier `.txt` par deck, en UTF-8, sous `Resources/Decks/`. Le deck de référence est
[`gig_control_ggy.txt`](../../Resources/Decks/gig_control_ggy.txt), la liste « au format officiel » que Raulnet a donnée le
2026-12-05, copiée à l'octet, son titre seul complété du code de ses domaines ; sept autres listes, chacune avec un sideboard de 7 cartes, forment avec elle le pool de
decks de référence ([la fiche 4.3](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/4.3-le-pool-de-decks-de-reference.md)) :

```
# gig control GGY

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
  ces deux sections par le type (l'importeur, task 3.2) ; une Legend sous `Sideboard` (ADR 0566).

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
telle, et **refusée** comme `over` : ce sont des cartes promo inutilisables (Guts, et les Legends David Martinez et
Rebecca — [ADR 0571](../../../../../docs/adr/0571-une-carte-sans-ram-est-refusee-ce-sont-des-promos-inutilisables.md) ;
la règle ne parle que d'une carte « *with RAM* », la FAQ n'en dit rien). La couleur d'une RAM est celle de la carte (3.20.1.2). Le nombre de Legends n'est pas contrôlé ici :
c'est la règle 7.3, la légalité (3.1).

## Les exemplaires

`Deck/CyberpunkCopyLimit` (task 2.3) est un service pur : des lignes (`CyberpunkCopyEntry` : section, nom, sous-titre,
quantité, aucun numéro) → les manquements (`CyberpunkCopyViolation`, chacun avec sa règle).

- **7.3.3** : au plus trois exemplaires d'un même `Nom: Sous-titre`, toutes impressions confondues ; le main deck et
  le sideboard comptent ensemble (ADR 0569). Un même nom avec un autre sous-titre est une autre carte (3.10.2).
- **7.3.1** : pas deux Legends du même NOM, le sous-titre n'en faisant pas partie (3.9.4) — Goro Takemura, Jackie
  Welles et V ont chacun deux Legends dans le corpus ; un nom à esperluette en porte trois (3.9.3). Une Legend et une
  Unit du même nom ne se gênent pas : la règle ne parle que des Legends.
- **7.3.5** : aucune carte du corpus ni question de la FAQ n'imprime une restriction ou une exception aux règles de
  construction ; un test relit le texte de chaque carte et rougit le jour où une carte en imprime une, qui entrera
  alors dans une liste suivie du plugin.

## Un deck porte la carte, pas une impression

L'ADR 0563 : « *la carte seul par default (le FR est utiliser avec les trad)* ». Une ligne se résout **par le nom et
le sous-titre** — le nom affiché de la carte, `Nom: Sous-titre` (`display_name` du corpus), unique sur les 156 cartes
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
  Legend sous `Legends`, est un refus ; une Legend sous `Sideboard` aussi (ADR 0566), comme le refusent les gestes.
- **Un refus refuse la liste entière** : une liste sans titre ou dont le parseur a refusé une ligne, un nom inconnu ou
  ambigu, une carte hors de sa section. Rien n'est écrit, un deck existant garde sa composition, et chaque refus nomme
  sa ligne (`CyberpunkDeckImportIssueReason`, sept cas). Un deck n'est jamais importé à moitié.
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
| `copies` | 7.3.3 | 3 exemplaires au plus par `Nom: Sous-titre`, le sideboard compté avec le main deck (ADR 0569) |
| `ramLimits` | 7.3.4 | les limites de RAM des Legends, couleur par couleur (3.20) ; accuse les cartes du main deck au-dessus, et toute carte sans RAM, quelle que soit sa section (ADR 0571) |
| `formatLegality` | 7.3.6 | chaque carte, toutes sections, légale dans le format demandé, **`standard` par défaut** (ADR 0563) : ni dite non légale par la source, ni interdite ou restreinte au-delà de ses exemplaires par la liste saisie à la main (ADR 0568) |
| `sideboard` | 1.7.1 | seulement quand le deck en a un : de 0 à 7 cartes (ADR 0570), rouge au-delà |
| `unread` | — | **OPEN**, seulement quand une ligne n'est d'aucune section du plugin ou porte la carte d'un autre jeu |

**La légalité d'un format est celle de la source du corpus** : la colonne `card_cyberpunk.legalities`
(`CardCyberpunk::$legalities`), que l'import des cartes dérive du champ `legalities` de chaque carte et réécrit à chaque
passage, comme son coût. `legal` passe, `not-legal` rougit et accuse la carte ; une carte dont la source ne dit rien
pour ce format laisse la ligne OPEN (un format que la source ne connaît pas n'est pas « tout légal »). Les deux cartes
de Burn Bright, Wired Reaver et Zhuo: Maine's Answer, sont `not-legal` en `standard` et en `sealed` pour la source :
c'est elle qui les refuse aujourd'hui, la liste saisie à la main ne portant aucune ligne pour elles
([la fiche](../../../../../docs/tasks/cyberpunk/E1-corpus/1.7-les-deux-cartes-de-burn-bright-entrent-au-corpus-refusees-par-la-source.md#livree-cyberpunk-e1-1-7)).

**La ligne lit aussi la liste saisie à la main** ([ADR 0568](../../../../../docs/adr/0568-la-ligne-format-de-la-checklist-cyberpunk-lit-la-source-et-l-interdiction-saisie-a-la-main.md)),
par `CardLegalityResolver` du Core pour le jeu du deck et ce format : les lignes `card_legality` du format, ou le
drapeau `Card::$banned` quand le format n'en a aucune. Une carte bannie rougit la ligne ; une carte restreinte la
rougit quand le deck en porte plus d'exemplaires que la liste n'en permet, toutes sections comptées. La comparaison se
fait sur la carte que le deck porte, son impression par défaut. Le libellé, en anglais comme toute la checklist
([ADR 0641](../../../../../docs/adr/0641-la-checklist-de-legalite-d-un-deck-cyberpunk-passe-en-anglais.md)), dit d'où
vient chaque refus (« according to the corpus source », « by the hand-curated list », et laquelle). Aucun importeur n'écrit cette liste.

<a id="les-decks-de-la-communaute"></a>
## Les decks de la communauté

`cyberpunk:decks:fetch` lit la liste publique de la source du corpus (netdeck.gg), puis chaque deck, et écrit une liste
par deck sous `Resources/Decks/community/`. **Les neuf listes de référence n'en sont pas changées** : tout ce qui les
énumère lit `Resources/Decks/*.txt` et ne descend pas dans un sous-dossier. `make db` n'importe pas ce dossier ;
`cyberpunk:decks:import --community` le fait, et refuse une liste qui porterait le nom d'une liste de référence.
`make deck-analyse` et `make deck-baseline` lisent **tous** les decks importés de la base : après cet import, ils
comptent aussi ceux-là, et la ligne de base suivie bougerait.

- **Les plus aimés d'abord** : `--sort` vaut `liked` par défaut, `recent` rend les derniers mis à jour ; toute autre
  valeur est refusée avant la première requête, et le cache garde les pages de chaque tri à part. Les listes suivies
  viennent des 24 premières de `liked` au 2026-12-24.
- **Un deck est retrouvé par son UUID**, écrit en tête de sa liste avec la date `updated_at` de la source
  (`// Deck: …`, `// Updated: …`), jamais par son nom de fichier. Une date plus récente à la source réécrit la liste en
  place, et la renomme quand le slug a changé ; la même date ne touche rien.
- **Le fichier porte le slug puis le code de ses domaines** ([ci-dessous](#le-code-de-domaines)), les huit premiers
  caractères de l'UUID entre les deux quand un autre deck tient déjà ce nom ; le titre suit la même règle, l'import en
  base retrouvant un deck par son nom.
- **Un deck identique à une liste présente est refusé**, carte pour carte et quantité pour quantité dans chaque zone,
  que cette liste soit de référence ou de la communauté : le rapport nomme la liste. Vingt listes sont suivies.
- **Aucun auteur n'est écrit ni affiché** : son nom reste privé, même public à la source. Un deck dont le nom ou le slug
  contient celui de son auteur est refusé ; seul le cache, ignoré par git, garde la réponse brute.
- **N'est écrit qu'un deck valide** : valide selon la source, au format `standard`, chaque carte connue du corpus suivi,
  la liste relue par le parseur et chaque ligne de la checklist passée, sans base — la liste d'interdictions saisie à la
  main n'est donc lue qu'à l'import. Les autres sont rapportés avec leur raison.
- **Rien n'est effacé** : un deck supprimé à la source, ou refusé depuis, garde la liste qu'il avait.

<a id="le-code-de-domaines"></a>
## Le code de domaines d'une liste

Chaque liste suivie, de référence ou de la communauté, porte dans son nom de fichier et dans son titre les couleurs de
ses trois Legends, une lettre par Legend (`r`, `g`, `b`, `y`) : la couleur en double d'abord, puis l'autre (`yyr`,
`bbg`) ; trois couleurs différentes par ordre alphabétique ; une seule couleur, trois fois sa lettre (`bbb`).

- **Il se calcule et ne se saisit pas** : `Service/DeckHarvest/CyberpunkListDomains` lit les couleurs dans le corpus,
  `Deck/CyberpunkDomainCode` rend le code et le met dans un nom.
- **Il est un mot entier du nom, où qu'il soit**, et ne s'ajoute que s'il manque : `yyr_river` le porte déjà.
- **Le nom d'une liste de référence fixe des graines** : la graine d'une partie mesurée est le rang de ses deux listes
  dans l'ordre des noms de fichier. Renommer une liste de façon à changer son rang change donc des parties, à
  régénérer avec tout ce qui les cite.
- `CyberpunkListDomainsTest` échoue quand une liste suivie ne porte pas son code, ou quand deux listes ont les mêmes
  cartes.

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
  limites de la ligne 7.3.4), admise ou refusée avec sa raison (3.20.5.2) ; une carte sans RAM, Legend comprise, est
  refusée avec sa raison propre (ADR 0571). Le refus « au-dessus de la limite » vaut pour le main deck : le sideboard
  n'est pas borné par la RAM (7.3.4).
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
  ligne, les écarts de compte ; le titre y est facultatif. L'application écrit par les gestes, en remplacement ou en
  fusion, tout ou rien.
- **L'API** (task 4.2) — ces quatre services servis sous `/api/cyberpunk/decks/{id}` par deux contrôleurs de
  `src/Api/` (`CyberpunkDeckBuildController`, `CyberpunkDeckListController`) qui ne portent aucune règle : l'état et
  son `ETag` à chaque réponse, `If-Match` et `409` avec l'état, `Idempotency-Key`, l'import en `dryRun` puis
  `replace` ou `merge` — la table des routes est dans
  [la fiche](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/4.2-l-api-du-constructeur-cyberpunk.md#routes).

## L'écran du constructeur

`Deck/CyberpunkDeckBuilder` implémente `DeckBuilderInterface` du Core : `POST /decks/new`, le jeu courant étant
Cyberpunk, crée un deck de ce jeu par la route commune, et `/decks/{id}/build` rend
`templates/deck/cyberpunk_tcg/build.html.twig`, une coque que le module `public/js/deckbuilder-cyberpunk/` remplit
depuis [l'API](#le-serveur-du-constructeur) ([cyberpunk E4/5.2](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/5.2-l-ecran-du-constructeur-cyberpunk.md)).

- **Le catalogue** se filtre par la barre de `/cards` (`card/cyberpunk_tcg/_filters.html.twig`, sélecteurs multiples),
  incluse avec `builder: true` : sans « Printings », « Reset » remet le formulaire à vide, et ses champs sont les
  paramètres de `…/catalog`. Une carte que la RAM du deck refuse, ou qui n'imprime pas de RAM, est **montrée refusée**
  avec la raison que le serveur donne, et reste offerte : l'ajouter est écrit, la checklist rougit (ADR 0567).
- **Le deck** : les limites de RAM couleur par couleur, les trois sections avec `compte / bornes` servis (rouge quand
  une ligne de la checklist de la section échoue), le main deck par type, `−` et `+` par ligne, la ligne que la
  checklist accuse marquée ; la checklist, chaque règle en lien vers `/rules`. Renommer en place, vider après une
  confirmation qui énumère ce qui part.
- **Importer une liste** ([cyberpunk E4/5.3](../../../../../docs/tasks/cyberpunk/E4-construction-de-deck/5.3-l-import-d-une-liste-a-l-ecran.md)) :
  la liste collée au format officiel est revue par le serveur sans rien écrire — ce qui entre section par section,
  chaque ligne refusée avec sa raison, les écarts de compte —, puis appliquée en « Replace » ou « Merge » ; les deux
  boutons ne s'ouvrent que sur une revue que le serveur dit applicable, et se referment dès que le texte change.
- **Le module rend et envoie, il ne décide rien** : chaque geste est une requête dont la réponse — l'état complet —
  est rendue à nouveau, avec `If-Match` (l'`ETag` du dernier état) et une `Idempotency-Key` ; un `409` rend l'état
  courant. Il importe `dom.js`, `toast.js` et `confirm.js` du constructeur par défaut, qui ne nomment aucun jeu.
- **Le tiroir « Analysis »** ([cyberpunk E5/5.1](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.1-le-tiroir-d-analyse-du-constructeur-cyberpunk.md)) :
  ouvert, il relit l'analyse stockée (`GET …/analysis`) ; « Analyse » la rejoue avec la révision que l'écran tient. Un
  onglet par famille, dessiné à son ouverture ; un sélecteur de siège commun ; chaque valeur telle que servie, suivie de
  son rang et de son dénominateur, les règles et hypothèses de chaque KPI dépliables. Une analyse périmée reste montrée
  sous son bandeau ; un refus est la phrase du serveur. Un onglet s'ajoute par une entrée de `ANALYSIS_TABS`
  (`analysistabs.js`).
- **L'onglet « Interactions »** ([cyberpunk E5/5.4](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.4-l-onglet-interactions-du-tiroir-d-analyse.md#livree-cyberpunk-e5-5-4)) :
  le graphe de `GET …/interactions`, relu à chaque ouverture de l'onglet et après chaque écriture du deck s'il est
  affiché, présent même sans analyse stockée. Un SVG en trois colonnes (fournisseurs, clefs, demandeurs), sans
  bibliothèque ; les cartes qui changent un Gig et les fournisseurs d'une clef au-delà de `FOLD_THRESHOLD` (6) repliés
  en un nœud qui porte le compte servi et se déplie au clic ; clic droit pour isoler, Échap ou le fond pour revenir ;
  la même information en liste, puis les demandes hors du dessin (`self_contained`, `unread`).
