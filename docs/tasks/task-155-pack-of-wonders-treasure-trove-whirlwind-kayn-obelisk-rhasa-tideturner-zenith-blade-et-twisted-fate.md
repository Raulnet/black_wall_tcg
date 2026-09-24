# Task 155 — Pack of Wonders, Treasure Trove, Whirlwind, Kayn, Obelisk of Power / The Arena's Greatest, Rhasa, Tideturner / Zenith Blade, Twisted Fate

**Cadrée le 2026-09-24 (plan 25, deuxième task)** : les rangs `ogn-181` à `ogn-200`, avec `ogn-284`,
`ogn-290` et `ogn-262` tirées à leur mécanique. Part au merge de la 154. Mêmes règles de plan que la
154 ; les numéros de règle se relisent au lancement.

## Le fait — RELEVÉ (main `91f97800`, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Pack of Wonders | 181 | `targeting_effect` | `return:filter:hasKeywordIds` |
| Treasure Trove | 186 | `unemitted_event` | `left_board` |
| Whirlwind | 187 | `unsupported_field` | `optional:return` |
| Kayn, Unleashed (×2) | 189 | `unsupported_ability` | `static:condition:ordinal_occurrence` |
| Obelisk of Power / The Arena's Greatest | 284 / 290 | `unsupported_trigger` | `filters:ordinal_occurrence:scope:this_game` |
| Rhasa the Sunderer | 195 | `unsupported_ability` | `static:cost_modifier:countedBy:zone` |
| Tideturner | 199 | `unsupported_effect` | `optional:sequence` |
| Zenith Blade | 262 | `targeting_effect` | `optional:sequence` |
| Twisted Fate, Gambler | 200 | `unsupported_field` | `reveal.target:zone:rune_deck` |

## 1. Pack of Wonders — rendre un « *[Hidden] card* » : une carte FACE CACHÉE est un objet (421, 811, 107.3)

« *Return another friendly gear, unit, or [Hidden] card to its owner's hand.* » Trois populations en
union ; la troisième est une carte dans une zone face cachée, dont le mot-clef `Hidden` (811.5, une
caractéristique vérifiable) se lit sur la carte. `hasKeywordIds` doit accepter une carte cachée comme
membre de la population (le moteur 08 « cacher et face cachée » dit ce qu'un siège peut en voir : la
sienne, oui ; celle d'un adversaire, non — 128.6). Le `return` d'une carte cachée la rend à son
propriétaire et libère l'occupation (107.3.b).

## 2. Treasure Trove — l'événement `left_board` (319.6, 124.1)

« *When this leaves the board, draw 1 and channel 1 rune exhausted.* » `UnemittedEvent::LeftBoard`
existe et n'a **aucun émetteur** : le kill, le recycle, le banish, le return sortent tous du Board, et
chacun doit émettre le même fait (une émission au point commun de changement de zone, pas une par
action — moteur 09, zones et contrôle). La déclenchée s'évalue avec les **dernières informations
connues** (359.3.f.3 : la source n'est plus sur le Board quand l'effet se résout). L'activée
`[C], exhaust: Kill this` est écrite.

## 3. Whirlwind — « *each player MAY return* » dans l'ordre du tour (355.10.e, 411.1)

La forme de la 154 n°7 avec un `optional` par siège : à partir du joueur suivant, chaque joueur choisit
s'il rend une unité à la main de son propriétaire (n'importe quelle unité, pas seulement la sienne) et
laquelle. N questions à un rang, chacune optionnelle (`you may` → la 71/80 `cost_gated:optional` ne
s'applique pas : ici c'est l'effet qui est optionnel, 383.3.a.3 par analogie pour un sort).

## 4. Kayn — « *If I have moved twice this turn, I don't take damage* » (383.3.e.1, 437, 727)

Une passive conditionnée par un **compte** d'un fait du tour (`TurnLedger` : mouvements de cette
unité ce tour ≥ 2) dont l'effet est une prévention totale (437, la sorte `prevent` de la 151 à montant
illimité). Le compte se lit, jamais ne se stocke ; la prévention est une passive active tant que la
condition tient (727.1.b.2 par analogie). Le `ordinal_occurrence` existe pour les déclenchées ; il faut
sa forme pour une **condition** de passive (`ConditionalPassiveShape`).

## 5. Obelisk of Power et The Arena's Greatest — « *each player's FIRST Beginning Phase* » (115.2, 483.7, 485.7)

Une occurrence ordinale à l'échelle de la **partie**, par joueur : le premier tour de chacun. Le
snapshot sait déjà quel tour est le premier d'un siège (le montage l'écrit : 485.7 lit « le joueur qui
joue second »). Le déclencheur `scope:this_game` se résout par « ce siège n'a pas encore eu de
Beginning Phase », un fait dérivable du numéro de tour et de l'ordre des sièges (735-738 depuis la 150,
la file des tours : le premier tour reste le premier même si un tour supplémentaire s'insère).
Contrôle d'un battlefield : 190.6.a, l'effet est celui du **contrôleur** du battlefield, mais la règle
dit « that player » — le joueur dont c'est la phase, pas le contrôleur.

## 6. Rhasa — « *I cost [1] less for each card in your trash* » (356.4, 206, 108.2)

`CostModifierShape::countedBy()` compte déjà des choses (151) ; il lui faut la zone `trash` du
contrôleur comme population. Une remise plancher 0 sur l'énergie seule (356.4.e/f : la remise ne touche
pas la Power). L'affichage du coût remisé dans l'offre suit `#le-total-cost` (moteur 15).

## 7. Tideturner et Zenith Blade — une SÉQUENCE optionnelle (383.3.a.3, 433, 420, 423)

*Tideturner* : « *you may choose a friendly unit. Move me to its location and it to my original
location* » — c'est **Swap** (433) entre deux positions, optionnel dans son ensemble. *Zenith Blade* :
« *Stun an enemy unit at a battlefield. You may move a friendly unit to that enemy unit's battlefield* »
— un `stun` obligatoire puis un `move` optionnel dont la destination est celle de la première cible. Le
refus `optional:sequence` dit que le compilateur accepte un `optional` sur une action et pas sur une
séquence : lever ça, c'est porter le `you may` au niveau de la séquence, décidé une fois (383.3.a.3 :
décidé à la résolution). **⚖️ n°1** — Tideturner en `swap` (433, une action nommée) : **A**, un
`ExecutableEffect::Swap` de deux positions ; B, deux `move`. A recommandée : c'est le mot du règlement.

## 8. Twisted Fate — révéler le dessus du RUNE DECK, puis un mode par domaine (424, 161.2.b, 387.1.b)

« *reveal the top rune of your rune deck, then recycle it. Do one of the following based on its domain* »
Un `reveal` dont la zone est le Rune Deck (424 sur une zone non publique, 108), un `recycle` de rune
(161.2.b : retour au Rune Deck), puis un **mode déterminé par une caractéristique** de la carte révélée
(387.1.b : « Do one of the following » où le choix est fait par le jeu, 355.10.d — programmatiquement
choisi, donc **pas une décision de siège**). Trois modes déjà tous écrits (deal split, draw, stun).
Attention à `[Fury]` : « *Deal 2 to an enemy unit here and 1 to all other enemy units here* » = une cible
+ un `each` — deux actions.

## Ce qui existe (fichiers)

- `Game/Trigger/UnemittedEvent.php` (`LeftBoard`), `Game/Action/*` (les sorties du Board),
  `Game/Trigger/TurnLedger.php`, `Service/GameSetup/ConditionalPassiveShape.php`,
  `CostModifierShape::countedBy()`, `OptionChoiceShape.php`, `RiftboundModeChoice.php` ;
- `Game/Action/Hide.php`, `Game/Battlefield.php` (`occupancy`), `RiftboundHiddenCards.php`,
  `RiftboundHideView.php` ; `Game/Boardgame::$turnQueue` (1.61) ; `Game/Play/PlayCard.php`
  `#chaque-siege-joue` ; `ActiveEffect` sorte `prevent` (151).

## Tranches

- **T1** — Treasure Trove (n°2), Rhasa (n°6), Pack of Wonders (n°1).
- **T2** — Obelisk / Arena's Greatest (n°5), Kayn (n°4), Whirlwind (n°3).
- **T3** — Tideturner / Zenith Blade (n°7, ⚖️ n°1 en A), Twisted Fate (n°8).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen, `Zed Lex 1` / `Kennen Miracle Yt`
  (Rhasa, Tideturner), `Annie Proving Grounds` / `Endless Riches Jinx` (Arena's Greatest), 30 parties
  chacune, 0 gel ; les six autres textes n'ont aucune liste au corpus : tests de moteur, plateau
  pré-monté quand le geste est joueur (Pack of Wonders, Zenith Blade) ; `make db-e2e`, `make js-e2e`,
  indices régénérés.

## Sortie attendue

−9 textes OGN (10 impressions) ; `left_board` émis ; aucun schéma attendu (`swap` est une action, pas
une donnée) — si `TurnLedger` doit porter un compte de mouvements par unité, le dire et monter avec
son ADR.
