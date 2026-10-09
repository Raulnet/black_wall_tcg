# ADR 0048 — Schéma Boardgame 1.35 — `turnLedger`, le registre des faits du tour (383.1.b)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-06
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-75, option A, confirmé par Raulnet
**Task** : `docs/tasks/task-75-les-compteurs-par-tour.md`

## Contexte

Seize cartes du corpus demandent la même chose sous trois formes grammaticales : « *the [Nth] time
[quelque chose] each turn* ». Le compilateur les refusait par leur nom — `unsupported_trigger:
filters`, `unsupported_trigger_restriction: ordinal`, `static:condition:ordinal_occurrence`,
`static:cost_modifier:appliesToOrdinal` — et la task-71 avait déjà écrit ce qui manquait : « *un
compteur par tour, que rien ne porte* ».

```
383.1.   Triggered Abilities can usually be recognized by … the phrase "the [Nth] time" followed by
         a game action or event.
383.1.b. If an ability triggers "the [Nth] time" something happens and that trigger condition is
         met multiple times simultaneously, the ability's controller picks one of those instances
         to serve as the trigger condition. The ability triggers only once, due to the chosen
         condition.
```

Rien sur un plateau ne répond à « combien de fois cet événement s'est-il produit ce tour ? » :
`Boardgame::$scoredThisTurn` (470) est le seul registre de tour et ne compte qu'un Battlefield
scoré, et la file d'événements est vidée à chaque pas (`Boardgame` `#transitoire`).

## Décision

`Boardgame` gagne `turnLedger` : la **liste ordonnée des `EmittedEvent` du tour courant**, appendue
au seul site d'émission (`emit()`) et vidée là où `$scoredThisTurn` l'est (`advanceToNextTurn()`).
Le schéma monte en **1.35**.

Un compte est une **question posée au registre** (`TurnLedger::occurrencesBefore()`), jamais un
champ : un lecteur de plus ne touche donc pas au schéma.

## Conséquences

- **L'option B — des compteurs nommés `{event, seat|instance}` incrémentés à l'émission — est
  refusée** : chaque nouvelle question (« par siège », « par objet », « pendant la Beginning
  Phase ») y ajouterait une clef **et** une écriture, et la 383.1.b deviendrait inexprimable — deux
  faits simultanés y sont indiscernables une fois réduits à un entier, alors que la règle demande
  précisément de les ordonner.
- **Le coût est la taille du snapshot, et il est MESURÉ plutôt que supposé** : `Lux Proving Grounds
  / Garen Proving Grounds`, 30 parties, graines 1..30, **12 675 snapshots des deux côtés** —
  **31 795 octets par snapshot avant, 32 670 après**, soit **+875 octets (+2,75 %)** et
  403,0 Mo → 414,1 Mo au total. Le cadrage disait « si elle double, B est la réponse » ; elle ne
  double pas, et le motif est structurel : un tour porte quelques dizaines de faits à quatre champs,
  là où un snapshot porte deux decks, deux mains et deux Boards.
- **Un payload 1.34 se lit « aucun événement ne s'est produit ce tour »**, ce qui est la lecture
  **EXACTE** et non un défaut : rien ne comptait, et aucune des seize cartes ne compilait.
- **Ce n'est PAS l'`events[]` que §12.12 interdit.** Ce que le contrat d'état refuse est un flux
  d'événements **à côté** de la suite des snapshots, parce que cette suite EST déjà le flux d'une
  partie. Celui-ci vit **dans** l'état, ne porte que le tour courant, et n'est **servi à personne** —
  `projection` ne le porte pas et aucun pixel ne le lit. C'est un compteur de règle, de la même
  nature que la liste des Battlefields déjà scorés.
- **La relecture LÈVE sur un événement inconnu** (`EmittedEvent::fromArray()` appelle
  `GameEvent::from()`), la stance de `SuspensionStage::from()` : un fait qu'un moteur plus récent
  sait crier ne doit pas disparaître en silence d'un compte de la 383.1.

## Corps

**Le « quand » est tranché PAR LA RÈGLE et n'était pas un ⚖️** : un fait entre au registre **à
l'émission**, et « the Nth time » se lit **avant** que le détecteur ne place le déclenchement. La
383.1 compte des faits (« *the [Nth] time [something] happens* »), pas des exécutions — la 383.3.e,
qui compte des exécutions de capacité, est un autre compteur et reste hors périmètre.

**Un événement compte pour DEUX portées**, et ce sont les deux que les seize cartes emploient : le
**siège** de `seatIndex` (« *your second card each turn* », `reference.role: controller`) et
**chaque objet** que l'événement concerne — `sourceInstanceId` ou un participant (« *the first time
**I** move each turn* », 383.4.a). C'est la même paire que `TriggerListener::requiresTheSource()`
distingue déjà, donc aucun troisième axe n'a été inventé.

**La 383.1.b est tenue par l'ORDRE et non par une question** (⚖️ n°2, option A). Deux unités amies
qui meurent au même Combat Damage Step crient deux `permanent_killed` ; le registre étant rempli
fait par fait, le premier ne trouve rien avant lui (0 = N − 1, il part) et le second en trouve un
(1 ≠ 0, il ne part pas). La capacité part donc **une fois**, sur le premier de la file — un aveu
nommé : `session_decisions` n'a rien à porter, personne n'a décidé.

**L'option qui aurait posé la question — une attente `choice` de plus pour désigner l'instance — est
refusée d'avance** : zéro carte du corpus fait dépendre son EFFET de l'instance retenue
(`Wraith of Echoes` pioche 1 quelle que soit l'unité morte), donc la question n'aurait aucune
conséquence, et « une question sans conséquence ne se pose pas » (355.10.d.2 lue pour son principe).

**La position de l'événement courant se cherche par IDENTITÉ** et non par valeur, et c'est ce qui
rend le paragraphe ci-dessus vrai : deux morts simultanées produisent deux entrées indiscernables
champ pour champ. `emit()` appendant l'objet lui-même, l'identité est disponible tant que le pas
dure — c'est-à-dire exactement le moment où un déclenchement se détecte.

## Origine

Rédigé pour la task-75, tranche 1 ; les ⚖️ n°1 et n°2 sont ceux du dossier de cadrage, confirmés par
Raulnet le 2026-09-05.
