# Task 08 — Historique, Replay, What-If

**Transversale. Première tranche (le test de scénario rejouable) exécutable dès
maintenant — c'est même le meilleur moment : avant que 02→06 ne grossisse le moteur.**

## Objectif

Une partie se raconte (qui a décidé quoi, causé quoi), se rejoue à l'identique (les deux
replays de §76), et sert de point de départ à une simulation qui ne touche jamais
l'originale (§77). L'essentiel du modèle existe ; cette tâche ferme les écarts nommés et
donne au moteur son test le plus rentable.

## Références

- Guideline §69 (Snapshot), §71-74 (quand, historique, séquence, causalité), §75-78
  (randomness, replays, What-If, gameVersion), RFT-GAME-024→028.
- Arbitrages du README : pas d'`events[]` (la suite des snapshots EST le flux) ; la
  randomness est reproductible par construction (`randomizerFor`), pas enregistrée ;
  `seq` est `gameVersion`.
- `.agent/roadmap.md` : le test de scénario rejouable (« rien ne le fait aujourd'hui ») ;
  persister le `MulliganOutcome` ; la rétention des snapshots ; phase 4 (routes replay).

## Existant

| Quoi | Verdict |
|---|---|
| Un snapshot par pas, autonome par contrat, `?sequence=N` en lecture | **Conserver** — c'est l'historique d'état ET le flux du replay. |
| `session_decisions` (décisions, alternatives, refus, rang) | **Conserver, étendre** (causalité, §2). |
| `randomizerFor` (flux par opération nommée) | **Conserver** — RFT-GAME-026/027 par construction. |
| `PerformMulligan` → `MulliganOutcome` jeté par les chemins HTTP | **Mettre à jour** : le persister (roadmap : « une décision de format, pas un ajout de champ en passant » — voir ⚖️). |
| Routes `/api/replay/*` (table cible de `.agent/routing.md`, non écrites) | **À écrire** en tranche 4, au pluriel comme la convention réelle. |

## Spécification

### 1. Le test de scénario rejouable — la tranche 1, avant tout le reste

Le test que la roadmap réclame : `seed + decks + liste ordonnée d'intents → suite des
identifiants de pas + état final`, en dry-run (le chemin `RiftboundGameSetup` sans base,
celui du simulateur). Deux assertions :

- **déterminisme** : deux exécutions du même triplet donnent la même suite et le même
  état final (l'Event/Command Replay de §76 est exactement cette propriété) ;
- **complétude** : la suite des pas est celle attendue — c'est le test qui attrape une
  position sautée, ce qu'aucun test unitaire par position ne voit.

Chaque tranche de 02→06 **ajoute un scénario** à cette famille dans le commit qui ajoute
ses pas. C'est le filet de tout le chantier ; l'écrire d'abord.

### 2. La causalité (§74) — sans troisième structure

`causedBy` s'ajoute aux deux structures existantes, jamais en troisième :

- une ligne `session_decisions` référence le rang de snapshot depuis lequel elle a été
  prise (existe) — s'assurer qu'elle porte aussi, quand la cause n'est pas un rang mais
  une autre décision (un trigger ordonné à cause d'un sort), l'identifiant de celle-ci ;
- un snapshot est causé par le pas qui l'écrit ; le pas rendu par `advance` nomme déjà ce
  qu'il a fait — vérifier que ce nom est **persisté** avec le snapshot et pas seulement
  répondu au client, sinon l'historique ne se relit pas hors ligne.

Format exact à proposer petit (un champ JSON, pas une table) et à valider avec Raulnet.

### 3. Persister le `MulliganOutcome`

L'information qui manque pour distinguer un plan suivi d'un plan absent (roadmap). Deux
formats candidats — version 1.3 du state `Boardgame`, ou champ à côté du snapshot — la
décision de format se prend avec §2 (c'est le même problème : où vit le « pourquoi » d'un
pas). Une fois tranché, les deux chemins HTTP cessent de jeter le retour.

### 4. Snapshot Replay et What-If

- **Reprendre depuis un état** : la lecture existe (`?sequence=N`) ; reprendre = créer une
  session neuve dont le snapshot 0 est la copie du snapshot N de l'originale, portant
  `parentSessionId`/`parentSequence`. L'originale n'est jamais modifiée (RFT-GAME-028) —
  l'immuabilité des snapshots existants est le contrat, pas une branche dans la session.
- **Routes** : `GET /api/replay/{snapshotId}` (charger) et `POST .../what-if` (brancher)
  de la phase 4 — contrôleurs minces, le plugin fait la copie, la lecture derrière un compte
  comme `/sessions` (**corrigé le 2026-08-16** : cette ligne disait « la lecture publique comme
  `/sessions` — une partie jouée est un résultat de mesure », et tout le bloc « session » est
  passé derrière l'authentification depuis, `.agent/routing.md`).
- Le What-If d'un siège humain devient une partie jouable comme une autre ; celui d'une
  mesure, une simulation — même service, c'est le point.

### 5. La rétention — TRANCHÉE (Raulnet, 2026-08-12) : ne rien élaguer

Le statu quo est la décision, pas une attente : **aucun élagage**, l'immuabilité des
snapshots (RFT-GAME-025) reste absolue, et aucune tâche de ce chantier n'écrit de purge.
Le contexte le permet — R&D local, et les grosses volumétries (`mulligan:measure`)
passent par le dry-run qui n'écrit rien en base.

La question ne se rouvrira que sur **une mesure qui fait mal** (octets par partie, coût
constaté) — jamais sur un seuil choisi, conformément au principe du projet — et jamais
avant que la tranche 1 (déterminisme prouvé) ne rende une reconstruction crédible. Si ce
jour vient, le compromis à instruire en premier reste celui de la roadmap : garder le
journal, élaguer les intermédiaires d'une partie terminée, reconstruire à la demande.

## Critères d'acceptation

- La famille de tests de scénario existe, couvre le moteur actuel (setup → mulligans →
  premier tour complet), et deux exécutions donnent des états finaux identiques.
- Un What-If produit une session neuve liée à son parent ; l'originale est bit-à-bit
  intacte ; un test l'affirme.
- `MulliganOutcome` relu depuis une partie : politique, cartes écartées, repiochées.
- Le « pourquoi » d'un pas se relit depuis la base sans le client (§2 persisté).
- `make test`, `make stan` ; roadmap : cocher le test de scénario et le MulliganOutcome.

## Hors périmètre

L'écran de replay (shell Twig de la phase 4 — d'abord l'API) ; l'analyse des décisions IA
(`.agent/ai.md`, suppose les scores) ; l'élagage effectif (décision d'abord).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La machine a QUATRE transitions et non deux — déménagé de `.agent/moteur.md`

> **La machine a QUATRE transitions et non deux depuis le 2026-08-15**, et l'ajout n'a pas ouvert de
> place : `rewind_to_setup` et `rewind_to_play` ramènent une partie sur le statut qu'un **état
> repris** implique (`POST /api/sessions/{id}/rollback`). Elles ne vont que vers l'arrière —
> `begin_play` et `conclude` gardent le monopole des règles 118 et 472, sans quoi il existerait une
> seconde façon de gagner — et elles sont gardées par les **mêmes** questions que ces deux-là, lues à
> l'envers : « ce qui bloque la 118 » *est* la définition d'un état de montage. Le retour arrière
> n'ajoute donc **aucune** méthode à `GameSessionLifecycleInterface`, et un second jeu l'aura sans
> écrire une ligne — ce qui est le premier geste de partie dont on puisse le dire.

### Depuis `.agent/routing.md` (task-152, 2026-09-24) — `/api/sessions/{id}/rollback`

**Il n'efface rien, il ajoute**, et c'est la seule chose à retenir si on n'en retient qu'une.
L'immuabilité d'un snapshot est absolue (`.agent/database.md`, décision task-08 « ne rien
élaguer »), donc « revenir au début du tour 4 » n'est pas une suppression des états 5 à 27 : c'est un
**28e état** dont le contenu est la copie du quatrième, et `game_snapshots.rolled_back_from` en est
l'étiquette. Trois conséquences, toutes vérifiées par un test :

- les pas « annulés » restent lisibles par `?sequence=N`, et le journal des décisions qui les cite
  continue de pointer sur des états qui existent ;
- le retour est **dans le flux**, donc un replay le rejouera comme il rejoue le reste — il n'y a pas
  une histoire officielle et une histoire réelle, ce qui est exactement ce que §12.12 refuse ;
- rejouer les mêmes gestes après un retour redonne **les mêmes tirages** : `randomizerFor()` dérive
  son flux de `(graine, opération, occurrence)` et le compteur d'occurrences voyage *dans* le
  payload, donc un état recopié reprend son hasard là où il l'avait laissé. C'est ce qui rend l'outil
  utile plutôt que curieux — un retour qui redistribuerait les cartes ne servirait qu'à observer un
  autre défaut.

**Deux verbes sur une route, deux questions du même geste.** Le `GET` rend les points de reprise —
le premier état de chaque tour, dérivé d'un `GROUP BY` sur `turn_number`, l'état courant exclu — et
il demande **un compte et aucun siège**, comme toute lecture de partie : des rangs et des numéros
de tour, jamais une carte.
Le `POST` prend `{seq, target}` et écrit, donc il exige un compte et un siège, avec l'exception de
`/advance` mot pour mot — une partie sans siège humain reste manipulable, et c'est justement celle
qu'on met au point. `seq` périmé → `409`, cible inexistante → `404 NO_SNAPSHOT` (le même code que
`?sequence=N`, parce que c'est le même refus), cible qui n'est pas antérieure → `409
ALREADY_AT_TARGET` plutôt qu'un jumeau du dernier état écrit pour rien.

**Elle ne traverse aucun plugin — sauf pour la projection qu'elle rend**, et ce n'est pas une
économie mais un fait qui vaut d'être lu : recopier un état ne demande **aucune règle de jeu**,
puisqu'un snapshot est complet par contrat. C'est la première fois que cette propriété est
réellement éprouvée. Décider du statut qui en découle n'en demande pas davantage : le workflow pose
déjà les deux questions au plugin, et `GameSessionLifecycle::rewind()` obtient la réponse sans
qu'aucune méthode d'interface soit ajoutée. **Un second jeu aura le retour arrière sans écrire une
ligne.**

**Le statut suit l'état repris, et il ne pouvait pas ne pas le suivre.** Deux transitions de retour
ont été ajoutées à `config/packages/workflow.yaml` (`rewind_to_setup`, `rewind_to_play`), gardées par
les **mêmes** questions que `begin_play` et `conclude` lues à l'envers. Sans elles, revenir avant le
Mulligan laisserait une session `in_progress` — ou `finished` — par-dessus un plateau qui attend la
117 : `canBeginPlay()` répondrait non pour toujours et la partie serait morte debout. `winnerIndex`
tombe avec le statut, sinon une partie rouverte afficherait un gagnant sur un plateau où personne n'a
gagné. Elles ne vont **que** vers l'arrière : `begin_play` et `conclude` gardent le monopole des
règles 118 et 472, ce qui évite une seconde façon de gagner.
