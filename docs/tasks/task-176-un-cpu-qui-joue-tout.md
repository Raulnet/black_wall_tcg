# Task 176 — Un CPU qui joue tout ce qu'on lui offre

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-30 (plan 28, cinquième task)**, part au merge de la 175. Le moteur offre au
siège CPU des gestes qu'aucune politique ne prend : l'adversaire d'une partie réelle ne montre donc
**jamais** ces cartes à l'œuvre, et un test en direct ne peut pas les voir. Cette task livre les
**mécanismes** de décision qui manquent ; les poids viennent des mesures, pas d'un réglage à la
main.

## Le fait — mesuré par les tasks qui ont écrit chaque offre

| Genre de question | Politique actuelle | Ce qu'elle fait | Mesure |
|---|---|---|---|
| coût optionnel (383.3.a, 383.3.a.3) | `declines_optional_costs` | décline **toujours** | The Boss / Armory : 27 proposés, 0 accepté (160) ; la porte de Rumble : 23 offerts, 23 déclinés (166) |
| coût additionnel déclaré (805, 820, 827, 356.2.b) | la forme **nue**, toujours en tête | ne déclare **jamais** | `[Repeat]` 41 offerts, 0 déclaré ; coût écrit par la carte 35 / 0 ; `[Accelerate]` 0 sur 90 parties (164) |
| fenêtre de Réactions (338.1) | `pass_always` | rend la parole sans regarder | Not So Fast offerte, jamais prise (165) ; 7 Reactions jouées sur 1 143 fenêtres (74) |
| cacher (421) | aucune | ne cache **jamais** | 461 `hide:` offerts, 0 joué (135) |
| prédiction, lot regardé (436.1) | `keeps_top_card` | garde **tout** | 52 sur 52 (61) ; un lot regardé se recycle entier (136) |
| cible (355.8) | `first_legal_target` | la première candidate ; ne répond jamais `done` tant qu'il en reste | 132 |
| mode (355.3) | `first_mode` | le premier mode | 148 |
| case (449.1) | `first_location` | la première case, donc la Base | 96 |
| désignation de joueur | la première offerte | l'adversaire, 204 fois sur 204 | 97 |

## La règle qui gouverne la task (ADR 0065)

**Mécanique de jeu et décision de l'IA sont découplées.** `Game/` applique des valeurs,
`Game/Decision/` lit des **vues**, `Service/GameSetup/` arbitre. Une task de politique livre le
**mécanisme** ; la décision vient du plan du deck et des simulations. Donc :

- aucune politique ne lit l'état du moteur directement : elle reçoit une vue
  (`ReactionView`, `MainPhaseView`, `TargetView`…) ;
- une politique est **nommée** et consignée (`session_decisions.decided_by`) : une partie mesurée
  doit pouvoir dire ce qui a répondu ;
- **le défaut du plugin ne change pas sans mesure** : un défaut ne nomme pas un profil `measured`
  ([ADR 0090](../adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md)). Cette task écrit les
  politiques et les **mesure** ; en faire le défaut est un ⚖️ à part, posé à Raulnet avec les
  chiffres.

## Ce qui s'écrit

**1. Le coût optionnel** — `OptionalCostPolicy` gagne une seconde implémentation notée : accepter
quand le score de l'état après paiement dépasse celui d'après refus (`FeatureScorerInterface`, les
lectures existantes). Un remplacement optionnel qui sauve une unité (160) et une porte qui joue une
carte (166) passent par la même question.

**2. Le coût additionnel déclaré** — la politique de Main Phase voit les **formes** d'un même jeu
(`play:{instance}`, `…:accelerate`, `…:repeat`, `…:{coût de la carte}`) comme des actions
distinctes et les note. Aujourd'hui `#une-action-par-forme` met la forme nue en tête et les
politiques `first_*` la prennent.

**3. La fenêtre de Réactions** — `BestScoreReactionPolicy` existe (74) et a rendu 0 / 30 contre
`pass_always`, mesuré **préexistant**. La lecture `answers_opponent` a lu 0 sept fois sur sept : la
813.1.c.1 n'avait aucun occupant CPU. Reprendre cette mesure sur le corpus d'aujourd'hui (les
contres, Not So Fast, Riposte à venir) avant d'écrire : ce qui manque est peut-être une **lecture**
(« cette réponse annule un item adverse ») et non une politique.

**4. Cacher** — une politique qui cache une carte `[Hidden]` quand elle ne peut pas la jouer ce
tour et qu'un Battlefield contrôlé a une case libre ; et qui la joue depuis la case quand elle est
offerte. C'est le premier occupant CPU de la Facedown Zone.

**5. Prédiction, cible, mode, case** — une variante notée de chacune, sur le modèle de
`BestScoreTargetPolicy` : choisir la réponse dont l'état résultant score le mieux, `done` et `keep`
compris (« s'arrêter » est une réponse comme une autre, servie par `answers` depuis la 172).

**⚖️ n°1** — le profil qui porte ces politiques : **A**, un profil nommé de plus
(`plays_everything`), sélectionnable par `--seat2=cpu:plays_everything` et à l'écran de création,
le défaut `deck_plan` inchangé ; B, changer le défaut. **A** — B ne se décide que sur mesure, et
c'est Raulnet qui tranche.

**⚖️ n°2** — le score d'un état « après » : **A**, simuler le pas sur une **copie** de l'état
(le simulateur sans base de la 36) et lire les lectures existantes ; B, des heuristiques par genre
de question. **A** — B ferait des seuils choisis, que `PROJECT_GUIDELINES.md` interdit.

## Ce qui existe (fichiers)

- `src/Plugin/Riftbound/Game/Decision/*` (un dossier par genre de question), `NamedPolicy.php`,
  `Scoring/`, `Playbook/` ;
- `Service/GameSetup/RiftboundSeatPolicyResolver.php`, `ResolvedSeatProfile.php`,
  `RiftboundTurnActions.php` (`#une-action-par-forme`), `RiftboundSeatWeights.php` ;
- `RiftboundGameSimulator`, `riftbound:game:simulate`, `riftbound:game:measure`,
  `riftbound:ai:optimize` ; `.agent/ai.md`, `src/Plugin/Riftbound/.agent/database.md`
  (`decided_by`) ;
- les dossiers des tasks 31, 36, 44, 69, 74 (ce qui a déjà été mesuré).

## Tranches

- **T1 — la mesure d'entrée** : pour chaque ligne du tableau, offert / pris sur les paires de
  référence d'aujourd'hui, 30 parties. Publiée dans `## Mesures` avant toute ligne de code.
- **T2** — le coût optionnel et le coût additionnel déclaré.
- **T3** — la fenêtre de Réactions et cacher.
- **T4** — prédiction, cible, mode, case.
- **T5 — la mesure de sortie** : le profil `plays_everything` contre `deck_plan`, dans les deux
  sens, sur six paires au moins ; offert / pris par genre de question ; 0 gel ; le taux de victoire
  publié **sans verdict** — c'est une mesure, pas un classement.
- **T6 — la documentation**, et le ⚖️ du défaut posé à Raulnet avec les chiffres.

## Sortie attendue

Chaque genre de question a une politique qui **prend** ce qu'on lui offre quand l'état y gagne.
Couverture des effets inchangée. Aucun schéma attendu (`decided_by` est une chaîne du plugin).
Le défaut du plugin inchangé.

## Livrée

**Livrée le 2026-09-30**, en six tranches (T1 `29e810e0`, T2 `fc2f3233`, T3 `17b14862`, T4 `fee9ab4b`, T5 `795eb3d6` et `b5565877`, T6). Le
défaut du plugin est **inchangé** (`deck_plan`) ; aucun schéma d'état ne bouge ; couverture des effets inchangée.

<a id="un-mecanisme"></a>
### Un mécanisme, une politique, tous les genres

| Pièce | Où | Ce qu'elle fait |
|---|---|---|
| le profil `plays_everything` | `RiftboundSeatPolicyResolver` `#plays-everything`, offert par `RiftboundSessionSetup::seatBehaviours()` | le profil `deck_plan` (mulligan, ordre de Main Phase, paiement, aveux), plus un regard d'un pas plus loin et une Main Phase qui cache |
| la copie d'un pas | `Service/GameSetup/RiftboundLookahead` `#le-meme-pas` | chaque réponse offerte est jouée par le chemin de `POST /action` sur une session EN MÉMOIRE, puis la partie avance jusqu'à ce que le pas soit retombé (`#retombe` : Chain vide, aucune question, aucun Showdown — le siège de tour retrouve sa Main Phase) ; dans la copie, les deux sièges jouent `deck_plan` ; un jeu de Main Phase se paie en tapant d'abord, comme le siège (`#taper-d-abord`) |
| les lectures d'état | `Game/Decision/Scoring/StateReading` | quatre différences siège − adversaire, chacune citant sa règle : `points` (194), `hand` (108.7), `might` (142.4.b, agrégée sur les unités du Board), `on_board` (106) |
| la vue | `Game/Decision/Scoring/AfterStateView` | les identifiants des réponses et les lectures de l'état qui suit — aucun `Boardgame` n'entre dans `Game/Decision/` |
| la politique | `Game/Decision/Scoring/BestAfterStatePolicy`, `decided_by = best_after:uniform` | garde la réponse au meilleur score ; un ex æquo garde la première de l'offre ; `detail.scores` porte une entrée par réponse, « s'arrêter » compris |
| cacher | `Game/Decision/MainPhase/HidesWhatItCannotPlayPolicy`, `decided_by = first_play_activate_move+hides_what_it_cannot_play` | quand l'ordre du défaut rendrait la main, cache une carte `[Hidden]` que l'offre permet de cacher et qu'aucun `play:` n'offre (421.2.a) ; `OfferedAction` porte désormais l'`instanceId` servi à côté de l'identifiant |

**Les genres couverts**, chacun par l'arbitre (`RiftboundAdvanceSession` `#regarder-un-pas-plus-loin`) dès que le
moteur offre au moins deux réponses : le coût optionnel (383.3.a, `basecost:`), la porte de résolution (383.3.a.3,
`rescost:`, qui remplace aussi `pays_all_it_can`), le remplacement optionnel et l'ordre de plusieurs remplacements
(371.2, 372, `replace:`), les **formes d'un même jeu** en Main Phase (356.2.b : nue, `[Accelerate]`, `[Repeat]`, un
coût écrit par la carte, **et chaque Location**), la fenêtre de Reactions (338.1, la passe comprise), la prédiction
(436.1, `keep` compris), le choix de carte (422.1.a, 416.5.a, 419.3), la cible (355.8, `done` compris), le mode
(355.3, 752.1) et la case (449.1).

<a id="ecarts-176"></a>
### Écarts au cadrage, nommés

1. **Une politique pour tous les genres, pas une par genre.** Le cadrage écrit « `OptionalCostPolicy` gagne une
   seconde implémentation notée », « une variante notée de chacune » ; la réponse a partout la même forme (un
   identifiant parmi l'offre) et la note la même source (l'état qui suit), donc une seule classe répond, et
   `session_decisions.kind` dit le genre. Deux noms pour un comportement auraient fait croire à deux stratégies.
2. **Les lectures d'état sont une énumération À PART** (`StateReading`) et non des cas neufs d'`ActionFeature` :
   `ActionFeature` lit l'objet d'une action, `StateReading` lit un état. Deux reprennent une lecture existante
   agrégée (`might`, `on_board`), deux sont neuves (`points`, `hand`) — **aucune n'a de poids `measured`**, le profil
   lit `uniform`. Aucune ligne d'`ai_profiles` n'est ajoutée : `plays_everything` n'est pas un vecteur de poids
   mais un profil complet, comme `deck_plan`.
3. **Cacher n'est pas noté par l'état qui suit** : cacher sort une carte de la main vers une zone qu'aucune lecture
   ne lit, donc le score l'aurait toujours refusé. La condition est celle du cadrage (« quand elle ne peut pas la
   jouer ce tour ») ; la JOUER depuis la case reste la décision de l'ordre du défaut et, en Reaction, du score.
4. **La lecture « cette réponse annule un item adverse » n'a pas été écrite** : la copie joue la Reaction ET la
   résolution de l'item adverse, donc un contre qui annule se voit dans l'état qui suit sans lecture dédiée.
5. **Hors des genres couverts** : le Showdown (347), l'ordre des déclenchements (383.3.d), la répartition
   (355.14.e), le mulligan et le choix des runes à taper (444) gardent leurs politiques — le cadrage ne les nomme
   pas.
6. **Ce que la copie sait et que le siège ne sait pas** : l'ordre du deck (`RiftboundLookahead` `#ce-quelle-sait`).
   Les lectures sont des comptes publics, mais un effet qui pioche puis joue produit dans la copie ce que le vrai deck
   contient.

## Mesures

<a id="entree-176"></a>
### T1 — la mesure d'entrée : ce que le moteur offre au siège CPU, et ce qu'il en prend

Rejouée dans le worktree sur `main` `8f0ab3fd`, **avant toute ligne de code** : `riftbound:game:measure --no-debug`,
`deck_plan` aux deux sièges, 30 parties par paire (graines 1..30), neuf paires, **270 parties, 0 gel**. Les neuf
références se reproduisent au pas près :

| Paire | score / pas |
|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 4-26 / 19 780 |
| `Endless Jinx` / `Garen Proving Grounds` | 10-20 / 20 763 |
| `Vex Spiderlings` / `Best Of Ivern Rqutrecht` | 0-30 / 9 279 |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 15-15 / 24 970 |
| `Lux Infinite Combo` / `Garen Proving Grounds` | 0-30 / 21 406 |
| `Jayce Aurora Blue 1` / `Garen Proving Grounds` | 10-20 / 21 499 |
| `Rumble Champion Deck` / `Garen Proving Grounds` | 25-5 / 19 027 |
| `Ornn Poro Attack Force` / `Garen Proving Grounds` | 17-13 / 19 113 |

**Offert / pris, par genre de question**, lu dans `session_decisions` (lignes CPU acceptées). « Offert » compte une
décision où une réponse autre que celle de l'aveu existait ; « pris » compte celles où le siège l'a donnée. Pour les
genres sans réponse « par défaut » (cible, case, mode, choix de carte, ordre), « pris » est « autre que la première
offerte » — ce que l'aveu `first_*` ne rend jamais.

| Genre | Politique (`decided_by`) | Offert | Pris |
|---|---|---|---|
| coût optionnel (383.3.a, `basecost:pay:`) | `declines_optional_costs` | 524 | **0** |
| porte de résolution (383.3.a.3, `rescost:`) — Rumble, Jayce, Pickpocket | `declines_optional_costs`, `pays_all_it_can` | 285 | 140 — tous par `pays_all_it_can` (le montant le plus haut) ; **0** « *you may* » accepté |
| remplacement optionnel (371.2, `replace:`) | `declines_optional_costs` | 24 | **0** |
| ordre de plusieurs remplacements (372) | `first_served_replacement` | 0 | — |
| coût additionnel déclaré (356.2.b) | `first_play_activate_move`, `pass_always` | 857 (`[Accelerate]` 547 dont Rek'Sai accordé ; `[Repeat]` 310) | **0** |
| fenêtre de Reactions (338.1) — dont `Not So Fast` (Vex, Orn) | `pass_always` | 3 300 | **0** |
| cacher (421) — `Sprite Call`, les `[Hidden]` | `first_play_activate_move` | 213 | **0** |
| prédiction, lot regardé (436.1, `predict:…:keep`) | `keeps_top_card` | 68 | **0** recyclé |
| choix de carte (422.1.a, 416.5.a l'ordre des runes, 419.3 un sort d'un lot) | `first_card_in_hand`, `keeps_top_card` | 814 | **0** autre que la première |
| cible (355.8) | `first_legal_target` | 3 328 | **0** autre que la première |
| cible — « done » (355.11.b, un sous-ensemble) | `first_legal_target` | 545 | 47 — quand `done` est la première offerte |
| mode (355.3, 752.1 refaire un mode) | `first_mode` | 0 | — |
| case (449.1) | `first_location` | 591 | **0** autre que la Base |
| répartition (355.14.e) | `first_legal_target_split` | 0 | — |
| Showdown (347) | `pass_focus_always` | 52 | **0** |
| ordre des déclenchements (383.3.d) | `offer_order` | 333 | **0** autre que la première |
| désignation de joueur | `first_legal_target` | 0 sur ces paires | — |

**Lu, pas supposé** : les neuf paires n'offrent aucun mode, aucune répartition, aucun ordre de remplacements ni
aucune désignation de joueur — ces questions existent au corpus jouable, pas dans ces listes. `Riposte` n'est pas au
corpus jouable ; `Not So Fast` l'est (`sfd-045-221`, `counter`) et figure dans deux listes mesurées. Quick-Draw
accordé (Jax) n'apparaît dans aucune offre de ces paires.

<a id="sortie-176"></a>
### T5 — la mesure de sortie : `plays_everything` contre `deck_plan`, dans les deux sens

`riftbound:game:measure --no-debug`, 30 parties par configuration (graines 1..30), neuf paires × deux sens = **540
parties**, plus les neuf références `deck_plan` / `deck_plan` **rejouées avec le code final** (270 parties) et
`plays_everything` / `plays_everything` par `riftbound:game:simulate` (270 parties). **0 gel sur les 1 080** —
après correction des deux gels que la mesure a d'abord trouvés (Livrée, et ci-dessous). Le simulateur et le chemin
réel rendent la même partie graine par graine : les neuf paires `plays_everything` / `deck_plan` du simulateur
égalent celles de la mesure, score et pas.

**Le score est publié SANS verdict** : c'est une mesure, pas un classement. Colonnes : victoires siège 1 – siège 2 /
pas au total (écart aux références) / demi-tours moyens.

| Paire (siège 1 / siège 2) | `deck_plan` / `deck_plan` (réf.) | `plays_everything` / `deck_plan` | `deck_plan` / `plays_everything` | `plays_everything` / `plays_everything` (simulé) |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 24,4 | 28-2 / 22 094 (+480) / 24,9 | 13-17 / 21 217 (−397) / 24,1 | 27-3 / 21 621 / 24,4 |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 4-26 / 19 780 / 22,1 | 5-25 / 20 449 (+669) / 22,1 | 3-27 / 18 410 (−1 370) / 19,8 | 6-24 / 18 517 / 19,5 |
| `Endless Jinx` / `Garen Proving Grounds` | 10-20 / 20 763 / 21,4 | 19-11 / 22 354 (+1 591) / 22,1 | 12-18 / 20 950 (+187) / 21,5 | 18-12 / 21 646 / 21,5 |
| `Vex Spiderlings` / `Best Of Ivern Rqutrecht` | 0-30 / 9 279 / 17,9 | 0-30 / 9 266 (−13) / 18,0 | 0-30 / 9 449 (+170) / 17,9 | 0-30 / 9 393 / 17,9 |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 15-15 / 24 970 / 24,8 | 21-9 / 22 613 (−2 357) / 22,3 | 16-14 / 24 903 (−67) / 24,6 | 22-8 / 22 576 / 22,2 |
| `Lux Infinite Combo` / `Garen Proving Grounds` | 0-30 / 21 406 / 21,1 | 0-30 / 21 873 (+467) / 21,5 | 0-30 / 21 935 (+529) / 21,4 | 0-30 / 22 056 / 21,5 |
| `Jayce Aurora Blue 1` / `Garen Proving Grounds` | 10-20 / 21 499 / 21,3 | 8-22 / 21 049 (−450) / 21,1 | 9-21 / 21 228 (−271) / 21,0 | 7-23 / 20 150 / 20,2 |
| `Rumble Champion Deck` / `Garen Proving Grounds` | 25-5 / 19 027 / 20,6 | 25-5 / 19 212 (+185) / 20,6 | 23-7 / 18 659 (−368) / 20,4 | 23-7 / 19 215 / 20,8 |
| `Ornn Poro Attack Force` / `Garen Proving Grounds` | 17-13 / 19 113 / 20,0 | 16-14 / 19 212 (+99) / 19,9 | 18-12 / 19 577 (+464) / 20,5 | 18-12 / 19 666 / 20,3 |

Sommes, sur les mêmes decks aux mêmes sièges : le siège 1 `plays_everything` gagne **122** parties sur 270 là où
`deck_plan` en gagnait **93** ; le siège 2 `plays_everything` en gagne **176** là où `deck_plan` en gagnait **177**.

**Les écarts de longueur, expliqués** — un pas est une décision ou une tâche du moteur, donc un écart vient de la durée
de la partie (les demi-tours) ou de ce que le siège fait de plus par tour. Les gestes du siège `plays_everything`,
lus dans `session_decisions` :

| Paire | sens | coûts optionnels payés | portes acceptées | Reactions jouées | cartes cachées | décisions `best_after:` |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen` | 1 | 0 | 22 | 28 | 0 | 554 |
| | 2 | 0 | 22 | 5 | 0 | 305 |
| `Teemo` / `Voilbear` | 1 | 2 | 44 | 10 | 0 | 422 |
| | 2 | 167 | 0 | 32 | 0 | 760 |
| `Endless Jinx` / `Garen` | 1 | 57 | 0 | 0 | 0 | 1 095 |
| | 2 | 0 | 0 | 17 | 0 | 357 |
| `Vex` / `Ivern` | 1 | 0 | 31 | 21 | 0 | 144 |
| | 2 | 0 | 0 | 20 | 0 | 434 |
| `Voilbear` / `Orn` | 1 | 187 | 0 | 30 | 0 | 740 |
| | 2 | 17 | 0 | 5 | 1 | 1 698 |
| `Lux Infinite Combo` / `Garen` | 1 | 0 | 0 | 10 | 0 | 826 |
| | 2 | 0 | 0 | 13 | 0 | 450 |
| `Jayce` / `Garen` | 1 | 0 | 0 | 25 | 0 | 598 |
| | 2 | 0 | 0 | 7 | 0 | 526 |
| `Rumble` / `Garen` | 1 | 0 | 1 | 26 | 1 | 684 |
| | 2 | 0 | 0 | 6 | 0 | 201 |
| `Ornn` / `Garen` | 1 | 0 | 20 | 6 | 0 | 1 420 |
| | 2 | 0 | 0 | 7 | 0 | 246 |

- **Les trois grands écarts sont des parties plus COURTES ou plus LONGUES, pas des tours plus chargés** :
  `Voilbear` / `Orn` sens 1 (−2 357 pas) passe de 24,8 à 22,3 demi-tours — `Voilbear` paie 187 coûts optionnels et
  gagne plus tôt ; `Teemo` / `Voilbear` sens 2 (−1 370) passe de 22,1 à 19,8, même siège, 167 coûts payés ;
  `Endless Jinx` / `Garen` sens 1 (+1 591) passe de 21,4 à 22,1 demi-tours ET joue 57 coûts optionnels (les
  `Unlicensed Armory`) — une partie plus longue et plus dense.
- **Les autres écarts tiennent sous 700 pas (3 %)** avec des demi-tours à ±0,6 près : ils viennent des gestes
  ci-dessus (une Reaction ajoute l'item, son paiement et une passe de chaque côté ; une porte acceptée ajoute sa
  résolution) et des réponses qui changent le cours d'une partie sans en changer la durée — une cible autre que la
  première (518 fois), une unité posée à un Battlefield plutôt qu'à la Base (les formes d'un jeu comptent chaque
  Location), une prédiction qui recycle.

**Offert / pris par genre**, sur les 540 parties, côté `plays_everything` et côté `deck_plan` qui lui fait face :

| Genre | `deck_plan` : offert / pris | `plays_everything` : offert / pris |
|---|---|---|
| coût optionnel (383.3.a) | 507 / 0 | 433 / **430** |
| porte de résolution (383.3.a.3) | 252 / 119 (`pays_all_it_can`) | 300 / **283** |
| remplacement optionnel (371.2) | 18 / 0 | 0 / — |
| coût additionnel déclaré (356.2.b) | 856 / 0 | 761 / **0** |
| fenêtre de Reactions (338.1) | 3 083 / 0 | 3 595 / **268** |
| cacher (421) | 190 / 0 | 308 / **2** |
| prédiction (436.1) | 66 / 0 | 87 / **87** |
| choix de carte (422.1.a, 416.5.a, 419.3) | 793 / 0 | 859 / **94** |
| cible (355.8), autre que la première | 3 225 / 0 | 3 464 / **518** |
| cible, « done » (355.11.b) | 548 / 46 | 551 / **62** |
| mode (355.3, 752.1) | 0 / — | 1 / 1 |
| case (449.1), autre que la Base | 503 / 0 | 655 / **82** |
| Showdown (347) — hors périmètre | 60 / 0 | 85 / 0 |
| ordre des déclenchements (383.3.d) — hors périmètre | 313 / 0 | 370 / 0 |

**Ce que la mesure dit de ce que le regard ne prend pas, lu et non supposé** :

- **Aucune forme déclarée n'est prise (0 sur 761)**, et les scores le montrent ex æquo : `[Accelerate]` n'a rien à
  gagner dans une lecture qui ne lit pas l'épuisement ; `[Repeat]` sur `Double Trouble` ou `Hard Bargain` rend le
  même état parce que le gain passe par une SECONDE question (« *You may reveal a unit… and draw it* ») à laquelle
  la copie répond par l'aveu du défaut, qui décline. Ex æquo, la forme nue, première de l'offre, l'emporte.
- **Cacher reste rare (2 sur 308)** : l'offre de `hide:` porte presque toujours une carte que la même offre permet
  de jouer — la condition du cadrage la joue alors. L'une des deux cartes cachées (`ogn-083-298`, `Voilbear`) a été
  rejouée depuis la case, en Reaction, par `best_after:uniform` ; l'autre (`sfd-070-221`, `Rumble`) est la carte
  du second gel (ci-dessous) et, sur le code final, n'a pas été rejouée avant la fin de sa partie.
- **Le remplacement optionnel n'a pas été offert au siège `plays_everything`** sur ces paires (les 18 offres sont
  toutes côté `deck_plan`).

**Les deux gels trouvés et corrigés** — chacun rejoué seul par `--seed`, puis par un test :

1. **`Teemo` / `Voilbear`, `plays_everything` au siège 2, graine 14** — « *Rule 444: seat 1 is a CPU seat and left a
   Pending Chain Item nothing can pay* », DANS une copie : la copie jouait une carte de Main Phase puis la payait
   par la 444, dont les options ne comptent pas une unité qui s'épuise pour de l'Energy ; le siège réel tape
   d'abord. Corrigé dans la copie (`RiftboundLookahead` `#taper-d-abord`) — un défaut de la task, pas du moteur.
   `PlaysEverythingTest::test_a_copy_pays_a_main_phase_play_the_way_the_seat_does`.
2. **`Rumble Champion Deck` / `Garen`, `plays_everything` au siège 1, graine 5** — « *Rule 337.1: the Pending Chain
   Item stopped being playable mid-choice* » : une carte CACHÉE qui cible (`sfd-070-221`), jouée depuis sa Facedown
   Zone en Reaction, se relisait comme depuis la main une fois sa cible désignée — ni `[Reaction]` (811.6), ni coût
   [0] (421.3) —, donc injouable. **Un défaut ANTÉRIEUR du moteur**, que le chemin humain aurait rencontré de la
   même façon ; aucun siège CPU ne cachait avant cette task. Corrigé dans
   `RiftboundPlayableCards::pending()` (`#la-pendante-cachee`).
   `PlaysEverythingTest::test_a_hidden_card_that_targets_stays_playable_once_its_target_is_chosen`.

**Les références `deck_plan` n'ont pas bougé**, rejouées avec le code final : les neuf paires rendent exactement le
tableau d'entrée (`#entree-176`), score et pas.

**Ce que le regard coûte** : une partie où un siège regarde plus loin prend ~1,5× le temps d'une référence (Lux /
Garen : 413 s contre 272 s pour 30 parties, `--no-debug`).

<a id="defaut-176"></a>
### ⚖️ du défaut — posé à Raulnet, non tranché

**Faut-il faire de `plays_everything` le défaut du plugin ?** Les chiffres sont ceux de `#sortie-176`, sans verdict :

- **A — garder `deck_plan`** : les références et les plateaux e2e ne bougent pas ; `plays_everything` reste un
  profil de mesure, sélectionnable par `cpu:plays_everything` et à l'écran de création.
- **B — `plays_everything` devient le défaut** : sur les mêmes decks aux mêmes sièges, le siège 1 passe de 93 à 122
  victoires sur 270, le siège 2 de 177 à 176 ; `Lux Proving Grounds` passe de 12-18 à 28-2, `Endless Jinx` de 10-20
  à 19-11, `Voilbear` (contre `Orn`) de 15-15 à 21-9, `Jayce` de 10-20 à 8-22. **Ce que B coûte** : ~1,5× le temps
  d'une partie CPU ; neuf références CPU et les plateaux e2e à re-dériver ; des poids `uniform` qui n'ont jamais été
  réglés ; une copie qui connaît l'ordre du deck (`RiftboundLookahead` `#ce-quelle-sait`). **Ce que B ne heurte PAS** :
  l'[ADR 0090](../adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md) — `plays_everything` n'est pas un profil
  `measured`, il existe dans toute base fraîche.

<a id="couverture-176"></a>
### La couverture — `make effects-coverage` et par Set, rejouées après

| | avant (`main` `8f0ab3fd`) | après |
|---|---|---|
| jouables avec effet / sans effet / refusées | 173 / 735 / 272 | **173 / 735 / 272** |
| OGN / OGS | 84 / 269 / 0 ; 9 / 15 / 0 | **84 / 269 / 0 ; 9 / 15 / 0** |
| SFD / UNL / VEN | 34 / 195 / 58 ; 25 / 146 / 117 ; 21 / 110 / 97 | **34 / 195 / 58 ; 25 / 146 / 117 ; 21 / 110 / 97** |

**Écart nul, attendu** : la task n'ouvre aucune carte.

## Journal des .agent

- **`.agent/ai.md`** (importé par `src/Core/AI/`, `src/Core/Optimizer/`, `src/Plugin/Riftbound/Game/Decision/`) : une
  phrase au présent et un lien vers l'[ADR 0103](../adr/0103-un-profil-regarde-un-pas-plus-loin-sur-une-copie.md) —
  un profil de plus regarde un pas plus loin, sur une copie, poids `uniform`.
- **`src/Plugin/Riftbound/.agent/database.md`** (consulté par ancre, importé par personne) : deux lignes au tableau
  des valeurs de `decided_by` — `best_after:{profil}`, sous tout `kind` qu'elle couvre, et
  `{ordre}+hides_what_it_cannot_play`.
- **ADR 0103** : les ⚖️ n°1 et n°2 de ce dossier, mot pour mot ; `docs/adr/README.md` régénéré (`make adr-index`).
- **Aucun schéma d'état** : `decided_by` est une chaîne du plugin, `detail.scores` a la forme de la task-31, et
  `OfferedAction::$instanceId` est une vue, pas un payload.
