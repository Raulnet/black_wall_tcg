# Task 03 — Process of Play et coûts

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Dépend de : 02. Débloque : 04 (les sorts ont besoin d'effets), 06.**

## Objectif

Jouer une carte devient une Discretionary Action réelle : la carte quitte la Hand, devient
Pending Chain Item, ses choix sont faits, son Total Cost calculé et payé, elle est
finalisée, les Reactions ont leur fenêtre, elle résout. Première tranche : une **Unit sans
capacité** jouée depuis la Main Phase, dont la résolution est « entre sur le Board » — le
seul cas complet de bout en bout sans exécuteur d'effets.

## Références

- Guideline §31-32 (Discretionary Actions), §38 (Playing a Card), §40-41
  (Pending/Finalized), §51 (Activated Abilities, même processus).
- Règles : **353** (The Process of Play) et la section « Playing Cards » qui la porte,
  444 (coûts), 429.2.b (un **sort** qui ajoute des ressources passe par la Chain — la
  frontière avec `[Add]`), 167 (le Rune Pool se vide au début de la Main Phase, ce qui
  autorise le flottement d'énergie à l'intérieur de la phase), 305 (finir la phase).
- `.agent/roadmap.md` : « Jouer une carte n'est toujours pas une [action légale] : coût
  (444), pile (325) et exécuteur d'effets manquent. » Cette tâche ferme les deux premiers.

## Existant

| Quoi | Verdict |
|---|---|
| `AddAbilities`/`AddAbility` + `RiftboundActivatedAdds` (+ runes : `floatingRunes`, `recycledRunes` sur `Boardgame`) | **Conserver.** C'est le système de production de ressources ; le paiement des coûts le consomme. Les commettre d'abord (voir README). |
| `RiftboundTurnActions` / `legalActions` de la Main Phase (305 + 164.2) | **Mettre à jour** : la liste s'allonge par le bas — une entrée « jouer X » par carte de la Hand dont le Total Cost est payable. |
| `AwaitingKind::Pay` (444), `Target` (355.8), `Choice` (355.3) — sans producteur | **Mettre à jour** : `Pay` gagne son producteur ici. `Target`/`Choice` seulement quand une carte du corpus l'exige (task-04) — pas d'avance. |
| `CardInstance`, `ZoneId`, zones de `Player` | **Conserver** ; vérifier que le déplacement Hand → Chain → Board est une opération de zone existante ou l'ajouter. |
| Tâche 316.3/167 « vider le Rune Pool à l'entrée en Main Phase » (roadmap, débloquée) | **À écrire ici** — le paiement rend enfin son effet observable. |

## Spécification

### 1. Le processus, pas par pas

Le Process of Play (353) est découpé selon le critère **tranché** de la task-02 — un pas
se termine là où une fenêtre d'opportunité s'ouvre, jamais au milieu d'une tâche imposée :

```
Command play:{instanceId}
   ↓  Chain → Pending → choix → paiement → Finalized                 (UN pas — rien ne peut
   │                                                                  s'insérer avant la
   │                                                                  finalisation)
   ↓  [Spells seulement] fenêtre de Reactions (chaque Pass = un pas)
   ↓  Resolve : la Unit entre sur le Board à sa Location             (un pas)
   ↓  Cleanup (minimal tant que task-05 n'existe pas — voir Hors périmètre)
```

**Amendement (2026-08-13, à la livraison — vérifié mot pour mot dans le règlement)** : une
Unit, un Gear ou une capacité `[Add]` finalisée **résout immédiatement** (337.2, 359.2 — le
Permanent quitte la Chain à la finalisation). La fenêtre de Reactions n'existe qu'avant la
résolution d'un **Spell** (359.3, 359.3.c) — c'est pourquoi l'exemple canonique du critère
de découpe, `Get Excited!`, est un sort. Jouer une Unit est donc UN pas de bout en bout, et
`AwaitingKind::Reaction` gagne son producteur **en task-04 avec les Spells**, pas ici.

L'exemple canonique du verdict est `Get Excited!` (ogn-008, task-04 pour sa résolution) :
payer et finaliser est le premier pas, appliquer la règle de la carte le second, et la
coupure est exactement la fenêtre où une Reaction peut annuler la résolution.

Une exception au « UN pas » de la finalisation : un **choix REQUIS d'un siège humain**
(Location, mode, cible, coût optionnel) insère son propre pas — le moteur s'arrête et
demande, c'est une Decision Request, pas une fenêtre. Un choix sans alternative réelle
(une seule Location légale, aucun mode, aucune cible) **ne crée pas de pas** : pas de
Decision Request à réponse unique obligatoire — même logique que « une tâche imposée
n'est pas une décision ». Une carte n'est `Played` qu'au bout (§38).

### 2. Ce que la première tranche joue

Les **Units sans texte de capacité** du corpus, et rien d'autre. Le CardAst dit lesquelles
(artefacts sans ability, ou abilities que la tranche ignore explicitement — voir ⚖️).
Le Chosen Champion depuis la Champion Zone est la tranche 2 : même processus, autre zone
d'origine. Les Spells attendent la task-04 : leur résolution EST un effet.

### 3. Les coûts (444)

- Modèle : Energy (générique) + Power par domaine, produits par les capacités `[Add]` dans
  le Rune Pool. Le Total Cost d'une carte vient de son entité/CardAst.
- **Payable ≠ payé** : `legalActions` liste « jouer X » si un paiement existe (calcul de
  faisabilité : runes prêtes + pool flottant) ; payer, c'est choisir **quelles** sources
  activer. Quand plusieurs combinaisons produisent le même paiement, c'est un choix du
  joueur → producteur d'`AwaitingKind::Pay` ; quand une seule existe, le moteur l'applique
  sans pas (règle du §1).
- **Activer une capacité `[Add]` pendant un paiement n'ouvre aucune fenêtre** (429.2) —
  même quand elle porte `[Reaction]`, keyword qui n'étend que son timing d'activation
  (`Dragonsoul Sage`, unl-093-219). L'activation reste à l'intérieur du pas en cours :
  payer `Get Excited!` en épuisant deux runes et un Seal est UN pas, quel que soit le
  nombre de sources activées.
- Un CPU paye via une politique nommée (task-07) ; première politique : la combinaison qui
  laisse le plus de runes prêtes.
- Le Rune Pool se vide à l'entrée en Main Phase (167) — tâche du tour à écrire, avant le
  premier paiement, pour que « flotter de l'Energy » ait la borne que la règle lui donne.

### 4. Codes de refus de la tranche

`cost_not_payable`, `not_in_hand`, `wrong_timing` (jouer hors de sa Main Phase sans
permission), `illegal_location` — créés avec leurs sites.

## Décisions ouvertes ⚖️

- **Le périmètre exact de « Unit vanilla ».** Proposition : partir du corpus réel — lister
  les Units dont le CardAst n'a que des keywords sans incidence à l'entrée sur le Board, et
  montrer la liste à Raulnet. Ce qui est écarté (Deathknell, triggers d'arrivée…) est nommé
  dans la roadmap avec « débloqué par task-04 » — écarter en silence est interdit.
- **Où vit le Total Cost** : lecture directe de l'entité `CardRiftbound` ou passage par le
  CardAst ? À trancher avec la décision d'architecture de la task-04 (même question :
  qu'est-ce que le moteur lit du savoir compilé ?).

## Critères d'acceptation

- Scénario complet en test fonctionnel : partie montée, Main Phase, `legalActions` propose
  « jouer X » pour une Unit payable et ne la propose pas quand le pool ne suffit pas ;
  la séquence de pas produit ses snapshots ; la Unit finit sur le Board ; l'état repasse
  Open ; les runes consommées sont épuisées.
- ~~La fenêtre de Reactions s'ouvre~~ **Corrigé à la livraison** : aucune fenêtre sur une
  Unit (337.2) — deux tests assertent l'absence (`test_playing_a_unit_never_grants_priority_
  to_anyone`, `test_the_opponent_is_never_asked_for_a_reaction`). Le producteur de
  `reaction` et la politique `pass_always` passent à la task-04.
- Un `[Add]` pendant le paiement reste hors Chain (test de non-régression sur 429.2 vs
  429.2.b).
- `make test`, `make stan`, roadmap mise à jour (la ligne `legalActions` s'allonge).

## Hors périmètre

Les Spells et toute résolution d'effet (task-04) ; les Activated Abilities autres que
`[Add]` (task-04, même processus que jouer une carte) ; le Cleanup complet (task-05 — ici
seulement le point d'accroche : un appel nommé, vide, à l'endroit exact où la 353 le
place) ; le Standard Move (task-06).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Ce que la Main Phase offre, et le Rune Pool de la 316.3 — déménagé de `.agent/moteur.md`

- [x] `mulligan` (117) et `none` — la tranche verticale de la règle 117
- [x] `discretionary` (410.1) — la Main Phase attend le joueur actif, et sa liste **s'est allongée
      par le bas** comme annoncé : la 305 (ne rien faire, finir la phase), plus les deux capacités
      de la 164.2 que porte toute rune de base — l'épuiser pour 1 Energy (164.2.a), la recycler au
      fond du Rune Deck pour 1 Power de son domaine (164.2.b, 416.1.b) — et depuis la task-03
      **jouer une carte** (353) : le coût (444) et la Chain (325) sont écrits, et une unité sans
      capacité va jusqu'au bout sans exécuteur d'effets, sa résolution étant « elle entre sur le
      Board » (359.2.c).

- [x] **316.3** — le Rune Pool de chaque joueur se vide à l'entrée en Main Phase. **Écrite par la
      task-03** (`TurnTaskId::MainRunePool`), et elle a coûté une subtilité qu'il vaut mieux avoir
      lue : 316.2 rend la tâche Outstanding **dans** la Main Phase, donc cette position du tour est
      la seule à porter une tâche *et* à attendre un joueur ensuite. `TurnTaskId::at()` ne peut pas
      les distinguer — c'est le même endroit et deux moments —, d'où `Boardgame::mainPhaseIsOpen()`
      (un fait, pas une dérivation : la 164.2 peut remplir un pool une seconde plus tard) et
      `TurnTaskId::advancesPosition()`, `false` pour elle seule. Son effet reste invisible tant que
      rien ne peut ajouter de ressources entre la 317.2.d et elle ; elle deviendra observable avec
      la première capacité activable **hors** de la Main Phase.
- [ ] **316.4** — « at the start of Main Phase game effects take place », la seconde tâche que la
      316.2 rend Outstanding. Écartée pour la raison des deux autres tâches vides du tour : il n'y a
      pas d'`EffectExecutor` pour les accueillir. Elle rejoindra 315.2.a.1 et 317.1.a en même temps
      qu'elles, et pas avant — l'ajouter seule coûterait un snapshot par tour pour rien.
