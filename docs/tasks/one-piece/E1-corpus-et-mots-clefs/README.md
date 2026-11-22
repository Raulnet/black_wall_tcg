# One Piece — E1 : Corpus et mots-clefs

**Chantier :** one-piece · **Étape :** E1 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E1, [ADR 0178](../../../adr/0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> chaque carte de One Piece Card Game est une ligne `cards` + `cards_one_piece` (CTI), rattachée à son Set, importée de façon idempotente, navigable par `/cards`, et chaque mot-clef qu'elle imprime est déclaré dans un dictionnaire fermé du plugin.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `make db` importe le corpus ; `/cards?game=one_piece` filtre par les caractéristiques du jeu et par mot-clef ; `getConvertedCost()` répond pour chaque carte ; `onepiece:keywords:discover` ne trouve plus aucun mot-clef imprimé qu'aucun dictionnaire ne déclare ; la légalité se lit par format.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

**Étape rouverte le 2026-11-15** par six tasks insérées (1.2.1, 1.3.1, 2.1.5, 2.1.6, 4.1.1, 5.1.3) : ⚖️ E1-10 est
tranché par Raulnet, les Sets que la liste française ne sert pas (`OP-01` à `OP-08`, `ST-01` à `ST-14`, `EB-01`)
viennent de la liste officielle anglaise ([ADR 0199](../../../adr/0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md)). Ordre : 1.2.1 ‖ 1.3.1 ; 2.1.5 ; 2.1.6 ; 4.1.1 ‖ 5.1.3.

**Étape fermée le 2026-11-15** : 23 tasks livrées, 3 abandonnées (1.5, 5.1.1, 5.1.2 — ADR 0184). Vérification de
fermeture jouée sur `main` : suite `core` **540 tests verts** ; `make onepiece-keywords-discover` code 0 ;
`make js-e2e-full` **98 / 99** — le seul rouge est `session-drag` « les marques retombent », connu et antérieur au
chantier ; `make rules-check` vert. Le critère de sortie est tenu : `make db` importe le corpus (1 647 cartes),
`/cards` filtre par les caractéristiques du jeu et par mot-clef, le garde du vocabulaire est à zéro. Restent à
Raulnet : cocher [`VALIDATION.md`](../VALIDATION.md), saisir la liste de légalité, télécharger les images
(`make onepiece-cards-import`), et trancher ⚖️ E1-10, E1-12, E1-17.

Dix-huit tasks (quinze cadrées le 2026-11-14, trois le 2026-11-15 pour le design **Ink Panel** que Raulnet a
déposé dans `.local/design/onepiece/` : 1.5, 5.1.1, 5.1.2), cadrées par Fable. **L'import des cartes est la chaîne 0.1 → 1.2 → 2.1 → 3.1 → 4.1 →
4.4**, et la 4.4 est **la commande Symfony `onepiece:cards:import`** que Raulnet demande : la carte, son texte de
règle, ses caractéristiques et son image (2.3) ; les mots-clefs sont 1.3 → 2.2 → 4.3 ; l'écran est 5.1. L'étape commence après E0 (le dictionnaire cite le
règlement) et **par Raulnet** (0.1 : la source).

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-la-source-des-cartes-mesuree-sur-un-set.md) | La source des cartes, mesurée sur un Set | V0 |
| [0.2](0.2-ce-que-le-core-suppose-de-riftbound-pour-les-cartes.md) | Ce que le Core suppose de Riftbound pour les cartes | V0 |
| [1.1](1.1-cardonepiece-et-sa-table.md) | `CardOnePiece` et sa table | V1 |
| [1.2](1.2-le-schema-du-corpus-normalise.md) | Le schéma du corpus normalisé | V1 |
| [1.2.1](1.2.1-le-corpus-dit-la-langue-d-une-carte.md) | Le corpus dit la langue d'une carte | V1 |
| [1.3](1.3-le-dictionnaire-ferme-des-mots-clefs.md) | Le dictionnaire fermé des mots-clefs | V1 |
| [1.3.1](1.3.1-le-dictionnaire-des-mots-clefs-porte-la-forme-anglaise.md) | Le dictionnaire des mots-clefs porte la forme anglaise | V1 |
| [1.4](1.4-card-legality-porte-restreinte-et-paire-interdite.md) | `card_legality` porte « restreinte » et « paire interdite » | V1 |
| [1.6](1.6-cardcataloginterface-le-catalogue-de-cartes-d-un-jeu.md) | `CardCatalogInterface`, le catalogue de cartes d'un jeu | V1 |
| [1.5](1.5-la-couche-de-design-ink-panel-entre-dans-le-depot.md) | La couche de design Ink Panel entre dans le dépôt | V1 |
| [2.1](2.1-onepiececardnormalizer.md) | `OnePieceCardNormalizer` | V2 |
| [2.1.1](2.1.1-onepiececardlistpage-une-page-de-la-liste-officielle.md) | `OnePieceCardListPage`, une page de la liste officielle | V2 |
| [2.1.2](2.1.2-le-brut-1-1-la-serie-d-une-impression-et-sa-note.md) | Le brut 1.1, la série d'une impression et sa note | V2 |
| [2.1.3](2.1.3-le-normaliseur-tient-le-corpus-entier.md) | Le normaliseur tient le corpus entier | V2 |
| [2.1.4](2.1.4-une-reimpression-divergente-est-rattachee-et-rapportee.md) | Une réimpression divergente est rattachée et rapportée | V2 |
| [2.1.5](2.1.5-onepiececardlistpage-lit-une-page-anglaise.md) | `OnePieceCardListPage` lit une page anglaise | V2 |
| [2.1.6](2.1.6-le-normaliseur-complete-le-corpus-par-la-recolte-anglaise.md) | Le normaliseur complète le corpus par la récolte anglaise | V2 |
| [2.2](2.2-onepiecekeywordextractor.md) | `OnePieceKeywordExtractor` | V2 |
| [2.3](2.3-onepiececardimagedownloader.md) | `OnePieceCardImageDownloader` | V2 |
| [2.4](2.4-onepiececardfilter.md) | `OnePieceCardFilter` | V2 |
| [3.1](3.1-onepiececardimporter.md) | `OnePieceCardImporter` | V3 |
| [3.1.1](3.1.1-une-ligne-par-impression-et-les-sets-du-selecteur.md) | Une ligne par impression, et les Sets du sélecteur | V3 |
| [3.2](3.2-onepiececardcatalog.md) | `OnePieceCardCatalog` | V3 |
| [4.1](4.1-onepiece-cards-fetch.md) | `onepiece:cards:fetch` | V4 |
| [4.1.1](4.1.1-onepiece-cards-fetch-recolte-les-sets-absents.md) | `onepiece:cards:fetch` récolte les Sets absents | V4 |
| [4.1.2](4.1.2-le-corpus-recupere-les-numeros-manquants-bases-anglaises-et-liste-asia-en.md) | Le corpus récupère les numéros manquants : bases anglaises et liste asia-en | V4 |
| [4.1.3](4.1.3-les-deux-cartes-a-impression-francaise-illisible-et-les-crochets-d-asia-en.md) | Les deux cartes à impression française illisible, et les crochets d'asia-en | V4 |
| [4.2](4.2-onepiece-game-create.md) | `onepiece:game:create` | V4 |
| [4.3](4.3-onepiece-keywords-discover.md) | `onepiece:keywords:discover` | V4 |
| [4.4](4.4-onepiece-cards-import.md) | `onepiece:cards:import` | V4 |
| [4.5](4.5-cards-delegue-au-catalogue-du-jeu.md) | `/cards` délègue au catalogue du jeu | V4 |
| [4.5.1](4.5.1-cards-n-offre-que-les-options-du-jeu-choisi.md) | `/cards` n'offre que les options du jeu choisi | V4 |
| [5.1](5.1-cards-navigue-le-corpus-one-piece.md) | `/cards` navigue le corpus One Piece | V5 |
| [5.1.3](5.1.3-cards-dit-la-langue-d-une-carte.md) | `/cards` dit la langue d'une carte | V5 |
| [5.1.4](5.1.4-un-mot-clef-s-affiche-dans-la-langue-de-sa-carte.md) | Un mot-clef s'affiche dans la langue de sa carte | V5 |
| [5.1.1](5.1.1-la-notation-ink-panel-mots-clefs-et-couleurs.md) | La notation Ink Panel, mots-clefs et couleurs | V5 |
| [5.1.2](5.1.2-la-modale-d-apercu-de-carte-dans-la-planche.md) | La modale d'aperçu de carte dans la planche | V5 |

## Vagues

- **V0** questions ouvertes et décisions — 0.1, 0.2
- **V1** contrats — 1.1, 1.2, 1.2.1, 1.3, 1.3.1, 1.4, 1.6 ; 1.5 abandonnée (ADR 0184)
- **V2** services logiques — 2.1, 2.1.1, 2.1.2, 2.1.3, 2.1.4, 2.1.5, 2.1.6, 2.2, 2.3, 2.4
- **V3** services métier — 3.1, 3.1.1, 3.2
- **V4** exposants — 4.1, 4.1.1, 4.1.2, 4.1.3, 4.2, 4.3, 4.4, 4.5, 4.5.1
- **V5** consommateurs — 5.1, 5.1.3, 5.1.4 ; 5.1.1 et 5.1.2 abandonnées (ADR 0184)

## ⚖️ à trancher au cadrage de l'étape

Du chantier, numéros d'origine : **OP-5** (la source → 0.1), **OP-6** (la légalité → 1.4), **OP-7** (les fuites du
Core → 0.2), et la condition de **OP-4** (la langue → 0.1).

De l'étape, chacun dans sa fiche avec sa recommandation : **E1-1** la source et **E1-2** la langue (0.1, **à trancher
par Raulnet sur la mesure**) ; **E1-3** la forme du remède pour `/cards` (0.2) ; **E1-4** le nom de la table (1.1) ;
**E1-5** un mot-clef est nommé, pas compilé (1.3) ; **E1-6** qui saisit la liste de légalité (1.4) ; **E1-7** les
images sont téléchargées, hors dépôt (2.3) ; **E1-8** les bases de test (4.2) ; **E1-9** l'impression de référence
(2.3) ; **E1-12 — `Défausser` conjugué** (relevé de la 2.2) : les cartes
écrivent « défaussez », le dictionnaire ne porte que l'infinitif de l'intitulé, et la racine `défauss` ramasserait la
zone « Défausse ». Recommandation : ne rien inventer ; la 4.3 **mesure** les formes conjuguées sur le corpus réel
une fois récupéré (4.1) et Raulnet tranche sur cette liste — d'ici là seuls les mots-clefs entre crochets, `KO` et
`DON!! -X` sont reconnus. **E1-13 — Le schéma du corpus en 1.1** (relevé de la 2.1.1) : un coût ou un texte
imprimé `-` devient `null` ; recommandation prise, la 2.1 l'écrit avec son ADR. **E1-14 — La valeur d'un mot-clef en base** (relevé de la 3.1) :
`CardOnePiece::$keywords` est une liste d'identifiants, donc `[DON!! x1]` y devient `don_x` sans son 1 ; la valeur
reste dans le corpus normalisé et dans le texte. Recommandation : laisser ainsi tant que rien ne lit la valeur (un
mot-clef est nommé, pas compilé — E1-5) ; la porter demandera une version de l'entité, à décider quand `/cards`
filtrera dessus ou au compilateur (E4). **E1-15 — La série fait foi pour le Set d'une impression** (mesure de la
4.1 : 561 refus sur le libellé `extension`), tranché sur recommandation, 2.1.2 et 2.1.3. **E1-10, les chiffres** : 216
cartes dont la base n'est pas dans la source — OP01 → OP08 162, ST01 → ST14 43, EB01 8, P 11 ; **aucune carte DON!!**
n'est listée. **E1-12, les chiffres** : `défausser` 210 cartes, `défaussez` 104, `défausse` (verbe) 17, `Défaussez` 8,
`défaussées` 7, `défaussée` 3 ; la zone `Défausse` 299. **E1-3 est tranché sur recommandation** (0.2 → 1.6) : un contrat Core
taggé `CardCatalogInterface`, Riftbound restant sur le chemin par défaut. **E1-16** : la 4.5 passe avant la 4.2.
**E1-17 — Le texte qui fait foi quand une réimpression diffère** : celui de
l'impression de base, la divergence publiée (2.1.4). **E1-10, chiffres à jour après la 2.1.3** : 329 numéros dont la
base n'est pas dans la source (216 n'ont que des parallèles, 113 que des réimpressions). **E1-17, la liste à relire** (2.1.4) : 54 impressions divergentes — 30
typographiques, 8 de structure, 1 nom, **14 formules réécrites dont 2 changent le sens en apparence** (`EB03-001_p2`,
`EB04-031_p1`), 1 à relire (`EB04-061_p2`) ; le texte de base fait foi tant que Raulnet n'en décide pas autrement,
carte par carte. **E1-12, la table à trancher** (4.3, sur les 1 647 cartes normalisées) :
`défausser` 175 cartes, `défaussez` 89, `défausse` 16 (toujours « il défausse » : l'adversaire), `Défaussez` 8,
`défaussées` 7, `défaussée` 3 ; la zone `Défausse` 262, sans aucune ambiguïté mesurée (majuscule hors début de
phrase) ; `KO` hors crochets : `Mettez KO` 83, `mettez KO` 64, `mis KO` 55, `mettre KO` 9, `mettez-le KO` 3.
**Le garde du vocabulaire est à zéro** : 139 formes entre crochets non déclarées = 135 noms de carte du corpus + 4
exclusions vérifiées. **E1-11** (les épreuves de design) est sans objet ici
depuis l'ADR 0184 : il se reposera au cadrage du plateau. **E1-1 et E1-2 sont tranchés** (ADR 0182 : la liste officielle française, `fr_FR` confirmé) ; **E1-10**, les Sets
que la source ne liste pas (`OP-01` → `OP-08`, `ST-01` → `ST-14`), reste à trancher par Raulnet sur les comptes de la 4.1 — la 1.2 l'a élargi : une impression parallèle peut
être listée sans que sa carte de base le soit (`EB04-054_p1` dans OP-16).

## Hors périmètre

Toute lecture du texte d'une carte au-delà du lexique (un mot-clef est nommé, son effet n'est pas compilé) ; les
illustrations alternatives comme cartes distinctes ; les prix.
