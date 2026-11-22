# ADR 0287 — La FAQ officielle One Piece n'est pas suivie : seul son parsing est gardé, hors de git

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/one-piece/E4-compilateur/5.4-la-faq-officielle.md`

## Contexte

La fiche E4/5.4 cadrait un cache des PDF de la FAQ (`var/onepiece/onepiece-faq-cache/`), rejouable par `--from-cache`,
et des réponses suivies dans git (`Resources/Faq/{pdf}.json`). Les PDF sont publics et se rechargent à tout moment.

## Décision

**Aucun PDF n'est gardé et le parsing n'est pas suivi** : `onepiece:faq:fetch` lit chaque PDF dans un fichier temporaire
supprimé aussitôt, et écrit ses entrées dans `src/Plugin/OnePieceCardGame/Resources/Knowledge/Faq/{pdf}.json`, ignoré
par git comme les artefacts CardAst. « Uniquement les manquants » se décide sur ces JSON : un PDF est rechargé quand son
JSON manque ou porte une autre révision que la page.

## Conséquences

- Un poste ou un worktree neuf n'a aucune FAQ : le `CLAUDE.md` du plugin dit de lancer `make onepiece-faq-fetch` quand
  le dossier est vide ou ancien, et `onepiece:faq:show` le dit aussi en sortant en erreur.
- `--from-cache` disparaît ; la reproductibilité se mesure par deux `--force` de suite, qui écrivent les mêmes octets
  tant que le site ne change pas.
- La trace de ce qui a été importé est la section « Mesures » de la fiche : par PDF, sa révision et son nombre
  d'entrées.

## Corps

> « On ne sauvegarde pas les PDF uniquement le parsing, et on peux mettre ce parsing dans un .gitignore, vue qu'on
> pourras les charger à tout moments »

> « le noter dans le plugin un claude.md ou autre, pour que si on travaille depuis un autre PC, on ai garder une trace
> de mettre à jours la FAQ si vide »

## Origine

Deux messages de Raulnet du 2026-11-22, relayés par Fable pendant l'implémentation de la E4/5.4.
