# Task 09 — Projections et Privacy

**Transversale. La décision sur le snapshot brut est tranchée (voir §1) ; le cœur de la
tâche est désormais l'extension de la projection et la migration de `session-play.js`.**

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
| `GET .../state` servant `state` brut à côté de `projection` | **Conserver tel quel** (décision §1) — la discipline d'écriture des écrans change, pas la route. |
| `session-play.js` lisant encore `state` pour le plateau | **Refaire** rangée par rangée, comme la Base — la projection sert la classification, le module cesse de lire `state`. |
| `MulliganView` (masquage structurel côté IA) | **Conserver** — le versant IA est traité en task-07 §3 ; même règle, deux frontières. |

## Spécification

### 1. L'accès au snapshot brut — TRANCHÉ (Raulnet, 2026-08-12)

**`state` reste servi tel quel, sans restriction.** Le contexte le permet : R&D
mono-joueur, aucun adversaire humain à qui cacher quoi que ce soit, et le projet publie
ses mesures. Les trois pistes de la roadmap (parties terminées / compte sans siège /
route replay dédiée) sont **écartées** ; si le besoin naît un jour — un second joueur
réel — la parade retenue est de réserver la lecture de `state` à `ROLE_ADMIN`, une garde
de sécurité Symfony, pas une restructuration de route.

**Ce que la décision ne relâche pas** : la discipline d'écriture. Aucun écran ne lit
`state` pour ce que `projection` sait dire — c'est ce qui garde la parade `ROLE_ADMIN`
à trois lignes le jour où on la pose, au lieu d'une reprise de tout le front. La
migration de `session-play.js` (§4) reste donc entière, et la section « masquage » de
`.agent/roadmap.md` doit être mise à jour pour refléter ce verdict.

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

> **2026-08-16** — la première proposition est fausse depuis ce soir : tout le bloc « session »
> est passé derrière l'authentification, lectures comprises (décision Raulnet,
> `.agent/routing.md`). **La vue spectateur, elle, est intacte** : c'est toujours la projection
> d'un siège `null`, et c'est exactement ce que reçoit un compte connecté qui ne tient aucun
> siège. Le revirement a fermé une porte, il n'a rien changé au masquage — ce qui est la seule
> chose que ce §3 décrivait.

### 4. `session-play.js`

Migration rangée par rangée sur le modèle de la Base, dans les tranches qui touchent
chaque rangée (pas un big-bang) : la main (déjà servie), le plateau, la Chain quand elle
arrive. Critère final : le module ne référence plus `data.state` — un grep le vérifie.

## Critères d'acceptation

- La section « masquage » de `.agent/roadmap.md` reflète le verdict du §1 (les trois
  pistes écartées, la parade `ROLE_ADMIN` nommée).
- Chaque champ de projection ajouté a son test de masquage (« le siège 0 ne voit pas X du
  siège 1 ») dans la tranche qui l'ajoute.
- La vue spectateur existe et un test prouve qu'elle ne porte aucune Hand.
- `git grep "data.state" public/js/session-play.js` rend vide à la fin de la migration.
- `make test`, `make stan` ; roadmap : la section « masquage » se met à jour.

## Hors périmètre

Le masquage côté IA (task-07 §3 — même règle, frontière différente) ; l'authentification
elle-même (`.agent/routing.md` la fixe) ; un mode « hotseat » deux humains (refusé en
`422`, documenté).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le masquage s'arrête à `projection` — déménagé de `.agent/moteur.md`

### Le masquage s'arrête à `projection`, et `state` est servi à côté

`GET /api/sessions/{id}/state` rend **deux** choses : `projection`, masquée par siège, et `state`,
qui est le snapshot brut. Or un snapshot est complet par contrat (`.agent/database.md`) — il porte
la main de l'adversaire et **l'ordre des deux decks**. Un joueur qui ouvre les outils de
développement lit donc la partie entière, et le masque de `RiftboundSessionProjection` n'y change
rien.

Ce n'est pas un oubli d'implémentation : la route sert le snapshot brut **exprès**, parce que
`?sequence=N` et le replay en ont besoin. Les deux usages sont légitimes et demandent des droits
différents.

- [ ] La discipline d'écriture, elle, reste entière : ne pas construire d'écran qui lise `state`
      pour ce que `projection` sait dire — c'est ce qui garde la parade `ROLE_ADMIN` à trois
      lignes le jour où on la pose. **La Base a fait le chemin inverse le 2026-08-11** et montre à
      quoi il ressemble : la séparation runes / permanents demandait de savoir ce qu'est une rune
