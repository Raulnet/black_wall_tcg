# Task 102 — ce qui manque aux CAPACITÉS ACTIVÉES (357.2, 442, 416.3, 135.2.e.5, 377.2.b) : deux coûts, un Power sans domaine, un usage fléché

**Cadrée le 2026-09-07, plan 14 (la dernière) — affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **Quatre ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS ;
**le schéma Boardgame monte** (⚖️ n°4) : le Rune Pool gagne une poche FLÉCHÉE, qui se stocke parce
que rien ne la redérive.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `1918e8a6`, 2026-09-07)

Cinq natures relevées, **trois cadrées ici** (22 cartes), deux en réserve nommée :

| nature | ligne | cartes | ce que la carte écrit | le site |
|---|---|---|---|---|
| **(a) `disempower` en COÛT** | `activated_cost:disempower` — 6 | Hextech Disc `ven-087-166`, Matriarch of War `ven-153-166`/`196`, Questionable Tome `ven-054-166`, Soul's Reflection `ven-195-166`/`151` | « *Disempower me, [A], exhaust: Ready a unit* » | `ActivationCost` a trois `case` (`Exhaust`, `Kill`, `SpendBuff`) ; `Empower` a sa classe, **`Disempower` (442) n'en a aucune** |
| **(a′) `recycle N from your trash` en COÛT** | `activated_cost:recycle` — 5 | Assembly Rig `sfd-019-221`, Garbage Grabber `ogn-099-298`, Last Rites `sfd-150-221` (`[Equip]`), Vi Destructive `ven-167-166`/`ogn-036-298` | « *Recycle 1 from your trash: Give me +1 [M] this turn* » — la 416.3 cite Vi, la 416.5 Garbage Grabber | une DÉSIGNATION dans le Trash (416.6 : « *does not target* », mais le joueur choisit) — la troisième zone du genre `choice` que `plateau.md#refonte-chaine-et-trash` attend |
| **(b) un Power SANS DOMAINE en coût** | `activated_cost:power_without_domain` — 5 | Butcher of the Sands `ven-190-166`/`141`, Shadow `unl-194-219`, Spinning Axe `sfd-186-221` (`[Equip]`), Temporal Portal `sfd-078-221` | « *[A][A], exhaust: [Add] 2* » | `activationCost()` `:3985-3995` refuse `domain: null` — `[A]` est la 135.2.e.5, et `anyPower` existe déjà pour la 809.1.c.1 |
| **(d) un USAGE FLÉCHÉ de la ressource ajoutée** | `use_restriction:purposes` — 6 | Daughter of the Void `ogn-299-298`/`299★`/`247` (Kai'Sa), Fire Below the Mountain `sfd-189-221`/`244` (Ornn), Lux Crownguard `ogs-014-024` (les trois Lux) | « *exhaust: [Reaction] — [Add] 2. Use only to play spells* » | `activationRestriction()` `:3703-3708` refuse `purposes` ; le pool est deux entiers, rien n'y porte un usage |

```
357.2.   In addition, pay any non-standard Cost summed in step 3 in any order.
442.1.   Disempowering is the act of removing the Empowered status …  442.1.a.1 Game effects that
         instruct a player to Disempower a card that is not currently Empowered will do nothing.
442.2.   Disempowering is a Limited Action.
416.3.   When Recycling is listed as a Cost, the action must be able to be completed for the cost to
         be paid. …  416.6. "Recycle X from [Zone]." … Such an instruction does not target the
         recycled cards.
135.2.e.5 Power of any Domain is represented by a swirling rainbow symbol. Its shorthand is [A].
163.2.b. Some Power is Universal and can be used to pay for costs of any Domain.
377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition must be
         true in order to activate the ability in question.
402.3.   If legal options are not available for an Activated Ability, it is not legal to activate it.
429.2.   … abilities that add resources resolve immediately …
```

**En réserve, nommées** : (c) une REMISE imprimée sur l'activation elle-même (7 cartes, « *costs 1
less for each…* » — `CostResolver::totalForAbility()` ne lit que des remises externes, et
`CostModifierShape` ignore `ability_activation_cost` : un chantier de coût, pas d'activation) ; (e) un
coût optionnel COMPOSITE d'une déclenchée (5 cartes, « *you may pay 1 and exhaust this* » —
`optionalCostOf()` `:2436-2441` refuse toute liste, même de ressources) ; et les quatre « *Use only
while…* » mal rangés en `restrict_permission` (Renata, Ultrasoft Poro, Xerath, Hungry Wolf — une
GRAMMAIRE à re-ranger, mesurée « plus qu'une ligne » par la 89).

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` ; **Lux/Garen BOUGERA** — Lux
Proving Grounds porte Lux Crownguard (référence depuis la 96 : 12-18, 17 121 pas), l'écart se publie
graine par graine ; **Vi Champion Deck (Vi Destructive) / Jayce Aurora Blue 1 (Garbage Grabber,
Questionable Tome, Hextech Disc)** et **Kai'Sa (Daughter of the Void) / Ornn Poro Attack Force (Fire
Below the Mountain)** 30 parties avant/après ; Last Rites dans cinq listes, Butcher of the Sands
dans les deux Renekton, Assembly Rig dans Rumble, Shadow dans Vex, Matriarch dans Ambessa.

## Ce qui existe, `fichier:ligne`

- `Game/Play/ActivationCost.php:62-82` (trois `case`, docblock `:26-42` : « *disempower ×11 … par
  vacuité d'action* ») ; `RiftboundEffectCompiler::nonStandardCost()` `:4034-4057` (`tryFrom` →
  `activated_cost:{kind}`, puis `paysWithItself()` `:2566-2574` → `:not_self`) ; `activationCost()`
  `:3922-4013` (`:3985-3995` le `domain: null`) ; `activationRestriction()` `:3695-3743` (`purposes`
  `:3703-3708`, `frequency` `:3710-3719`) ;
- `RiftboundActivations::nonStandardCostsPayable()` `:322-349` (`match` exhaustif, `#completable`) ;
- `Game/Action/Empower.php` (441) ; **aucun `Disempower`** ; `Recycle::toMainDeck()` (87/94) ;
  `Player::$trash` (une `Zone`), **aucun énumérateur de Trash** ; `SuspensionStage::BaseCost` (383.3.b,
  un coût de base qui désigne dans la MAIN) ;
- `PaymentSolver::groupsPaying()` `:219-238` (le Power Universal « écarté ») ; `anyPower` (809.1.c.1,
  `.agent/routing.md`, le `detail` de `pay`) ; `CardCost::isRepresentable()` `:145-148` ;
- `Player::$energy`, `$powerPool` (deux entiers/tables, 316.4 le vide) ; `AddAbilities` (429.2) ;
- `Boardgame::SCHEMA_VERSION` = `1.42` (la 100 prend 1.43) ; dernier ADR 0059.

## Spécification — trois tranches, un commit chacune

### T1 — deux coûts non standard (357.2, 442, 416.3)

1. **⚖️ n°1 — `disempower` en coût** : **option A (recommandée)** — `ActivationCost::Disempower` (442),
   une Game Action `Disempower` jumelle d'`Empower`, et la garde de la 402.3 : offerte **seulement si
   la source est Empowered** (la 442.1.a.1 ferait « *nothing* » sinon, et un coût qui ne fait rien
   n'est pas payé — 416.3 lu par analogie), payée avec `self` (`paysWithItself()`), consignée en
   `paidWith: disempower` (357.2, un identifiant de plus dans la liste fermée) ; **option B** — hors
   périmètre : six cartes, une classe qui manque « par vacuité d'action ».
2. **⚖️ n°2 — `recycle N from your trash` en coût** : **option A (recommandée)** — `ActivationCost::
   Recycle` avec son montant (le second de la liste à en porter, après `xp:{n}`), payé par une
   DÉSIGNATION dans le Trash : l'arrêt `BaseCost` (383.3.b) **réemployé** avec une zone Trash
   (`TargetRequirement::$zone` de la 88), `remaining: N` (422.5 lu pour la 416.6), les candidates
   **publiques** (108.2.d, servies aux deux sièges — la première `choice` qui ne se masque pas),
   l'identifiant `choice:{stepIndex}:{instance}`, la politique CPU `first_card_in_hand` (le nom est
   l'aveu, le comportement est « la première ») ; offerte seulement si le Trash porte N cartes
   (416.3, 402.3) ; « *a unit from your trash* » (Assembly Rig) filtre les candidates ; `[Equip]` (Last
   Rites, 821.1.c.6) passe par `totalForAbility()` et paie de même ; **option B** — la Base seule,
   sans désigner : la 416.6 dit que le joueur choisit.

### T2 — le Power sans domaine (135.2.e.5, 163.2.b)

3. **⚖️ n°3 — `[A]` dans un coût d'activation** : **option A (recommandée)** — `ActivationCosts` gagne
   `anyPower: n`, payé par n'importe quel domaine par le chemin de la 809.1.c.1 (`PaymentSolver` sait
   déjà couvrir un Power « *of any Domain* » : c'est le surcoût de Deflect), servi dans `pay.detail.
   anyPower` comme aujourd'hui, offert seulement si le pool couvre ; le coût OPTIONNEL à `[A]` de
   Power Nexus (« *you may pay [A][A][A][A]* », un composite) reste en réserve ; **option B** — hors
   périmètre : le chemin de paiement existe, il manque le champ.

### T3 — l'usage fléché (377.2.b, 429.2) — schéma 1.44

4. **⚖️ n°4 — « *Use only to play spells* »** : **option A (recommandée)** — le Rune Pool gagne des
   **POCHES fléchées** à côté de l'Energy et du Power libres : `{energy, power, purpose}` où `purpose`
   est un vocabulaire fermé (`play: [cardTypes]`, `activate_ability: [cardTypes]`) ; un paiement
   consomme d'abord la poche dont l'usage correspond (le joueur ne choisit pas — une poche fléchée
   qui resterait pendant qu'une libre part serait un choix contre lui, 054), la 316.4 vide les poches
   avec le reste, et `pay.detail` sert le reste-à-payer **après** les poches applicables ; **schéma
   1.44**, ADR : « *tout ce que le pool porte est librement dépensable* » ; **option B** — réserve :
   six cartes, dont Lux Crownguard dans les trois Lux et Daughter of the Void — la mesure de référence
   en dépend, et c'est le premier `[Add]` que le corpus flèche.
5. `frequency` (« *once each turn* ») reste refusé par son nom (`use_restriction:frequency` — le
   registre du tour saurait, aucun occupant seul).

### T4 — la mesure

6. Coverage avant/après, somme close des 22 (entrantes attendues : les 6 de (a) si l'effet compile,
   les 5 de (a′), les 5 de (b), les 6 de (d) ; chaque second obstacle nommé) ; **Lux/Garen avant/après,
   graine par graine** ; **Vi / Jayce** et **Kai'Sa / Ornn** avant/après ; tests : Hextech Disc
   n'est offerte qu'Empowered et la désempouvoire en payant ; Vi Destructive demande UNE carte du
   Trash, la recycle, gagne +1 ; Garbage Grabber n'est pas offerte à deux cartes de Trash ; Butcher
   paie `[A][A]` avec deux runes de domaines différents ; Lux Crownguard ajoute 2 Energy qu'une unité
   ne peut pas payer et qu'un sort paie d'abord.
7. Documentation : ce dossier ; l'ADR 1.44 ; `.agent/database.md` (une ligne) ; `.agent/routing.md`
   (`paidWith` gagne `disempower` et `recycle:{n}` ; `pay.detail` et les poches — une phrase) ;
   `.agent/moteur.md` (« l'XP est la QUATRIÈME forme » devient six ; `#lannulation-suit-la-ressource`
   : une poche fléchée s'annule comme le reste) ; `.agent/plateau.md#refonte-chaine-et-trash` (Vi
   Destructive et Last Rites sont SERVIS : la spécification part du servi) ; `make rules-index` ;
   `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 22, schéma 1.44 avec son ADR, Lux/Garen et deux paires publiées.

## Hors périmètre — nommé

- **(c) une remise imprimée sur l'activation** (7 cartes) : un chantier de `CostResolver` ;
- **(e) un coût optionnel COMPOSITE** (5 déclenchées, Power Nexus compris) ;
- **les « *Use only while…* » mal rangés** (grammaire, 4 cartes) et `frequency` ;
- **le Power Universal produit par une carte** (163.2.b — aucune ne le produit, `[A]` est un COÛT ici) ;
- tout JS/CSS (le Trash sélectionnable est une remontée de design datée du 2026-09-03 — le moteur
  la SERT désormais, la spécification peut partir de là).
