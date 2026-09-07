# Task 98 — la CHARGE UTILE d'un fait (la famille F de la 71) : « *with a spell* », « *if you spent 4 or more* », « *if you assigned 3 or more excess damage* »

**Cadrée le 2026-09-07, plan 13 (la dernière) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Cinq ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS.
**Le schéma Boardgame monte** (⚖️ n°1) : `EmittedEvent` est stocké dans le registre du tour (1.35),
donc un champ de plus est un champ de plus dans chaque entrée.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6a730a4e`, 2026-09-07)

Deux lignes, **18 cartes**, 11 textes, que quatre tasks ont nommées comme « ce qui débloquerait »
(71, 80, 84, 87). `EmittedEvent` porte QUATRE champs — l'événement, le siège, la source, les
participants — et ces cartes en demandent un cinquième, de **quatre natures** :

| nature | ligne | cartes | ce que la carte écrit | ce qu'il faudrait dans le fait |
|---|---|---|---|---|
| **la SORTE de la cause** | `event_qualifier: with_spell` | Immortal Phoenix `ogn-037-298`, Jae Medarda `sfd-142-221` | « *When you kill a unit **with a spell*** », « *When you choose me **with a spell*** » | l'item de la Chain qui a produit le fait était-il un sort ou une capacité (355.9.a.2) |
| **un NOMBRE du fait** | `comparison: resource_spent` (portée `triggering_play`) | Revna `unl-005-219`, Virtuoso `unl-181-219`/`226`/`226-star` | « *When you play a spell, **if you spent 4 or more***, ready me* » | l'Energy payée pour CE play — aucun émetteur aujourd'hui (`PlayCard::pay()` → `Player::spendEnergy()`, muet) |
| **un NOMBRE du fait** | `comparison: excess_damage_assigned` | Piltover Enforcer `unl-187-219`/`229`/`229-star`, Trapping Grounds `unl-217-219`, Yeti Brawler `unl-018-219` (+ Sivir ×2 et Tryndamere, qui butent avant) | « *When you conquer, **if you assigned 3 or more excess damage***, …* » | le reliquat de la 465.2.c.4, calculé dans `CombatProcess::assign()` puis JETÉ |
| **une CIRCONSTANCE du Combat** | `event_qualifier: after_attack`, `open_battlefield`, `with_mighty_units` | Sivir `sfd-120-221`/`120a`, Tryndamere `ogn-034-298`, Yone `sfd-116-221`/`233`/`233-star`, Sunken Temple `sfd-218-221` | « *When I conquer **after an attack*** », « *When I conquer **an open battlefield*** », « *When you conquer here **with one or more [Mighty] units*** » | un état AU MOMENT du fait, que le Cleanup (323.2, 323.6) efface avant la détection |

```
383.1.b.  If an ability triggers "the [Nth] time" something happens …
355.9.a.2 "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
465.2.c.  Starting with the Attacker, each player assigns an amount of damage equal to their summed
          Might among the other's Units.
465.2.c.4 Units cannot have more damage assigned to them than the minimum required to constitute
          lethal damage unless no further units remain to have damage assigned to them.
444.1.    Paying a resource is the act of removing that resource from your Rune Pool.
727.1.a.1 … "Until you have spent [3] this turn" would include a limitation on its condition.
170.11.c  Battlefields can be "open." This means they are unoccupied and uncontrolled.
```

**Aucune des quatre natures n'est un cumul sur le tour** : `resource_spent` a la portée
`triggering_play` (« *if you spent 4 or more* » parle du sort qui vient d'être joué), l'excess
damage est celui du Conquer qui déclenche. Un cumul demanderait le registre du tour (1.35) et
n'a **aucun occupant** — nommé, pas écrit.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` (les deux lignes, plus le second
obstacle par carte — Sivir et Tryndamere butent sur `event_qualifier` AVANT leur `comparison`, et
portent un « *deal that much* », un montant lié) ; Lux/Garen identique (aucune porteuse) ;
**Vi Champion Deck (Trapping Grounds, Yeti Brawler ×2) / Fiora Champion Deck (Sunken Temple, Yone)**
30 parties avant/après ; Voilbear Dragon Storm porte Sunken Temple.

## Ce qui existe, `fichier:ligne`

- `Game/Trigger/EmittedEvent.php:79-97` (quatre champs), `:110-118` `concerns()`, `:125-156`
  `jsonSerialize()`/`fromArray()` — stocké par `Boardgame::$turnLedger` (`:778`, `:1886-1888` site
  unique d'émission, `:2488`/`:2555`) ; `TurnLedger::occurrencesBefore()` `:110-141`, lu par
  `RiftboundTriggerDetector.php:955` (l'ordinal de la 75) ;
- le refus `event_qualifier` : `RiftboundEffectCompiler::circumstances()` `:2905-2947` — le `match`
  `:2925-2932` ne connaît que `turn_owner` et `window` ; le vocabulaire fermé des cinq qualifiers :
  `Ast/Grammar/TriggerSubjectClassifier.php:159-164` (`of_gear` : zéro occupant) ;
- le refus `comparison` : `ComparisonConditionShape::reads()` `:83-93` (`stat_ref` seul, `hand_size`
  et `might`) → `RiftboundEffectCompiler::predicate()` `:5090-5161`, `throw` `:5160` ;
- **l'Energy** : `PlayCard::pay()` `:2340-2350` → `Player::spendEnergy()` `:79-87`, **aucun `emit()`**
  ; `CardPlayed` crié `PlayCard.php:288` et `:751` (419.4.a) ;
- **l'excess damage** : `CombatProcess::assign()` `:848-869` — `$give = $last ? $amount :
  min($amount, $needed)`, le reliquat au-delà de `$needed` sur la dernière cible EST la 465.2.c.4,
  jamais renvoyé ; `Conquered` crié `:700-704` (siège, Battlefield, unités survivantes), `CombatWon`
  `:539-541` ;
- **la cause** : `Kill::byInstruction()` (le handler `kill` d'un item qui résout — la sorte de l'item
  est `ChainItemKind`), `ChainProcess::finalize()` (le `chosen` de la 87, l'item est sous la main) ;
- `Boardgame::SCHEMA_VERSION` = `1.40` au relevé (la 94 prend 1.41) ; dernier ADR 0055 (la 94 écrit
  le 0056).

## Spécification — trois tranches, un commit chacune

### T1 — le champ (schéma 1.42)

1. **⚖️ n°1 — la FORME** : **option A (recommandée)** — `EmittedEvent` gagne **`facts`**, une table
   clefée par un vocabulaire FERMÉ (`EventFact`, enum : `cause_kind`, `energy_spent`,
   `excess_damage`, `after_attack`, `open_battlefield`, `mighty_participants`), chaque clef citant sa
   règle et son type (un `ChainItemKind`, un entier, un booléen, un entier) ; **une clef ABSENTE dit
   « non mesuré »**, jamais `0` ni `false` — la stance de `paidWith` et du `detail` de la 422.1.a ;
   sérialisée seulement non vide, relue par `EventFact::from()` qui LÈVE sur une clef inconnue ;
   **schéma 1.42**, ADR : « *aucun fait ne porte de charge utile* » ; **option B** — six champs
   nullables : cinq `null` sur chaque fait du registre, et un septième demain rouvrirait le
   constructeur.
2. **Le fait qui a DÉCLENCHÉ voyage avec l'item** : mesurer d'abord comment `PendingTrigger` et le
   `ChainItem` d'une déclenchée portent aujourd'hui l'`EmittedEvent` déclencheur (la 80 lit
   `event_param` — « *the card of the event* » — donc quelque chose est porté) ; si c'est
   l'`EmittedEvent` sérialisé lui-même, la 1.42 le couvre sans champ de plus ; sinon, le dire et
   porter les `facts` à côté sous la même version. Une condition d'EFFET (« *if you assigned* ») se
   lit à la RÉSOLUTION (359.3.e), donc sur l'item, jamais sur le plateau.

### T2 — les quatre émetteurs (356.7, 465.2.c.4, 355.9.a.2, 464)

3. **⚖️ n°2 — `energy_spent`** : **option A (recommandée)** — porté par **`CardPlayed`** (et par
   `chosen`, gratuit : même item), la valeur étant l'Energy du Total Cost PAYÉ pour cet item
   (356.7, ce que `PlayCard::complete()` a réellement retiré du pool — 444.1 —, remises comprises),
   posée au site d'émission depuis l'item ; portée `triggering_play` **seule** — `scope: this_turn`
   garde son refus par son nom (`comparison:resource_spent:scope:{s}`) ; **option B** — un
   événement `energy_spent` de plus : personne ne l'écoute, et il doublerait le registre.
4. **⚖️ n°3 — `excess_damage`** : **option A (recommandée)** — `CombatProcess::assign()` RENVOIE
   le reliquat (la somme de ce qui dépasse le létal, 465.2.c.4) au lieu de le jeter, et `Conquered`
   et `CombatWon` le portent pour le siège qui a assigné ; « *you assigned* » compare au siège du
   fait ; **option B** — le recalculer à la détection depuis les dégâts marqués : le Cleanup les a
   déjà retirés sur les morts (323.5), le nombre serait faux.
5. **⚖️ n°4 — `cause_kind`** : **option A (recommandée)** — un `ChainItemKind` (`spell` /
   `ability`) posé sur `permanent_killed` quand la mort vient d'un **handler** (`Kill::byInstruction`
   connaît l'item qui résout) et sur `chosen` (la 87 finalise l'item) ; une mort par dégâts létaux
   au Cleanup (323.5) n'a **pas** de cause — clef absente, et « *with a spell* » ne part pas, ce qui
   est la lettre (le sort a infligé des dégâts, il n'a pas tué) ; **option B** — l'`instanceId` de
   la cause : un objet qui a quitté la Chain.
6. **⚖️ n°5 — les circonstances du Combat** : **option A (recommandée)** — trois clefs posées au
   site du `Conquered`, où tout est encore vrai : `after_attack` (le siège qui conquiert avait la
   désignation ATTAQUANT, 464.2.c — un Conquer sans Combat, 469.1 sur un lieu vide, n'en porte pas),
   `open_battlefield` (170.11.c : aucune unité ni contrôleur AVANT le Move qui a conquis — lu avant
   l'entrée, la stance de `location_of_binding` de la 94), `mighty_participants` (le nombre de
   participants à Might ≥ 5 — « Mighty », 709, relu par `LayersResolver` à l'instant du fait) ;
   **option B** — hors périmètre : sept cartes, et le site est le même.
7. `circumstances()` lit `event_qualifier` contre `facts` (`with_spell` → `cause_kind = spell`,
   les trois du Combat → leur clef), `ComparisonConditionShape` lit `resource_spent` et
   `excess_damage_assigned` contre les `facts` de l'item ; `of_gear` (zéro occupant) et `origin`
   gardent leur refus.

### T3 — la mesure

8. Coverage avant/après, somme close des 18 (entrantes attendues : Revna, Virtuoso ×3, Piltover
   Enforcer ×3, Trapping Grounds, Yeti Brawler, Yone ×3, Sunken Temple, Jae Medarda — Immortal
   Phoenix écoute depuis le Trash (hors périmètre depuis la 65), Sivir et Tryndamere portent
   « *deal that much* », un montant LIÉ à une comparaison — à nommer si ça bute) ; **Vi / Fiora**
   avant/après ; Lux/Garen identique ; tests : Revna part sur un sort à 4 et pas à 3, Yeti Brawler
   sur un Conquer où 5 dégâts frappent une unité à 2 de Might (excess 3) et pas à 4, Yone sur un
   Battlefield vide et pas occupé, Jae Medarda choisie par un sort et pas par une capacité.
9. Documentation : ce dossier ; l'ADR 1.42 ; `.agent/database.md` (une ligne) ; `.agent/moteur.md`
   (`#direction-from` et le tableau des six genres de restriction : `event_qualifier` écrit, ce
   qu'il reste ; `#compter-comparer-exister` : les deux faits d'événement de la 84 sortent du hors
   périmètre) ; `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 18, schéma 1.42 avec son ADR, Vi/Fiora publié tel quel.

## Hors périmètre — nommé

- **un cumul sur le tour** (`resource_spent` en `scope: this_turn`) : le registre le permettrait,
  zéro occupant ;
- **`direction: from`** (une ORIGINE dans l'événement — `#direction-from`) : une clef de plus du même
  vocabulaire, cadrée quand un occupant la demandera ;
- **`origin` et `designation`** (les deux genres de restriction restants) ;
- **Immortal Phoenix** (écoute depuis le Trash, 383.2.c.1) ;
- **« *deal that much* »** (Sivir, Tryndamere) : un montant lié à la comparaison ;
- tout JS/CSS.
