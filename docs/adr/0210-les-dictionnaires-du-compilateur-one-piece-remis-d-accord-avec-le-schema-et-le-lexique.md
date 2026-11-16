# ADR 0210 — Les dictionnaires du compilateur One Piece remis d'accord avec le schéma et le lexique

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/1.3.1 (huit points, « un seul ADR pour cette task, qui dit chaque montée ») — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/1.3.1-les-dictionnaires-apres-le-schema-et-le-lexique.md`

## Contexte

Écrire `CardAst.schema.json` (E4/1.2) et le lexique anglais (E4/1.4) a mis au jour ce que les dictionnaires de la
E4/1.3 ([ADR 0209](0209-les-dictionnaires-du-compilateur-one-piece-se-referent-aux-mots-clefs-par-role.md)) ne portent
pas ou portent mal : aucune préposition de zone (la famille `zones` reconnue à 8,4 % des occurrences), aucun joueur qui
applique l'effet (le schéma y suppléait par `PlayerNode`), une définition de `character_card` que les cartes
contredisent, aucun filtre sur le (Symbole) Contre, une fenêtre qui porte la phase dans son identifiant, une ligne
imprimée sans entrée (`during your opponent's turn`), et des lignes du recensement rattachées à deux entrées sans le
dire. La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR.

## Décision

Chaque fichier changé monte en **1.1**, et un fichier de la version précédente signifie ce qui suit :

- **`zones.json` et `Zones.schema.json` 1.1** — `kind` gagne `direction`, et trois entrées : `source` (« from »),
  `destination` (« to », « at », « back in »), `location` (« in », « on ») ; `rule: null`, le règlement ne les
  définit pas (3.1.2.1 dit seulement qu'une condition « s'il y a » sans zone lit le terrain). **L'artefact ne porte
  pas la direction comme une valeur** : c'est le champ qui tient la zone (`Instruction.from`, `Instruction.to`,
  `Selector.zone`). Un `zones.json` 1.0 nomme les mêmes zones sans leurs prépositions.
- **`selector.json` et `Selector.schema.json` 1.1** — `categories` gagne `self_player` (4.2.1), le joueur qui applique
  l'effet ; `filters` gagne `has_counter` (2.10), nié pour « without a Counter » ; `character_card` est redéfinie
  « une carte de catégorie Personnage, où qu'elle soit » et perd sa règle, parce que le texte anglais l'imprime pour
  une carte sur le terrain (OP01-003, EB01-001) là où 2.2.4.2 dit « hors de la zone de Personnage » ; les quatre
  lignes `Leader or Stage cards`, `Event or Stage card(s)`, `Character or Stage card` quittent l'`evidence` des
  catégories pour une liste `compositions` (`parts` + `evidence`) — une composition n'est la preuve d'aucune de ses
  parties —, et `Character or Stage card` (OP15-106, « play … from your hand ») se compose de `character_card` et non
  de `character` ; chaque filtre porte `valuesFrom`, `card-states` pour `state`, dont l'`evidence` est vide : ses
  lignes sont celles de `card-states.json`. Un `selector.json` 1.0 compte ces lignes deux fois et n'a pas de joueur.
- **`windows.json` et `Windows.schema.json` 1.1** — `at_start_of_main_phase` devient `at_start_of_phase`, et chaque
  fenêtre dit ce qu'elle lit en plus d'elle-même (`parameter` : `phase` ou `null`) ; la phase est une entrée de
  `phases.json`, lue du texte. Un identifiant 1.0 `at_start_of_main_phase` se lit `at_start_of_phase` avec la phase
  `main_phase`.
- **`durations.json` et `Durations.schema.json` 1.1** — `keywordReferences` gagne `opponents_turn` : « during your
  opponent's turn » (OP15-092) ne dit pas jusqu'à quand un effet dure, il dit pendant quel tour il est valide (« If
  you have 20 or more cards, during your opponent's turn, your Leader's base power becomes 7000 ») — la condition de
  validité de 10.2.12.1 imprimée sans crochets. Ce n'est donc pas une entrée de durée.
- **`lexicon.en.json` et `Lexicon.schema.json` 1.1** — `phases` entre dans la liste fermée des dictionnaires ; les
  formes `Refresh Phase(s)`, `Draw Phase`, `DON!! Phase`, `Main Phase`, `End Phase`, les six prépositions, `you`,
  `Counter`, `at the start of` (au lieu de `at the start of their next Main Phase`) et `during your opponent's turn`
  (forme de `keywords:opponents_turn`) y entrent, chacune avec ses cartes.
- **`CardAst.schema.json` 1.1** — ses `enum` suivent (`WindowId`, `CategoryId`, `FilterId`) ; `PlayerNode` et
  `Player` sont retirés : un joueur est un `Selector` de catégorie `self_player` ou `opponent_player`, la seule façon
  dont l'artefact le nomme ; `Subject` disparaît avec eux (`target`, `recipient`, `subject` sont des sélecteurs) ;
  `PhaseRef.player` devient `PhaseRef.owner` (un `OwnerId`, comme `ZoneRef.owner`) ; une fenêtre `at_start_of_phase`
  porte toujours sa phase. Un artefact 1.0 est refusé (`schemaVersion`).
- **Les comparaisons à une quantité calculée** (`equal to or less than the number of`, `the number of`, `there is`)
  ne reçoivent **aucune** entrée : elles sont comptées par `tools/onepiece/ast/card-ast-gaps.php` et laissées en reste
  nommé, pour la montée du schéma qui suivra le Set témoin (E4/5.1).

## Conséquences

- **Aucun artefact n'a été produit par un compilateur** : il n'y a rien à migrer. Les dix fixtures valides sont
  rejouées en 1.1 (trois remplacent un `PlayerNode` par un sélecteur `self_player`, `EB01-001` résout son filtre
  « without a Counter » en `has_counter` et perd son diagnostic `unresolved`) ; les douze fautives restent refusées
  pour leur raison.
- `phases.json`, `keywords.json` et les autres dictionnaires ne changent pas de version ; `CompilerDictionariesTest`
  lit désormais `phases.json` et tient la version de chaque fichier.
- Le lexique reconnaît la famille `zones` à 99,7 % des occurrences (8,4 % avant), et les cent textes réels de la
  E4/1.4 à 94,3 % des mots (89 % avant) ; une préposition se lit partout où elle est imprimée, y compris hors d'une
  zone (« equal to »), et la mesure est un plafond.
- Le validateur d'artefact (E4/3.2) lit ce schéma : ce qu'il tenait de `PlayerNode`, `Subject` ou `PhaseRef.player`
  se lit désormais sur `Selector` et `PhaseRef.owner`.

## Origine

Fiche 1.3.1 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
