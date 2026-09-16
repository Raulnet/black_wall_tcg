# Task 138 — l'INSTANCE du fait portée jusqu'à la résolution (411.1, 359.3.e.14, 383.4) : « *a player … **they** may* », « *… to ready **it*** », « *lose control of **that** unit at end of turn* » — huit cartes, UN schéma

**Cadrée le 2026-09-16, plan 22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre les 4 dossiers », les recommandations en A).** Zéro JS/CSS. **Un schéma de
partie monte, 1.52, AVEC son ADR 0073 écrit dans la task** : ce que le fait ÉTAIT — quel siège l'a
produit, quel objet il nommait — ne survit pas à la détection, et trois familles de cartes le lisent
à la RÉSOLUTION.

## Le fait — trois refus nommés par trois tasks, une seule absence

| Refus | Cartes | Ce que la carte lit à la résolution | Qui l'a nommé |
|---|---|---|---|
| `unsupported_trigger:role:any_player` (4/4) | `Abandoned Hall` (unl-205-219), `Star Spring` (unl-215-219), `The Dreaming Tree` (ogn-292-298), `Valley of Idols` (unl-218-219) — quatre Battlefields | « *When a player plays a spell, **they** may give a unit **they control here** +1 [M]* » : le SIÈGE du fait (411.1), qui n'est pas le contrôleur du lieu (190.2) ; `Valley of Idols` lit en plus l'INSTANCE du fait (« *pay [1] to [Buff] **it*** », `event_param: card`) | task-137, ⚖️ n°1 arrêté — `.agent/moteur.md#un-fait-de-nimporte-quel-siege` |
| `targeting_effect:ready:determiner:self` (4/4) | `Fiora, Worthy` (sfd-180-221) — « *When a unit you control becomes [Mighty], you may pay [Order] to ready **it*** » ; `Mistfall` (ogn-152-298) — « *When you buff a friendly unit, you may pay [Body] and exhaust this to ready **it*** » | l'OBJET du fait (`trigger_subject` / `event_param: unit`), un `ready` (415) sur lui après un coût en résolution (83, 126) | task-126 (Mistfall « change de couche »), le relevé du plan 22 |
| | `Guards!` (sfd-154-221) — « *Play a 2 [M] Sand Soldier token. You may pay [Order] to ready **it*** » | l'objet d'un PAS LIÉ (`binding_128`, 359.3.e.14 — le token créé au pas précédent), **pas un fait** : à mesurer, c'est peut-être la 132/127 (une liaison) et non ce schéma | — |
| `unsupported_field:delayed:applied:lose_control:binding:outer` (1) | `Hostile Takeover` (sfd-202-221) — « *Take control of an enemy unit … **Lose control of that unit** and recall it at end of turn* » | une capacité RETARDÉE qui vise l'objet que le SORT a désigné : `DelayedAbility::$boundToInstanceId` (1.39) porte déjà « ce que le déclencheur SURVEILLE », lu par `RiftboundTriggerDetector::delayedFirings()` — « surveillé » n'est pas « visé » | task-130, écart n°2 |

**Ce que les trois ont en commun** : `EmittedEvent` est **drainé à la détection** (`Boardgame`
`#transitoire`), `PendingTrigger::$seatIndex` porte le CONTRÔLEUR (383.3.d en a besoin pour
l'ordre), `EventFacts` est un vocabulaire FERMÉ de six clefs (schéma 1.42, ADR 0059) qui portent des
NOMBRES et jamais une instance ni un siège, et `PendingTrigger` (1.24), `ChainItem` et
`DelayedAbility` (1.38) sont sérialisés. Ce qu'il faut est **ce que la charge utile de la 1.42 a
fait pour les faits chiffrés, appliqué à l'identité du fait**.

## Ce qui existe, `fichier:ligne`

- `Game/Trigger/PendingTrigger.php:53-91` (`$instanceId` = la SOURCE de la capacité, `$seatIndex` =
  son contrôleur, `$facts` = la charge utile 1.42) ; `Game/Chain/ChainItem.php` (`$facts`,
  `$energyPaid`, `$origin`, `#ladresse`) ; `Game/Delayed/DelayedAbility.php:61-116`
  (`$boundToInstanceId` — « *l'objet que « it » désigne* », lu par `delayedFirings()`) ;
- `Game/Trigger/EmittedEvent.php` (`$seatIndex`, `$source`, participants, `$facts`, et depuis la
  135 `$playedFrom` — un champ NON sérialisé, lecteur et écrivain dans le même pas) ;
  `Game/Trigger/EventFact.php` ; `RiftboundTriggerDetector` (`:1106` le rôle comparé au siège du
  fait ; `delayedFirings()`) ; `RiftboundEffectCompiler::MATCHABLE_ROLES` `:279`, `:2090` ;
- `EffectStep::$actorStep` / `performerRole` (97, 107 — « *up to ONE player* », 411.1) ;
  `SuspendedResolution::$seatIndex` (97 — la question posée à l'autre siège) ; le `ResolutionCost`
  nu et à coût (83, 126 — `rescost:accept/decline`, payé des sources 444.2.c du siège qui répond) ;
- `Game/Action/Ready.php` (415), `Buff` (426), `GainControl`/`LoseControl` + `Recall` (130) ;
  `StandardMove::destinationsByInstruction()` (73) ; l'exclusion par rang (132, `Star Spring`
  « *another unit they control here* ») ; l'ordinal au registre (75, `Star Spring` / `The Dreaming
  Tree` « *the first time … each turn* ») ; `chosen` « *with a spell* » = `cause_kind` (98) ;
- `.agent/database.md` (le tableau des versions — la dernière est la **1.51**),
  `docs/adr/0072-…` (le modèle), `docs/adr/README.md` (**le prochain numéro est 0073**).

## Spécification — deux tranches, un commit chacune

### T1 — le schéma, puis les trois lecteurs

1. **⚖️ n°1 — UN schéma pour les trois porteurs, 1.52, avec l'ADR 0073** : **option A** —
   `PendingTrigger` et `ChainItem` gagnent **`eventSeat: ?int`** (le siège qui a produit le fait,
   411.1) et **`eventInstanceId: ?string`** (l'objet que le fait nommait — la source de
   l'`EmittedEvent`, ou le participant que le sujet a retenu, 383.4.a) ; `DelayedAbility` gagne
   **`targetInstanceId: ?string`** (l'objet VISÉ par l'effet retardé, distinct de
   `$boundToInstanceId` qui reste ce que le déclencheur SURVEILLE). Les trois clefs sont
   **ABSENTES** quand rien ne les pose (un fait sans objet, une retardée qui ne vise rien — la
   stance de `facts`), jamais `null` servi ; la relecture ne LÈVE pas sur leur absence (un payload
   1.51 se lit « aucun item ne porte l'identité de son fait », ce qui est EXACT : aucune carte ne
   la lisait) ; **elle LÈVE sur un `eventInstanceId` posé qui ne désigne aucune instance connue**.
   L'ADR porte le raisonnement : « une valeur de plus dans un champ existant monte la version comme
   une clef de plus » (ADR 0023) et « une charge utile identifie le fait comme la 1.42 le chiffre »
   (ADR 0059). `make adr-index`, la ligne du tableau de `.agent/database.md`, « la dernière est la
   1.52 », le docblock de `SCHEMA_VERSION`. **Option B** — deux montées (1.52 pour les items, 1.53
   pour la retardée) : trois champs pour une seule question, un seul ADR.
2. **⚖️ n°2 — l'acteur d'un pas est le siège du fait, et « *it* » est l'objet du fait** : **option
   A** — `MATCHABLE_ROLES` gagne `any_player` (la capacité part pour un fait de N'IMPORTE QUEL
   siège, 383.4) et l'item posé porte `eventSeat` ; `EffectStep::$performerRole` gagne
   `player_of_event` (la forme de la 97, un siège lu sur l'item et non un rang), donc « *they* »,
   « *they control here* » (740.1.a relatif à ce siège), le « *may* » nu ou à coût (83) posé à CE
   siège (`SuspendedResolution::$seatIndex`) et payé de SON pool ; `target.reference {role:
   event_param}` et `{role: target_binding, targetBindingId: trigger_subject}` se lisent sur
   `eventInstanceId` (Fiora, Mistfall, Valley of Idols) — une instance PARTIE entre le fait et la
   résolution fait ignorer l'instruction (359.3.e.6) ; Hostile Takeover : le `lose_control` retardé
   lit `targetInstanceId`, posé à la création de la retardée depuis la table de la 355.15 de
   l'item qui la crée. `each_player` / `self_or_teammate` restent dehors, nommés. **Option B** —
   relire le fait au registre du tour (1.35) : il porte des faits, pas l'identité de CE
   déclenchement, et deux sorts joués le même tour se confondraient.
3. `Guards!` : mesurer — si « *it* » est le token du pas précédent (`binding_128`), c'est une
   LIAISON (359.3.e.14) que la table de la 355.15 porte déjà, et le refus `ready:determiner:self`
   tombe par le lecteur de rang de la 132 sans ce schéma ; sinon refus par son nom.
4. **La politique CPU** : `declines_optional_costs` décline chaque « *may* » (ADR 0065,
   `MechanicsAndDecisionAreDecoupledTest` vert) — l'aveu publié.
5. Tests : Abandoned Hall part pour un sort du siège 0 ET du siège 1, la question posée au siège du
   fait, ses cibles bornées à SES unités ici ; Valley of Idols — le `[1]` payé du pool du siège du
   fait, le Buff sur l'unité du fait, décliné par un CPU ; Star Spring — la première unité non-token
   jouée ici chaque tour PAR CHAQUE siège, « *another unit they control here* » exclut l'unité du
   fait (132) ; The Dreaming Tree — `chosen` avec un sort, une fois par tour par siège ; Fiora — une
   unité devenue Mighty est readied après paiement ; Mistfall — l'unité buffée readied, la source
   exhaustée (126) ; Hostile Takeover — le contrôle revient au propriétaire à l'Ending Step et
   l'unité est rappelée à SA Base, même si le sort n'est plus nulle part ; un payload 1.51 se
   relit ; un `eventInstanceId` inconnu LÈVE.

### T2 — la mesure

6. `make effects-coverage` avant/après (relire l'état réel de `main` — **108/553/519** au cadrage),
   la somme close des huit, le backlog ; **deux paires CPU**, 30 parties, graines 1..30,
   `php -d memory_limit=4G` : Lux/Garen (**11-19, 18 369 pas**) et une paire qui porte l'un des
   quatre Battlefields, Fiora Worthy ou Mistfall ; 0 gel ; le compte de départs par siège et de
   « *may* » déclinés. **`make db-e2e` dans la batterie** (85, 86, 128, 133 : un geste de plus,
   graine inchangée, si un plateau bouge).
7. Documentation : ce dossier ; l'ADR 0073 ; `.agent/database.md` ; `.agent/moteur.md` —
   `#un-fait-de-nimporte-quel-siege` réécrit au présent, `#le-sujet-est-un-objet` (le tableau des
   rôles gagne `any_player`), `#choisir-un-joueur` (l'acteur = le siège du fait), `#le-controle-qui-change`
   (Hostile Takeover entre), `#la-charge-utile-dun-fait` (l'IDENTITÉ à côté des NOMBRES) ;
   `.agent/routing.md` si `chain.items[]` sert les champs ; `make measures-index`, `make adr-index`,
   `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **`each_player` / `self_or_teammate`** (un lot par siège, l'alliance) ; **`for_each`** (4 sorts) ;
- **le `[Hidden]` d'Hostile Takeover** — jouable normalement (ADR 0006), et cachable depuis la 134 ;
- **une politique CPU qui accepte** — ADR 0065 ; **la porte navigateur d'un `rescost:`** —
  consignée (133).
