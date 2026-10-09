# Task 121 — la SOURCE des dégâts (417) : « *They deal damage equal to their Mights to each other* » — une unité qui frappe à la place de la carte

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 18 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : la source d'un dégât est
un fait de l'ÉVÉNEMENT (`EmittedEvent.source`, qui existe), et le montant une recette lue à
l'exécution (`DerivedAmount`, 101/116/119).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `f716d8de`, 2026-09-14)

`unsupported_field:deal_damage.source` — **6 cartes à obstacle unique**, la plus grande famille
restante après les Replacements :

| Carte | Le texte | La forme |
|---|---|---|
| `Challenge` (ogn-128-298) | *Choose a friendly unit and an enemy unit. They deal damage equal to their Mights to each other.* | DUEL : deux cibles, deux dégâts croisés |
| `Gentlemen's Duel` (ogs-008-024) | *Give a friendly unit +3 [M] this turn. Then choose an enemy unit. They deal damage equal to their Mights to each other.* | duel après un modificateur |
| `Marching Orders` (sfd-114-221) | *[Repeat] [3] … Choose a friendly unit anywhere and an enemy unit at a battlefield. They deal damage equal to their Mights to each other.* | duel, `[Repeat]` (82) |
| `Carnivorous Snapvine` (ogn-149-298) | *When you play me, choose an enemy unit at a battlefield. We deal damage equal to our Mights to each other.* | duel SOURCE ↔ cible |
| `Last Breath` (ogn-260-298) | *Ready a friendly unit. It deals damage equal to its Might to an enemy unit at a battlefield.* | un seul sens, source = une cible liée |
| `Alpha Strike` (unl-192-219) | *Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields.* | une RÉPARTITION — **reste refusée** (`distribution`, 119) |

```
417.   Deal — Spells, Units, Abilities, and other game effects may Deal Damage to units.
417.x  (la source d'un dégât : ce qui l'inflige ; 465.2 pour le combat)
```

Le champ `deal_damage.source` du CardAst dit QUI inflige : la carte (le défaut, lu) ou un objet
LIÉ (`target_binding` — « *it* », « *they* », « *we* »). Le compilateur refuse le second par son nom.
Ce que la source change : le **montant** (la Might de CET objet, lue à l'exécution — 359.3.f.4),
l'**événement** (`EmittedEvent.source` — un « *when I deal damage* » doit voir l'unité, pas le
sort), et la 355.15 (les cibles sont dans la table de l'item, pas dans le geste).

## Ce qui existe, `fichier:ligne`

- `Game/Action/` — le geste des dégâts (417 ; `Deal…`), `EmittedEvent::$source` (98) ;
  `Game/Effect/DerivedAmount.php:182-206` — `ofSourceStat()`, `ofModifiedStat()` (119), `ofCount()`,
  `ofCondition()` (116) ; il manque **« la Might d'une cible LIÉE au rang N »** ;
- `RiftboundEffectCompiler` — le refus `unsupported_field:deal_damage.source` ; `#executer-n-fois`
  (82, `[Repeat]`) ; la liaison `target_binding` (359.3.e.14, task-35) ;
- `Game/Layers/UnitMight` — la Might courante ; `docs/tasks/task-101-les-nombres-derives.md`.

## Spécification — deux tranches, un commit chacune

### T1 — la source liée

1. **⚖️ n°1 — un duel est DEUX pas de dégâts, chacun avec sa source** : **option A** — le
   compilateur déroule « *They deal damage equal to their Mights to each other* » en deux
   instructions `deal_damage` au MÊME rang de cibles (A frappe B avec la Might de A ; B frappe A
   avec la Might de B), chacune portant `source: binding N` et un `DerivedAmount::ofBoundStat(N,
   Might)` — la forme de plus. Les deux dégâts sont infligés « *to each other* », donc les deux
   Might se lisent AVANT le premier coup (359.3.f.4 : à l'exécution de l'instruction — et les deux
   instructions sont le même pas de résolution, un Cleanup n'ayant pas lieu entre elles, 321).
   **Option B** — un geste `duel` à part : un vocabulaire de plus pour deux dégâts.
2. **`EmittedEvent.source` porte l'UNITÉ** qui frappe, pas la carte : « *when I deal damage* »
   (à mesurer : quels écouteurs) voit l'unité ; `cause_kind` (355.9.a.2, 98) garde l'item qui
   RÉSOUT pour la mort qui en découle (« *with a spell* »).
3. **Alpha Strike reste refusée** (`distribution`, 119 — `UNREPRESENTED_FIELDS`).
4. Tests : Challenge — A(3) et B(5) : A prend 5, B prend 3, les deux lues avant le premier coup ;
   Gentlemen's Duel — le +3 s'applique avant le duel (359.3.d) ; Carnivorous Snapvine — la source
   est la carte elle-même en tant qu'unité posée ; Last Breath — un seul sens ; Marching Orders
   avec `[Repeat]` — deux duels, deux choix de cibles (820.2.a).

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **85/481/614**), la somme close des six, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Challenge, Gentlemen's Duel, Last Breath ou
   Carnivorous Snapvine. 0 gel. Le compte de duels résolus et de morts qui en découlent.
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive` — la forme de plus ;
   `make measures-index`.

## Hors périmètre — nommé

- **une répartition** (Alpha Strike, `distribution`) ;
- **« *when I deal damage* »** comme déclencheur : si un écouteur existe, il s'ouvre par la source
  posée ici — à mesurer, pas à écrire à part.

---

## Mesures

<a id="couverture-121"></a>
### La couverture — `make effects-coverage`, avant et après

| | jouables | sans effet | refusées | inertes |
|---|---|---|---|---|
| **avant** (`02679330`) | 85 | 482 | 613 | 4 |
| **après** (T1) | **89** | **483** | **608** | 4 |

`unsupported_field` descend de **30 à 25** cartes, et `deal_damage.source ×6` **disparaît**.

### La somme close des SIX — chacune nommée, aucune perdue

| Carte | Où elle atterrit | Pourquoi |
|---|---|---|
| `Challenge` (ogn-128-298) | **jouable** | `choose → choose → deal_damage → deal_damage` |
| `Gentlemen's Duel` (ogs-008-024) | **jouable** | `modifier:might:increase:this_turn → choose → deal_damage → deal_damage` |
| `Marching Orders` (sfd-114-221) | **jouable** | `choose → choose → deal_damage → deal_damage` |
| `Last Breath` (ogn-260-298) | **jouable** | `ready → deal_damage`, un seul sens |
| `Carnivorous Snapvine` (ogn-149-298) | **sans effet** (+1) | sa seule capacité est une DÉCLENCHÉE : elle compile désormais (`listeners()`), donc la carte n'a plus de refus — et n'a aucun `spell_effect` à exécuter |
| `Alpha Strike` (unl-192-219) | **refusée**, sous un AUTRE nom | `deal_damage.source` → **`deal_damage.distribution`** (417, la répartition d'un montant). C'est ce que le cadrage demandait : elle reste dehors, et son refus nomme désormais le travail qui la débloquerait |

**4 + 1 + 1 = 6.** Aucune sortante.

<a id="dix-cartes-et-pas-six"></a>
### Le champ est porté par DIX cartes, pas six — et les quatre autres butent ailleurs

Le backlog compte le **premier** refus de chaque carte, donc les six ci-dessus sont celles dont
`deal_damage.source` était l'obstacle de tête. Le champ est en réalité écrit par **17 nœuds sur 10
cartes**, mesuré sur les artefacts :

| Carte | Son premier refus, inchangé |
|---|---|
| `Dragon's Rage` (ogn-258-298) | `targeting_effect: choose:unrecorded_restriction` |
| `Strike Down` (sfd-107-221) | `targeting_effect: choose:filter:namedConditions:is_attached` |
| `Clash of Giants` (unl-110-219) | `targeting_effect: choose:filter:excludes` |
| `Rampage` (ven-083-166) | `unsupported_ability: additional_cost:optional:resource` |

Les quatre entreront quand leur propre obstacle tombera ; leur `source`, lui, est désormais lu.

<a id="la-grammaire-ecrit-its-de-deux-facons"></a>
### Ce que le corpus écrit réellement — 17 nœuds, mesurés avant d'écrire une ligne

| `source.role` | `amount.of.reference.role` | Nœuds | Ce que la carte écrit |
|---|---|---|---|
| `target_binding` | le **MÊME** `target_binding` | 13 | « *They deal damage equal to **their** Mights to each other* » |
| `target_binding` | `self` | 3 | « ***It** deals damage equal to **its** Might* » (`Last Breath`, `Strike Down`, `Alpha Strike`) |
| `self` | `self` | 1 | « ***We** deal damage equal to **our** Mights* » (`Carnivorous Snapvine`) |

**ZÉRO nœud ne nomme deux liaisons DIFFÉRENTES**, et c'est ce que la garde
`stat_ref:might:dealt_by_other` tient fermé : une carte où « *its* » désignerait un troisième objet
lirait sinon la Might du frappeur en silence.

<a id="aucun-ecouteur-de-degats"></a>
### L'émetteur de dégâts n'est pas écrit, et c'est une MESURE

Le cadrage rangeait « *when I deal damage* » hors périmètre en demandant de **mesurer** s'il existe
un écouteur. Les 1 180 artefacts ont été balayés : **34 identifiants d'événement distincts sont
écoutés par le corpus, et aucun n'est un événement de dégâts.** Aucun `GameEvent` n'est donc ajouté —
un verdict sans carte qui l'écoute est précisément ce que `UnemittedEventTest` refuse, la table
étant tenue fermée **sur les artefacts**.

Ce que la tranche pose à la place est ce que l'émetteur lira le jour venu : le champ `source` est
consommé, vérifié, et il **décide du référent du montant**. Un frappeur qui ne déciderait rien
d'observable est refusé par son nom (`deal_damage.source:printed_amount`, zéro occupant).

<a id="cause-kind-121"></a>
### `cause_kind` ne bouge pas, et un test le tient

Une mort par dégâts **LÉTAUX** (323.5) passe par `Kill::announce()` **sans item de Chain**, donc la
clef `cause_kind` est **ABSENTE** et « *when you kill a unit with a spell* » (355.9.a.2) ne part
pas — le sort a infligé des dégâts, il n'a pas tué. C'est ce que `Kill` `#avec-un-sort` écrivait
déjà ; ce que la task ajoute est la **preuve** qu'une source de dégâts ne déplace pas cette clef
(`RiftboundDamageSourceTest::test_a_death_that_follows_a_duel_carries_no_cause`).

<a id="cpu-121"></a>
### Les deux paires CPU — 30 parties, graines 1..30

| Paire | Score | Pas | Sans gagnant |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 226** | **0** |
| `Lee Sin Champion Deck` / `Baron Do Mf Things` | **24-6** | **12 520** | **0** |

**La paire de référence est IDENTIQUE au caractère près** (14-16, 17 226 pas), et c'est le résultat
attendu : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte une des six cartes, donc la
tranche ne devait rien y déplacer.

**La seconde paire joue une entrante**, `Challenge` étant au main deck des deux listes (3
exemplaires chacune) :

| | avant (`02679330`) | après |
|---|---|---|
| Victoires | 23-7 | **24-6** |
| Pas au total | 12 171 | **12 520** |
| `choose` résolus | 66 | **128** |
| `deal_damage` résolus | **0** | **62** |

**0 gel sur les 60 parties** — les deux paires terminent toutes leurs parties avec un gagnant.

<a id="duels-121"></a>
### Le compte de duels, et les morts qui en découlent

Mesuré sur les snapshots des 30 parties `Lee Sin Champion Deck` / `Baron Do Mf Things` — pour chaque
`Challenge` accepté, la fenêtre va de l'état qui suit la pose au premier état dont la Chain est
vide, c'est-à-dire la résolution et son Cleanup :

| | |
|---|---|
| `Challenge` joués (acceptés) | **31** |
| duels **résolus** (la fenêtre se referme) | **31** |
| parties concernées | **17 / 30** |
| unités passées du Board au Trash dans la fenêtre | **34** |
| leur `cause_kind` | **ABSENTE** pour les 34 |

**62 pas `deal_damage` pour 31 duels** — deux coups chacun, ce qui est la mesure directe du ⚖️ n°1 :
un duel est bien DEUX instructions et non une.

**Les 34 morts n'ont aucune cause**, et ce n'est pas un aveu mais la lettre de la règle : un duel
**marque** des dégâts (417.1.b), c'est la 323.5 qui tue au Cleanup suivant, et `Kill::announce()` y
est appelé sans item. Aucune ne peut donc déclencher un « *kill … with a spell* ».

## Journal des .agent

**`.agent/moteur.md`** — deux ajouts, aucune réécriture :

- sous `#un-montant-derive` : la **forme de plus** (`ofBoundStat`), la 359.3.f.1 lue à l'endroit —
  « *my* » et « *its* » dans la même phrase, deux référents, et c'est le FRAPPEUR qui décide ;
- sous `#la-charge-utile-dun-fait` : une phrase sur la source d'un dégât — elle est lue, elle décide
  du montant, elle ne décide **pas** de `cause_kind`, et aucun émetteur n'est écrit faute d'écouteur.

**`.agent/database.md`** — **AUCUNE ligne** : aucun schéma ne monte. La source d'un dégât est un
fait de l'ÉVÉNEMENT (`EmittedEvent::$source` existe depuis la 1.42) et le montant une **recette**
relue à l'exécution, donc la **1.47** reste la dernière. Aucun ADR de schéma pour la même raison.

**`.agent/routing.md`** — **AUCUNE ligne** : aucun genre d'attente, aucune forme de `detail`, aucun
identifiant de geste ne bouge. Un duel est deux pas d'une résolution que personne n'interrompt.

**`.agent/plateau.md`** — **AUCUNE ligne**, zéro JS, zéro CSS : rien de neuf n'est servi au
navigateur.

Index régénérés : `make measures-index`, `make check-anchors`, `make rules-index GAME=riftbound`
puis `make rules-check`.
