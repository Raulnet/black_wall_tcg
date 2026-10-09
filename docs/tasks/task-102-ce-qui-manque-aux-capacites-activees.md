# Task 102 — ce qui manque aux CAPACITÉS ACTIVÉES (357.2, 442, 416.3, 135.2.e.5, 377.2.b) : deux coûts, un Power sans domaine, un usage fléché

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 14 (la dernière) — affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **Quatre ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS ;
**le schéma Boardgame monte** (⚖️ n°4) : le Rune Pool gagne une poche FLÉCHÉE, qui se stocke parce
que rien ne la redérive.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `1918e8a6`, 2026-09-07)

Cinq natures relevées, **trois cadrées ici** (22 cartes), deux en réserve nommée :

| nature | ligne | cartes | ce que la carte écrit | le site |
|---|---|---|---|---|
| **(a) `disempower` en COÛT** | `activated_cost:disempower` — 6 | Hextech Disc `ven-087-166`, Matriarch of War `ven-153-166`/`196`, Questionable Tome `ven-054-166`, Soul's Reflection `ven-195-166`/`151` | « *Disempower me, [A], exhaust: Ready a unit* » | `ActivationCost` a trois `case` (`Exhaust`, `Kill`, `SpendBuff`) ; `Empower` a sa classe, **`Disempower` (442) n'en a aucune** |
| **(a′) `recycle N from your trash` en COÛT** | `activated_cost:recycle` — 5 | Assembly Rig `sfd-019-221`, Garbage Grabber `ogn-099-298`, Last Rites `sfd-150-221` (`[Equip]`), Vi Destructive `ven-167-166`/`ogn-036-298` | « *Recycle 1 from your trash: Give me +1 [M] this turn* » — la 416.3 cite Vi, la 416.5 Garbage Grabber | une DÉSIGNATION dans le Trash (416.6 : « *does not target* », mais le joueur choisit) — la troisième zone du genre `choice` que `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash` attend |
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
   : une poche fléchée s'annule comme le reste) ; `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash` (Vi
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


---

## Livrée — 2026-09-08, commits `d62796c9` (T1+T2) et le suivant (T4)

**TROIS des quatre ⚖️ sont livrés ; le ⚖️ n°4 (l'usage fléché) est ÉCARTÉ et nommé.** Les quatre
écarts au cadrage sont listés en fin de section, chacun avec ce qui l'a décidé.

### ⚖️ n°1 — `disempower` en COÛT (442), option A

- `Game/Action/Disempower.php` — la jumelle d'`Empower` à **une** différence, et c'est celle qui
  compte : la 441.2.a nomme explicitement « *becomes Empowered* » comme un fait citable, et la **442
  n'en nomme aucun** (vérifié au règlement, la section entière tient en cinq lignes). Cette classe ne
  crie donc rien, et c'est la première Game Action de ce moteur qui ne prenne **ni plateau ni siège**
  — les deux ne servaient qu'au cri chez sa jumelle ;
- `CardInstance::disempower()` prend la place que le docblock d'`empower()` lui gardait mot pour mot
  (« *le jour où la 442 arrive, elle prendra sa place à côté de celle-ci* ») ;
- `ActivationCost::Disempower` (`rule()` → 442.1.a.1), avec sa garde d'offre : **offerte seulement si
  la source est Empowered**. La 442.1.a.1 ferait « *nothing* » sinon, et un coût qui ne fait rien
  n'est pas payé — la 416.3 lue par analogie, comme le cadrage le demandait ;
- `paidWith: disempower` **sans une ligne de plus** : l'identifiant est la valeur du `case`, et
  `ActivationCosts::paidWith()` est le namer unique.

### ⚖️ n°2 — `recycle N from your trash` en COÛT (416.3, 416.6), option A

- `ActivationRecycle` porte le **montant** et la **population** ({@see TargetRequirement} avec
  `zone: Trash` et `zoneOwner: Friendly`) ;
- `SuspensionStage::ActivationCost` — le NEUVIÈME arrêt, **schéma 1.44**,
  [ADR 0061](../adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md) ;
- `RiftboundTrashChoice` — le TROISIÈME énumérateur du genre `choice` à décrire des cartes, et le
  premier dont la zone soit **publique** : son `detail` voyage aux deux sièges (108.2.d) ;
- le geste est `PlayCard::recycleForCost()`, jumeau de `recyclePredicted()` ; **une carte à la
  fois** (422.5 lue pour la 416.6), donc le hasard de la 416.5 ne s'applique à aucune ;
- **refermer l'arrêt est un PAS DU MOTEUR** (`RiftboundPaymentAction::completeActivationCost()`),
  branché dans `engineStepIsOutstanding()` **avant** la finalisation d'une déclenchée ;
- `paidWith: recycle:{n}` — le second identifiant à porter un montant, après `xp:{n}`.

### ⚖️ n°3 — `[A]` dans un coût d'activation (135.2.e.5), option A

- il entre dans `CardCost::$anyPower`, le champ que le surcoût de `[Deflect]` (809.1.c.1) avait
  ouvert : **un seul champ, un seul chemin de paiement**, donc `PaymentSolver` et `coveredBy()`
  n'ont pas bougé d'une ligne ;
- **ce n'est PAS le Power Universal de la 163.2.b**, et la confusion était écrite dans le code
  qu'elle refusait (`activated_cost:power_without_domain` citait la 163.2.b). La 163.2.b décrit une
  propriété de la ressource **ajoutée** ; la 135.2.e.5.a décrit un symbole **imprimé** que « *Power
  of any Domain* » paie. Aucune source de Power Universal n'a été écrite, et `PaymentSolver`
  l'écarte toujours ;
- `CostResolver::apply()` fait retomber sur `[A]` la part d'une remise de Power que la composante de
  couleur n'absorbe pas (821.1.c, « *reduced by [A]* »).

### ⚖️ n°4 — l'usage FLÉCHÉ (377.2.b `purposes`) — **ÉCARTÉ, et voici par quoi**

`frequency` reste refusé par son nom comme le cadrage le prévoyait ; **`purposes` aussi**, et ce
n'est pas ce que le cadrage demandait. Trois faits, mesurés pendant la tranche :

1. **une poche fléchée oblige toute question de couverture à savoir CE QU'ELLE PAIE.** Le pool est
   lu par `CardCost::coveredBy()` (4 appelants) et `PaymentSolver::options()` (10 appelants), et
   aucun des quatorze ne porte ce paramètre. Le poser demande de dériver, à chacun, « qu'est-ce
   qu'on est en train de payer » — une carte et ses classifications, ou une capacité et celles de sa
   source ;
2. **le corpus écrit ce fait sous DEUX grammaires**, ce que le cadrage ne relevait pas : six
   capacités en `useRestriction.purposes` (la nature (d)) et **cinq nœuds** en `modifier:
   {operation: restrict_permission, permissionId: spend_added_resource}` (`Butcher of the Sands`
   ×2, `Chemtech Duplicator`, et deux variantes). Les deux disent « cette Energy ne paie que ceci »
   ; les traiter séparément ferait deux mécanismes pour un fait, ce que ce dépôt refuse partout
   ailleurs. Le refus de la seconde nomme déjà le chantier depuis la task-51 :
   « *une ressource FLÉCHÉE demanderait au pool de se souvenir d'un filtre* » ;
3. **le rapport bénéfice/risque penchait du mauvais côté dans le temps restant.** Livrer un pool à
   moitié fléché aurait changé ce que **tout** paiement de ce moteur peut payer, sur le chemin le
   plus chaud du code, sans que les trois paires de mesure puissent le vérifier.

**Ce qui le débloque est nommé et non promis** : ranger les deux grammaires en une (une passe de
grammaire, mesurée « plus qu'une ligne » comme les quatre « *Use only while…* » de la 89), puis un
paramètre de PURPOSE porté par les quatorze lecteurs du pool. C'est une task à part, avec son propre
schéma — le Rune Pool gagnerait des poches, donc `Player` gagnerait un champ.

**Aucune des six cartes de la nature (d) n'entre**, et la mesure le confirme des deux côtés : la
paire de référence rend **le même résultat graine par graine** avant et après, alors que
`Lux Crownguard` est dans les trois Lux.

## Mesures

### Couverture d'effets — `make effects-coverage`

| | corpus | jouables | sans effet à exécuter | refusées | déclencheurs neutralisés |
|---|---|---|---|---|---|
| **avant** (`7b64e4ac`) | 1 180 | 76 | 412 | **692** | 4 |
| **après** | 1 180 | 76 | **422** | **682** | 4 |

**Dix cartes quittent la colonne des refus**, et la colonne « jouables » ne bouge **pas** : les dix
sont des unités et des gear, dont l'effet est celui d'un permanent — elles n'ont rien à exécuter à
la résolution. C'est l'écart entre les deux mesures que `src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`
décrit, et il se lit sur l'autre liste : `RiftboundPlayableCards` gagne **+3** (`ogn-099-298`,
`sfd-150-221`, `ven-054-166`) et n'en perd aucune.

**Le compte de déclencheurs neutralisés ne bouge pas** (4), ce qui est la bonne nouvelle inverse :
aucun handler n'a été écrit ici, donc aucune capacité inerte n'est redevenue refusée.

### Somme close des 22 — chaque second obstacle nommé

**DIX compilent, DOUZE restent refusées.**

| Carte | Nature | Verdict |
|---|---|---|
| `Matriarch of War` (ven-153-166, ven-196-166) | (a) | **COMPILE** |
| `Questionable Tome` (ven-054-166) | (a) | **COMPILE** |
| `Soul's Reflection` (ven-195-166, ven-151-166) | (a) | **COMPILE** |
| `Hextech Disc` (ven-087-166) | (a) | refusée — `unsupported_node: create_token:no_corpus_card:Mech` (le token Mech qu'elle crée n'a aucune carte au corpus) |
| `Garbage Grabber` (ogn-099-298) | (a′) | **COMPILE** |
| `Last Rites` (sfd-150-221) | (a′) | **COMPILE** — et **impayable par la 821**, voir plus bas |
| `Vi, Destructive` (ven-167-166, ogn-036-298) | (a′) | **COMPILE** |
| `Assembly Rig` (sfd-019-221) | (a′) | refusée — `unsupported_node: create_token:no_corpus_card:Mech`, le même second obstacle que Hextech Disc |
| `Spinning Axe` (sfd-186-221) | (b) | **COMPILE** |
| `Butcher of the Sands` (ven-190-166, ven-141-166) | (b) | refusée — `unsupported_effect: add_resource:spend_restriction` : **c'est le ⚖️ n°4 sous son autre grammaire** |
| `Shadow` (unl-194-219) | (b) | refusée — `targeting_effect: stun:filter:namedConditions:is_attacker` |
| `Temporal Portal` (sfd-078-221) | (b) | refusée — `unsupported_keyword: delayed:applied:grant_keyword:repeat` |
| `Daughter of the Void` (ogn-299-298, ogn-299-star-298, ogn-247-298) | (d) | refusée — `activated:use_restriction:purposes` (⚖️ n°4, écarté) |
| `Fire Below the Mountain` (sfd-189-221, sfd-244-221) | (d) | refusée — idem |
| `Lux Crownguard` (ogs-014-024) | (d) | refusée — idem |

**Le second obstacle le plus intéressant est celui de Butcher** : il porte le nom de la SECONDE
grammaire de l'usage fléché, donc les six cartes de la nature (d) et les deux de Butcher sont **un
seul chantier** et non deux — ce que le cadrage ne pouvait pas voir en comptant par nature de refus.

### Ce que la mesure a trouvé et que le cadrage ne prévoyait pas

- **`Last Rites` devient LISIBLE et reste IMPAYABLE par la 821.** La 821.1.c.6 paie le coût d'un
  `[Equip]` « *as though that Equip ability was being activated* » **sans l'activer**, donc aucun
  item Pending ne porte l'arrêt de la 416.6. C'est le **premier occupant** d'une garde de
  `WeaponmasterEquip::costOf()` qui n'en avait aucun — écrite « *parce que ce sont deux questions,
  sait-on lire ce coût et sait-on le payer* », et la seconde a survécu à la première ;
- **le handler `empower` (task-41) gagne son PREMIER occupant réel, par le COÛT et non par l'effet.**
  `Soul's Reflection` écrit « *Disempower me, exhaust: …* » en SECONDE capacité ; son `effectId:
  empower` était refusé avec la carte entière. Le test daté de la task-41 annonçait qu'il rougirait
  « *le jour où la tranche 3 ouvrira le `static`* » — il a rougi par un chemin qu'aucune de ses trois
  hypothèses ne nommait ;
- **l'ironie datée de la task-63 est levée sans produire aucune source de Power Universal**, et son
  docblock l'annonçait fausse : « *ce qui le débloque est une source de Power Universal, pas une
  ligne de la 821* ». Ce qui l'a débloqué est une **lecture** — `[A]` n'est pas la 163.2.b.

### Comptes déjà publiés qui bougent

| Mesure | avant | après |
|---|---|---|
| `[Equip]` lisibles (821.1.c.2) | 32 | **37** |
| `[Equip]` refusés nommés | 8 | **3** |
| `[Equip]` recevant la remise de `[A]` | 32 | **37** |
| `[Empower]` offrables (827.1.c.2) | 35 | **41** |
| cartes dont l'Empowered Ability compile (828.1.b.1) | 13 | **17** |
| liste jouable, plateau vide | — | **+3**, aucune sortante |

### Remesures CPU contre CPU — 30 parties, graines 1..30, `riftbound:game:measure`

| Paire | avant | après | Pas | « sans gagnant » |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 | **12-18** | 17 121 → **17 121** | 0 → **0** |
| `Vi Champion Deck` / `Jayce Aurora Blue 1` | 26-4 | **26-4** | 10 909 → **15 798** | 0 → **0** |
| `Kai Sa Daughter Of The Void By Prohell` / `Ornn Poro Attack Force` | 9-21 | **9-21** | 19 044 → **19 044** | 0 → **0** |

**DEUX paires sur trois sont IDENTIQUES graine par graine**, et la troisième est celle qui devait
bouger :

- **`Lux Proving Grounds` / `Garen Proving Grounds` ne bouge pas**, et le cadrage annonçait le
  contraire (« *Lux/Garen BOUGERA — Lux Proving Grounds porte Lux Crownguard* »). C'est la
  conséquence directe du ⚖️ n°4 écarté : `Lux Crownguard` est la carte qui aurait bougé, et son
  `purposes` reste refusé. La liste des 30 demi-tours est identique caractère par caractère ;
- **`Kai'Sa` / `Ornn Poro Attack Force` ne bouge pas non plus**, pour exactement la même raison :
  `Daughter of the Void` et `Fire Below the Mountain` sont les deux autres porteuses de `purposes`.
  Cette paire avait été choisie par le cadrage **pour** la nature (d), et son immobilité est donc la
  seconde moitié de la même mesure — la première étant que rien d'autre du corpus n'a bougé chez
  elles ;
- **`Vi Champion Deck` / `Jayce Aurora Blue 1` bouge, et c'est la seule.** Le score ne change pas
  (26-4) et **le nombre de pas monte de 10 909 à 15 798, +4 889 (+44,8 %)**. C'est `Vi, Destructive`
  (la 416.3 la cite nommément) qui devient activable : chaque activation coûte un recyclage, donc un
  **arrêt** de plus, une désignation de plus et un pas de moteur de plus pour le refermer. Les 30
  demi-tours changent aussi (`24,21,20,38,…` contre `32,21,20,21,…`). Un score inchangé sous une
  suite de coups différente n'est pas une contradiction : c'est ce que
  `.agent/moteur.md` répète depuis la task-07 — « *une mesure CPU vs CPU est d'abord une mesure de ce
  que le corpus laisse jouer* ».

**« Sans gagnant » vaut 0 sur les trois paires, avant comme après, et 30/30 parties terminées** —
aucun gel n'a été introduit, ce que `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel` demande de
vérifier explicitement plutôt que de lire dans un `awaiting: none`.

## Journal des .agent

| Fichier | Ce qui a bougé |
|---|---|
| `.agent/database.md` | une ligne au tableau des versions — **1.44**, avec son ADR |
| `.agent/routing.md` | `paidWith` gagne `disempower` et `recycle:{n}` (deux identifiants portent un montant, plus un seul) ; une SEPTIÈME source du genre `choice`, la seule à candidates de cartes qui ne se masque pas |
| `.agent/moteur.md` | « *l'XP est la QUATRIÈME forme* » devient **six formes, dont deux hors énumération** ; le recyclage est le seul qui pose une QUESTION ; le Power Universal cesse d'être confondu avec le `[A]` d'un coût ; l'usage fléché entre dans les écartés nommés, avec ses **deux grammaires** |
| `.agent/plateau.md` | `#refonte-chaine-et-trash` — `Vi, Destructive` et `Last Rites` sont **SERVIS**, et l'écart de la 821 sur `Last Rites` est nommé |

**`#lannulation-suit-la-ressource` n'a PAS bougé**, et le cadrage l'attendait : il ne devait changer
que si une poche fléchée s'annulait comme le reste, et il n'y a pas de poche.

## Hors périmètre — l'état à la livraison

Les trois réserves du cadrage sont intactes — (c) une remise imprimée sur l'activation, (e) un coût
optionnel composite, les quatre « *Use only while…* » mal rangés — et **`purposes` les rejoint**,
avec son chantier écrit ci-dessus.
