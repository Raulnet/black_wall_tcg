# Task 170 — SFD, rangs 191 à 206 : de Rabadon's Deathcrown à Riposte

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 30 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-29 (plan 27, septième task)**, part au merge de la 169. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Attendus **déjà écrits** : `[Unique]` (169), le handler `attach` (164), la
restriction d'usage sur le registre du tour (165), le `counter` étendu (165, Not So Fast), le
choix par siège oui / non et le Gold (166).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Rabadon's Deathcrown | 191 | `unsupported_keyword` | `unique` | — |
| Shurelya's Requiem | 192 | `unsupported_keyword` | `unique` | Ornn Poro Attack Force |
| Grandmaster at Arms | 193 | `unsupported_field` | `attach.target:determiner:a` | — |
| Counter Strike | 194 | `unsupported_node` | `would_instead` | — |
| Blade Dancer (×2) | 195 | `targeting_effect` | `optional:exhaust:determiner:self` | — |
| Emperor of the Sands | 197 | `unsupported_ability` | `activated:use_restriction:event_occurred` | Azir Emperor Of The Sands |
| Arise! | 198 | `unsupported_node` | `repeat:times:for_each` | Azir Emperor Of The Sands |
| Prodigal Explorer (×2) | 199 | `unsupported_ability` | `activated:use_restriction:event_occurred` | — |
| Chem-Baroness (×2) | 201 | `unsupported_trigger` | `role:self_or_teammate` | — |
| Riposte | 206 | `targeting_effect` | `counter:reference` | Fiora Champion |

Dix textes, treize impressions. **Cinq Legends** : aucune n'est jouée depuis la main, leurs
capacités s'offrent depuis la Legend Zone (174.6 à 174.8).

## 1. Rabadon's Deathcrown — « *[Unique]. [Equip] [A]* » ; Effect Text « *Your spells and abilities deal 3 Bonus Damage* » (825.4, 718.3, 712, 417.4, 417.5)

`[Unique]` est sans effet en jeu (825.4, la 169). Reste l'Effect Text, appendu au porteur (718.3) :
une passive de **Bonus Damage** sur les sorts et capacités du contrôleur. `BonusDamageShape`
existe ; « Your » est le contrôleur du **porteur**, puisque le texte est lu comme celui du Top-Most
— relire 712 au lancement pour la somme de plusieurs Bonus Damage.

## 2. Shurelya's Requiem — « *[Unique]. [Equip] [A]. When you play this, ready your units* » ; Effect Text « *Your units here have [Ganking]* » (825.4, 383.4.a.1, 415, 355.10.d, 718.2, 810)

Un Play Effect de gear (383.4.a.1) collectif, sans cible (355.10.d). 718.2 : une fois attaché, le
Rules Text imprimé est inactif — le Play Effect a déjà eu lieu. L'Effect Text est un
`FriendlyGrant` « here », relatif au lieu du porteur.

## 3. Grandmaster at Arms — « *[1], [E]: Attach a detached Equipment you control to a unit you control. — [E]: Attach an attached Equipment you control to a unit you control* » (434, 434.1.f, 434.1.g, 434.3, 718.1, 174.8)

Deux activées de Legend, la même attache avec un filtre d'**état** sur l'Equipment : détaché pour
l'une, attaché pour l'autre (718.1). Deux cibles (l'Equipment, l'unité). 434.1.f : attacher un
Equipment attaché le détache de son Top-Most courant ; 434.1.g : l'attacher à son Top-Most actuel
ne fait rien. Le refus `attach.target:determiner:a` dit que l'objet **attaché** n'est pas lu comme
une cible choisie : les `attach` écrits jusque-là attachent la source ou un objet lié.

## 4. Counter Strike — « *Choose a unit. The next time that unit would be dealt damage this turn, prevent it. Draw 1* » (437, 437.1.b.1.b, 437.2, 437.4, 437.7, 390.3, 465.2.c.5)

Un **Prevent** (437) de valeur « All » (437.1.b.1.b) sur le prochain dégât, pour le tour : une
Delayed Replacement (437.7, 390.3) attachée à l'unité ciblée. 437.4 : un dégât entièrement prévenu
n'est pas considéré comme infligé (417.1.e.1 : les « when I take damage » ne partent pas). 465.2.c.5
et 437.5.b : à l'assignation de Combat, aucune quantité n'est létale pour cette unité — le
`PaymentSolver` du Combat doit le savoir. **⚖️ n°1** — **A**, écrire `prevent` comme une entrée
retardée consommée au premier dégât, sur le modèle des entrées de `DelayedInstruction` de la 160
(Armory), schéma si l'entrée porte un champ neuf ; B, refus nommé et chantier Prevent à part,
puisque UNL et VEN en ont d'autres. **A**, écrit pour X (une valeur entière **ou** All).

## 5. Blade Dancer — « *When you choose a friendly unit, you may exhaust me and pay [A] to ready it. — When you conquer, you may pay [1] to ready me* » (383.4.b, 383.4.b.2, 383.4.b.3, 383.3.b, 414.4, 174.7)

Un **Targeting Effect** (383.4.b) : il part quand un sort ou une capacité du contrôleur **cible**
une unité amie, après la finalisation de cet item (383.4.b.2). Coût de base de la déclenchée :
épuiser le Legend **et** payer [A] (383.3.b ; 414.4 : impossible s'il est déjà épuisé). « it » est
l'unité ciblée par l'item déclencheur — la liaison de l'événement (`chosen`, écrit par la 159 pour
The Dreaming Tree). Seconde capacité : un Conquer Effect qui prépare la source, un Legend (la zone
de la 165, Royal Entourage).

## 6. Emperor of the Sands — « *Your Sand Soldiers have [Weaponmaster]. — [1], [E]: Play a 2 [M] Sand Soldier unit token to your base. Use only if you've played an Equipment this turn* » (377.2.b, 419.4.b, 821.1.b, 821.2, 187.3)

Deux impressions, **deux textes** : celle du rang 197 dit « Your Sand Soldiers have », celle du
rang 247 (171) dit « Sand Soldiers you play have ». Weaponmaster n'a de fonction qu'au jeu
(821.2) : l'octroi se lit quand le jeton est **joué**, comme l'Accelerate de Rek'Sai (164). La
restriction d'usage est une condition sur le registre du tour (419.4.b : l'Equipment a été
**finalisé**). Le refus `event_occurred` est scindé depuis la 41 sans producteur pour une activée.

## 7. Arise! — « *Play a 2 [M] Sand Soldier unit token for each Equipment you control. Then ready two of them* » (187.3, 439.2.c, 415, 355.10.d)

Une répétition comptée (`repeat:times:for_each`) : autant de jetons que d'Equipment contrôlés,
attachés ou non (718.5). Puis « ready two of them » : deux des jetons **que cette résolution vient
de créer**, au choix du lanceur à la résolution — pas des cibles (ils n'existaient pas à la mise
sur la Chain). Moins de deux créés : autant que possible. La liaison est celle de Guards! (168).

## 8. Prodigal Explorer — « *[E]: [Reaction] — Draw 1. Use only if you've chosen enemy units and/or gear twice this turn with spells or unit abilities* » (377.2.b, 383.4.b.3, 355.6)

Une restriction d'usage comptée : **deux ciblages** d'unités ou de gear ennemis ce tour, par des
sorts ou des capacités d'**unités** (pas de gear ni de Legend). « chosen » = ciblé (355.6). Le
registre du tour note les choix depuis la 159 (`chosen`, charge utile comprise) ; il faut compter
des **ciblages**, pas des items — un sort à deux cibles ennemies compte deux fois. À confirmer dans
le texte de la 355.6 au lancement.

## 9. Chem-Baroness — « *When you or an ally hold, you may exhaust me to play a Gold gear token exhausted. — While your score is within 3 points of the Victory Score, your Gold [Add] an additional [1]* » (383.4.d, 383.3.b, 187.5, 194, 429)

Le déclencheur porte un rôle « you or an ally » : en 1v1 il n'y a pas d'allié, le rôle se réduit à
« you » (le moteur est 1v1, `CLAUDE.md`) — l'accepter comme tel, en le **nommant**, plutôt que de le
refuser. Coût de base : épuiser le Legend. La passive est conditionnée par l'écart au Victory Score
(`NearVictoryShape` existe, la 159 a écrit `VictoryScore`) et **augmente** ce que produit le Gold :
un Add de plus sur l'activée du jeton.

## 10. Riposte — « *Choose a friendly unit and a spell. Counter that spell and give that unit +[M] equal to that spell's Energy cost this turn* » (425, 355.9.a.2, 355.9.c, 206, 477.3.b)

Deux cibles, une unité amie et un sort sur la Chain (355.9.c : pas lui-même). Le montant est le
coût d'Énergie **imprimé** du sort contré (206), lu avant qu'il quitte la Chain. Le refus
`counter:reference` dit que le sort contré n'est pas une liaison relisible par l'instruction
suivante. `[Reaction]` écrit.

## Ce qui existe (fichiers)

- `Game/Layers/PrintedOnlyKeyword.php` (169), `BonusDamageShape.php`, `FriendlyGrant.php` ;
- le handler `attach` (164), `TargetState.php`, `TargetZone.php` (Legend Zone, 165) ;
- `Game/Action/*` (dégâts), `DelayedInstruction.php`, `Game/Replacement/*`, `Game/Damage/*`, `Game/Combat/*` ;
- `TriggerListener.php` (`hearsAChoiceHere`), `EventFact::ChosenAt`, `RiftboundOptionalBaseCost.php` ;
- `ActivationRestriction.php`, `EventOccurredConditionShape.php`, `TurnLedger` ;
- `ForEachInstruction.php`, `CreatedToken.php`, `RiftboundTokenIdentity.php` ;
- `NearVictoryShape.php`, `VictoryScore.php`, `RiftboundActivatedAdds.php` ;
- le handler `counter` (72, 165), `DerivedAmountShape.php`.

## Tranches

- **T1** — les Equipment : Rabadon (n°1), Shurelya (n°2), Grandmaster at Arms (n°3).
- **T2** — les Legends et leurs jetons : Emperor of the Sands (n°6), Arise! (n°7), Chem-Baroness
  (n°9), Prodigal Explorer (n°8), Blade Dancer (n°5).
- **T3** — Riposte (n°10), Counter Strike (n°4, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; `Azir Emperor Of The Sands` / `Garen`
  (référence posée par la 169) ; `Fiora Champion Deck` / `Garen` (Riposte) ; Lux/Garen identique
  attendu ; 30 parties, 0 gel ; le compte de dégâts **prévenus** en test de moteur ; `make db-e2e`,
  `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (13 impressions). Un schéma possible (le Prevent, ⚖️ n°1).

## Livrée

Worktree `agent-task-170`, **opus-moteur**, 2026-10-01. **Les dix textes du dossier entrent, et le reliquat de la 167
avec eux** (`The Zero Drive`, `Sivir, Ambitious` ×2) ; `Rabadon's Deathcrown` et `Shurelya's Requiem` sont réellement
équipables. SFD refusées 25 → **10**, couverture 182 / 763 / 235 → **185 / 784 / 211** ([`#couverture-170`](#couverture-170)).
Schéma d'état **1.74** ([ADR 0108](../adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md)) ; CardAst inchangé
(2.167), trois artefacts changent ; `EffectDictionary` : `amount` facultatif sur `create_object`.

- **T1 — les Equipment.** `Rabadon's Deathcrown`, `Shurelya's Requiem` : un Effect Text est honoré quand chaque capacité
  écoute OU est une passive appliquée sous attachement (`EffectTextPassive` `#lue-depuis-lattache`, 136.2.b, 718.3, 434.4)
  — le Bonus Damage (713, 714 : `BonusDamage` lit la section d'un objet attaché) et une passive amie sans « *I* » ni
  condition (`RiftboundPrintedCharacteristics::friendlyGrants()`, `[Ganking]` 810 aux unités « *here* ») ; la grammaire
  consomme « *(while this is attached)* », qui redit la 136.2.b. `Grandmaster at Arms` : les deux bouts d'une attache
  décrits (434.3), le Top-Most désigné à un rang propre, l'Equipment par son état d'Attachement (`TargetState::Attached`
  / `Detached`, 718.1 ; 434.1.f par `Attach`).
- **T2 — les Legends et leurs jetons.** `Emperor of the Sands`, `Prodigal Explorer` : une condition d'usage sur le
  registre du tour (`ActivationRestriction::TurnHistory`, 377.2.b ; une carte jouée se lit à sa finalisation, 419.4.b ;
  deux ciblages ennemis par des sorts ou des capacités d'UNITÉS, 355.6, le fait `cause_unit`). `Arise!` : un token par
  Equipment, compté à l'exécution (`#des-tokens-comptes`), puis « *ready two of them* » parmi les créés
  (`#n-des-tokens-crees`, 359.3.e.14). `Chem-Baroness` : « *you or an ally* » se lit « *you* » en Duel (483.2.a,
  `#toi-ou-un-allie`), « *your Gold [Add] an additional [1]* » près du Victory Score (`ResourceBonus`,
  `#ladd-et-son-bonus`, 194.3.a — « *your score* » `OpponentIsNearVictory` `#ton-score`). `Blade Dancer` : « *you may
  exhaust me and pay [A]* » est UN coût de base optionnel composé (383.3.b, 356.7, `#le-may-porte-les-deux-couts`).
- **T3 — Riposte, Counter Strike et le reliquat.** `Riposte` : « *counter that spell* » / « *give that unit* »
  redisent leur antécédent par son type (`#redit-lobjet-lie`, `#le-type-qui-departage`) ; le montant est le coût
  d'Énergie imprimé du sort lié (206), lu après le contre. `Counter Strike` (⚖️ n°1 en A) : un Replacement retardé
  consommé au premier dégât (`DelayedInstruction` `#prevenir-le-prochain-degat`, `DamagePrevention` `#le-prochain-degat`
  — 437.7, 437.1.b.2, 437.4, 437.5.b), Prevent Value entière ou All. `The Zero Drive` (⚖️ n°1 de la 167 en A) : la
  provenance d'un bannissement (`CardInstance` `#banni-par`, 427.3, 427.3.a, 395, 397), « *Banish this* » en coût
  (`ActivationCost::Banish`), « *Banish me* » visant le porteur mort (`#me-est-le-porteur`, 136.2.d, 808.1.c), le jeu de
  chaque unité bannie avec lui en ignorant ses coûts (`PlayCard` `#chaque-carte-bannie`, 419.3, 356.1.b.1). `Sivir,
  Ambitious` (⚖️ n°3 de la 167 en A) : « *that much* » est l'excédent noté au Conquer (465.2.c.4, `DerivedAmount`
  `#le-nombre-du-fait`) — la grammaire le réécrit (`AstAssembler::thatMuchIsTheComparedAmount()`) —, la condition
  d'excédent relevée dans la Condition (383.2.a.1, `#lexcedent-assigne`).
- **T4 — la mesure** ([`#cpu-170`](#cpu-170)) : 0 gel sur 210 parties.
- **T5 — la documentation.** Schéma 1.74 et ADR 0108 ; `.agent/` du plugin par ancre ; aucun JS.

<a id="ecarts-170"></a>
### Écarts au cadrage, nommés

1. **Un seul commit de code pour T1 → T3** : le compilateur, l'exécuteur et `PlayCard` portent les trois tranches.
2. **Numéros** : relus au `grep -nE "^NNN\."`. Le cadrage cite **103** pour le Duel de `Chem-Baroness` (c'est le
   contenu d'un deck) : la règle est la **483.2.a** (« *if a player is alone or on a team* »). Le dépôt cite **383.1.b**
   pour « *events that have occurred earlier in the turn* » (`EventOccurredThisTurn`, `EventOccurredConditionShape`) :
   la 383.1.b de ce règlement parle de « *the [Nth] time* », et aucune règle ne porte la phrase citée — ce que la task
   écrit cite la **377.2.b** et la **419.4.b** ; l'existant est **nommé et non réécrit**. De même, la phrase que le dépôt
   cite sous **363** (« *Passive Abilities are Abilities that apply as long as their source is on the board* ») n'existe
   pas : la 363 est un titre, la règle est la **365.1** (citée par `ResourceBonus`).
3. **⚖️ n°1 (Counter Strike) ne monte aucun schéma** : l'entrée retardée `first` / `this_turn` existe depuis la 1.38 et sa
   charge utile se recompile depuis la carte. Le schéma 1.74 vient de la provenance d'un bannissement, du fait
   `cause_unit` et des clefs d'item `created:{rang}:{n}` / `banished_*`.
4. **Entrées en avance ou par ricochet** : `Emperor of the Sands` sfd-247 (171) — « *Sand Soldiers you play have
   [Weaponmaster]* » et « *Your Sand Soldiers have* » sont équivalents, la 821.2 ne donnant au mot-clef aucune fonction
   hors du jeu ; `Gloomist` ×3 (« *you or an ally hold* ») ; `Piltover Enforcer` ×3 et `Trapping Grounds` (la condition
   d'excédent relevée — 383.2.a.1, la déclenchée ne part plus quand elle est fausse) ; `Ravenbloom Prefect` (« *you may
   banish me* », `ActivationCost::Banish`) ; `Tools of Empire` (« *that unit* », `#le-type-qui-departage`).
5. **Effect Text — lu depuis l'attaché** (`EffectTextPassive` `#deux-controleurs`) : un attaché qui change de contrôleur
   sans son porteur (718.5.e, 718.5.f) lirait « *your* » sur le mauvais siège ; aucune carte ne les sépare après un
   `[Equip]`. « *Me* » d'Effect Text n'est le porteur que pour sa propre mort ; « *When I conquer, buff me* »
   (`sfd-108-221`) vise encore l'attaché — un défaut antérieur, nommé, qui demanderait que l'item porte le porteur.
6. **`Grandmaster at Arms` attache un Equipment dont l'Effect Text n'est pas honoré** : le garde `#effect-text-honore`
   vise l'`[Equip]`, pas une attache par effet (`Relentless Pursuit`, `Azir` l'ont déjà). Nommé.
7. **`Arise!`** : une seule case pour les N tokens (la 439.2.b.1 en pose une par objet ; les N sont identiques, la
   stance de `Bard` à la 169) ; « *ready two of them* » prépare les deux premiers créés (identiques), sans question.
8. **`The Zero Drive`** : les unités bannies avec lui se jouent dans l'ordre des Bannissements, la règle n'en écrivant
   aucun. **Le CPU rejoue un `[Equip]` sans effet** (434.1.g, l'Equipment déjà sur son porteur) : 274 activations
   d'`[Equip]` du Zero Drive en 24 parties, 58 de `Shurelya's Requiem` en 6 — une décision de `deck_plan`, consignée et
   non corrigée (ADR 0065 : la politique vient du plan, pas d'une task de mécanique).
9. **`Counter Strike`** : l'entrée retardée s'applique avant les Prevent Values suivies (la 370.2 laisserait choisir) ;
   elle n'est pas comptée dans `units[].prevent` (`plateau.md` `#le-prochain-degat-a-lecran`).
10. **`Chem-Baroness`** : le Bonus d'`[Add]` est une analogie nommée (`ResourceBonus` `#une-analogie-nommee`, la 712-715
    étant réservée au Deal) ; « *Gold* » est un NOM de token (187.5), reconnu par la carte du corpus qui le décrit.
11. **`Prodigal Explorer`** : un choix re-posé par la 754 (`ChainProcess::announceNewTargets()`) ne porte pas `cause_unit`.
12. **`Blade Dancer`** : seul l'épuisement de SOI est replié dans le coût ; `Deceiver` (« *you may discard 1 and exhaust
    me* ») garde sa forme.
13. **Vocabulaire** : `EffectDictionary.create_object` gagne un `amount` facultatif (« *one or more game objects* ») —
    l'`ExecutableEffectTest` tient l'accord entre le dictionnaire et `takesAmount()`.
14. **Écran** : aucune question neuve — la case des tokens et des unités rejouées est l'arrêt `location`, le coût de
    `Blade Dancer` un oui/non. Zéro ligne de JS ; une remontée dans `plateau.md`.
15. **Les listes** : `Riposte` est au main deck de `Fiora Champion Deck` et n'y est jamais jouée par `deck_plan` (mesure
    identique) ; `Arise!` ×3 et `Emperor of the Sands` (Legend) dans `Azir Emperor` ; `Shurelya's Requiem` dans `Ornn
    Poro Attack Force` ; `The Zero Drive` ×3 dans `Rumble Mecha Zero Battering Ram` (paire ajoutée à la mesure).

## Mesures

<a id="releve-170"></a>
### Le relevé d'entrée — `main` `c6f622c8`, avant toute ligne de code

Couverture 182 / 763 / 235 ; refusées OGN 0 / OGS 0 / SFD 25 / UNL 115 / VEN 95 ; les dix textes du dossier sous les
refus que le cadrage nomme, `Rabadon` et `Shurelya` exécutables avec leur `[Equip]` refusé. 4 022 tests PHP, schéma 1.73.

<a id="couverture-170"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `c6f622c8`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 182 / 763 / 235 | **185 / 784 / 211** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 42 · 220 · 25 | **45 · 232 · 10** |
| UNL | 26 · 147 · 115 | **26 · 154 · 108** |
| VEN | 21 · 112 · 95 | **21 · 114 · 93** |

Comparaison carte à carte des deux `var/set-coverage.json` — **24 cartes entrent** :

| Set | Cartes |
|---|---|
| SFD (avec effet) | `Arise!`, `Counter Strike`, `Riposte` |
| SFD (sans effet) | `Grandmaster at Arms`, `Blade Dancer` ×2, `Emperor of the Sands` ×2, `Prodigal Explorer` ×2, `Chem-Baroness` ×2, `The Zero Drive`, `Sivir, Ambitious` ×2 |
| UNL | `Gloomist` ×3, `Piltover Enforcer` ×3, `Trapping Grounds` |
| VEN | `Ravenbloom Prefect`, `Tools of Empire` |

`Rabadon's Deathcrown` et `Shurelya's Requiem` restent « exécutables sans effet » (leur effet vit sous attachement) ;
leur Effect Text est désormais honoré. **CardAst** : 3 artefacts sur 1 180 changent (`sfd-191-221`, `sfd-120-221`,
`sfd-120a-221`) ; `make ast-report` : un `UNRESOLVED_NODE` d'Effect Text de moins (7 → 6, `Rabadon's Deathcrown`), aucun
contexte perdu. Les 10 SFD qui restent sont hors de ce dossier.

<a id="cpu-170"></a>
### Les sept paires CPU — `riftbound:game:measure --no-debug`, `deck_plan`, 30 parties, graines 1..30

Le « avant » est **rejoué** sur le code de `main` `c6f622c8` dans ce worktree, depuis une copie figée (`var/base170`,
ses artefacts compris). Les jeux se comptent dans `session_decisions` (`play:` / `activate:` acceptés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task après (fois / parties) |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique | aucune |
| `Azir Emperor Of The Sands Germany Rocklho` / `Garen` | 0-30 / 13 150 / 0 | **0-30 / 14 030 / 0** | `Emperor of the Sands` activée 116 / 30, `Arise!` 33 / 25 |
| `Fiora Champion Deck` / `Garen` | 8-22 / 17 607 / 0 | **8-22 / 17 607 / 0** — identique | `Riposte` 0 |
| `Ornn Poro Attack Force` / `Garen` | 13-17 / 18 542 / 0 | **12-18 / 18 453 / 0** | `Shurelya's Requiem` joué 6 / 6, équipé 58 |
| `Lux Infinite Combo` / `Garen` | 0-30 / 22 127 / 0 | **0-30 / 22 127 / 0** — identique | aucune |
| `Leblanc Tempo Primer` / `Garen` | 6-24 / 18 184 / 0 | **6-24 / 18 184 / 0** — identique | aucune |
| `Rumble Mecha Zero Battering Ram` / `Garen` | 19-11 / 16 688 / 0 | **27-3 / 19 764 / 0** | `The Zero Drive` joué 45 / 26, équipé 274, activée 3 |

**Chaque déplacement a sa carte**, graine par graine :

- **Lux/Garen**, **Fiora/Garen**, **Lux Infinite Combo/Garen**, **Leblanc/Garen** : identiques à l'unité près ; `Riposte`
  n'est jamais jouée par `deck_plan`.
- **Azir Emperor/Garen** : même score, aucune graine ne change de vainqueur ; l'activée d'`Emperor of the Sands` (116 fois)
  et `Arise!` (33) — 880 pas de plus.
- **Ornn Poro Attack Force/Garen** : 13-17 → 12-18 ; la seule graine déplacée (6, passée à Garen) joue `Shurelya's
  Requiem` et l'équipe (15 gestes).
- **Rumble Mecha Zero Battering Ram/Garen** : 19-11 → 27-3 ; les graines 1, 2, 13, 21, 22, 23, 25 et 29 passent à Rumble,
  toutes avec `The Zero Drive` joué et équipé (10 à 21 gestes) — le porteur est banni à sa mort et rejoué.

**0 gel sur les 210 parties « après »** (et 0 sur les 210 « avant »). **La référence Lux/Garen du plan reste 12-18 /
21 614.**

<a id="gardes-170"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 034 tests, OK** (3 notices PHPUnit préexistantes) — 4 022 à l'entrée, +12 (`SpiritforgedRanksOneNinetyOneToTwoHundredSixTest`) ; un test de `RiftboundUseRestrictionTest` remplacé (la forme refusée n'a plus d'occupant) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make test-suites-check` | vert (4 034 = somme des suites) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; 1 947 références, 0 cassée ; pire répertoire 106 709 / 150 000 ; index des ADR régénéré (ADR 0108) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e` | **98 passed** (13,2 min) ; `js-e2e-full` non rejoué — aucun plateau pré-monté, aucun JS ne bouge |

Rejouer la mesure : `riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` sur la base de
dev (`make db`, puis `cache:clear --no-debug`), `docker compose exec -T php php var/set-coverage.php` (la couverture par Set).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#le-prochain-degat` (neuve) ;
- `…/moteur/09-banish-burn-zones-controle.md` — `#banni-avec` (neuve) ;
- `…/moteur/10-ciblage.md` — `#attacher-deux-decrits`, `#le-type-qui-departage` (neuves) ;
- `…/moteur/11-conditions-de-plateau.md` — `#un-fait-du-tour` (neuve) ;
- `…/moteur/12-montants-derives.md` — `#des-tokens-comptes`, `#le-nombre-du-fait`, `#un-add-augmente` (neuves) ;
- `…/moteur/14-couts-additionnels.md` — `#le-may-porte-les-deux-couts` (neuve) ;
- `…/moteur/16-grain-du-refus-et-declenchements.md` — `#effect-text-applique`, `#toi-ou-un-allie` (neuves),
  `#unique-sans-effet` réécrite au présent (l'`[Equip]` de `Rabadon` et `Shurelya` est offert) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-prochain-degat-a-lecran` (remontée, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.74** de la table des versions ([ADR 0108](../adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md)) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ;
  `.agent/*.md` racine (`@`-importés) : **rien**.
