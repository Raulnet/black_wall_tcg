# Task 138 — l'INSTANCE du fait portée jusqu'à la résolution (411.1, 359.3.e.14, 383.4) : « *a player … **they** may* », « *… to ready **it*** », « *lose control of **that** unit at end of turn* » — huit cartes, UN schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-16, plan 22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre les 4 dossiers », les recommandations en A).** Zéro JS/CSS. **Un schéma de
partie monte, 1.52, AVEC son ADR 0073 écrit dans la task** : ce que le fait ÉTAIT — quel siège l'a
produit, quel objet il nommait — ne survit pas à la détection, et trois familles de cartes le lisent
à la RÉSOLUTION.

## Le fait — trois refus nommés par trois tasks, une seule absence

| Refus | Cartes | Ce que la carte lit à la résolution | Qui l'a nommé |
|---|---|---|---|
| `unsupported_trigger:role:any_player` (4/4) | `Abandoned Hall` (unl-205-219), `Star Spring` (unl-215-219), `The Dreaming Tree` (ogn-292-298), `Valley of Idols` (unl-218-219) — quatre Battlefields | « *When a player plays a spell, **they** may give a unit **they control here** +1 [M]* » : le SIÈGE du fait (411.1), qui n'est pas le contrôleur du lieu (190.2) ; `Valley of Idols` lit en plus l'INSTANCE du fait (« *pay [1] to [Buff] **it*** », `event_param: card`) | task-137, ⚖️ n°1 arrêté — `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#un-fait-de-nimporte-quel-siege` |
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

## Mesures

**Livrée le 2026-09-16**, en deux tranches, sur la branche `worktree-agent-task-138` (base
`bb7798ec`). Les deux ⚖️ sont tranchés en **option A**, comme le cadrage l'annonçait.

<a id="couverture-138"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
docker compose exec -T php php bin/console riftbound:effects:coverage --format=json --output=var/cov.json
```

| | avant (`bb7798ec`) | après | écart |
|---|---|---|---|
| jouables avec effet | 108 | **109** | **+1** |
| exécutables sans effet | 553 | **557** | **+4** |
| **refusées** | **519** | **514** | **−5** |
| déclencheurs neutralisés | 4 | 4 | 0 |

**CINQ entrantes**, et aucune nouvelle refusée :

| Carte | Ce qu'elle lit | Refus d'avant |
|---|---|---|
| `Fiora, Worthy` (sfd-180-221) | l'objet du fait, écrit `target_binding: trigger_subject` | `targeting_effect: ready:determiner:self` |
| `Fiora, Worthy` (sfd-180a-221) | idem — la seconde impression | idem |
| `Mistfall` (ogn-152-298) | l'objet du fait, écrit `event_param: unit` | idem |
| `Valley of Idols` (unl-218-219) | le SIÈGE du fait **et** son objet | `unsupported_trigger: role:any_player` |
| `Hostile Takeover` (sfd-202-221) | l'objet que le SORT a désigné, depuis une retardée | `unsupported_field: delayed:applied:lose_control:binding:outer` |

**Les détails de refus qui ont bougé**, et trois d'entre eux sont des refus qui DESCENDENT d'une
couche plutôt que de disparaître :

| Détail | avant | après |
|---|---|---|
| `unsupported_trigger:role:any_player` | 4 | **0** |
| `targeting_effect:ready:determiner:self` | 4 | **1** |
| `unsupported_field:delayed:applied:lose_control:binding:outer` | 1 | **0** |
| `targeting_effect:optional:banish:determiner:self` | 3 | **0** |
| `unsupported_node:conditional:existence:zone:banishment` | 0 | **3** |
| `targeting_effect:optional:modifier:filter:controllerRef` | 0 | **1** |
| `unsupported_trigger:filter.lacksNamedConditions` | 0 | **1** |
| `unsupported_trigger:ordinal:filtered_subject` | 1 | **2** |

Les trois `optional:banish:determiner:self` sont `Immortal Journey`, `Rebirth` et leur voisine :
leur « *you may banish **it*** » vise l'objet du fait (`event_param: card`), donc elles **lisent
désormais leur pronom** et butent une couche plus bas, sur une condition d'existence dans le
Bannissement.

<a id="somme-close"></a>
### La somme close des HUIT du cadrage

| Carte | Avant | Après |
|---|---|---|
| `Fiora, Worthy` (sfd-180-221) | `targeting_effect: ready:determiner:self` | **ENTRANTE** |
| `Fiora, Worthy` (sfd-180a-221) — la seconde impression, hors des huit nommées | idem | **ENTRANTE** |
| `Mistfall` (ogn-152-298) | idem | **ENTRANTE** |
| `Valley of Idols` (unl-218-219) | `unsupported_trigger: role:any_player` | **ENTRANTE** |
| `Hostile Takeover` (sfd-202-221) | `unsupported_field: delayed:applied:lose_control:binding:outer` | **ENTRANTE** |
| `Abandoned Hall` (unl-205-219) | `unsupported_trigger: role:any_player` | refusée **une couche plus bas** — `targeting_effect: optional:modifier:filter:controllerRef` |
| `Star Spring` (unl-215-219) | idem | refusée **une couche plus bas** — `unsupported_trigger: filter.lacksNamedConditions` |
| `The Dreaming Tree` (ogn-292-298) | idem | refusée **une couche plus bas** — `unsupported_trigger: ordinal:filtered_subject` (task-75) |
| `Guards!` (sfd-154-221) | `targeting_effect: ready:determiner:self` | **inchangée** — voir `#guards` |

**8 = 4 entrées (+ une seconde impression) + 4 refus DÉPLACÉS.** Aucune des quatre qui restent ne
porte plus un refus de ce chantier : `role:any_player` compile, et `ready:determiner:self` ne refuse
plus qu'une carte.

<a id="guards"></a>
### `Guards!` — mesuré, et ce n'est PAS la 132

Le cadrage demandait de trancher par la mesure : « *si « it » est une LIAISON (`binding_128`), c'est
la 132 et pas ce schéma* ». L'artefact dit `{role: target_binding, targetBindingId: "binding_128"}`,
et `binding_128` est posé sur le nœud **`create_token`** du rang précédent — donc c'est bien une
liaison (359.3.e.14) et non un fait.

**Elle ne tombe pourtant pas par le lecteur de rang de la 132**, et pour deux raisons de
structure mesurées dans le code :

1. **`push()` ne retient que le `bindingId` d'une CIBLE** (`target`, `attachTo`) ; celui d'un
   `create_token` vit à la **racine** du nœud, parce qu'un token n'est pas désigné — il est créé ;
2. **même enregistré, le rang ne porterait rien** : la table de la 355.15 est peuplée à l'**étape
   2** par les désignations, et un `create_token` n'y inscrit aucune entrée. L'objet n'existe qu'à
   l'EXÉCUTION, et l'arrêt de la 383.3.a.3 posé au rang suivant (« *you may pay [Order]* ») sépare
   sa création de sa lecture par une reprise — donc l'instance devrait **survivre à une
   suspension**, c'est-à-dire être écrite dans les `choices` de l'item par un chemin qui n'existe
   pas.

Elle garde donc son refus par son nom (`targeting_effect: ready:determiner:self`, désormais son
seul occupant), et ce qui le débloquerait est nommé : **une liaison vers un objet CRÉÉ**, inscrite
dans la table de la 355.15 au moment de l'exécution.

<a id="cpu-138"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30

```bash
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
  --deck1="…" --deck2="…" --runs=30
```

| Paire | | Victoires | Pas | Terminées | Gels |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | avant | 11-19 | 18 369 | 30/30 | 0 |
| | **après** | **11-19** | **18 369** | 30/30 | **0** |
| `Lee Sin Champion Deck` / `Vi Champion Deck` (porte `Mistfall`) | avant | 28-2 | 16 067 | 30/30 | 0 |
| | **après** | **28-2** | **16 144** (+77) | 30/30 | **0** |
| `Fiora Champion Deck` / `Vi Champion Deck` (porte `Fiora, Worthy`, une **Legend**) | avant | 21-9 | 17 662 | 30/30 | 0 |
| | **après** | **21-9** | **17 902** (+240) | 30/30 | **0** |

**La paire de référence est IDENTIQUE au pas près**, et c'est ce qu'on attend : aucune de ses deux
listes ne porte l'une des huit cartes.

**Les deux autres gagnent des PAS sans changer d'ISSUE**, et les pas gagnés sont exactement les
questions que les entrantes posent — un `basecost` ouvert est un pas de moteur, la réponse un
second.

<a id="laveu"></a>
### L'aveu, et il est complet — `declines_optional_costs` décline TOUT

Les deux entrantes que des listes du corpus jouent demandent un coût de base **optionnel**
(383.3.a), et la politique CPU par défaut le décline sans regarder
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :

| Carte | Départs mesurés | Payés | Déclinés |
|---|---|---|---|
| `Mistfall` (ogn-152-298) — paire Lee Sin / Vi | **53** | 0 | **53** |
| `Fiora, Worthy` (sfd-180-221) — paire Fiora / Vi | **9** | 0 | **9** |

```sql
select action_id, decided_by, seat_index, count(*) from session_decisions
where action_id like 'basecost:%' group by 1,2,3 order by 4 desc;
```

Aucun `basecost:pay:` n'est consigné, sur aucune des trois paires. **C'est le MÉCANISME qui est
livré** — la capacité part, la question se pose au bon siège, le paiement viendrait de son pool — et
jamais la décision : ce qu'un siège décide dans une fenêtre est un produit du plan de jeu et des
simulations.

**`Valley of Idols` n'a fourni AUCUN départ**, et c'est mesuré plutôt que supposé : `Vi Champion
Deck` porte **trois** Battlefields pour deux cases (485.4), et sur les 30 parties de la paire aucune
unité n'a été jouée à celle-là — `select count(*) from session_decisions where alternatives::text
like '%unl-218-219%'` rend **0**. Le siège du fait est donc éprouvé par un test et non par une
partie ; ce qui le rendrait observable est un plateau monté à la main, pas un producteur.

<a id="batterie-138"></a>
### La batterie

| Commande | Verdict |
|---|---|
| `make test` | **3 505** tests, 60 593 assertions — OK (3 488 avant, +17 écrits par la task) |
| `make stan` | OK, rien de gelé |
| `make cs-check` | 0 fichier à corriger |
| `make test-suites-check` | chaque test dans exactement une suite (3 505 = somme) |
| `make db-e2e` + `make js-e2e` | **68 passed**, aucun plateau pré-monté n'a bougé |
| `make rules-check` | 94 tests, OK |
| `make check-anchors` | 1 390 références, 0 cassée |
| `make adr-index` | 74 ADR |
| `make measures-index` | 175 ancres résolues, 0 orpheline |

### Écarts au cadrage — nommés

1. **La LÈVE de la relecture porte sur la FORME et non sur l'appartenance au plateau.** Le cadrage
   écrit « *elle LÈVE sur un `eventInstanceId` posé qui ne désigne aucune instance* » ; ce qui est
   écrit refuse une valeur qui **n'est pas un identifiant** (non-chaîne, chaîne vide) et ne demande
   pas au Board s'il connaît l'objet. La raison est une règle : la 359.3.e.14.a fait **ignorer**
   l'instruction quand l'objet référencé a disparu, donc un objet nommé par un fait peut
   légitimement avoir quitté le Board entre le fait et la résolution — une unité tuée dans la
   fenêtre de la 338.1, un token qui cesse d'exister (179). Un contrôle d'appartenance aurait fait
   lever sur un état parfaitement légal, c'est-à-dire cassé des parties réelles.
2. **`Abandoned Hall` et `Star Spring` n'entrent pas**, alors que le cadrage listait un test pour
   chacune. Ce qui leur manque n'est pas le schéma — leur rôle compile — mais une **énumération de
   cibles relative à un AUTRE siège** : « *a unit **they control** here* » décrit une population
   relativement au siège du FAIT (740.1.a), et `RiftboundTargetView::legalFor()` reçoit partout le
   contrôleur de l'item. S'y ajoute la question de la 355.5 contre la 411.1 — qui *choisit* la
   cible, le contrôleur de la capacité ou celui qui accomplit. Les deux gardent un refus par leur
   nom, et `Star Spring` en porte un second (`lacksNamedConditions`, task-80).
3. **`The Dreaming Tree` n'entre pas non plus**, et son refus est celui de la **task-75** :
   `ordinal:filtered_subject` — le registre du tour porte des faits et non les objets tels qu'ils
   étaient. Ce n'est pas un chantier de cette task.
4. **Une TROISIÈME paire CPU a été mesurée** là où le cadrage en demandait deux, parce que la
   seconde (`Lee Sin` / `Vi`) n'exerçait que `Mistfall` : `Fiora Champion Deck` porte `Fiora,
   Worthy` en **Legend**, donc toujours en jeu, et c'est la seule façon d'observer la lecture de
   `trigger_subject` dans une partie réelle.
5. **`sfd-180a-221` est une NEUVIÈME carte** que le cadrage ne nommait pas : c'est la seconde
   impression de `Fiora, Worthy`, refusée sous le même détail et entrée avec elle.
