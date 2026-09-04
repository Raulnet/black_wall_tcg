# ADR 0016 — `Cleanup` (318) n'est pas un `case` de `Phase`

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : tranché sur relecture de la règle 318-324
**Task** : `docs/tasks/task-05-cleanup.md`

## Contexte

L'épreuve de design montrait sept emplacements de phase là où l'enum en a six.

## Décision

L'enum reste à SIX — un Cleanup est une Task rendue Outstanding, pas une phase.

## Conséquences

- La 319 la rend Outstanding après chaque Move, résolution ou transition, et la 322 la répète au point fixe : elle court à l'intérieur des phases, pas entre elles.
- Le septième emplacement de l'épreuve est une erreur de la spec de design, à remonter à `docs/getdesign.md`, pas à absorber dans le moteur.

## Corps

- [x] **`Cleanup` (318) n'est pas un `case` de `Phase` — tranché (2026-08-12, sur relecture de la
      règle ; `docs/tasks/task-05`).** La 318-324 relue le confirme : un Cleanup est une Task
      rendue Outstanding après chaque Move, résolution ou transition (319), répétée au point fixe
      (322) — elle court à l'intérieur des phases, pas entre elles. L'enum reste à six ; le
      septième emplacement de l'épreuve est une erreur de la spec de design, à remonter à
      `docs/getdesign.md` comme `.agent/frontend.md` le prescrit, pas à absorber dans le moteur.

## Origine

`.agent/plateau.md` (lignes 1269–1275), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
