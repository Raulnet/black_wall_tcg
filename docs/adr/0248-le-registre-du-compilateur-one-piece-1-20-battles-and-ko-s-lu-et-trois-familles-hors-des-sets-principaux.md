# ADR 0248 — Le registre du compilateur One Piece 1.20 : « battles and K.O.'s » lu, et trois familles hors des Sets principaux

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md`

## Contexte

La E4/5.1.22 mène les Sets qui ne sont pas un Set principal (`EB-…`, `ST-…`, `PRB-…`, les promotions) à zéro reste
`unnamed`, et avec eux le corpus entier. Deux décisions de Raulnet du même jour ferment deux familles du registre :

- l'[ADR 0265](0265-battles-and-ko-s-one-piece-est-un-seul-evenement-le-ko-par-ce-combat.md) dit que « When this
  Character battles and K.O.'s your opponent's Character » est UN événement — le K.O., par le combat qu'elle livre, du
  Personnage adverse que la carte combat. Le schéma 1.8 le porte entier : la feuille d'événement `ko` subie par le
  Personnage adverse, sa cause `battle` et l'AUTEUR de cette cause (`Cause.agent`) la carte elle-même. La task l'écrit
  pour tout le corpus (Isuka `OP02-094`, Chinjao `OP04-086`) ; la famille `battle_ko_event` n'a plus de reste ;
- l'[ADR 0266](0266-infliger-ou-subir-un-degat-one-piece-sans-precision-couvre-tout-degat.md) dit que « you deal
  damage » et « you take damage » sans précision couvrent tout dégât. `damage_event` attend toujours le champ du
  destinataire (montée 1.9), mais sa cause n'est plus une question.

Trois restes du périmètre ne sont nommés par aucune famille : un remplacement CRÉÉ par un Événement pour la durée du
tour (`EB02-030`), deux valeurs d'une caractéristique en alternative (`P-084`), deux objets d'un même « you have »
(`ST14-006`). La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst`
reste 1.8.

## Décision

**`card-ledger.json` et `CardLedger.schema.json` montent en 1.20.**

- **`battle_ko_event` sort** du dictionnaire : la forme se lit (ADR 0265), aucun reste ne la porte.
- **`granted_replacement`** (`EB02-030`, « [Counter] If any of your Characters would be K.O.'d in battle during this
  turn, you may trash 1 card from your hand instead. ») — débloquée par la montée 1.9 : une instruction dont la valeur
  est un effet de remplacement (8.1.3.4) et sa durée ; `Effect.replaces` ne porte que l'événement qu'un effet de la
  carte remplace lui-même.
- **`alternative_value`** (`P-084`, « all Characters with a cost of 3 or 4 cannot attack ») — lisible en 1.8 (un
  `FilterAny` de deux filtres `cost` `equal`), débloquée par une task du lecteur de filtres.
- **`coordinated_object`** (`ST14-006`, « If you have 6 or less cards in your hand and a Character with a cost of 8 or
  more ») — lisible en 1.8 (une `ConditionCompound` `and` au même sujet), débloquée par une task du lecteur de
  conditions, gardée contre un filtre coordonné (`OP16-005`).
- **`damage_event`** dit au présent que l'événement se lit sans cause (ADR 0266) et n'attend que le destinataire.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8) ; ni le lexique (1.26) ni un dictionnaire de compilation ne bougent.
- Les artefacts régénérés : quatre changent (`OP02-094`, `OP04-086`, `EB02-006`, `ST23-002`, tous vers « traitée »),
  aucun autre ; aucune carte ne recule, aucune carte des listes de deck ne change d'artefact. Les mesures sont dans la
  fiche E4/5.1.22.
- `hors-sets-principaux.md` porte les lectures et les restes nommés ; la fiche E4/5.1.22 met à jour les récapitulatifs
  de la montée 1.9 et des questions pour Raulnet.

## Corps

*(rédigé directement pour la E4/5.1.22, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md`, section
« Livrée ».
