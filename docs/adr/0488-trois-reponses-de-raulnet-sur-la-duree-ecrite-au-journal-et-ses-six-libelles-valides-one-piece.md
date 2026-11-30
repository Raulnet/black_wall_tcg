# ADR 0488 — Trois réponses de Raulnet sur la durée écrite au journal, et ses six libellés validés (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.21.1` de `docs/tasks/one-piece/E5-moteur/`

## Contexte

La E5/4.21.1 fait écrire sa durée à la ligne de journal d'une valeur posée (« … jusqu'à la fin du tour »). Sa livraison a enregistré trois questions, le code portant l'option A de chacune, et six libellés de durée « à valider ».

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Nommer le siège dans une durée relative.** A — le libellé nomme le siège, « jusqu'à la fin du prochain tour de Player 2 » ; B — la formulation de la carte, « jusqu'à la fin du prochain tour adverse ». Réponse : « A ».
2. **« Jusqu'à la fin du prochain tour adverse » posé pendant le tour adverse** (l'effet finit à la fin de ce tour, ADR 0300). A — la ligne écrit la durée imprimée ; B — la ligne écrit quand l'effet finit vraiment (« jusqu'à la fin du tour » si le siège nommé est actif). Réponse : « B ».
3. **`next_refresh_phase`.** A — « X ne peut pas être redressé jusqu'à la prochaine phase de Recharge de Player 2 » ; B — « … lors de la prochaine phase de Recharge de Player 2 ». Réponse : « B ».

Puis les six libellés, présentés ensemble avec le dernier déjà modifié par la réponse 3 — A, validés mot pour mot ; B, un libellé à changer. Réponse : « A ».

| Durée | Français | Anglais |
|---|---|---|
| `this_turn` | jusqu'à la fin du tour | until the end of the turn |
| `this_battle` | jusqu'à la fin du combat | until the end of the battle |
| `until_start_of_your_next_turn` | jusqu'au début du prochain tour de {subject} | until the start of {subject}'s next turn |
| `until_end_of_opponents_next_turn` | jusqu'à la fin du prochain tour de {subject} | until the end of {subject}'s next turn |
| `until_end_of_opponents_next_end_phase` | jusqu'à la fin de la prochaine phase de Fin de {subject} | until the end of {subject}'s next End Phase |
| `next_refresh_phase` | lors de la prochaine phase de Recharge de {subject} | during {subject}'s next Refresh Phase |

## Conséquences

- Les cinq premiers libellés ne bougent pas ; celui de `next_refresh_phase` passe à « lors de » / « during ».
- Une durée « prochain tour adverse » posée pendant le tour du siège qu'elle nomme s'écrit « jusqu'à la fin du tour » : le journal dit quand l'effet finit, pas ce que la carte imprime.
- Une task E5 applique ces deux changements. Le plateau, qui écrit ses durées par son propre pool, n'est pas concerné.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
