# Task 171 — SFD, rangs 208 à 247 : les six battlefields, et la fin du Set

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 20 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-task-171`, **opus-moteur**, 2026-10-01. **SFD ferme à deux refusées sur 287 impressions** : les cinq
battlefields encore refusés entrent (`Veiled Temple` et `Emperor of the Sands` sfd-247 étaient déjà entrés par la 170 —
constaté), et trois des cinq cartes du reliquat avec eux. Couverture 185 / 784 / 211 → **185 / 792 / 203**, SFD refusées
10 → **2** ([`#couverture-171`](#couverture-171)). Schéma d'état **1.75**
([ADR 0109](../adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md)) ; CardAst inchangé (2.167),
un artefact change (`sfd-075-221`). Commits `4ac39316` (T1-T2), `8cf7aa97` (T3), puis T4-T5.

- **La règle commune (190.6).** « *While you control this battlefield* » est lue comme ce que la règle dit déjà :
  `ControlledBattlefieldShape` → `ThisBattlefieldIsControlled` (190.6.a, 190.6.d), vrai quand le lieu a un contrôleur,
  le siège reçu jamais comparé (l'instance du carton garde son propriétaire). Le carton d'un Battlefield CONTRÔLÉ devient
  une source de coût de son contrôleur (`CostResolver` `#le-carton-dun-lieu`).
- **T1 — les remises et le compte.** `Marai Spire` : la remise de composante d'Ezreal (356.4.c) bornée au `[Repeat]`
  (`CostModifier::$onlyOnAdditionalCost`, 820.1.c.1), en ressources écrites. `Ornn's Forge` : le premier gear non-jeton
  finalisé du tour (419.4.b, 185.1, `CostModifier::$firstEachTurn` / `$excludesTokens`, relu au registre). `Seat of
  Power` : `PlayerStat::OtherBattlefieldsControlled` (190.2) — « *or allies* » sans référent en Duel (483.2.a).
- **T2 — Forgotten Monument et Forge of the Fluft.** `Forgotten Monument` (⚖️ n°1 en A) : `PassivePermission::ScoreHere`
  borné au lieu, chaque joueur jusqu'à son troisième tour (`PassiveRestriction::$untilOwnTurn`), le compte DÉRIVÉ par
  `Boardgame::turnsStartedBy()` (115.1.c) ; le Score d'un Conquer ou d'un Hold nomme son lieu
  (`PermissionRestrictions` `#un-score-a-un-lieu`). `Forge of the Fluft` : une capacité activée accordée par une passive
  (477.2.a, 174.8) — `GrantedActivationShape`, offerte au Legend du contrôleur et EMPRUNTÉE par lui
  (`RiftboundActivations` `#accordees`), `compileAbility()` déballant le rang de la passive.
- **T3 — le reliquat.** `Prize of Progress` : `ability_activated` crié à la résolution d'une activée posée sur la Chain
  (377.2.a, `GameEvent` `#une-activee-a-resolu`), le fait `of_gear` ; la grammaire lit « *an activated ability* » comme
  le nom de l'événement (`TriggerSubjectClassifier::ACTIVATED_ABILITY_WORDS`). `Card Sharp` : `EachSeatMayInstruction`,
  un oui/non par siège dans l'ordre du tour (383.3.a.3, 411.1, 303.2.a), le jeton du contrôleur au « oui » de chaque
  adversaire. `Ancient Henge` : le geste `add:amount:{X}:{instance}` (204.3.b, 429.2), hors Chain, sans annulation.
- **T4 — la mesure** ([`#cpu-171`](#cpu-171)).
- **T5 — la documentation et le bilan de SFD** ([`#bilan-sfd`](#bilan-sfd), [`#releve-unl`](#releve-unl)).

<a id="ecarts-171"></a>
### Écarts au cadrage, nommés

1. **Deux commits de code et non trois** : T1 et T2 partagent la condition de la 190.6, `CostResolver` et
   `PassiveAbility` ; le reliquat (T3) est un commit à part.
2. **Le dossier était périmé à l'entrée** : `Veiled Temple` (n°6) et `Emperor of the Sands` sfd-247 (n°7) étaient entrés
   par la 170 ; la différence « *Your Sand Soldiers have* » / « *Sand Soldiers you play have* » ne produit aucune lecture
   distincte (constaté par la 170, 821.2). Le reliquat relevé au lancement compte **cinq** cartes, pas une liste ouverte.
3. **Numéros** : relus au `grep -nE "^NNN\."`, tous justes à la relecture — la **466.5** (le contrôle s'établit, puis
   la 466.5.d en fait un Conquer), la **470** (scoré une fois par lieu et par tour), les **383.4.c.2.c / 383.4.d.2.c** (un
   Score interdit laisse partir les Conquer / Hold Effects : la lecture de la 166 est gardée) et la **190.6.b**
   (l'interdiction de Monument n'instruit personne et vaut sur un lieu non contrôlé). Les numéros que ce code ajoute sont
   relus de la même façon ; la **444.2.a** citée pour l'annulation d'un `[Add]` parle de défaire un paiement de carte ou
   de capacité, la lecture que `AddAbilities` `#undo` fait déjà.
4. **⚖️ n°1 en A, et son écart** : le compte des tours d'un joueur est dérivé de la file de la 115.1.c ; un **Additional
   Turn** (737, `Time Warp`) n'est pas vu — le siège qui l'a pris est crédité d'un tour de moins, l'autre d'un de plus
   (`Boardgame` `#lecart-du-tour-additionnel`). Le fermer serait l'option B.
5. **`Marai Spire`** : les `[Repeat]` de CAPACITÉ (820.1.a) n'ont aucun chemin de paiement dans ce moteur ; la remise ne
   porte que sur ceux des sorts. Zéro occupant au corpus.
6. **`Forge of the Fluft`** : la capacité accordée se sert par l'adresse d'une capacité EMPRUNTÉE
   (`activate:{legend}:{n}:borrowed:{carte}:{rang}`), sans section neuve et sans schéma.
7. **`Ancient Henge`, la forme de l'identifiant** : le cadrage proposait `add:{instance}:amount:{X}` ; un identifiant
   d'instance porte des deux-points et la grammaire des `add:` est `add:{verbe}:{instance}` — le geste est donc
   `add:amount:{X}:{instance}`. **Servi sans `instanceId`** : le menu contextuel lève sur un geste qu'il ne sait pas
   composer ; l'écran ne l'offre pas (`plateau.md` `#le-montant-dun-add`). Aucune annulation n'est offerte.
8. **`Prize of Progress`** : l'exclusion des `[Add]` (429.2) est nommée (`GameEvent` `#pas-un-add`) — l'activée de
   `Ancient Henge` ne le fait pas grandir. `ChainItem::isAnActivation()` lit `awaitsController`, que seul
   `PlayCard::activate()` pose.
9. **`Card Sharp`** : « *opponent* » de « *for each opponent who did* » est lu sur la convention documentée du parseur, le
   `ForEachChoiceEffectNode` ne portant aucun rôle ; le jeton du contrôleur se crée au « oui » de chaque adversaire et non
   après toutes les réponses (écart d'ordre non observable, `EachSeatMayInstruction` `#pour-chaque-adversaire-qui-la-fait`).
10. **Entrées en avance / refus renommés** (aucune carte d'un autre Set n'entre) : `Forgotten Library` (UNL)
    `condition:existence:determiner:self` → `conditional:then:predict` ; `Piltovan Forge` (VEN)
    `static:cost_modifier:condition:existence` → `static:cost_modifier:appliesTo:ability_activation_cost` ; `Gardens of
    Becoming` (UNL) `static:operation:grant_ability` → `static:grant_ability:activated:target:filter:namedConditions` ;
    `Curator of the Sands` ×2 (VEN) `unemitted_event:ability_activated` → `unsupported_trigger:filter:none`. Chacun nomme
    désormais l'obstacle suivant.
11. **Grammaire** : un artefact change (`Prize of Progress`, `object: unrecorded` → `any`) ; le site
    `TriggerClauseParser::subjectRestriction` de `report-gaps` descend de 9 à **8** cartes. Les tests qui citaient Prize
    comme exemple d'`unrecorded` citent `Ripper's Bay`.
12. **Un schéma, que la sortie attendue n'attendait pas** : les cinq battlefields n'en montent aucun (⚖️ n°1 en A) ; le
    reliquat en monte un — `ability_activated` au registre du tour et son fait `of_gear` (`Prize of Progress`), les clefs
    `eachseat:{rang}:{siège}` (`Card Sharp`) — sous UN numéro, **1.75** (ADR 0109).
13. **Écran** : deux remontées dans `plateau.md` (`#le-montant-dun-add`, `#ne-pas-marquer-ici-a-lecran`) ; la question de
    `Card Sharp` est un oui/non existant (`rescost:`) posé à l'autre siège. Zéro ligne de JS.

<a id="sfd-laisse-ouvert"></a>
### Ce que SFD laisse ouvert — deux cartes, nommées

| Carte | Rang | Refus | Pourquoi | Coût estimé |
|---|---|---|---|---|
| `Void Hatchling` | 18 | `unsupported_ability` `replacement:reveal` | La QUESTION existe (l'arrêt `predict`, 436.1) ; ce qui manque est le CROCHET : « *If you would reveal cards from a deck, look at the top card first* » (369.1, 370.1.b.1) remplace TOUTE révélation d'un deck par son contrôleur, or ce moteur révèle depuis un deck en cinq endroits (`EffectExecutor::reveal()`, le lot regardé de `PoolCandidates`, `revealUntil`, la rune révélée d'un réflexe, le lot compté de `Teemo`). Chacun devrait s'arrêter AVANT de révéler et garder une marque par item pour ne pas redemander à la reprise ; deux Hatchlings demandent la 372 (deux Replacements sur un même événement). Ne l'écrire qu'à un site appliquerait MOINS que la carte ailleurs — la carte resterait fausse sous un verdict jouable. | une task : cinq sites, un arrêt, une clef d'item par rang, un test par site |
| `Svellsongur` | 59 | `unsupported_ability` `copy_text:effect_text` | Le doublement SE DÉRIVE (aucun texte à stocker : le texte copié est celui du porteur, 718.3, 477.2.c) — ce qui manque est le nombre de LECTEURS : un porteur qui « *a son texte deux fois* » doit être doublé par chaque lecteur du texte d'un objet — les déclencheurs (`RiftboundTriggerDetector`), les passives amies et de niveau (`LayersResolver`), les mots-clefs (`KeywordsResolver`, sommés par la 807.2), les activées (`RiftboundActivations`), les coûts (`CostResolver`), les permissions accordées et retirées, le Bonus Damage et le Prevent. `EffectTextPassive` (170) en couvre trois familles ; un doublement partiel ferait une carte jouable fausse. ⚖️ n°2 de la 165 : **B, confirmé**. | une task : ~9 lecteurs, un « nombre de fois » par source, sans schéma |

Les deux sont au main deck d'aucune liste de référence (`Svellsongur` est dans `Orn Power Nexus 9 Seals`).

## Mesures

<a id="releve-171"></a>
### Le relevé d'entrée — `main` `8a58ec04`, avant toute ligne de code

Couverture 185 / 784 / 211 ; refusées OGN 0 / OGS 0 / SFD **10** / UNL 108 / VEN 93. Les dix de SFD : cinq battlefields
(`Forge of the Fluft`, `Forgotten Monument`, `Marai Spire`, `Ornn's Forge`, `Seat of Power`) et cinq reliquats (`Void
Hatchling`, `Svellsongur`, `Prize of Progress`, `Card Sharp`, `Ancient Henge`). `Veiled Temple` et `Emperor of the Sands`
sfd-247 étaient déjà exécutables. 4 034 tests PHP, schéma 1.74.

<a id="couverture-171"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `8a58ec04`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 185 / 784 / 211 | **185 / 792 / 203** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 45 · 232 · 10 | **45 · 240 · 2** |
| UNL | 26 · 154 · 108 | 26 · 154 · 108 |
| VEN | 21 · 114 · 93 | 21 · 114 · 93 |

Comparaison carte à carte des deux `var/set-coverage.json` — **8 cartes entrent, toutes de SFD** : `Forge of the Fluft`,
`Forgotten Monument`, `Marai Spire`, `Ornn's Forge`, `Seat of Power`, `Prize of Progress`, `Card Sharp`, `Ancient Henge`
(sans effet de carte : leurs effets vivent dans des capacités). **Quatre refus changent de nom sans entrer** (écart n°10) :
`Forgotten Library`, `Gardens of Becoming` (UNL), `Piltovan Forge`, `Curator of the Sands` ×2 (VEN). **CardAst** : un
artefact sur 1 180 (`sfd-075-221`) ; `make ast-report` : `TriggerClauseParser::subjectRestriction` 9 → 8 cartes, rien
d'autre ne bouge.

<a id="cpu-171"></a>
### Les quinze paires CPU — `riftbound:game:measure --no-debug`, `deck_plan`, 30 parties, graines 1..30

Le « avant » est **rejoué** sur le code de `main` `8a58ec04` dans ce worktree (`Game/`, `Service/`, `Ast/` rendus à la
base, l'artefact de `Prize of Progress` aussi), puis le code de la task remis. Chaque partie est relue dans la base
(`game_sessions`, le premier snapshot pour les deux battlefields en jeu, `session_decisions` pour les activations
accordées de `Forge of the Fluft`).

| Paire | avant (score / pas) | après (score / pas) | battlefield de la task en jeu |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 | **12-18 / 21 614** — identique | aucun |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 4-26 / 19 742 | **4-26 / 19 742** — identique | aucun |
| `Endless Jinx` / `Garen` | 10-20 / 19 840 | **10-20 / 19 840** — identique | aucun |
| `Rumble Mecha Zero Battering Ram` / `Garen` | 27-3 / 19 764 | **27-3 / 19 988** | `Forge of the Fluft` 11 / 30 |
| `Fiora Champion Deck` / `Garen` | 8-22 / 17 607 | **8-22 / 17 674** | `Ornn's Forge` 11 / 30 |
| `Azir Emperor Of The Sands Germany Rocklho` / `Garen` | 0-30 / 14 030 | **0-30 / 14 170** | `Seat of Power` 11 / 30 |
| `Ornn Poro Attack Force` / `Garen` | 12-18 / 18 453 | **13-17 / 18 737** | `Ornn's Forge` 11 / 30 |
| `Lux Infinite Combo` / `Garen` | 0-30 / 22 127 | **0-30 / 22 127** — identique | aucun |
| `Leblanc Tempo Primer` / `Garen` | 6-24 / 18 184 | **6-24 / 18 184** — identique | aucun |
| `Ornn Fire Below The Mountain` / `Garen` | 9-21 / 18 458 | **9-21 / 19 346** | `Seat of Power` 11, `Ornn's Forge` 8 |
| `Baron Do Mf Things` / `Garen` | 24-6 / 22 897 | **25-5 / 23 205** | `Forgotten Monument` 8 / 30 |
| `Jayce Aurora Blue 1` / `Garen` | 10-20 / 21 499 | **10-20 / 21 887** | `Forgotten Monument` 11 / 30 |
| `Lux Infinite 1` / `Garen` | 1-29 / 26 732 | **1-29 / 27 052** | `Forgotten Monument` 8 / 30 |
| `Zed Lex 1` / `Garen` | 8-22 / 19 699 | **8-22 / 19 939** | `Seat of Power` 11 / 30 |
| `Zed Look At The Moves` / `Garen` | 6-24 / 16 651 | **6-24 / 16 689** | `Forge of the Fluft` 8 / 30 |

**Chaque déplacement a sa carte, graine par graine** — toute graine dont le vainqueur ou la longueur change a l'un des
cinq battlefields en jeu, et aucune autre ne bouge :

- **Lux/Garen, Teemo/Voilbear, Endless Jinx/Garen, Lux Infinite Combo/Garen, Leblanc/Garen** : identiques à l'unité près,
  aucun battlefield de la task dans ces listes. **La référence Lux/Garen du plan reste 12-18 / 21 614.**
- **Rumble/Garen** : même score ; 7 graines s'allongent ou raccourcissent (6, 22, 23, 25, 27, 29, 30), toutes avec
  `Forge of the Fluft` — le Legend de Rumble active l'attache accordée **35 fois** dans ces 7 parties.
- **Fiora/Garen** : même score ; 5 graines (7, 12, 13, 14, 20), toutes avec `Ornn's Forge` (le premier gear du tour
  coûte 1 de moins).
- **Azir/Garen** : même score ; les 11 graines où `Seat of Power` est en jeu s'allongent de 8 à 24 pas (la pioche au
  Conquer).
- **Ornn Poro/Garen** : 12-18 → 13-17 ; la graine 29 passe à Ornn (674 → 916 snapshots), 5 autres bougent, toutes avec
  `Ornn's Forge`.
- **Ornn Fire Below/Garen** : 9-21 identique en compte, deux graines échangent leur vainqueur — la 3 passe à Garen et la
  18 à Ornn (`Ornn's Forge`) ; 11 graines s'allongent avec `Seat of Power`.
- **Baron/Garen** : 24-6 → 25-5 ; la graine 4 passe à Baron, la 17 s'allonge — toutes deux avec `Forgotten Monument`
  (le Score interdit au lieu pendant deux tours de chaque joueur allonge la partie).
- **Jayce/Garen, Lux Infinite 1/Garen** : même score ; 4 et 2 graines s'allongent (87 à 223 snapshots), toutes avec
  `Forgotten Monument`.
- **Zed Lex 1/Garen** : même score ; les 11 graines de `Seat of Power` s'allongent. **Zed Look At The Moves/Garen** :
  même score ; 2 graines avec `Forge of the Fluft` (7 activations accordées).

**0 gel sur les 450 parties** (30/30 terminées sur chacune des quinze paires, avant comme après). **Un plantage de MÉMOIRE,
nommé** : la première passe « après » de `Lux Infinite 1` a dépassé la limite de 512 Mo du processus à la 4ᵉ partie,
après une 3ᵉ de 1 369 snapshots — la graine 4 rejouée seule finit en 804 pas. La commande garde ses parties en mémoire
d'une graine à l'autre ; ce n'est pas un gel du moteur, et la paire a été rejouée entière, avant et après, sous
`-d memory_limit=2G` (les quatorze autres « avant » aussi, sans effet sur un résultat déterministe).
<a id="gardes-171"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 042 tests, OK** (3 notices PHPUnit préexistantes) — 4 034 à l'entrée, +8 (`SpiritforgedBattlefieldsTest`) ; recensements tenus à jour (`CleanupTimingTest`, `RefusalCodeTest`), listes jouables (+`Prize of Progress`, +`Card Sharp`), deux exemples d'`unemitted_event` passés à `cleanup_started`, deux de `TriggerSubjectTest` à `Ripper's Bay` |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make test-suites-check` | vert (4 042 = somme des suites) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; index des ADR régénéré (ADR 0109), `MOTEUR_INDEX` régénéré |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e-full` | **99 passed** (23,3 min, `@long` compris) ; aucun plateau pré-monté n'a bougé |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2=… --runs=30` sur la base de dev (`make db`, `cache:clear --no-debug`,
`-d memory_limit=2G` pour `Lux Infinite 1`).

<a id="bilan-sfd"></a>
## Le bilan de SFD — plan 27, tasks 164 → 171

| | cadrage du plan (2026-09-29, brief) | entrée de la 164 (`main` `423f66d7`) | sortie de la 171 |
|---|---|---|---|
| couverture (avec effet / sans effet / refusées) | 160 / 667 / 353 | 168 / 696 / 316 | **185 / 792 / 203** |
| SFD (avec effet · sans effet · refusées) | 98 refusées | 29 · 163 · 95 | **45 · 240 · 2** |
| OGN · OGS | 0 refusée | 0 · 0 | 0 · 0 |
| UNL refusées | 119 | 119 | 108 |
| VEN refusées | — | 102 | 93 |

**SFD ferme à deux refusées sur 287 impressions**, chacune nommée avec sa raison et son coût
([`#sfd-laisse-ouvert`](#sfd-laisse-ouvert)) : `Void Hatchling` (le crochet de cinq sites de révélation) et `Svellsongur`
(le doublement de ~9 lecteurs du texte d'un objet). Aucune carte de SFD n'a été écartée en silence. Les entrées de SFD
ont fait entrer en avance 11 cartes d'UNL et 9 de VEN sur le plan, et ont renommé les refus de plusieurs autres.

<a id="releve-unl"></a>
## Le relevé d'UNL — ce sur quoi le plan 29 se cadre (`main` + task-171)

**108 impressions UNL refusées** (88 noms), par motif : `unsupported_ability` 35, `unsupported_node` 33, `targeting_effect` 14, `unsupported_effect` 10, `trigger_subject_unknown` 7, `unsupported_trigger` 5, `unsupported_field` 3, `unsupported_keyword` 1.

Par tranche de rang : 1–50 : 19, 51–100 : 22, 101–150 : 25, 151–200 : 25, 201–250 : 17 (rangs `t…` des jetons comptés à leur numéro).

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 3 | `unl-t03` Brush | `unsupported_effect` | `optional:replace` | Bird, Cat, Dog, Poro, and Ivern units here have +1 :rb_might:. / When you score here, you may replace this with the battlefield it replaced. |
| 4 | `unl-t04` Buff | `unsupported_ability` | `static:permission:multiple_buffs` | A unit may have no more than one buff at a time. |
| 8 | `unl-008-219` Towering Pairofant | `unsupported_ability` | `replacement:entered_board:condition:event_occurred` | [Assault] (+1 :rb_might: while I'm an attacker.) / If a unit died this turn, I enter ready. |
| 13 | `unl-013-219` Lotus Trap | `unsupported_effect` | `double:attribute:none` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a uni… |
| 14 | `unl-014-219` Monster Harpoon | `unsupported_node` | `conditional:replaces_previous:existence:named_conditions` | [Action] (Play on your turn or in showdowns.) / Deal 2 to a unit at a battlefield. If you control a facedown card, deal 4 to it instead. |
| 15 | `unl-015-219` Right of Conquest | `unsupported_node` | `count:filter:type:battlefield` | Draw 1, then draw 1 for each battlefield you or allies control. |
| 16 | `unl-016-219` Scorchclaw | `unsupported_ability` | `replacement:entered_board:condition:comparison` | [Hunt 2] (When I conquer or hold, gain 2 XP.) / [Level 3][>] I have +1 :rb_might: and enter ready. (While you have 3+ XP, get the effect.) |
| 17 | `unl-017-219` Square Up | `unsupported_ability` | `additional_cost:repeat:discard` | [Repeat] — Discard 1 (You may pay the additional cost to repeat this spell's effect.) / Give a unit [Assault 4] this turn. (+4 :rb_might: while it's an attacker.) |
| 20 | `unl-020-219` Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` | Deal 2 to a unit. Its controller may play this spell again for :rb_rune_rainbow:. If they do, this deals 1 additional Bonus Damage for each time this spell has dealt d… |
| 25 | `unl-025-219` Undying Legion | `unsupported_ability` | `static:optional:alternate_cost:legion` | [Legion][>] You may play me from your trash for :rb_energy_3::rb_rune_fury:. (Get the effect if you've played another card this turn.) |
| 31 | `unl-031-219` Combat Experience | `unsupported_ability` | `static:level:duration:this_turn` | [Reaction] (Play any time, even before spells and abilities resolve.) / Give a unit +1 :rb_might: this turn. / [Level 6][>] Give it +3 :rb_might: this turn instead. (W… |
| 37 | `unl-037-219` Shadow Watcher | `unsupported_ability` | `replacement:entered_board:condition:event_occurred` | If a friendly unit died during your Beginning Phase this turn, I enter ready. |
| 38 | `unl-038-219` Skyward Strike | `unsupported_ability` | `static:level:action` | Move an enemy unit. / [Level 6][>] [Stun] an enemy unit. (While you have 6+ XP, get the effect. A stunned unit doesn't deal combat damage this turn.) |
| 40 | `unl-040-219` Wuju Apprentice | `unsupported_ability` | `static:level:triggered` | [Hunt] (When I conquer or hold, gain 1 XP.) / [Level 6][>] When you play me, draw 1. (While you have 6+ XP, get the effect.) |
| 42 | `unl-042-219` Back Off | `unsupported_node` | `conditional:named:was_played_from_hand` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Action] (Play on your turn or in showdowns.) / [Stun] a unit. (It doesn't deal comb… |
| 45 | `unl-045-219` Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` | [Action][>] Exhaust a unit you control, :rb_exhaust:: Move a different unit you control to the location of the unit you exhausted to pay for this ability. |
| 46 | `unl-046-219` Friendship | `unsupported_node` | `modifier:amount:binary:right:tag_coverage_count` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a unit. Give it +1 :rb_might: this turn for each of the following tags among your units … |
| 49 | `unl-049-219` Honeyfruit | `unsupported_ability` | `static:level:activated` | This enters exhausted. / [Reaction][>] :rb_exhaust:: [Add] :rb_rune_rainbow:. (Abilities that add resources can't be reacted to.) / [Level 6][>] [>>][Reaction][>] :rb_… |
| 50 | `unl-050-219` Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | When I hold, at the start of your next Main Phase, you may move an enemy unit to this battlefield. |
| 51 | `unl-051-219` Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` | When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a… |
| 51 | `unl-051a-219` Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` | When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a… |
| 53 | `unl-053-219` Scuttle Crab | `unsupported_node` | `modifier:operation:grant_permission` | (Units with 0 :rb_might: can conquer and hold.) / When you play me, draw 1. / [Deathknell][>] Choose an opponent. They reveal their hand. You can look at their facedow… |
| 54 | `unl-054-219` Tricksy Tentacles | `targeting_effect` | `move:filter:namedConditions:is_same_controller` | Move any number of enemy units with the same controller and a total Might of 8 or less to a single location. |
| 55 | `unl-055-219` Vex, Mocking | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | [Shield] (+1 :rb_might: while I'm a defender.) / [Tank] (I must be assigned combat damage first.) / When you [Stun] an enemy unit at a battlefield, you may move me to … |
| 55 | `unl-055a-219` Vex, Mocking | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | [Shield] / [Tank] / When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield. |
| 64 | `unl-064-219` Fate Weaver | `targeting_effect` | `reveal:filter:statComparisons:energy_cost` | When you play me, look at the top 4 cards of your Main Deck. You may reveal a spell with Energy cost :rb_energy_4: or more from among them and draw it. Recycle the rest. |
| 72 | `unl-072-219` Crescent Strike | `targeting_effect` | `deal_damage:reference` | [Action] (Play on your turn or in showdowns.) / Choose a battlefield and an enemy unit there. Deal 4 to that unit and 1 to each other enemy unit there. |
| 78 | `unl-078-219` Sprite Fountain | `unsupported_node` | `activate_triggers:card_played` | [Temporary] (Kill this at the start of its controller's Beginning Phase, before scoring.) / When you play this, play a ready 3 :rb_might: Sprite unit token with [Tempo… |
| 79 | `unl-079-219` Diana, Lunari | `unsupported_trigger` | `role:self` | When a showdown begins here, you may pay :rb_energy_1:. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it. (To Predict, look a… |
| 79 | `unl-079a-219` Diana, Lunari | `unsupported_trigger` | `role:self` | When a showdown begins here, you may pay :rb_energy_1:. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it. |
| 80 | `unl-080-219` Hwei, Brooding Painter | `unsupported_node` | `type_branch` | When I move, draw 1, then discard 1. Then, do the following based on the discarded card's type: / Spell — Draw 1. / Gear — Ready up to 2 runes. / Unit — Give me +3 :rb… |
| 81 | `unl-081-219` Keeper of Masks | `unsupported_node` | `create_token:undescribed_might:Reflection` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Temporary] (Kill me at the start of my controller's Beginning Phase, before scoring… |
| 82 | `unl-082-219` Lillia, Fae Fawn | `trigger_subject_unknown` | `self/unrecorded` | [Accelerate] (You may pay :rb_energy_1::rb_rune_mind: as an additional cost to have me enter ready.) / When I move from a location, play a 3 :rb_might: Sprite unit tok… |
| 82 | `unl-082a-219` Lillia, Fae Fawn | `trigger_subject_unknown` | `self/unrecorded` | [Accelerate] / When I move from a location, play a 3 :rb_might: Sprite unit token with [Temporary] there. |
| 83 | `unl-083-219` Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Action] (Play on your turn or in showdowns.) / Choose a unit you control and anothe… |
| 86 | `unl-086-219` Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead. |
| 88 | `unl-088-219` Gutter Palace | `unsupported_node` | `conditional:existence:zone:role:none` | At the start of your Beginning Phase, if you have exactly 4 cards in hand and exactly 4 units at battlefields, you win the game. / Discard 1, :rb_exhaust:: Play a 1 :r… |
| 89 | `unl-089-219` Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) / If you've spent :rb_energy_4: or more to play a spell this turn, you may pla… |
| 89 | `unl-089a-219` Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | [Vision] / If you've spent :rb_energy_4: or more to play a spell this turn, you may play me for :rb_rune_mind:. |
| 90 | `unl-090-219` LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` | [Backline] (I must be assigned combat damage last.) / Your [Temporary] effects at my battlefield don't trigger. |
| 90 | `unl-090a-219` LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` | [Backline] / Your [Temporary] effects at my battlefield don't trigger. |
| 101 | `unl-101-219` Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` | Move a unit you control to a battlefield you control. Then, choose an opponent. They move a unit they control to the same battlefield. |
| 103 | `unl-103-219` Disposal Order | `unsupported_node` | `choice:mode:0:targeting_effect:choose:zone:trash` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose one — / Choose up to 3 cards from opponents' trashes. Their owners recycle them. / Draw 1. |
| 104 | `unl-104-219` Gentle Gemdragon | `unsupported_trigger` | `alt:0:filter.tags` | When you play me or another Dragon, ready up to 2 runes. |
| 106 | `unl-106-219` Repulse | `targeting_effect` | `counter:filter:lacksTargetsFilter` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a friendly unit at a battlefield. Counter an enemy spell or ability that chooses it and … |
| 108 | `unl-108-219` Wily Newtfish | `unsupported_ability` | `static:condition:named:has_gained_xp_this_turn` | If you've gained XP this turn, I have +1 :rb_might: and [Ganking]. (I can move from battlefield to battlefield.) |
| 118 | `unl-118-219` Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` | Any amount of your damage is enough to kill enemy units. / When you play me, choose up to one enemy unit at each location. Deal 1 to them. |
| 118 | `unl-118a-219` Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` | Any amount of your damage is enough to kill enemy units. / When you play me, choose up to one enemy unit at each location. Deal 1 to them. |
| 122 | `unl-122-219` Crescent Guardian | `unsupported_ability` | `static:additional_cost` | If you've played a spell this turn, you may pay :rb_rune_chaos: as an additional cost to play me. If you do, I enter ready. |
| 124 | `unl-124-219` Isolate | `unsupported_effect` | `move:from:battlefield:chosen` | Move an enemy unit from a battlefield to its base. Then, if there's an enemy unit alone at that battlefield, draw 1. |
| 134 | `unl-134-219` Existential Dread | `unsupported_node` | `conditional:replaces_previous:then:differs` | [Action] (Play on your turn or in showdowns.) / [Repeat] :rb_energy_2: (You may pay the additional cost to repeat this spell's effect.) / [Stun] an attacking enemy uni… |
| 135 | `unl-135-219` Insightful Investigator | `targeting_effect` | `choose:zone:owner:target_binding` | When you play me, choose an opponent. They reveal their hand. You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1. |
| 138 | `unl-138-219` The List | `unsupported_node` | `name_tag` | As you play this, name a tag. (For example, Miss Fortune, Demacia, and Poro are tags.) / :rb_exhaust:: Give a unit with the named tag -2 :rb_might: this turn. |
| 139 | `unl-139-219` Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / Choose a battlefield. An opponent reveals their hand. You may choose a unit from it.… |
| 140 | `unl-140-219` Conscription | `targeting_effect` | `conditional:then:choose` | You may spend 5 XP as an additional cost to play this. / Choose an enemy unit at a battlefield with 3 :rb_might: or less. If you paid the additional cost, choose any e… |
| 141 | `unl-141-219` Evelynn, Entrancing | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Backline] (I must be assigned combat damage last.) / When you play me from face dow… |
| 142 | `unl-142-219` Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost` | [Reaction] (Play any time, even before spells and abilities resolve.) / As an additional cost to play this, kill a friendly unit. / Play a unit from your trash that co… |
| 144 | `unl-144-219` Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` | I can't be readied. / :rb_rune_chaos:: Move me to an occupied enemy battlefield if my Might is greater than the total Might of enemy units there. |
| 145 | `unl-145-219` Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Backline] (I must be assigned combat damage last.) / Once each turn, when an enemy … |
| 145 | `unl-145a-219` Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` | [Hidden] / [Backline] / Once each turn, when an enemy unit dies while I'm at a battlefield, play a Gold gear token exhausted. |
| 146 | `unl-146-219` Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` | While I'm in a showdown, your spells have [Repeat] :rb_energy_2::rb_rune_chaos:. (You may pay the additional cost to repeat the spell's effect.) |
| 147 | `unl-147-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. (It has "Units can move here from anywhere.") / I… |
| 147 | `unl-147a-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. / I can't be chosen by enemy spells and abilities… |
| 148 | `unl-148-219` Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` | When you play this, banish all units from your trash. / :rb_exhaust:: Play a unit banished with this. (You must pay its costs.) |
| 150 | `unl-150-219` Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` | [Deflect] (Opponents must pay :rb_rune_rainbow: to choose me with a spell or ability.) / When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can'… |
| 150 | `unl-150a-219` Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` | [Deflect] / When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't move it this turn. |
| 151 | `unl-151-219` Bandle Soldier | `unsupported_ability` | `static:level:replacement` | [Level 3][>] I enter ready. (While you have 3+ XP, get the effect.) |
| 154 | `unl-154-219` Crimson Pigeons | `unsupported_ability` | `static:target:self` | I have +2 :rb_might: while I'm attacking with another unit. |
| 156 | `unl-156-219` Loyal Poro | `unsupported_node` | `conditional:look_back` | [Deathknell][>] If I didn't die alone, draw 1. (When I die, get the effect. I wasn't alone if there were other friendly units here.) |
| 163 | `unl-163-219` Mageseeker Investigator | `unsupported_ability` | `static:applied_cost` | Opponents must pay :rb_rune_rainbow: for each unit beyond the first to move multiple units to my battlefield at the same time. |
| 164 | `unl-164-219` Safety Inspector | `unsupported_node` | `for_each:reference:each_player` | You may spend 3 XP as an additional cost to play me. / When you play me, each player must kill one of their units. If you paid my additional cost, you don't kill a uni… |
| 165 | `unl-165-219` Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` | Choose a friendly unit without [Temporary]. Give it [Temporary]. Draw 2. (Kill it at the start of its controller's Beginning Phase, before scoring.) |
| 166 | `unl-166-219` Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` | [Ambush] (You may play me as a [Reaction] to a battlefield where you have units.) / As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You m… |
| 167 | `unl-167-219` Starhound | `targeting_effect` | `return:filter:tags` | When you play me, return a Bird, Cat, Dog, or Poro from your trash to your hand. |
| 168 | `unl-168-219` Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` | This costs :rb_energy_2: less if you choose a Bird, Cat, Dog, or Poro. / Play a unit with cost no more than :rb_energy_2: and no more than :rb_rune_rainbow: from your … |
| 169 | `unl-169-219` Ashe, Focused | `targeting_effect` | `choose:filter:no_type` | When you play me, choose an opponent. They reveal their hand. Choose a card revealed this way and banish it. When they hold, return it to their hand (even if I'm no lo… |
| 170 | `unl-170-219` Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` | You may kill a friendly unit as an additional cost to play me. If you do, I cost :rb_energy_1: less for each Energy it costs and :rb_rune_order: less for each Power it… |
| 173 | `unl-173-219` Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` | [Reaction] (Play any time, even before spells and abilities resolve.) / As an additional cost to play this, kill a friendly [Mighty] unit. (A unit is Mighty while it h… |
| 174 | `unl-174-219` Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` | The first time a friendly unit dies during your Beginning Phase each turn, each opponent must kill one of their units. |
| 177 | `unl-177-219` Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` | As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. / When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird… |
| 177 | `unl-177a-219` Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` | As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. / When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird… |
| 181 | `unl-181-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, … |
| 182 | `unl-182-219` Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` | [Repeat] — :rb_energy_1: / :rb_rune_rainbow: / :rb_energy_1::rb_rune_rainbow: (You may pay each additional cost to repeat this spell's effect.) / Choose one you haven'… |
| 186 | `unl-186-219` Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | Kill a unit at a battlefield. Then, if it had 3 :rb_might: or less, you may play this from your trash for :rb_rune_rainbow:. |
| 191 | `unl-191-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. (While you have 6+ XP, get the effect.) / [Level 11][>] Your units enter ready. |
| 192 | `unl-192-219` Alpha Strike | `unsupported_field` | `deal_damage.distribution` | [Action] (Play on your turn or in showdowns.) / Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields. Then for each unit … |
| 195 | `unl-195-219` Green Father | `unsupported_effect` | `replace` | When you conquer or hold, you may exhaust me to replace that battlefield with a Brush battlefield token. (Bird, Cat, Dog, Poro, and Ivern units have +1 :rb_might: in B… |
| 196 | `unl-196-219` Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` | I enter ready. / Reduce my cost by :rb_energy_1: for each of the following tags among your units — Bird, Cat, Dog, and Poro. / When I attack while your units have all … |
| 198 | `unl-198-219` Moonfall | `targeting_effect` | `choose:unrecorded_restriction` | [Action] (Play on your turn or in showdowns.) / Choose a battlefield where you have units. You may move up to one enemy unit to that battlefield. Then give enemy units… |
| 199 | `unl-199-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 200 | `unl-200-219` Mirror Image | `unsupported_node` | `create_token:undescribed_might:Reflection` | Choose a unit. Play a ready Reflection unit token to your base. It becomes a copy of that unit. Give it [Temporary]. (Kill it at the start of its controller's Beginnin… |
| 205 | `unl-205-219` Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` | When a player plays a spell, they may give a unit they control here +1 :rb_might: this turn. |
| 206 | `unl-206-219` Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` | If a unit here would die during combat, its controller may pay :rb_rune_rainbow::rb_rune_rainbow::rb_rune_rainbow: to heal it, exhaust it, and recall it instead. |
| 208 | `unl-208-219` Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` | Units here with [Temporary] have [Shield]. (+1 :rb_might: while they're defenders.) |
| 210 | `unl-210-219` Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` | While a unit here is defending alone, it has -2 :rb_might:. (It's alone if there are no other friendly units here.) |
| 211 | `unl-211-219` Forgotten Library | `unsupported_node` | `conditional:then:predict` | While you control this battlefield, when you play a spell, if you spent :rb_energy_4: or more, [Predict]. (Look at the top card of your Main Deck. You may recycle it.) |
| 213 | `unl-213-219` Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` | Units here have ":rb_exhaust:: Gain 1 XP." |
| 214 | `unl-214-219` Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` | When a unit here is returned to a player's hand, that player may pay :rb_energy_1: to channel 1 rune exhausted. |
| 215 | `unl-215-219` Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` | The first time a player plays a non-token unit here each turn, they may move another unit they control here to its base. |
| 226 | `unl-226-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, … |
| 226 | `unl-226-star-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, … |
| 231 | `unl-231-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. / [Level 11][>] Your units enter ready. |
| 231 | `unl-231-star-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. / [Level 11][>] Your units enter ready. |
| 233 | `unl-233-219` Green Father | `unsupported_effect` | `replace` | When you conquer or hold, you may exhaust me to replace that battlefield with a Brush battlefield token. |
| 233 | `unl-233-star-219` Green Father | `unsupported_effect` | `replace` | When you conquer or hold, you may exhaust me to replace that battlefield with a Brush battlefield token. |
| 235 | `unl-235-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 235 | `unl-235-star-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 238 | `unl-238-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. / I can't be chosen by enemy spells and abilities… |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#chaque-siege-peut-jouer` (neuve) ;
- `…/moteur/06-sieges-cpu-et-offre.md` — `#la-capacite-accordee` (neuve) ;
- `…/moteur/11-conditions-de-plateau.md` — `#while-you-control-this-battlefield` (neuve) ;
- `…/moteur/12-montants-derives.md` — `#les-autres-battlefields` (neuve) ;
- `…/moteur/13-permissions.md` — `#ne-pas-marquer-ici` (neuve) ;
- `…/moteur/15-rune-pool-et-total-cost.md` — `#le-carton-dun-lieu`, `#un-seul-mot-clef`, `#le-premier-du-tour`,
  `#un-add-a-montant` (neuves) ;
- `…/moteur/16-grain-du-refus-et-declenchements.md` — `#une-activee-a-resolu` (neuve), le paragraphe « *il en reste un,
  `ability_activated`* » réécrit au présent ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-montant-dun-add`, `#ne-pas-marquer-ici-a-lecran` (remontées, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.75** de la table des versions ([ADR 0109](../adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md)) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md`
  régénérés ; `.agent/*.md` racine (`@`-importés) : **rien**.
