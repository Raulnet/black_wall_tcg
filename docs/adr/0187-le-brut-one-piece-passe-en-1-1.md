# ADR 0187 — Le brut One Piece passe en 1.1

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, sur la mesure de la E1/4.1, ⚖️ E1-15, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui laisse les ⚖️ d'étape à leur recommandation — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/2.1.2-le-brut-1-1-la-serie-d-une-impression-et-sa-note.md`

## Contexte

Le brut 1.0 (`src/Plugin/OnePieceCardGame/Resources/Schema/CardsRaw.schema.json`, E1/2.1.1) avait deux défauts,
mesurés par la 4.1 sur les 39 Sets de la liste officielle :

- **sept blocs étaient rapportés** « `.getInfo` présent 2 fois » : la source ajoute à quelques cartes une note
  `<div class="getInfo remarks"><h3>Notes</h3><a href='…'>Cartes Errata</a></div>`, dont la classe contient aussi
  `getInfo`, et l'extraction cherche une classe par inclusion ;
- **le brut ne disait pas de quelle page venait une impression** : le normaliseur devait retrouver le Set par le
  libellé imprimé `extension`, et 561 cartes étaient refusées parce que ce libellé ne se rapproche pas d'une option
  du sélecteur — alors que la récupération fait un appel par série et sait d'où vient chaque bloc.

## Décision

Le brut passe en **1.1** :

- le document porte sa **`version`** (`"1.1"`), ce que le `$comment` de la 1.0 annonçait pour toute montée ;
- chaque impression porte **`seriesId`**, l'identifiant de la série dont la page l'a SERVIE, en tête de ses clefs. Il
  est posé par la récolte (`OnePieceCardListHarvester`, `CardListReading::forSeries()`), jamais lu dans le HTML :
  `OnePieceCardListPage` reste pur et sans vocabulaire du jeu. Une même impression servie par deux séries est deux
  entrées du brut, une par série ; une lecture qui ne nomme pas sa série est refusée par `OnePieceCardsRaw` ;
- **`extension` est le `.getInfo` qui n'est pas `.remarks`**, inchangé dans son contenu : le libellé du produit
  imprimé ;
- chaque impression porte **`note`**, requis : `null`, ou l'objet **`{text, url}`** — le texte de l'élément
  `.remarks` sans son libellé `<h3>`, tel qu'imprimé, et le `href` de son seul lien rendu absolu contre la page (la
  règle des images). Un bloc à deux notes, ou dont la note n'a pas exactement un `<h3>` et un `a[href]`, reste
  rapporté, comme un bloc à deux extensions.

## Conséquences

- **Le rejeu du cache du 2026-11-15** lit les 3 105 blocs et n'en rapporte aucun ; les sept notes sont toutes
  « Cartes Errata » suivi d'une espace sans chasse U+200B, gardée comme tout caractère imprimé, vers cinq adresses.
- **Le normaliseur ne change pas de comportement dans cette version** : il retire `seriesId` et `note` avant de lire
  une impression, si bien que la sortie est celle de la 1.0 aux sept blocs près. C'est la 2.1.3 qui fait de la série
  le Set d'une impression (⚖️ E1-15).
- **Ce qu'un document 1.0 signifie** : un brut sans série ni note, que seul `var/onepiece-cards/` a jamais porté (la
  4.1 n'a rien suivi) ; aucun brut 1.0 n'est dans le dépôt, et le schéma 1.1 le refuse (`version` requis).

## Corps

**E1-15 — La série fait foi pour le Set d'une impression.** Tranché sur recommandation : `extension` reste dans
le brut comme libellé de produit imprimé, mais ce n'est plus lui qui rattache une impression à un Set.

## Origine

`docs/tasks/one-piece/E1-corpus-et-mots-clefs/2.1.2-le-brut-1-1-la-serie-d-une-impression-et-sa-note.md`, section ⚖️,
au commit `3b8f618e` — recopié mot pour mot ; le README de l'étape le nomme « **E1-15 — La série fait foi pour le Set
d'une impression** (mesure de la 4.1 : 561 refus sur le libellé `extension`), tranché sur recommandation, 2.1.2 et
2.1.3 ».
