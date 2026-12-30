# ADR 0966 — Ce qu'une chaîne rapporte se relève en huit sommes, et une étiquette pour l'humain dit ce qu'elle apporte et ce qu'elle coûte

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md)

## Contexte

[La value d'une chaîne](../../src/Plugin/CyberpunkTCG/document/engine/combos.md#value) est une seule somme en points : le gain du siège moins celui de l'adversaire, sur quatre relevés fondus, les €$, les cartes reçues, les Gigs et la Power. Rangé par pools, le premier livre ne sépare donc pas deux chaînes : 104 pools sur les 186 qui ont plusieurs plays ne disent que « chaîne ». La lecture 3 de la fiche E18/1.5, gardée par l'[ADR 0964](0964-les-sept-lectures-du-contrat-de-l-index-des-plays-sont-validees-ce-qu-une-chaine-rapporte-se-releve-a-part.md), demande de relever ces relevés séparément, dans une fiche à part, avant la série rejouée. Raulnet a cadré ce relevé en quatre réponses.

## Décision

1. **Huit sommes.** Pour chacun des quatre relevés, le gain du siège et le gain de l'adversaire sur la fenêtre de la chaîne, séparés, et non leur seule différence.
2. **Une étiquette en plus des nombres, pour la lecture humaine**, en vue d'un rapport de décision à venir.
3. **L'étiquette est la liste ordonnée de tous les apports positifs**, du plus grand au plus petit en points. Ce que la chaîne retire à l'adversaire en fait partie.
4. **Elle a deux listes, « apporte » et « coûte »** : ce qui fait monter la value (le siège gagne, l'adversaire perd) et ce qui la fait baisser (le siège perd, l'adversaire gagne pendant ce temps).

## Conséquences

Ce qui suit est une lecture de Fable, annoncée à Raulnet pendant le cadrage et non contredite :

- **Le relevé est demandé par une clef de la configuration d'une campagne**, comme `units` ([ADR 0952](0952-le-nombre-d-units-et-les-vols-possibles-se-relevent-a-cote-de-la-value-qui-ne-change-pas.md)) : sans elle, une campagne stockée se rejoue à l'octet.
- **La value ne change pas** : ni la fois retenue, ni les lignes gardées, ni leur classement ne dépendent des huit sommes. Les quatre gains du siège moins les quatre de l'adversaire, pesés par les points, redonnent la value : c'est une garde.
- **Les huit sommes s'écrivent dans le poids du playbook**, par adversaire et par position, à côté de `value` et des sommes des Units, et non dans l'index.
- **Le moteur et le siège lisent les sommes, jamais l'étiquette.**
- **L'étiquette se calcule à la lecture** (la page du livre, `make cyberpunk-playbook-show`, l'API) et n'est stockée ni dans le playbook ni dans l'index : changer sa règle ne demande ni redérivation ni nouvelle version. Elle se dit par adversaire et par position.
- **L'étiquette n'a pas de seuil** : tout apport positif est nommé ; à égalité, l'ordre est à fixer par la fiche.
- **« Coûte » ne dit pas que la chaîne en est la cause** : la value est celle des tours, pas des cartes. Un Gig que l'adversaire vole pendant la fenêtre y apparaît.
- **L'intention de l'index ne change pas** (ADR 0964) : deux chaînes d'un même pool y restent « chaîne » ; les huit sommes les séparent dans le playbook.
- **E18 reçoit trois fiches** : 1.6 (le contrat), 2.5 (le relevé, en Rust), 2.6 (le playbook et l'étiquette). La série rejouée (4.3) les attend et demande la clef.

## Corps

Raulnet, 2026-12-30, en réponse à quatre questions de Fable :

À « Gardes-tu les huit sommes, ou préfères-tu les quatre différences ? » :

> « les huit sommes »

À « Gardes-tu les nombres seuls, ou veux-tu une étiquette tirée des sommes ? » :

> « un etiquette en plus, mais pour la lecture humain, pour créer plus tard un reporting de descision »

À « Gardes-tu "l'apport le plus grand", ou préfères-tu la liste ordonnée de tous les apports positifs ? » :

> « la liste ordonnée de tous les apports positifs, mais aussi les apports negatif à l'adversaire ? »

À « Gardes-tu les deux listes, "apporte" et "coûte" ? » :

> « oui, les deux listes, apporte et coûte »

## Origine

Rédigé le 2026-12-30 depuis la conversation. À la troisième réponse, Fable a lu « les apports negatif à l'adversaire » comme ce que la chaîne retire à l'adversaire, et répondu qu'ils comptent déjà comme des apports ; Raulnet a ensuite gardé les deux listes. Le découpage en trois fiches et les conséquences sont de Fable.
