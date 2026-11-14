# ADR 0180 — La locale de référence d'un règlement est sur `game`

**Date** : 2026-11-14
**Statut** : acceptée
**Décideur** : Raulnet, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui prend ⚖️ E0-3 de la fiche sur sa recommandation — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E0-reglement/1.2-la-locale-de-reference-d-un-reglement-est-sur-game.md`

## Contexte

`/rules` et l'API servent `GameRuleText::DEFAULT_LOCALE` (`en_EN`) en dur, et le règlement de One Piece Card Game
n'existe qu'en `fr_FR` : importé, il n'afficherait aucun texte, alors que chaque commande d'import connaît déjà sa
`referenceLocale()` sans que rien ne la garde.

## Décision

`game.rules_locale` porte la locale de référence du règlement que la base sert, telle que le document se nomme,
écrite par l'import de cette locale et par lui seul, au même endroit que `game.rules_version`.

## Conséquences

- Une traduction n'écrit pas la colonne, pour la raison de l'ADR 0085 : la réponse ne dépend pas de l'ordre des
  imports.
- `null` est une réponse : ce jeu n'a importé aucun règlement.
- La colonne est posée sans lecteur ; `/rules` et l'API la liront à la place de la constante en E0/5.1, et
  `GameRuleText::DEFAULT_LOCALE` y reste comme repli.
- Aucune signature publique du Core ne change : `RulebookImporter::import()` reçoit déjà la locale et le drapeau
  de référence.

## Corps

**E0-3 — La locale de référence.** Une colonne `game.rules_locale`, écrite par l'import comme `rules_version`
(ADR 0085), lue par `/rules` et l'API à la place de la constante `en_EN` ; un ADR (1.2, 5.1).

## Origine

`docs/tasks/one-piece/E0-reglement/README.md`, § « ⚖️ à trancher au cadrage de l'étape », au commit `016e2b13` —
recopié mot pour mot, seuls la puce de liste et le
retrait de la ligne de suite ont été retirés.
