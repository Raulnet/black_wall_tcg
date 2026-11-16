# ADR 0220 — Le schéma `CardAst` One Piece 1.5 : une anaphore reprend l'alternative, l'événement change de zone

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/3.1.1, sur le cadrage de Fable au lancement de la task (« la correction propre est qu'un
`refersTo` puisse nommer le conteneur de l'alternative » ; « si c'est un champ de plus, même montée et même ADR ») —
forme rédigée par l'agent de la task ; les deux décisions de Raulnet qu'elle écrit (`attack`, `also`) sont citées mot
pour mot
**Task** : `docs/tasks/one-piece/E4-compilateur/3.1.1-l-assembleur-et-les-rapports-sur-le-schema-1-2.md`

## Contexte

La montée 1.1 → 1.4 (E4/1.2.1 à E4/2.4.2) avait laissé à l'assembleur cinq restes qu'aucun champ ne pouvait porter :

- **six lectures rendues non résolues par la E4/2.4.2** parce qu'elles étaient fausses : « add **it** to your hand »
  après « reveal X or Y » (`EB03-010`, `OP12-006`, `OP12-017`, `OP12-086`, `OP16-118`) et « **the selected card** »
  après « Select your Leader or 1 of your … Characters » (`OP14-060`) désignent l'option APPLIQUÉE, qu'aucun sélecteur
  ne nomme : `refersTo` ne pouvait nommer qu'un sélecteur ;
- **l'événement remplacé écrit après les instructions** (`Effect.replaces`) : une anaphore ne reprend qu'un nœud
  antérieur, si bien que « If … would be removed from the field …, you may add **it** to the top of your Life cards …
  instead » (`OP11-101`) ne pouvait pas reprendre la carte de l'événement, imprimée avant ;
- **l'événement d'une fenêtre sans zone ni durée** : « When a DON!! card on your field is returned **to your DON!!
  deck** » (20 cartes), « is returned **to the owner's hand** » (`EB02-023`), « is trashed **from your hand** by an
  effect », « is played **from your trash** », « would be K.O.'d in battle **during this turn** » (`EB02-030`) ;
- **l'alternative entre deux caractéristiques comme objet d'une condition** (« If your Leader has the {FILM} type or
  the <Strike> attribute », `OP13-025`) : `ConditionLeaf.object` n'acceptait pas de `FilterAny` (relevé de la 2.3.2) ;
- **une carte sans face anglaise** se disait par un diagnostic `unresolved` sans nœud, que trois lecteurs devinaient.

## Décision

`CardAst.schema.json` monte en **1.5** ; un artefact 1.4 est refusé (`schemaVersion`). Un artefact 1.4 signifie ce
qui suit :

- **`Selector.refersTo` peut nommer une ALTERNATIVE antérieure** — l'instruction-conteneur sans verbe ni prédicat dont
  chaque option ouvre sur une instruction à cible : l'anaphore désigne ce que l'option appliquée a désigné. Le
  validateur (`OnePieceAstIntegrity::EARLIER_REFERENT`) l'accepte une fois les options parcourues, jamais depuis
  l'intérieur de l'alternative. Un artefact 1.4 ne nomme que des sélecteurs ; ses « it » après une alternative sont
  ouverts.
- **`Effect.replaces` s'écrit avant `instructions`** (après `condition`), l'ordre où le texte l'imprime, et sa cible
  entre dans la portée des clauses. En 1.4, il venait après, et rien ne le reprenait.
- **`ConditionLeaf` gagne `from`, `to` (des `ZoneRef`) et `duration`** (une `DurationId`), exigés, `null` quand le
  texte ne les imprime pas : la zone que l'événement fait quitter ou atteindre et la durée sur laquelle il est attendu.
  En 1.4, un événement suivi d'une zone ou d'une durée n'était pas lu.
- **`ConditionLeaf.object` peut être un `FilterAny`**.
- **Le code de diagnostic `no_face`** dit une carte sans face dans la langue de référence (`node` et `source` à
  `null`) ; en 1.4, c'était un `unresolved` sans nœud.

`card-ledger.json` et `CardLedger.schema.json` montent en **1.2** : `passive_event`, `also_permission`, `alternative`
et `relative_clause` disent au présent ce qui les a débloquées ou ce qui reste ; neuf familles que les fiches avaient
nommées sans les ranger entrent, chacune avec une carte qui l'imprime — `time_permission`, `unless`,
`deferred_window`, `alternative_zone`, `alternative_recipient`, `alternative_verb`, `refresh_active`, `multicolored`,
`coordinated_subject`.

`effect-families.json` **ne change pas** (1.3) : `protection` élargie à `leave` par la E4/2.4.2 reste une seule
famille, lue dans la fiche avec son compte par motif.

## Les deux décisions de Raulnet que la documentation écrit et qu'un test tient

- « *attack, c'est l'action d'attaquer une unité adverse ou le leader, et donc ces cartes donnent une condition à la
  réalisation de l'attaque* » : une instruction `attack` est toujours une condition posée sur l'attaque que la règle
  définit (7.1), jamais une attaque — elle porte un prédicat (`can` / `cannot`). Aucune instruction `attack` résolue
  du corpus n'en est privée.
- « *Drapeau also, mais also peut aussi dire AND ou OR* » (ADR 0219) : le drapeau ne se lève qu'entre un auxiliaire et
  son verbe et en tête de « Also treat this card's name as » ; un « also » qui coordonne deux groupes ou deux actions
  reste en `_unparsed` et le nœud non résolu.

## Conséquences

- Les 2 941 artefacts sont régénérés en 1.5 ; les 64 fixtures et tests d'or passent en 1.5 (les trois champs, l'ordre
  de `replaces`, `no_face`), sans autre mouvement.
- Les six lectures de la E4/2.4.2 sont résolues, relues contre le texte anglais ; aucun nœud ne recule.
- Reste dehors, nommé : l'événement d'un effet que l'assembleur classe permanent (« If a Character is rested by your
  effect », `OP07-031`, `OP10-036`) — le schéma porte sa forme (le verbe `rest`, la cause), mais « If … » y ouvre un
  effet automatique que l'assembleur classe permanent ; le lire résolu sous cette catégorie serait faux
  (`window_in_clause`).

## Origine

Fiche 3.1.1 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
