# Task 157 — Facebreaker / Siphon Power / Showstopper / Stormbringer, Imperial Decree, Peak Guardian, Solari Chief, Symbol of the Solari, Vanguard Helm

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
