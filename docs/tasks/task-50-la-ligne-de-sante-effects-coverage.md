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

## Hors périmètre — nommé

Toute évolution du journal ; un badge par motif (c'est le tableau de la 49) ; `--fail-on-find` ou
CI ; la vue transversale mécaniques × couches.
