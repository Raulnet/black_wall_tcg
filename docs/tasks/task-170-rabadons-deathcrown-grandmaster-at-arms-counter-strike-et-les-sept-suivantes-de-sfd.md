# Task 170 — SFD, rangs 191 à 206 : de Rabadon's Deathcrown à Riposte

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
