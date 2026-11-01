# Specs — Workflow d'une partie Riftbound

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

Ces fichiers traduisent la guideline métier
`.local/boardgame/riftbound-guideline-boardgame-workflow.md` (87 sections, hors dépôt et
non suivie — **c'est pourquoi ces specs recopient tout ce qui engage** : un fichier hors
dépôt ne survit à rien) en chantiers exécutables contre le code tel qu'il est. Elles ne
remplacent ni la guideline (le *pourquoi* métier) ni `.agent/roadmap.md` (l'état de ce qui
est écarté et ce qui le débloque) : elles disent **quoi construire, dans quel ordre, sur
quoi s'appuyer, et quoi ne pas casser**.

## Comment lire une tâche

Chaque fichier suit la même grille :

| Section | Ce qu'elle dit |
|---|---|
| Objectif | Le comportement de jeu obtenu à la fin, jamais une liste de classes |
| Références | Sections `§N` de la guideline + numéros de règles (index : `src/Plugin/Riftbound/document/RULES_INDEX.md`) |
| Existant | Ce qui est déjà écrit, avec le verdict **conserver / mettre à jour / refaire** |
| Spécification | Le contrat, phasé en tranches verticales testables |
| Décisions ouvertes ⚖️ | Ce qui doit être tranché **avec Raulnet** avant d'écrire le code concerné |
| Critères d'acceptation | Ce qu'un test doit prouver pour fermer la tranche |
| Hors périmètre | Ce que la tâche ne couvre volontairement pas |

## Étapes et chantiers

Depuis la task-235, une feature se découpe en **chantier → étape → task → tranche**. Un chantier (`phase-3`, un Set,
un écran) est un dossier `docs/tasks/{chantier}/` ; chacune de ses étapes y a un `E{n}-{slug}/README.md` (objectif et
critère de sortie recopiés de leur source, table des tasks, six vagues `V0`–`V5`, ⚖️ à trancher), et le chantier une
fiche `VALIDATION.md` que Raulnet coche (`make checklist`). Les tasks restent ici, plates et numérotées : leur
appartenance à une étape est l'**en-tête d'une ligne** sous leur titre, que lit `make tasks-index` pour écrire
[`INDEX.md`](INDEX.md) — généré, jamais tenu à la main, vérifié par `make docs-check`. Les tasks d'avant la forme n'ont
pas d'en-tête et l'index les compte sans les lister. La méthode, les règles et les gabarits sont dans
[`.claude/DECOUPAGE.md`](../../.claude/DECOUPAGE.md) ; la décision dans
[ADR 0160](../adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md).

## Les tâches et leur ordre

```
01 Vocabulaire, Command, codes de refus      (petit, fonde le langage de tout le reste)
        │
02 Chain, Priority, Focus, Open/Closed       (le modèle d'état — aucun producteur encore)
        │
03 Process of Play et coûts                  (premier producteur de la Chain : jouer une carte)
        │
04 Exécuteur d'effets et Triggered Abilities (⚖️ décision d'architecture AVANT d'écrire)
        │
05 Cleanup                                   (victoire, morts, récursion — généralise l'existant)
        │
06 Standard Move, Combat, Showdown           (la dernière grande structure)

07 Décisions et orchestration    ─┐
08 Historique, Replay, What-If    ├─ transversaux : avancent tranche par tranche
09 Projections et Privacy        ─┘  au rythme de 02→06

10 UX : contrat front                        (démarre maintenant — consolidation, zéro pixel)
        │
11 UX : plateau jouable V1, clic seul        (suit la task-03 : montrer suppose de pouvoir jouer)
        │
12 UX : Chain, Reactions, animation des pas  (suit 02-03)
        │
13 UX : Combat, Showdown, V1.5 (D&D, log)    (suit 06)
        ╎
        ╎  ⚠️ 2026-08-16 — le JS de la vue de partie a été SUPPRIMÉ en entier
        ╎
19 Plateau V2 : le JS ne décide rien         (REMPLACE 11-13, en huit tranches)
```

**La task-19 succède aux tasks 11-13 et les rend historiques.** Le JavaScript du plateau a été
supprimé en entier le 2026-08-16 (décision Raulnet, commit `c0a05e5`) : ces onze modules portaient
de la logique métier — surlignage des cartes jouables calculé à l'écran, modale de paiement qui
pré-choisissait les runes, consommation directe de `legalActions`. Le HTML et le CSS sont conservés
intégralement, et la reprise se fait **interaction par interaction**, sur un principe unique : **le
JS rend et envoie un geste, il ne décide rien**. Les tasks 11-13 restent lisibles comme historique
de ce qui avait été appris, et leurs remontées au design restent valables — ce que le thème n'a pas,
il ne l'a toujours pas.

Le volet UX (10-13) dérive de `.local/design/boardgame_ux.md` (hors dépôt, comme la
guideline métier — les tasks recopient ce qui engage), validé le 2026-08-12 contre
`docs/getdesign.md` §12.9/§12.12 et le thème. Quatre arbitrages y sont rendus et écrits
dans les tasks : le `DecisionRequest` UX se réalise comme `awaiting` + `legalActions`
(aucune structure nouvelle, mapping des types dans la task-10) ; la file d'animation
consomme **les pas d'`advance`**, jamais un `events[]` (task-12) ; le Smart Pass est une
recommandation moteur à valider (task-12 ⚖️) ; et chaque composant visuel absent du thème
(Chain, emphase Combat, éventail de main…) se tranche **livraison design ou CSS custom**,
jamais une édition du thème (tasks 11-13 ⚖️).

02→06 est un ordre de dépendance réel, pas une préférence : la Chain sans carte à y poser
ne se teste qu'en unitaire, un effet sans Cleanup laisse des morts sur le Board, un Combat
suppose tout le reste. Les trois transversaux ont chacun une première tranche exécutable
**dès maintenant**, indépendante de 02 (voir leurs fichiers).

**La task-20 est hors série elle aussi** (`task-20-effect-text-et-might-bonus.md`, cadrée le
2026-08-17) : elle ne traduit pas la guideline mais une **perte de données mesurée** par la seconde
confrontation « dérivation contre guide » — `cards.normalized.json` perd l'Effect Text (règle 136)
et le Might Bonus (137) des 40 Equipment du corpus. Forme tranchée par Raulnet le jour même :
caractéristique imprimée à côté de `might` pour le bonus, section `effectTextAbilities` à part dans
l'artefact (schéma 2.151) pour le texte, jamais concaténé au Rules Text. Deck de contrôle :
`azir_emperor_of_the_sands_germany_rocklho`.

**La task-21 est hors série** (`task-21-registre-effets-et-arbre-compile.md`, cadrée le
2026-08-18) : elle ne traduit pas la guideline mais un **coût de forme mesuré** — 7 effets
exécutés sur les 41 du dictionnaire, et chaque effet de plus réédite quatre endroits
(`ExecutableEffect` et ses matrices, le `match` d'`EffectExecutor`, `step()` du compilateur).
Elle donne au dictionnaire de handlers de la décision n°1 (2026-08-12) sa forme scalable :
un registre de services taggés par `effectId` (un fichier par effet, contrat testé contre
`EffectDictionary.json`), et un arbre `CompiledNode` scellé à la place de la liste plate —
la porte d'entrée des nœuds structurels (`conditional`, `optional`…) que `UnsupportedNode`
compte en tête des refus. Ses tranches 1 et 3 se prouvent par une couverture identique octet
pour octet, la 2 par « mêmes comptes, mêmes cartes, mêmes motifs » (le garde générique des
champs peut renommer des détails, et tout mouvement de compte est une découverte validée
avec Raulnet) ; seules les 4+ font bouger les chiffres, dans le bon sens.

**La task-14 est hors série** : elle ne traduit pas la guideline workflow mais « Le cycle du
plan » (`.agent/plan-de-deck.md`, guideline corrigée le 2026-08-14) — le dériveur de playbook v1,
borné au mulligan, avec sa confrontation `measure`/`oracle` dans la même task. Elle ne dépend
d'aucune task 02→06 (le mulligan est décidé par les politiques existantes) et son successeur
nommé est « Persister le `MulliganOutcome` » (roadmap), qui rend le temps 3 observable.

## Arbitrages déjà rendus — la guideline ne les rouvre pas

La guideline a été écrite hors du dépôt. Sur cinq points elle décrit une solution que le
projet a **déjà essayée ou explicitement refusée**, avec la raison documentée. Opus doit
suivre la colonne « Décision du dépôt », pas la lettre de la guideline — et si un de ces
points doit être rouvert, c'est une conversation avec Raulnet, pas un choix d'implémentation.

| Guideline | Décision du dépôt | Où c'est documenté |
|---|---|---|
| §63 — boucle serveur `while AI` | **Refusée et démontée.** `POST /advance` fait UN pas ; le client rappelle tant qu'un pas revient. Le navigateur donne le rythme, jamais la décision. La boucle de la guideline est réalisée côté client. | `.agent/routing.md`, `docs/getdesign.md` §12.12 |
| §72-73 — `Game History` avec événements séquencés | **Pas de structure `events[]` à côté des snapshots.** Chaque pas écrit son snapshot : la suite des états EST le flux. L'historique = snapshots (l'état) + `session_decisions` (le pourquoi). §74 (causalité) s'ajoute à ces deux structures, jamais en troisième. | §12.12, `.agent/database.md`, task-08 |
| §9-10 — six statuts logiciels (`CREATED`…`FINISHED`) | **`SessionStatus` garde ses trois valeurs.** `draft`/`abandoned` sont écartés nommément (avec ce qui les débloquerait), le renommage `in_progress`→`playing` est refusé. Les états de la guideline sont un cycle conceptuel, pas des colonnes. | `.agent/roadmap.md` « Mis de côté » |
| §78 — `gameVersion` | **Existe : c'est `seq`.** `POST /action` prend `{seq, actionId}`, un `seq` périmé rend `409`. Politique : rejet, jamais revalidation silencieuse. Ne pas introduire un second compteur. | `.agent/routing.md` |
| §75-76 — enregistrer chaque résultat aléatoire | **Satisfait par construction, autrement.** `Boardgame::randomizerFor('op:…')` dérive un flux par opération nommée depuis le seed : tout tirage est reproductible sans être enregistré, et un snapshot reprend sans compter la consommation d'aléa. RFT-GAME-026/027 tiennent ; ne pas ajouter un journal de tirages. | docblocks `Boardgame`, `CLAUDE.md` racine |

Trois correspondances de vocabulaire, pour qu'Opus ne crée pas de doublon :

| Concept guideline | Dans le code |
|---|---|
| `Decision Request` (§61) | `projection.awaiting` — `AwaitingKind`, vocabulaire fermé de 9 valeurs, chacune citant sa règle, `producers()` asserté par test |
| `Decision Provider` (§5, §62) | `SeatController` (`human`/`cpu`) + `behaviour` opaque côté Core, liste fermée côté plugin (`RiftboundSeatPolicyResolver`) |
| `Command` (§36) | `{seq, actionId}` sur `POST /action` + les pas d'`advance`. Le mot est adopté dans specs et docblocks ; **ne pas renommer les routes ni les champs existants** |

## Décisions ouvertes ⚖️ — l'index

Chaque tâche détaille les siennes ; celles-ci bloquent plus d'une tâche et doivent être
posées à Raulnet au moment indiqué, **pas toutes d'avance** :

1. **Source des effets exécutables** — **tranchée (Raulnet, 2026-08-12)** : le CardAst
   est la source unique, exécuté par un dictionnaire de handlers PHP — un par `effectId`
   du vocabulaire fermé, jamais un par carte. Lua reste le mécanisme d'extension futur.
   Détail dans la task-04.
2. **Accès au snapshot brut** — **tranchée (Raulnet, 2026-08-12)** : `state` reste servi
   tel quel — R&D mono-joueur, le projet publie ses mesures. Si le besoin naît, la parade
   nommée est de réserver la lecture de `state` à `ROLE_ADMIN` — pas une des trois pistes
   de la roadmap. La discipline « un écran lit `projection`, jamais `state` » reste
   entière (task-09).
3. **Découpe des tâches moteur** — **tranchée (Raulnet, 2026-08-12)** : un pas se termine
   là où une **fenêtre d'opportunité** s'ouvre, jamais au milieu d'une tâche imposée.
   Channel 2 runes = UN pas malgré deux mouvements ; jouer `Get Excited!` (ogn-008) =
   payer et finaliser (un pas), fenêtre de Reactions, résoudre (un pas) — parce qu'une
   Reaction peut s'insérer entre les deux et annuler la résolution. Détail dans la
   task-02.
4. **`Cleanup` et l'enum `Phase`** — **tranchée (Raulnet, 2026-08-12, sur relecture de la
   règle)** : la 318 fait du Cleanup une Outstanding Task déclenchée après chaque Move,
   résolution ou transition (319), répétée au point fixe (322) — jamais une position du
   tour. L'enum reste à six ; le septième emplacement de la maquette est une erreur à
   remonter à la spec de design. Détail dans la task-05.
5. **Rétention des snapshots** — **tranchée (Raulnet, 2026-08-12)** : ne rien élaguer.
   L'immuabilité (RFT-GAME-025) reste absolue ; la question ne se rouvrira que sur un
   coût **mesuré** qui fait mal, et jamais avant la preuve de déterminisme (task-08,
   tranche 1) qui rendrait une reconstruction possible. Détail dans la task-08.

## Méthode de travail — non négociable

- **Raulnet suit chaque étape.** Pas de sous-agent qui implémente dans son coin, pas de
  tranche « surprise » : chaque tranche est annoncée, faite, montrée. Les décisions ⚖️
  s'arrêtent et se demandent.
- **Tranches verticales testées.** Une tranche = un comportement de jeu observable + ses
  tests + la doc à jour (cocher/déplacer les lignes de `.agent/roadmap.md` concernées).
  Pas de squelette de six classes vides « pour préparer la suite ».
- **`make test` dans le conteneur, jamais `php bin/phpunit` sur l'hôte** (38 fausses
  erreurs de driver). `make stan` doit rester muet ; la baseline ne grossit jamais.
- **Conventions** : `.agent/conventions.md` (méthodes < 50 l., classes < 10 méthodes,
  ≤ 10 dépendances). Le moteur de tour est une **fonction pure** d'un `Boardgame` — aucun
  collaborateur de persistance n'y entre, c'est le Core/Service qui écrit.
- **Une règle se cite par son numéro** dans les docblocks du plugin — et jamais dans le
  `CLAUDE.md` racine. Vérifier un numéro par `grep -nE "^NNN\."` sur le règlement, jamais
  de mémoire. **Depuis la task-47, ce choix est mesuré** : `docs/rules-citations.md` recense
  **15 695 citations sur 1 141 règles**, et `make rules-check` rougit quand le recensement
  cesse de correspondre — donc quand une citation est ajoutée sans régénérer, et quand une
  citation pointe vers un numéro qui n'existe pas.
- **Un seul chemin pour démarrer et jouer une partie.** Commande, API et simulateur
  traversent `RiftboundStartGameSession` / `RiftboundAdvanceSession` ; toute la stratégie
  du projet (analyse → simulation → parties réelles) suppose que ça reste vrai.
- **Écarter est permis, écarter en silence non.** Tout ce qu'une tranche ne fait pas est
  nommé — dans `.agent/roadmap.md` « Mis de côté », avec ce qui le débloquerait.

## Quand un nouveau Set sort

Un Set apporte **deux** choses, et elles n'ont ni le même outillage ni le même risque : un
**règlement** révisé et des **cartes** neuves. Le premier est outillé de bout en bout, le second
a sa propre discipline (`docs/CARDAST.md`) et sa task jumelle est nommée dans
`.agent/roadmap.md` « Mis de côté ».

Pour le règlement, le point d'entrée est **`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le
règlement »** : sept étapes, chacune avec sa commande et son critère de vert. Trois choses à en
retenir avant même de l'ouvrir :

1. **le risque n'est pas la conversion, c'est la RENUMÉROTATION.** Une révision qui décale
   `432 → 433` rend fausses des centaines de citations **sans qu'une ligne ne plante** ;
   `make rules-diff` est le seul outil qui le voie ;
2. **`make rules-impact` dit ce que ça touche**, par nature — un `sed` proposé pour le
   documentaire, une ligne de task pour le structurel, une note datée pour l'historique ;
3. **aucun import en base avant que ce rapport soit TRAITÉ** — chaque ligne cochée, renumérotée
   ou ouverte en task. Importer d'abord ferait servir par `/rules` une numérotation que le code
   cite encore à l'ancienne.

**Les règles nouvelles sont le point d'entrée de la task d'accompagnement du Set**, dont
`rules-impact` écrit le squelette : une ligne = une règle = une tranche à tarifer par
`riftbound:effects:coverage`, comme les quarante-quatre précédentes. Elle se crée quand on décide
de la faire — le rapport ne la pose pas dans `docs/tasks/`, il la propose.

## Travail non commité à intégrer d'abord

Trois fichiers sont dans l'arbre sans être commités : `Game/Action/AddAbility.php`,
`Service/GameSetup/RiftboundActivatedAdds.php` et son test. C'est la généralisation des
capacités `[Add]` à toutes les cartes jouables (429.2). **Première chose à faire** : les
lire, vérifier `make test`, et les commettre (chemins explicites, jamais `git add -A`) —
la task-03 s'appuie dessus.
