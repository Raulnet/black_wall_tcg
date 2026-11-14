# ADR 0179 — Le plugin One Piece vit dans `src/Plugin/OnePieceCardGame/`

**Date** : 2026-11-14
**Statut** : acceptée
**Décideur** : Raulnet (« *OnePiece ne devrait-il pas se trouver dans src/Plugin/OnePieceCardGame ?* », au merge de la E0/1.1) — rédigé par Fable
**Task** : `docs/tasks/one-piece/ROADMAP.md` (⚖️ OP-1), `docs/tasks/one-piece/E0-reglement/1.1-le-reglement-en-markdown-une-entree-par-ligne.md`

## Contexte

L'ADR 0178 avait pris ⚖️ OP-1 sur sa recommandation : répertoire `src/Plugin/OnePiece/`. La E0/1.1 venait d'y déposer
le règlement (le PDF et sa conversion) quand Raulnet a relevé le nom. Le jeu s'appelle « One Piece Card Game », et le
dépôt nomme déjà un plugin par le nom entier de son jeu (`CyberpunkTCG`).

## Décision

Le répertoire du plugin est `src/Plugin/OnePieceCardGame/`, donc l'espace de noms `App\Plugin\OnePieceCardGame`.
L'ADR 0178 est amendé sur ce seul point.

## Conséquences

- Le reste de ⚖️ OP-1 ne change pas : chantier `one-piece`, slug de jeu `one_piece`, préfixe de commande et valeur de
  `GAME=` `onepiece`, outillage `tools/rules/onepiece/`, classes préfixées `OnePiece` (`OnePieceRulebookParser`,
  `CardOnePiece`) — la forme de `CyberpunkTCG`, dont les classes sont préfixées `Cyberpunk` et la recette
  `tools/rules/cyberpunk/`.
- Le déplacement est fait le jour même, avant toute classe PHP : `git mv`, puis les chemins des fiches, de la
  roadmap, de `tools/rules/onepiece/` et de `tools/rules/README.md`.
- Le corps de l'ADR 0178 n'est pas réécrit : il garde le nom d'origine, et cet ADR dit ce qui l'a remplacé.

## Corps

Voir `docs/tasks/one-piece/ROADMAP.md`, ⚖️ OP-1.

## Origine

Conversation du 2026-11-14, au merge de la E0/1.1.
