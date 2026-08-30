# Task 50 — la ligne de santé `effects:coverage` (les trois chiffres)

**Cadrée le 2026-08-30, seconde moitié de la demande Raulnet — vient APRÈS la task-49** (elle
pointe vers ce que la 49 affiche). Une tranche, minuscule ; **zéro moteur, zéro schéma, zéro JS,
zéro CSS attendu** — les composants `rb-health` existent.

## Le fait

Le bloc « Pipeline health » de l'accueil porte la santé du pipeline CardAst et de la couverture
KPI, et **rien** sur ce que le moteur sait jouer — le chiffre que chaque tranche du chantier
déplace (19 / 125 / 1 036 aujourd'hui) ne se lit que dans un terminal.

## Spécification — une tranche

1. **`EffectsCoverageHealth`** (plugin), calque de `KpiCoverageHealth` ligne pour ligne : lit le
   MÊME journal que la task-49 (`var/effects-coverage-run.json` — un seul fichier, deux lecteurs,
   jamais deux vérités), rend un ou des `HealthCheck` : « 19 jouables / 125 exécutables /
   1 036 refusées », daté, `url` vers le bloc de la task-49 (ancre) ou la fiche pertinente.
   Absent = la commande exacte (§14.3). Composé par `RiftboundPipelineHealth` à côté des deux
   autres — c'est le point d'entrée UNIQUE du plugin, ne pas en créer un second.
2. **Le `status` est un ⚖️ résolu d'avance : toujours `ok` quand le journal est lisible.**
   1 036 refusées n'est pas un avertissement — c'est un backlog mesuré, et `warning` dirait
   « quelque chose s'est cassé » là où rien ne l'est. `warning` reste réservé à l'état « jamais
   mesuré ici », si c'est la convention des deux lecteurs voisins (la vérifier, la suivre).
3. **Aucun seuil** : pas de « rouge au-dessus de N refusées » — le seuil choisi est interdit
   partout dans ce dépôt.

## Mesure de fin

`make test` +N (le lecteur seul + la ligne dans le rendu de l'accueil, journal présent/absent),
`make test-suites-check`, `make stan` (baseline inchangée), `make cs`. Documentation : ce dossier,
et le bloc `effects:coverage` du `CLAUDE.md` racine gagne UNE ligne (« la homepage lit le journal
depuis les tasks 49/50 ») — pas un paragraphe.

## LIVRÉE — 2026-08-30

**Une tranche, minuscule, comme cadré. Zéro moteur, zéro schéma, zéro JS, ZÉRO ligne de CSS** —
les composants `rb-health` existaient, et la ligne s'y range comme les cinq autres.

### Ce qui est servi, vérifié à l'écran

```
Pipeline health
  Analyses on algorithm 3.4      0 / 36        php bin/console app:deck:analyse
  Corpus baseline · riftbound    36 / 36 decks · 3.4
  CardAst corpus                 never generated   php bin/console riftbound:ast:generate
  KPI coverage                   never measured    php bin/console riftbound:kpi:coverage
  Cards the engine plays         19 playable / 125 executable / 1036 refused · 2026-08-30
```

Les trois colonnes sont celles de la commande, **dans son ordre**, et le libellé est une ligne
de santé et non une phrase : « Cards the engine plays ». La ligne porte un lien vers l'ancre du
tableau de la task-49 (`#engine-refusals`) et **aucune commande** — il n'y a rien à réparer.

Le relevé ci-dessus est celui de l'arbre de travail, où seul ce journal-là existe : les deux
lignes « never … » y sont donc l'état §14.3 rendu pour de bon, ce qui est une vérification
incidente de plus.

### ⚖️ n°2 — le statut, tranché d'avance et TENU

`ok` dès que le journal est lisible, **quel que soit le nombre de refusées**. Un `warning`
dirait « quelque chose s'est cassé » là où rien ne l'est : 1 036 refus sont un backlog
**mesuré**, chacun nommé par son motif, dont le nombre descend tranche après tranche depuis la
task-16. Le teindre en orange ferait de l'état normal du chantier une alerte permanente,
c'est-à-dire une pastille que personne ne regarde plus le troisième jour.

**La convention des voisines a été VÉRIFIÉE plutôt que supposée**, ce que le point 2 demandait :
`CardAstPipelineHealth` et `KpiCoverageHealth` posent toutes deux **`ERROR`** — et non
`warning` — sur « jamais mesuré ici », avec la commande exacte. C'est donc `ERROR` ici aussi.
Le `warning` de `KpiCoverageHealth` porte autre chose (un écart nommé, 86 mécaniques écartées) ;
cette ligne n'en a aucun à signaler, donc elle ne connaît que deux états.

**Aucun seuil**, et un test le tient sur trois valeurs (12, 1 036, 1 179 refusées) : la ligne
reste verte, parce que « N » ne serait mesuré par rien.

### Un seul fichier, deux lecteurs — et ils ne réagissent PAS pareil à un journal cassé

`EffectsCoverageHealth` (les trois chiffres) et `EffectsCoverageRefusals` (le tableau) lisent le
**même** `var/effects-coverage-run.json`, jamais deux vérités. Ils divergent sur un seul point,
et c'est délibéré :

| | journal absent | journal illisible |
|---|---|---|
| la LIGNE (task-50) | `never measured` + commande | `unreadable` + commande — **ne lève pas** |
| le TABLEAU (task-49) | table vide + commande | **lève** (`#illisible-leve`) |

Une **ligne** écrit son aveu dans sa propre cellule et n'affirme rien, donc l'accueil s'affiche
— la stance de `CardAstPipelineHealth` `#decode` mot pour mot. Un **tableau** à moitié lu
afficherait neuf comptes faux sans le dire. Ce n'est pas une incohérence, c'est que les deux ne
risquent pas la même chose.

### Le point d'entrée reste UNIQUE

`RiftboundPipelineHealth` compose le lecteur à côté des deux autres, et son `checks()` va
désormais **de la grammaire vers l'usage** en trois temps : ce que le pipeline a su construire,
ce qu'un KPI en lit, puis ce que le MOTEUR sait en jouer. Aucun second point d'entrée n'est
créé — le service locator par `Game::getSlug()` que les deux contrats annoncent garde sa clef.

### Mesuré

`make test` **2 234 → 2 241** (41 209 → 41 232 assertions), `test-suites-check` vert —
2 241 = **1 421** + 218 + 499 + **103**. `make stan` [OK] No errors, `phpstan-baseline.neon`
**INCHANGÉE**. `make cs` **0 fichier sur 767**. Le journal n'a pas été régénéré pour cette
tranche : c'est le même que celui de la task-49, ce qui est le point (**19 / 125 / 1 036**).

**Le test d'accueil affirme le LIEN et pas la valeur**, parce que c'est la seule moitié qu'un
test unitaire ne peut pas tenir : la ligne pointe vers une ancre que le **gabarit** pose, et un
`href` vers un `id` absent ne lève rien — il ne fait rien.

⚠️ `make test` rend « OK, but there were issues! » — **3 notices PHPUnit, toutes ANTÉRIEURES**,
même compte avant et après.

⚠️ **`make rules-check` a rougi et le recensement est régénéré**, pour la seconde fois de la
paire et pour la même raison : les nombres du relevé de ce dossier tombent dans les **faux
amis** de la grammaire, la famille que les tableaux de mesure de `.agent/moteur.md` alimentent
depuis vingt tranches. Aucune n'est une citation, et le compte de numéros inexistants ne bouge
pas (**94**).

**À VÉRIFIER AU MERGE** : `make db-e2e`, `make js-check`, `make js-test` et `make js-e2e` n'ont
pas été rejoués — **aucune ligne de JS ni de CSS ne bouge**, et le gabarit n'est pas touché du
tout par cette tranche. C'est une prédiction, pas une mesure.

## Hors périmètre — nommé

Toute évolution du journal ; un badge par motif (c'est le tableau de la 49) ; `--fail-on-find` ou
CI ; la vue transversale mécaniques × couches.
