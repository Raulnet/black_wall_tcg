# ADR 0102 — Schéma 1.70 — les règles partielles d'OGS et d'OGN

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-30
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°1 et n°2 de la task-175 tranchés d'avance en **A** (n°1 : « *réutiliser la question de la 160 (`ReplacementChoices`) en lui donnant N réponses au lieu de deux, par le champ `answers` de la 172* » ; n°2 : « *poser [l'ordre des runes recyclées] seulement quand les runes recyclées sont de domaines différents* »)
**Task** : `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`

## Contexte

Le bilan du plan 26 (task-163) nommait cinq règles qu'OGS et OGN appliquaient MOINS que la carte, et
la task-174 en a ajouté une sixième :

```
372.        If more than one Replacement Effect applies to the same event being executed, then the
            controller of the object being acted on determines the order the Replacement Effects will apply.
355.11.b.   If the group of targets no longer collectively fulfill the targeting restriction as the spell
            or ability resolves, that spell or ability's controller can choose a subset of the original
            targets that fulfills the targeting requirement …
752.1.      The relevant choices that can be remade … are locations to be played to, modes, destinations,
            and targets.
416.5.a.    If 2 or more cards are Recycled to the Rune Deck simultaneously, they are placed on the bottom
            of that deck in the order of their owner's choosing.
419.3.      Game effects may result in cards being played as part of their resolution.
811.1.d.3.  If a hidden spell or a play effect of a hidden permanent causes you to play a unit, you must
            choose to play that unit at that battlefield.
```

Chacune demande à un payload de dire quelque chose qu'un 1.69 ne sait pas dire : une résolution arrêtée
sur un sous-ensemble ou sur un ordre de runes, ce qu'elle retient entre deux réponses, une décision qui
nomme UN Replacement parmi plusieurs, et le lieu d'où un permanent caché a été joué.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.69 à 1.70**, un seul numéro pour les six cas :

- **deux `stage` de résolution** — `subset` (355.11.b) et `rune_order` (416.5.a) ;
- **trois clefs de travail sur un item de la Chain**, des listes d'instances : `subset:{rang}` (les cibles
  d'ORIGINE d'un rang défait, qui restent après la réponse), `rune_order:{rang}:{siège}` (les runes d'un
  propriétaire qui attendent leur ordre) et `pool_rest:{rang}` (le reste d'un lot qui attend la sortie de
  Chain du sort qu'on y a pris) ;
- **une décision de `replacementChoices` peut être une CLEF** de Replacement (l'entrée retardée, ou
  l'instance de sa source) et non plus seulement un booléen (372) ;
- **un fait `hidden_at`** sur le `card_played` d'un permanent joué depuis sa Facedown Zone (811.1.d.2),
  que sa déclenchée de pose porte.

Un payload 1.69 se lit « ***aucune de ces questions n'est ouverte*** », et c'est la lecture EXACTE. La
relecture LÈVE sur une clef de travail qui ne liste pas des instances, une décision qui n'est ni un
booléen ni une chaîne, un `hidden_at` qui n'est pas un Battlefield.

**⚖️ n°1 (A) — la question d'ordre est celle de la 160, avec N réponses.** Elle garde son lieu
(`replacementChoices`), son geste rejoué et son arrêt ; ce qui change est sa forme servie. Le champ
`answers` de la 172 porte des VERBES, et N Replacements ne se disent pas en verbes : chacun est servi en
**candidate** (`detail.candidates`, `choice:0:{clef}`, rang `ORDER_RANK`) — sa source sur le Board se
désigne, une entrée retardée se rend en face —, `decline` restant un verbe quand tous sont optionnels. Aucun
JavaScript n'est écrit : la désignation et les faces de la 173 la rendent.

**⚖️ n°2 (A) — l'ordre des runes ne se demande qu'entre domaines différents.** La forme n'est pas la
permutation d'`order_triggers` que le cadrage citait : c'est une **suite de désignations** (`choice:{rang}:{instance}`
sur la Base), la rune désignée passant sous le Rune Deck et la suivante sous elle, jusqu'à ce que celles
qui restent soient d'un seul domaine. Une permutation de dix runes n'a pas de forme servie, et la suite
en est l'équivalent exact ; elle emprunte une forme existante, jouable sans JavaScript.

## Conséquences

- Les politiques CPU nouvelles sont des AVEUX nommés : `first_served_replacement` (la première candidate
  servie d'une question d'ordre sans « décliner ») ; le sous-ensemble, l'ordre des runes et le mode refait
  passent par les politiques de cible, de choix et de mode existantes, qui prennent l'ordre servi. La
  politique qui choisit bien est l'objet de la task-176.
- Un Replacement optionnel d'un AUTRE siège que le contrôleur de l'objet n'entre dans aucun ordre : il
  n'est offert que seul (374, moins que la carte, aucun occupant jouable).
- Un mode choisi par un autre joueur que le contrôleur (`Party Favors`) n'est pas refait par la 751.
