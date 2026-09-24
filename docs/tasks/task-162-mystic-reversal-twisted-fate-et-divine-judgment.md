# Task 162 — Mystic Reversal (le contrôle d'un sort et les nouveaux choix), Twisted Fate (les Reflexive Triggers), Divine Judgment (chaque joueur garde deux de chaque)

**Cadrée le 2026-09-25 (plan 26, quatrième task)**, part au merge de la 161. Les trois textes
d'OGN que chaque task précédente a laissés parce que chacun demande une **mécanique de Chain** que
le moteur n'a pas. Trois textes, trois mécaniques, probablement trois ADR : c'est la task la plus
lourde du plan, et elle finit OGN. Règles relues dans le texte, à confirmer au `grep`. Aucune n'est
dans une liste du corpus.

## Le fait — RELEVÉ (main `14439c8d`, OGN 32)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Mystic Reversal | 080 | `unsupported_effect` | `gain_control:on_chain` |
| Twisted Fate, Gambler | 200 | `unsupported_field` | `reveal.target:zone:rune_deck` (la 155 : Reflexive Triggers) |
| Divine Judgment | 244 | `unsupported_node` | `for_each:reference:each_player` |

## 1. Mystic Reversal — « *Gain control of a spell. You may make new choices for it* » (191.2, 191.2.a-c, 751, 752.1, 752.2, 753, 753.1, 754, 755)

Une Reaction qui cible un **sort sur la Chain** (355.9.a : un item de la Chain peut être cible) et en
change le contrôleur (191.2 : le contrôleur d'un sort choisit cibles et modes) — donc l'item porte un
contrôleur qui peut différer de celui qui l'a joué, et c'est **lui** qui résoudra les « you ». Puis
« new choices » : 752.1 énumère ce qui se refait (lieu de jeu, modes, destinations, **cibles**) et
752.2 ce qui ne se refait pas (les « as you play » et les coûts additionnels optionnels) ; 753 : tout
sous-ensemble, jamais vers un état illégal ; 754 : une nouvelle cible déclenche ses Targeting
Effects ; 755 : aucun coût nouveau. C'est un **arrêt** (le nouveau contrôleur décide) et une
**réécriture des choix d'un item** (`ChainItem::$choices`, la 156). `ExecutableEffect::GainControl`
existe pour des permanents : le refus `on_chain` dit qu'il ne sait pas viser un item. **⚖️ n°1** —
**A**, l'item porte `controllerSeat` (schéma + ADR) et un arrêt `new_choices` qui rejoue la
finalisation des choix listés en 752.1 sur l'offre courante ; B, refuser « new choices » et ne faire
que le contrôle (le moteur ferait **moins** que la carte : permis par la doctrine, mais alors la
carte n'entre pas — la couverture refuse ce qui ment). A, et si la finalisation ne se rejoue pas
proprement, l'agent le dit et la carte reste refusée **par son nom**.

## 2. Twisted Fate — « *Do one of the following based on its domain* » (387, 387.1, 387.1.b, 387.2, 388, 388.1, 388.2, 424, 161.2.b)

387 : un Reflexive Trigger **crée un ou plusieurs Chain Items** quand sa condition est remplie ;
387.1.b : « *Do one of the following* » et l'effet dit **lequel** ; 388.1 : l'item créé est un Pending
Item, ajouté par les étapes de la 398 ; 388.2 : plusieurs items sont créés dans l'ordre. Donc : l'Attack
Trigger de Twisted Fate résout `reveal` (424, du Rune Deck — la lecture de zone que la 155 a nommée)
puis `recycle` (161.2.b : au Rune Deck), puis **pose un nouvel item** dont l'effet est la branche du
domaine révélé — programmatiquement choisi (355.10.d), donc **pas** une décision de siège, mais un
item de plus que l'adversaire peut **répondre** (la fenêtre que la 155 refusait de fermer). Trois
branches écrites (deal split, draw, stun). Ce qu'il faut : un `ExecutableEffect` « pose un Pending
Item dérivé » et la forme d'item qu'il produit (source = la carte, contrôleur = le sien, 191.4.a).
**⚖️ n°2** — schéma : **A**, un item de Chain gagne une origine `reflexive_of: {itemId, branche}`
(ADR) ; l'ordre de la 388.2 pour N items. A. Une fois écrit, les autres « Do this / Do one of the
following » du corpus (à relever : `grep -l 'Do one of the following\|Do this' cards.normalized.json`)
entrent ou se nomment.

## 3. Divine Judgment — « *Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their hands. Recycle the rest* » (411.1, 355.10.e, 416, 355.13)

Quatre populations par joueur, chacune « garde 2, recycle le reste » : la forme de `each_seat_choice`
(154) avec **quatre questions par siège** (ou une question à quatre volets), `up to 2` par
population (355.13 — moins si moins), et le `recycle` du complément (416 ; les runes retournent au
Rune Deck, 161.2.b ; les cartes de la main au Main Deck). Le lanceur choisit aussi. L'ordre des
sièges : à partir du lanceur (pas « next player » ici). Ce qui manque est la **référence
`each_player`** du `for_each` (154 a fait `each_seat_choice` pour une population par siège ; ici
quatre) et le complément d'une sélection (« the rest ») sur des zones différentes. Pas de schéma
attendu si les questions s'enchaînent dans l'arrêt existant.

## Ce qui existe (fichiers)

- `Game/Chain/ChainItem` (`$choices`, contrôleur ?), `RiftboundChainView.php`, `Game/Effect/ExecutableEffect.php`
  (`GainControl`), `RiftboundChoiceActions.php`, `RiftboundTargetChoice`, `RiftboundModeChoice.php`,
  `RiftboundLocationChoice.php` (les choix de finalisation, à rejouer) ;
- `Game/Trigger/*` (Attack Triggers, pose d'un Pending Item — 398), `Ast/Grammar/EffectWrapperParser.php`
  (`Reflexive`), `Game/Action/Reveal`, `Game/Action/Recycle` (`runeToRuneDeck`, 156) ;
- `Game/Play/EachSeatDesignation.php`, `RiftboundEachSeatChoice.php`, `PoolSelection`.

## Tranches

- **T1** — Divine Judgment (n°3).
- **T2** — Twisted Fate (n°2, ⚖️ n°2 en A, schéma + ADR) ; puis le relevé des autres « Do this /
  Do one of the following » du corpus, entrés ou nommés.
- **T3** — Mystic Reversal (n°1, ⚖️ n°1 en A, schéma + ADR ; refus nommé si la finalisation ne se
  rejoue pas).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen identique attendu ; une paire
  Twisted Fate n'existe pas au corpus : tests de moteur, un plateau pré-monté pour Mystic Reversal
  (geste joueur : répondre à un sort adverse) ; `make db-e2e`, `make js-e2e`, indices ; **le relevé
  par Set complet** de fin de plan (SFD entier par motif, cartes nommées : le plan 27 se cadre dessus).

## Sortie attendue

−3 textes OGN (3 impressions) : **OGN → 0**, publié tel quel s'il reste une carte refusée par son
nom ; deux schémas probables.
