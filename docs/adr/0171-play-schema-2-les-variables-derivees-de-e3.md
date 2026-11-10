# ADR 0171 — `Play.schema.json` 2 — les sept variables dérivées de E3, leur case et leur lecteur

**Date** : 2026-11-10
**Statut** : acceptée
**Décideur** : Raulnet (ADR 0169, ⚖️ E3-6) — rédigé par l'agent de la 1.10
**Task** : `docs/tasks/phase-3/E3-evaluateur/1.10-preconditionvariable-les-derivees-de-e3-et-play-schema-v2.md`

## Contexte

Le ⚖️ E2-4 (ADR 0168) a réduit le vocabulaire des préconditions d'un Play aux variables **observées** que le dépôt sait
servir, et renvoyé les dérivées à E3 : « *les dérivées s'insèrent en E3 (règle 7 de `DECOUPAGE.md`)* ». Le ⚖️ E3-6
(ADR 0169) a tranché qu'elles entrent **en une task**, chacune avec son origine `derived`, le lecteur qui la calcule et
sa **case** d'information. Or `Play.schema.json` écrit l'enum des variables (règle 3 de `docs/etude/variables.md` :
l'enum est dans le schéma), sous `formatVersion: 1` : une variable de plus est une montée de version. Tant qu'aucune
variable ne demandait de case, le refus `hidden_at_level` du compilateur (E2 2.5, 2.8) était **inatteignable** — le
constat de la clôture de E2 (5.2, `#laisse-a-e3`).

## Décision

**`Play.schema.json` passe en `formatVersion` 2**, en une seule montée, qui fait entrer les sept dérivées de E3 :

| Variable | Origine | Type | Case | Lecteur (vague 2) | Terme (E3 1.8) |
|---|---|---|---|---|---|
| `turns_to_victory` | `derived` | `integer` | aucune | `PointTempoReader` (2.4) | `turns_to_victory` |
| `point_tempo` | `derived` | `integer` | aucune | `PointTempoReader` (2.4) | `point_tempo` |
| `position_phase` | `derived` | `named_class` | aucune | `PositionPhaseReader` (2.5) | `position_phase` |
| `expected_income` | `derived` | `integer` | aucune | `ExpectedIncomeReader` (2.3) | `expected_income` |
| `rebuild_delay` | `derived` | `named_class` | `own_hand` | `RebuildDelayReader` (2.6) | `rebuild_delay` |
| `flexibility` | `derived` | `integer` | `own_hand` | `DecisionSpaceBuilder` (2.14) | `flexibility` |
| `inevitability` | `derived` | `named_class` | aucune | `InevitabilityReader` (2.7) | `inevitability` |

- **La case d'une dérivée est la plus restrictive que les entrées de son terme demandent** (`EvaluationTerm::inputs()`),
  calculée par `PreconditionVariable::box()` et non recopiée : `readings`, `public_history`, `mode`, `deck_index`,
  `playbook`, `response_audit` et — pour ces sept — `knowledge` n'en demandent aucune ; `decision_space` demande
  `own_hand` (`A(S)` se génère depuis la main du siège). `rebuild_delay` lit `decision_space`, `inevitability` non.
- `VariableOrigin` gagne `derived` ; `VariableType` gagne `named_class` (une classe d'un vocabulaire fermé, comparée
  par égalité).
- Le schéma porte deux `$defs` — `ObservedVariable` (les 35 de la v1) et `DerivedVariable` (les 7) — et une condition
  de racine : sous `formatVersion` 1, une précondition d'étape ou d'abandon ne nomme qu'une observée.
- **Un Play v1 se relit exactement** : `PlayReader` lit les deux versions en un même `Play`, et une dérivée nommée dans
  un fichier 1 est refusée comme avant la v2 (`unknown_value`, avec la liste des seules observées).
- `DeckIndex.schema.json` reste en version 1 et n'énumère que les observées ; son lecteur refuse une dérivée.

## Conséquences

- `hidden_at_level` devient atteignable et un test l'atteint : un Play v2 de fixture qui nomme `flexibility`, compilé
  sous des cases sans `own_hand`, est refusé ; au niveau 1, qui coche la main, il sert.
- Le compilateur de l'index reste au niveau 1 fixé (`DeckIndexCompiler.php#niveau-1`), où `own_hand` est cochée : aucun
  index ne change. Le niveau des cases du siège est la task 3.2 ; une dérivée dans un index demandera la montée de
  `DeckIndex.schema.json`.
- Les trois Plays réels (`early-pressure`, `first-entrant-punish`, `score-lead-hold-retake`) restent en version 1,
  inchangés.
- Les lecteurs n'existent pas encore : le test de `sourceClass()` porte une liste `PENDING_READERS` que chaque task de
  la vague 2 raccourcit.

## Corps

Voir le dossier de la task, section `## Mesures` (`#mesures-1-10`).

## Origine

`docs/tasks/phase-3/E3-evaluateur/1.10-preconditionvariable-les-derivees-de-e3-et-play-schema-v2.md`.

## Note du 2026-11-10 — la case de `rebuild_delay`

La table ci-dessus donne `own_hand` à `rebuild_delay`, parce que son terme lisait alors `decision_space`. La
[2.6](../tasks/phase-3/E3-evaluateur/2.6-rebuilddelayreader.md#mesures-2-6) a retiré `decision_space` des entrées
d'`EvaluationTerm::RebuildDelay` (les cartes retirées sont données par l'arbitre, leur coût est dans la classification,
les runes et le revenu adverses sont publics) : la case, **calculée depuis les entrées**, est tombée à **aucune**. La
décision ne change pas (sept dérivées, schéma v2, la case suit les entrées) ; seule cette ligne de la table est
périmée, et le corps est gardé tel quel.
