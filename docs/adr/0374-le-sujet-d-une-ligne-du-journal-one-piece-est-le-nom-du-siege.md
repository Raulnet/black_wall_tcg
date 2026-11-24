# ADR 0374 — Le sujet d'une ligne du journal One Piece est le nom du siège, et la mise en place a neuf gabarits

**Date** : 2026-11-24
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (validation de la table des gabarits et des options A de la fiche E5/4.7) —
rédigé par l'agent de la task
**Task** : `docs/tasks/one-piece/E5-moteur/4.7-le-journal-leger-gabarits-et-lignes-servies.md`

## Contexte

L'ADR 0371 fixe la forme d'une ligne du journal léger (une phrase à gabarit, des trous nommés) et renvoie à chaque fiche
le choix de ses gabarits ; la fiche E5/4.7 propose ceux de la mise en place et deux options pour le trou `{subject}`.

## Décision

Les neuf gabarits de la mise en place sont ceux de la table de la fiche, en anglais et en français ; `{subject}` est le
nom du siège tel que la partie le porte, sinon `Player 1` / `Player 2`.

## Conséquences

- Une ligne est la même pour les deux sièges et pour un spectateur : un gabarit par clef, pas deux.
- « You » / « Opponent » selon qui regarde, comme l'épreuve, n'est pas retenu ; il demanderait deux gabarits par clef.
- Chaque fiche d'action ajoute ses clefs à la liste fermée `JournalKey` et ses deux gabarits au pool `onepiece_journal`.

## Corps

Les gabarits de cette task, à valider par Raulnet. Le verbe anglais reste nu, comme une étape Cucumber.

| Clef | Vient de | Anglais | Français |
|---|---|---|---|
| `setup.decks_shuffled` | pas imposé | `Both decks are shuffled` | `Les deux decks sont mélangés` |
| `setup.designated` | pas imposé | `{subject} win the draw` | `{subject} gagne le tirage` |
| `turn_order.first` | fait `choose_turn_order` | `{subject} play first` | `{subject} joue en premier` |
| `turn_order.second` | fait `choose_turn_order` | `{subject} play second` | `{subject} joue en second` |
| `setup.opening_hand` | pas imposé, une ligne par siège | `{subject} draw {count} cards` | `{subject} pioche {count} cartes` |
| `mulligan.keep` | fait `mulligan` | `{subject} keep hand` | `{subject} garde sa main` |
| `mulligan.redraw` | fait `mulligan` | `{subject} mulligan` | `{subject} fait un mulligan` |
| `setup.life` | pas imposé, une ligne par siège | `{subject} place {count} Life cards` | `{subject} pose {count} cartes de Vie` |
| `turn.start` | pas imposé | `{subject} start turn {turn}` | `{subject} commence le tour {turn}` |

**`{subject}`** — option A, écrite : le nom du siège tel que la partie le porte (`game_session_seats`, le nom donné à la création, sinon `Player 1` / `Player 2`). C'est la même phrase pour les deux sièges et pour un spectateur. L'autre option — « You » / « Opponent » selon qui regarde, comme l'épreuve (« Vous », « Adv. ») — demande deux gabarits par clef et se décide avec Raulnet.

## Origine

`docs/tasks/one-piece/E5-moteur/4.7-le-journal-leger-gabarits-et-lignes-servies.md`, section « La ligne de journal »,
commit `3785149c` ; validée par Raulnet le 2026-11-24.
