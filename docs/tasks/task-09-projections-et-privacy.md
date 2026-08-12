# Task 09 — Projections et Privacy

**Transversale. La décision ⚖️ sur le snapshot brut se prend AVANT tout nouvel écran —
chaque lecture de `state` ajoutée d'ici là rendra la correction plus coûteuse.**

## Objectif

Ce qu'un siège voit est exactement ce que les règles l'autorisent à voir (RFT-GAME-022),
pour les quatre publics de §70 : chaque joueur, le spectateur, le replay. La Privacy
cesse d'être vraie « sauf par les outils de développement ».

## Références

- Guideline §12 (Privacy des zones : la Hand est privée, son compte public, l'ordre des
  decks secret), §70 (Full Snapshot vs vues), RFT-GAME-022/023.
- `.agent/roadmap.md` § « Le masquage s'arrête à `projection` » : la question est posée,
  trois pistes nommées, aucune tranchée ; la Base a fait le chemin inverse le 2026-08-11
  et montre à quoi ressemble une rangée qui passe de `state` à `projection`.

## Existant

| Quoi | Verdict |
|---|---|
| `RiftboundSessionProjection` (awaiting, legalActions, hand du regardeur, base runes/permanents) | **Conserver, étendre** : chaque tranche de 02→06 y ajoute ce que son écran doit voir (chain, combat, showdown, bande 310). |
| `GET .../state` servant `state` brut à côté de `projection` | **Mettre à jour selon la décision ⚖️** — c'est le cœur de la tâche. |
| `session-play.js` lisant encore `state` pour le plateau | **Refaire** rangée par rangée, comme la Base — la projection sert la classification, le module cesse de lire `state`. |
| `MulliganView` (masquage structurel côté IA) | **Conserver** — le versant IA est traité en task-07 §3 ; même règle, deux frontières. |

## Spécification

### 1. ⚖️ Trancher l'accès au snapshot brut — la décision, d'abord

Les trois pistes de la roadmap, avec leur coût réel, à présenter à Raulnet :

| Piste | Coût |
|---|---|
| (a) `state` réservé aux parties **terminées** | La plus simple ; le replay d'une partie en cours devient impossible (acceptable aujourd'hui : il n'existe pas) |
| (b) `state` réservé à un compte **sans siège** dans la partie | Couvre le spectateur-analyste ; un joueur curieux ouvre un autre compte |
| (c) Masquer `state` partout + route de replay dédiée | La plus propre et la plus chère — mais la task-08 crée précisément la route replay |

**Recommandation : (a) maintenant, (c) à l'arrivée des routes replay de la task-08** —
(a) est une garde de trois lignes qui ferme la triche immédiatement, et la route dédiée
héritera du vrai contrat. `?sequence=N` suit la même garde. Quel que soit le choix : les
parties de mesure (aucun siège humain) restent lisibles en entier — publier ses mesures
est la règle du projet.

### 2. Le contrat d'extension de la projection

Pour chaque élément que 02→06 ajoute au state, la même tranche ajoute **sa forme
projetée** : la Chain (publique par nature — on voit ce qui est joué, pas ce qui pourrait
l'être), le Combat, `turnState`, `priorityPlayer`/`focusPlayer`. Règles constantes :

- la Hand adverse : jamais ; son **compte** : oui (§12) ;
- l'ordre d'un deck : jamais, pour personne, pas même le siège propriétaire ;
- un champ de projection sans producteur n'existe pas (même contrat qu'`AwaitingKind`) ;
- toute classification (qu'est-ce qu'une rune, qu'est-ce qui est jouable) se calcule
  serveur — le navigateur n'a pas le corpus, c'est la leçon de la Base.

### 3. La vue spectateur

`/sessions/{id}` est public en lecture ; le spectateur voit ce que **ni l'un ni l'autre**
siège ne cache à l'autre : le Board, les comptes, la Chain, jamais aucune Hand. C'est la
projection d'un siège `null` — un cas du même code, pas une seconde implémentation.

### 4. `session-play.js`

Migration rangée par rangée sur le modèle de la Base, dans les tranches qui touchent
chaque rangée (pas un big-bang) : la main (déjà servie), le plateau, la Chain quand elle
arrive. Critère final : le module ne référence plus `data.state` — un grep le vérifie.

## Critères d'acceptation

- La décision §1 est prise, appliquée, testée : un siège d'une partie en cours ne peut
  plus lire la Hand adverse ni l'ordre des decks par aucune route (test API qui essaie).
- Chaque champ de projection ajouté a son test de masquage (« le siège 0 ne voit pas X du
  siège 1 ») dans la tranche qui l'ajoute.
- La vue spectateur existe et un test prouve qu'elle ne porte aucune Hand.
- `git grep "data.state" public/js/session-play.js` rend vide à la fin de la migration.
- `make test`, `make stan` ; roadmap : la section « masquage » se met à jour.

## Hors périmètre

Le masquage côté IA (task-07 §3 — même règle, frontière différente) ; l'authentification
elle-même (`.agent/routing.md` la fixe) ; un mode « hotseat » deux humains (refusé en
`422`, documenté).
