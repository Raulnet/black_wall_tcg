# ADR 0199 — Les Sets absents de la liste française viennent de la liste officielle anglaise

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *Effectivement, j'ai trouvé les cartes sur le site anglais https://en.onepiece-cardgame.com/cardlist/ mais le site est très lent. Donc il ne faut importer que les sets et les cartes manquantes* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/README.md` (six fiches insérées le même jour)

## Contexte

L'[ADR 0182](0182-la-source-des-cartes-one-piece-est-la-liste-officielle-francaise.md) fait de la liste officielle
française la source du corpus. Elle ne sert ni `OP-01` à `OP-08`, ni `ST-01` à `ST-14`, ni `EB-01` (⚖️ E1-10, vérifié
en demandant ces Sets par leur identifiant). Trois des quatre listes de deck réelles de Raulnet jouent des cartes de
ces Sets et ne s'importent pas. La liste officielle anglaise sert tous les Sets, avec la même structure de page.

## Décision

⚖️ E1-10 est tranché : les Sets que le sélecteur français ne sert pas, et les cartes promo que le français ne
connaît pas, se prennent sur la liste officielle anglaise. **Rien d'autre n'y est demandé** : le site est lent, et
ce que le français sert reste français.

## Conséquences

- **Le français gagne** : une carte connue des deux récoltes garde son nom, son texte et ses types français, et
  gagne les impressions des Sets anglais. Une carte que seul l'anglais connaît entre en anglais.
- Chaque carte dit sa langue (`fr`, `en`) ; le corpus mêle deux langues, et les types d'une carte anglaise ne
  s'accordent pas avec ceux d'une carte française (`Straw Hat Crew` et son nom français sont deux chaînes).
- Le dictionnaire des mots-clefs porte la forme imprimée dans les deux langues ; l'identifiant est le même.
- `fr_FR` reste la langue de référence du jeu et de son règlement.
- La récolte anglaise est en cache hors dépôt (`var/onepiece/onepiece-cardlist-cache-en/`), prise une fois.

## Origine

Conversation du 2026-11-15, sur les listes de `.local/OnePiece/Decks/`.
