# One Piece — E4 : cadrage proposé de la montée du schéma `CardAst` en 1.2

**Chantier :** one-piece · **Étape :** E4 (palier A, en cours) · **Statut :** validé par Raulnet le 2026-11-16 ([ADR 0214](../../../adr/0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md)) · **Suit :** [`CADRAGE.md`](CADRAGE.md), [fiche 5.1](5.1-op-01-le-set-temoin.md)

Ce que le schéma de One Piece apprend à porter avant que les Sets suivants soient menés. Les recommandations ci-dessous
sont prises ; les fiches sont dans ce dossier.

## Pourquoi maintenant

<a id="pourquoi"></a>

Les vingt-trois fiches du palier A sont livrées, et le Set témoin a rendu son verdict
([`op-01.md`](../../../../src/Plugin/OnePieceCardGame/document/ast/op-01.md#restes)) : **aucun** des restes d'`OP-01`
ne tient à un défaut de parseur. Chacun tient à une forme que le schéma 1.1 ne sait pas écrire. Mener `OP-02` sur le
schéma 1.1 reviendrait à nommer une seconde fois les mêmes familles.

Le schéma est celui du plugin One Piece, lui seul
(`src/Plugin/OnePieceCardGame/Resources/Schema/CardAst.schema.json`) : le monter ne touche ni le schéma ni les
artefacts de Riftbound ([ADR 0064](../../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)). Raulnet,
2026-11-16 : « si le schéma est séparé entre Riftbound et One Piece ou les futurs jeux, pas de souci de montée en
version ».

**Correction d'une recommandation de Fable faite en conversation** : le palier A ne se ferme **pas** maintenant.
⚖️ E4-9 le dit déjà — il se ferme « quand le texte anglais de chaque Set est couvert et les comptes publiés » —, et
« palier B » désigne le lexique français, pas cette montée. La montée et les tasks de Set sont la **suite du palier
A**, insérées comme la fiche 5.1 le prévoit.

## Les familles, et ce qu'elles pèsent

<a id="familles"></a>

Comptées par la 2.4 sur les 5 164 clauses du corpus (un plafond : une clause peut en porter plusieurs), avec ce
qu'`OP-01` en imprime. Les nombres sont ceux des fiches 2.4, 2.3.1 et 5.1, pas remesurés ici.

| famille | exemple imprimé | clauses (corpus) | cartes d'`OP-01` |
|---|---|---:|---:|
| une alternative entre deux groupes ou deux actions | « K.O. … **or** return … » | 113 | — |
| un événement passé comme filtre | « that **was played** this turn », « haven't drawn … » | 113 | 1 |
| l'acteur d'un verbe ou d'une interdiction | « **Your opponent** trashes », « **you** cannot » | 105 | 12 |
| un compte comparé ou une relation entre deux cartes | « a different color **than** the returned Character » | 87 | 1 |
| ce qu'un possessif possède | « this card's **[Main] effect** » | 80 | 5 |
| une cause | « **in battle** », « **by** your opponent's **effects** » | 65 | 2 |
| « for every / for each » | « +1000 power **for every** 2 Events in your trash » | 24 | 2 |
| « the number of » | « equal to **the number of** … » | 19 | — |
| « additional » | « an **additional** +2000 power » | 16 | 1 |
| une fenêtre imprimée dans une clause | « …, **when** your opponent activates an Event » | 13 | 1 |
| « treat this card's name as » | « Also treat this card's name as [Kouzuki Oden] » | 9 | 1 |
| `or` entre deux caractéristiques (2.3.1) | « a [X] **or** a {Y} type Character » | 26 groupes | — |
| une zone objet d'un verbe (5.1) | « shuffle **your deck** » | 11 | 2 |
| l'anaphore par participe (5.1) | « **the revealed** card », « **The selected** Character » | 16 + 16 textes | 2 |

## ⚖️ à trancher

<a id="a-trancher"></a>

Numérotés à la suite de [`CADRAGE.md`](CADRAGE.md) (E4-1 → E4-9). Chaque point porte une recommandation ; les noms de
champ sont des propositions, que la fiche du schéma arrêtera.

- **E4-10 — Une montée, ou plusieurs.** Recommandation : **une seule version 1.2** qui porte toutes les familles
  ci-dessous, avec un ADR. Chaque montée fait bouger les dix fixtures, les vingt-deux tests d'or et le fichier de
  couverture ; en enchaîner cinq coûterait cinq relectures. Les parseurs, eux, apprennent les familles **une à une**,
  dans l'ordre de leur poids, chacune dans sa task.
- **E4-11 — L'acteur d'un verbe.** « Your opponent chooses 1 card », « you cannot attack ». Recommandation : un champ
  `actor` sur `Instruction`, un `Selector` de joueur ou de carte, `null` quand le texte est à l'impératif (c'est alors
  le joueur de l'effet, par la règle). La famille qui pèse le plus dans `OP-01`.
- **E4-12 — La cause.** « cannot be K.O.'d **in battle** », « **by your opponent's effects** ». Recommandation : un
  champ `cause` sur `Instruction` et sur l'événement d'une fenêtre, vocabulaire fermé dans un dictionnaire (`battle`,
  `effect`, avec le propriétaire de l'effet et un filtre sur son auteur quand il est imprimé). C'est elle qui laisse
  la famille `protection` de l'index presque vide.
- **E4-13 — La zone objet d'un verbe.** « shuffle your deck ». Recommandation : un champ `zone` sur `Instruction`
  (un `ZoneRef`), distinct de `from` / `to` qui sont des directions. Écarté : un `Selector` sans catégorie déclaré
  résolu — il se lirait « des cartes quelconques de ce deck », ce que le texte ne dit pas.
- **E4-14 — « the revealed card », « The selected Character ».** Recommandation : une **anaphore** — le `Selector`
  porte `refersTo` vers la cible de l'instruction dont le participe est le verbe (`reveal`, `choose`), comme
  « that card » aujourd'hui. Écarté : un fait passé comme filtre, qui perdrait le lien avec la carte précise. Dans le
  même mouvement, `refersTo` n'est plus exigé d'une anaphore non résolue (relevé de la 3.1 : quatre cartes).
- **E4-15 — Le fait passé comme filtre.** « a Character that was played this turn », « haven't drawn a card using
  this Leader's effect during this turn ». Recommandation : un filtre `event` qui porte un verbe du dictionnaire, une
  portée de temps (une `duration`) et `negated`. Reste distinct de E4-14 : ici aucune instruction précédente n'est
  reprise.
- **E4-16 — L'alternative.** Deux formes, deux réponses. *Entre deux caractéristiques d'un même groupe* (« a [X] or
  a {Y} type ») : un filtre `any` qui porte une liste de filtres. *Entre deux groupes ou deux actions* (« K.O. … or
  return … ») : `choices`, qui existe déjà pour « Choose one », avec un lien `or`. Recommandation : les deux.
- **E4-17 — Le pluriel nu.** « Give blue Events in your hand −1 cost » sort `quantity: null`, « All of your
  Characters » sort `all`. Recommandation : écrire `all` dans les deux cas, avec `implicit: true` sur le premier pour
  garder la trace de ce qui est imprimé. Un lecteur de l'artefact n'a pas à deviner.
- **E4-18 — Les valeurs calculées.** « for every 2 Events in your trash », « equal to the number of … »,
  « additional ». Recommandation : la valeur d'un `Modifier` ou d'une `Quantity` devient *un nombre, ou un compte* —
  un nœud `Count` (un `Selector` compté, un diviseur, un multiplicateur). « additional » est un drapeau du
  `Modifier`. « a different color than the returned Character » (la relation entre deux cartes) suit la même voie :
  un filtre dont la valeur est une référence à une autre cible.
- **E4-19 — Ce que la 1.2 laisse dehors, nommé.** Recommandation : **« treat this card's name as »** entre (un verbe
  et une `Reference` de nom, 9 clauses, forme simple). **Ce qu'un possessif possède** entre aussi (80 clauses) : la
  cible d'`activate` peut être un effet d'une carte, désigné par sa fenêtre (`[Main]`, `[Counter]`). **La règle de
  construction de deck** d'`OP01-075` reste hors du `CardAst` : elle relève de la légalité du deck
  (`deck-construction-overrides.json`). **La fenêtre imprimée dans une clause** (13 clauses, catégorie `null`) est
  reportée : elle demande de revoir comment l'assembleur catégorise un effet, pas un champ de plus.

## Découpage proposé

<a id="decoupage"></a>

Fiches insérées dans le palier A, numérotées par vague ([ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md)) ; rien n'est renuméroté.

| fiche | ce qu'elle livre | dépend de |
|---|---|---|
| `1.2.1` | `CardAst.schema.json` **1.2**, son ADR, les dictionnaires nouveaux (`causes`), les fixtures et les tests d'or réécrits à la forme 1.2 **sans qu'aucun parseur ne lise rien de plus** — les nœuds nouveaux sont permis, pas encore produits | — |
| `1.4.3` | le lexique : les formes des familles ci-dessus, et celles que la 2.3.1 a listées (`any of`, attributs, `a total of`, `currently given`, `both … and`) | `1.2.1` |
| `2.3.2` | le parseur de sélecteurs : `any`, l'anaphore par participe, le pluriel nu, le filtre `event`, la relation entre deux cartes | `1.4.3` |
| `2.4.1` | le parseur d'instructions : l'acteur, la cause, la zone objet | `1.4.3` |
| `2.4.2` | le parseur d'instructions : l'alternative entre deux actions, les valeurs calculées, « additional », « treat … name as », l'effet d'une carte | `2.4.1`, `2.3.2` |
| `3.1.1` | l'assembleur et le validateur à la forme 1.2 ; les trois rapports et le fichier de couverture remesurés | `2.4.2` |
| `4.3.1` | le **registre par carte** suivi dans git — une ligne par numéro, son état, ses restes nommés ([ADR 0215](../../../adr/0215-chaque-carte-one-piece-a-une-ligne-dans-un-registre-suivi-traitee-partielle-ou-non.md)) ; lancé de front avec la `1.2.1` | `4.3` |
| `4.3.2` | les gardes de couverture **recompilent** dans un dossier temporaire et entrent dans `make rules-check` | `4.3.1`, `3.1.1` |
| `5.1.0` | `OP-01` rejoué sur la 1.2 : restes renommés, tests d'or relus | `3.1.1` |
| `5.1.1` … | un Set par task, dans l'ordre du sélecteur (⚖️ E4-4) : `OP-02`, `OP-03`… | `5.1.0` |

`2.3.2` et `2.4.1` ne partagent aucun fichier et peuvent tourner de front.

## Ce que la montée ne promet pas

<a id="limites"></a>

- **Aucun compte.** Les 591 clauses qui portent une de ces familles sont un plafond : une clause en porte souvent
  deux, et une forme permise par le schéma n'est lue que quand son parseur l'apprend.
- **Les lectures fausses restent invisibles aux rapports.** Chaque famille ajoutée entre avec des tests d'or relus
  contre le texte anglais ; c'est le seul garde.
- **L'index des effets bouge.** `protection` et `don_return` se rempliront ; les familles sont rejouées à la `3.1.1`,
  et l'index reste généré et ignoré par git (recommandation de Fable, à confirmer).

## Hors périmètre proposé

Le lexique français (palier B) ; l'exécution des effets (E5) ; la seconde vague de KPI de deck (E3) ; toute forme
commune de schéma entre deux jeux.
