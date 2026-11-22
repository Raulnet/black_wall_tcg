# ADR 0324 — La condition d'un « si » One Piece porte sur les instructions qui la suivent dans l'effet

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : tranché par la règle 8.3.3 et la FAQ officielle de EB05-033 ; lu par l'agent de la fiche E3/2.8, à confirmer par Raulnet
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md`

## Contexte

L'artefact `CardAst` écrit la `condition` d'un « si » sur l'instruction qui l'imprime, et sur elle seule : dans
EB05-033 (« If your Leader has the {Straw Hat Crew} type and …, draw 3 cards and trash 2 cards from your hand. Then, add
up to 4 DON!! cards as rested »), l'ajout de DON!! (`t0.i2`) ne porte aucune condition. Lue telle quelle, l'analyse
compterait ce gain de DON!! comme inconditionnel dans un deck dont le Leader n'est pas {Straw Hat Crew}.

## Décision

Une ligne d'effet hérite de la condition de **chaque instruction qui la précède dans le même effet**, en plus de la
sienne et de celle de l'effet : les effets écrits après la clause « si » ne se résolvent pas tant qu'elle n'est pas
satisfaite (8.3.3). La portée est lue dans `Kpi/` (`OnePieceEffectRows::conditions()`), le compilateur n'est pas
touché.

## Conséquences

- Sur les six decks, la lecture change le Kaido violet seul : le gain de 4 DON!! d'EB05-033 devient impossible avec ce
  Leader (`never`), et son plafond d'accélération recule (coût 6 au tour 3 au lieu de 2 en premier) ; le repos
  d'EB04-030 et le second ajout d'EB04-031 deviennent conditionnels (mesures de la fiche).
- Une carte dont le « si » ne porterait que sur sa propre phrase serait comptée conditionnelle à tort : c'est une
  limite nommée (`limits.md#portee-du-si`) ; la portée écrite par le compilateur dans l'artefact la lèverait.

## Corps

La règle, mot pour mot (8.3.3) : « Un texte d'effet peut inclure « si ... ». Tant que cette clause n'est pas satisfaite,
les effets mentionnés après la clause « si » ne peuvent pas être résolus. »

La FAQ officielle de EB05-033 (Nico Robin), mot pour mot : « *If my Leader does not have the {Straw Hat Crew} type, or
the number of DON!! cards on my field is not at least 6 less than the number on my opponent's field, can I still use
this card's [On Play] effect to add up to 4 DON!! cards from my DON!! deck and rest them?* » — « *No, you cannot.* »

## Origine

`src/Plugin/OnePieceCardGame/document/deck-analyse/kpi-effect.md#groupes` ; FAQ `qa_eb05.json` (gitignorée, lue dans le
checkout principal le 2026-11-23).
