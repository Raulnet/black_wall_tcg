# Le corpus de cartes One Piece — d'où il vient

Le corpus suivi (`Cards/cards.json`, le brut ; `Cards/cards.normalized.json`, le normalisé ; schémas dans
`Resources/Schema/`) est produit par `onepiece:cards:fetch` et ne se saisit jamais à la main. Ce fichier dit quelles
listes officielles il lit et ce qu'il prend à chacune.

## Trois listes, un ordre de préférence

| liste (`source` d'un Set) | adresse | langue de ses impressions | ce que le corpus en prend |
|---|---|---|---|
| `fr` | `https://fr.onepiece-cardgame.com/cardlist/` | `fr` | tout ([ADR 0182](../../../../../docs/adr/0182-la-source-des-cartes-one-piece-est-la-liste-officielle-francaise.md)) |
| `en` | `https://en.onepiece-cardgame.com/cardlist/` | `en` | les Sets que le français ne sert pas, les promos dont il ne connaît pas le numéro, les bases qu'il n'imprime pas, et la face anglaise de chaque carte ([ADR 0199](../../../../../docs/adr/0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md), [0203](../../../../../docs/adr/0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md), [0208](../../../../../docs/adr/0208-le-corpus-one-piece-porte-la-face-anglaise-de-chaque-carte.md)) |
| `asia-en` | `https://asia-en.onepiece-cardgame.com/cardlist/` | `en` | les seuls numéros qu'aucune impression française ni anglaise ne porte ([ADR 0314](../../../../../docs/adr/0314-le-corpus-one-piece-prend-a-la-liste-asia-en-les-numeros-qu-aucune-autre-ne-sert.md)) |

**Le français gagne, puis l'anglais, puis asia-en.** Une carte que les listes française et anglaise connaissent lit
son nom, son texte et ses caractéristiques en français ; un numéro qu'elles ne servent pas entre de la liste asia-en,
en anglais, dans le Set asiatique qui l'a servi (« Promotion card », « Limited Product Card »).

**Une liste n'est pas une langue** : `source` (sur un Set) dit quelle liste l'a servi, `language` (sur une carte ou
une impression) dans quelle langue elle est imprimée. Une carte asia-en est `en` : elle est lue par les mots-clefs
anglais et compilée comme toute carte anglaise.

**L'image d'une carte asia-en est celle de l'impression japonaise** : c'est ce que la liste asia-en sert. Elle est
téléchargée de l'hôte `asia-en.onepiece-cardgame.com`, l'un des trois de la liste fermée
d'`OnePieceCardImageDownloader` ([ADR 0190](../../../../../docs/adr/0190-make-db-telecharge-les-images-one-piece-en-local.md)).

## Une base que seule la liste anglaise imprime

Quand la liste française n'imprime d'un numéro qu'une parallèle (`_pN`) ou une réimpression (`_rN`), et que la liste
anglaise imprime sa base (l'identifiant sans suffixe), cette base anglaise entre, rattachée au Set français de son code
ou au Set français que sa page sans code représente ; la carte garde son texte français. Une réimpression n'est jamais
promue en base (⚖️ E1-10).

**Une carte dont la seule impression française est illisible entre par sa base anglaise**
([ADR 0315](../../../../../docs/adr/0315-une-carte-one-piece-dont-la-seule-impression-francaise-est-illisible-entre-par-sa-base-anglaise.md)) :
quand ses impressions françaises ne sont que des parallèles ou des réimpressions et que la première s'arrête sur une
valeur que le normaliseur ne lit pas, la carte est sa base anglaise, en anglais, sans ses impressions françaises ; le
refus français est publié par `onepiece:cards:fetch`, jamais corrigé ni deviné.

## Les crochets d'une page asia-en

La liste asia-en imprime parfois un mot-clef entre crochets japonais (`【On K.O.】`). Le brut garde ce que la page
imprime ; le normalisé lit `[On K.O.]` quand le contenu est un mot-clef que le dictionnaire déclare en anglais, et
`onepiece:cards:fetch` liste les impressions corrigées.

## Les commandes

```bash
# Rejouer sans réseau : les trois caches (gitignorés), le corpus suivi redonné à l'octet
php bin/console onepiece:cards:fetch --from-cache=var/onepiece/onepiece-cardlist-cache \
    --from-cache-en=var/onepiece/onepiece-cardlist-cache-en \
    --from-cache-asia-en=var/onepiece/onepiece-cardlist-cache-asia-en
# Lire la liste asia-en une fois, page par page, en reprenant sur son cache
php bin/console onepiece:cards:fetch --from-cache=… --from-cache-en=… --fetch-asia-en
```

Sans `--from-cache-en` ou sans `--from-cache-asia-en`, la partie de cette liste dans le brut suivi est reportée telle
quelle. Les mesures de la dernière récolte sont dans la [fiche 4.1.2](../../../../../docs/tasks/one-piece/E1-corpus-et-mots-clefs/4.1.2-le-corpus-recupere-les-numeros-manquants-bases-anglaises-et-liste-asia-en.md#mesures-e1-4-1-2).
