# ADR 0181 — La grammaire des renvois d'un règlement appartient au plugin

**Date** : 2026-11-14
**Statut** : acceptée
**Décideur** : Raulnet, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui prend ⚖️ E0-4 de la fiche sur sa recommandation — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E0-reglement/1.3-rulereferenceextractorinterface-la-grammaire-des-renvois-appartient-au-plugin.md`

## Contexte

`RuleReferenceExtractor` porte une grammaire de jeu dans le Core — `rules?\s+(\d+(?:\.[0-9a-z]+)*)`, de l'anglais et
des numéros à points — et `RulebookImporter` se l'injectait pour tout plugin. Les Règles complètes de One Piece Card
Game renvoient autrement (« (Voir 9. Traitement des règles) », des numéros à tirets cités dans le texte) : importées,
elles ne résoudraient aucun renvoi, et le rapport dirait `0 resolved, 0 dangling` sans rien signaler.

## Décision

Le Core porte le contrat `RuleReferenceExtractorInterface` ; la commande d'import d'un jeu déclare son extracteur par
`AbstractImportRulesCommand::referenceExtractor()` et le passe à `RulebookImporter::import()`, à côté du parseur.

## Conséquences

- `RuleReferenceExtractor` implémente le contrat sans changer d'une ligne de comportement et reste le défaut que
  `referenceExtractor()` rend : Riftbound (211 renvois, 1 cassé) et Magic (1 033) résolvent les mêmes liens qu'avant,
  sans qu'aucun fichier de `src/Plugin/` ne change.
- `RulebookImporter` ne s'injecte plus d'extracteur ; la signature publique de `import()` gagne un second argument,
  `RuleReferenceExtractorInterface $references`, pour la raison qui y met déjà le parseur : un importeur sert tous les
  règlements.
- Ce défaut n'est pas un outil partagé entre jeux au sens de l'ADR 0064 : c'est ce que l'importeur faisait avant le
  contrat. Un document qui cite autrement fournit son extracteur dans son plugin — celui de One Piece est E0/2.2.

## Corps

**E0-4 — La grammaire des renvois.** Un contrat Core `RuleReferenceExtractorInterface` ; la classe actuelle
(`rule N.N`) l'implémente et reste le défaut des trois commandes existantes, sans changement de comportement ; One
Piece fournit la sienne ; un ADR (1.3, 2.2).

## Origine

`docs/tasks/one-piece/E0-reglement/README.md`, § « ⚖️ à trancher au cadrage de l'étape », au commit `b40c29fb` —
recopié mot pour mot, seuls la puce de liste et le
retrait de la ligne de suite ont été retirés.
