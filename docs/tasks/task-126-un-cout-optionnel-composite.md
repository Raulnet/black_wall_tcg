# Task 126 — un coût optionnel COMPOSITE (383.3.a.3, 357.2) : « *you may pay [1] and exhaust this to ready it* » — plusieurs composantes, une seule question

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base »).** Zéro JS/CSS, **aucun schéma** : l'arrêt `ResolutionCost` (1.37)
porte déjà un coût ; ce qui change est ce que ce coût peut ÊTRE.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a0087442`, 2026-09-15)

`unsupported_node:cost_gated:optional:composite` — **5 cartes à obstacle unique**, en réserve depuis
le plan 14 :

| Carte | Le coût composé | Les composantes | Le « then » |
|---|---|---|---|
| `Mistfall` (ogn-152-298) | *pay [Body] and exhaust this* | un Power + `exhaust` de la source | `ready` — écrit |
| `Spirit Wheel` (sfd-144-221) | *pay [1] and exhaust this* | une Energy + `exhaust` | `draw` — écrit |
| `Power Nexus` (sfd-214-221) | *pay [A][A][A][A]* | QUATRE Power universels — **payables depuis la 112** (163.2.b) | `score` — écrit |
| `Emperor's Dais` (sfd-207-221) | *pay [1] and return a unit you control here to its owner's hand* | une Energy + un `return` qui DÉSIGNE (117) | `create_token` Sand Soldier (123) |
| `Immortal Phoenix` (ogn-037-298) | *pay [1][Fury] to play me from your trash* | Energy + Power | un `play` depuis le Trash (65/88) — **elle-même**, un permanent : la 88 le sait |

Le refus vient d'`optionalCostOf()` (`RiftboundEffectCompiler` `#composite-optionnel`, 81) :
« *Un coût composite est refusé même quand ses parts sont TOUTES des ressources* » — parce qu'à
l'époque quatre `power` sans domaine ne pouvaient pas s'additionner. La 112 a donné un pool au
Power universel ; la 102 a donné à `ActivationCosts` des composantes non standard (`exhaust`,
`kill`, `recycle`, `discard` à la 114) ; la 117 a lu un coût qui DÉSIGNE comme une cible. Il ne
reste qu'à laisser un `cost_gated:optional` porter un `ActivationCosts` COMPLET.

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler` — `optionalCostOf()`, `#composite-optionnel`, `paysWithItself()` ;
  `CostGatedInstruction` (81) `cost` / `designates` (117) ; `ActivationCosts` (`resources`,
  `nonStandard`, `xp`, `recycle`, `discard`) ; `SuspensionStage::ResolutionCost` ;
  `rescost:accept/decline` et le `detail {cost{energy, power, paidWith?}}` (`.agent/routing.md`) ;
- `Player::$powerPool['universal']` (112), `PaymentSolver` (le universel en dernier) ;
- `Game/Action/Return` (le retour en main), `LimitedPlay` (88, un permanent depuis le Trash), la
  `CardInstance` de la source pour « *this* ».

## Spécification — deux tranches, un commit chacune

### T1 — le coût composite

1. **⚖️ n°1 — le coût d'un `cost_gated:optional` est un `ActivationCosts` entier** : **option A** —
   `optionalCostOf()` construit un `ActivationCosts` avec TOUTES ses composantes (Energy, Power par
   domaine, Power universel, `exhaust` de la source, une composante qui désigne — le `return` d'Emperor's
   Dais devient une cible au rang, 117) ; `rescost:accept:` n'est offert que si les trois colonnes de
   la 356.7 ET les composantes non standard sont payables MAINTENANT (la source non exhausted,
   la cible présente), le `detail` sert `paidWith: ['exhaust']` comme la 357.2 le fait pour une
   activée ; le paiement traverse le même site que l'activation (`RiftboundPaymentAction`). **Option
   B** — un coût composite refusé sauf « ressources seules » : laisserait Mistfall et Spirit Wheel,
   les deux formes les plus courantes.
2. `Immortal Phoenix` : le `then` est un `play` de la source depuis le Trash (un PERMANENT — la 88 le
   fait en un pas) ; si son refus est ailleurs (« *when you kill a unit with a spell* », `cause_kind`
   98 — lu ; `trigger_subject_unknown` — la 65 la nomme depuis le Trash), le dire par son nom.
3. Tests : Mistfall — accepter tape le Body et exhauste la source, l'unité buffée est readied ;
   source déjà exhausted → `accept` non offert ; Power Nexus — quatre universels au pool → offert,
   trois → non ; Emperor's Dais — la cible est désignée à la finalisation, le retour puis le
   token ; un CPU décline.

### T2 — la mesure

4. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des cinq, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Power Nexus, Mistfall ou Spirit Wheel (`Orn Power
   Nexus 9 Seals` en porte). 0 gel. Le compte de `rescost:` offerts / déclinés.
5. Documentation : ce dossier ; `.agent/moteur.md#le-cout-en-resolution` (le composite entre,
   au présent) ; `make measures-index`.

## Hors périmètre — nommé

- **`cost_gated:optional:kill:several`** (Bottled Constellation, 117) — N objets, une cardinalité ;
- **une politique CPU qui paie** — ADR 0065.
