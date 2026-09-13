# Task 112 — le Power UNIVERSEL ajouté au pool (163.2.b) : « *[Add] [A]* », et le producteur que `RunePocket::$anyPower` attend

**Cadrée le 2026-09-14, plan 16 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-14
(options A, les recommandations — « on suit les recommandations en A et on peut les enchaîner »).** Zéro JS/CSS. **Un schéma de partie monte, 1.46** : le Rune Pool d'un joueur
peut porter un Power qu'aucun domaine ne nomme, et un payload 1.45 ne le pouvait pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `3cc7b4ce`, 2026-09-14)

`unsupported_effect:add_resource:power_without_domain` — **la famille de tête du backlog** : 10 au
premier refus, 9 à obstacle unique, 1 partagée. Quatre textes :

| Carte | Le texte | Ce qu'elle ajoute |
|---|---|---|
| `Daughter of the Void` (ogn-247-298, ogn-299-298, -star) | `[Exhaust]: [Reaction] — [Add] [A]. Use only to play spells.` | un Power universel **fléché** (377.2.b, task-104) |
| `Fire Below the Mountain` (sfd-189-221, sfd-244-221) | `[Exhaust]: [Reaction] — [Add] [A]. Use only to play gear or use gear abilities.` | idem, une autre borne |
| `Gold` (sfd-t03, unl-t05, deux tokens) | `Kill this, [Exhaust]: [Reaction] — [Add] [A].` | un Power universel libre |
| `Jhin, Murderous Artist` (unl-022-219, -a) | `When I move, [Add] [1][A].` | une Energy ET un Power universel, par une DÉCLENCHÉE |

```
163.2.b. Universal Power … may be spent as Power of any Domain.
```

**Le refus est nommé au compilateur et la moitié du chemin est écrite** :
`RiftboundEffectCompiler.php:2542-2548` (« *le Power Universal … n'a aucune source dans ce moteur —
`PaymentSolver` l'écarte de ses sources plutôt que de le mal filtrer* ») et `:7474` pour l'effet ;
`AddAbility.php:109-115` rend déjà `'universal'` comme clef de domaine d'un `[Add]` sans domaine ;
**`RunePocket::$anyPower` est écrit depuis la task-104 et « *n'a AUCUN producteur* »**
(`RunePocket.php:26`) — cinq des dix cartes flèchent leur Power, donc la poche est prête et
attend ce que cette task produit. La 104 l'a mesuré et nommé : « *cinq cartes, dont trois flèchent
leur Power* » (`.agent/moteur.md#les-poches-flechees`).

**Ce que le Power universel N'EST PAS**, et la task-102 l'a tranché : le `[A]` d'un COÛT
(135.2.e.5, « *by Power of any Domain* ») est `CardCost::$anyPower`, lu et payé depuis la 102
(`PlayCard::payAnyPower()` `#apres-le-domaine`). Celui-ci est le `[A]` d'une RESSOURCE — la
163.2.b —, l'autre moitié du même symbole, et les deux ne se rencontrent qu'au paiement.

## Ce qui existe, `fichier:ligne`

- `Game/Player.php:36` — `$powerPool` par domaine, `powerAvailable(domainId)` :109, `powerPool()`
  :115, `pockets()` :153 ; `Game/RunePocket.php:39,60,109,128` — `$anyPower`, sérialisé, sans
  producteur ;
- `Game/Play/PaymentSolver.php:111-121` (les répartitions d'un `anyPower` de COÛT sur les domaines)
  et `:223` (« *Power Universal … n'est donc pas filtré* » — le commentaire qui l'écarte des SOURCES) ;
- `Game/Play/CardCost.php:64,77-92,124` — « *C'est un coût, jamais une source* » ;
- `Game/Action/AddAbility.php:32,109-115`, `AddAbilities.php` — `[Add]`, la 429, les poches (104) ;
- `Service/GameSetup/RiftboundEffectCompiler.php:2530-2550` — le refus pour un coût d'activation,
  `:7474` pour l'effet `add_resource` ; `Game/Effect/ExecutableEffect.php:289` ;
- `Game/Boardgame.php:827` — `SCHEMA_VERSION = '1.45'`, et son docblock qui dit ce que chaque
  version signifie ; `.agent/database.md` — la table des versions ; `docs/adr/0063` — le modèle
  de l'ADR d'un schéma ;
- `RiftboundPaymentAction`, l'attente `pay` (`.agent/routing.md`) — `detail = {energy, power}`,
  « *les clefs de `power` sont le vocabulaire fermé des DOMAINES* ».

## Spécification — deux tranches, un commit chacune

### T1 — la ressource et le schéma

1. **⚖️ n°1 — OÙ le Power universel vit dans le pool** : **option A (recommandée)** — une clef
   `universal` dans `Player::$powerPool`, celle qu'`AddAbility::domainKey()` rend **déjà** (:115) :
   un `[Add] [A]` entre par le même chemin qu'un `[Add] [Fury]`, et `RunePocket` porte le sien
   dans `$anyPower` (écrit). **Schéma 1.46** — « *une valeur de plus dans un champ existant monte la
   version comme une clef de plus* » (ADR 0023) : un payload 1.45 signifie « *aucun Power universel
   n'a jamais été ajouté* », et la relecture d'une clef de domaine inconnue LÈVE aujourd'hui (à
   vérifier : `Player::fromArray()`). ADR 0064+1, ligne de la table de `.agent/database.md`, le
   docblock de `SCHEMA_VERSION`. **Option B** — un champ `universalPower` à côté : deux endroits
   pour une ressource que la 163.2.b range parmi les Power.
2. **La projection** : `seats[i].pool` (ou où la 166.3 sert le pool) gagne `universal` là où les
   domaines sont servis — **`.agent/routing.md` dit que les clefs de `power` sont le vocabulaire
   fermé des domaines et que « *n'importe lequel* » n'en est pas un**, mais c'est du `pay.detail`
   (le reste-à-payer) qu'il parle. Pour le POOL servi, une clef `universal` est un fait mesuré
   (« ce joueur a N Power universels ») : à servir sous son nom, jamais réparti sur un domaine. Le
   navigateur imprime, il ne traduit pas.
3. **⚖️ n°2 — l'ORDRE de dépense** : **option A (recommandée)** — le Power universel paie **en
   DERNIER**, après le Power du domaine demandé et après les poches applicables (054 pour les
   poches, task-104) : c'est la ressource la plus libre du pool, la dépenser avant un Power de
   domaine priverait le joueur d'un choix futur pour rien, et **aucune question n'est posée** —
   « une question à réponse unique ne se pose pas », la stance des poches. Le solveur
   (`PaymentSolver`) cesse d'écarter la source et la range après les domaines dans `options()` ;
   `coveredByPool()` la compte. **Option B** — laisser le contrôleur choisir (444.2.c) : une
   attente de plus sans occupant, et un siège CPU qui devrait avoir une politique pour ça.
4. **Le producteur** : `add_resource` avec `power` sans domaine compile (`:7474` tombe), et le coût
   d'activation `[A]` (`:2542`) **reste refusé par son nom** s'il n'a aucun occupant — mesurer :
   c'est la 102 (`Spinning Axe`, `anyPower` de coût) qui l'a peut-être déjà pris. Jhin :
   `[Add] [1][A]` = une Energy plus un universel dans le MÊME pas, par une déclenchée `move_completed`.
5. La 316.3 vide le pool universel avec le reste ; `AddAbility::stillInPool()` (`#lannulation-suit-
   la-ressource`) interroge la clef `universal` comme un domaine — vérifier que le prédicat n'énumère
   pas les domaines par une liste fermée qui l'exclurait.
6. Tests : un `[Add] [A]` entre au pool et paie un `[Fury]` ; il paie en dernier quand un Fury est
   là ; il paie un `anyPower` de COÛT (les deux `[A]` se rencontrent : 135.2.e.5 payé par 163.2.b) ;
   la poche fléchée de Daughter of the Void ne paie qu'un sort (104) ; Gold se tue en payant (357.2,
   `kill`) ; Jhin ajoute les deux ; relecture 1.45 → aucun universel ; `from()` d'une clef inconnue
   lève encore.

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **77/446/657**), la somme close des dix, le backlog
   (la ligne de tête disparaît ou nomme ce qui reste) ; **deux paires CPU**, 30 parties : Lux/Garen
   (**14-16, 17 270 pas**) et une paire qui porte Daughter of the Void, Gold (un token : quelle
   carte le crée ?) ou Jhin — à mesurer sur les 37 listes ; le compte d'`add` universels résolus et
   payés. 0 gel.
8. Documentation : ce dossier ; `.agent/moteur.md#les-poches-flechees` (la phrase « *[Add] [A]
   … garde `add_resource:power_without_domain`* » remplacée au présent) et la ligne « *le Power
   Universal (163.2.b) … Aucune carte du corpus n'en produit* » retirée ; `.agent/routing.md` si le
   pool servi gagne une clef ; `.agent/database.md` (1.46) ; ADR ; `make adr-index` ;
   `make measures-index`.

## Hors périmètre — nommé

- **un Power universel FLÉCHÉ vers une fenêtre** (`window: showdown`, task-104) — aucune des cinq
  cartes ne le combine, à vérifier ;
- **le rendu** : aucun pixel ne rend le pool universel, comme aucun ne rend les poches
  (`.agent/plateau.md#rangee-runes`) — la remontée existe, elle gagne une ligne ;
- **`[A]` comme coût d'activation** (`:2542`) si la 102 ne l'a pas déjà ouvert : à mesurer, cadré à
  part s'il a un occupant.
