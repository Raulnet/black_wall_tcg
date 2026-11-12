# Phase 3 — E3 : Évaluateur

**Chantier :** phase-3 · **Étape :** E3 · **Source :** [`.agent/roadmap.md`](../../../../.agent/roadmap.md#phase-3--ia-riftbound) case 3, [guideline §14](../../../guideline-ia-coach.md#14-ordre-de-construction) point 3

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> **3. Évaluateur** — lectures par lieu (scission d'`on_board`), flux, termes de système, horloge du mode et paramètres du mode, phase ; portes et `D(S)` ; comparaison en cinq étages et tirage à graine (§6, §7). **Q17** se tranche ici, avant le test d'accord sur les bandes : les positions de référence au-delà d'Utrecht

*Recopié mot pour mot de la case de la roadmap, retours à la ligne joints.*

## Critère de sortie

> Chaque étape est testable seule, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul. L'ordre est celui des dépendances, pas une préférence.
>
> 3. **Évaluateur** : les lectures par lieu, les flux, les termes de système, l'horloge du mode dans l'état et les paramètres du mode, la phase ; les portes et `D(S)` ; la comparaison en cinq étages et le tirage à graine. La lisibilité prime sur la force.

*Recopié mot pour mot de la guideline §14 : sa phrase d'ouverture, puis le point de l'étape.*

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-publicfacts-porte-la-might-courante-et-l-etat-des-runes.md) | `PublicFacts` porte la Might courante de chaque unité et l'état prêt / épuisé des runes (A) | V1 |
| [1.1.1](1.1.1-un-jeton-en-base-est-une-unite-pour-les-faits-publics.md) | Un jeton en base est une unité pour les faits publics : `base_units` et `might` le comptent (A, **insérée le 2026-11-14**, relevé de la 5.1) | V1 |
| [1.2](1.2-les-lectures-par-lieu-statereading-scinde.md) | Les lectures par lieu : `StateReading` scindé et `BattlefieldReadings` (A) | V1 |
| [1.3](1.3-flow-flowclass-flowwindow.md) | `Flow`, `FlowClass` et `FlowWindow`, le vocabulaire d'un flux et de sa fenêtre (A) | V1 |
| [1.4](1.4-playgamecontext-porte-l-index-du-deck-et-la-classification.md) | `PlayGameContext` porte l'index du deck du siège et la classification (A) | V1 |
| [1.5](1.5-modeparameters.md) | `ModeParameters`, les paramètres du mode : Victory Score, champs, overtime (B) | V1 |
| [1.6](1.6-modeclock-l-horloge-dans-l-etat-contrat-1-107.md) | `ModeClock`, l'horloge dans l'état : contrat 1.106 → 1.107 (B) | V1 |
| [1.7](1.7-positionphase.md) | `PositionPhase` — early / mid / late / overtime, et ses quatre conditions nommées (B) | V1 |
| [1.8](1.8-evaluationterm-et-evaluatorversion.md) | `EvaluationTerm`, le vocabulaire fermé des termes, et `EvaluatorVersion` (C) | V1 |
| [1.9](1.9-pertinenceband-et-l-echelle-0-10-provisoire.md) | `PertinenceBand` et l'échelle 0-10 provisoire ; `θ` comme frontière de bande (C) | V1 |
| [1.10](1.10-preconditionvariable-les-derivees-de-e3-et-play-schema-v2.md) | `PreconditionVariable` : les dérivées de E3 par insertion, `Play.schema.json` 1 → 2 (C) | V1 |
| [1.11](1.11-option-et-optiongroup.md) | `Option` et `OptionGroup`, la clef de regroupement d'une action (D) | V1 |
| [1.12](1.12-gate-et-gateresult.md) | `Gate` et `GateResult`, les quatre portes et leurs réponses (D) | V1 |
| [1.13](1.13-decisionspace.md) | `DecisionSpace`, `D(S)` : les options au-dessus de `θ`, `|D|`, critique et forcé (D) | V1 |
| [1.14](1.14-linecostvector-et-linecostdimension.md) | `LineCostVector` et `LineCostDimension`, les six dimensions du coût d'une ligne (E) | V1 |
| [1.15](1.15-comparisonstage-et-comparisontrace.md) | `ComparisonStage` (cinq étages, recours) et `ComparisonTrace`, ce que la décision consigne (E) | V1 |
| [1.16](1.16-chainview.md) | `ChainView`, ce que la politique de la chaîne lit (E) | V1 |
| [1.17](1.17-decisionversions.md) | `DecisionVersions`, ce que §10 enregistre dans `detail` (E) | V1 |
| [1.18](1.18-scenario-schema-json-v2-from-state-et-bande-de-reference.md) | `Scenario.schema.json` 1 → 2 : la position `from_state`, la bande de référence, l'horloge déclarée (F) | V1 |
| [2.1](2.1-stockreader.md) | `StockReader`, de `PublicFacts` aux stocks en différence moi moins lui, par lieu (A) | V2 |
| [2.2](2.2-flowreader.md) | `FlowReader`, deux pas de `PublicHistory` et une fenêtre → les classes de flux (A) | V2 |
| [2.3](2.3-expectedincomereader.md) | `ExpectedIncomeReader`, 2 + ramp visible, depuis les `ResourceSource` des permanents publics (A) | V2 |
| [2.4](2.4-pointtemporeader.md) | `PointTempoReader` — `N(s)`, `PT`, et l'écart en overtime (B) | V2 |
| [2.5](2.5-positionphasereader.md) | `PositionPhaseReader`, la phase depuis `N(s)`, le revenu contre les tours clés et l'horloge (B) | V2 |
| [2.6](2.6-rebuilddelayreader.md) | `RebuildDelayReader`, le retard de reconstruction adverse en classes 0 / 1 / 2 et plus (C) | V2 |
| [2.7](2.7-inevitabilityreader.md) | `InevitabilityReader`, la classe depuis les indices publics, sans simuler (C) | V2 |
| [2.8](2.8-handqualityreader-et-servedplaysstate.md) | `HandQualityReader` et `ServedPlaysState` — qualité de main, carte active / latente / morte (C) | V2 |
| [2.9](2.9-rangewidthreader.md) | `RangeWidthReader`, la largeur de plage depuis les hypothèses de plans de la Connaissance (C) | V2 |
| [2.10](2.10-stateevaluator.md) | `StateEvaluator`, la composition des lecteurs en `array<string, Term>` (C) | V2 |
| [2.11](2.11-optionpertinence.md) | `OptionPertinence`, le niveau 0-10 d'une option depuis les termes de son état d'arrivée (C) | V2 |
| [2.12](2.12-optiongrouper.md) | `OptionGrouper`, de `A(S)` aux options en trois niveaux, le groupe non classé compté (D) | V2 |
| [2.12.1](2.12.1-la-chaine-ne-decide-jamais-un-geste-de-rune.md) | La chaîne ne décide jamais un geste de rune : `add` et `undo` sortent de `A(S)`, écartés et dits (D, **insérée le 2026-11-11**, ADR 0175) | V2 |
| [2.13](2.13-responseaudit.md) | `ResponseAudit`, la porte 4 sur les ressources publiques adverses, incertain par la classification (D) | V2 |
| [2.14](2.14-decisionspacebuilder.md) | `DecisionSpaceBuilder`, `D(S)` depuis les pertinences et `θ` ; `D(S) = A(S)` dit quand `θ` est un aveu (D) | V2 |
| [2.15](2.15-dominance.md) | `Dominance`, l'étage 1 sur (gain, vecteur de coût), puis les classes d'importance quand elles sont mesurées (E) | V2 |
| [2.15.1](2.15.1-une-dimension-non-lue-des-deux-cotes-ne-rend-pas-la-paire-incomparable.md) | Une dimension de coût non lue des deux côtés ne rend pas la paire incomparable : l'étage 1 compare enfin (E, **insérée le 2026-11-14**, relevé de la 5.1) | V2 |
| [2.16](2.16-linecomparator.md) | `LineComparator`, les cinq étages puis le recours, chacun muet avant le précédent, et la trace (E) | V2 |
| [2.17](2.17-decisiondraw.md) | `DecisionDraw`, le tirage à graine sous `decision_tiebreak:{n}` ; première option sans graine (E) | V2 |
| [2.18](2.18-chainmainphasepolicy.md) | `ChainMainPhasePolicy`, la politique pure qui lit `ChainView` et rend l'identifiant et la trace (E) | V2 |
| [2.19](2.19-agreementreport.md) | `AgreementReport`, deux lectures de bandes sur les mêmes positions → les écarts de plus d'un point (F) | V2 |
| [3.1](3.1-la-projection-masquee-sert-la-might-courante-et-l-etat-des-runes.md) | La projection masquée sert déjà la Might courante et l'état des runes : le prouver, et la carte cachée (A, périmètre réduit le 2026-11-10) | V3 |
| [3.2](3.2-playgamecontextfactory-porte-l-index-au-niveau-des-cases-du-siege.md) | `PlayGameContextFactory` porte l'index du deck compilé au niveau des cases du siège et la classification (A) | V3 |
| [3.3](3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md) | L'horloge dans le moteur : le temps atteint déclaré, le compte des tours supplémentaires, la fin 408.2.b (B) | V3 |
| [3.4](3.4-riftboundplaygame-terms-rend-les-termes-de-stateevaluator.md) | `RiftboundPlayGame::terms()` rend les termes de `StateEvaluator` ; le test « exactement un terme » réécrit (C) | V3 |
| [3.5](3.5-terminalsweep.md) | `TerminalSweep`, les portes 1 et 2 sur des copies, bornées par le but et le budget du tour (D) | V3 |
| [3.5.1](3.5.1-le-balayage-deduplique-ses-etats-et-porte-un-budget-de-copies.md) | Le balayage déduplique ses états, restreint son but, et porte un budget de copies par décision, dit dans la trace (D, **insérée le 2026-11-11**, ADR 0174) | V3 |
| [3.5.2](3.5.2-la-porte-1-restreint-son-but-au-lieu-qui-peut-scorer.md) | La porte 1 restreint son but au lieu qui peut scorer, comme la porte 2 (D, **insérée le 2026-11-12**, 105 décisions au budget mesurées par la 4.1) | V3 |
| [3.6](3.6-chainviewfactory.md) | `ChainViewFactory`, l'arbitre joue chaque option sur une copie et construit `ChainView` (E) | V3 |
| [3.6.1](3.6.1-le-vecteur-de-l-etage-4-ne-melange-pas-la-might-de-l-action-et-celle-du-plateau.md) | Le vecteur de l'étage 4 ne mélange pas la Might de l'action et celle du plateau (E, **insérée le 2026-11-14**, relevé de la 5.1) | V3 |
| [3.7](3.7-le-resolveur-resout-chain-profil-detail-porte-la-trace-et-les-versions.md) | `RiftboundSeatPolicyResolver` résout `chain:{profil}` ; `detail` porte la trace et `DecisionVersions` ; le repli nommé (E) | V3 |
| [3.7.1](3.7.1-un-tap-de-paiement-ne-reconstruit-pas-la-vue.md) | Un tap de paiement ne reconstruit pas la vue : la décision engagée se lit dans le journal (E, **insérée le 2026-11-12**, défaut de la 3.7 mesuré par la 2.12.1) | V3 |
| [4.1](4.1-game-measure-chain-uniform-contre-deck-plan-publie-sans-verdict.md) | `riftbound:game:measure --behaviour1=chain:uniform` sur les deux paires contre `deck_plan`, publié sans verdict (E) | V4 |
| [4.1.1](4.1.1-la-lecture-du-cout-en-energie-passe-le-montant-ecrit-d-un-repeat.md) | La lecture du coût en énergie passe le montant écrit d'un `[Repeat]` ; le sens 2 de la mesure rejoué (E, **insérée le 2026-11-12**, défaut nommé par la 4.1) | V4 |
| [4.2](4.2-riftbound-scenario-freeze.md) | `riftbound:scenario:freeze`, d'un snapshot d'une session à une position `from_state` suivie (F) | V4 |
| [4.3](4.3-riftbound-scenario-agreement.md) | `riftbound:scenario:agreement`, le rapport d'accord sur les positions de référence (F) | V4 |
| [5.1](5.1-les-trois-scenarios-de-10-8-3.md) | Les trois scénarios de `10-8-3`, à la main, verts aux deux niveaux (F) | V5 |
| [5.2](5.2-charm-sous-deux-decks.md) | *Charm* sous deux decks — fixtures de decks, de Playbooks v2 et d'index ; deux options pour une action (F) | V5 |
| [5.3](5.3-une-position-porte-1-ouverte-et-sa-variante-degradee.md) | Une position « porte 1 ouverte » et sa variante dégradée — le balayage trouve, puis ne trouve plus (F) | V5 |
| [5.4](5.4-les-positions-de-reference-de-raulnet-q17-et-le-rapport-d-accord.md) | Les positions de référence de Raulnet (Q17) : gelées, classées, relues ; le rapport d'accord publié (F) | V5 |
| [5.5](5.5-la-mesure-de-cloture-de-e3.md) | La mesure de clôture de E3 (A → F, avant/après), la chaîne mesurée, et le `js-e2e-full` de fin d'étape (—) | V5 |

Les **soixante** tasks (cinquante-deux cadrées le 2026-11-10, la 3.5.1 et la 2.12.1 insérées le 2026-11-11, la 3.7.1, la 4.1.1 et la 3.5.2 le 2026-11-12, la 1.1.1, la 2.15.1 et la 3.6.1 le 2026-11-14) sont les six blocs A → F du [`CADRAGE.md`](CADRAGE.md), validé le 2026-11-10 ([ADR 0169](../../../adr/0169-le-decoupage-de-e3-est-valide-sur-ses-recommandations.md)), au grain de l'[ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) : un contrat ou un service par fiche, numérotée dans sa vague. L'ordre de lancement est celui des numéros, un seul agent à la fois ; chaque task rejoue les deux `riftbound:game:measure`, qui doivent rester identiques graine par graine sur toute l'étape (le défaut ne change pas, ⚖️ E3-1), et à partir de la 3.7 publie en plus la ligne `chain:uniform` contre `deck_plan`, sans verdict. La 5.4 commence par Raulnet (Q17) ; la 5.5 ferme l'étape avec `js-e2e-full`.

## Vagues

- **V0** décisions — rien à livrer : les ⚖️ se tranchent à la validation, en un ADR (0169) écrit par Fable
- **V1** contrats — `1.1` → `1.18`
- **V2** services logiques — `2.1` → `2.19`, et `2.12.1` insérée le 2026-11-11 (après la 3.5.1, avant la 4.1)
- **V3** services métier — `3.1` → `3.7`, `3.5.1` insérée le 2026-11-11, `3.7.1` et `3.5.2` insérées le 2026-11-12
- **V4** exposants — `4.1`, `4.2`, `4.3`, et `4.1.1` insérée le 2026-11-12
- **V5** consommateurs — `5.1`, `5.2`, `5.3`, `5.4`, `5.5`

## ⚖️ à trancher au cadrage de l'étape

Recopiés mot pour mot de la guideline §15 (`docs/guideline-ia-coach.md`), numéros d'origine conservés :

2. **Q17** — les positions de référence au-delà d'Utrecht : quelles parties, qui relit (étape 3, avant le test d'accord sur les bandes).
7. **Le nom et le découpage des services** du plugin : service de croyance, interpréteur du Playbook, évaluateur, arbitre (étapes 1 à 3).
8. **L'échelle 0-10 ou 0-5** après le test d'accord (étape 3).

Le n° 7 couvre les étapes 1 à 3 : chacune tranche le nom et le découpage des services qu'elle livre.

**Tranchés le 2026-11-10** ([ADR 0169](../../../adr/0169-le-decoupage-de-e3-est-valide-sur-ses-recommandations.md)) sur la recommandation du [`CADRAGE.md`](CADRAGE.md#arbitrages-e3), avec les dix ⚖️ `E3-1` → `E3-10` que le découpage a fait apparaître ; le n°8 se tranche par un second ADR sur la mesure de la 5.4.

**Amendé le 2026-11-11** ([ADR 0174](../../../adr/0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md)) : RFT-IA-007 et le ⚖️ E3-8 — le balayage terminal déduplique ses états, restreint le but de la porte 2 au lieu qui peut scorer, et porte un **budget de copies par décision**, jamais en temps mural ; un budget atteint rend `not_found` dit et se note dans la trace, le journal et `game:measure`. Décision Raulnet après le pas de 8 h 54 mesuré par la 3.7 ; task d'insertion 3.5.1.

**Amendé le 2026-11-11** ([ADR 0175](../../../adr/0175-le-fait-enregistre-est-le-jeu-avec-son-paiement-un-geste-de-rune-n-est-une-decision-pour-personne.md)) : le « *`A(S)` est l'offre entière* » de la 2.12 — un geste de rune n'est une décision pour personne, `add` et `undo` sortent de `A(S)`, écartés et dits (task d'insertion 2.12.1) ; le paiement en une étape du jeu et le retrait des taps libres de l'offre sont une task de moteur d'après E3, avec le Final Point par Conquer, sur une nouvelle ligne de base.

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
