# Task 194 — VEN, rangs 2 à 29 : de Sona, Harmonious à Ol' Poro

**Cadrée le 2026-10-07 (plan 30, première task)**, part après la fin d'UNL (187) et son reliquat
(191 → 193). Règles des plans 27 et 29 inchangées : ordre de collection, code générique (écrit pour
X, jamais pour la carte imprimée), numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé
d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son
coût, ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5 (étape 11 du runbook
de la 188).

Le plan 30 dépile VEN par rang en huit tasks de ~10 textes : **194** (2-29), 195 (34-55), 196
(59-80), 197 (82-98), 198 (99-113), 199 (114-132), 200 (134-156), 201 (157-166, les battlefields,
et la fin du Set). Relevé sur `main` `44cbdbe1` : **VEN 97 impressions refusées / 79 noms**, sur
237 cartes (21 / 119 / 97).

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Sona, Harmonious | sp2-006 | unité Champion | `targeting_effect` | `conditional:then:ready` | — |
| Dune Surfer | 4 | unité | `unsupported_ability` | `static:operation:ignore_keyword` | — |
| Consuming Curse | 10 | sort | `unsupported_node` | `modifier:attribute:bonus_damage` | — |
| Shadow Assassin | 13 | unité | `unsupported_ability` | `replacement:entered_board:condition:zone:trash` | Zed Champion Deck |
| Decree of Rage | 15 | sort | `targeting_effect` | `deal_damage:filter:domainIds` | — |
| Morgana, Vindictive | 17 (et 186) | unité Champion | `unsupported_node` | `marked_damage` | Zed Champion Deck |
| Endless Riches | 22 | gear | `targeting_effect` | `banish:determiner:all` | Endless Jinx, Endless Riches Jinx |
| Affectionate Poro | 24 | unité | `unsupported_node` | `conditional:named:has_been_dealt_damage_this_turn` | — |
| Esteemed Hierophant | 25 | unité | `unsupported_ability` | `static:action` | — |
| Ol' Poro | 29 | unité | `unsupported_ability` | `static:permission:duration:until_turn` | — |

Dix textes, onze impressions ; trois listes de référence en jouent.

## 1. Sona, Harmonious — « *At the end of your turn, if I'm at a battlefield, ready up to 4 friendly runes.* » (383.1, 390.2, 415.1)

Un déclencheur « at » (383.1 : un point du tour) à la fin du tour du contrôleur, conditionné par le
lieu de la source (`is_at_battlefield`, condition de source comme Pyke, 184), avec un Ready
collectif « up to 4 » (le `ready up to 2 runes` existe, 181). Relever **quel événement** le moteur
crie à la fin du tour (le Cleanup, 323, ou une fin de tour avant lui) et où un « at the end of your
turn » se range : c'est le premier du corpus exécutable — l'écrire pour X (tout « at the end of »).

## 2. Dune Surfer — « *You ignore [Tank] while assigning combat damage here.* » (815.1.b, 815.1.c, 465.2.c)

Une passive qui **retire une contrainte d'assignation** (815.1.c : Tank altère comment le joueur
assigne) pour le contrôleur, à son lieu. Le `PaymentSolver` du Combat (465.2.c.3-4) lit Tank et
Backline ; il doit lire une exemption par joueur et par lieu. Écrire « ignore [X] » pour tout
mot-clef d'assignation (Backline 826 aussi) — un `static:operation:ignore_keyword` générique, que
`Decree of Insight` (61) et `Heisho` (158) partagent.

## 3. Consuming Curse — « *Deal 2 to a unit at a battlefield. This deals 1 Bonus Damage for each card with this name in your trash.* » (713, 714.1, 715)

Un Bonus Damage **à montant dérivé** (le compte des cartes du même nom au Trash du contrôleur, lu à
la résolution — `DerivedAmount`, un compte par nom en zone ; `Shadowblade Lurker` (96) compte « by
name » aussi). Le Bonus Damage existe (170, `BonusDamage`) sur une valeur fixe ; le rendre dérivé.

## 4. Shadow Assassin — « *I enter ready if you have a card with my name in your trash.* » (369.3, 370.3)

Le Replacement d'entrée conditionnel (179, 184) avec une condition d'**existence en zone** par nom
(`zone:trash`, « a card with my name » : le nom de la source — `CopyOf` de la 181 porte l'id de la
carte copiée, le nom se lit sur la carte). Une liste.

## 5. Decree of Rage — « *[Action]. This can't be countered. Deal 4 to an enemy Calm unit.* » (425.1, 425.1.a, 164.1)

Deux choses : une cible filtrée par **domaine** (`domainIds` : Calm — les domaines sont au
vocabulaire fermé, 164.1 ; `Decree of Strength` (85), `Decree of Unity` (131), `Decree of Discord`
(107) portent le même filtre : l'écrire une fois), et **« can't be countered »** : une passive de
sort qui rend le `counter` (425) sans effet sur cet item — relever si le `counter` (165, 182) sait
lire une immunité.

## 6. Morgana, Vindictive — « *[Ambush]. When you play me, deal damage to a unit equal to the damage marked on it.* » (822, 417.1.b, 417.1.c, 142)

Un Deal au montant dérivé des **dégâts marqués** sur la cible (417.1.b-c : marqués par unité, lus à
la résolution — `marked_damage` n'est pas une lecture de `DerivedAmount`). Deux impressions, une
liste.

## 7. Endless Riches — « *When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from anywhere other than your Main Deck, banish it instead.* » (427, 440.1, 443.1, 443.2, 315.4, 419.1.a, 369.1, 370.1.b)

**Quatre textes**, un gear de combo joué par deux listes de référence :

- un Play Effect qui bannit **toute** la main et le Trash (`banish:determiner:all` : la population
  entière de deux zones, pas une cible) puis `[Burn 7]` (440, existe) ;
- **Skip your Draw Phase** (443 : remplacer l'événement par rien — relever comment la Draw Phase
  315.4 est jouée et poser le Skip comme un Replacement sur la tâche 315.4.b) ;
- **jouer depuis le Trash** sans coût alternatif (419.1.a : une origine de jeu de plus, ouverte par
  une passive de gear — l'origine Trash existe depuis la 179 pour un coût écrit ; ici le coût est
  le coût imprimé) ;
- un Replacement **permanent** (369.1, « would … instead ») : toute carte qui irait au Trash
  d'ailleurs que du deck est bannie — à poser au point de passage vers le Trash (le `Kill`, le
  Counter, la défausse, la fin de résolution d'un sort), comme `RevealFromDeck` (189) l'a fait pour
  la révélation : **un passage obligé**, pas quatre appels.

C'est la carte la plus lourde de la task. **Décision Raulnet (2026-10-07) : si elle est trop
complexe, elle devient une task dédiée.** Concrètement : si, au relevé d'entrée, le passage obligé
« vers le Trash » ou le Skip de la Draw Phase demande plus qu'une tranche, la carte garde un refus
NOMMÉ ici (raison et coût), et la T3 devient le **cadrage** de cette task dédiée — les quatre textes,
le passage obligé, les sites relevés — écrit dans le dossier, prêt à lancer. Faire entrer trois
textes sur quatre n'est pas une option : le combo repose sur le quatrième, la carte serait fausse.

## 8. Affectionate Poro — « *When a combat that I was in ends, if I haven't been dealt damage this turn, draw 1.* » (459, 466, 417.1)

Un déclencheur sur **la fin d'un Combat** où la source a participé (relever si `GameEvent` crie la
fin d'un Combat et avec quelles unités) et une condition sur un fait du tour **par instance** (« I
haven't been dealt damage this turn » : les dégâts subis par cette unité ce tour, au registre —
`has_been_dealt_damage_this_turn`).

## 9. Esteemed Hierophant — « *While you control 7 or more runes, prevent all damage that enemy spells and abilities would deal to me.* » (437, 437.1.b, 364.3.a)

Un Prevent **permanent et conditionnel** (437.1.b : montant « all », source « enemy spells and
abilities », pendant que la condition tient) — le Prevent de la 170 est une entrée retardée
consommée ; ici c'est une passive relue à chaque dégât, filtrée par la **source** (sort ou capacité
ennemie, pas le Combat). Le compte des runes contrôlées existe (KPI, `PlayerStat`).

## 10. Ol' Poro — « *I can't be played on your first, second, or third turns.* » (366.1, 115.1.c, 419.2.a)

Une passive **hors du Board** (366.1 : s'applique d'où la carte se joue) qui interdit le jeu
jusqu'au quatrième tour du contrôleur — le compte des tours d'un joueur existe
(`Boardgame::turnsStartedBy()`, 171, avec son écart du tour additionnel nommé). Une
`PassivePermission` de jeu bornée par le tour.

## Ce qui existe (fichiers)

- `TriggerListener` (`$perTurn`, `$ordinalPhase`, conditions de source), `GameEvent` ;
- le Replacement d'entrée conditionnel (179, 184), `CopyOf` (181) ;
- `BonusDamage` (170), `DerivedAmount`, `DamagePrevention` et le Prevent (170) ;
- le `counter` (165, 182), le filtre de cible (`TargetRequirement`) ;
- `Burn` (440), `AlternatePlayCost` et l'origine Trash (179), `RevealFromDeck` (le passage obligé, 189) ;
- `Boardgame::turnsStartedBy()` (171), `PassivePermission` (166) ;
- le Combat (459-466), `PaymentSolver` (Tank / Backline).

## Tranches

- **T1 — les conditions et les montants dérivés** : Shadow Assassin (n°4), Affectionate Poro
  (n°8), Consuming Curse (n°3), Morgana (n°6), Ol' Poro (n°10).
- **T2 — les filtres et les immunités** : Decree of Rage (n°5, le filtre de domaine pour les trois
  autres Decrees), Dune Surfer (n°2, « ignore [X] » générique), Esteemed Hierophant (n°9), Sona (n°1).
- **T3 — Endless Riches** (n°7) : le passage obligé « vers le Trash », ou son refus nommé.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Zed Champion
  Deck` / Garen (Shadow Assassin, Morgana), `Endless Jinx` / Garen et `Endless Riches Jinx` / Garen
  (Endless Riches — si elle entre, c'est la paire qui bouge le plus) ; 0 gel ; chaque déplacement
  **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 195.

## Sortie attendue

−10 textes VEN (11 impressions). Schéma possible (les dégâts subis par instance au registre, le
Skip de la Draw Phase) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.
