# Task 171 — SFD, rangs 208 à 247 : les six battlefields, et la fin du Set

**Cadrée le 2026-09-29 (plan 27, huitième et dernière task)**, part au merge de la 170. Règles du
plan 27 inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé
d'entrée à refaire au lancement). Cette task **ferme SFD** : tout ce que les 164 → 170 ont laissé
refusé par son nom entre dans son périmètre, relevé au lancement.

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Forge of the Fluft | 208 | `unsupported_ability` | `static:condition:existence` | Rumble Mecha Zero, Zed Look At The Moves |
| Forgotten Monument | 209 | `unsupported_ability` | `static:permission:duration:until_turn` | Baron Do Mf Things, Jayce Aurora Blue 1, Lux Infinite 1 |
| Marai Spire | 211 | `unsupported_ability` | `static:cost_modifier:condition:existence` | — |
| Ornn's Forge | 213 | `unsupported_ability` | `static:cost_modifier:condition:existence` | Fiora Champion, Ornn Fire Below, Ornn Poro Attack Force |
| Seat of Power | 217 | `unsupported_node` | `count:filter:type:battlefield` | Azir Emperor, Ornn Fire Below, Zed Lex 1 |
| Veiled Temple | 221 | `unsupported_effect` | `optional:detach` | Fiora Champion, Kennen Miracle, Ornn Fire Below |
| Emperor of the Sands (alt) | 247 | `unsupported_ability` | `activated:use_restriction:event_occurred` | — |

Sept textes, sept impressions. **Les six battlefields sont dans onze listes** : ce sont les cartes
de SFD les plus présentes sur la table, parce qu'un battlefield est en jeu dès le montage.

## La règle commune aux six (190.6, 190.6.a, 190.6.b, 190.6.d, 199.1)

Un battlefield est un Game Object à son propre lieu (199.1). Ses capacités sont contrôlées par son
**contrôleur** (190.6.a) ; non contrôlé, « you » ne désigne personne et l'instruction est ignorée
(190.6.d). « While you control this battlefield » est donc une condition **déjà portée par la
règle** : la passive n'a d'effet que si le battlefield a un contrôleur, et pour lui seul. La 159 a
écrit les neuf battlefields d'OGN sur ce socle (`FriendlyGrant::$anySide`, le carton balayé par
`LayersResolver`) : le refus `condition:existence` dit que la grammaire lit « While you control
this battlefield » comme une condition d'existence générale au lieu de la 190.6.

## 1. Forge of the Fluft — « *While you control this battlefield, friendly legends have "[E]: Attach an Equipment you control to a unit you control"* » (190.6.a, 477.2.a, 174.8, 434)

Un octroi de **capacité activée** au Legend du contrôleur (477.2.a, couche 2). La capacité accordée
est l'attache de Grandmaster at Arms (170) sans filtre d'état. L'octroi d'une capacité écrite entre
guillemets est la forme de Relentless Pursuit (169) : attendue écrite, ici sur un Legend et pour
la durée du contrôle.

## 2. Forgotten Monument — « *Players can't score here until their third turn* » (468, 469, 470, 471.2)

L'interdiction de Tianna (166) bornée à **un lieu** et à **un numéro de tour par joueur** : chaque
joueur compte ses propres tours. Le contrôle s'établit quand même (466.5) ; c'est le point qui ne
se gagne pas. Pas de « you » : la capacité vaut non contrôlé (190.6.b ne s'applique pas à une
interdiction sans instruction). Les Conquer / Hold Effects partent-ils quand le Score est
**interdit** et non remplacé ? 383.4.c.2.c parle de point « negated or replaced » — relire au
lancement et écrire la lecture retenue. **⚖️ n°1** — le compte des tours par joueur : **A**, dérivé
du numéro de tour et du premier joueur, sans schéma ; B, stocké. **A** (« on ne stocke que ce que
rien ne redérive »).

## 3. Marai Spire — « *While you control this battlefield, friendly [Repeat] costs cost [1] less* » (356.4.c, 820.1.c.1, 190.6.a)

Une remise de **composant** (356.4.c) sur les coûts de Repeat des sorts et capacités du
contrôleur. La forme d'Ezreal (168) restreinte à un mot-clef, sans le « or ».

## 4. Ornn's Forge — « *While you control this battlefield, the first friendly non-token gear played each turn costs [1] less* » (356.4.a, 185.1, 419.4.b, 383.1)

Une remise sur le **premier** gear non-jeton joué chaque tour par le contrôleur : un rang sur le
registre du tour (la 75, `ordinal`), lu au calcul du Total Cost. 419.4.b : « joué » pour une
capacité non déclenchée, c'est finalisé — donc un gear contré a consommé le rang. Trois listes.

## 5. Seat of Power — « *When you conquer here, draw 1 for each other battlefield you or allies control* » (383.4.c, 471.2.a, 190.2.b, 355.10.d)

Un compte de **battlefields** contrôlés (`count:filter:type:battlefield`), hors celui-ci. En 1v1
avec deux battlefields : 0 ou 1. « you or allies » : le rôle de Chem-Baroness (170), réduit à
« you ». Le contrôle est lu à la résolution. Trois listes.

## 6. Veiled Temple — « *When you conquer here, you may ready a friendly gear. If it's an Equipment, you may detach it* » (383.4.c, 383.3.a, 383.3.a.3, 415, 435, 435.4.a)

Un Conquer Effect optionnel qui **cible** un gear ami, le prépare, puis — second « may », décidé à
la résolution (383.3.a.3) — le détache s'il est un Equipment. 435.4.a : détaché à un battlefield,
il est rappelé au Cleanup suivant. Le handler `detach` est celui de la 164. Trois listes.

## 7. Emperor of the Sands (rang 247) — « *Sand Soldiers you play have [Weaponmaster]…* »

L'autre texte du Legend de la 170 (n°6). Attendue entrée avec lui : constater, et nommer la
différence de lecture entre « Your Sand Soldiers have » et « Sand Soldiers you play have » si elle
en produit une.

## 8. Le reliquat du Set

Au lancement, relever **toutes** les refusées de SFD (`var/set-coverage.php`). Chaque carte laissée
par les 164 → 170 avec un refus nommé est reprise ici, dans l'ordre de collection : soit elle
entre, soit son refus est confirmé avec sa raison et son coût estimé, dans une section « Ce que SFD
laisse ouvert » du dossier. **Aucune n'est écartée en silence.**

## Ce qui existe (fichiers)

- `Game/Battlefield.php`, `FriendlyGrant.php` (`$anySide`), `LayersResolver.php`, les neuf battlefields de la 159 ;
- `PassiveRestriction.php`, l'interdiction de Score (166) ;
- `CostModifierShape.php`, la remise de composant (168), `TurnLedger` (`ordinal`, 75) ;
- `DerivedAmountShape.php`, `BoardPopulation::matching()` (159) ;
- le handler `detach` (164), `BorrowedAbilitiesShape.php`, l'octroi d'une capacité (169).

## Tranches

- **T1** — les remises et le compte : Marai Spire (n°3), Ornn's Forge (n°4), Seat of Power (n°5).
- **T2** — Forgotten Monument (n°2, ⚖️ n°1), Veiled Temple (n°6), Forge of the Fluft (n°1),
  Emperor of the Sands alt (n°7).
- **T3** — le reliquat du Set (n°8).
- **T4 — la mesure** : couverture globale ET par Set ; **toutes les paires de référence** du plan
  27 rejouées, parce qu'un battlefield qui entre change la partie dès le premier tour : Lux/Garen,
  Teemo/Voilbear, Endless Jinx/Garen, Rumble Mecha Zero/Garen, Fiora/Garen, Azir/Garen, une paire
  Ornn ; 30 parties chacune, 0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`,
  `make js-e2e-full` (le signal d'avant-merge, un plateau bougera).
- **T5 — la documentation**, et le **bilan de SFD** : couverture d'entrée et de sortie du plan 27,
  les refus laissés ouverts, et le relevé d'UNL (119 au cadrage) pour le plan 28.

## Sortie attendue

−7 textes SFD (7 impressions), plus le reliquat. **SFD à zéro refusée**, ou la liste nommée de ce
qui reste. Aucun schéma attendu.
