# ADR 0203 — Le corpus One Piece fusionne les deux listes : le français gagne, brut 1.3, normalisé 1.5

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : l'agent de la fiche E1/2.1.6, appliquant l'[ADR 0199](0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md) sur le cadrage de Fable — à relire par Fable
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/2.1.6-le-normaliseur-complete-le-corpus-par-la-recolte-anglaise.md`

## Contexte

L'ADR 0199 décide que les Sets et les cartes que la liste française ne sert pas viennent de la liste anglaise, et que
le français gagne. La 2.1.5 sait lire une page anglaise ; il restait à dire, octet par octet, ce que le corpus suivi
prend des 25 pages anglaises en cache, et comment le brut et le normalisé le portent. L'[ADR 0202](0202-les-schemas-du-corpus-one-piece-lisent-la-liste-anglaise.md)
avait élargi le brut 1.2 et le normalisé 1.4 sans monter leur version, en laissant la montée à cette fiche, qui
réécrit les deux fichiers suivis de toute façon.

## Décision

**La règle de fusion** (`OnePieceEnglishSupplement`, appliquée par le normaliseur avant tout regroupement) :

- un Set anglais à code entre comme Set (`source: en`, son libellé anglais) **seulement si le sélecteur français ne
  sert aucun Set de ce code** (`OP-01` … `OP-08`, `ST-01` … `ST-14`, `EB-01`) ; un Set anglais dont le français sert
  le code n'apporte rien ;
- une impression anglaise dont le français imprime l'**identifiant** n'entre pas : c'est la même impression, la
  française est gardée ;
- les deux pages sans code (« Promotion card », « Other Product Card ») **n'entrent jamais comme Sets** : leurs
  impressions n'entrent que si le français ne connaît pas leur **numéro**, rattachées au Set français qui leur
  répond par son libellé (« Carte promo », « Carte d'autres produits ») ; un libellé sans code ni répondant est un
  refus ;
- **le français gagne** : une carte dont le numéro a au moins une impression française lit son nom, son texte, ses
  types et ses caractéristiques de sa base française, sinon de sa première impression française, et reste
  `language: fr` ; si sa base n'est imprimée que par la liste anglaise, cette base anglaise devient son impression
  de base (son image, son Set) et le texte reste français ; une carte que seule la liste anglaise connaît entre en
  `language: en` ;
- une impression **divergente** se compare à la référence de **sa** langue ; entre les deux langues, seules les
  caractéristiques neutres (catégorie, couleurs, attributs, puissance, coût, Vie, Contre, bloc) se comparent, lues
  chacune dans sa langue, et la différence est publiée, le français gardé ; une référence anglaise illisible ne
  refuse jamais la carte française ;
- une même impression servie sous **deux libellés de produit** (même identifiant, même image : `OP07-091_p1`) est
  **une** impression, dans la série que `PrintedSetIndex::seriesOf()` retient, avec le libellé de cette série ; les
  deux copies sont publiées au rapport.

**Les versions montent** : le brut passe en **1.3** (`supplements`, la liste anglaise, son adresse et le jour de ses
pages — `null` quand le cache rejoué ne le dit pas) et le normalisé en **1.5** (`source.supplements`, recopié du
brut) ; chacune porte aussi la correction que l'ADR 0202 avait faite à sa version précédente.

**Le rejeu** : `onepiece:cards:fetch --from-cache=… --from-cache-en=…` ne lit que les pages anglaises de la règle
(25 sur 62) et redonne les deux fichiers suivis à l'octet ; sans `--from-cache-en`, la partie anglaise du brut suivi
est reportée telle quelle. Le cache anglais pris à la main garde son sélecteur sous `_selector.html`, que
`CachedCardListPages` lit quand il n'y a pas d'`index.html`.

## Conséquences

- Le corpus suivi porte 2 941 cartes (1 948 `fr`, 993 `en`) et 4 661 impressions, dans 62 Sets (39 `fr`, 23 `en`) ;
  301 cartes françaises prennent leur base dans la liste anglaise.
- Deux cartes françaises sont refusées par leur seule impression française, qui ne se lit pas (`OP03-009_p1`,
  puissance `3 000` ; `ST13-001_p1`, une Vie `-`) : le refus est publié, jamais contourné par le texte anglais.
- Le garde des mots-clefs lit chaque carte dans sa langue et compte comme nom de carte tout nom qu'imprime une
  impression du brut, dans l'une ou l'autre langue ; deux exclusions devenues des noms du corpus sont retirées.
- Le téléchargement des images anglaises reste la fiche 4.1.1 : `OnePieceCardImageDownloader` n'accepte encore que
  l'hôte français.

## Origine

La mesure de la fiche 2.1.6 (`#mesures-e1-2-1-6`).
