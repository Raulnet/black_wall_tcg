# ADR 0489 — Trois réponses de Raulnet sur les mots-clefs en pastilles : partout, barrées quand le texte est annulé, le seuil de DON!! en « × » (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.12.2` de `docs/tasks/one-piece/E6-plateau/`

## Contexte

La E6/4.12.2 affiche en pastilles les mots-clefs du texte d'un effet (`[On Play]`, `[Blocker]`, `[DON!! x1]`). Sa livraison a enregistré trois questions, le code portant l'option A de chacune.

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Les pastilles au détail d'une carte (survol, fenêtre du clic droit).** A — oui, le même texte servi partout, un seul champ ; B — le détail garde « [On Play] » en lettres. Réponse : « A ».
2. **Le trait du texte annulé traverse-t-il les pastilles ?** A — non, le thème les laisse intactes ; B — une règle de `op-app.css` barre aussi la pastille d'un texte `data-negated`. Réponse : « B ».
3. **La valeur de `[DON!! x1]`.** A — « DON!! x » puis le chiffre mis en valeur, le texte imprimé gardé ; B — « DON!! » puis « ×1 » mis en valeur, comme l'épreuve, le « x » imprimé réécrit en « × ». Réponse : « B ».

## Conséquences

- Les pastilles restent partout où le texte d'une carte se pose.
- La pastille d'un texte annulé est barrée comme le texte ; la règle vit dans la feuille du plateau, l'épreuve ne s'édite pas.
- Le seuil de DON!! s'écrit « DON!! ×N ». Le texte étant échappé et balisé côté serveur (`OnePieceKeywordMarkup`), la réécriture du « x » se fait là.
- Une task E6 applique les points 2 et 3.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
