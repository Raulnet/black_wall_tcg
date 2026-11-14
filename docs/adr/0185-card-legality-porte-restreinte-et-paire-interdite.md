# ADR 0185 — `card_legality` porte « restreinte » et « paire interdite »

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui prend ⚖️ OP-6 sur sa recommandation — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/1.4-card-legality-porte-restreinte-et-paire-interdite.md`

## Contexte

`card_legality` ne modélisait que l'état « banni », et `.agent/database.md` disait qu'elle gagnerait un état le jour
où un document le définirait ; la liste officielle de One Piece Card Game publie trois notions — carte bannie, carte
limitée à un nombre d'exemplaires inférieur à la limite de copies, paire de cartes qui ne peuvent pas partager un
deck.

## Décision

Une ligne de `card_legality` porte un état `banned` / `restricted` (`CardLegalityStatus`) et, pour `restricted`, le
nombre d'exemplaires autorisé (`copies`, au moins un) ; une paire interdite est une ligne de la table
`card_legality_pair`, tenue normalisée ; `CardLegalityResolver::forFormat()` rend les trois réponses, et
`forGame()` garde la seule banlist, dans la forme que Riftbound lit.

## Conséquences

- Les lignes existantes valent `banned`, défaut de la colonne, et se lisent exactement comme avant : la requête des
  cartes bannies n'a pas changé, et une ligne `restricted` n'est jamais marquée `banned` (un `CHECK`).
- `copies` est présent si et seulement si la ligne est `restricted`, et jamais inférieur à un : zéro exemplaire est
  un bannissement, et deux écritures d'une même réponse pourraient se contredire (deux `CHECK`, et l'entité refuse).
- Une paire est **non ordonnée** et la table la tient **normalisée** : `card_a_id` est toujours la plus petite id
  (`CardLegalityPair::setCards()` ordonne, un `CHECK card_a_id < card_b_id` refuse ce qui le contourne), et la clef
  unique `(card_a_id, card_b_id, format)` fait de (A, B) et (B, A) la même ligne ; `ON DELETE CASCADE` sur les deux
  cartes, comme `card_legality`.
- Le repli sur `Card::$banned` porte toujours sur l'**existence** du format, et « la moindre ligne » compte désormais
  une restreinte ou une paire : un format qui ne restreint qu'une carte a été saisi.
- `forGame()` rend le même `BannedCards` qu'avant, et `forFormat()->banned` est cet objet champ pour champ :
  aucune signature consommée par Riftbound ne change de sens, aucun fichier de son plugin n'est touché.
- **La définition précise de chaque notion se lira à la saisie**, sur la page officielle et le règlement de tournoi,
  qui ne sont pas dans le dépôt : si une paire atteint le Leader, ce que compte un nombre restreint, relèvent de la
  légalité de deck du jeu (E2), jamais de ces tables.
- Personne ne saisit la liste dans cette étape (⚖️ E1-6) ; aucun importeur n'écrit l'une ou l'autre table, et le
  test de balayage les nomme toutes deux.

## Corps

**OP-6 — La légalité à trois états.** `.agent/database.md` dit que `card_legality` gagnera un état « le jour où un
document le définit » : ce jour arrive avec ce jeu. Une task V1 de E1 fait évoluer le **Core** (état restreint avec
son nombre, paire interdite) par version + ADR, et Riftbound n'en voit rien.

## Origine

`docs/tasks/one-piece/ROADMAP.md`, ⚖️ OP-6, au commit `1c30991b` — recopié mot pour mot.
