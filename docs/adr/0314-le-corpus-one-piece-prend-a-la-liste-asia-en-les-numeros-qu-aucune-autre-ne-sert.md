# ADR 0314 — Le corpus One Piece prend à la liste asia-en les numéros qu'aucune autre ne sert

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (deux phrases du 2026-11-22) ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/4.1.2-le-corpus-recupere-les-numeros-manquants-bases-anglaises-et-liste-asia-en.md`

## Contexte

Le corpus suivi est la liste française complétée par l'anglaise (ADR 0199, 0203, 0208). Des numéros n'y entraient
pas : des promos dont la liste française n'imprime qu'une parallèle ou une réimpression et dont l'anglaise imprime la
base, et des promos qu'aucune des deux listes ne sert — `P-040` (Kaido), que cite la FAQ officielle. Raulnet a d'abord
demandé de les prendre à la liste japonaise : « *On peut faire aussi un update pour l'import en remontant les carte
qui n'existe que ne japonais, https://www.onepiece-cardgame.com/cardlist/ . Pas besoin de stocker les cartes en
japonais uniquement les manquantes* » ; puis, le même jour : « *C'est bon j'ai trouver Kaido en Anglais, il faire
remonté aussi remonté les cartes depuis https://asia-en.onepiece-cardgame.com/cardlist/ au lien de JP, Avec Asian-en
on à l'image en JP mais le text en Anglais, l'import des Carte JP devrais être superflux* ».

## Décision

- **La liste japonaise est abandonnée** : aucune carte n'entre en japonais, la langue `ja` n'existe pas au corpus.
- **La liste anglaise asiatique (`asia-en.onepiece-cardgame.com`) est un second supplément anglais**, lu par
  `onepiece:cards:fetch --fetch-asia-en` (reprise sur `var/onepiece/onepiece-cardlist-cache-asia-en`, gitignoré) et
  rejoué par `--from-cache-asia-en`. Les fichiers suivis **n'en gardent que les numéros qu'aucune impression française
  ni anglaise ne porte** — leurs impressions et les Sets qui les ont servies (`OnePieceAsiaSupplement`) ; le reste de
  la liste reste dans le cache.
- **L'ordre de préférence d'une carte est français, puis anglais, puis asia-en.** Un numéro qu'une impression
  française ou anglaise porte, dans n'importe quel Set, est servi : asia-en ne lui ajoute rien.
- **Une liste n'est pas une langue** : une impression asia-en est `language: en` (elle est lue par les mots-clefs et
  compilée comme toute carte anglaise) ; ses Sets portent `source: asia-en`, une valeur nouvelle de la liste fermée
  des listes (`OnePieceCardListPage::PAGE_URLS`, la définition `List` des deux schémas). Une impression asia-en reste
  dans le Set asiatique qui l'a servie (⚖️ E1-15). Son image est celle de l'impression japonaise, téléchargée de
  l'hôte asia-en, ajouté à la liste fermée des hôtes d'images (ADR 0190).
- **Une base que seule la liste anglaise imprime entre** : une impression anglaise de base que la règle du français
  laisse (un Set à code qu'il sert, une page promo dont il connaît le numéro) entre quand la liste française n'imprime
  aucune base de ce numéro, rattachée au Set français de son code ou à son répondant ; la carte garde son texte
  français. Une réimpression n'est jamais promue (⚖️ E1-10, inchangé).
- **Les versions montent** : le brut passe en 1.5, le normalisé en 1.7 (une `source` de Set peut valoir `asia-en`).

## Conséquences

- Le corpus passe de 2 941 à 2 999 cartes (26 par une base anglaise, 32 par asia-en dont `P-040`) et de 4 661 à
  4 769 impressions ; aucune carte existante ne change.
- `OP03-009` et `ST13-001` restent refusées : leur seule impression française ne se lit pas (ADR 0203).
- 16 promos que seule la liste japonaise sert (`P-120`, `P-122` → `P-134`, `P-150`, `P-151`) restent hors du corpus.
- Les cartes asia-en ajoutent au registre de l'AST des restes `unnamed`, publiés dans la fiche pour une task du
  compilateur.

## Origine

Les deux phrases de Raulnet du 2026-11-22, transmises par Fable ; la mesure de la fiche 4.1.2 (`#mesures-e1-4-1-2`).
