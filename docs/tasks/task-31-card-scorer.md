# Task 31 — `CardScorer`, la première politique qui JUGE

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Couche IA (`.agent/ai.md`), **trois
tranches plus une mesure**, deux tables qui gagnent un écrivain (`ai_profiles`, `heuristic_weights`),
zéro règle de jeu nouvelle, zéro CSS. Huitième et dernière des suites : un score ne mesure quelque
chose que sur un moteur qui laisse jouer assez de cartes, et les six tasks précédentes en ouvrent.

## Le fait

Toutes les politiques CPU de ce moteur sont des **aveux** nommés : `first_play_then_first_move`,
`first_legal_target` (vise volontiers une amie), `pass_always`, `pass_focus_always`,
`first_card_in_hand`, `most_runes_ready`, et `never_activates` après la task-29. Cinq remesures de
suite ont fini par la même phrase — « *rien ici ne juge la politique ; comparer deux politiques
demandera un `CardScorer`* ». `.agent/ai.md` décrit la couche :
`score = base × phase × board × combo × profil`, poids dans `heuristic_weights`, **jamais un score
en dur**, réglés contre un taux de victoire mesuré.

## Références

- `.agent/ai.md` (la couche, les quatre profils, « ne jamais coder de score en dur »),
  `docs/PROJECT_GUIDELINES.md` (déterminisme, pas d'LLM, seuils mesurés).
- `session_decisions.alternatives` — parmi quoi chaque siège a choisi : la donnée qui rend un
  choix comparable (`.agent/database.md`).
- `riftbound:game:measure` — 30 graines, une paire, la suite des longueurs graine par graine.
- `ResolvedSeatProfile::policyFor()` — un profil complet, une politique par genre d'attente
  (⚖️ task-07 : un mot, un profil).
- `resources/deck-baseline/` — la seule forme de seuil autorisée : une position dans une
  distribution mesurée, jamais une note.
- `.agent/moteur.md#duree-cpu-23-2`, `#duree-cpu-23-4` — les deux paires où une politique qui ne
  juge rien a gaspillé un `+2` et un `[Assault 3]` sur une amie au repos.

## Existant

Les tables `ai_profiles` et `heuristic_weights` (écrites, sans écrivain), le journal, la mesure, le
résolveur de profil. Ce qui n'existe pas : une fonction `(Boardgame, action) → score`, un profil
qui la nomme, une mesure à deux profils.

## Spécification

### Tranche 1 — le score sans poids

`CardScorer` comme fonction **pure** `(Boardgame, action, poids) → float`, avec des **features**
rule-grounded et un vecteur de poids **injecté** ; le premier profil est `uniform` (tous les poids
à 1), ce qui rend la politique `best_score` **mesurable contre `first_*`** sans qu'aucun poids
ait été choisi. Features candidates, chacune une lecture du plateau que le moteur fait déjà : Might
de la cible (142.4.b), amie ou ennemie, Battlefield contesté ou non (190.3), coût restant après le
coup, unité au repos ou en Combat. **Aucun seuil.** Une politique `best_score:{profil}` par genre
(Main Phase, cible, choix), chacune nommée, l'égalité de score départagée par l'ordre de l'offre
(l'aveu qui reste, dit).

### Tranche 2 — `ai_profiles` et `heuristic_weights` ont un écrivain

Fixtures pour les quatre profils de `.agent/ai.md`, lecture au démarrage de la partie, cache pour
la session, `behaviour` qui nomme le profil. Le Core stocke sans lire ; le plugin possède la liste.

### Tranche 3 — la boucle de mesure

`riftbound:game:measure --behaviour1=… --behaviour2=…` compare deux profils sur les mêmes graines ;
le tableau graine par graine dit si l'issue bouge. C'est le **temps 2** du cycle du plan appliqué
au jeu entier, et l'intrant de l'optimiseur génétique (phase 5) — qui n'est pas dans cette task.

## Décisions ⚖️

### ⚖️ n°1 — le profil par défaut

`deck_plan` devient-il `best_score:uniform` en Main Phase, ou garde-t-il
`first_play_then_first_move` tant qu'aucune mesure ne dit que le score fait mieux ?
**Recommandation : garder l'aveu par défaut jusqu'à la mesure de la tranche 3** — le projet change
un défaut sur un chiffre, jamais sur une intuition.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — la place du score dans le journal

`.agent/ai.md` promet le score de chaque alternative et le modificateur déterminant dans
`session_decisions`. Les écrire dans `detail` (Core stocke sans lire, contrat tenu) ? C'est une
croissance de la table — à confirmer, avec le coût mesuré (lignes × alternatives).

**Tranché (Raulnet, 2026-08-25) : A — dans `detail`, coût mesuré et publié.**

### ⚖️ n°3 — les features sont-elles du plugin ou du Core ?

`.agent/ai.md` met `CardScorer` dans `Core/AI/Scoring/` et `RiftboundCardScorer` dans le plugin.
Une feature lit une règle (« contesté », « Might »), donc elle est **plugin** ; le Core ne porte
que la forme (`(features, poids) → score`) et le contrat. **Recommandation : le contrat au Core,
toutes les features dans le plugin.**

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

Une paire mesurée sous deux profils, publiée avec l'écart : `best_score:uniform` contre `first_*`
sur Lux/Garen et sur une paire choisie pour la cible (`Lee Sin`/`Garen`, où le +2 de `Discipline`
ne servait qu'à une amie au repos ; `Zed Look At The Moves`/`Garen` pour `Cleave`). Le résultat
peut être « **pas mieux** » — c'est une mesure, et elle se publie telle quelle.

## Hors périmètre — nommé

L'optimiseur génétique (phase 5), le `BehaviorTree`, `.rb-bd__waiting` (« l'IA calcule » — aucun
calcul asynchrone n'existe encore), `SearchEngine` (Maxn/Expectiminimax), `against` (le plan
qu'on croit affronter).
