# ADR 0207 — E4 de One Piece s'ouvre : le compilateur du texte anglais, palier A

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour le cadrage E4, tu peux écrire les fiches* », après lecture de `CADRAGE.md` réécrit par l'[ADR 0206](0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/README.md` (dix-neuf fiches cadrées le même jour)

## Contexte

`docs/tasks/one-piece/E4-compilateur/CADRAGE.md` propose le compilateur du texte de carte et neuf ⚖️ (`E4-1` →
`E4-9`). Raulnet a tranché lui-même E4-1 et E4-2 (ADR 0206 : l'anglais est la langue de référence, une carte se
compile une fois par numéro), puis valide le cadrage sans amender les sept autres recommandations. E3 n'est pas
fermée ce jour-là : il lui reste trois tasks.

## Décision

E4 s'ouvre sur son **palier A** : compiler le texte anglais de chaque numéro de carte. Les ⚖️ E4-3 à E4-9 sont pris
sur leur recommandation. Le palier B (le lexique français) se décide après, par un ADR.

## Conséquences

- **E4-3** : les artefacts sont générés et non suivis ; un fichier de couverture par Set est suivi dans git et
  bouge par un diff.
- **E4-4** : `OP-01` est le Set témoin, mené de bout en bout ; puis un Set par task, dans l'ordre du sélecteur,
  couverture publiée à chaque livraison ; aucune carte n'est écartée parce qu'elle est moins rentable.
- **E4-5** : une note explicative entre parenthèses est écartée et comptée ; une parenthèse qui n'est pas la note
  d'un mot-clef du dictionnaire est un écart à relire.
- **E4-6** : un nom de carte entre crochets, un type entre accolades ou entre guillemets sont des sélecteurs
  résolus contre le corpus ; ce que le corpus ne porte pas est une référence pendante rapportée.
- **E4-7** : le vocabulaire se relève sur le corpus avant de s'écrire ; aucun verbe n'entre sans une carte qui
  l'imprime.
- **E4-8** : chaque Set livré porte des tests d'or relus à la main ; un index des effets par famille est ce que la
  seconde vague de KPI de E3 lira.
- **E4-9** : l'étape se ferme en deux temps ; le palier A est fermé quand le texte anglais de chaque Set est couvert
  et ses comptes publiés.
- Les deux premières tasks touchent le corpus de E1 : la récolte anglaise complète, puis la face anglaise de chaque
  carte dans le corpus, par version et avec son ADR. L'affichage ne change pas.
- Les tasks de Set ne sont pas cadrées d'avance : elles s'insèrent après le Set témoin, et leur nombre dépend du
  recensement.

## Origine

`docs/tasks/one-piece/E4-compilateur/CADRAGE.md`, validé le 2026-11-16.
