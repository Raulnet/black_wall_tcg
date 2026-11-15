# ADR 0200 — Le corpus One Piece dit la langue d'une carte : brut 1.2, normalisé 1.4

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, par l'[ADR 0199](0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md) (« Chaque carte dit sa langue (`fr`, `en`) ») et la fiche E1/1.2.1 qui laisse l'ADR de version à l'agent — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/1.2.1-le-corpus-dit-la-langue-d-une-carte.md`

## Contexte

L'ADR 0199 fait entrer dans le corpus des cartes lues sur la liste officielle anglaise, pour les Sets que la liste
française ne sert pas ; une carte connue des deux garde son nom, son texte et ses types français. Le corpus mêlera
donc deux langues, et les types d'une carte anglaise ne s'accordent pas avec ceux d'une carte française. Ni le brut
1.1 (`Resources/Schema/CardsRaw.schema.json`, [ADR 0187](0187-le-brut-one-piece-passe-en-1-1.md)) ni le normalisé 1.3
(`Resources/Schema/Cards.schema.json`, [ADR 0192](0192-le-schema-du-corpus-one-piece-passe-en-1-3.md)) ne disaient
de quelle liste venait une impression ou un Set, et `card_one_piece` ne le disait pas d'une ligne.

## Décision

Une langue est une valeur de **`OnePieceCardLanguage`** (`Entity/`, un enum du plugin) : **`fr`** ou **`en`**.

Le **brut passe en 1.2** :

- chaque impression porte **`language`**, la langue de la liste dont la page l'a SERVIE, en deuxième clef après
  `seriesId` ; chaque Set porte **`source`**, la langue de la liste dont le sélecteur le nomme, en dernière clef ;
- les deux sont **posées par la récupération**, comme `seriesId`, jamais lues dans le HTML : `CardListSet` reçoit sa
  source de la page qui le lit (`OnePieceCardListPage::LANGUAGE`, `fr`), et `CardListReading::forSeries()` reçoit la
  série et la langue ensemble. Une lecture qui ne nomme pas sa langue est refusée par `OnePieceCardsRaw` ;
- la couche de lecture reste **sans vocabulaire du jeu** (le garde de `OnePieceCardsRawTest`) : la langue y est une
  chaîne, et le schéma la ferme par un `enum` — c'est le normaliseur qui la lit en `OnePieceCardLanguage`.

Le **normalisé passe en 1.4** :

- chaque carte porte **`language`**, après `set` : la langue de la liste dont son **impression de base** a été lue,
  quelle que soit la langue où une autre impression a été servie. Une langue hors de l'enum refuse la carte, nommée
  (`CardRefusal`, champ `language`) ;
- chaque Set porte **`source`**, recopiée du brut. Une source hors de l'enum refuse le document entier, comme un Set
  à deux libellés.

**`CardOnePiece` gagne la colonne `language`** (`VARCHAR(2)`, non nulle, `enumType: OnePieceCardLanguage`) ;
l'importeur l'écrit depuis la carte, sur chacune de ses impressions, et la compare comme tout autre champ. La
migration l'ajoute avec le défaut `fr` pour les lignes existantes — toutes lues sur la liste française — puis retire
le défaut, que le mapping ne déclare pas.

**La `source` d'un Set n'entre pas en base** : `CardSet` est une entité du Core, aucune de ses colonnes (`name`,
`originId`, `imgUrl`) ne la porte sans changement de Core, et rien ne la lit encore. Elle reste dans le corpus.

## Conséquences

- **Les deux fichiers suivis sont réécrits** (`src/Plugin/OnePieceCardGame/Cards/cards.json`,
  `cards.normalized.json`), rejoués depuis le cache par `onepiece:cards:fetch --from-cache --write` sans aucun appel
  au site : seuls `version`, `language` et `source` changent, tout en `fr` — 3 105 impressions brutes, 1 647 cartes,
  39 Sets de chaque côté.
- **L'importeur ne lit que la 1.4.** Une base importée en 1.3 reçoit `fr` de la migration et n'a rien à réécrire.
- **Ce qu'un document antérieur signifie** : un brut 1.1 ou un normalisé 1.3 a été lu sur la seule liste française ;
  ses cartes sont toutes `fr`. Seuls la fixture `tests/Plugin/OnePieceCardGame/Fixtures/cards.normalized.sample.json`
  et les deux fichiers suivis en existaient dans le dépôt ; les trois sont réécrits, et les deux schémas refusent
  l'ancienne version (`const`).
- **Rien ne lit encore une carte `en`** : la page anglaise (E1/2.1.5), la fusion des deux récoltes (2.1.6) et
  l'affichage de la langue (5.1.3) sont d'autres tasks.

## Origine

La fiche 1.2.1, livrable : « Les schémas du corpus montent d'une version (brut et normalisé, ADR par l'agent) :
chaque carte porte `language` (`fr` ou `en`) — la langue de son nom, de son texte et de ses types — et chaque Set sa
`source` (`fr` ou `en`). Les fichiers suivis sont réécrits à la nouvelle version, tout en `fr`, sans autre
changement. `CardOnePiece` gagne la colonne `language` (migration, `.agent/database.md` au présent si sa table la
décrit) et l'importeur l'écrit. »
