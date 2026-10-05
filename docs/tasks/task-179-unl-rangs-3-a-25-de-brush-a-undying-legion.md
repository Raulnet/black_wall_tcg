# Task 179 — UNL, rangs 3 à 25 : de Brush à Undying Legion

**Cadrée le 2026-10-05 (plan 29, première task)**, sur le relevé d'UNL que la 171 a rendu
([`#releve-unl`](task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#releve-unl), `main` `5b66b223` :
185 / 792 / 203, UNL **108 impressions refusées / 88 noms**). Règles du plan 27 inchangées : ordre
de collection, code générique (écrit pour X, jamais pour la carte imprimée), numéros **relus dans le
texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une carte qui n'entre pas garde
un refus nommé avec sa raison et son coût. ADR 0065 tenu (mécanique et décision découplées), zéro
ligne de JS (un écart d'écran se consigne dans `plateau.md`).

Le plan 29 dépile UNL par rang en neuf tasks de ~10 textes : **179** (3-25), 180 (31-51), 181 (53-82),
182 (83-108), 183 (118-142), 184 (144-163), 185 (164-177), 186 (181-200), 187 (205-215, les huit
battlefields, et la fin du Set).

## Le fait — RELEVÉ (main `5b66b223`, UNL 108 impressions / 88 noms)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Brush (jeton) | t03 | `unsupported_effect` | `optional:replace` | — (créé par Green Father) |
| Buff (jeton) | t04 | `unsupported_ability` | `static:permission:multiple_buffs` | — |
| Towering Pairofant | 8 | `unsupported_ability` | `replacement:entered_board:condition:event_occurred` | Vi Champion Deck |
| Lotus Trap | 13 | `unsupported_effect` | `double:attribute:none` | — |
| Monster Harpoon | 14 | `unsupported_node` | `conditional:replaces_previous:existence:named_conditions` | — |
| Right of Conquest | 15 | `unsupported_node` | `count:filter:type:battlefield` | Vi Champion Deck |
| Scorchclaw | 16 | `unsupported_ability` | `replacement:entered_board:condition:comparison` | — |
| Square Up | 17 | `unsupported_ability` | `additional_cost:repeat:discard` | Vi Champion Deck |
| Dancing Grenade | 20 | `unsupported_effect` | `play:source:controller_of_binding` | — |
| Undying Legion | 25 | `unsupported_ability` | `static:optional:alternate_cost:legion` | — |

Dix textes, dix impressions. Avec le ⚖️ n°1 en A, **Green Father** (rangs 195 et 233, trois
impressions, `unsupported_effect` `replace`, liste Best Of Ivern Rqutrecht) entre dans cette task et
quitte la 186.

## 1. Brush — « *Bird, Cat, Dog, Poro, and Ivern units here have +1 [M]. — When you score here, you may replace this with the battlefield it replaced.* » (438, 438.1.a, 438.5, 438.7, 438.7.b, 438.7.c, 184)

Un **jeton de Battlefield**. Deux textes : une passive de lieu à filtre de **tags** (le `FriendlyGrant`
`$anySide` des battlefields de la 159, le tag lu par `TagVocabulary` de la 113 — « here » vaut pour
les unités des deux joueurs, la carte ne dit pas « friendly ») et un déclencheur de Score optionnel
dont l'effet est le **Swap Back** de la 438.7 : le jeton cesse d'exister et la carte d'origine revient
à sa place en héritant des effets et statuts courants (438.7.b) ; rien en Banishment → jamais
(438.7.c).

**⚖️ n°1 — A** : écrire la 438 **entière** ici, avec son seul producteur — `Green Father` (« *When
you conquer or hold, you may exhaust me to replace that battlefield with a Brush battlefield token* »,
un Legend) —, parce qu'un jeton sans producteur n'est jouable par aucune paire CPU et que les deux
cartes sont la même règle. Le Battlefield remplacé va en Banishment comme **Replaced** et non comme
Banished (438.4, 438.5, 438.5.a) ; le jeton est le **même Game Object** pour ce qui le visait
(438.1.a) : contrôle, unités présentes, carte face cachée, Score déjà pris ce tour restent ceux du
lieu. B : refus nommé des deux, la 438 confiée à la 186. **A**, schéma attendu (le lieu remplacé doit
se relire depuis l'état).

## 2. Buff — « *A unit may have no more than one buff at a time.* » (702.3, 702.3.a)

Le carton-rappel du compteur, et son texte **est** la 702.3. Relever d'abord ce que le moteur fait
d'un second Buff posé sur une unité déjà Buffée (`buffs: int` depuis le schéma 1.58 — lire qui peut
monter au-delà de 1 et sous quelle règle). Si la 702.3.a est appliquée, la carte entre comme une
passive sans effet propre, la stance de `[Unique]` (169) ; si elle ne l'est pas, c'est un défaut à
nommer et à corriger par la règle, pas par la carte.

## 3. Towering Pairofant — « *[Assault]. If a unit died this turn, I enter ready.* » (369.3, 370.3)

Un Replacement d'entrée (369.3) sous condition d'un **fait du tour** : une unité (n'importe laquelle,
la carte ne dit pas « friendly ») est morte ce tour — au registre du tour (`TurnLedger`). Le motif
`replacement:entered_board:condition:*` porte aussi `Shadow Watcher` (37 : une unité AMIE morte
pendant TA Beginning Phase), `Scorchclaw` (n°7), `Bandle Soldier` (151) et `Wuju Master` (191) :
l'écrire générique sur le prédicat ; celles dont le prédicat existe entrent en avance, les autres
gardent un refus qui nomme l'obstacle suivant.

## 4. Lotus Trap — « *[Hidden]. [Reaction]. Choose a unit…* » : le doublement (432, 432.1.a)

Texte tronqué au relevé — le lire en entier au lancement. Le refus `double:attribute:none` dit que
l'attribut doublé n'est pas lu. 432.1.a : doubler crée un effet qui module l'attribut du montant
**courant au moment de l'action** pour la durée dite — un `ModifierInstruction` au montant dérivé
(`DerivedAmount::ofBoundStat()`, 121), snapshotté à l'application (477.3.b, la 92). Jouée depuis la
face cachée, sa cible se prend au lieu où elle était cachée (811.1.d.2).

## 5. Monster Harpoon — « *[Action]. Deal 2 to a unit at a battlefield. If you control a facedown card, deal 4 to it instead.* » (369.1, 421, 811.5.a)

Un « instead » qui remplace l'instruction précédente par une condition d'**existence** : le
contrôleur a une carte face cachée (à n'importe quel lieu qu'il contrôle). Le `replaces_previous`
existe (Combat Experience et d'autres le partagent) ; ce qui manque est la condition nommée. Un seul
Deal de 4, pas 2 puis 4.

## 6. Right of Conquest — « *Draw 1, then draw 1 for each battlefield you or allies control.* » (190.2, 190.2.b, 483.2.a)

Le compte des battlefields contrôlés : `PlayerStat::OtherBattlefieldsControlled` (171, Seat of Power)
en est la variante « other » ; ici tous. « *or allies* » sans référent en Duel, la lecture de la 171.

## 7. Scorchclaw — « *[Hunt 2]. [Level 3][>] I have +1 [M] and enter ready.* » (823.1.c, 824.1.b.1, 824.1.c, 369.3)

`[Hunt 2]` : relever si `Hunt` est écrit pour X (823.1.c.3, 823.2 — les valeurs accordées se
somment). La Dependent Ability de `[Level 3]` porte **deux** effets : une passive de Might (le
`static:level` existe) et un Replacement d'entrée (n°3), dont la condition est une comparaison d'XP
du contrôleur lue **au moment où la carte entre** (370.3 : évalué en entrant dans la zone).

## 8. Square Up — « *[Repeat] — Discard 1. Give a unit [Assault 4] this turn.* » (820.1.c, 820.1.c.1, 820.1.d, 820.2, 356.2.b)

Un `[Repeat]` dont le coût est une **action** et non des ressources. 820.1.c.1 : c'est un Additional
Cost payé aux étapes de jeu de la carte — le chemin du coût optionnel composite (126) et de la
défausse en coût. La carte défaussée est choisie au paiement ; l'exécution répétée refait ses choix
(820.2, 820.2.a : la seconde cible peut différer). Les « when you discard me » partent (178, entrée 1).

## 9. Dancing Grenade — « *Deal 2 to a unit. Its controller may play this spell again for [A]. If they do, this deals 1 additional Bonus Damage for each time this spell has dealt damage…* » (712, 713, 417.4, 417.5)

Texte tronqué — le lire en entier. Trois choses neuves : **un autre joueur** (le contrôleur de
l'unité visée) se voit offrir de jouer CE sort, pour un coût écrit ; le sort rejoué change de
contrôleur (`playedBy`, 162) et repasse par les étapes de jeu (cible, paiement) ; un **compte porté
par le sort** (le nombre de fois qu'il a infligé des dégâts) alimente son Bonus Damage. Relire où va
la carte entre deux jeux (elle ne passe pas par le Trash de son propriétaire si elle est rejouée —
à établir par le texte et la règle des sorts joués par un effet, 390.3.a).

**⚖️ n°2 — A** : l'écrire — l'offre faite au siège du contrôleur de la cible par un oui / non
existant (`rescost:`, comme Card Sharp), le sort joué en résolution par la frame parquée (ADR 0070,
la 161), le compte sur l'item de Chain avec schéma. B : refus nommé avec son coût. **A.**

## 10. Undying Legion — « *[Legion][>] You may play me from your trash for [3][C].* » (812.1.b.1, 812.1.c, 366.1)

La 366.1 cite la carte : la passive ne s'applique que lorsqu'elle est au Trash. Une **origine de
jeu** de plus (le Trash, après la main, la Champion Zone et la face cachée) à un **coût alternatif**
écrit, ouverte seulement quand `[Legion]` est active (812.1.c : une AUTRE carte finalisée par ce
joueur ce tour, `CardFinalized` de la 111). Le Trash est Public : l'offre se sert aux deux sièges
sans masquage. `Death from Below` (186) et `Jhin` (89) partagent « play … for [coût] » : lire le coût
alternatif génériquement.

## Ce qui existe (fichiers)

- `FriendlyGrant.php` (`$anySide`, `$tags`), `TagVocabulary`, les battlefields de la 159 et de la 171 ;
- `TurnLedger`, les Replacements d'entrée (`Accelerate`, Master Yi), `static:level` ;
- `DerivedAmount::ofBoundStat()` (121), le snapshot d'un montant (92) ;
- `PlayerStat::OtherBattlefieldsControlled` (171) ;
- le coût optionnel composite (126), `[Repeat]` en ressources (42, 171 Marai Spire), la défausse en coût ;
- `EachSeatMayInstruction` (171), `playedBy` (162), la frame parquée (ADR 0070) ;
- `Hide.php`, jouer depuis la face cachée (135), `CardFinalized` / `[Legion]` (111).

## Tranches

- **T1** — les entrées et les passives : Towering Pairofant (n°3), Scorchclaw (n°7), Buff (n°2),
  Right of Conquest (n°6).
- **T2** — les sorts : Lotus Trap (n°4), Monster Harpoon (n°5), Square Up (n°8), Undying Legion (n°10).
- **T3** — Brush et Green Father (n°1, ⚖️ n°1), Dancing Grenade (n°9, ⚖️ n°2).
- **T4 — la mesure** : couverture globale ET par Set (`var/set-coverage.php`), carte à carte ;
  paires CPU 30 parties, « avant » rejoué sur la base : Lux Proving Grounds / Garen Proving Grounds
  (référence **12-18 / 21 614**), `Vi Champion Deck` / Garen (Pairofant, Right of Conquest, Square
  Up), `Best Of Ivern Rqutrecht` / Garen (Green Father, Brush) ; 0 gel ; chaque déplacement
  **expliqué par la carte**, graine par graine ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; `.agent` du plugin
  par ancre ; le relevé d'UNL restant, par rang, pour que la 180 parte sur un fait frais.

## Sortie attendue

−10 textes UNL (10 impressions), plus Green Father (3) ; UNL 108 → ~95. Schéma attendu pour la 438
(et le compte de Dancing Grenade) — un numéro, un ADR (prochain : **0110** ; schéma courant 1.75,
CardAst 2.167, 4 042 tests).
