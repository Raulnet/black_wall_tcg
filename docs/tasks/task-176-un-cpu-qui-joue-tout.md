# Task 176 — Un CPU qui joue tout ce qu'on lui offre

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
