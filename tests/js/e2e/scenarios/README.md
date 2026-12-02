# Les plateaux pré-montés

Chaque `{slug}.json` de ce dossier est une partie que `make db-e2e` **joue** une fois par le moteur
(`app:e2e:stage`, `src/Core/Session/Stage/`) puis affirme à ses checkpoints ; les parcours Playwright
reprennent l'état nommé (`resumeStaged(page, '{état}')`). Le format et le contrat sont dans
[`docs/tasks/task-22-plateaux-pre-montes-e2e.md`](../../../../docs/tasks/task-22-plateaux-pre-montes-e2e.md).

<a id="un-cpu-en-face"></a>
## Un CPU en face joue une liste dont aucune carte n'est refusée

La partie est déterministe par sa graine, mais le siège CPU joue ce que le moteur lui **offre** : le
jour où une carte de sa liste cesse d'être refusée (`make effects-coverage`), il la joue, la partie
diverge, et le checkpoint d'arrivée ne tient plus — chaque task de moteur fait entrer des cartes.
D'où la règle, pour tout scénario nouveau ou réécrit :

- **le siège CPU joue une liste de référence dont aucune carte du deck principal n'est refusée** ;
  la liste se relève en croisant `riftbound:effects:coverage --format=json` (`refusedCards`) avec
  `src/Plugin/Riftbound/Resources/Decks/{slug}.txt` ;
- **sinon le scénario le dit** : la ligne de la table ci-dessous nomme les cartes refusées qu'il
  suppose absentes, pour que la task qui les fait entrer sache quel plateau elle déplace ;
- le siège humain suit la même lecture : une carte de sa liste qui entre change ce que le script
  peut répondre (une question de plus, une cible de plus) ;
- **ce qu'un parcours lit sur le plateau, le script le produit par ses propres gestes** quand c'est possible
  (`unite-empowered` active l'Empower au siège humain) : une chose que seul le CPU a faite tient à sa liste et à sa
  politique, et bouge avec elles ;
- **`make db-e2e` nomme le scénario et le pas qui divergent** (`Scénario « … », pas N` ou
  `checkpoint « … » : {chemin} vaut …`) : la réparation commence par le journal
  `session_decisions` de la session montée, dans la base `black_wall_tcg_e2e`.

| Scénario | Liste du CPU | Cartes refusées qu'il suppose absentes |
|---|---|---|
| `cacher-et-jouer` | Zed Champion Deck | Shadow Order Disciple, Gust Monk, Wind and Ghosts, Zed, Without a Sound, Threshold of the Gray |
| `main-phase-runes` | Zed Champion Deck | les mêmes |

Toutes les autres listes CPU de ce dossier n'ont aucune carte refusée au deck principal.

<a id="one-piece"></a>
Le relevé et la réparation de `case-nommee` (Zed Champion Deck → Yi Proving Grounds) sont dans
[l'entrée 6 de la task-178](../../../../docs/tasks/task-178-les-retours-du-test-en-live.md#entree-6).

<a id="one-piece"></a>
## One Piece n'a pas de plateau pré-monté

Ce dossier ne porte que Riftbound. Les scénarios One Piece partent de **parties de fixture** enregistrées dans le
dépôt (`../fixtures/`, `_fixture.js`), jouées une fois sous `APP_ENV=test` et recopiées par `make db-e2e` sans rien
rejouer ; seuls `session-new-onepiece` (la création par le formulaire) et la partie entière de
`session-onepiece-board` montent leur partie —
[task 242](../../../../docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md#tranche-2-livree).
