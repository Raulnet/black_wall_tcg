# ADR 0086 — Cyberpunk TCG n'est plus importé en base

**Date** : 2026-09-04
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `— (commit e46025b0, sans dossier de task ; suite : docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md)`

## Contexte

Le document Cyberpunk est devenu les Comprehensive Rules officielles, dont la numérotation n'est pas celle que le parseur lit.

## Décision

Le plugin reste « Règlement seul » : documentation, aucune règle implémentée, aucun import dans `make db`.

## Conséquences

- La raison d'être des deux tables reste mesurable sur ce qui est chargé (le français de Riftbound et ses 346 numéros propres).

## Corps

**Cyberpunk TCG n'est plus importé** (décision Raulnet, 2026-09-04) : son document est les
Comprehensive Rules officielles, dont la numérotation n'est pas celle que le parseur lit, et le
plugin est « Règlement seul » — de la documentation, aucune règle implémentée. La raison d'être
des deux tables reste mesurable sur ce qui est chargé : le français de Riftbound porte 346
numéros que l'anglais n'a pas, ce que la colonne `locale` unique aurait rendu indistinguable
(l'ancien Cyberpunk, dont les deux langues étaient identiques numéro pour numéro, était l'issue
opposée du même modèle).

## Origine

`.agent/database.md` (lignes 89–95), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.
