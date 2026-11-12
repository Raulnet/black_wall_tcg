# Phase 3 — E4 : le découpage proposé, à valider avant le premier cadrage

*Préparé le 2026-11-14 (Raulnet : « *On peut déjà commencer à cadrer l'étape 4* »), pendant la 4.3 de E3. Ce fichier
n'est ni une task ni le README : c'est la **proposition de découpage** de l'étape, posée pour que Raulnet la valide ou
la corrige, après quoi chaque ligne devient une fiche cadrée dans ce dossier, au grain de
l'[ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) (un contrat ou un service par task,
numérotée dans sa vague), dans l'ordre dit ici. Il se périme le jour où la dernière task de E4 est cadrée — on le
remplace alors par une ligne du README qui dit « découpée le … ». Rien ici n'est tranché : les ⚖️ portent une
recommandation, Raulnet confirme ou tranche autrement.*

> **Validé le 2026-11-13** ([ADR 0176](../../../adr/0176-le-decoupage-de-e4-est-valide-sur-ses-recommandations.md)) : le découpage A → F et les neuf ⚖️ sur leur recommandation (Raulnet : « *Ok pour le cadrage E4, tu peux écrire les fiches* »). **Cadré le même jour** : trente-deux fiches (`1.1` → `5.4`), listées dans le [README](README.md). Le texte ci-dessous est celui de la proposition, inchangé.

<a id="ce-que-e4-doit-livrer"></a>
## Ce que E4 doit livrer, mot pour mot

La roadmap (case 4) : « *portefeuille, réservations, liens et horizon, frein à l'oscillation, composition du tour
(§3.3, §5)* ». La guideline §14 : « *Plans : le portefeuille, les réservations, les liens et l'horizon, le frein, la
composition du tour* ».

§3.3 — « *Trois niveaux : le **catalogue** statique (les Plays du Playbook) ; le **portefeuille** dynamique, où chaque
plan a un **rôle** parmi quatre valeurs fermées (principal / variante / défense / repli, sans plafond par rôle) et une
**viabilité** en quatre classes (viable / menacé / endommagé / caduc) ; les **Plays en cours** avec un statut (actif /
suspendu / abandonné / terminé). Les rôles sont attribués par le Playbook selon le matchup à la mise en place, puis
réattribués en partie ; les préconditions sont revalidées à chaque événement et à la reprise d'un Play suspendu. Le prior
du Playbook est l'état initial du portefeuille ; le mulligan le compose.* »

« *Plusieurs Plays dans un tour (Q30) : ce qu'un Play consomme se lit dans ses **réservations** ; ce qui n'est pas une
ressource est un **lien nommé** entre Plays, d'exclusion ou d'habilitation. Le tour se compose dans l'ordre des plans
viables, en ajoutant chaque Play disponible qui tient dans le budget restant et n'est pas exclu.* »

« *Frein à l'oscillation (Q18) : une bascule de **plan** exige une **cause-événement nommée** ET que la pression ait
franchi la **classe haute** ; le retour n'est permis que si elle est redescendue à la **classe basse** et que la
condition de reprise est revalidée. La **rigidité du plan** (rigide / souple / flexible, donnée du deck) règle l'écart
entre les deux classes. Changer de Play à l'intérieur d'un plan est libre ; suspendre, réduire la pression puis revenir
est un **détour**, pas une oscillation.* »

§7.3, lecture du portefeuille : « *option alignée sur le principal au-dessus de `θ` → dérouler ; aucune sur le
principal, une sur la variante → promouvoir ; un autre plan au-dessus de `θ`, principal préservé → temporisation ;
aucune option au-dessus de `θ` → situation critique, le repli prend la main, et le coach le dit* » ; étage 2 : « *la
ligne qui sert l'étape suivante du Play actif ou un plan viable ; une ligne qui sert aussi un second plan vaut
davantage* ».

Invariants : **RFT-IA-014** — « *une bascule de plan sans cause-événement nommée est refusée ; un retour sous la classe
haute est refusé* » ; RFT-IA-006 (aucun seuil choisi : `θ`, les classes, la rigidité viennent du Playbook) ;
RFT-IA-009 (un Play non `validated` ou non référencé ne sert jamais) ; RFT-IA-012 (`decided_by` et versions).

<a id="ce-qui-existe"></a>
## Ce qui existe déjà, et que E4 étend au lieu de refaire

- **Le Play v2 porte déjà tout ce que E4 lit** (E2, `Play.schema.json` v2) : `steps[].reservation` (vecteur sur
  `energy`, `power`, `cards`, `might`, ⚖️ E2-5), `links` (`excludes` / `enables`, `PlayLinkKind`), `horizon`,
  `normalLine.keyTurns`, `responses`, `abandonWhen`, `status`, `scope`. **Rien n'est lu en partie** : `PlayLink` vers un
  Play absent n'est pas vérifié (relevé E2), `horizon` et `abandonWhen` ne sont lus par personne.
- **Le Playbook v2** (`DeckPlaybook`, 34 fichiers) porte `plays: []` et sept `deckValues` **toutes en aveu**
  (`not_derived`, ⚖️ E2-7) : `importanceClasses`, `costPriority`, `rigidity`, `theta`, `epsilon`, `riskAttitude`,
  `planPrior`. `PlayRole` existe (`main` / `variant` / `defense` / `fallback` / `unspecified`). L'archétype des 34 est
  `underived`.
- **Le magasin** porte trois Plays communs **`candidate`** (⚖️ E2-3) : `early-pressure` (4 tours, 2 étapes, un
  `excludes` et un `enables`), `first-entrant-punish` (2 tours, 2 étapes, un `excludes`),
  `score-lead-hold-retake` (3 tours, 3 étapes). `PlayStore::servableFor()` ne sert que `validated` / `integrated`
  **et** référencé : sur les 34 decks, **rien n'est servi**, et tous les termes de plan de E3 disent `no_play_served`.
- **E3 a posé le point d'extension** (⚖️ E3-5) : `PlanState` (interface, 2.5) et `ServedPlaysState` (2.8) — les Plays
  servis par l'index, le premier dans l'ordre du Playbook est l'actif ; `ChainView::$activePlay` / `$servedPlays` ;
  `AlignmentStage` (2.16) lit `servedPlays` et compte les Plays qu'une option sert (0 ou 1 avec la clef de la 1.11) ;
  `PositionPhaseReader` lit `portfolio_state` en `no_play_served` ; `InevitabilityReader` a un vote `served_plays` qui ne
  vote qu'en ma faveur ; `HandQualityReader` et `card_status` attendent des Plays. **E4 remplace par insertion**, jamais
  en réécrivant la chaîne.
- **La comparaison** (2.15, 2.16) : la dominance lit les classes d'importance quand elles sont mesurées ; l'étage 3 lit
  `costPriority` sous la forme d'une chaîne de `LineCostDimension` sur l'échelle `cost_priority` alors que le schéma
  promet des `CostDimension` (relevé 2.16) ; `LineCostVector` a six dimensions, `Reservation` quatre : « *deux
  échelles* » dit la 1.14, et c'est le budget `B(S)` de `04-2-2` qui les relie.
- **Le balayage terminal** (3.5, 3.5.1, 3.5.2) a un budget « ce que le tour a » : la 3.5 dit qu'en E4 « *le budget
  devient la réservation du portefeuille* ». Cette proposition **ne le fait pas** : un balayage cherche un point qui
  gagne, aucune réserve ne vaut contre une victoire ; nommé ci-dessous.
- **Le journal est la mémoire** (3.7.1, ADR 0175) : une décision engagée se relit dans `session_decisions`, aucune
  colonne. C'est le modèle de l'état du portefeuille.
- **L'horloge** (3.3, 1.108) : `ModeClock::isOvertime()` / `isExpired()` / `isSuddenDeath()`, que la 2.5 lit déjà pour
  la phase ; c'est contre elle qu'un `horizon` se mesure.
- **Le dériveur** (`RiftboundPlaybookDeriver`, E2 4.2) écrit `plays: []` et sept aveux, avec `derivedFrom`
  (`derivedAt`, `contentFingerprint`, `deriver`, `list`, `values`) : la forme d'une dérivation tracée, pour `planPrior`.

<a id="decoupage-e4"></a>
## Le découpage proposé — six blocs, dans l'ordre des dépendances

<a id="bloc-a-e4"></a>
### A — Le vocabulaire du portefeuille

Des enums et des objets valeur, rien qui décide : `PlanViability` (*viable / menacé / endommagé / caduc*, les quatre
conditions nommées), `PlayProgressStatus` (*actif / suspendu / abandonné / terminé*), `PlanRigidity` (*rigide / souple /
flexible*), `PressureClass` (les classes de `07-5-2` : *nulle / légère / forte / contraignante*, et la lecture « haute /
basse » que le frein en fait), `SwitchCause` (la cause-événement nommée d'une bascule : un événement public du journal,
adverse ou propre, jamais un libre texte), `PlanInProgress` (un plan, son rôle courant, sa viabilité, ses Plays en cours
avec leur statut et leur étape, la condition de reprise d'un Play suspendu), `Portfolio` (la liste ordonnée des plans,
par rôle puis par classe d'importance). Toute lecture `unavailable` avec sa raison tant que le Playbook ne porte pas la
donnée.

<a id="bloc-b-e4"></a>
### B — Les réservations, le budget et les liens

`ReservationLedger` : ce que les étapes à venir du Play actif et les plans viables réservent, par dimension — le
`B(S)` de `04-2-2`, un vecteur sur les quatre dimensions de `Reservation` ; `AffordabilityClass` d'une option
(*abordable / coûteuse / inabordable*) : son vecteur de coût (1.14, six dimensions) rapporté au budget sur les quatre
dimensions communes, **classes et jamais un nombre** ; `PlayLinks` : les exclusions et habilitations lues du Play,
résolues contre le magasin (un lien vers un Play absent est **refusé à la lecture**, relevé E2) ; `PlanHorizon` : un
Play dont l'horizon ne tient pas dans l'horloge est caduc (§5.1, `ModeClock`). Pur, lecteurs seuls.

<a id="bloc-c-e4"></a>
### C — Le portefeuille en partie : le prior, la revalidation, les statuts

`PortfolioPrior` : l'état initial depuis `planPrior` du Playbook (rôles par matchup) et ce que le mulligan en a fait ;
`PortfolioRebuilder` : depuis l'historique public et le journal du siège (les décisions `chain:` et leurs
`detail.portfolio`), l'état courant — les rôles réattribués, les statuts des Plays en cours, les préconditions revalidées
à chaque événement et à la reprise ; `PortfolioState implements PlanState` : ce que l'évaluateur de E3 lit à la place de
`ServedPlaysState`, **par insertion** (⚖️ E3-5) — `servedPlays` devient les Plays des plans viables, `activePlay` le
Play actif du principal, `keyTurnsOf` inchangé ; les termes de E3 qui disaient `no_play_served` deviennent mesurés
quand un plan existe : `portfolio_state`, `inevitability:served_plays` (qui **vote dans les deux sens** désormais,
relevé 2.7), `hand_quality`, `card_status`, `alignment`. Rien n'est stocké hors du journal (ADR 0175, 3.7.1).

<a id="bloc-d-e4"></a>
### D — Le frein à l'oscillation

`PlanSwitch` : la demande de bascule (du plan quitté au plan pris, sa cause, la classe de pression au moment), et
`SwitchGuard` qui l'accepte ou la refuse : refusée sans `SwitchCause`, refusée si la pression n'a pas franchi la classe
haute ; le **retour** refusé si la pression n'est pas redescendue à la classe basse ou si la condition de reprise ne
tient pas (RFT-IA-014) ; l'écart entre les deux classes lu de `rigidity` ; changer de Play **dans** un plan est libre et
dit ; un détour est une suspension avec condition de reprise, nommé dans la trace. Le refus est une **raison dans la
trace**, jamais une exception.

<a id="bloc-e-e4"></a>
### E — La composition du tour et la lecture du portefeuille

`TurnComposer` : dans l'ordre des plans viables, ajoute chaque Play disponible qui tient dans le budget restant et n'est
exclu par aucun Play retenu ; une habilitation satisfaite rend disponible le Play habilité dans le même parcours ;
rend la **composition** (les Plays retenus, les étapes à servir, le budget restant) ; `PortfolioReading` : la lecture
de §7.3 — *dérouler / promouvoir / temporiser / critique* — depuis `D(S)` et la composition ; l'étage 2 de la
comparaison (`AlignmentStage`) lit la composition et compte **vraiment** les Plays qu'une option sert (relevé 2.16) ;
`ChainViewFactory` porte le portefeuille, le budget et la composition dans la vue ; `ChainMainPhasePolicy` écrit
`detail.portfolio` (rôles, viabilités, statuts, lecture, bascule acceptée ou refusée avec sa raison) ; le repli
*critique* devient la lecture nommée de §7.3 à la place de `critical_space_without_gate` quand un portefeuille existe.

<a id="bloc-f-e4"></a>
### F — Les Plays réels et la dérivation du prior

Sans Play servi, tout ce qui précède est muet sur les 34 decks. Trois gestes : (1) **les trois Plays communs passent
`candidate → validated`** — « *l'IA propose, le concepteur valide* » : Raulnet relit leurs préconditions, leurs
réservations et leurs liens, et les valide (ou les corrige) ; (2) **le dériveur écrit `planPrior`** : quels Plays
communs chaque deck référence et avec quel rôle, **dérivé** de ce que la liste porte (la position du deck dans la ligne
de base de corpus et ses chaînes, jamais une étiquette à la main), avec `derivedFrom` ; `rigidity` reste un aveu ;
(3) **les 34 Playbooks réécrits** par le dériveur, 34 diffs relus, `deck-index-check` qui bouge pour la première fois
et le dit. Puis la ligne `chain:uniform` sur les deux paires avec un portefeuille, publiée sans verdict.

<a id="grain-e4"></a>
## Le grain proposé — trente-deux tasks, par vague

Un contrat ou un service par ligne (ADR 0167), numérotées dans leur vague ; les fiches s'écrivent **après** validation,
dans cet ordre. Les lettres rappellent le bloc.

| Vague | Task | Livrable | Bloc |
|---|---|---|---|
| V0 | — | rien à livrer : les ⚖️ ci-dessous se tranchent à la validation, en **un ADR** écrit par Fable | |
| V1 | 1.1 | `PlanViability` — *viable / menacé / endommagé / caduc*, les quatre conditions nommées (préconditions tenues, pression, dégât au plan `06-4-4`, horizon hors horloge) | A |
| V1 | 1.2 | `PlayProgressStatus` — *actif / suspendu / abandonné / terminé* ; `PlayProgress` (le Play, son étape, son statut, sa condition de reprise) | A |
| V1 | 1.3 | `PlanRigidity` — *rigide / souple / flexible* ; `DeckValues::rigidity` lu en classe, aveu sinon | A |
| V1 | 1.4 | `PressureClass` — *nulle / légère / forte / contraignante* (`07-5-2`) ; le terme `pressure` de E3 rendu sur cette échelle depuis l'audit (⚖️ E4-2) | A |
| V1 | 1.5 | `SwitchCause` — la cause-événement nommée : un événement public du journal (adverse ou propre), vocabulaire fermé, jamais un libre texte | A |
| V1 | 1.6 | `PlanInProgress` et `Portfolio` — un plan, son rôle, sa viabilité, ses `PlayProgress` ; la liste ordonnée par rôle puis classe d'importance ; `toArray()` stable pour `detail.portfolio` | A |
| V1 | 1.7 | `AffordabilityClass` — *abordable / coûteuse / inabordable* ; `Budget` : le vecteur `B(S)` sur les quatre dimensions de `Reservation` | B |
| V1 | 1.8 | `PlayLinks` — les liens lus du Play, résolus contre le magasin ; un lien vers un Play absent **refusé à la lecture** (relevé E2) | B |
| V1 | 1.9 | `PortfolioVersions` — ce que `detail.versions` gagne : version du portefeuille, du dériveur de prior ; `DecisionVersions` étendu | A |
| V2 | 2.1 | `ReservationLedger` — `B(S)` depuis les étapes à venir du Play actif et les plans viables, par dimension ; pur | B |
| V2 | 2.2 | `AffordabilityReader` — le vecteur de coût d'une option (1.14) rapporté au budget : la classe, dimension par dimension, et la dimension qui la fait tomber | B |
| V2 | 2.3 | `PlanHorizonReader` — un Play dont `horizon` ne tient pas dans `ModeClock` est caduc ; inerte → jamais caduc par l'horloge | B |
| V2 | 2.4 | `PreconditionRevalidator` — les préconditions de l'étape courante de chaque Play en cours, revalidées sur les faits publics à chaque événement et à la reprise ; réutilise `PreconditionEvaluator` (E3 2.8) | C |
| V2 | 2.5 | `PortfolioPrior` — l'état initial depuis `planPrior` et le mulligan (`mulliganedSeats`, la main gardée) ; `unavailable (no_plan_prior)` sur un aveu | C |
| V2 | 2.6 | `PortfolioRebuilder` — l'état courant depuis l'historique public et les `detail.portfolio` du journal du siège ; pur, rejouable, rien de stocké (⚖️ E4-1) | C |
| V2 | 2.7 | `PortfolioState implements PlanState` — remplace `ServedPlaysState` par insertion ; `inevitability:served_plays` vote dans les deux sens ; les termes `no_play_served` mesurés quand un plan existe | C |
| V2 | 2.8 | `SwitchGuard` — la bascule de plan : cause exigée, classe haute franchie, retour à la classe basse et reprise revalidée ; l'écart lu de la rigidité (⚖️ E4-3) ; refus = raison tracée (RFT-IA-014, test par source : aucun littéral) | D |
| V2 | 2.9 | `TurnComposer` — la composition du tour dans l'ordre des plans viables : budget restant, exclusions, habilitations dans le même parcours ; pur | E |
| V2 | 2.10 | `PortfolioReading` — *dérouler / promouvoir / temporiser / critique* depuis `D(S)` et la composition (§7.3) | E |
| V2 | 2.11 | `AlignmentStage` étendu — compte les Plays qu'une option sert dans la composition ; « sert deux plans vaut davantage » devient vrai (relevé 2.16) | E |
| V3 | 3.1 | `PortfolioFactory` côté arbitre — construit le portefeuille d'une décision : prior, journal, revalidation, horizon, budget, composition ; `ChainView` gagne `portfolio`, `budget`, `composition` | E |
| V3 | 3.2 | `ChainMainPhasePolicy` lit le portefeuille — la lecture §7.3 dans la décision, le repli *critique* nommé, `detail.portfolio` écrit ; `database.md` au présent | E |
| V3 | 3.3 | Le frein dans la politique — une bascule de plan passe par `SwitchGuard` ; une bascule refusée garde le plan et le dit ; le détour tracé | D |
| V3 | 3.4 | Les trois Plays communs **validés** — Raulnet relit et valide `early-pressure`, `first-entrant-punish`, `score-lead-hold-retake` (préconditions, réservations, liens, `abandonWhen`) ; `candidate → validated` avec révision datée ; fixtures de la 5.2 de E3 inchangées | F |
| V3 | 3.5 | Le dériveur écrit `planPrior` — rôles des Plays communs par deck, dérivés de la ligne de base de corpus et des chaînes du deck, `derivedFrom` ; `rigidity` reste un aveu ; `--candidates` montre de quoi trancher (⚖️ E4-4) | F |
| V4 | 4.1 | Les 34 Playbooks réécrits avec `plays` et `planPrior` ; 34 diffs relus ; les 34 index recompilés et le `deck-index-check` qui bouge, dit | F |
| V4 | 4.2 | `game:measure` imprime la lecture du portefeuille — par partie : bascules acceptées / refusées, détours, compositions à plusieurs Plays, lectures *critique* | E |
| V4 | 4.3 | `riftbound:scenario:freeze` et `scenario:agreement` portent le portefeuille — une position gelée dit le portefeuille au rang gelé ; les scénarios v2 acceptent un `portfolio` déclaré pour les tests | F |
| V5 | 5.1 | Un triplet de scénarios par famille (`08-6-4` §4) : la même position avec la réponse propre, gênée, punitive, verdict attendu sur l'état obtenu — neuf scénarios | F |
| V5 | 5.2 | Le détour et l'oscillation en scénarios — une bascule avec cause acceptée, sans cause refusée, un retour trop tôt refusé, un détour complet | D |
| V5 | 5.3 | La composition à deux Plays en scénario — deux Plays disponibles qui tiennent dans le budget, deux qui s'excluent, une habilitation | E |
| V5 | 5.4 | La mesure de clôture de E4 (A → F, avant/après), la ligne `chain:uniform` avec portefeuille sur les deux paires, et le `js-e2e-full` de fin d'étape | — |

Total : 9 + 11 + 5 + 3 + 4 = 32.

<a id="arbitrages-e4"></a>
## ⚖️ à trancher, avec recommandation

Aucun ⚖️ de la guideline §15 ne tombe dans E4 (le n°9, profondeur 2, vient après E5). Ceux que ce découpage fait
apparaître, numérotés `E4-n`.

- **E4-0 — L'ordre entre E4 et la task de moteur d'après E3.** L'ADR 0175 et le relevé de la 3.5 posent une tranche de
  moteur après la clôture de E3 : le paiement en une étape du jeu et le retrait des taps libres, le Final Point par
  Conquer (473.1.b.1), `WINDOWS` sans `looks_at_facedown_cards` — tous déplacent `game:measure`. Recommandation : **la
  tranche de moteur d'abord, puis E4** sur la nouvelle ligne de base. Les mesures de E4 compareront des parties où la
  chaîne paie en un pas et où un Conquer peut donner le dernier point ; les faire avant, c'est mesurer deux fois.
  *Écarté* : E4 d'abord (chaque task de E4 publierait une ligne que la tranche de moteur déplacerait ensuite).
- **E4-1 — Où vit l'état du portefeuille.** Recommandation : **nulle part ailleurs que dans le journal**, rebâti à
  chaque décision depuis le prior du Playbook, l'historique public et les `detail.portfolio` des décisions précédentes
  du siège (la discipline de la 3.7.1 : on ne stocke que ce que rien ne redérive). Le coût est celui d'une relecture du
  journal, mesuré à la 3.1. *Écarté* : une clef `portfolio` dans l'état du jeu (schéma 1.109 : un état d'IA dans le
  snapshot de la partie, ce que RFT-IA-008 interdit) ; le Snapshot de l'IA (c'est E5, et il porte la Projection, pas le
  portefeuille seul).
- **E4-2 — Les classes de pression du frein.** La guideline dit « classe haute / classe basse » ; `07-5-2` donne quatre
  classes en partie (*nulle / légère / forte / contraignante*) calculées sur la plage de continuations adverse, et E3 a
  posé le terme `pressure` sur `pressure_class` depuis l'audit de réponse (2.13). Recommandation : **la pression du
  frein est le terme `pressure` de E3**, rendu sur les quatre classes de `07-5-2` ; en v1, sans plage de continuations
  (E5), elle se lit de la classe de l'audit (*none → nulle, limited → légère, open → forte, uncertain → non lisible*) et
  le dit. *Écarté* : une pression propre à E4 (deux pressions, deux lectures).
- **E4-3 — L'écart des classes quand la rigidité est un aveu.** Sur les 34 decks `rigidity` est `not_derived`.
  Recommandation : **sans rigidité, le frein applique la forme la plus stricte et le dit** — la classe haute est
  *contraignante*, la classe basse *nulle* : un deck sans rigidité connue ne quitte son plan qu'au pire et n'y revient
  qu'au calme ; avec une rigidité : *rigide* = cet écart, *souple* = (*forte*, *légère*), *flexible* = (*forte*,
  *forte*) — trois couples de classes nommées, aucun nombre. *Écarté* : un frein muet sans rigidité (une bascule libre
  est l'oscillation que Q18 refuse) ; une valeur par défaut « souple » (un seuil choisi).
- **E4-4 — D'où viennent les rôles du prior.** Les 34 archétypes sont `underived` et `planPrior` est un aveu.
  Recommandation : **le dériveur dérive `planPrior` de ce qu'il mesure déjà** — la position du deck dans la ligne de
  base de corpus (`deck-baseline`) et ses chaînes (`deck_plan`) : un deck au-dessus de la médiane du corpus sur les
  KPI de pression précoce prend `early-pressure` en *principal*, sinon `score-lead-hold-retake` ; `first-entrant-punish`
  en *défense* partout où la liste porte une réponse punitive classée ; les autres en *repli* ; chaque rôle avec sa
  mesure dans `derivedFrom.values`, et `--candidates` montre de quoi trancher. C'est la première dérivation de plans,
  **confrontable** en 5.4 et à la 5.4 de E3 (positions de référence). *Écarté* : des rôles écrits à la main dans les 34
  fichiers (une étiquette est une hypothèse, ADR 0037) ; attendre la découverte par simulation (E5).
- **E4-5 — Le budget du balayage terminal.** La 3.5 laissait « *le budget devient la réservation du portefeuille* ».
  Recommandation : **non** — le balayage cherche un point qui gagne ou une parade au dernier point adverse ; aucune
  réserve ne vaut contre une victoire ni contre une défaite. Son budget reste « ce que le tour a » (3.5), son but reste
  le lieu qui peut scorer (3.5.2). Les réservations ne pèsent que sur la comparaison des options hors portes.
  *Écarté* : réserver pendant un balayage (une parade refusée par économie).
- **E4-6 — Les réservations, strictes ou souples.** `04-2-2` : « *si les réservations rendent l'IA passive dans les
  parties mesurées, les réservations deviennent souples* ». Recommandation : **strictes en v1, en trois classes**
  (*abordable / coûteuse / inabordable*), et c'est la 4.2 qui mesure la passivité (passes par partie, cartes jouées) ;
  passer en souple est un ⚖️ sur cette mesure, pas d'avance. *Écarté* : souples d'emblée (rien ne dirait si les
  réservations servent).
- **E4-7 — Les deux échelles de coût.** `LineCostVector` a six dimensions, `Reservation` quatre. Recommandation :
  l'abordabilité se lit sur les **quatre dimensions communes** (`energy` et `power` ← `runes` et le pool lu, `cards`,
  `might`) ; `tempo`, `flexibility`, `commitment`, `lost_development` ne se réservent pas, elles se comparent (étage 1).
  `costPriority` passe de la chaîne de `LineCostDimension` à celle que le schéma promet (`CostDimension`) : une
  correction de la 2.16, dans la 2.2. *Écarté* : étendre `Reservation` à six (trois sont des lectures dérivées, ⚖️ E2-5).
- **E4-8 — Le mulligan compose le prior.** §3.3 : « *le prior du Playbook est l'état initial du portefeuille ; le
  mulligan le compose* ». Recommandation : **en v1, le mulligan ne change pas de politique** (`unplayable_first_turn`
  reste) ; `PortfolioPrior` lit la main **gardée** et marque *menacé* un plan dont aucun Play n'a sa première étape
  servie par cette main. Une politique de mulligan qui lirait le portefeuille est E5 (elle déplacerait `game:measure`
  du défaut). *Écarté* : une mulligan par portefeuille en E4.
- **E4-9 — Ce que `detail.portfolio` porte.** Recommandation : par décision `chain:`, le portefeuille **entier** (plans,
  rôles, viabilités, Plays en cours et leurs statuts, la lecture §7.3, la composition retenue, la bascule demandée avec
  son verdict et sa raison), clefs triées, parce que c'est ce que le `PortfolioRebuilder` relit et ce que le coach
  (E5) montre. Absent sous toute autre politique (⚖️ E3-10).

<a id="hors-e4"></a>
## Ce qui n'est pas E4, nommé

- La Projection conservée, le modèle adverse, le bluff, la plage de continuations (E5) — la pression par représentation
  (`07-5-2` point 4) attend la plage.
- Le coach : gabarit, profil de qualité, revue, cas d'étude (E5) ; E4 écrit `detail.portfolio` pour qu'il ait quoi lire.
- Le magasin : la découverte par simulation, le marqueur de contexte non anticipé, les Plays dédiés (E5) ; E4 valide
  les trois communs et ne crée aucun Play.
- La mémoire du deck (étage 5, E5) ; `riskAttitude`, `epsilon`, `importanceClasses`, `costPriority` et `theta`
  restent ce que E3 en a fait (les classes et `θ` se tranchent à la 5.4 de E3 et par la mesure) ; E4 ne dérive que
  `planPrior`.
- La tranche de moteur d'après E3 (ADR 0175 : paiement en une étape, taps libres ; 473.1.b.1 ; `WINDOWS`) — avant E4
  si E4-0 est retenu.
- Le plateau (le portefeuille à l'écran) : remontée dans `plateau.md`, E5 au plus tôt.
- La profondeur épistémique 2, la déviation délibérée, la calibration par auto-jeu, le Bo3 (roadmap).

<a id="mesure-e4"></a>
## Ce que chaque task mesure

`make test` avant/après par suite, `make test-suites-check`, `make stan`, `make cs-check`, `make docs-check` ;
**`make ast-report` et `make effects-coverage` identiques** ; **`make deck-remeasure` sans dérive** ;
`make deck-index-check` vert jusqu'à la 4.1, qui le fait bouger et le dit ; `game:measure` sans `--behaviour`
**identique graine par graine sur toute l'étape** à la ligne de base d'entrée (celle de la tranche de moteur si E4-0
est retenu, sinon celle de la clôture de E3) — le défaut `deck_plan` ne lit pas le portefeuille ; **la ligne
`chain:uniform`** sur les deux paires, 30 graines dans les deux sens, publiée sans verdict à chaque task qui la déplace,
avec en plus : bascules acceptées / refusées, détours, compositions à plusieurs Plays, lectures *critique*, passes par
partie (la passivité de E4-6), vues construites et décisions au budget (3.5.1) ; pour C : le portefeuille rebâti à
chaque rang d'une partie réelle, publié un rang sur cinq ; pour D : les quatre cas du frein en scénario ; pour F : les
34 diffs de Playbook et la ligne de base de corpus inchangée. La **mesure de clôture** (5.4) rejoue tout contre le
`main` d'avant la 1.1.
