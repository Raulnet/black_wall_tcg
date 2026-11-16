# ADR 0219 — `leave` et `also` entrent dans le schéma `CardAst` One Piece 1.4

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/2.4.2 ; **le drapeau `also` est une décision de Fable, donnée au lancement de la task,
confirmée par Raulnet le 2026-11-16** (« *Pour moi Drapeau also, Mais also peu aussi dire AND ou OR* ») ; `leave` est la lecture du règlement par l'agent de la task, que Fable relit — forme rédigée par
l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/2.4.2-le-parseur-d-instructions-l-alternative-et-les-valeurs-calculees.md`

## Contexte

Le parseur d'instructions 2.4.1 laissait deux restes qu'aucun champ ni aucun verbe ne pouvait porter :

- **« removed from the field »** n'était la forme d'aucun verbe : 65 restes, dont 61 suivis de « by your opponent's
  effect(s) », la cause que le parseur lit déjà. Les cartes françaises impriment « quitter le terrain », et le
  règlement définit ce terme en 4.11 (« Quitter ») : **le déplacement d'une carte de la zone où elle est placée vers
  une autre zone**. Il ne le définit pas comme une réunion de `ko`, `trash` et `return` — il le définit par le
  changement de zone, dont ces verbes sont des cas.
- **« also »** (« This Character **can also attack** your opponent's active Characters », 14 instructions ; « **Also**
  treat this card's name as [X] », 9) : la permission et le nom sont lus, le mot ne l'était pas. « peut attaquer » et
  « peut AUSSI attaquer » ne disent pas la même chose à un moteur : le second ajoute à la règle (7.1, l'attaque du
  Leader adverse ou d'un Personnage épuisé) sans la remplacer.

La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR.

## Décision

Chaque fichier changé monte de version ; un fichier de la version précédente signifie ce qui suit :

- **`instructions.json` 1.3 — `leave` est un verbe** (règle 4.11) : quitter une zone, quelle que soit l'arrivée. Les
  cartes l'impriment au passif, sous une interdiction (« cannot be removed from the field by your opponent's
  effects ») ou un remplacement (« would be removed from the field »), la zone quittée étant le `from`. Un dictionnaire
  1.2 n'a pas `leave`.
- **`values.json` 1.1 — `also`** : ce que le lexique relie au drapeau `Instruction.also`. Un dictionnaire 1.0 ne l'a
  pas.
- **`lexicon.en.json` et `Lexicon.schema.json` 1.7** : `instructions:leave` a la forme `removed` (OP02-027, OP07-029,
  EB04-057) ; `values:also` la forme `also` (OP01-021, OP01-121, EB03-008) ; `values:for_every` gagne `for each of`
  (EB04-011, OP16-034, P-024), que la quantité `each of` coupait. Un lexique 1.6 n'a aucune de ces trois formes.
- **`CardAst.schema.json` 1.4** : `leave` entre dans `InstructionId` ; **`Instruction.also`, un booléen EXIGÉ**, dit
  que l'instruction s'ajoute à ce que les règles ou la carte permettent déjà sans le remplacer — après un auxiliaire
  (« can also attack ») ou en tête d'un impératif (« Also treat … ») ; `false` quand le texte ne l'imprime pas. Un
  artefact 1.3 est refusé (`schemaVersion`) : il n'a pas `also`, et une permission y est lue sans dire si elle s'ajoute.
  **« also » ailleurs qu'après `can`** : il n'est imprimé qu'en tête de « treat this card's name as », où le verbe dit
  déjà « un nom de plus » (2.1.3) ; le drapeau y est levé de même, le texte l'imprimant.
- **`effect-families.json` 1.3** : `leave` interdit ou remplacé est rangé dans `protection` — quitter le terrain réunit le
  K.O. et tout autre départ, et l'interdire protège de chacun. **À relire par Fable** : c'est élargir ce que la famille
  dit, de « empêche un K.O. » à « empêche un K.O. ou tout départ du terrain ».
- **`card-ledger.json` et `CardLedger.schema.json` 1.1** : `also_permission` est débloquée par la E4/2.4.2 et cet ADR ;
  `passive_event`, `for_every`, `number_of` et `alternative` disent au présent ce qui les débloque et ce qui reste.

## Conséquences

- **La réserve de Raulnet** : « also » peut aussi vouloir dire « et » ou « ou ». Le drapeau ne se lève donc qu'aux deux places où le corpus l'imprime avec le sens « en plus de la règle » — entre un auxiliaire et son verbe (« can also attack ») et en tête de « Also treat this card's name as » : 23 occurrences sur 23, recensées le 2026-11-16, aucune hors de ces deux places. Un « also » imprimé ailleurs n'est **pas** lu comme le drapeau : il reste en `_unparsed`, garde le nœud non résolu et sort `unnamed` au registre, jusqu'à ce que quelqu'un dise ce qu'il coordonne. Un test le tient (fiche 3.1.1).

- Les artefacts sont régénérés en 1.4 ; toutes les fixtures et tous les tests d'or portent `also` et `schemaVersion`
  1.4. 54 instructions lisent `leave` (46 résolues), 23 lèvent `also` (22 résolues) ; « removed from the field »
  ne laisse plus que 14 restes, des fenêtres et des conditions composées que la E4/3.1.1 lira.
- `protection` passe de 49 à 91 cartes dans l'index, dont la part de `leave` et celle des cartes que la E4/2.4.2 a
  sorties de `apart`.

## Origine

Fiche 2.4.2 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
