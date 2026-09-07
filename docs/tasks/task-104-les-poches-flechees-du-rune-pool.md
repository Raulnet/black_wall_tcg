# Task 104 — les POCHES FLÉCHÉES du Rune Pool (377.2.b, 429.1, 316.3) : « *Use only to play spells* », sous ses DEUX grammaires — schéma 1.45

**Cadrée le 2026-09-08, plan 15 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Trois ⚖️, recommandations = options A, À CONFIRMER par Raulnet
avant le lancement.** Zéro JS/CSS. **Schéma Boardgame 1.45 avec son ADR** : le Rune Pool porte
aujourd'hui de l'Energy et du Power librement dépensables, et une poche dont l'usage est borné est
une VALEUR de plus que rien ne redérive (« *tout ce que le pool porte est librement dépensable* »
est la phrase qu'un payload 1.44 signifie).

## Le fait — c'est le ⚖️ n°4 de la task-102, ÉCARTÉ par l'agent avec motif

La task-102 (`ffad6b13`) a livré trois de ses quatre ⚖️ et **écarté le quatrième** en le nommant
(`docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` § « ⚖️ n°4 — ÉCARTÉ »,
`.agent/moteur.md` § « l'usage FLÉCHÉ d'une ressource ajoutée ») : une poche fléchée oblige toute
question de couverture à savoir **ce qu'elle paie**, un paramètre qu'aucun des dix appelants de
`PaymentSolver::options()` ni des quatre de `CardCost::coveredBy()` ne porte — et le corpus écrit le
même fait sous **deux grammaires** que le cadrage de la 102 ne relevait pas. Raulnet a tranché le
2026-09-08 : une task à part, pas un renvoi.

**Douze cartes, deux grammaires, un fait** (`var/mechanics-backlog-riftbound.md`, `main` `ffad6b13`) :

| grammaire | refus | cartes | ce que la carte écrit |
|---|---|---|---|
| **(a) une restriction d'USAGE sur l'`[Add]`** | `unsupported_ability:activated:use_restriction:purposes` — 6 | Daughter of the Void `ogn-299-298`/`299★`/`ogn-247-298` (Kai'Sa), Fire Below the Mountain `sfd-189-221`/`sfd-244-221` (Ornn, la Legend du 37e deck), Lux Crownguard `ogs-014-024` | « *[Add] [C]. Use only to play spells* », « *Use only to play gear or use gear abilities* » — `useRestriction.purposes: [{action: play \| activate_ability, cardTypes: […]}]` |
| **(b) une restriction de DÉPENSE sur la ressource ajoutée** | `unsupported_effect:add_resource:spend_restriction` — 6 | Butcher of the Sands `ven-190-166`/`ven-141-166`, Lux Crownguard `ven-sp6-006`, Scorn of the Moon `unl-197-219`/`unl-234-219`/`234★` | « *[Add] 2. Spend this Energy only to play units or activated abilities of units* », « *Spend this Energy only during showdowns* » — `modifier: {operation: restrict_permission, permissionId: spend_added_resource}` |

**Lux Crownguard est imprimée DEUX fois avec les deux grammaires** (`ogs-014-024` « *Use only to* »,
`ven-sp6-006` « *Spend this Energy only to* ») pour un texte de même sens — la preuve que la
différence est d'écriture et non de règle. Et **Scorn of the Moon** ajoute une TROISIÈME forme de
borne : un MOMENT (« *only during showdowns* », 308) et non une action.

```
377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition must
         be true in order to activate the ability in question.
429.1.   Adding is the action of putting resources into a player's Rune Pool.
316.3.   1. Each player's Rune Pool empties. Any unspent Energy and Power are lost.
054.     (Can't beats Can) — la doctrine qui interdit qu'une poche libre parte pendant qu'une
         fléchée reste : ce serait un choix fait CONTRE le joueur.
```

**Ce que la 377.2.b ne dit PAS** : elle borne l'ACTIVATION (« *that condition must be true in order
to activate* »), or « *Use only to play spells* » borne la DÉPENSE — la ressource est déjà ajoutée
quand la question se pose. C'est le texte de rappel des cartes qui le dit (« *Abilities that add
resources can't be reacted to* », 429.2), et c'est ce qui fait de la poche un état du Pool et non
une garde de l'offre. Le règlement n'a **aucune règle numérotée** pour une ressource à usage
borné : la borne est du **texte de carte** (002, « *Card text supersedes rules text* »).

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement (76/422/682 le 2026-09-08) ; `make mechanics-backlog` ;
**Lux Proving Grounds / Garen Proving Grounds (12-18, 17 121 pas — Lux Crownguard est dans les
trois Lux, la référence BOUGERA)** ; **Kai'Sa Daughter Of The Void By Prohell / Ornn Poro Attack
Force** (Daughter of the Void) ; **Ornn Fire Below The Mountain / Zed Champion Deck** (22-8,
15 116 pas — la Legend flèche ses runes vers les gears, c'est le deck du guide) ; Butcher et Scorn
of the Moon : chercher une liste qui les porte, sinon le dire.

## Ce qui existe, `fichier:ligne`

- `Game/Player.php:38-118` — `$energy`, le Power par domaine, `spend…()`, et la remise à zéro de la
  316.3 (`:118`) ; **aucune notion d'usage** ;
- `Game/Play/PaymentSolver.php` — `options()` (dix appelants) ; `Game/Play/CardCost.php` —
  `coveredBy()` (quatre appelants) ; `Game/Play/AddAbility.php` `#encore-la` — `stillInPool()`, la
  garde de l'annulation (`.agent/moteur.md#lannulation-suit-la-ressource`) ;
- `Service/GameSetup/RiftboundEffectCompiler.php` — `activationRestriction()` :3695-3743 (lit
  `purposes` et REFUSE), `add_resource` :3922-4013 (`domain: null` :3985-3995 ; le
  `spend_restriction` refusé par son nom) ;
- `Service/GameSetup/RiftboundPaymentAction.php`, `RiftboundPlayCardAction.php` — les `add:*` de la
  444.2.c, et le reste-à-payer servi dans `pay.detail` (`.agent/routing.md`, `{energy, power}` +
  `paidWith[]` + `anyPower`) ;
- `Boardgame::SCHEMA_VERSION` = `1.44` (ADR 0061) ; `docs/adr/0000-format-des-adr.md` ;
- `Ast/Grammar/` — les deux nœuds : `useRestriction.purposes` (task-29 tranche 2,
  `RiftboundUseRestrictionTest`) et `restrict_permission: spend_added_resource` ;
  `Resources/Schema/CardAst.schema.json`.

## Spécification — trois tranches, un commit chacune

### T1 — UNE représentation pour deux grammaires (CardAst)

1. **⚖️ n°1 — où se range le fait** : **option A (recommandée)** — la grammaire **normalise** la
   forme (b) vers la forme (a) : un `modifier: restrict_permission: spend_added_resource` accolé à
   un `add_resource` devient un `useRestriction.purposes` sur la capacité qui ajoute, avec le même
   vocabulaire fermé — c'est la doctrine de l'ADR 0047 (« *la définition l'emporte sur la forme* »)
   et la preuve est `Lux Crownguard`, imprimée deux fois pour un même sens. **Le vocabulaire gagne
   une troisième borne**, `window: showdown` (Scorn of the Moon, 308), à côté de `action` et
   `cardTypes`. Schéma CardAst monte (2.161), ADR, `make ast-report` avant/après, diff du corpus
   canonisé (`docs/CARDAST.md`) ; **option B** — le compilateur lit les deux grammaires : deux
   lecteurs pour un fait, et le jour où un set écrit une troisième forme il en faut un troisième.

### T2 — la poche (Boardgame 1.45)

2. **⚖️ n°2 — la forme de la poche** : **option A (recommandée)** — `Player` gagne `pockets[]`, chacune
   `{energy, power: {domaine: n}, anyPower, purpose: {action?, cardTypes?, window?}}` ; un `[Add]`
   fléché écrit dans une poche, un `[Add]` libre dans le pool comme aujourd'hui ; **la 316.3 vide
   les poches avec le reste** ; `AddAbility::stillInPool()` lit la poche de sa capacité (l'annulation
   suit la ressource, `#lannulation-suit-la-ressource`) ; la relecture d'un `purpose` inconnu **LÈVE**
   (`from()`) ; **schéma 1.45**, ADR : « *un payload 1.44 signifie que tout ce que le pool porte est
   librement dépensable* » ; **option B** — une poche par CARTE source plutôt que par usage : plus
   de clefs pour la même question.
3. **⚖️ n°3 — qui consomme, et dans quel ordre** : **option A (recommandée)** — `PaymentSolver` et
   `CardCost::coveredBy()` gagnent un paramètre **`Payable`** (l'action payée : `play` d'une carte de
   types T, `activate_ability` d'une source de types T, la fenêtre courante) ; une couverture
   consomme **d'abord** les poches dont le `purpose` admet ce paiement, puis le pool libre — le
   joueur ne choisit pas (054 : une poche fléchée qui resterait pendant qu'une libre part serait un
   choix contre lui) ; une poche qui n'admet pas le paiement n'est **pas comptée** dans `pay.detail`
   (le reste-à-payer est servi APRÈS les poches applicables, et `awaiting.detail` ne fabrique aucun
   nombre) ; les quatorze appelants reçoivent le `Payable` que chacun connaît déjà (une carte, une
   capacité, la fenêtre) ; **option B** — demander au joueur quelle poche il tape : une attente de
   plus pour une question sans occupant.
4. **Ce que la projection sert** : `seats[i].pool` (ou la clef existante) gagne `pockets[]` avec leur
   `purpose` en identifiants (jamais une phrase), aux DEUX sièges (166.3, le pool est public).
   **Aucun pixel ne les rend** — une remontée dans `.agent/plateau.md#rangee-runes` (la case des
   compteurs ne connaît qu'Energy et Power).

### T3 — la mesure

5. Coverage avant/après, somme close des 12 (entrantes attendues : les 6 de (a), les 6 de (b) si
   rien ne bute au-dessus — Butcher est aussi `[Reaction]` à coût `[A][A]` + exhaust, entré par la
   102 T2), tests : Lux Crownguard ajoute 2 Energy qu'une **unité** ne peut pas payer et qu'un sort
   paie **d'abord** ; Fire Below the Mountain paie un gear ET une capacité de gear, jamais un sort ;
   Scorn of the Moon ne paie rien hors Showdown et sa poche tombe à la 316.3 ; une poche s'annule par
   `add:takeback:` tant qu'elle est entière ; un snapshot 1.44 se relit avec zéro poche.
6. **Lux/Garen avant/après graine par graine** (la référence bouge, publiée telle quelle), Kai'Sa /
   Ornn, Ornn Fire Below The Mountain / Zed — 30 parties chacune, 0 « sans gagnant ».
7. Documentation : ce dossier ; l'ADR 1.45 ; `.agent/database.md` (une ligne au tableau) ;
   `.agent/routing.md` (`pay.detail` et les poches — une phrase ; `seats[i].pool.pockets`) ;
   `.agent/moteur.md` (le paragraphe « l'usage FLÉCHÉ » réécrit au présent, `#lannulation-suit-la-
   ressource` : une poche s'annule comme le reste) ; `.agent/plateau.md#rangee-runes` (la remontée) ;
   `docs/CARDAST.md` si le schéma CardAst monte ; `make rules-index` ; `make measures-index` ;
   `make adr-index`.

### Mesures de fin

Coverage avant/après, somme close 12, schémas 1.45 (Boardgame) et 2.161 (CardAst) avec leurs ADR,
Lux/Garen et deux paires publiées.

## Hors périmètre — nommé

- **`frequency`** (« *once each turn* », `use_restriction:frequency`) — le registre du tour saurait,
  aucun occupant seul ;
- **le Power Universal produit par une carte** (163.2.b) : `[A]` est un COÛT dans ce corpus, aucune
  carte n'en produit ;
- **une poche qui survit au tour** : la 316.3 vide tout, et aucune carte n'écrit « *until end of
  your next turn* » sur un `[Add]` ;
- tout JS/CSS (les poches sont servies, pas dessinées).
