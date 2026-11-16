# ADR 0214 — Le schéma `CardAst` de One Piece monte en 1.2 : une seule montée, les familles que le Set témoin a nommées

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok, très bien, on peut commencer l'AST de OnePiece* », après lecture de `CADRAGE-SCHEMA-1.2.md`) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/CADRAGE-SCHEMA-1.2.md` (dix fiches insérées le même jour)

## Contexte

Le Set témoin `OP-01` (fiche 5.1) n'a laissé aucun reste qui tienne à un parseur : chacun tient à une forme que le schéma
1.1 ne sait pas écrire. Raulnet a d'abord vérifié que ce schéma est celui du plugin One Piece seul (« *si le Schema est
séparé entre riftbound et OnePiece ou les futur jeux pas de soucis de monté en Version* »), puis validé le cadrage.

## Décision

Le schéma `CardAst` de One Piece monte en **1.2**, en une seule montée, sur les recommandations E4-10 à E4-19 du
cadrage ; les parseurs apprennent ensuite les familles une à une, et les Sets se mènent un par task.

## Conséquences

- Le schéma et les artefacts de Riftbound ne bougent pas : chaque jeu versionne son schéma seul (ADR 0064).
- Le palier A de E4 ne se ferme pas avant que le texte anglais de chaque Set soit couvert (⚖️ E4-9, inchangé) ; la
  montée et les tasks de Set en sont la suite, pas un palier B — « palier B » reste le lexique français.
- Les noms de champ du cadrage (`actor`, `cause`, `zone`, `any`, `event`, `Count`, `implicit`) sont des propositions :
  la fiche `1.2.1` les arrête et les écrit dans le schéma, avec la raison de tout écart.
- Les dictionnaires touchés montent chacun par leur version.
- Le suivi carte par carte demandé le même jour est l'[ADR 0215](0215-chaque-carte-one-piece-a-une-ligne-dans-un-registre-suivi-traitee-partielle-ou-non.md).

## Corps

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
| `4.3.1` | le garde de couverture **recompile** dans un dossier temporaire et entre dans `make rules-check` | `3.1.1` |
| `5.1.0` | `OP-01` rejoué sur la 1.2 : restes renommés, tests d'or relus | `3.1.1` |
| `5.1.1` … | un Set par task, dans l'ordre du sélecteur (⚖️ E4-4) : `OP-02`, `OP-03`… | `5.1.0` |

`2.3.2` et `2.4.1` ne partagent aucun fichier et peuvent tourner de front.

## Origine

`docs/tasks/one-piece/E4-compilateur/CADRAGE-SCHEMA-1.2.md`, sections `#a-trancher` et `#decoupage`, commit `4cd022b8` ;
la table du découpage y porte la fiche du garde en `4.3.1`, renumérotée `4.3.2` au moment des fiches pour laisser
`4.3.1` au registre par carte.
