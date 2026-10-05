# Task 182 — UNL, rangs 83 à 108 : de Smoke and Mirrors à Wily Newtfish

**Cadrée le 2026-10-06 (plan 29, quatrième task)**, part au merge de la 181. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Smoke and Mirrors | 83 | sort | `targeting_effect` | `choose:unrecorded_restriction` | — |
| Zilean, Time Mage | 86 | unité Champion | `unsupported_ability` | `replacement:card_played` | — |
| Gutter Palace | 88 | gear | `unsupported_node` | `conditional:existence:zone:role:none` | — |
| Jhin, Meticulous Killer (×2) | 89 | unité Champion | `unsupported_ability` | `static:cost_gated` | — |
| LeBlanc, Everywhere at Once (×2) | 90 | unité Champion | `unsupported_ability` | `static:trigger_suppressor` | — |
| Call to Battle | 101 | sort | `unsupported_effect` | `move:to:battlefield:chosen` | — |
| Disposal Order | 103 | sort | `unsupported_node` | `choice:mode:0:targeting_effect:choose:zone:trash` | Ambessa Fox And Wolf |
| Gentle Gemdragon | 104 | unité | `unsupported_trigger` | `alt:0:filter.tags` | Voilbear Dragon Storm |
| Repulse | 106 | sort | `targeting_effect` | `counter:filter:lacksTargetsFilter` | Baron Do Mf Things, Jayce Aurora Blue 1, Voilbear Dragon Storm, Renekton Draft, Renekton Nexus |
| Wily Newtfish | 108 | unité | `unsupported_ability` | `static:condition:named:has_gained_xp_this_turn` | — |

Dix textes, douze impressions. `Repulse` est jouée par **cinq** listes de référence.

## 1. Smoke and Mirrors — « *[Hidden]. [Action]. Choose a unit you control and another unit you control at a different location. If at least one of them has [Temporary], move each to the other's location. Draw 1.* » (355.5, 811.1.d.2.a, 816, 420.1)

Deux cibles amies dont la seconde est contrainte **par rapport à la première** (« at a different
location ») — c'est l'aveu `unrecordedRestriction` (355.5) que l'engin refuse par son nom. Écrire la
contrainte relationnelle entre deux cibles (`TargetExclusion` sait exclure une instance ; il faut
exclure un **lieu**). L'échange de lieux est la 433 déjà écrite (168, `swapsTheTwo`) sous condition
d'un mot-clef sur l'une des deux. La 811.1.d.2.a cite cette carte : jouée depuis la face cachée, la
première cible est prise au lieu de la carte cachée, la seconde ailleurs par construction.

## 2. Zilean, Time Mage — « *Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead.* » (371, 371.1, 371.2, 371.2.b, 369.1, 370.1.b)

La 371.2.b cite cette carte : un Replacement **optionnel**, « once each turn », sur l'événement
« jouer un jeton unité ». Le remplacement optionnel existe (160, le pas rejoué) ; ce qui manque est
l'événement « *play a token* » comme événement remplaçable, et la limite « once each turn »
(371.1 : appliqué à N événements par tour, **refuser n'use pas** la limite, 371.2.b). La « copie
additionnelle » est un **second jeton de la même définition**, pas une copie au sens 477.1.b.

## 3. Gutter Palace — « *At the start of your Beginning Phase, if you have exactly 4 cards in hand and exactly 4 units at battlefields, you win the game. — Discard 1, [E]: Play a 1 [M] Bird unit token with [Deflect].* » (195, 196, 390.2, 809)

**Une victoire par effet** (195 : « *A player also wins the game if an effect instructs them to do
so* », 196 : la partie s'arrête). Relever comment le moteur termine une partie aujourd'hui (le
Cleanup de la 472) et écrire la fin **immédiate** par instruction — `winner_index` posé hors Cleanup.
La condition compte deux populations exactes (main, unités aux battlefields). L'activée crée un jeton
que la 187 ne définit pas (« 1 Might Bird with Deflect ») : un jeton **décrit par la carte**, comme
ceux déjà écrits hors 187 (relever lesquels). Aucune liste de référence ne la joue ; un scénario de
test gagne par elle.

## 4. Jhin, Meticulous Killer — « *[Vision]. If you've spent [4] or more to play a spell this turn, you may play me for [Mind].* » (366.2, 366.2.a, 817)

Un **coût alternatif** sous condition d'un fait du tour (l'Energy dépensée pour UN sort, au registre
— `energy_spent` existe, 131 ; ici bornée à un seul sort de 4 ou plus). Le coût alternatif écrit
existe depuis la 179 (`AlternatePlayCost::Legion`) : l'étendre à une condition générique plutôt
qu'à un mot-clef (366.2.a : s'applique depuis toute zone d'où la carte se joue).

## 5. LeBlanc, Everywhere at Once — « *[Backline]. Your [Temporary] effects at my battlefield don't trigger.* » (826, 816.1.c, 383.2)

Un **suppresseur de déclencheur** : ce qui ne déclenche pas est l'effet de `[Temporary]` lui-même
(816.1.c, le kill au début de la Beginning Phase) pour les permanents du contrôleur au lieu de
LeBlanc — ses Sprites et Reflections y survivent tant qu'elle y est. C'est une passive qui retire
une capacité déclenchée à une population (477.2.a, « *removing rules text* »), bornée au lieu.
Relever si `LayersResolver` sait **retirer** un mot-clef (la couche 2 l'écrit) ; sinon l'écrire pour
X (un mot-clef quelconque), jamais pour Temporary seul.

## 6. Call to Battle — « *Move a unit you control to a battlefield you control. Then, choose an opponent. They move a unit they control to the same battlefield.* » (420.2.a, 449.1, 411)

Un Move à destination **choisie parmi les battlefields contrôlés**, puis un second Move accompli
**par l'adversaire** (411 : qui accomplit l'action), vers la même destination — l'arrêt du choix de
l'autre siège existe (`EachSeatMayInstruction`, 171 ; le Move optionnel à deux questions, 125) ; ici
l'adversaire **doit** choisir s'il a une unité, et ne choisit rien s'il n'en a aucune. La destination
du second est dérivée du premier (« the same battlefield »).

## 7. Disposal Order — « *[Reaction]. Choose one — Choose up to 3 cards from opponents' trashes. Their owners recycle them. / Draw 1.* » (355.3, 355.10.a, 355.13, 416, 416.5)

Un mode dont les cibles sont **dans le Trash adverse** (355.10.a : un Trash est Public, donc ce sont
des cibles) ; « up to 3 » (355.13), recyclées par leur propriétaire (416.5, ordre aléatoire en bas
du deck). Les modes existent (148) ; ce qui manque est la zone Trash comme population de cibles
pour un sort. Une liste la joue.

## 8. Gentle Gemdragon — « *When you play me or another Dragon, ready up to 2 runes.* » (383.4.a, 383.1)

Un déclencheur à **deux sujets alternatifs** (« me or another Dragon ») : « another Dragon » est un
filtre par tag sur l'unité jouée par le contrôleur (`alt:0:filter.tags` : la première branche de
l'alternative ne porte pas de filtre de tag). `TagVocabulary` (113). Une liste la joue (Voilbear
Dragon Storm, sept Dragons).

## 9. Repulse — « *[Reaction]. Choose a friendly unit at a battlefield. Counter an enemy spell or ability that chooses it and no other friendly unit.* » (355.9.a, 359.3.e.9.a, 421)

Un `counter` dont la cible (l'item de Chain) est **filtrée par ses propres cibles** : il cible
l'unité choisie et **aucune autre unité amie** (`lacksTargetsFilter`). Le `counter` étendu existe
(165, Not So Fast) ; lire les cibles d'un item finalisé (359.3.e.9.a : les cibles d'un item sont
lisibles, mistargets compris). Cinq listes — la carte qui déplace le plus de graines.

## 10. Wily Newtfish — « *If you've gained XP this turn, I have +1 [M] and [Ganking].* » (364.3, 364.3.a, 730.1, 810)

Une passive conditionnelle sur un **fait du tour** (XP gagnée par le contrôleur ce tour, au
registre) donnant **deux** choses — un modificateur de Might et un mot-clef. Le prédicat « has
gained XP this turn » manque au registre ; les deux grants existent.

## Ce qui existe (fichiers)

- `TargetExclusion` (132), l'échange 433 (168), `Hide.php` ;
- le remplacement optionnel et le pas rejoué (160), `TurnLedger` (`ordinal`, 75) ;
- `winner_index`, le Cleanup (472), `CreateToken` ;
- `AlternatePlayCost` (179), `energy_spent` au registre (131) ;
- `LayersResolver` (couche 2, 477.2), `KeywordsResolver` ;
- `EachSeatMayInstruction` (171), le Move optionnel (125), les modes (148) ;
- le `counter` étendu (165), `TagVocabulary` (113).

## Tranches

- **T1 — le registre du tour** : Wily Newtfish (n°10), Jhin (n°4), Zilean (n°2).
- **T2 — les cibles** : Smoke and Mirrors (n°1), Disposal Order (n°7), Repulse (n°9), Gentle
  Gemdragon (n°8), Call to Battle (n°6).
- **T3** — LeBlanc (n°5), Gutter Palace (n°3).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Voilbear Dragon Storm` / Garen
  (Gemdragon, Repulse), `Baron Do Mf Things` / Garen et `Jayce Aurora Blue 1` / Garen (Repulse),
  `Ambessa Fox And Wolf` / Garen (Disposal Order) ; 0 gel ; chaque déplacement **expliqué par la
  carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 183.

## Sortie attendue

−10 textes UNL (12 impressions). Schéma possible (la limite « once each turn » d'un remplacement,
une fin de partie par instruction) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.
