# Task 194 — VEN, rangs 2 à 29 : de Sona, Harmonious à Ol' Poro

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 38 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-a4dd3186586bce170` (branche `worktree-agent-a4dd3186586bce170`), **opus-moteur**, 2026-10-08, sur `main`
`aac92070` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `aac92070` avant toute chose).
**Neuf textes VEN entrent sur les dix du cadrage (dix impressions sur onze), plus quatre par le code générique : VEN
refusées 92 → 79** ; couverture 217 / 917 / 204 → **221 / 926 / 191** ([`#couverture-194`](#couverture-194)). **Aucun
schéma d'ÉTAT** ne monte (tout se relit de l'état stocké ou du corpus) ; **CardAst 2.172**
([ADR 0122](../adr/0122-schema-cardast-2-172-la-portee-dun-mot-clef-ignore.md)), deux artefacts réécrits (`Dune Surfer`,
`Heisho`). `Endless Riches` garde son refus nommé et sa **task dédiée est cadrée** ([`#endless-riches-194`](#endless-riches-194)).

- **T1 — les conditions et les montants dérivés.**
  - **`Shadow Assassin`** : une PRÉSENCE au Trash du contrôleur (`ExistenceConditionShape` `#ton-trash`, 108.2.d),
    comparée par NOM imprimé (`TargetRequirement` `#du-nom-de-la-source`, `PrintedCharacteristics::nameOf()`, 132.1) —
    deux impressions ont deux `cardId` et un nom. Le Replacement d'entrée existant (369.3, 370.3) la lit.
  - **`Consuming Curse`** : « *This deals 1 Bonus Damage for each card with this name in your trash* » n'est pas un
    pas de plus mais le Bonus du Deal d'avant (713, 715.1) — `EffectStep` `#son-bonus-de-degats`, un `DerivedAmount`
    de compte au Trash lu à l'exécution (`EffectExecutor` `#le-bonus-du-sort`), ajouté par cible au Bonus des sources
    du Board, compté par le Prevent (437.1.a.1).
  - **`Morgana, Vindictive` ×2** : `DerivedStat::MarkedDamage` (417.1.b, 417.1.c), lu sur la cible du pas LUI-MÊME
    (`RiftboundEffectCompiler` `#sa-propre-cible` — la liaison du pas est mise à la table au rang qu'il va prendre).
  - **`Affectionate Poro`** : « *if I haven't been dealt damage this turn* » — `SourceDamagedThisTurn`, au REGISTRE du
    tour (le cri `deal_damage` porte l'unité blessée ; un soin efface les dégâts marqués, pas le fait), et la négation
    d'une condition (`Not`, 740) lue par `logicalPredicate()`. Le déclencheur `combat_ended` existait (466.7).
  - **`Ol' Poro`** : `PassivePermission::BePlayed` lu depuis la main (366.1), borné par `$untilOwnTurn` = 4 (115.1.c,
    `Boardgame::turnsStartedBy()`), refusé par `PlayPermissions::forbids()` — aucune Location n'est offerte.
- **T2 — les filtres et les immunités.**
  - **`Decree of Rage`** : le filtre de domaine (`TargetRequirement` `#lun-de-ces-domaines`, 164.1), écrit UNE fois,
    lu par la vue et par `BoardPopulation` ; « *This can't be countered* » était déjà lu (task-100,
    `RestrictedPermission::BeCountered`, `CounterTest`). **`Decree of Discord` et `Decree of Unity` entrent avec** ;
    `Decree of Strength` passe le filtre et garde un refus nommé (`recycle.source:player`, écart n°4).
  - **`Dune Surfer`** : « *ignore [X]* » pour tout mot-clef d'ASSIGNATION (Tank, Backline —
    `IgnoreAssignmentKeywordShape`), relu à chaque assignation pour le siège qui assigne et le Battlefield du Combat
    (`LayersResolver` `#ignorer-a-lassignation`, 815.1.c, 826.4, 465.2.c.6) ; « *here* » demandait la grammaire
    (CardAst 2.172, écart n°3).
  - **`Esteemed Hierophant`** : un Prevent PERMANENT (`SpellDamagePreventionShape`, `DamagePrevention`
    `#le-prevent-permanent`, 437.1.b, 437.1.b.1.b, 364.3.a) — relu à chaque dégât, jamais consommé, contre un sort ou
    une capacité d'un ADVERSAIRE (le siège qui inflige est désormais passé à `passing()`), le Combat passant (417.6).
  - **`Sona, Harmonious`** : la condition d'état de la SOURCE est relevée dans la Trigger Condition (383.2.a.1 — la
    règle imprime Sona en exemple ; `TriggerEventConditionShape` `#letat-de-la-source`), donc l'effet désigne à la mise
    sur la Chain (« *up to 4 friendly runes* », 355.13) ; le cri `ending_step_started` (317.1.a) existait.
- **Par le code générique, hors du périmètre** : **`Shadowblade Lurker`** (rang 96, « *I cost [2] less for each card
  with my name in your trash* ») — le compte par nom au Trash est lu aussi par `CostResolver::countedInTrash()`.
- **T3 — `Endless Riches`** : aucun code ; la carte garde son refus (`banish:determiner:all`), et sa task dédiée est
  cadrée ci-dessous.
- **T4 — la mesure** ([`#cpu-194`](#cpu-194)). **T5 — la documentation**, [le relevé de VEN restant](#releve-ven-194)
  pour la 195.

<a id="ecarts-194"></a>
### Écarts au cadrage, nommés

1. **T1 et T2 en UN commit** (`8136985d`) : les deux tranches touchent les mêmes fichiers (`TargetRequirement`,
   `PrintedCharacteristics` et ses trois implémentations, le compilateur) ; les séparer aurait coupé une interface en
   deux. T3 n'a pas de code ; T4-T5 en deux commits (la documentation, puis le recensement des citations).
2. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 383.1, 383.2.a.1, 317.1.a, 390.2, 415.1, 355.13 ;
   815.1.b, 815.1.c, 826.3, 826.4, 465.2.c.6 ; 713, 714.1, 715, 715.1, 437.1.a.1 ; 369.3, 370.3, 108.2.d, 132.1 ;
   425.1, 425.1.a, 164.1 ; 822, 417.1, 417.1.b, 417.1.c, 417.1.e.1, 417.6 ; 427, 440.1, 443.1, 443.2, 443.2.a, 315.4,
   419.1.a, 369.1, 370.1.b ; 459, 466.7 ; 437, 437.1.b, 437.4, 364.3.a ; 366.1, 115.1.c, 419.2.a. **Corrigés** : la
   fin de tour de `Sona` est la **317.1.a** (« *At the end of the turn Game Effects take place* ») et non le Cleanup
   (323) ; la **390.2** ne s'applique pas — « *At the end of your turn* » est une déclenchée « *at* » (383.1), pas une
   capacité retardée — et la règle qui décide est la **383.2.a.1**, dont Sona est l'exemple imprimé ; le NOM d'une carte
   est la **132.1**, pas la 119 que le dépôt cite ailleurs pour « la définition de carte » (la 119 n'existe pas — non
   corrigé hors de cette task, c'est une passe éditoriale). 170, 179, 181, 184, 165, 182, 166, 171, 189, 61, 85, 96, 107,
   131, 158 sont des numéros de TASK ou de RANG.
3. **CardAst 2.172 pour `Dune Surfer`** : la grammaire perdait « *here* » (sa propre « *KNOWN LIMITATION* ») ; la lire
   sans portée l'appliquerait partout, PLUS que la carte. Un champ optionnel `locationScope: here`, deux artefacts
   réécrits ([ADR 0122](../adr/0122-schema-cardast-2-172-la-portee-dun-mot-clef-ignore.md)). `Heisho` et `Decree of
   Insight` (`[Deflect]`) gardent leur refus : Deflect n'est pas un mot-clef d'assignation, son lecteur est le coût.
4. **`Decree of Strength` n'entre pas** : le filtre de domaine passe, et la carte bute ensuite sur
   `recycle.source:player` (« *They recycle that card* » — l'action accomplie par le joueur choisi, 411.1). Rang 85,
   périmètre de la 195.
5. **Le relèvement de `Sona` est BORNÉ aux effets qui désignent** — la 383.2.a.1 relève tout « *if* » de tête ; les
   effets qui ne désignent pas s'exécutent déjà en branche, relue à la résolution, et les relever changerait le moment
   de lecture sans qu'une carte entre (`Unsung Hero`, `Fiora Champion Deck`, « *if I'm Mighty* » sur une unité qui
   vient de mourir). Relevé au corpus : trois effets à condition de source en tête, `Sona` est le seul qui désigne.
6. **`Affectionate Poro` : « *a combat that I was in* »** est le `combat_ended` dont la source est participante — le cri
   (`CombatProcess::announceCombatEnd()`) porte les unités RESTÉES ; une unité morte dans le Combat n'y est plus, et
   n'aurait de toute façon rien à piocher (elle a reçu des dégâts). Le registre est par INSTANCE : une carte qui a changé
   de zone est un nouvel objet.
7. **`Esteemed Hierophant`** : la condition (« *While you control 7 or more runes* ») est lue pour le CONTRÔLEUR de
   l'unité, au moment du dégât ; un appelant qui ne connaît pas le siège qui inflige (`null`) ne prévient rien — le côté
   sûr. Le Combat n'est pas « *spells and abilities* » (417.6.b.1 : une unité est une source distincte).
8. **`Consuming Curse`** : le sort qui résout est sur la Chain (359.3.d), donc il ne se compte pas lui-même ; un
   Bonus écrit sur un autre pas qu'un Deal, une autre cible ou un compte du Board refusent par leur nom
   (`modifier:attribute:bonus_damage:…`).
9. **`Ol' Poro`** hérite de l'écart nommé de `turnsStartedBy()` : un tour additionnel (`Time Warp`) n'est pas compté
   (`Boardgame` `#lecart-du-tour-additionnel`).
10. **Le relevé des listes** : `Shadow Assassin` (3), `Shadowblade Lurker` (3) et `Morgana` (1) dans `Zed Champion
    Deck` ; `Decree of Discord` (2) dans `Endless Jinx` ; `Decree of Unity` (1) dans `Azir Emperor Of The Sands Germany
    Rocklho` et `Kennen Miracle Yt` ; `Endless Riches` dans `Endless Jinx` et `Endless Riches Jinx`. Aucune liste ne joue
    `Sona`, `Dune Surfer`, `Consuming Curse`, `Decree of Rage`, `Affectionate Poro`, `Esteemed Hierophant` ni `Ol' Poro` :
    leurs parties sont scénarisées (`VendettaRanksTwoToTwentyNineTest`).
11. **`make db-e2e` / `make js-e2e-full` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="endless-riches-194"></a>
## Endless Riches — le cadrage de sa task dédiée (décision Raulnet du 2026-10-07)

**Jugée au relevé d'entrée : plus d'une tranche, donc une task dédiée.** La carte garde son refus nommé
(`targeting_effect: banish:determiner:all`), tenu par `VendettaRanksTwoToTwentyNineTest`. Aucun des quatre textes n'est
écrit ici : la carte repose sur le quatrième, et trois textes sur quatre la feraient jouer fausse.

> *When you play this, banish your hand and trash, then [Burn 7]. / Skip your Draw Phase. / You may play cards from your
> trash. / If a card would go to your trash from anywhere other than your Main Deck, banish it instead.*

La grammaire écrit déjà les quatre (relu sur l'artefact) : un `card_played` sur soi à trois pas (`banish` déterminant
`all` depuis la main, `banish` `all` depuis le Trash, `burn` 7) ; un `replacement` sur `draw_phase_started` du
contrôleur vers `no_effect` ; une `static` `optional` `play` depuis le Trash du contrôleur ; un `replacement` sur
`entered_trash` d'une carte amie qui n'a PAS `is_coming_from_main_deck`, vers `banish` de la carte de l'événement. **Tout
le travail est au moteur**, en quatre pièces :

1. **Bannir une population ENTIÈRE de zone** (427.1, 427.5 — « *Banish 2 cards from your trash* ») : `banish:determiner:all`
   sur la main et le Trash du contrôleur. Le Banish par zone existe pour une population typée (`Cursed Sarcophagus`,
   task-193, `#bannir-depuis-une-zone`) ; il faut le déterminant `all` sans type (toutes les cartes), sur deux zones
   successives. Coût : une tranche courte.
2. **Skip your Draw Phase** (443.1, 443.2, 443.2.a, 443.4, 315.4) : le moteur ne crie AUCUN `draw_phase_started`
   (`GameEvent` sans producteur pour ce cas, relevé au `grep`) et la Draw Phase est la tâche `TurnTaskId::DrawCard`
   (`RiftboundTurnEngine::carryOut()`, 315.4.b). Un Skip est un Replacement de PROCÉDURE : la tâche est remplacée par rien
   et ce qui se déclencherait dessus ne se déclenche pas (443.2.a). À poser comme une passive du Board relue au moment de
   la tâche (la stance de `Sandstone Chimera` et du Channel réduit, rang 36, qui attend le même site), jamais comme une
   tâche retirée de la file. Coût : une tranche.
3. **Jouer depuis le Trash au coût imprimé** (419.1.a — une origine de plus ; 366.1 — la passive s'applique d'où la carte
   se joue) : l'origine Trash existe pour des coûts ALTERNATIFS (`AlternatePlayCost::Flow`, `::Legion` —
   `RiftboundPlayableCards::fromTrash()`), clefée par la valeur de coût ; il faut une origine à coût imprimé ouverte par une
   passive du Board pour TOUTES les cartes du Trash du contrôleur (unités avec leur Location, gears, sorts), une valeur
   d'`AlternatePlayCost` de plus (la relecture d'un item LÈVE sur une valeur inconnue : **un schéma**), l'offre et la
   reprise (`PlayCard::originZone()`, 444.2.a). Coût : une tranche avec son schéma.
4. **Le passage obligé « vers le Trash »** (369.1, 370.1.b — « *would … instead* ») : toute carte qui irait au Trash
   d'ailleurs que du Main Deck est bannie, tant que la source est sur le Board. Les sites relevés au `grep` :
   - `ZoneTransfer::into()` — le point de passage de `Discard` (422), `Kill` (428), `Burn` (440, depuis le deck : EXCLU
     par la carte) et `PlaceInZone` (destination Trash) ;
   - `LeaveChain::leave()` — un sort qui a résolu (359.3.d) et un sort contré (`Counter`, 425.1.a.1) — qui pose la carte
     lui-même, sans `ZoneTransfer` ;
   - `Cleanup` (le retrait des cartes cachées, 466.5.c) — qui pose la carte lui-même, sans `ZoneTransfer`.

   Le remplacement doit vivre en UN point (la stance de `RevealFromDeck`, task-189, et de `ZoneTransfer` lui-même) : les
   deux sites qui contournent `ZoneTransfer` y passent d'abord, puis le Replacement est lu là, avec l'origine (« *anywhere
   other than your Main Deck* ») et le propriétaire (« *your trash* »). Les cris `entered_trash` / `left_board` doivent
   rester justes (une carte bannie n'entre pas au Trash). Coût : une tranche, et la seule qui touche des sites que toutes
   les parties traversent — la remesure CPU contre CPU complète est obligatoire.

**Sortie attendue de la task dédiée** : `Endless Riches` entre (une impression), schéma d'état et ADR (l'origine de jeu),
les deux listes `Endless Jinx` et `Endless Riches Jinx` remesurées graine par graine — c'est la paire qui bougera le
plus. Aucun ⚖️ connu : chaque pièce suit une règle lue.

<a id="mesures"></a>
## Mesures

<a id="releve-194"></a>
### Le relevé d'entrée — `main` `aac92070`, avant toute ligne de code

`make effects-coverage` : **217 / 917 / 204** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 23 / 122 / 92**. Les onze impressions
du cadrage sont refusées sous les noms du cadrage, à l'identique (le relevé du 2026-10-07 tient) ; aucune n'était entrée.

<a id="couverture-194"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`aac92070`) | 217 | 917 | 204 |
| après | **221** | **926** | **191** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 23 / 122 / 92 | **27 / 131 / 79** |

Comparaison carte à carte des deux `var/set-coverage.json` : **14 lignes changent, toutes VEN** — entrent avec effet
`Consuming Curse`, `Decree of Rage`, `Decree of Discord`, `Decree of Unity` ; entrent sans effet `Sona, Harmonious`,
`Dune Surfer`, `Shadow Assassin`, `Morgana, Vindictive` ×2, `Affectionate Poro`, `Esteemed Hierophant`, `Ol' Poro`,
`Shadowblade Lurker` ; `Decree of Strength` change de refus (`choose:filter:domainIds` → `unsupported_field:
recycle.source:player`). Aucune autre. Artefacts CardAst (liaisons canonisées) : **2** diffèrent de la base
(`ven-004-166`, `ven-158-166`, `locationScope: here`).

<a id="cpu-194"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `8136985d`, « avant » REJOUÉ dans le worktree sur le code de `aac92070` (après le commit
`7afbd491`, aucun changement non commité : `git checkout aac92070 -- src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service
src/Plugin/Riftbound/Ast src/Plugin/Riftbound/Resources/Schema`, artefacts et index régénérés — identiques à la base —,
`cache:clear --no-debug`, puis `git checkout HEAD -- …` et régénération — artefacts identiques à ceux d'avant le retour,
l'index au `generatedAt` près), base de dev de la stack du worktree. Les gestes relus dans `session_decisions` (parties
« après », `play:` acceptés).

**Le relevé des listes** (`grep -l` dans `Resources/Decks/*.txt`) : `Zed Champion Deck` joue `Shadow Assassin` ×3,
`Shadowblade Lurker` ×3, `Morgana` ×1 en MainDeck ; `Endless Jinx` (`Decree of Discord` ×2), `Azir Emperor Of The Sands
Germany Rocklho` et `Kennen Miracle Yt` (`Decree of Unity` ×1) ne les ont qu'en **Sideboard** — jamais joués, d'où leur
série identique ; `Endless Jinx` et `Endless Riches Jinx` jouent `Endless Riches`, toujours refusée.

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence | aucune carte de la task |
| Zed Champion Deck | 1-29, 15 592, 829 | **4-26, 16 519, 907** | 1, 3, 4, 6, 7, 10, 12, 13, 15, 17, 18, 21 (douze) | chacune a un geste de la task : `Shadow Assassin` aux graines 1, 3, 4, 7, 10, 12, 13, 15, 18, 21 ; `Shadowblade Lurker` aux graines 1, 4, 6, 7, 12, 15, 17, 18, 21 ; `Morgana` à la 15. Ils sont joués sur 24, 17 et 5 graines respectivement |
| Endless Jinx | 10-20, 20 798, 1 096 | **10-20, 20 798, 1 096** | aucune | `Decree of Discord` en Sideboard ; `Endless Riches` refusée |
| Endless Riches Jinx | 3-27, 18 773, 1 188 | **3-27, 18 773, 1 188** | aucune | `Endless Riches` refusée (sa task dédiée) |
| Azir Emperor Of The Sands Germany Rocklho | 0-30, 14 470, 885 | **0-30, 14 470, 885** | aucune | `Decree of Unity` en Sideboard |
| Kennen Miracle Yt | 1-29, 15 759, 922 | **1-29, 15 759, 922** | aucune | `Decree of Unity` en Sideboard |

Séries `Zed Champion Deck` « avant » / « après » : `17,22,21,17,18,24,21,26,20,28,18,19,18,16,20,19,19,22,19,17,19,22,17,21,19,15,18,20,19,22`
/ `23,22,23,25,18,19,23,26,20,17,18,21,22,16,19,19,17,24,19,17,25,22,17,21,19,15,18,20,19,22`. Le bilan passe de 1 à 4
victoires : la mesure ne juge pas la paire, elle dit que trois cartes refusées sont désormais jouées.

**0 gel sur 360 parties** (« Terminées 30/30 » et « sans gagnant : 0 » partout : 180 avant, 180 après). Les sept textes
qu'aucune liste ne joue ont leur partie scénarisée (`VendettaRanksTwoToTwentyNineTest`).

<a id="gardes-194"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 209 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 199 à l'entrée, +10 (`VendettaRanksTwoToTwentyNineTest` : neuf parties scénarisées et le refus tenu d'`Endless Riches`) ; recensements tenus à jour (`RiftboundPlayableCardsTest` : +5 dans la liste jouable, +6 avec une unité au plateau, `Consuming Curse` dans les sorts ciblés et « *at a battlefield* » ; `EntryStateShapeTest` : `Shadow Assassin` quitte les refus, `Corrupted Dragon` les y représente ; `RiftboundEffectCompilerTest` : le Bonus Damage hors forme refuse `modifier:attribute:bonus_damage:shape`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 209 = somme des suites) |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 123 (ADR 0122) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-194"></a>
## Le relevé de VEN restant — ce sur quoi la 195 se cadre (`main` + task-194)

Le rang 22 (`Endless Riches`) a sa task dédiée ([`#endless-riches-194`](#endless-riches-194)) ; la 195 part du rang 34.

**79 impressions VEN refusées** (63 noms), par motif : `unsupported_ability` 28, `unsupported_node` 21, `targeting_effect` 11, `unsupported_trigger` 9, `unsupported_effect` 6, `unsupported_field` 2, `unsupported_keyword` 2.

Par tranche de rang : 1–50 : 8, 51–100 : 23, 101–150 : 26, 151–200 : 22.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 35 | `ven-035-166` Sanction | `unsupported_node` | `choice:mode:0:unsupported_effect:delayed:applied:disempower` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose one — Empower a unit. Disempower it at end of turn. Disempower a unit that's [Empow… |
| 36 | `ven-036-166` Sandstone Chimera | `unsupported_ability` | `static:replacement` | While I'm at a battlefield, players only channel 1 rune at the start of their Channel Phase. |
| 37 | `ven-037-166` Tomb-Raider Barbara | `targeting_effect` | `conditional:then:choose` | When you play me, if you control 7 or more runes, choose an enemy gear. If it's [Empowered], disempower it. Otherwise, kill it. |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 44 | `ven-044-166` Astral Heron | `unsupported_node` | `delayed:scope:none` | When you play your first card each turn, if I'm at a battlefield, your next card costs :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: less. |
| 45 | `ven-045-166` Helm of Suppression | `unsupported_ability` | `static:cost_modifier:condition:instead` | [Empower] :rb_energy_4::rb_rune_calm: (:rb_energy_4::rb_rune_calm:: Empower this. Use only if not Empowered.) Opponents' spells cost :rb_energy_1: more. If this… |
| 53 | `ven-053-166` Otterpus | `unsupported_ability` | `replacement:conquered` | If a player would score 1 point from conquering or holding during their first or second turn, they draw 1 instead. |
| 55 | `ven-055-166` Applied Researchers | `unsupported_ability` | `static:empowered:cost_modifier` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][&gt;] Your spells cost :rb_energy_1::rb_rune_rainbow: less, to a min… |
| 59 | `ven-059-166` Shock Blast | `unsupported_node` | `cost_modifier:condition:existence:filter:no_type` | [Action] (Play on your turn or in showdowns.) This costs :rb_energy_2: less if you control something that's [Empowered]. Deal 4 to a unit at a battlefield. |
| 61 | `ven-061-166` Decree of Insight | `unsupported_node` | `modifier:operation:ignore_keyword` | [Reaction] (Play any time, even before spells and abilities resolve.) Ignore [Deflect] while paying this spell's cost. Give an enemy Body (:rb_rune_body:) unit … |
| 63 | `ven-063-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 63 | `ven-063a-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 65 | `ven-065-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) When I conquer, if you've played a non-token unit, a non-token gear, an… |
| 67 | `ven-067-166` Bottled Constellation | `unsupported_node` | `cost_gated:optional:kill:several` | At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point. |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][&gt;] Your spells and abilities can't be c… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][&gt;] Your spells and abilities can't be countered. If a spell or ability you control would give -… |
| 74 | `ven-074-166` Legion Marauder | `unsupported_ability` | `activated_cost:cost_choice` | [Empower] — :rb_energy_1: or :rb_rune_body: (Pay either cost: Empower me. Use only if not Empowered.) [Empowered][&gt;] I have +1 :rb_might:. |
| 75 | `ven-075-166` Platewyrm Egg | `unsupported_effect` | `add_resource:conditional` | This enters exhausted. [Empower] — :rb_energy_1:, :rb_exhaust: (Pay the cost: Empower this. Use only if not Empowered.) [Reaction][&gt;] :rb_exhaust:: [Add] :rb… |
| 80 | `ven-080-166` Noxian Demolitionist | `targeting_effect` | `optional:kill:filter:statComparisons:energy_cost` | When I conquer, you may kill a gear with Energy cost no more than my Might. |
| 82 | `ven-082-166` Profiteer | `unsupported_node` | `cost_gated:optional:disempower:other` | When you play me, you may disempower something you control to empower a legend, unit, or gear. |
| 83 | `ven-083-166` Rampage | `targeting_effect` | `modifier:determiner:the` | As you play this, you may pay :rb_rune_body: as an additional cost. Choose a friendly unit and an enemy unit. If you paid the additional cost, give the friendly… |
| 85 | `ven-085-166` Decree of Strength | `unsupported_field` | `recycle.source:player` | Choose an opponent. They reveal their hand and you choose a Mind (:rb_rune_mind:) card from it. They recycle that card. |
| 86 | `ven-086-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: (:rb_rune_body::rb_rune_body:: Empower me. Use only if not Empowered.) [Empowered][&gt;] If a spell or ability that choos… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `optional:empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 91 | `ven-091-166` Corrupted Dragon | `unsupported_ability` | `replacement:entered_board:condition:logical` | If your score is not within 3 points of the Victory Score, I enter ready. When I attack, you may move any number of enemy units here each with 5 :rb_might: or l… |
| 95 | `ven-095-166` Shadow Order Disciple | `unsupported_node` | `cost_gated:optional:burn` | When I move, you may [Burn 1] to give me +1 :rb_might: this turn. (To Burn 1, put the top card of your Main Deck into your trash.) |
| 97 | `ven-097-166` Spiderling | `unsupported_ability` | `static:amount:count:filter:excludes` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) I have +1 :rb_might: for each other unit you control here with my name. Your de… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
| 99 | `ven-099-166` Tornado Warrior | `targeting_effect` | `optional:empower:filter:no_type` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) When you play me from face down, you may empower something here. Disempower it … |
| 101 | `ven-101-166` Gust Monk | `unsupported_node` | `cost_gated:banish` | You may pay :rb_energy_1: as an additional cost to play me. When you play me, if you paid the additional cost, banish a card from any trash to give a unit [Assa… |
| 103 | `ven-103-166` Shadows of the Past | `unsupported_effect` | `return:from:trash:owner:none` | Return up to 2 units from trashes to their owners' hands. |
| 104 | `ven-104-166` Tail-Cloaked Matriarch | `unsupported_effect` | `play:binding:unrecorded` | [Empower] :rb_energy_2::rb_rune_chaos: (:rb_energy_2::rb_rune_chaos:: Empower me. Use only if not Empowered.) When I become [Empowered], you may choose a unit i… |
| 106 | `ven-106-166` Wind and Ghosts | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | [Action] (Play on your turn or in showdowns.) Choose a unit at a battlefield. If it has 3 :rb_might: or less, banish it. Otherwise, return it to its owner's han… |
| 108 | `ven-108-166` Forgotten Relic | `unsupported_node` | `delayed:nested:subject` | When you play this or at the start of your Beginning Phase, [Burn 1]. When you burn a unit this way, do this: Give a friendly unit +:rb_might: equal to the burn… |
| 111 | `ven-111-166` Minah Swiftfoot | `unsupported_node` | `choice:mode:0:unsupported_field:discard.source:each_player:chooses` | When I move to a battlefield, choose one — Each player discards 1. Each player draws 1. |
| 112 | `ven-112-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. (It has &quot;When I attack, you may banish a unit from your trash. If you do, give me… |
| 112 | `ven-112a-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. [Action][&gt;] :rb_energy_1::rb_rune_chaos:: Move me and a Shadow Clone you control to… |
| 113 | `ven-113-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. (Put the top 2 cards of your Main Deck into your trash.) When I conquer, give a spell in your trash [Flow] equal to its cost this tu… |
| 113 | `ven-113a-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. When I conquer, give a spell in your trash [Flow] equal to its cost this turn. |
| 114 | `ven-114-166` Kharox | `targeting_effect` | `optional:sequence` | [Empower] :rb_energy_6::rb_rune_chaos::rb_rune_chaos: (:rb_energy_6::rb_rune_chaos::rb_rune_chaos:: Empower me. Use only if not Empowered.) When I become [Empow… |
| 115 | `ven-115-166` Ocean Drake | `targeting_effect` | `optional:return:filter:lacksTags` | You may play me to an open battlefield. When you play me, you may return a non-Dragon unit to its owner's hand. |
| 117 | `ven-117-166` Disciple of Shen | `unsupported_ability` | `static:target:self` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) I have [Shield 3] while I'm at a battlefield with exactly one other unit you co… |
| 119 | `ven-119-166` Keeper of Law | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:controller:friendly` | I cost :rb_energy_2::rb_rune_order: less if you control a battlefield with exactly two units there. |
| 125 | `ven-125-166` Hungry Wolf | `unsupported_node` | `modifier:permission:activate_this_ability` | :rb_rune_order:: Ready me and give me +1 :rb_might: this turn. Use only if you've chosen an enemy unit this turn and only once each turn. |
| 127 | `ven-127-166` Lacerate | `unsupported_effect` | `disempower` | Choose a unit. If it's [Empowered], disempower it. Then kill it if it has 3 :rb_might: or less. [Flow] :rb_energy_4::rb_rune_order::rb_rune_order: (You may play… |
| 129 | `ven-129-166` Sacred Protector | `unsupported_ability` | `static:condition:unresolved` | I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control. |
| 130 | `ven-130-166` Aurok General | `unsupported_ability` | `static:empowered:target:each` | [Empower] :rb_energy_3::rb_rune_order: (:rb_energy_3::rb_rune_order:: Empower me. Use only if not Empowered.) [Empowered][&gt;] Your units that are [Empowered] … |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` | When you play me, name a spell. While I'm at a battlefield, opponents can't play spells with that name. |
| 134 | `ven-134-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) I can be [Empowered] up to three times. I have +2 :rb_might: for each time I'm [Empowered]. While I'm [Empo… |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` | [Equip] :rb_energy_1::rb_rune_order: (:rb_energy_1::rb_rune_order:: Attach this to a unit you control.) As this is attached to a unit, choose another friendly u… |
| 139 | `ven-139-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: (:rb_energy_3::rb_rune_rainbow:: Empower this. Use only if not Empowered.) [Action][&gt;] :rb_exhaust:: If it's your tu… |
| 142 | `ven-142-166` Dominus | `unsupported_node` | `grant_ability:activated` | [Action] (Play on your turn or in showdowns.) This turn, double a unit's Might and give it &quot;:rb_rune_rainbow::rb_rune_rainbow:: Ready me.&quot; |
| 143 | `ven-143-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. (I become Empowered if I'm not already.) [Action][&gt;] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 149 | `ven-149-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: (:rb_energy_2::rb_rune_rainbow::rb_rune_rainbow:: Empower me. Use only if not Empowered.) :rb_energy_1… |
| 152 | `ven-152-166` Rebuttal | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a spell with Energy cost no more than :rb_energy_4:. You may pay :rb_rune_rainbow:.… |
| 156 | `ven-156-166` Lightning Rush | `targeting_effect` | `optional:choose:filter:no_type` | Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. [Flow] :rb_energy_2::rb_rune_rainbow… |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
| 173 | `ven-173-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] When I conquer, if you've played a non-token unit, a non-token gear, and a spell this turn, you score 1 point. |
| 178 | `ven-178-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 181 | `ven-181-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: [Empowered][&gt;] If a spell or ability that chooses me would stun me, give me -:rb_might:, or return me to hand, give me… |
| 185 | `ven-185-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) I can be [Empowered] up to three times. I have +2 :rb_might: for each time I’m [Empowered]. While I'm [Empo… |
| 189 | `ven-189-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: [Action][&gt;] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], read… |
| 189 | `ven-189-star-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: [Action][&gt;] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], read… |
| 191 | `ven-191-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. [Action][&gt;] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 191 | `ven-191-star-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. [Action][&gt;] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 194 | `ven-194-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: :rb_energy_1:, :rb_exhaust:: Ready a gear. [Empowered][&gt;] :rb_energy_1:, :rb_exhaust:: Ready 2 gear… |
| 194 | `ven-194-star-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: :rb_energy_1:, :rb_exhaust:: Ready a gear. [Empowered][&gt;] :rb_energy_1:, :rb_exhaust:: Ready 2 gear… |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#le-prevent-permanent`,
  `#ton-trash-a-lentree`, `#ignorer-un-mot-clef-a-lassignation`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#un-filtre-de-domaine`, `#le-nom-de-la-source`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#des-degats-recus-ce-tour`,
  `#letat-de-la-source-dans-la-condition`.
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#les-degats-marques-dune-cible`, `#le-bonus-du-sort`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#ne-pas-etre-jouee` ; `MOTEUR_INDEX.md` régénéré.
- ADR 0122 (CardAst 2.172) ; aucune ligne à la table des versions d'état (`src/Plugin/Riftbound/.agent/database.md`) :
  le schéma d'état reste **1.85**. `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés ;
  `src/Plugin/Riftbound/.agent/plateau.md` : rien (aucun écart d'écran — `Ol' Poro` est absente de l'offre, l'écran la
  montre injouable comme toute carte sans Location) ; `.agent/*.md` racine (`@`-importés) : **rien**.
