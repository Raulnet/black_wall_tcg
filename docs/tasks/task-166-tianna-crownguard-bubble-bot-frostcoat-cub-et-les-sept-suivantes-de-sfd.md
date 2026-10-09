# Task 166 — SFD, rangs 60 à 84 : de Tianna Crownguard à Jayce, Man of Progress

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 21 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-task-166`, commits `Task-166 T1` → `T5`, **opus-moteur**, 2026-09-29. **Six textes sur dix entrent
(sept impressions sur douze) — dont deux déjà entrés au lancement —, `Rumble, Hotheaded` ×2 du reliquat entre avec eux,
et une impression de plus en avance** : SFD refusées 65 → **58**, UNL 118 → **117**, VEN 98 → **97**, couverture
173 / 726 / 281 → **173 / 735 / 272** ([`#couverture-166`](#couverture-166)).

- **Au lancement** (`main` `fd7f83be`), `Bubble Bot` et `Frostcoat Cub` étaient entrés par la task-164 : constaté
  (`SpiritforgedRanksSixtyToEightyFourTest`), rien d'écrit.
- **T1 — le coût imprimé d'un objet du Board et le Might Bonus doublé.** `Pickpocket` : la grammaire lit « *with Energy
  cost no more than [N]* » sur un coût `kill` (`CostClauseParser::energyCeiling()`) en `statComparisons` au lieu de
  l'aveu `unrecordedRestriction`, et `TargetCostBound` borne un objet du BOARD dont toutes les comparaisons portent sur
  un coût (206 ; 185.3.a.1 : un token vaut 0 — `RiftboundEffectCompiler` `#le-plafond-dun-objet-du-board`). `Gearhead` :
  `AttachedMightBonusShape`, lue par `PrintedCharacteristics::attachedMightBonusFactor()` dans `LayersResolver`
  `#le-facteur`, sur le seul terme des Might Bonus (137.1, 477.3.d).
- **T2 — ne pas marquer.** `Tianna Crownguard` : `PassivePermission::ScorePoints`, un droit retiré aux ADVERSAIRES du
  contrôleur de la source, lu par `PermissionRestrictions::forbidsSeat()` aux deux sites du Score (`ScoreHolds`,
  `CombatProcess::conquer()`) — le Gain de la 471.1 est retiré, le Conquer ou le Hold a lieu et ses capacités partent
  (383.4.c.2.c, 383.4.d.2.c).
- **T3 — la seconde désignation et deux fenêtres du tour.** `Rumble, Hotheaded` ×2 : la cible du `then` d'une porte qui
  désigne est hissée au rang d'avant la porte (`#la-seconde-designation`), un Trash propre se désigne, `PlayEffectShape`
  joue la carte qu'une désignation a nommée, `EffectExecutor::payTheDesignation()` paie le recyclage avant le Process of
  Play et `PlayCard::playByEffect()` lit la Might notée au chiffrage comme au paiement. `Jayce, Man of Progress` ×2 :
  `DelayedInstruction::$waivesEnergyCost` (356.1.b.2), la seule inscription d'une porte adressée au rang de la porte
  (`#une-inscription-derriere-une-porte`). `Temporal Portal` : ⚖️ n°1 en **A**, `DelayedInstruction::$grantsRepeatAtItsCost`
  lu par `CostResolver::grantedRepeatCost()` à l'offre. `The Academy` (UNL) entre en avance par la même forme.
- **T4 — la mesure** ([`#couverture-166`](#couverture-166), [`#cpu-166`](#cpu-166), [`#gardes-166`](#gardes-166)).
- **T5 — la documentation.** Aucun schéma, aucun ADR : tout ce qui est posé est recompilé depuis une recette déjà
  stockée (une entrée retardée, une liaison au rang d'une porte).

### Écarts au cadrage, nommés

1. **Numéros** : tous relus au `grep -nE "^NNN\."` — aucun numéro faux dans le cadrage. La 471 lue au texte : un Score
   interdit retire le Gain de la 471.1 ; la 471.2 (les Score abilities) et la 470 (le Battlefield est scoré) restent.
2. **`Prize of Progress` garde `unemitted_event:ability_activated`** : l'émetteur de la 377.2.a devrait crier aussi pour
   les deux capacités de la 164.2 de toute rune et pour un `[Add]` (429.2) — résolues hors de la Chain, et défaites par
   la reprise de la 358.5 —, et le sujet « *an activated ability of a gear* » est écrit `unrecorded` par la grammaire
   (`event_qualifier:of_gear`, zéro lecteur). Deux chantiers (un émetteur à trois sites, une grammaire de sujet), dossier
   à part ; `Curator of the Sands` ×2 (VEN) attend le même émetteur.
3. **`Card Sharp` garde `each_player_optional`** : « *you and each opponent may play a Gold* » est un oui/non posé à
   CHAQUE siège en résolution, sans désignation — un arrêt que ni `EachSeatDesignation` (des objets) ni la porte inversée
   de la 145 (qui SAUTE l'instruction) ne portent, suivi d'un compte des adversaires qui ont dit oui. Dossier à part.
4. **`Bard, Mercurial` ×3 descend sur `move:to:battlefield:filter:is_open`** : le coût « *exhaust your legend* » se lit
   (103.1 : un joueur n'a qu'une légende — `#epuiser-sa-legende`), mais « *move any number of your units to an open
   battlefield* » est une population « *any number* » dans la branche d'un `conditional` vers une case bornée par la
   170.11.c — trois choses qu'une branche ne porte pas.
5. **La seconde désignation de `Rumble` se fait à l'étape 2**, pas en résolution — l'écart que la 165 a nommé pour
   `Azir`. Sans Mech au Trash, la capacité n'a pas de cible et ne part pas (355.8), ce qui applique MOINS que la carte.
6. **Descendent d'une couche** : `Piltover Enforcer` ×3 (UNL, `cost_gated:resolution:then:ready` →
   `conditional:then:choose` : sa porte est nichée dans une branche, où la désignation hissée ne peut pas vivre) et
   `Tail-Cloaked Matriarch` (VEN, `optional:choose:zone:trash` → `play:binding:unrecorded`).
7. **`Jayce` — la première carte admise jouée de la main consomme la fenêtre**, même si son contrôleur l'aurait gardée
   pour une autre ; la permission ne pose aucune question (l'Énergie ignorée est toujours un gain).
8. **`Temporal Portal` — une carte qui imprime déjà un `[Repeat]` ne reçoit pas le second** (820.1.c.2 : l'offre
   n'énumère qu'une instance, `RiftboundPlayableCard` `#au-plus-un`). « *equal to its base cost* » (`The Academy`) et
   « *equal to its cost* » se lisent tous deux sur l'imprimé (206).
9. **Témoin changé** : `The Academy` entre, donc le Battlefield « *hold* » non exécutable de `GameSessionTriggerTest`
   devient `Brush` (unl-t03, « *When you score here* », `optional:replace`).
10. **Les listes du cadrage** : `Pickpocket` est au SIDEBOARD d'`Ornn Fire Below The Mountain` (jamais en jeu), donc la
    paire annoncée ne mesure rien ; `Rumble Mecha Zero Battering Ram` la remplace (elle porte `Rumble, Hotheaded`).
    Aucune liste ne porte `Tianna`, `Gearhead`, `Jayce`, `Temporal Portal` : leur chemin est tenu par le test de moteur.
11. **Le CPU décline toujours le recyclage de `Rumble`** (23 refus mesurés, zéro acceptation) : la porte est offerte, la
    politique ne la prend pas (ADR 0065, hors périmètre). Ce qui déplace les paires Rumble est la carte ENTIÈRE, jouable
    pour la première fois ([`#cpu-166`](#cpu-166)).
12. **Écrans** : la carte du Trash désignée par `Rumble`, les deux fenêtres du tour et un Score interdit ne sont pas
    montrés (`plateau.md#deux-fenetres-du-tour-au-navigateur`, zéro ligne de JS).

## Mesures

<a id="releve-166"></a>
### Le relevé d'entrée — `main` `fd7f83be`, avant toute ligne de code

Couverture 173 / 726 / 281 ; refusées OGN 0 / OGS 0 / SFD 65 / UNL 118 / VEN 98. `Bubble Bot` et `Frostcoat Cub`
exécutables ; les huit autres textes sous le refus que le lancement nommait ; `Rumble, Hotheaded` ×2 sous
`cost_gated:resolution:then:play`.

<a id="couverture-166"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `fd7f83be`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 173 / 726 / 281 | **173 / 735 / 272** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 34 · 188 · 65 | **34 · 195 · 58** |
| UNL | 25 · 145 · 118 | **25 · 146 · 117** |
| VEN | 21 · 109 · 98 | **21 · 110 · 97** |

Comparaison carte à carte des deux `var/set-coverage.json` — **16 cartes changent**, toutes nommées :

| Verdict | Cartes |
|---|---|
| entrent — la task (6 impressions) | `Tianna Crownguard`, `Gearhead`, `Pickpocket`, `Temporal Portal`, `Jayce, Man of Progress` ×2 (SFD, VEN) |
| entrent — le reliquat (2) | `Rumble, Hotheaded` ×2 |
| entre — en avance (1) | `The Academy` (UNL) |
| descendent d'une couche (7) | `Bard, Mercurial` ×3 (`additional_cost:optional:exhaust` → `move:to:battlefield:filter:is_open`), `Piltover Enforcer` ×3 (→ `conditional:then:choose`), `Tail-Cloaked Matriarch` (→ `play:binding:unrecorded`) |
| gardent leur refus | `Prize of Progress` (`unemitted_event:ability_activated`), `Card Sharp` (`each_player_optional`) |

**CardAst** : 1 artefact sur 1 180 change (`sfd-074-221`), aucune renumérotation ; `make ast-report` identique.

<a id="cpu-166"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

Le « avant » est **rejoué** sur le code de `main` dans ce worktree, avant la première ligne de code. Les jeux se
comptent dans `session_decisions` (`play:` acceptés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task jouées après (fois / parties) |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique, graine par graine | aucune |
| `Rumble Champion Deck` / `Garen Proving Grounds` (première référence) | 17-13 / 18 747 / 0 | **25-5 / 19 027 / 0** | `Rumble, Hotheaded` 31 / 24 ; `Bubble Bot` 45 / 26 (46 / 26 avant) |
| `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` | 8-22 / 15 922 / 0 | **19-11 / 16 688 / 0** | `Rumble, Hotheaded` 56 / 30 |

**Chaque déplacement a sa carte.** Lux/Garen ne joue aucune carte que la task ouvre : identique à l'unité près. Dans les
deux listes Rumble, `Rumble, Hotheaded` — Chosen Champion et copies du Main Deck, **jamais jouable avant** (la carte
entière était refusée) — entre en jeu : « *Your Mechs each have [Assault]* » s'applique à chaque attaque d'un Mech.
Son Conquer n'y est pour rien : la porte est offerte 23 fois et le CPU la décline 23 fois (écart n°11). `Bubble Bot`,
entré par la 164, est joué au même rythme. **0 gel sur 180 parties** (90 avant, 90 après ; 30/30 terminées partout).

**La référence Lux/Garen du plan reste 12-18 / 21 614.** Les références Rumble deviennent 25-5 / 19 027 et
19-11 / 16 688.

<a id="gardes-166"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 898 tests, OK** (3 notices PHPUnit préexistantes) — 3 891 à l'entrée, +7 : `SpiritforgedRanksSixtyToEightyFourTest` (8), `RiftboundPassiveRestrictionTest` (−1, `score_points` sort du fournisseur des droits sans lecteur). Assertions 61 111 → 61 063 (les deux tests de `Rumble` réduits à leur verdict, la liste des coûts additionnels à six) |
| `make test-suites-check` | vert (3 898 = somme des suites) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make ast-report` | identique : 1 artefact change (`sfd-074-221`), aucune catégorie de `report-gaps` ne bouge |
| `make db-e2e` + `make js-e2e` | **68 passed** (10,4 min) — aucune spec ne touche aux cartes de la task |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make rules-check` | verts |

Rejouer la mesure : `sh measure.sh after` (script non suivi : les trois paires sur la base de dev, puis les `play:`
acceptés depuis `session_decisions`) ; `docker compose exec -T php php var/set-coverage.php` (la couverture par Set,
carte à carte).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#la-seconde-designation`, `#une-inscription-derriere-une-porte` (neuves) ;
- `…/moteur/07-etat-dentree-replacement-retardees.md` — `#jouer-sans-lenergie`, `#un-repeat-a-son-cout` (neuves) ;
- `…/moteur/10-ciblage.md` — `#le-plafond-dun-objet-du-board` (neuve) ;
- `…/moteur/13-permissions.md` — `#ne-pas-marquer`, `#le-facteur-des-attaches` (neuves) ;
- `…/moteur/14-couts-additionnels.md` — `#epuiser-sa-legende` (neuve) ; `#recycler-une-unite-en-cout` réécrite au
  présent (`Rumble` entre) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#deux-fenetres-du-tour-au-navigateur` (neuve, consignée, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` : **rien** — aucun schéma ne monte (schéma d'état 1.69, CardAst 2.166) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` et `docs/rules-citations.md` régénérés ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
