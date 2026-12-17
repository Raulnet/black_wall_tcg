# ADR 0878 — La Legend perdue sous le deck se corrige dans le moteur PHP avant son port en Rust

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/2.2.1-une-legend-equipee-renvoyee-sous-le-deck-est-retiree-du-jeu.md`

## Contexte

La fiche [E11/2.2](../tasks/cyberpunk/E11-moteur-rust/2.2-les-invariants-de-l-etat.md) a rejoué les invariants du
moteur PHP sur les 36 349 états des 81 parties mesurées. Dans la partie 38 (`ola_rrg_jackie` contre
`ideal_blue_mono`, tour 13), Unlikely Bond vise la Legend Jackie Welles: Mama's Favorite, posée sur le terrain adverse
avec deux Gears : les deux Gears vont sous le deck et la Legend ne figure plus dans aucune zone jusqu'à la fin de la
partie (68 états). Le règlement dit qu'une Legend qui gagne une zone invalide est retirée du jeu (4.4.1). Le moteur
PHP est fermé (E8) et l'ADR 0812 fait reproduire le PHP par le Rust tel qu'il est, écarts compris.

## Décision

Le défaut se corrige dans le moteur PHP maintenant, par une fiche corrective, avant que la règle soit portée en Rust.
La mesure des 81 parties, le corpus d'états et les registres qui en dérivent sont régénérés par cette fiche.

## Conséquences

- La partie 38 change : son empreinte, `measure.md` et tout ce qui se dérive des parties mesurées sont réécrits et
  l'écart publié.
- Le Rust ne reproduit pas ce défaut.
- Les deux autres ruptures d'invariant trouvées par la 2.2 (une attaque qui désigne encore une carte partie au trash,
  parties 22 et 49) ne sont pas couvertes par cette décision.

## Corps

Question posée à Raulnet le 2026-12-17 :

> « La fiche E11/2.2 a rejoué les invariants du moteur PHP sur les 36 349 états des 81 parties mesurées : une carte
> disparaît dans la partie 38 (ola_rrg_jackie contre ideal_blue_mono, tour 13). Unlikely Bond (« Bottom-deck a ready
> friendly Unit. If you do, bottom-deck a spent rival Unit. ») vise la Legend Jackie Welles: Mama's Favorite, posée sur
> le terrain adverse avec deux Gears. Les deux Gears vont sous le deck, mais la Legend n'est plus dans aucune zone
> jusqu'à la fin de la partie (68 états). La règle 4.4.1 dit : « If a Legend moves to an invalid area, remove it from
> the game. » ; elle devrait donc être dans la zone des cartes retirées du jeu. La FAQ (Q276) ne traite pas ce cas. Le
> moteur PHP est fermé (E8) et le Rust le reproduit tel qu'il est : que fait-on de ce défaut ? »

Réponses proposées, sans recommandation : corriger le PHP maintenant ; reproduire, corriger après ; consigner
seulement.

Réponse de Raulnet, mot pour mot :

> Corriger le PHP maintenant

## Origine

Rapport de l'agent de la fiche E11/2.2.
