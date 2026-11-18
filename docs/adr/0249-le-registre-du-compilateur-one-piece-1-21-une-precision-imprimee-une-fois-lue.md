# ADR 0249 — Le registre du compilateur One Piece 1.21 : une précision imprimée une fois lue

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.23-une-precision-imprimee-une-fois.md`

## Contexte

L'[ADR 0268](0268-une-precision-imprimee-une-fois-one-piece-vaut-pour-tous-les-groupes-qu-elle-accompagne.md) dit
qu'une précision imprimée une fois — un complément, une source, une relative, un compte, un possessif ou un état —
vaut pour tous les groupes ou toutes les actions qu'elle accompagne, avec ou sans virgule, placée après ou devant. La
E4/5.1.23 l'écrit pour tout le corpus, dans le schéma `CardAst` 1.8 : un complément après une alternative de deux
descriptions, une source après le dernier de plusieurs objets d'un même verbe (une série comprise), un possessif et
ses épithètes devant le premier, un compte après le second modificateur, une valeur fixée une fois pour deux groupes,
la conjonction de deux noms ou de deux catégories sous `all`. Cinq familles du registre attendaient cette réponse ou
cette lecture. La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR.

## Décision

**`card-ledger.json` et `CardLedger.schema.json` montent en 1.21.**

- **`trailing_complement`, `shared_source`, `shared_count` et `coordinated_groups` sortent** du dictionnaire : leurs
  formes se lisent, aucun reste ne les porte. Ce qui en reste change de famille sans rien perdre : la branche sans
  catégorie de `OP11-022` et `EB02-059` (« … Character card or [Megalo] with … ») relève d'`alternative_in_group`
  (montée 1.9) ; `EB03-042` garde `alternative` et `alternative_zone` ; « if you have [Portgas.D.Ace] and
  [Monkey.D.Luffy] Characters with 6000 base power » (`ST30-016`) relève de `coordinated_object`.
- **`shared_relative`** n'attend plus une décision mais une lecture (`task`) : la relative vaut pour les deux groupes
  (ADR 0268), la forme passive « have their effects negated » n'est pas au lexique.
- **`plural_anaphora`** et **`coordinated_object`** disent au présent ce que l'ADR 0268 leur donne : la seconde
  sélection de `OP07-059` porte le possessif et l'état ; `ST30-016` est la seconde carte de `coordinated_object`.
- **`game_result_replacement`** dit au présent que son sens est tranché
  ([ADR 0267](0267-l-effet-de-nami-remplace-la-regle-de-defaite-par-deck-vide-one-piece.md)) : seule la montée 1.9
  l'attend.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8) ; ni le lexique (1.26) ni un dictionnaire de compilation ne bougent.
- Dix-sept artefacts changent ; onze cartes passent traitées, une passe de non lue à partielle (`OP16-015`), et trois
  lectures fausses en place sont corrigées (`OP14-084`, `OP06-086`, `EB03-021`) ; aucune carte ne recule, aucune
  carte des listes de deck ne change d'artefact. Les mesures sont dans la fiche E4/5.1.23.
- `instruction.md` (`#precision-partagee`, `#valeur-coordonnee`) et `selector.md` (`#complement-partage`,
  `#conjonction-sous-all`) portent les lectures ; la fiche E4/5.1.23 met à jour les récapitulatifs de la montée 1.9
  et des questions pour Raulnet.

## Corps

*(rédigé directement pour la E4/5.1.23, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.23-une-precision-imprimee-une-fois.md`, section « Livrée ».
