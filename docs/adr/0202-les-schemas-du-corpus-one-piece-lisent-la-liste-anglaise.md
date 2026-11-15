# ADR 0202 — Les schémas du corpus One Piece lisent la liste anglaise : une note à plusieurs liens, l'intitulé `[Trigger]`

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : l'agent de la fiche E1/2.1.5, sur la mesure des 25 pages anglaises en cache — à relire par Fable
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/2.1.5-onepiececardlistpage-lit-une-page-anglaise.md`

## Contexte

L'[ADR 0200](0200-le-corpus-one-piece-dit-la-langue-d-une-carte.md) fait porter `language: en` au brut 1.2 et au
normalisé 1.4, pour les cartes que la liste anglaise apporte ([ADR 0199](0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md)).
Lire les 25 pages anglaises (2 120 blocs) montre deux choses qu'aucun des deux schémas ne pouvait porter :

- **cinq blocs impriment une note à deux liens** (`ST04-001`, `OP01-016`, `OP01-016_p1`, `OP01-051`,
  `OP01-051_p1` : `Errata Card<br>Errata Card`, deux ancres d'errata différentes). Le brut 1.2 dit `note: {text,
  url}`, « le `href` de son seul lien » ; `OnePieceCardListPage` rapportait ces blocs, et `OnePieceCardsRaw` refuse
  toute lecture qui en rapporte un — la page OP-01 entière ne s'écrivait pas ;
- **l'intitulé du déclenchement est `[Trigger]`** sur 388 blocs. Le normalisé 1.4 exige `^\[Déclenchement\]` en tête
  de `triggerText` : une carte `en` à déclenchement, que la 1.4 annonce pourtant, n'y était pas représentable.

La liste française n'imprime ni l'une ni l'autre forme.

## Décision

**Les deux schémas sont corrigés à leur version, sans la monter** :

- le brut **1.2** gagne `note.otherUrls`, facultative : les `href` des liens qui suivent le premier, dans l'ordre,
  rendus absolus ; `url` reste le premier. La clef est **absente** d'une note d'un seul lien (`CardListNote::toArray()`) ;
- le normalisé **1.4** admet `^\[(Déclenchement|Trigger)\]` : l'intitulé dans la langue de la carte, gardé tel
  qu'imprimé.

**Pourquoi pas une version** : une version dit ce qu'un document peut porter, et ces deux corrections n'ajoutent rien
à un document qui existe. Aucun document écrit ne contient une note à deux liens ni une carte `en` : le brut et le
normalisé suivis (`Cards/cards.json`, `cards.normalized.json`), la fixture du normalisé et les fixtures de pages sont
les mêmes octets, et restent valides. Monter la version aurait réécrit les deux fichiers suivis pour la seule ligne
`version`, ce que la fiche exclut (la fusion des deux récoltes est la 2.1.6). Les deux défauts sont ceux de la 1.2.1,
qui a ouvert `en` sans avoir encore lu une page anglaise.

## Conséquences

- Les 25 pages anglaises se lisent sans un bloc rapporté, et le brut qu'elles donnent valide la 1.2.
- Un bloc anglais isolé se normalise en une carte `en` valide contre la 1.4, déclenchement compris.
- Si Fable préfère une version, c'est la 1.3 du brut et la 1.5 du normalisé, et les deux fichiers suivis réécrits
  à la 2.1.6, qui les réécrit de toute façon.

## Origine

La mesure de la fiche 2.1.5 (`#mesures-e1-2-1-5`) : « les 25 pages du cache se lisent sans refus ».
