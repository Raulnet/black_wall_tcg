# ADR 0539 — Cyberpunk : Dying Night, la fin de tour fait partie de l'effet d'attaque

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md`

## Contexte

128 Dying Night — V's Pistol imprime dans un seul paragraphe, vérifié sur l'image de la carte : « {Attack} Decrease a Gig by up to 2. At the end of your turn, if this Unit is named "V", ready 2 Eddies. » ; le compilateur ne lit pas la seconde phrase (question q3 de la cyberpunk E2/2.1). Le règlement dit qu'un paragraphe est un seul effet (10.1.2, 10.1.3). Fable a proposé deux lectures : A, deux capacités, la fin de tour jouant à chaque tour ; B, un seul effet déclenché par l'attaque, la fin de tour ne jouant que le tour où l'Unit a attaqué.

## Décision

Raulnet, le 2026-12-04 : « B ».

## Conséquences

- Un déclencheur écrit en clair qui suit un mot-clef déclencheur dans le même paragraphe fait partie de son effet : il crée un effet différé, qui ne joue que si le mot-clef a déclenché.
- Sur Dying Night : quand l'Unit attaque, on diminue un Gig de 2 au plus, et à la fin de ce tour, si l'Unit s'appelle « V », on redresse 2 Eddies.
- La ligne se compile ; la question q3 de la E2/2.1 est close.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
