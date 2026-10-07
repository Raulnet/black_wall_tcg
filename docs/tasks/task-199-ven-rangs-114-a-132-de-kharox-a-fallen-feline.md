# Task 199 — VEN, rangs 114 à 132 : de Kharox à Fallen Feline

**Cadrée le 2026-10-07 (plan 30, sixième task)**, part au merge de la 198. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle de la population exacte d'un lieu** : trois textes lisent « exactly one
other unit you control » / « exactly two units there » — un compte au lieu comparé à un nombre, et
non une solitude (740.2.a) ni une présence.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Kharox | 114 | unité | `targeting_effect` | `optional:sequence` | — |
| Ocean Drake | 115 | unité | `targeting_effect` | `optional:return:filter:lacksTags` | — |
| Disciple of Shen | 117 | unité | `unsupported_ability` | `static:target:self` | Shen Champion Deck |
| Keeper of Law | 119 | unité | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:control` | Shen Champion Deck |
| Hungry Wolf | 125 | unité | `unsupported_node` | `modifier:permission:activate_this_ability` | — |
| Lacerate | 127 | sort | `unsupported_effect` | `disempower` | Shen Champion Deck |
| Sacred Protector | 129 | unité | `unsupported_ability` | `static:condition:unresolved` | Shen Champion Deck |
| Aurok General | 130 | unité | `unsupported_ability` | `static:empowered:target:each` | — |
| Decree of Unity | 131 | sort | `targeting_effect` | `kill:filter:domainIds` | Azir Emperor Of The Sands, Kennen Miracle Yt |
| Fallen Feline | 132 | unité | `unsupported_node` | `name_tag` | Kennen Miracle Yt |

Dix textes, dix impressions ; `Shen Champion Deck` en joue quatre.

## 1. Kharox — « *[Empower] [6][Chaos][Chaos]. When I become [Empowered], choose an opponent. They [Burn 3]. Then you may do this: Choose a unit in their trash and play it, ignoring its cost.* » (441, 440, 411.1, 387.1, 355.10.a, 419.3)

Le déclencheur « when I become Empowered » (Tail-Cloaked Matriarch, 198), un Burn accompli **par
l'adversaire** (411.1), puis un Reflexive Trigger optionnel (387.1, 162) qui désigne une unité **au
Trash adverse** (182) et la joue sans coût (`optional:sequence` : la séquence optionnelle « you may
do this: » avec une cible en son sein — la 162 pose la branche en Pending ; la cible se choisit à ce
moment). Jamais jouée en liste : une partie scénarisée.

## 2. Ocean Drake — « *You may play me to an open battlefield. When you play me, you may return a non-Dragon unit to its owner's hand.* » (355.2.b, 190.2, 129, 113)

Une **permission de lieu** au jeu (355.2.b : un lieu non valide par défaut devient valide — un
battlefield **non contrôlé**, « open », 190.2.b ; `[Ambush]` 822 et Stalking Wolf 185 en sont
d'autres : écrire la permission pour X filtre de lieu) et un Return optionnel filtré par **absence de
tag** (`lacksTags` : le pendant de `$anyTags` de la 185).

## 3. Disciple of Shen — « *[Hidden]. I have [Shield 3] while I'm at a battlefield with exactly one other unit you control.* » (814.1.c, 364.3.a, 740)

Une passive conditionnelle sur soi (`static:target:self`, le chemin de Crimson Pigeons 184) accordant
un mot-clef à valeur, sous une condition de **population exacte** au lieu de la source (« exactly
one other unit you control » : le compte des unités amies au lieu, source exclue, comparé à 1 —
`AtTheBoundLocation` de la 183 compte ; l'égalité stricte et l'exclusion de la source s'écrivent
pour X). Une liste.

## 4. Keeper of Law — « *I cost [2][Order] less if you control a battlefield with exactly two units there.* » (356.4.b, 366.2.a, 190.2)

Une remise (168) depuis la main (366.2.a) conditionnée par l'**existence** d'un battlefield contrôlé
par le joueur dont la population (toutes unités) est exactement 2 (`condition:existence:battlefield:
control` — la population exacte du n°3, sur un lieu quelconque contrôlé). Une liste.

## 5. Hungry Wolf — « *[Order]: Ready me and give me +1 [M] this turn. Use only if you've chosen an enemy unit this turn and only once each turn.* » (377.2.b, 383.3.e, 355.9)

Une activée à **deux restrictions d'usage** (377.2.b) : un fait du tour (« you've chosen an enemy
unit this turn » — les désignations de cibles au registre : relever si le registre note qui a
choisi quoi ; `Blade Dancer` (170) lit « when you choose ») et « once each turn »
(`ActivationRestriction::TurnHistory`, 170 ; `$perTurn`, 184). `modifier:permission:
activate_this_ability` : la grammaire lit « use only if » comme une permission plutôt qu'une
restriction d'usage — un défaut de grammaire à nommer et corriger.

## 6. Lacerate — « *Choose a unit. If it's [Empowered], disempower it. Then kill it if it has 3 [M] or less. [Flow] [4][Order][Order].* » (442.1, 758.1, 829)

Une cible, un Disempower conditionnel (l'instruction `disempower` existe en coût, 102 ; comme
**effet** elle manque — `unsupported_effect:disempower`), puis un Kill conditionné par la Might
courante relue (758.1, Wind and Ghosts 198), et `[Flow]` (829 : jouable depuis le Trash — Stargazer
197, Kennen 198). Une liste.

## 7. Sacred Protector — « *I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control.* » (465.2.a, 423.1.b, 364.3.a)

Une passive qui **retire la contribution de la source aux dégâts de Combat** (465.2.a : la somme
des Might attaquantes — le Stun produit le même effet, 423.1.b : « does not contribute its might »)
sous la condition de population exacte du n°3 (`static:condition:unresolved` : la grammaire ne lit
pas « unless »). Une liste.

## 8. Aurok General — « *[Empower] [3][Order]. [Empowered][>] Your units that are [Empowered] have +2 [M] (including me).* » (827, 828, 477.2.a)

L'enveloppe `[Empowered]` (195) sur un `FriendlyGrant` filtré par **état** Empowered (la population
« your units that are Empowered », source comprise). `Mel` (196) partage `static:empowered:target:
each` : si la 196 l'a écrite, constater.

## 9. Decree of Unity — « *Kill an enemy Chaos unit or gear.* » (164.1, 355.9)

Un Kill avec le filtre de domaine (194) sur **deux types** (unité ou gear). Deux listes.

## 10. Fallen Feline — « *When you play me, name a spell. While I'm at a battlefield, opponents can't play spells with that name.* » (762, 762.1, 762.2, 419.2.a, 364.3.a)

**Nommer une carte** (762 : une carte légale du Format, pas un jeton — un choix parmi **tous les
sorts du corpus**, mémorisé sur l'instance : schéma, le modèle de The List 183 pour un tag,
refusée là et nommée au reliquat d'UNL : si The List n'est pas entrée, les deux s'écrivent ici
ensemble — nommer une carte ou un tag, pour X vocabulaire), puis une interdiction de jeu pour les
adversaires sur les sorts de ce nom, tant que la source est à un battlefield (`PassivePermission`
de jeu par nom, 166). Une liste.

## Ce qui existe (fichiers)

- l'enveloppe `[Empowered]` (195), « when I become Empowered » (198), Empower / Disempower (102, 195) ;
- `Burn` par un autre siège (411, 185), `ReflexiveTriggerInstruction` (162), le Trash adverse (182) ;
- la permission de lieu au jeu (`[Ambush]` 822, Stalking Wolf 185), `$anyTags` (185) ;
- `AtTheBoundLocation` (183), `FriendlyGrant`, `KeywordsResolver`, Shield (814) ;
- `CostModifier` (168), `ExistenceConditionShape` (182) ;
- `ActivationRestriction::TurnHistory` (170), `$perTurn` (184), le registre des désignations (170, Blade Dancer) ;
- `InsteadOnTheTargetStateShape` (183), `[Flow]` (829, 197-198) ;
- le Combat (465), le Stun (423) ;
- The List / nommer (183, reliquat), `PassivePermission` (166), le filtre de domaine (194).

## Tranches

- **T1 — la population exacte d'un lieu** : Disciple of Shen (n°3), Keeper of Law (n°4), Sacred
  Protector (n°7).
- **T2 — Empower et les coûts** : Lacerate (n°6), Aurok General (n°8), Kharox (n°1), Hungry Wolf
  (n°5).
- **T3** — Ocean Drake (n°2), Decree of Unity (n°9), Fallen Feline (n°10).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Shen
  Champion Deck` / Garen (quatre cartes), `Kennen Miracle Yt` / Garen (Decree of Unity, Fallen
  Feline), `Azir Emperor Of The Sands Germany Rocklho` / Garen ; 0 gel ; chaque déplacement
  **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 200.

## Sortie attendue

−10 textes VEN (10 impressions). Schéma probable (le sort nommé de Fallen Feline ; les
désignations au registre si elles n'y sont pas) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit
une règle lue.
