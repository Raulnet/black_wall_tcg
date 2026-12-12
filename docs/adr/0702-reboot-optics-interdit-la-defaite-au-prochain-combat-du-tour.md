# ADR 0702 — Reboot Optics interdit la défaite au prochain combat du tour

**Date** : 2026-12-12
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-12, réponse à la question enregistrée par la cyberpunk E8/2.23.2) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.2-l-attaque-par-un-effet-et-les-interdictions-a-duree.md` (« La question pour Raulnet : reboot-optics#0 »)

## Contexte

Reboot Optics imprime « *{Quick} The next time a rival Unit fights this turn, it doesn't defeat the opposing friendly Unit.* » ; ni le règlement ni la FAQ ne disent si c'est une interdiction appliquée pendant le combat ou un déclencheur résolu après lui, et la ligne est restée sautée.

## Décision

C'est une interdiction bornée au prochain combat de l'Unit rivale pendant ce tour, appliquée pendant ce combat : l'Unit amie qui lui est opposée n'est pas vaincue.

## Conséquences

- **La lecture « déclencheur différé, résolu après le combat » est écartée** : elle rendait la carte sans effet.
- **La carte se joue en réponse à une attaque** : son {Quick} la met dans la React Step, et le combat qu'elle borne est celui de cette attaque s'il est le prochain de l'Unit rivale.
- **Le précédent est Gunpoint Diplomacy** (ADR 0543) : une borne « la prochaine fois », lue là où le verbe se fait.
- **La borne tient ce tour seulement** : sans combat de cette Unit avant la fin du tour, elle expire.

## Corps

Raulnet, 2026-12-12 :

> « reboot-optics: un interdiction au prochain combat durant ce tours: example: une unité rival attack mon unité, je joue la carte "quick" cette unité rival ne feras pas de degat à mon unité »

puis, sur la formulation « ne fera pas de dégât » :

> « Oui, tu as raison "ne feras pas de degat" n'est pas la bonne formulation, c'est plutôt "n'elimineras pas d'unité ce tours lors du prochain combat" »

## Origine

Conversation du 2026-12-12 ; la question, le texte imprimé et les deux lectures sont dans la fiche E8/2.23.2.
