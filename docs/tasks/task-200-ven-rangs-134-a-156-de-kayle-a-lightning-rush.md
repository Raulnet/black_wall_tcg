# Task 200 — VEN, rangs 134 à 156 : de Kayle, Justified à Lightning Rush

**Cadrée le 2026-10-07 (plan 30, septième task)**, part au merge de la 199. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle des Legends et des Signatures de VEN** : cinq Legends (toutes à `[Empower]`
ou à Empower en coût) et quatre sorts Signature, plus Kayle — la seule carte du corpus Empowered
**plusieurs fois**, ce que la 441.1.b interdit par défaut (426.1.b.2 en est l'analogue pour le Buff).

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Kayle, Justified (×2, dont 185) | 134 | unité Champion | `unsupported_ability` | `static:granted_permission:be_empowered_again` | Ambessa Fox And Wolf |
| Shady Spectacles | 137 | gear (Equipment) | `unsupported_ability` | `static:choose` | — |
| Rogue Assassin (×3, dont 189 et 189★) | 139 | Legend | `unsupported_node` | `conditional:named:is_your_turn` | — |
| Dominus | 142 | sort Signature | `unsupported_node` | `grant_ability:activated` | Renekton Nexus, Renekton Draft |
| Master of Shadows (×3, dont 191 et 191★) | 143 | Legend | `unsupported_trigger` | `filter.ownedBy` | Zed Champion Deck, Zed Lex 1, Zed Look At The Moves |
| Curator of the Sands (×3, dont 192 et 192★) | 145 | Legend | `unsupported_trigger` | `filter:none` | — |
| Shadow Dash | 148 | sort Signature | `unsupported_effect` | `move:to:battlefield:chosen` | Shen Champion Deck |
| Defender of Tomorrow (×3, dont 194 et 194★) | 149 | Legend | `unsupported_ability` | `static:empowered:activated` | Jayce Aurora Blue 1 |
| Rebuttal | 152 | sort Signature | `targeting_effect` | `choose:unrecorded_restriction` | — |
| Lightning Rush | 156 | sort Signature | `targeting_effect` | `optional:choose:filter:no_type` | Kennen Draft, Kennen Miracle Yt |

Dix textes, vingt impressions ; sept listes de référence en jouent.

## 1. Kayle, Justified — « *[Empower] [3]. I can be [Empowered] up to three times. I have +2 [M] for each time I'm [Empowered]. While I'm [Empowered] three times, I have [Deflect 3] and [Ganking].* » (441.1.a, 441.1.b, 441.1.c, 426.1.b.2, 827.1.c.1)

Empowered est un état **binaire** (441.1.a) et un objet Empowered ne peut plus l'être (441.1.b) ;
la carte accorde une **permission** de l'être jusqu'à trois fois — la 426.1.b.2 est l'analogue pour
le Buff (« permission to be Buffed multiple times », que le schéma 1.58 a écrit : `buffs: int`). Un
**compte d'Empower** par instance, borné par la permission (schéma : `empowered: int` à la place du
booléen, ou un compte à côté — le modèle 1.58), un `[Empower]` activable tant que le compte est
sous la borne (827.1.c.1 : « play only if not Empowered » devient « only if under the permission »),
une passive de Might comptée, et deux mots-clefs sous condition « three times ». Deux impressions,
une liste.

## 2. Shady Spectacles — « *[Equip] [1][Order]. As this is attached to a unit, choose another friendly unit. The equipped unit becomes a copy of that unit for as long as this is attached to it.* » (718, 477.1.b, 136.2.d)

Un Equipment dont l'attache **choisit** une autre unité amie (`static:choose` : une désignation au
moment de l'attache, 355.12-like) et rend le porteur une **copie** de la choisie tant que l'attache
dure — la copie de la 181 (`CopyOf`, « l'instance porte l'id de la carte copiée ») appliquée à une
unité **existante** et **révocable** (détachée, le porteur redevient lui-même : la copie dérivée,
jamais stockée — Svellsongur, 190, pour « tant que c'est attaché »). Mirror Image / Deceiver
(reliquat d'UNL) copient **une autre** unité aussi : si ce chemin s'écrit ici, les relever.

## 3. Rogue Assassin — « *[Empower] [3][A]. [Action][>] [E]: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready it.* » (174.8, 377.2.b, 308.1, 455)

Une activée de Legend conditionnée par « it's your turn » (`conditional:named:is_your_turn` : le
Turn Player au registre — une condition triviale d'écrire) avec un Move vers la base d'une unité
amie **en Showdown** (308.1 : l'état de Showdown et ses participants) et un Ready sous `[Empowered]`.
Trois impressions.

## 4. Dominus — « *This turn, double a unit's Might and give it "[A][A]: Ready me."* » (432.1, 432.1.a, 477.2.a, 174.8)

Le **doublement** (432 — Lotus Trap, 179, l'a nommé comme un Replacement de dégâts ; ici c'est bien
la 432 : doubler la Might courante, 432.1.a, un modificateur au montant snapshotté à l'application,
477.3.b) et l'**octroi d'une activée** à une unité pour le tour (`grant_ability:activated` : Gardens
of Becoming, 187, l'accorde par une passive de lieu ; ici par un sort, pour le tour — la 171 l'a
écrit accordé à un Legend). Deux listes.

## 5. Master of Shadows — « *When you banish a card you own, empower me. [Action][>] Disempower me, [E]: Discard 1, then draw 1.* » (427, 127.1, 441.1, 442, 174.7, 174.8)

Un déclencheur de Legend sur « *you banish a card you own* » (`filter.ownedBy` : le propriétaire de
la carte bannie, 127.1, au registre — le Banish crie-t-il son propriétaire ?), un Empower de la
source, et une activée au coût **Disempower + exhaust** (le `disempower` en coût existe, 102). Trois
impressions, trois listes.

## 6. Curator of the Sands — « *When you play a unit, gear, or activated ability with Energy cost [7] or more, you may exhaust me to ready up to 2 runes.* » (377.2.a, 419.4.a, 206, 206.1)

Un déclencheur sur le jeu d'une **carte ou d'une capacité activée** (377.2.a : « playing an
activated ability » se remplit à sa résolution — `ability_activated` de la 171) filtré par **coût en
Energy** (206 pour une carte, 206.1 pour une capacité : son coût de base) — `filter:none` : le
sujet à trois natures n'est pas lu. Puis un coût optionnel en résolution (exhaust de la source) et
un Ready. Trois impressions.

## 7. Shadow Dash — « *Move an enemy unit to a battlefield where you have units. If you have exactly two units there, they each get +1 [M] this turn. [Flow] [5][A][A].* » (420.1, 449.1, 355.5)

Un Move d'une unité ennemie vers un lieu **choisi sous contrainte** (« where you have units » — la
contrainte de lieu de Moonfall, 186, et de Call to Battle, reliquat), puis une population exacte au
lieu (199) et un modificateur collectif ; `[Flow]` (829). Une liste.

## 8. Defender of Tomorrow — « *[Empower] [2][A][A]. [1], [E]: Ready a gear. [Empowered][>] [1], [E]: Ready 2 gear.* » (827, 828, 174.8)

Deux activées de Legend dont la seconde est une Dependent Ability d'`[Empowered]` (l'enveloppe de la
195 sur une **activée** — `static:empowered:activated`) ; les deux partagent l'exhaust de la source
(Honeyfruit, 180 : une seule offerte à la fois, le moteur offre moins que la règle, jamais plus — à
relire ici : sous Empowered, la seconde domine-t-elle la première ?). Trois impressions, une liste.

## 9. Rebuttal — « *[Reaction]. Choose a spell with Energy cost no more than [4]. You may pay [A]. If you do, gain control of it and you may make new choices for it. Otherwise, counter it.* » (355.5, 206, 425, 751, 753, 753.2)

Une cible **item de Chain** filtrée par coût imprimé (206 — l'aveu 355.5), un coût optionnel en
résolution (117), puis **prendre le contrôle d'un item de Chain** et refaire ses choix (751-753 :
`ChainItem::transferControl()` + `NewChoicesInstruction` existent, 162 — 753.2 : pas de nouveaux
choix s'il n'y en a aucun de légal) ; sinon le `counter` (165). Jamais jouée en liste : une partie
scénarisée.

## 10. Lightning Rush — « *Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. [Flow] [2][A].* » (436, 424, 829)

Le lot regardé (136) avec un choix **sans filtre de type** (`filter:no_type` — Ashe, 185, l'a écrit
pour une main révélée ; ici pour un lot), le reste **au Trash** (pas recyclé : une destination de
lot neuve — `PoolRest` vers le Trash), et `[Flow]`. Deux listes.

## Ce qui existe (fichiers)

- Empower / Empowered (102, 195, 196, 197), `buffs: int` (schéma 1.58, ADR 0081) ;
- `CopyOf` (181), `TextCopies` (190), le handler `attach` / `detach` (164) ;
- le Showdown (308), `PlaceInZone` / Recall (129, 455), l'activée de Legend (174.8) ;
- le doublement 432 (si la 179 l'a laissé ouvert), `GrantedActivationShape` (171, 187), le snapshot d'un montant (92) ;
- `Banish` et ses faits (170, 427), `paidWith: disempower` (102) ;
- `ability_activated` (171), le coût imprimé (206) ;
- la contrainte de lieu (186), la population exacte (199), `[Flow]` (829) ;
- `ChainItem::transferControl()`, `NewChoicesInstruction` (162), le `counter` (165) ;
- `PoolSelection` / `PoolRest` (136), le choix sans type (185).

## Tranches

- **T1 — Empower** : Kayle (n°1, le compte d'Empower — schéma), Defender of Tomorrow (n°8), Master
  of Shadows (n°5), Rogue Assassin (n°3).
- **T2 — les Signatures** : Dominus (n°4), Shadow Dash (n°7), Lightning Rush (n°10), Rebuttal (n°9).
- **T3** — Curator of the Sands (n°6), Shady Spectacles (n°2).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Zed Champion
  Deck` / Garen et `Zed Lex 1` / Garen (Master of Shadows), `Ambessa Fox And Wolf` / Garen (Kayle),
  `Renekton Nexus` / Garen (Dominus), `Jayce Aurora Blue 1` / Garen (Defender), `Kennen Draft` /
  Garen (Lightning Rush), `Shen Champion Deck` / Garen (Shadow Dash) ; 0 gel ; chaque déplacement
  **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 201 — il ne doit plus
  contenir que les battlefields (157-166) et les refusées nommées des tasks précédentes.

## Sortie attendue

−10 textes VEN (20 impressions). Schéma attendu (le compte d'Empower de Kayle ; le sort nommé si la
199 ne l'a pas fait) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.
