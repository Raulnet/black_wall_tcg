# ADR 0178 — Le chantier `one-piece` est ouvert en parallèle de la phase 3, borné à E0 → E2

**Date** : 2026-11-14
**Statut** : acceptée
**Décideur** : Raulnet (« *Nouvelle roadmap (side-roadmap) intégration du jeu de cartes "One piece card game"* », puis, après lecture de la proposition : « *ok pour les recommandations, tu peux cadrer E0, Pour le moment on va se contenter d'intégrer les cartes (import) avec les KeyWords et les Règles et si possible la construction d'un deck* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/ROADMAP.md` (la side-roadmap ; les onze fiches de E0 se cadrent le même jour dans `docs/tasks/one-piece/E0-reglement/`)

## Contexte

`.agent/roadmap.md` range l'ajout d'un jeu en phase 6, « à commencer uniquement quand Riftbound est stable et
testé », et la phase 3 de Riftbound est en cours (E3 attend Raulnet sur la 5.4). Raulnet demande une roadmap **à
côté** pour One Piece Card Game et dépose son règlement (`.local/one_piece_rule_comprehensive.pdf`, Règles complètes
1.2.1 du 28/08/2026, en français). La proposition du 2026-11-14 décrit une échelle d'étapes et neuf ⚖️ `OP-1` → `OP-9`,
chacun avec une recommandation.

## Décision

Le chantier `one-piece` est ouvert comme **exception écrite** à la règle de la phase 6, **borné à E0 (règlement), E1
(corpus et mots-clefs) et E2 (construction de deck, « si possible »)** ; les neuf ⚖️ sont tranchés sur leur
recommandation. L'analyse de deck, le compilateur, le moteur, le plateau et l'IA (E3 → E7) sont décrits et **non
ouverts** : chacun se décide à la fermeture de l'étape précédente, par un ADR.

## Conséquences

- **OP-1, les noms** : chantier `one-piece`, slug `one_piece`, `src/Plugin/OnePiece/`, préfixe de commande et `GAME=`
  `onepiece`, `tools/rules/onepiece/`, `CardOnePiece`, `cards_one_piece`.
- **OP-2, l'ordonnancement** : une task `one-piece` ne part que lorsque le fil `phase-3` attend Raulnet ou entre deux
  étapes ; jamais deux agents à la fois ; le moteur et la suite attendent la fermeture de la phase 3.
- **OP-3, la borne** : E0 → E2 ouvertes ; le périmètre de E2 est réduit par Raulnet à la **construction** d'un deck,
  et la mesure d'un deck (KPI, ligne de base) devient une étape à part, E3, non ouverte.
- **OP-4, le document et sa langue** : les Règles complètes 1.2.1 en français sont le document de référence, `fr_FR`
  la langue de référence du jeu, à condition que le corpus de E1 soit pris en français ; sinon la référence bascule
  sur l'anglais avant E1.
- **OP-5, la source des cartes** : non tranchée ; la première task de E1 mesure deux sources et un ADR suit.
- **OP-6, la légalité** : `card_legality` gagne ses états (restreinte, paire interdite) en E1, par version + ADR.
- **OP-7, les fuites du Core** : recensées en tête de E1 ; deux sont connues et se traitent en E0 (la locale `en_EN`
  servie en dur par `/rules`, la grammaire des renvois portée par le Core).
- **OP-8, le compilateur** : rien de `Plugin/Riftbound/Ast/` n'est réutilisé ; les duplications se relèvent et ne
  montent au Core qu'après.
- **OP-9, le périmètre de jeu** : deux joueurs, une manche, format standard.

## Corps

Voir `docs/tasks/one-piece/ROADMAP.md` (sections « Les huit étapes », « ⚖️ du chantier »).

## Origine

`docs/tasks/one-piece/ROADMAP.md`, proposée et validée le 2026-11-14.
