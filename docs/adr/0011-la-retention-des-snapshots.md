# ADR 0011 — La rétention des snapshots — ne rien élaguer

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-08-historique-replay-whatif.md`

## Contexte

Une partie écrit un snapshot par pas, et les grosses volumétries s'accumulent.

## Décision

Ne rien élaguer — le statu quo EST la décision, pas une attente.

## Conséquences

- R&D local, et les grosses volumétries passent par le dry-run qui n'écrit rien en base.
- La question ne se rouvrira que sur un coût MESURÉ, jamais sur un seuil choisi.
- Le compromis à instruire ce jour-là est nommé : garder le journal, élaguer les intermédiaires d'une partie terminée, reconstruire à la demande.

## Corps

- [x] **La rétention des snapshots — tranchée (2026-08-12, `docs/tasks/task-08`) : ne rien
      élaguer.** Le statu quo est la décision, pas une attente — R&D local, et les grosses
      volumétries (`mulligan:measure`) passent par le dry-run qui n'écrit rien en base. La
      question ne se rouvrira que sur un coût **mesuré**, jamais sur un seuil choisi, et jamais
      avant que le test de scénario rejouable ne prouve le déterminisme — le compromis à instruire
      en premier ce jour-là reste : garder le journal, élaguer les intermédiaires d'une partie
      terminée, reconstruire à la demande.

## Origine

`.agent/moteur.md` (lignes 2176–2182), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
