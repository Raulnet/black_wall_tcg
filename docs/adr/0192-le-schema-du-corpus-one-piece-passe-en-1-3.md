# ADR 0192 — Le schéma du corpus One Piece passe en 1.3

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, par l'[ADR 0191](0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md) qui laisse le moyen à l'agent (« l'ordre de `sets`, ou un champ, au choix de l'agent, par version de schéma + ADR si le schéma bouge ») — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/3.1.1-une-ligne-par-impression-et-les-sets-du-selecteur.md`

## Contexte

L'ADR 0191 veut que le nom d'un Set soit le libellé entier du sélecteur de la liste officielle et que les Sets se
rangent par famille puis par numéro. Le schéma 1.2 du corpus normalisé
(`src/Plugin/OnePieceCardGame/Resources/Schema/Cards.schema.json`,
[ADR 0188](0188-le-schema-du-corpus-one-piece-passe-en-1-2.md)) disait autre chose de ces deux points : le `name` d'un
Set y était « le nom du Set, sans son code », et le normaliseur n'en gardait que ce qui suit le dernier saut de ligne
du libellé (`-L'HEURE DE LA BATAILLE DÉCISIVE-`, mais `BOOSTER -SANG ROYAL-` pour OP-10, que la source imprime sans
`<br>`) ; `sets` sortait dans l'ordre des identifiants de série, les decks de démarrage en tête.

## Décision

Le schéma passe en **1.3** :

- **le `name` d'un Set est le libellé ENTIER du sélecteur**, code compris et tel qu'imprimé
  (`BOOSTER -AVENTURE SUR L'ÎLE DE DIEU- [OP15-EB04]`, `DECK DE DÉMARRAGE EX -LUFFY ET ACE-[ST-30]` sans espace avant
  le crochet, `Carte promo`) : le `<br class="spInline">` et chaque suite de blancs de mise en page y deviennent une
  espace, les entités HTML sont résolues par la lecture de la page (2.1.1). Le `code` reste extrait à part ;
- **`sets` est RANGÉ** par famille — `OP`, `EB`, `PRB`, `ST`, puis `Carte promo` et `Carte d'autres produits` — puis
  par numéro croissant ; la famille est la suite de lettres qui ouvre le code (`OP15-EB04` est de la famille `OP`), le
  numéro la première suite de chiffres du code. Un Set d'une famille inconnue ou un libellé sans code inconnu se range
  après tous les autres, par libellé, et n'est pas refusé ; à rang égal, l'identifiant de série départage.
  L'ordre est porté par la position dans la liste, pas par un champ : aucune clef n'est ajoutée.

Aucune carte ni impression ne change de forme. La règle d'ordre vit dans une classe du plugin,
`Service/CardImport/OnePieceSetOrder`, que le normaliseur applique en écrivant `sets` et que le catalogue de `/cards`
applique en relisant les noms des `CardSet` (qui portent le même libellé) : `CardSet` n'a pas de colonne de position,
et le Core n'est pas modifié pour en ajouter une.

## Conséquences

- **Le corpus suivi est réécrit** (`src/Plugin/OnePieceCardGame/Cards/cards.normalized.json`), rejoué depuis le cache
  par `onepiece:cards:fetch --from-cache` sans aucun appel au site : seuls `version` et `sets` changent ; les 1 647
  cartes sont identiques à l'octet près, et le brut `cards.json` (1.1) ne bouge pas.
- **L'importeur ne lit que la 1.3** ; il écrit le `name` du corpus tel quel dans `CardSet::$name`, et ne recompose
  plus « nom + ` [code]` ». Une base importée en 1.2 voit le nom de ses 39 Sets mis à jour au premier passage.
- **Le test d'invariants du corpus vérifie l'ordre** de `sets` (`tests/Plugin/OnePieceCardGame/CorpusInvariants.php`),
  sur la fixture comme sur le corpus suivi.
- **Ce qu'un document 1.2 signifie** : seule la fixture `tests/Plugin/OnePieceCardGame/Fixtures/cards.normalized.sample.json`
  et le corpus suivi en existaient ; les deux sont réécrits en 1.3.

## Origine

La fiche 3.1.1, livrable 1 et 2 : « Le nom d'un Set est le libellé du sélecteur de la liste officielle, entier […]
Seuls le `<br class="spInline">` et les entités HTML sont résolus, les blancs repliés. Le préfixe n'est plus retiré » ;
« L'ordre est porté par le corpus normalisé (l'ordre de `sets`, ou un champ, au choix de l'agent, par version de schéma
+ ADR si le schéma bouge) et rendu tel quel par la liste des Sets de `/cards` ».
