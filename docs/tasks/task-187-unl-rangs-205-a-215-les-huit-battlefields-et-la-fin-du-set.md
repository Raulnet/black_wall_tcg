# Task 187 — UNL, rangs 205 à 215 : les huit battlefields, et la fin du Set

**Cadrée le 2026-10-06 (plan 29, neuvième et dernière task)**, part au merge de la 186. Règles du
plan inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, ADR
0065 tenu, zéro ligne de JS. Cette task **ferme UNL** : tout ce que les 179 → 186 ont laissé refusé
par son nom entre dans son périmètre, relevé au lancement — soit il entre, soit son refus est
confirmé avec sa raison et son coût, dans une section « Ce qu'UNL laisse ouvert ». **Aucune carte
n'est écartée en silence.** La forme est celle de la 171 pour SFD.

## La règle commune aux huit (190.6, 190.6.a, 190.6.b, 190.6.c, 190.6.d)

Un Battlefield contrôlé a ses capacités contrôlées par son contrôleur ; non contrôlé, elles sont
contrôlées par **personne**, et le Turn Player les met sur la Chain (190.6.b) ; une capacité qui dit
qu'un joueur précis choisit a ce joueur pour contrôleur (190.6.c) ; « you » est le contrôleur du
lieu (190.6.d). **Six des huit lieux parlent d'« a player » / « they »** et non de « you » : leur
contrôleur est le joueur que la capacité nomme (190.6.c), **pas** celui du lieu — la 171 a écrit le
cas « you » (`ThisBattlefieldIsControlled`) ; le cas « the player who… » est neuf et commun à
Abandoned Hall, Altar of Blood, Ripper's Bay et Star Spring.

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Abandoned Hall | 205 | `targeting_effect` | `optional:modifier:filter:controllerRef` | — |
| Altar of Blood | 206 | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` | — |
| Black Flame Altar | 208 | `unsupported_ability` | `static:target:filter:hasKeywordIds` | — |
| Forbidding Waste | 210 | `unsupported_ability` | `static:condition:alone:controller:any` | Best Of Ivern Rqutrecht |
| Forgotten Library | 211 | `unsupported_node` | `conditional:then:predict` | — |
| Gardens of Becoming | 213 | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` | Vex Champion Deck |
| Ripper's Bay | 214 | `trigger_subject_unknown` | `unrecorded/any` | Vex Champion Deck, Lux Infinite Combo |
| Star Spring | 215 | `unsupported_trigger` | `filter.lacksNamedConditions` | Leblanc Tempo Primer, Ambessa Fox And Wolf, Vi Champion Deck |

Huit textes, huit impressions ; quatre sont dans une liste de référence. Les lieux des listes se
jouent **dès le premier tour** : une entrée déplace des graines dès la mise en place (la leçon de
la 171).

## 1. Abandoned Hall — « *When a player plays a spell, they may give a unit they control here +1 [M] this turn.* » (190.6.c, 419.4.a, 383.3.a)

Un déclencheur dont le contrôleur est **le joueur qui a joué le sort** (190.6.c), avec une cible
optionnelle parmi **ses** unités au lieu (`controllerRef` : « they control » relatif au joueur de
l'événement, pas au contrôleur du lieu). Les deux sièges peuvent le déclencher au même tour.

## 2. Altar of Blood — « *If a unit here would die during combat, its controller may pay [A][A][A] to heal it, exhaust it, and recall it instead.* » (369.1, 370.1.b, 371.2, 418.1, 455, 465, 190.6.c)

Le remplacement optionnel de mort de la 160 (Unlicensed Armory, `Zhonya`, 120) avec un **payeur
désigné** (le contrôleur de l'unité — 190.6.c), un coût en Power en résolution (`ResolutionCost`,
117 — trois Power universels), borné aux morts **en Combat** (465 : une mort par dégâts de Combat,
au Cleanup du Combat — relire où la mort est criée). Heal (418.1), exhaust, recall (455) existent.

## 3. Black Flame Altar — « *Units here with [Temporary] have [Shield].* » (814, 816, 477.2.a)

Un `FriendlyGrant` de lieu (`$anySide`, 159) filtré par **mot-clef** (`hasKeywordIds`) — un
Temporary **accordé** compte aussi (Shadow's Call, 185 : relu par couche). Écrire le filtre pour X
mot-clef.

## 4. Forbidding Waste — « *While a unit here is defending alone, it has -2 [M].* » (740.2.a, 459, 364.3.a)

Une passive de lieu sur **toute** unité (`controller:any`) sous condition d'état de Combat
(défenseur) et de solitude (740.2.a) — Crimson Pigeons (184) ouvre « attaquante avec une autre » ;
ici « défenseur seul ». Une liste.

## 5. Forgotten Library — « *While you control this battlefield, when you play a spell, if you spent [4] or more, [Predict].* » (190.6.a, 190.6.d, 436.1)

Le « while you control » de la 171 (`ThisBattlefieldIsControlled`), un déclencheur sur le jeu d'un
sort par le contrôleur avec la condition d'Energy dépensée (Jhin, 182 ; Virtuoso, 186), puis un
Predict (136). Le refus `conditional:then:predict` dit que le compilateur n'enchaîne pas la
condition et le Predict : relever si la 182 l'a fermé.

## 6. Gardens of Becoming — « *Units here have "[E]: Gain 1 XP."* » (477.2.a, 377, 730.1, 174.8)

Une **activée accordée** par une passive à une population (la 171 l'écrit pour « friendly legends
have » — `GrantedActivationShape`, empruntée par le Legend) : ici la population est « units here »,
des deux côtés, chaque unité activant la sienne (exhaust de l'unité, pas du lieu). Écrire l'octroi
pour X population. Une liste.

## 7. Ripper's Bay — « *When a unit here is returned to a player's hand, that player may pay [1] to channel 1 rune exhausted.* » (190.6.c, 129, 412)

Un déclencheur sur un **Return en main depuis ce lieu** (`PlaceInZone` vers la main, 129 — crier
l'événement avec le lieu d'origine et le propriétaire), dont le contrôleur est **le joueur qui
reçoit la carte** (190.6.c), avec un coût optionnel en résolution (117). Deux listes. La 171 l'a pris
pour exemple d'`unrecorded` dans les tests : les mettre à jour quand elle entre.

## 8. Star Spring — « *The first time a player plays a non-token unit here each turn, they may move another unit they control here to its base.* » (190.6.c, 383.1, 383.1.b, 420.1)

Un déclencheur ordinal **par joueur** (« the first time a player… each turn » : un compte par siège
au registre, `ordinal` 75 ; la 171 a dérivé « their third turn » par joueur), filtré « non-token »
(`lacksNamedConditions` : l'absence d'une condition nommée), contrôlé par ce joueur (190.6.c), avec
un Move optionnel d'une **autre** unité du même joueur au lieu vers sa base. Trois listes — la carte
qui déplace le plus de graines.

## 9. Le reliquat du Set

Au lancement, relever **toutes** les refusées d'UNL (`var/set-coverage.php`). Celles que les
179 → 186 ont laissées par leur nom sont reprises ici, dans l'ordre de collection — à ce jour :
`Lotus Trap` (13, un Replacement de dégâts « double all damage that would be dealt to it »),
`Square Up` (17, un `[Repeat]` payé par une défausse), `Dancing Grenade` (20, une offre au contrôleur
de la cible en pleine résolution, le rejeu de l'item en cours, un compte par item — le coût le plus
élevé des trois : si une task entière est confirmée, elle est **nommée et cadrée à part**, pas
écrite ici). Soit elles entrent, soit leur refus est confirmé avec sa raison et son coût.

## Ce qui existe (fichiers)

- `Battlefield.php`, `FriendlyGrant` (`$anySide`, `$tags`), les battlefields de la 159 et de la 171
  (`ThisBattlefieldIsControlled`, `GrantedActivationShape`) ;
- le remplacement optionnel de mort (120, 160), `ResolutionCost` (117), Heal / Recall ;
- `KeywordsResolver`, `LayersResolver`, la condition de Combat (184) ;
- `PlaceInZone` (129), `TurnLedger` (`ordinal` 75, par joueur 171), le Move optionnel (125) ;
- `energy_spent` (131), le Predict (136).

## Tranches

- **T1 — la règle commune** : le contrôleur d'une capacité de lieu désigné par le texte (190.6.c),
  puis Abandoned Hall (n°1), Ripper's Bay (n°7), Star Spring (n°8).
- **T2 — les passives de lieu** : Black Flame Altar (n°3), Forbidding Waste (n°4), Gardens of
  Becoming (n°6), Forgotten Library (n°5).
- **T3** — Altar of Blood (n°2), puis le reliquat (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; **toutes les paires de référence du plan 29**
  rejouées (un battlefield qui entre change la partie dès le premier tour) : Lux Proving Grounds /
  Garen Proving Grounds, `Vex Champion Deck` / Garen, `Best Of Ivern Rqutrecht` / Garen, `Lux
  Infinite Combo` / Garen, `Leblanc Tempo Primer` / Garen, `Ambessa Fox And Wolf` / Garen, `Vi
  Champion Deck` / Garen, `Teemo Turbo Tempo` / `Voilbear Dragon Storm`, `Baron Do Mf Things` /
  Garen ; 30 parties, 0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`,
  `make js-e2e-full`.
- **T5 — la documentation et le bilan d'UNL** : couverture d'entrée et de sortie du plan 29, les
  refus laissés ouverts, et **le relevé de VEN par rang** (93 au cadrage) pour le plan 30.

## Sortie attendue

−8 textes UNL, plus le reliquat. **UNL à zéro refusée**, ou la liste nommée de ce qui reste. Aucun
schéma attendu des huit lieux ; le reliquat peut en demander un.
