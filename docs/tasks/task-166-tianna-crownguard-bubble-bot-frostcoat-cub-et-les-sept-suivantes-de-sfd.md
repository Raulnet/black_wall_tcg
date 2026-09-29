# Task 166 — SFD, rangs 60 à 84 : de Tianna Crownguard à Jayce, Man of Progress

**Cadrée le 2026-09-29 (plan 27, troisième task)**, part au merge de la 165. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Trois formes sont attendues **déjà écrites** par les 164 et 165 : la condition
« if you paid the additional cost » (164, Blast Corps Cadet), la sélection « any number » (165,
Emperor's Divide), le filtre par tag sans type (160 / 164).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Tianna Crownguard | 060 | `unsupported_ability` | `static:permission:score_points` | — |
| Bubble Bot | 062 | `targeting_effect` | `ready:filter:no_type` | Rumble Champion |
| Frostcoat Cub | 067 | `targeting_effect` | `conditional:then:modifier:might:decrease:this_turn` | — |
| Gearhead | 068 | `unsupported_ability` | `static:operation:double_attribute` | — |
| Pickpocket | 074 | `targeting_effect` | `cost_gated:resolution:kill:unrecorded_restriction` | Ornn Fire Below |
| Prize of Progress | 075 | `unemitted_event` | `ability_activated` | — |
| Temporal Portal | 078 | `unsupported_keyword` | `delayed:applied:grant_keyword:repeat` | — |
| Bard, Mercurial (×3) | 079 | `unsupported_ability` | `additional_cost:optional:exhaust` | — |
| Card Sharp | 081 | `unsupported_node` | `each_player_optional` | — |
| Jayce, Man of Progress | 084 | `targeting_effect` | `cost_gated:resolution:then:play` | — |

Dix textes, douze impressions.

## 1. Tianna Crownguard — « *While I'm at a battlefield, opponents can't score points* » (364.3.a, 468, 468.1, 469, 471.1, 383.4.c.2.c)

Une **interdiction** passive conditionnelle. 468 : marquer (Score) est gagner un point par Conquer
ou Hold ; le texte dit « score points », donc ce sont ces deux voies, **pas** les points gagnés
autrement (468.1 : tout Score est un Gain, l'inverse est faux — un `gain_point` de sort passe). Le
contrôle du battlefield s'établit quand même (466.5) et les Conquer / Hold Effects **partent**
(383.4.c.2.c, 383.4.d.2.c : le point annulé n'empêche pas le déclencheur). `PassiveRestriction`
porte des interdictions de geste ; celle-ci se lit au site unique où un point de Score est gagné
(471.1). Forgotten Monument (171) est la même interdiction bornée à un lieu et à un numéro de tour.

## 2. Bubble Bot — « *When you play me, ready another friendly Mech* » (383.4.a, 355.9.b, 415.1.c)

Une cible filtrée par **tag seul** : « Mech » ne dit pas « unité » — un gear Mech serait éligible.
La 160 a nommé le refus (`filter:no_type`) ; `TargetTag` existe depuis Swift Scout. Le filtre sans
type vise tout permanent du Board portant le tag (355.9.a.1 ne s'applique qu'aux mots « unit »,
« gear », « rune »). « another » exclut la source. Danger Zone (169) a le même refus sur un
`modifier` collectif.

## 3. Frostcoat Cub — « *You may pay [G] as an additional cost to play me. When you play me, if you paid the additional cost, give a unit -2 [M] this turn* » (356.2.b.1, 356.4.f.1, 383.2.a.1, 477.3)

La forme de Blast Corps Cadet (164) avec un `modifier` négatif ciblé. Si la 164 a fait tomber
`conditional:then:{effet}` génériquement, cette carte entre sans code : **le constater d'abord**, et
n'écrire que ce qui reste.

## 4. Gearhead — « *Each Equipment attached to me gives double its base Might bonus* » (137.1, 137.3, 718.4, 477.3.d, 432.1)

Une passive qui modifie la **contribution** des Might Bonus attachés : chacun compte double. « base
Might bonus » : la valeur imprimée (137.1), pas une valeur déjà modifiée. 477.3.d : les Might Bonus
s'appliquent dans la couche arithmétique — `LayersResolver` les somme ; la passive est un facteur
par Top-Most sur ce terme seul, pas un doublement de la Might (432 ne s'applique pas : ce n'est pas
l'action Double). `[Accelerate]` écrit.

## 5. Pickpocket — « *When you play me, you may kill a gear with Energy cost no more than [1]. If you do, play a Gold gear token exhausted* » (205, 383.3.a, 428, 206, 185.3.a.1, 187.5, 184.1)

« You may kill … If you do » : **pas un coût** (205 — une instruction suivie d'un contrôle que
l'action a bien eu lieu ; si le kill est remplacé, la suite ne s'exécute pas). Le gear est une
**cible** (pas dans une clause de coût). Borne de coût sur l'imprimé (206) ; un jeton a un coût
traité comme 0 (185.3.a.1), donc un Gold adverse est éligible. Le refus `unrecorded_restriction`
dit que la borne de coût n'est pas enregistrée par la grammaire sur ce `kill` : `TargetCostBound`
existe. Gold : 187.5, créé exhausted (184.1) — `RiftboundTokenIdentity` à vérifier pour Gold.

## 6. Prize of Progress — « *When you use an activated ability of a gear, give me +1 [M] this turn* » (377.2, 377.2.a, 151.1, 818.1)

Un **émetteur** manquant (`ability_activated`). 377.2.a : quand « use » est une condition de
déclenchement, elle est remplie à la **résolution** de la capacité, pas à son activation — une
capacité contrée ne déclenche rien. Filtre : la source de la capacité est un gear (Equip est une
capacité activée, 818.1 : s'équiper déclenche). Le Gold (« Kill this, [E]: [Add] ») est un gear à
capacité activée : son usage pour payer déclenche aussi — à vérifier au test, parce que ces
capacités se résolvent à la finalisation (429.2).

## 7. Temporal Portal — « *[A], [E]: Give the next spell you play this turn [Repeat] equal to its cost* » (390.4, 391, 820.1.c, 820.1.d, 206, 801.3.a)

Une **Delayed Passive** (390.4, l'exemple de Ravenborn Tome en 391) : le prochain sort joué ce tour
reçoit un `[Repeat]` dont le coût est **son propre coût** imprimé (206). Le Repeat accordé est un
coût additionnel optionnel (820.1.d) proposé au jeu de ce sort. Ce refus date de la 102 (`repeat`).
**⚖️ n°1** — l'effet retardé s'attache au **prochain sort** : **A**, une entrée de
`DelayedInstruction` consommée par le premier sort finalisé, qui ajoute une option de coût au calcul
du Total Cost (pas de schéma si `delayed` porte déjà une fenêtre « next spell ») ; B, refus nommé.
**A**.

## 8. Bard, Mercurial — « *You may exhaust your legend as an additional cost to play me. When you play me, if you paid the additional cost, move any number of your units to an open battlefield* » (356.2.b.1, 356.7, 414.4, 355.13, 449.1, 170.11.c)

Un coût additionnel optionnel **non standard** : épuiser son Legend (414.4 : impossible s'il l'est
déjà, donc l'option n'est pas offerte). Puis la condition de la 164 et la sélection « any number »
de la 165, vers **un** battlefield « open » : 170.11.c, inoccupé **et** non contrôlé. La
destination est une restriction de lieu (449.1), pas une cible à part si un seul est éligible
(355.10.b) ; aucun battlefield open, aucun Move.

## 9. Card Sharp — « *When you play me, you and each opponent may play a Gold gear token exhausted. For each opponent who did, you play a Gold gear token exhausted* » (355.10.e, 182, 183, 187.5, 411)

Un choix **par siège** (la forme de Cull the Weak, 154, et de King's Edict, 161) dont chaque choix
est un oui / non, suivi d'un compte des adversaires qui ont dit oui. 182 : chaque jeton est
contrôlé par le joueur qui le joue. En 1v1 : deux questions, puis zéro ou un Gold de plus. Le refus
`each_player_optional` est le nœud ; `EachSeatDesignation` porte des désignations d'objets — ici la
désignation est une décision.

## 10. Jayce, Man of Progress — « *When you play me, you may kill a friendly gear. If you do, you may play a gear with Energy cost no more than [7] from hand this turn, ignoring its Energy cost* » (205, 383.3.a, 356.1.b.2, 390.4, 419.1)

Le « If you do » de Pickpocket (205), puis une **permission pour le tour** : jouer **un** gear de
la main, coût d'Énergie imprimé ≤ 7, en ignorant l'Énergie seule (356.1.b.2 : la Power reste due).
Ce n'est pas un Limited Play immédiat : c'est une permission consommée par le premier gear joué
ainsi, avant la fin du tour (390.4). `BaseCostWaiver` et `GrantedPermission` existent ; la forme
est celle de Guerilla Warfare (161) restreinte à un usage.

## Ce qui existe (fichiers)

- `Game/Layers/PassiveRestriction.php`, `PermissionRestrictions.php`, `VictoryScore.php`, le site du Score (`Boardgame`) ;
- `Game/Play/TargetTag.php`, `TargetCostBound.php`, `TargetRequirement.php` ;
- `ConditionalInstruction.php`, `AdditionalCostShape.php`, `CardAdditionalCost.php`, `ActivationExhaust.php` ;
- `LayersResolver.php` (la somme des Might Bonus), `PassiveGrant.php` ;
- `CostGatedInstruction.php`, `RiftboundTokenIdentity.php`, `CreatedToken.php` ;
- `RiftboundTriggerDetector.php`, `TriggerListener.php`, `RiftboundActivateAction.php` (site de résolution d'une activée) ;
- `DelayedAbilityShape.php`, `DelayedInstruction.php`, `AdditionalCost.php` ;
- `EachSeatDesignation.php`, `RiftboundEachSeatChoice.php` ;
- `BaseCostWaiver.php`, `GrantedPermission.php`, `PlayPermissions.php`.

## Tranches

- **T1** — Frostcoat Cub (n°3, constat), Bubble Bot (n°2), Pickpocket (n°5), Gearhead (n°4).
- **T2** — Tianna (n°1), Prize of Progress (n°6), Card Sharp (n°9).
- **T3** — Bard (n°8), Jayce (n°10), Temporal Portal (n°7, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen identique attendu ; `Rumble
  Champion Deck` / `Garen Proving Grounds` (Bubble Bot) et `Ornn Fire Below The Mountain` contre
  une paire au choix (Pickpocket), 30 parties, 0 gel ; le compte de points **refusés** par Tianna
  en test de moteur (aucune liste ne la porte) ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (12 impressions). Aucun schéma attendu, sauf la permission à usage unique de Jayce
si `GrantedPermission` ne sait pas se consommer.
