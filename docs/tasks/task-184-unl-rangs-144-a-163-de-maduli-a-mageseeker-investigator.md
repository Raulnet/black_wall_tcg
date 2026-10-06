# Task 184 — UNL, rangs 144 à 163 : de Maduli the Gatekeeper à Mageseeker Investigator

**Cadrée le 2026-10-06 (plan 29, sixième task)**, part au merge de la 183. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

Cette task est **celle du Standard Move** (144) : un battlefield-jeton qui l'étend (Baron Pit), un
coût appliqué qui le taxe (Mageseeker), une interdiction de Move (Vex), et un Move activé sous
condition de Might (Maduli).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement — la 180 a pu faire entrer Bandle Soldier)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Maduli the Gatekeeper | 144 | unité | `unsupported_node` | `conditional:comparison:right:stat_ref` | — |
| Pyke, Returned (×2) | 145 | unité Champion | `trigger_subject_unknown` | `filtered/unrecorded` | Teemo Turbo Tempo |
| Syndra, Transcendent | 146 | unité Champion | `unsupported_keyword` | `grant_keyword:repeat` | — |
| Baron Nashor (×3, dont 238) | 147 | unité | `unsupported_node` | `create_token:battlefield` | Vex Spiderlings, Baron Do Mf Things, Teemo Turbo Tempo |
| Cursed Sarcophagus | 148 | gear | `unsupported_field` | `banish.fromZone` | — |
| Vex, Apathetic (×2) | 150 | unité Champion | `trigger_subject_unknown` | `any/unrecorded` | Kennen Draft, Vex Champion Deck, Zed Lex 1, Vex Spiderlings |
| Bandle Soldier | 151 | unité | `unsupported_ability` | `static:level:replacement` | — |
| Crimson Pigeons | 154 | unité | `unsupported_ability` | `static:target:self` | Vi Champion Deck |
| Loyal Poro | 156 | unité | `unsupported_node` | `conditional:look_back` | Shen Champion Deck, Vi Champion Deck |
| Mageseeker Investigator | 163 | unité | `unsupported_ability` | `static:applied_cost` | Vi Champion Deck |

Dix textes, quinze impressions ; sept sont jouées par une liste de référence.

## 1. Maduli the Gatekeeper — « *I can't be readied. [Chaos]: Move me to an occupied enemy battlefield if my Might is greater than the total Might of enemy units there.* » (415.1, 377.2.b, 420.2.a, 355.4)

Deux textes : une interdiction (« can't be readied » — une restriction sur l'action Ready, 415, à
relire : relever si une `PassivePermission` sait **interdire** une action sur soi) et une activée
dont la **destination** est contrainte par une comparaison entre la Might de la source et la somme
des Might ennemies au lieu (355.4 : la destination se choisit aux choix ; 377.2.b : la condition
borne l'activation). `DerivedAmount` sait sommer une Might (101) ; la comparaison **entre deux
montants dérivés** manque (`comparison:right:stat_ref`). Une unité qui ne se redresse jamais
n'attaque qu'une fois : c'est le sens de la carte.

## 2. Pyke, Returned — « *[Hidden]. [Backline]. Once each turn, when an enemy unit dies while I'm at a battlefield, play a Gold gear token exhausted.* » (383.1.b, 371, 187.5, 184.1)

Un déclencheur **limité** (« once each turn » sur une déclenchée — relire la 383.1.b et ce qu'une
limite d'usage d'une déclenchée veut dire, par opposition à la 371 qui parle des remplacements),
sous condition de lieu de la source. Le Gold existe (166, 187.5) ; « exhausted » contraire au défaut
(184.1). `trigger_subject_unknown` : le sujet « an enemy unit » avec la clause « while I'm at a
battlefield » n'est pas lu. Une liste.

## 3. Syndra, Transcendent — « *While I'm in a showdown, your spells have [Repeat] [2][Chaos].* » (820.1.c, 820.4, 477.2.a, 308.1)

Un **octroi de `[Repeat]`** (820.4 : avoir Repeat est une caractéristique, donc octroyable, couche
2) aux sorts du contrôleur **tant que la source est dans un Showdown** (308.1). Le `[Repeat]` en
ressources existe (42) ; ce qui manque est un mot-clef à coût accordé par une passive à des cartes
**hors du Board** (en main, 366.2.a : s'applique d'où la carte se joue). Écrire l'octroi pour X (un
mot-clef à valeur quelconque).

## 4. Baron Nashor — « *As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. — I can't be chosen by enemy spells and abilities. — Other friendly units have +2 [M].* » (187.9, 369.3, 757, 757.1, 144.4)

Trois textes. **Un Battlefield-jeton ajouté au Board** (187.9) : un **sixième lieu** — le Board de
ce moteur a un nombre de battlefields fixé à la mise en place (`Boardgame::$battlefields`,
`setBattlefields()` de la 179) ; l'ajouter en jeu est un **schéma** (un lieu de plus, son contrôleur
nul, « *Units can move here from anywhere* » : une permission de Standard Move qui lève la 144.4
pour cette destination). « If you do, I enter there » : un Replacement d'entrée vers ce lieu
(369.3). « Can't be chosen » : la 757 (`Untargetable`, relever si la 128 l'a écrit). Le +2 aux
autres existe (`FriendlyGrant`). Trois listes — la carte qui déplace le plus de graines.

**⚖️ n°1 — le Baron Pit.** A : un Battlefield de plus dans l'état (schéma, ADR), ajouté **une fois**
(« if it's not there already »), qui reste jusqu'à la fin de la partie, avec sa permission de Move ;
l'écran a un lieu de plus à dessiner — remontée `plateau.md`, zéro JS. B : les trois textes
compilés sauf le premier (refus nommé `create_token:battlefield`), Baron entre en base. **A — tranché
par Raulnet le 2026-10-06** : sans le Pit, Baron est une autre carte.

## 5. Cursed Sarcophagus — « *When you play this, banish all units from your trash. [E]: Play a unit banished with this. (You must pay its costs.)* » (127.1, 349, 383.4.a.1)

Bannir **depuis le Trash** (`banish.fromZone`) — le Banish existe depuis une zone du Board ; la zone
d'origine manque. « Banished with this » : la marque `banishedBy` existe (170, schéma 1.74) ; jouer
depuis le Bannissement **en payant** est une origine de jeu de plus (après le Trash de la 179).

## 6. Vex, Apathetic — « *[Deflect]. When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't move it this turn.* » (809.1.c, 383.4.a, 423.1, 144, 420.2.a)

Un déclencheur sur le jeu **par l'adversaire** (sujet `any` : « an opponent plays a unit », filtré par
le lieu de la source), un Stun, puis une **interdiction de Move** sur cette unité pour le tour —
une restriction par instance au registre du tour (Standard Move ET Move par effet ? relire 144 et
420 : « can't move it » vise ce que l'adversaire fait mouvoir). Quatre listes.

## 7. Bandle Soldier — « *[Level 3][>] I enter ready.* » (824, 369.3)

Le Replacement d'entrée sous Level, écrit par la 179 (Scorchclaw) : relever au lancement si la
carte est déjà entrée ; sinon nommer pourquoi (le `static:level:replacement` seul, sans passive).

## 8. Crimson Pigeons — « *I have +2 [M] while I'm attacking with another unit.* » (364.3.a, 459)

Une passive sur soi conditionnée par **l'état de Combat de la source** (attaquante) et la présence
d'une autre unité attaquante amie — la 740.2.a inversée. `static:target:self` dit que la passive
« I have » conditionnelle n'est pas lue ; `Wily Newtfish` (182) ouvre le même chemin. Une liste.

## 9. Loyal Poro — « *[Deathknell][>] If I didn't die alone, draw 1.* » (808.1.c, 740.2.a, 359.3.f.4)

Un Deathknell sous condition **regardant en arrière** (`look_back`) : « alone » s'évalue **au moment
de la mort** (359.3.f.4 : l'information d'un déclencheur se lit depuis le déclencheur lui-même), pas
à la résolution — les faits de la mort au registre doivent porter la population du lieu à cet
instant. Deux listes.

## 10. Mageseeker Investigator — « *Opponents must pay [A] for each unit beyond the first to move multiple units to my battlefield at the same time.* » (204.4, 144.3, 144.3.c)

Un **coût appliqué** (204.4 : « must » devant une action) sur le Standard Move **simultané** de
plusieurs unités (144.3) vers le lieu de la source, par l'adversaire : N−1 Power. `CostResolver`
sait les coûts de jeu ; un coût appliqué à un **Move** est neuf (relever si l'offre `move:` sait
porter un coût au-delà de l'exhaust). Une liste.

## Ce qui existe (fichiers)

- `Boardgame::$battlefields` / `setBattlefields()` (179), `Battlefield.php`, le Standard Move ;
- `FriendlyGrant`, `PassivePermission` / `PassiveRestriction` (166, 171), `Untargetable` (128) ;
- `DerivedAmount` (101, 121), `TurnLedger`, `EventFacts` ;
- le Gold (166), `CreateToken`, `banishedBy` (170), `AlternatePlayCost` (179) ;
- `[Repeat]` en ressources (42), `KeywordsResolver`, `CostResolver` ;
- le Replacement d'entrée sous Level (179), `[Deflect]` (42).

## Tranches

- **T1 — les passives et les conditions** : Crimson Pigeons (n°8), Loyal Poro (n°9), Maduli
  (n°1), Bandle Soldier (n°7).
- **T2 — les déclencheurs et les octrois** : Pyke (n°2), Vex (n°6), Syndra (n°3), Cursed
  Sarcophagus (n°5), Mageseeker (n°10).
- **T3 — le Baron Pit** : Baron Nashor (n°4, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Baron Do Mf Things` / Garen et
  `Teemo Turbo Tempo` / `Voilbear Dragon Storm` (Baron, Pyke), `Vex Champion Deck` / Garen et `Zed
  Lex 1` / Garen (Vex), `Vi Champion Deck` / Garen (Pigeons, Loyal Poro, Mageseeker) ; combien de
  parties voient le Baron Pit ; 0 gel ; chaque déplacement **expliqué par la carte** ;
  `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 185.

## Sortie attendue

−10 textes UNL (15 impressions). Schéma attendu (le Baron Pit ; l'interdiction de Move par
instance) — un numéro, un ADR.
