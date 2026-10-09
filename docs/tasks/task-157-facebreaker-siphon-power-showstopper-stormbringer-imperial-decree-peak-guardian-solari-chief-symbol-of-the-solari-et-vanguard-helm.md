# Task 157 — Facebreaker / Siphon Power / Showstopper / Stormbringer, Imperial Decree, Peak Guardian, Solari Chief, Symbol of the Solari, Vanguard Helm

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-24 (plan 25, quatrième task)** : les rangs `ogn-220` à `ogn-228`, avec `ogn-250`,
`ogn-266`, `ogn-270` tirées à la mécanique « une ZONE comme périmètre ». Part au merge de la 156.

## Le fait — RELEVÉ (main `91f97800`, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Facebreaker | 220 | `targeting_effect` | `stun:zone:battlefield` |
| Siphon Power | 266 | `targeting_effect` | `modifier:zone:battlefield` |
| Showstopper | 270 | `targeting_effect` | `buff:zone:base` |
| Stormbringer | 250 | `targeting_effect` | `choose:zone:base` |
| Imperial Decree | 221 | `unsupported_node` | `delayed:trigger:deal_damage` |
| Peak Guardian | 223 | `unsupported_node` | `conditional:then:buff` |
| Solari Chief | 225 | `unsupported_node` | `conditional:subject` |
| Symbol of the Solari | 227 | `unsupported_ability` | `static:condition:named:is_attacker:subject` |
| Vanguard Helm | 228 | `unsupported_trigger` | `filter.namedConditions:is_buffed:looks_back` |

## 1. Quatre sorts dont le périmètre est une ZONE (355.9.a, 197-200, 190)

355.9.a : une zone est une cible possible. *Siphon Power* : « *Choose a battlefield* » puis deux `each`
sur les unités **là** (+1 amies, −1 ennemies, plancher 1 — le plancher est écrit, *Nine-Tailed Fox* le
partage). *Facebreaker* : deux cibles liées par « *at the same battlefield* » — la seconde population
dépend de la première (la 154 n°1). *Showstopper* : « *a friendly unit in your base* » — `zone: base` est
un filtre de position, puis `move it to a battlefield` (une destination choisie). *Stormbringer* : idem,
puis un `deal` de montant dérivé (sa Might) sur `each` à un battlefield choisi, puis le `move`. Quatre
sorts, une seule écriture : `TargetRequirement` accepte une **zone** comme cible et « *in/at ZONE* »
comme prédicat de population, et une instruction peut référencer la zone choisie plus tôt.

## 2. Imperial Decree — une RETARDÉE créée par un sort (389-390, 359.3.e.16, 428)

« *When any unit takes damage this turn, kill it.* » Un sort qui crée une déclenchée retardée valable ce
tour, à **toute** unité, de tout contrôleur. `DelayedAbilityShape` et `RiftboundDelayedAbilityReader`
existent (la 86, `DelayedWindow::ThisTurn`) ; le refus dit que le déclencheur `deal_damage`
(« takes damage ») n'est pas parmi ceux qu'une retardée sait écouter. Le sujet est l'objet de
l'événement (`$onEventObject`). Expire au Cleanup de fin de tour ; 359.3.e.16 : si le tour est déjà
fini à la génération, elle n'est pas générée.

## 3. Peak Guardian — « *Then, if I am at a battlefield, buff all other friendly units there* » (426, 383.2.a.1)

Une séquence dont la seconde instruction est **conditionnée par la position de la source** au moment de
la résolution (la carte peut avoir été jouée à un battlefield : 359.2). `ConditionalInstruction`
existe ; il lui manque la condition « source at a battlefield » et un `buff each … there` dont le
« there » est la localisation de la source (la 150 a fait « here » pour *Lonely Poro* — même lecture).

## 4. Solari Chief — « *If it is stunned, kill it. Otherwise, stun it* » (423, 428, 383.2.a.1)

Une condition sur l'**état de la cible** (stunned, 423 — un état porté par `CardInstance`) avec deux
branches. `conditional:subject` : le compilateur n'accepte que des conditions sur la source ou le
plateau ; il faut « la cible de cette instruction ». La condition se lit à la résolution (359.3.e.12 :
si la cible n'est plus légale, rien).

## 5. Symbol of the Solari — un REMPLACEMENT sur l'issue d'un combat (740.3.a, 454, 466, 369-375)

« *If a combat where you are the attacker ends in a tie, recall ALL units instead.* » Trois choses :
lire l'issue **tie** d'un combat (740.3.a : des unités de joueurs différents restent, égalité de Might
totale après dégâts — 466), savoir que « you » est l'attaquant de ce combat (383.4.e, la désignation
Attacker), et remplacer ce que le combat ferait des unités (rien : elles restent) par un `recall` de
**toutes** (454). Le remplacement s'applique **une fois** (370.2). Un gear passif dont l'effet ne cible
rien. C'est la plus lourde de la task : la fin de combat doit exposer son issue comme un événement
remplaçable.

## 6. Vanguard Helm — « *When a BUFFED friendly unit dies* » (426, 701, 359.3.f.3, 124.1)

Le filtre `is_buffed` se lit sur l'unité **avant** sa mort (looks_back : 124.1, les modifications
temporaires tombent en changeant de zone ; le buff est un compteur qui tombe aussi — donc l'info vient
du dernier état connu, 359.3.f.3). `RiftboundTriggerDetector` sait déjà `looks_back` pour d'autres
filtres (la 43) ; `is_buffed` s'y ajoute. L'effet `buff another friendly unit` est écrit.

## Ce qui existe (fichiers)

- `TargetRequirement`, `RiftboundTargetChoice`, `RiftboundLocationChoice.php`, `MoveZoneShape.php`,
  `PlacementShape.php` ; `Game/Layers/LayersResolver` (plancher 1) ;
- `DelayedAbilityShape.php`, `RiftboundDelayedAbilityReader.php`, `DelayedWindow` (86) ;
- `Game/Effect/ConditionalInstruction.php`, `ConditionalAmountShape.php`, `SourceConditionShape.php` ;
- `Game/Combat/*` (issue du combat, 466), `Game/Action/Recall` (454), `ReplacementBodyShape.php`,
  `DeathReplacementShape.php` ;
- `RiftboundTriggerDetector` (`looks_back`), `RiftboundCardLocator`.

## Tranches

- **T1** — la zone comme périmètre (n°1, quatre sorts).
- **T2** — Solari Chief (n°4), Peak Guardian (n°3), Vanguard Helm (n°6), Imperial Decree (n°2).
- **T3** — Symbol of the Solari (n°5) ; si la fin de combat doit porter un état de plus dans le
  snapshot, schéma + ADR (le numéro se lit sur `main`).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**14-16 / 20 309** depuis la 156 : Back to Back est dans les deux listes), `Voilbear Dragon Storm` / `Orn Power
  Nexus 9 Seals` (Stormbringer, Relentless Storm en attente de la 158), 30 parties, 0 gel ; les huit
  autres textes n'ont aucune liste au corpus : tests de moteur, plateau pré-monté pour Facebreaker,
  Siphon Power, Showstopper (gestes joueur) ; `make db-e2e`, `make js-e2e`, indices régénérés.

## Sortie attendue

−9 textes OGN (9 impressions) ; la « zone comme cible » écrite une fois (VEN en porte 2 de plus :
`optional:deal_damage:zone:battlefield`, SFD 3 : `deal_damage:zone:base` — à faire entrer en même
temps, règle du plan 23).

## Livrée

Worktree `agent-task-157`, commits `Task-157 T1` → `T5`, **opus-moteur**, 2026-09-24.

- **T1** — la zone comme PÉRIMÈTRE (198, 355.9.a, 355.10.b) : `TargetRequirement::$atLocationOfStep`
  (« *there* », « *at the same battlefield* », « *at its location* » — un Battlefield désigné est sa
  propre Location, 199.1, `Boardgame::locationOfDesignated()`), `$colocated` dérivé par
  `CompiledEffect::targetRequirements()` (355.16), `$atBase` / `$baseOwner` (« *in your base* », « *in a
  base* », 198.1), `$atEventLocations` (« *a battlefield I moved to or from* », 420.1) ; un Battlefield
  est une candidate (`RiftboundTargetView` `#un-battlefield-designe`) ; le Battlefield d'un `each` est
  désigné à l'étape 2 (`RiftboundEffectCompiler` `#le-battlefield-cible`) ; « *move it to a battlefield* »
  est la question de la 449.1 bornée aux Battlefields ; « *its Might* » sans frappeur se lit sur le rang
  désigné (`DerivedAmountShape` `#la-might-dun-designe`) ; « *deal 2 instead* » ne redit que le nombre
  (`#le-nombre-seul`). Grammaire : `Stormbringer` seul (« *Deal* » impératif + « *your unit there* »).
- **T2** — `Solari Chief` (l'état d'une cible, `#letat-dune-cible`), `Peak Guardian`
  (`ConditionalInstruction::$subjectIsSource`), `Vanguard Helm` (`EventFact::Buffed`, 705 / 359.3.f.3),
  `Imperial Decree` (`GameEvent::DamageDealt` aux trois sites de dégâts, 417 ; la retardée sans cible
  porte l'objet qui l'a fait partir) — schéma **1.65**, [ADR 0096](../adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md).
  Grammaire : `Imperial Decree` seul (`eventParam: target`).
- **T3** — `Symbol of the Solari` : une égalité est la présence des deux camps au 3d du Combat Cleanup
  (740.3.a), et la passive remplace le rappel des Attackers de la 466.1.a.2 par celui de toutes les
  unités de ce Battlefield (`CombatTieReplacementShape`, `PrintedCharacteristics::recallsAllUnitsOnATie()`,
  `Cleanup` `#legalite-remplacee`) — aucun état.
- **T4** — la mesure, ci-dessous, et un défaut qu'elle a trouvé : une borne de Might d'un `each` sur un
  objet DÉSIGNÉ n'avait aucun référent (`AffectedObjects::matching()` ne recevait pas la table figée), donc
  `Stare Down` entrait sans jamais rien déplacer. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Numéros de règle corrigés** (relus au `grep`) : **701** (cité pour Vanguard Helm) est le titre de
   la section Buffs — la règle est **702.2.a / 705** ; **454** (Recall) est un titre — **455** ; **466**
   pour « *égalité de Might totale après dégâts* » est faux : la **740.3.a** définit l'égalité par la
   PRÉSENCE des deux camps au 3d du Combat Cleanup, c'est-à-dire la condition même du rappel de la
   **466.1.a.2** ; **383.2.a.1** (cité pour Peak Guardian et Solari Chief) parle d'une condition de
   DÉCLENCHEMENT — les règles sont **359.3.f.1** (« *I* », « *there* ») et **359.3.e.12 / 359.3.e.14**
   (l'état d'une cible) ; **383.4.e** (cité pour « *you are the attacker* ») est la famille des Attack
   Triggers — la désignation est la **464.2.c** ; **389** et **197** sont des titres (**390.2**, **198 /
   199.1**) ; **190** (contrôle des Battlefields) ne sert à rien ici.
2. **Un schéma est monté, et le cadrage ne l'attendait qu'en T3** : **1.65** en T2, pour `Vanguard Helm`
   (`buffed` dans les `facts`) et `Imperial Decree` (`deal_damage` au registre du tour). La T3 n'en demande
   aucun : l'égalité se lit sur le plateau au 3d.
3. **La « zone comme cible » est un Battlefield désigné** (355.9.a, 199.1) et une BORNE de population
   posée par un autre rang — pas une zone générique : les cinq formes de l'artefact sont lues par un
   lecteur (`#la-zone-comme-perimetre`), toute autre garde son refus.
4. **Trois entrantes non annoncées** en plus des trois SFD et deux VEN attendues : `Rocket Barrage`
   (sfd-077-221, « *Deal 4 to a unit in a base* »), `Heroic Charge` (unl-155-219, « *an enemy unit at its
   location* ») et `Stare Down` (unl-107-219, « *Move all enemy units at that battlefield …* »). La règle du
   plan 23 est tenue : **Yone, Blademaster ×3** (`deal_damage:zone:base`) et **Akali, Deadly Weapon ×2**
   (`optional:deal_damage:zone:battlefield`) entrent dans la même T1.
5. **`Siphon Power`, `Showstopper` et `Stormbringer` entrent et ne sont OFFERTES par aucune partie** :
   elles sont bi-domaine à Power, et `CardCost` `#domaine` ne les représente pas (le corpus ne dit pas si
   le coût veut un Power de l'un OU de chaque domaine). Leurs tests exécutent l'effet directement ; la
   paire `Voilbear Dragon Storm` / `Orn` ne peut donc pas jouer `Stormbringer`.
6. **« *ALL units* » (Symbol) est lu comme les unités du Battlefield du Combat** : la grammaire écrit
   « *recall each unit* » sans lieu, et la phrase remplace le rappel des Attackers de CE Battlefield.
7. **`Crescent Strike` reste refusée plus loin** (`deal_damage:reference`) : « *Deal 4 to that unit* » est
   écrit `determiner: a` + `reference`, une forme que le lecteur de liaison ne prend pas.
8. **Deux défauts préexistants corrigés en passant** : une condition de SOURCE dans une branche
   répondait toujours non (aucun occupant exécutable avant `Peak Guardian`), et une borne de Might sur un
   ensemble lié ne trouvait jamais son référent (`Stare Down`, T4).
9. **`Lacerate` (ven-127-166) descend d'une couche** (`conditional:subject` → `disempower`).

### Hors périmètre, et qui le reste

- le Power bi-domaine (`CardCost` `#domaine`) qui garde `Siphon Power`, `Showstopper` et `Stormbringer`
  hors de toute offre ;
- `Crescent Strike` (`deal_damage:reference`) ;
- ce qu'un siège CPU DÉCIDE de ces cartes (ADR 0065) ;
- une remontée plateau consignée, zéro JS : `plateau.md#designer-un-battlefield-au-navigateur`.

<a id="mesures"></a>
## Mesures

<a id="couverture-157"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`79663472`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 149 / 649 / 382 | **157 / 658 / 365** |
| refusées OGN / SFD / UNL / VEN | 52 / 105 / 121 / 104 | **43 / 101 / 119 / 102** |

| Carte | avant | après |
|---|---|---|
| `Facebreaker` (ogn-220-298) | `stun:zone:battlefield` | **entre** (T1) |
| `Siphon Power` (ogn-266-298) | `modifier:zone:battlefield` | **entre** (T1), jamais offerte (écart n°5) |
| `Showstopper` (ogn-270-298) | `buff:zone:base` | **entre** (T1), jamais offerte (écart n°5) |
| `Stormbringer` (ogn-250-298) | `choose:zone:base` | **entre** (T1), jamais offerte (écart n°5) |
| `Yone, Blademaster` ×3 (sfd-116-221, sfd-233-221, sfd-233-star-221) | `deal_damage:zone:base` | **entrent** (T1, plan 23) |
| `Akali, Deadly Weapon` ×2 (ven-021-166, ven-021a-166) | `optional:deal_damage:zone:battlefield` | **entrent** (T1, plan 23) |
| `Rocket Barrage` (sfd-077-221) | `choice:mode:0:…:deal_damage:zone:base` | **entre**, non annoncée (T1) |
| `Heroic Charge` (unl-155-219) | `stun:zone:battlefield` | **entre**, non annoncée (T1) |
| `Stare Down` (unl-107-219) | `move:zone:battlefield` | **entre**, non annoncée (T1 ; T4 la fait agir) |
| `Solari Chief` (ogn-225-298) | `conditional:subject` | **entre** (T2) |
| `Peak Guardian` (ogn-223-298) | `conditional:then:buff` | **entre** (T2) |
| `Vanguard Helm` (ogn-228-298) | `filter.namedConditions:is_buffed:looks_back` | **entre** (T2) |
| `Imperial Decree` (ogn-221-298) | `delayed:trigger:deal_damage` | **entre** (T2) |
| `Symbol of the Solari` (ogn-227-298) | `static:condition:named:is_attacker:subject` | **entre** (T3) |
| `Crescent Strike` (unl-072-219) | `choose:zone:battlefield` | reste, `deal_damage:reference` |
| `Lacerate` (ven-127-166) | `conditional:subject` | reste, `disempower` |

**−9 textes OGN (9 impressions)**, la sortie attendue, et **−17 refusées** au total. Diff de corpus
CardAst (liaisons canonisées) : **2 artefacts sur 1 180** — `Stormbringer` (T1) et `Imperial Decree` (T2),
et eux seuls ; le schéma CardAst ne monte pas.

<a id="cpu-157"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : la référence de la task-156 pour Lux/Garen ; les deux autres rejouées sur le code de
`79663472` dans ce worktree (les sources seules recopiées, même base, artefacts régénérés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les entrantes y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 20 309 / 0 | **14-16 / 20 309 / 0** (écart **nul**) | aucune entrante dans les deux listes ; les dégâts criés (`deal_damage`) ne changent aucune décision |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 17-13 / 20 481 / 0 | **17-13 / 20 481 / 0** (écart **nul**) | `Stormbringer` ×2 n'est jamais offert (bi-domaine, écart n°5) ; `Stare Down` ×2 est offert et jamais joué par le siège CPU (aucun `move` résolu) |
| `Fiora Champion Deck` / `Teemo Turbo Tempo` | 21-9 / 16 734 / 0 | **22-8 / 16 757 / 0** (+23 pas) | `Yone, Blademaster` (Fiora) et `Rocket Barrage` (Teemo) : une seule graine diverge (24), `deal_damage` 47 → 45, `banish` 34 → 35 |

**0 gel sur 90 parties.** La paire du cadrage `Voilbear` / `Orn` était choisie pour `Stormbringer`, que
le coût bi-domaine garde hors de l'offre : c'est la troisième paire, ajoutée, qui montre des entrantes.
Les huit autres textes OGN n'ont aucune liste au corpus ; leurs tests de moteur sont
`ZoneAsPerimeterTest`, `StateConditionsAndDamageTriggerTest` et `CombatTieReplacementTest`.

<a id="e2e-157"></a>
### Les plateaux pré-montés — `make db-e2e`, `make js-e2e`

Aucun scénario ne bouge : `make db-e2e` monte les huit scénarios sans refus, et `make js-e2e` rend
**68 passed** — la paire `Garen` / `Lux` d'`attaque-cible` joue les mêmes gestes (Lux/Garen, écart nul).

<a id="batteries-157-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 787 tests, OK** (3 notices PHPUnit préexistantes) — 3 768 avant ; `make test-suites-check` vert |
| `make stan`, `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed** |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound`, `make check-anchors` | verts ; `make moteur-index`, `make rules-index GAME=riftbound` (144 citations vers un numéro inexistant, inchangé), `make adr-index`, `make measures-index` régénérés |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#la-zone-comme-perimetre`, `#un-battlefield-designe`, `#le-lieu-que-la-suite-exige`, `#une-borne-sur-un-ensemble` (neuves) ;
- `…/11-conditions-de-plateau.md` — `#letat-dune-cible`, `#le-sujet-est-la-source` (neuves) ;
- `…/12-montants-derives.md` — `#la-might-dun-designe`, `#le-nombre-seul` (neuves) ;
- `…/07-etat-dentree-replacement-retardees.md` — `#une-retardee-qui-ecoute-les-degats`, `#legalite-remplacee` (neuves) ;
- `…/17-sujet-des-declenchements.md` — `#buffed-au-moment-du-fait` (neuve) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.65** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#designer-un-battlefield-au-navigateur` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
