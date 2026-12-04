# ADR 0554 — Cyberpunk : sur un Gear comme ailleurs, un texte entre parenthèses peut être ignoré

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md`

## Contexte

Après l'[ADR 0551](0551-the-relic-l-effet-est-celui-de-l-unit-equipee-qui-part-sous-le-deck-avec-la-relic.md), Fable a signalé que le CardAst ne distingue pas la zone de texte du haut d'un Gear (le rappel « (Equip to a friendly Unit or face-up Legend.) ») de celle du bas (les effets hérités par l'Unit équipée, règle 4.11.3). Le corpus imprime 18 textes distincts entre parenthèses ; les ADR 0524 et 0532 disaient déjà que le rappel d'un mot-clef n'est pas compilé.

## Décision

Raulnet, le 2026-12-05 : « pour les gear ou autre un text entre paranthese peut être ignoré ».

Puis, dans le message suivant : « un text entre paranthese est un raplle de règles ».

## Conséquences

- Aucun texte entre parenthèses n'est compilé, sur un Gear comme sur toute autre carte : ce que le compilateur fait déjà (il le garde mot pour mot, sans le lire) est confirmé et généralisé au-delà des rappels de mots-clefs.
- Le rappel d'équipement d'un Gear ne sert pas à lire la carte.
- Un texte entre parenthèses rappelle une règle : il ne crée aucun effet propre à la carte.

## Corps

*(décision dite en conversation : les deux citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.
