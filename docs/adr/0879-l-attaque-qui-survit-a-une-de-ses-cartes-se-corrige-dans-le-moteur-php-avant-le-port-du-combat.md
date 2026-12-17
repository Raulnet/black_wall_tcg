# ADR 0879 — L'attaque qui survit à une de ses cartes se corrige dans le moteur PHP avant le port du combat

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md`

## Contexte

Après la correction de la Legend perdue ([ADR 0878](0878-la-legend-perdue-sous-le-deck-se-corrige-dans-le-moteur-php-avant-son-port-en-rust.md)),
8 états des parties mesurées rompent encore un invariant du moteur PHP, dans les parties 22 et 49 : après le combat,
pendant qu'un effet se résout, l'état nomme une attaque dont l'attaquant ou le défenseur est déjà au trash. Le
règlement dit que l'attaque prend fin à tout moment où l'attaquant ou l'Unit qui défend n'est plus sur le terrain
(9.13).

## Décision

L'écart se corrige dans le moteur PHP maintenant, par une fiche corrective, avant que le combat soit porté en Rust.

## Conséquences

- Les parties 22 et 49 au moins changent d'empreinte : la mesure et ce qui en dérive sont régénérés, l'écart publié.
- Le Rust ne reproduit pas cet écart.

## Corps

Question posée à Raulnet le 2026-12-17 :

> « La correction de la Legend perdue est fusionnée (seule la partie 38 change). Il reste 8 états des parties mesurées
> qui rompent un invariant du moteur PHP, dans les parties 22 et 49. La règle 9.13 dit : « If at any point the attacker
> or the defending Unit is no longer in the field area, the attack ends. » Or, après le combat, pendant qu'un effet se
> résout, l'état nomme encore une attaque dont une carte est déjà au trash : l'attaquant dans la partie 22 (Maelstrom
> Zealots : « When this Unit loses a fight, defeat the opposing rival Unit. »), le défenseur dans la partie 49 (effet de
> Jackie Welles: Mama's Favorite). L'attaque ne se termine que quelques états plus tard, et l'issue de la partie n'en
> dépend pas. Dans la partie 49, une demande d'effet optionnel est posée au joueur pendant que cette attaque est encore
> affichée. Que fait-on de cet écart du moteur PHP ? »

Réponses proposées, sans recommandation : corriger le PHP maintenant ; reproduire, corriger après ; ce n'est pas un
défaut.

Réponse de Raulnet, mot pour mot :

> Corriger le PHP maintenant

## Origine

Rapports des agents des fiches E11/2.2 et E11/2.2.1.
