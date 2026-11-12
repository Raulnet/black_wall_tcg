# ADR 0176 — Le découpage de E4 est validé A → F, ses neuf ⚖️ sur leur recommandation

**Date** : 2026-11-13
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour le cadrage E4, tu peux écrire les fiches* », après lecture de `CADRAGE.md` : le découpage et les neuf ⚖️ pris sur leur recommandation) — rédigé par Fable
**Task** : `docs/tasks/phase-3/E4-plans/CADRAGE.md` (le découpage proposé ; les trente-deux fiches `1.1` → `5.4` se cadrent dans ce dossier le même jour)

## Contexte

L'étape E4 de la phase 3 (les plans, guideline §14 point 4 : « *le portefeuille, les réservations, les liens et
l'horizon, le frein, la composition du tour* ») a eu son découpage **proposé** le 2026-11-14 (`CADRAGE.md`, commit
`7403b274`), pendant la 4.3 de E3 : six blocs A → F, trente-deux tasks au grain de l'ADR 0167, aucun ⚖️ de la
guideline §15 (le n°9, la profondeur 2, vient après E5) et neuf ⚖️ `E4-0` → `E4-9` que le découpage faisait
apparaître, chacun avec une recommandation. E3 a posé le point d'extension (⚖️ E3-5 : `PlanState`, `ServedPlaysState`,
`ChainView::$activePlay` / `$servedPlays`) ; sur les 34 decks réels aucun Play n'est servi et les sept valeurs du deck
sont en aveu : sans le bloc F, tout le portefeuille serait muet.

## Décision

Le découpage A (le vocabulaire du portefeuille) → B (les réservations, le budget et les liens) → C (le portefeuille en
partie : prior, revalidation, statuts) → D (le frein à l'oscillation) → E (la composition du tour et la lecture du
portefeuille) → F (les Plays réels et la dérivation du prior) est validé tel quel, et les neuf ⚖️ sont tranchés sur
leur recommandation.

## Conséquences

- **E4-0, l'ordre** : **la tranche de moteur d'après E3 vient avant E4** — le paiement en une étape du jeu et le retrait
  des taps libres (ADR 0175), le Final Point par Conquer (473.1.b.1, relevé de la 3.5), `WINDOWS` sans
  `looks_at_facedown_cards` (relevé de la 4.1.1) — sur une **nouvelle ligne de base** de `game:measure`, mesurée et
  publiée. Cette tranche se cadre à part, après la clôture de E3 (5.5), avant la 1.1 de E4 ; les mesures de E4
  comparent des parties où la chaîne paie en un pas et où un Conquer peut donner le dernier point.
- **E4-1, l'état du portefeuille** : **nulle part ailleurs que dans le journal**, rebâti à chaque décision depuis le
  prior du Playbook, l'historique public et les `detail.portfolio` des décisions précédentes du siège (la discipline de
  la 3.7.1 : on ne stocke que ce que rien ne redérive). Ni clef dans l'état du jeu (RFT-IA-008), ni Snapshot de l'IA
  (E5).
- **E4-2, la pression du frein** : **le terme `pressure` de E3**, rendu sur les quatre classes de `07-5-2` (*nulle /
  légère / forte / contraignante*) ; en v1, sans plage de continuations, lue de la classe de l'audit de réponse
  (*none → nulle, limited → légère, open → forte, uncertain → non lisible*), dit.
- **E4-3, l'écart des classes sans rigidité** : **la forme la plus stricte, dite** — classe haute *contraignante*,
  classe basse *nulle* ; avec une rigidité : *rigide* = cet écart, *souple* = (*forte*, *légère*), *flexible* =
  (*forte*, *forte*) ; trois couples de classes nommées, aucun nombre.
- **E4-4, les rôles du prior** : **dérivés par le dériveur de ce qu'il mesure déjà** — la position du deck dans la ligne
  de base de corpus et ses chaînes : au-dessus de la médiane du corpus sur les KPI de pression précoce,
  `early-pressure` en *principal*, sinon `score-lead-hold-retake` ; `first-entrant-punish` en *défense* partout où la
  liste porte une réponse punitive classée ; les autres en *repli* ; chaque rôle avec sa mesure dans
  `derivedFrom.values`, `--candidates` montre de quoi trancher. Première dérivation de plans, confrontable à la 5.4 de
  E4 et aux positions de référence de E3.
- **E4-5, le budget du balayage** : **non** — le balayage ne réserve jamais ; son budget reste « ce que le tour a »
  (3.5), son but le lieu qui peut scorer (3.5.2). Les réservations ne pèsent que sur la comparaison hors portes.
- **E4-6, réservations strictes ou souples** : **strictes en v1, en trois classes** (*abordable / coûteuse /
  inabordable*) ; la 4.2 mesure la passivité (passes par partie, cartes jouées) ; passer en souple est un ⚖️ sur cette
  mesure.
- **E4-7, les deux échelles de coût** : l'abordabilité se lit sur les **quatre dimensions communes** (`energy` et
  `power` ← `runes` et le pool, `cards`, `might`) ; `tempo`, `flexibility`, `commitment`, `lost_development` ne se
  réservent pas ; `costPriority` passe de la chaîne de `LineCostDimension` à celle que le schéma promet
  (`CostDimension`), correction de la 2.16 dans la 2.2 de E4.
- **E4-8, le mulligan** : **ne change pas de politique en E4** ; `PortfolioPrior` lit la main gardée et marque *menacé*
  un plan dont aucun Play n'a sa première étape servie par cette main ; une politique de mulligan par portefeuille est
  E5.
- **E4-9, `detail.portfolio`** : par décision `chain:`, **le portefeuille entier** (plans, rôles, viabilités, Plays en
  cours et statuts, la lecture §7.3, la composition retenue, la bascule demandée avec son verdict et sa raison), clefs
  triées ; absent sous toute autre politique (⚖️ E3-10).
- `game:measure` sans `--behaviour` reste identique graine par graine sur toute l'étape à la ligne de base d'entrée ;
  la ligne `chain:uniform` est publiée sans verdict à chaque task qui la déplace, avec les comptes du portefeuille.

## Corps

Voir `CADRAGE.md` (sections « Le découpage proposé », « ⚖️ à trancher, avec recommandation », « Ce que chaque task
mesure ») et le README de l'étape.

## Origine

`docs/tasks/phase-3/E4-plans/CADRAGE.md`, validé le 2026-11-13.
