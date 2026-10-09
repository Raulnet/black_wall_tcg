# Task 181 — UNL, rangs 53 à 82 : de Scuttle Crab à Lillia, Fae Fawn

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, troisième task)**, part au merge de la 190 (les 189 et 190 — SFD à
zéro — s'intercalent après la 180, décision Raulnet du 2026-10-06). Règles du plan inchangées :
ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée), numéros **relus
dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement (le corpus aura 1 320
cartes : la couverture d'entrée se publie telle quelle), une carte qui n'entre pas garde un refus
nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS.

Cette task est **celle des jetons** : trois textes créent un Sprite ou une Reflection (187.2,
187.6), et deux font d'une Reflection une **copie** (477.1.b).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Scuttle Crab | 53 | unité | `unsupported_node` | `modifier:operation:grant_permission` | Ornn Fire Below The Mountain |
| Tricksy Tentacles | 54 | sort | `targeting_effect` | `move:filter:namedConditions:is_same_controller` | — |
| Vex, Mocking (×2) | 55 | unité Champion | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | Vex Champion Deck |
| Fate Weaver | 64 | unité | `targeting_effect` | `reveal:filter:statComparisons:energy_cost` | — |
| Crescent Strike | 72 | sort | `targeting_effect` | `deal_damage:reference` | — |
| Sprite Fountain | 78 | gear | `unsupported_node` | `activate_triggers:card_played` | Teemo Turbo Tempo, Ornn Fire Below, Orn Power Nexus 9 Seals |
| Diana, Lunari (×2) | 79 | unité Champion | `unsupported_trigger` | `role:self` | — |
| Hwei, Brooding Painter | 80 | unité Champion | `unsupported_node` | `type_branch` | — |
| Keeper of Masks | 81 | unité | `unsupported_node` | `create_token:undescribed_might:Reflection` | — |
| Lillia, Fae Fawn (×2) | 82 | unité Champion | `trigger_subject_unknown` | `self/unrecorded` | — |

Dix textes, treize impressions.

## 1. Scuttle Crab — « *(Units with 0 [M] can conquer and hold.) When you play me, draw 1. [Deathknell][>] Choose an opponent. They reveal their hand. You can look at their facedown cards this turn. Gain 1 XP.* » (808.1.c, 424.3.a, 129.4, 128.4, 730.1)

Le refus porte sur la **parenthèse** : « *Units with 0 Might can conquer and hold* » est un rappel
de règle, pas une capacité — relire ce que le règlement dit d'une unité à 0 Might qui conquiert
(467-471) et, si c'est la règle, la parenthèse se **lit comme un rappel** (la stance du `[Unique]`,
169), jamais comme une permission à accorder. Le Deathknell : révéler la main d'un adversaire existe
(97, `revealHand`) ; « *look at their facedown cards this turn* » est une **permission de lecture**
bornée au tour (128.4, 129.4) sur une information Private — ce que le masquage `projection`/`state`
sert au siège doit la connaître. Le Gain XP existe.

## 2. Tricksy Tentacles — « *Move any number of enemy units with the same controller and a total Might of 8 or less to a single location.* » (355.13, 355.9.b, 420.2.a, 449.1)

« Any number » avec borne sur le **total de Might** existe (161, `TargetRequirement::ANY_NUMBER`) ;
ce qui manque est la contrainte « **same controller** » entre les cibles — en Duel, « ennemies »
suffit à la satisfaire (un seul adversaire, 483.2.a) : la nommer comme satisfaite par construction
et l'écrire quand même pour X (le filtre existe pour le jour du Team mode). Une seule destination
pour toutes (449.1).

## 3. Vex, Mocking — « *[Shield]. [Tank]. When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield.* » (814, 815, 423.1, 383.1, 420.2.a)

Un déclencheur sur « *you Stun* » (le contrôleur est l'acteur, 411) dont l'effet déplace la source
vers **le lieu de l'événement** (`location_of_event_param`) : les faits d'un Stun au registre du tour
doivent porter le lieu de l'unité étourdie. Le Move optionnel existe (125). Le Stun d'une unité en
base ne déclenche pas (« at a battlefield »).

## 4. Fate Weaver — « *When you play me, look at the top 4 cards of your Main Deck. You may reveal a spell with Energy cost [4] or more from among them and draw it. Recycle the rest.* » (424.1, 416.5, 206)

Le lot regardé avec choix filtré existe (136, `PoolSelection`) ; le filtre par **coût en Energy**
est neuf — lu sur le coût imprimé (206). « *4 or more* » : écrire la comparaison pour X.

## 5. Crescent Strike — « *Choose a battlefield and an enemy unit there. Deal 4 to that unit and 1 to each other enemy unit there.* » (355.9.a, 417)

Deux cibles **dépendantes** (le lieu, puis une unité à ce lieu) et un second Deal collectif qui
**réfère** à la première (« each other enemy unit there ») : le `deal_damage:reference` dit que la
population du second Deal se dérive d'une cible. Deux Deals, deux montants, un seul lieu.

## 6. Sprite Fountain — « *[Temporary]. When you play this, play a ready 3 [M] Sprite unit token with [Temporary] to your base. [Deathknell][>] Repeat this gear's play effect.* » (816.1.b, 187.2, 184.1, 808.1.c)

Un Deathknell qui **rejoue le Play Effect** de la carte : le refus `activate_triggers:card_played`
dit que le compilateur ne sait pas désigner « le play effect de ce gear » comme instruction. Écrire
le renvoi vers l'autre capacité de la même carte (par son rang), pas un second jeton en dur. Trois
listes de référence la jouent — la carte de la task qui déplace le plus de graines ; `[Temporary]`
tue le gear au début de la Beginning Phase suivante (816.1.b), et c'est ce qui déclenche le
Deathknell : vérifier que l'ordre (kill → Deathknell → jeton) est celui du moteur.

## 7. Diana, Lunari — « *When a showdown begins here, you may pay [1]. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it.* » (316.8, 341, 383.1, 436.1, 424.1)

Un déclencheur sur le **début d'un Showdown à un lieu** (`role:self` : « here » est le lieu de la
source, et le sujet est l'événement lui-même, pas une unité). Relever si `GameEvent` crie le début
d'un Showdown (341) ; sinon, c'est l'émetteur qui manque — schéma possible. Le coût optionnel en
résolution existe (117, `ResolutionCost`), le Predict et le reveal aussi ; « *If it's a spell* » lit
le type de la carte révélée.

## 8. Hwei, Brooding Painter — « *When I move, draw 1, then discard 1. Then, do the following based on the discarded card's type: Spell — Draw 1. Gear — Ready up to 2 runes. Unit — Give me +3 [M] this turn.* » (387.1.b, 388.1)

Un **branchement par type** sur la carte défaussée : la 387.1.b (« *Do the following* ») en fait un
Reflexive Trigger dont la branche est choisie par le type — `ReflexiveTriggerInstruction` (162) avec
une branche par type, la carte défaussée liée. Une carte à deux types (`Patched Porobot`, unité et
gear) prend **les deux** branches : le nommer. « Ready up to 2 runes » existe.

## 9. Keeper of Masks — « *[Hidden]. [Temporary]. When you play me, play two Reflection unit tokens here. They become copies of me.* » (187.6, 477.1.b, 811.1.d.3, 816)

Le jeton Reflection (187.6, 0 Might) existe comme définition ; ce qui manque est **la copie**
(477.1.b, couche 1) : une Reflection qui devient une copie prend le nom, les types, les tags, le
coût, le domaine, la Might imprimée **et le texte** de la copiée — y compris `[Temporary]` et
`[Hidden]`, et ce Play Effect lui-même (qui ne se redéclenche pas : la copie n'est pas *jouée*).
Jouée depuis la face cachée, « here » est ce lieu (811.1.d.3).

**⚖️ n°1 — la copie.** A : écrire la copie comme une **caractéristique dérivée** de l'instance
(`copyOf: {cardId}`, relu par tout lecteur des caractéristiques imprimées — `RiftboundPrintedCharacteristics`),
sans dupliquer le texte ; schéma pour la marque. B : refus nommé, la copie confiée à une task à part
avec `Mirror Image` (200) et `Deceiver` (199). **A — tranché par Raulnet le 2026-10-06** ; les trois cartes sont la même règle, et la 190 a fait de
« quel texte un objet porte » une source unique (`TextCopies`).

## 10. Lillia, Fae Fawn — « *[Accelerate]. When I move from a location, play a 3 [M] Sprite unit token with [Temporary] there.* » (805, 187.2, 420.1)

Un déclencheur sur **son propre Move** dont l'effet vise le lieu **de départ** (« there » = la
location quittée) : `trigger_subject_unknown` `self/unrecorded` dit que la grammaire ne lit pas le
sujet « I » avec « from a location ». Le fait de Move au registre doit porter l'origine. Même chemin
que Vex (n°3) : le lieu d'un événement, lu depuis ses faits.

## Ce qui existe (fichiers)

- `CreateToken`, les définitions de jetons (187), `[Temporary]` (816) ;
- `revealHand` (97), `PoolSelection` (136), `TargetRequirement::ANY_NUMBER` (161) ;
- le Move optionnel (125), `ResolutionCost` (117), `ReflexiveTriggerInstruction` (162) ;
- `TurnLedger` et les faits d'événement (`EventFacts`), `GameEvent` ;
- `RiftboundPrintedCharacteristics`, `LayersResolver` (couche Trait, 149) ;
- le masquage `projection` / `state` (moteur, par ancre).

## Tranches

- **T1 — les lieux d'un événement** : Vex (n°3), Lillia (n°10), Diana (n°7) ; Scuttle Crab (n°1).
- **T2 — les cibles et les lots** : Tricksy Tentacles (n°2), Fate Weaver (n°4), Crescent Strike
  (n°5), Hwei (n°8), Sprite Fountain (n°6).
- **T3 — la copie** : Keeper of Masks (n°9, ⚖️ n°1) ; `Mirror Image` et `Deceiver` entrent en avance
  si le même code les porte, sinon leur refus nomme ce qui manque.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Teemo Turbo Tempo` / `Voilbear
  Dragon Storm` et `Ornn Fire Below The Mountain` / Garen (Sprite Fountain, Scuttle Crab), `Vex
  Champion Deck` / Garen (Vex) ; 0 gel ; chaque déplacement **expliqué par la carte** ;
  `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 182.

## Sortie attendue

−10 textes UNL (13 impressions), plus ce que la copie fait entrer en avance. Schéma probable (la
marque de copie, le lieu dans les faits d'un Stun ou d'un Move s'il n'y est pas) — un numéro, un ADR.

## Livrée

Worktree `agent-a980dc18357c0bc3d` (branche `worktree-agent-a980dc18357c0bc3d`), **opus-moteur**, 2026-10-06, sur
`main` `56076cf0`. **Les dix textes entrent, treize impressions : UNL refusées 91 → 78** ; couverture 197 / 853 / 287 →
**199 / 864 / 274** ([`#couverture-181`](#couverture-181)). Schéma d'état **1.78 → 1.79**
([ADR 0114](../adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md)) ; CardAst inchangé (2.168),
trois artefacts réécrits par la grammaire (`Lillia` ×2, `Tricksy Tentacles`). Commits `567d6e60` (T1), `be530f05`
(T2), `21eef8ea` (T3), puis T4-T5. `Mirror Image` et `Deceiver` n'entrent pas : leur refus nomme ce qui manque.

- **T1 — les lieux d'un événement.** `Vex, Mocking` : le Stun NOTE la Location de l'unité étourdie (fait `at`,
  383.4.a, `EventFact` `#la-ou-le-fait-est-arrive`) et « *that battlefield* » la lit avant le plateau (`EffectExecutor`
  `#avec-lobjet-du-fait`) ; le Stun d'une unité en Base ne déclenche pas. `Lillia, Fae Fawn` : « *from a location* »
  est tout Move (197, `TriggerSubjectClassifier`), et le Sprite naît à la Location quittée, Base comprise
  (`CreatedToken` `#la-ou-le-move-est-parti`). `Diana, Lunari` : `role: self` sur un sujet `any/here` est `role: none`
  (`#role-self-ici`), et « *you may pay [1]. If you do, …* » en tête de séquence est le coût de BASE (383.3.a/b,
  `#le-may-en-tete-dune-sequence`) — la suite (Predict, révéler, piocher un sort) devient l'effet. `Scuttle Crab` : « *You
  can look at their facedown cards this turn* » est la onzième charge d'une entrée retardée
  (`DelayedInstruction` `#regarder-les-cartes-cachees`), lue par `RiftboundBattlefieldView` `#lire-par-permission`.
- **T2 — les cibles et les lots.** `Tricksy Tentacles` : la grammaire effaçait « *enemy* » sous « *with the same
  controller* » (corrigé) ; `TargetRequirement::$sameController` borne le groupe (355.11, jumeau de `sameLocation`).
  `Fate Weaver` : le PLANCHER d'un coût imprimé (`TargetCostBound` `#un-plancher`). `Crescent Strike` : « *Deal 4 to
  THAT UNIT* » redit le type de sa liaison (`#le-type-qui-departage`, lu désormais pour une action), et « *each other
  enemy unit there* » était déjà lisible. `Hwei, Brooding Painter` : le Reflexive Trigger choisi par le TYPE de la carte
  défaussée, notée sur l'item à la réponse (`ChainItem` `#la-carte-defaussee`), une branche par type
  (`ReflexiveTriggerInstruction` `#le-type-du-defausse`). `Sprite Fountain` : « *Repeat this gear's play effect* » est
  résolu à la lecture de l'artefact par le rang de la Play Effect (`#repeter-le-play-effect`, une seule porte de lecture
  `#lartefact-par-une-porte`).
- **T3 — la copie (⚖️ n°1 en A).** `Keeper of Masks` joue deux Reflection (0 Might, 187.6, `RiftboundTokenIdentity`
  `#la-might-de-la-regle`) qui deviennent ses copies (`CopyInstruction`) : l'objet devenu copie porte le `cardId` de ce
  qu'il copie et la marque `copyOf` garde sa Might et ce qu'il était (`CopyOf`
  `#la-copie-est-une-caracteristique-derivee`) — tout lecteur des caractéristiques imprimées, `TextCopies` et ses
  vingt et un lecteurs compris, lit la copie par son chemin ordinaire, et aucun texte n'est dupliqué.
- **T4 — la mesure** ([`#cpu-181`](#cpu-181)) : Lux / Garen identique graine par graine ; trois paires bougent, chaque
  graine déplacée est une partie où la carte entrée a été jouée ; 0 gel sur 240 parties.
- **T5 — la documentation** ci-dessous, le [relevé d'UNL restant](#unl-restant-181), l'écran consigné (`plateau.md`
  `#une-copie-a-lecran`, `#lire-les-cartes-cachees-a-lecran`).

### Écarts au cadrage, nommés

1. **Le refus de `Scuttle Crab` n'était pas la parenthèse** : « *(Units with 0 [M] can conquer and hold.)* » n'est dans
   l'artefact qu'un rappel, aucune capacité n'en est tirée (et 467-471 ne retirent rien à une unité à 0 Might) ; le nœud
   refusé était la permission de lecture du Deathknell (`modifier:operation:grant_permission`).
2. **« *their* » n'est pas porté par l'artefact** de `Scuttle Crab` (l'adversaire choisi) : la permission ouvre au siège
   toutes les Facedown Zones. En Duel l'adversaire choisi est le seul (483.2.a) ; un Mode à équipes demanderait le
   joueur lié.
3. **La Might ne se copie pas** : le cadrage disait que la copie prend « *la Might imprimée* » ; la 477.1.b.1.a liste
   les traits copiables — Name, Super Type, Type, Tags, Cost, Domain, Rules Text — et pas la Might. Une copie de
   `Keeper of Masks` a 0 Might (187.6). Le coût, lui, se copie (185.3.a.2, 206).
4. **La représentation du A est inversée** : au lieu d'un `copyOf: {cardId}` posé sur un `cardId` de Reflection — qui
   aurait demandé de reprendre les 202 lectures de `->cardId` de `Game/` et `Service/` —, l'objet devenu copie porte le
   `cardId` copié et la marque garde ce qu'il était et sa Might. C'est la condition du A (« *relu par tout lecteur …
   sans dupliquer le texte* ») tenue sans toucher un lecteur ; seule `ReadsDeclaredCharacteristics::mightOf()` lit la
   marque.
5. **`Mirror Image` et `Deceiver` n'entrent pas** : `Mirror Image` refuse `become_copy_of:source` (copier un AUTRE
   objet ; son artefact pose aussi la copie et le `[Temporary]` sur l'unité CHOISIE au lieu du token — défaut de
   grammaire) ; `Deceiver` bute avant, sur sa défausse optionnelle (`optional:discard:suspends`), et sa source de copie
   (« *another unit there* ») demanderait la même désignation que `Mirror Image`.
6. **`Diana` relevait de la 383.3.a/b et non de `ResolutionCost`** : sa porte est en TÊTE d'effet, donc un coût de base
   décidé à la finalisation. La lecture est bornée aux coûts de ressources : `Void Burrower` (« *exhaust me* ») garde sa
   lecture en résolution, et `Lady of Clockwork` (RAD, non vérifiée) change de refus,
   `cost_gated:resolution:then:choose` → `unresolved`, toujours refusée.
7. **`role: self` sur `any/here` déplace aussi `Threshold of the Gray`** (VEN) : `role:self` → `add_resource.source`,
   toujours refusée, un cran plus profond.
8. **« *to a single location* » (`Tricksy Tentacles`) offre les seuls Battlefields** : la grammaire écrit `zoneId:
   battlefield`, la Base n'est pas offerte — moins que la carte, jamais plus.
9. **« *a battlefield* » de Vex est lu sur le sujet du déclencheur**, déjà écrit `location: battlefield` ; le cadrage
   demandait de le vérifier : un Stun en Base ne déclenche pas (testé).
10. **`Hwei`, une branche par type, posée comme un item par branche** : la carte défaussée est NOTÉE sur l'item
    (`discarded:{rang}:{instance}`) — le registre du tour aurait désigné une défausse antérieure quand la main est vide.
11. **`Fate Weaver` quitte le rôle de témoin `not_executable`** des tests de cascade (`RiftboundPlayableCardsTest`,
    `GameSessionUnplayableHandTest`) : `Noxian Demolitionist` (ven-080-166) le reprend, par un filtre du même genre.
12. **Les numéros relus** : tous ceux du cadrage existent ; 97, 136, 161, 125, 117, 162, 149 et 169 du cadrage sont des
    numéros de TASK, pas de règle.
13. **La graine n'est pas le seul signe d'une partie qui change** : « graines déplacées » compare le nombre de
    demi-tours ; des parties où la carte a été jouée sans changer de longueur ne sont pas comptées.

<a id="mesures"></a>
## Mesures

<a id="releve-181"></a>
### Le relevé d'entrée — `main` `56076cf0`, avant toute ligne de code

`make effects-coverage` : **197 / 853 / 287** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 99, SFD 45 / 243 / 0, **UNL 32 / 165 / 91**, VEN 21 / 119 / 97. Les dix textes du
cadrage (13 impressions) portent exactement les refus du tableau du relevé de la 171 : aucune n'était entrée, aucune
n'avait changé de refus.

<a id="couverture-181"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`56076cf0`) | 197 | 853 | 287 |
| après | **199** | **864** | **274** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 99 | 6 / 42 / 99 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 32 / 165 / 91 | **34 / 176 / 78** |
| VEN | 21 / 119 / 97 | 21 / 119 / 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **17 lignes changent** — les 13 impressions entrées
(`Tricksy Tentacles` et `Crescent Strike` avec effet, les onze autres sans effet : ce sont des déclenchées), et quatre
refus qui changent de nom sans entrer : `Mirror Image` (`create_token:undescribed_might:Reflection` →
`become_copy_of:source`), `Lady of Clockwork` ×2 (RAD, écart 6), `Threshold of the Gray` (VEN, écart 7). CardAst :
3 artefacts réécrits (`unl-054-219`, `unl-082-219`, `unl-082a-219`), aucun autre.

<a id="cpu-181"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `56076cf0` (`git checkout 56076cf0 -- src` sur un arbre propre, artefacts et index
régénérés, `cache:clear`), « après » sur `21eef8ea`, base de mesure jetable `black_wall_tcg_measure_test`.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — identique graine par graine |
| Teemo Turbo Tempo / Voilbear Dragon Storm | 4-26, 19 742, 1 333 | **4-26, 21 742, 1 408** | 12 (1, 6, 9, 10, 13, 16, 18, 22, 23, 26, 27, 28) |
| Ornn Fire Below The Mountain / Garen Proving Grounds | 9-21, 19 346, 919 | **11-19, 21 665, 1 032** | 16 (2, 3, 6, 7, 8, 9, 11, 17, 18, 22, 24, 25, 27, 28, 29, 30) |
| Vex Champion Deck / Garen Proving Grounds | 1-29, 14 166, 810 | **2-28, 14 470, 839** | 6 (8, 10, 13, 14, 19, 26) |

**0 gel sur 240 parties** (30/30 terminées partout). **Chaque graine déplacée est une partie où la carte entrée a été
jouée** (sonde du journal `session_decisions`, gestes acceptés qui la nomment) : `Sprite Fountain` dans les 12 graines
de `Teemo` (jouée dans 27 parties sur 30) ; `Sprite Fountain` dans les 16 de `Ornn`, `Scuttle Crab` dans 15 d’entre
elles ; `Vex, Mocking` dans les 6 de `Vex`. Ce que les effets résolus en disent : `Teemo` — `create_object` 43 → 145 et
`kill` 9 → 78 (les Sprite et la fontaine `[Temporary]` meurent au Beginning Phase, la fontaine rejoue sa Play Effect) ;
`Ornn` — `create_object` 221 → 333, `kill` 0 → 100, `choose` 0 → 41 et `gain_xp` 0 → 41 (le Deathknell de `Scuttle
Crab` : choisir un adversaire, gagner 1 XP), `delayed` 41 → 82 (sa permission de lecture) ; `Vex` — `move` 111 → 105,
`stun` 61 → 60 (Vex se déplace vers le lieu du Stun, la partie change de cours).

**Les gardes** : `make test` **4 134** verts (3 notices PHPUnit, les mêmes qu'à la base ; 4 115 à la base, +19 dans
`UnleashedRanksFiftyThreeToEightyTwoTest`), `make test-suites-check` 4 134, `make stan`, `make cs-check`,
`make moteur-check`, `make docs-check`, `make adr-index`, `make js-check`, `make js-test` (287), `make db-e2e` et
`make js-e2e-full` : **98 passés, 1 rouge** (23,6 min) — `session-drag.spec.js:272`, la marque `data-exhausted` d'une
rune tapée attendue 20 s, **verte au rejeu isolé** (`make js-e2e ARGS=e2e/session-drag.spec.js`, 6 passés) : un délai,
aucune ligne de JS ni de rune touchée par la task.

<a id="unl-restant-181"></a>
### Le relevé d'UNL restant, par rang — pour la 182 (après `21eef8ea`, 78 impressions refusées)

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 13 | Lotus Trap | `unsupported_effect` | `double:attribute:none` |
| 17 | Square Up | `unsupported_ability` | `additional_cost:repeat:discard` |
| 20 | Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` |
| 45 | Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` |
| 50 | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` |
| 51 (×2) | Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` |
| 83 | Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` |
| 86 | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` |
| 88 | Gutter Palace | `unsupported_node` | `conditional:existence:zone:role:none` |
| 89 (×2) | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| 90 (×2) | LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` |
| 101 | Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` |
| 103 | Disposal Order | `unsupported_node` | `choice:mode:0:targeting_effect:choose:zone:trash` |
| 104 | Gentle Gemdragon | `unsupported_trigger` | `alt:0:filter.tags` |
| 106 | Repulse | `targeting_effect` | `counter:filter:lacksTargetsFilter` |
| 108 | Wily Newtfish | `unsupported_ability` | `static:condition:named:has_gained_xp_this_turn` |
| 118 (×2) | Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` |
| 122 | Crescent Guardian | `unsupported_ability` | `static:additional_cost` |
| 124 | Isolate | `unsupported_effect` | `move:from:battlefield:chosen` |
| 134 | Existential Dread | `unsupported_node` | `conditional:replaces_previous:then:differs` |
| 135 | Insightful Investigator | `targeting_effect` | `choose:zone:owner:target_binding` |
| 138 | The List | `unsupported_node` | `name_tag` |
| 139 | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| 140 | Conscription | `targeting_effect` | `conditional:then:choose` |
| 141 | Evelynn, Entrancing | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` |
| 142 | Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost` |
| 144 | Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` |
| 145 (×2) | Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` |
| 146 | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| 147 (×2), 238 | Baron Nashor | `unsupported_node` | `create_token:battlefield` |
| 148 | Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` |
| 150 (×2) | Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` |
| 151 | Bandle Soldier | `unsupported_ability` | `static:level:replacement` |
| 154 | Crimson Pigeons | `unsupported_ability` | `static:target:self` |
| 156 | Loyal Poro | `unsupported_node` | `conditional:look_back` |
| 163 | Mageseeker Investigator | `unsupported_ability` | `static:applied_cost` |
| 164 | Safety Inspector | `unsupported_node` | `for_each:reference:each_player` |
| 165 | Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` |
| 166 | Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` |
| 167 | Starhound | `targeting_effect` | `return:filter:tags` |
| 168 | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| 169 | Ashe, Focused | `targeting_effect` | `choose:filter:no_type` |
| 170 | Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` |
| 173 | Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` |
| 174 | Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` |
| 177 (×2) | Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` |
| 181, 226 (×2) | Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` |
| 182 | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| 186 | Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` |
| 191, 231 (×2) | Wuju Master | `unsupported_ability` | `static:level:target:each` |
| 192 | Alpha Strike | `unsupported_field` | `deal_damage.distribution` |
| 196 | Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` |
| 198 | Moonfall | `targeting_effect` | `choose:unrecorded_restriction` |
| 199, 235 (×2) | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| 200 | Mirror Image | `unsupported_node` | `become_copy_of:source` |
| 205 | Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` |
| 206 | Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` |
| 208 | Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` |
| 210 | Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` |
| 211 | Forgotten Library | `unsupported_node` | `conditional:then:predict` |
| 213 | Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` |
| 214 | Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` |
| 215 | Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` |

Les rangs 13 à 51 sont les refus nommés des tasks précédentes du plan ; la 182 commence au rang 83.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — sept ancres au présent : `04` `#le-may-en-tete-dune-sequence`, `05`
  `#le-lieu-du-fait` et `#la-ou-le-move-est-parti`, `10` `#le-meme-controleur-du-groupe` et `#un-plancher`, `13`
  `#regarder-les-cartes-cachees`, `16` `#selon-le-type`, `#repeter-le-play-effect` et `#une-copie`, `17` `#role-self-ici`
  et `#depuis-une-location` ; `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.79** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#une-copie-a-lecran` et `#lire-les-cartes-cachees-a-lecran` ; zéro ligne
  de JS ;
- [ADR 0114](../adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md) — le schéma 1.79 et la copie ;
- `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
