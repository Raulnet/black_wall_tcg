# Task 192 — Le reliquat d'UNL (2/3) : le lieu choisi, le choix enregistré, et les arrêts en résolution

**Cadrée le 2026-10-08**, sur la section
[`#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert)
de la 187 ; deuxième des trois tasks de reliquat, par mécanique ; part au merge de la 191. Règles inchangées :
code générique, numéros **relus dans le texte**, relevé d'entrée refait au lancement, refus nommé avec raison et
coût, ADR 0065, zéro JS, `riftbound:playbook:derive` en T5.

Cette task prend les groupes **2** (le Move vers un lieu choisi et la restriction de choix que la grammaire avoue)
et **4** (les arrêts en résolution) de la 187. Deux chantiers partagés y dominent : **une destination de Move
choisie sous contrainte** (449.1, 355.4) — Call to Battle, Maduli, Moonfall —, et **une contrainte entre deux
choix** (355.5, 355.16) — Smoke and Mirrors, Moonfall, Resonating Strike (VEN 195) — que la grammaire avoue
(`unrecordedRestriction`) au lieu d'écrire.

## Le fait — RELEVÉ (main `fff71b2e` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Call to Battle | 101 | `move:to:battlefield:chosen` | 182 | la désignation par l'adversaire en résolution (355.10.e) et la destination notée — partagé |
| Maduli the Gatekeeper | 144 | `conditional:comparison:right:stat_ref` | 184 | le filtre de Location de la 449.1, puis un comparateur à deux `stat_ref` |
| Moonfall | 198 | `choose:unrecorded_restriction` | 186 | un `namedCondition` « where you have units » (CardAst), puis le Move partagé |
| Smoke and Mirrors | 83 | `choose:unrecorded_restriction` | 182 | un champ CardAst (Location d'un rang antérieur exclue), une borne 355.16, un ÉCHANGE simultané de Locations |
| The List | 138 | `name_tag` | 183 | un choix dans le vocabulaire (763.1) mémorisé sur l'instance (schéma), un filtre de cible sur ce tag |
| Deceiver ×3 | 199, 235 | `optional:discard:suspends` | 186 | la grammaire du coût composé, une défausse dans un coût de résolution (un arrêt), « another unit there » |
| Iascylla | 50 | `delayed:applied:suspends:move` | 180 | **une task avec son schéma** : une identité d'item retardé (392), le lieu noté à l'inscription (390.5.c) |

Sept textes, neuf impressions.

## 1. La destination choisie (449.1, 355.4, 355.10.e, 420.2.a)

Un Move par effet dont la destination se **choisit** parmi un sous-ensemble de lieux — « a battlefield you
control » (Call to Battle), « an occupied enemy battlefield » (Maduli), « a battlefield where you have units »
(Moonfall, Resonating Strike). La 449.1 dit que la source du Move fixe la légalité de la destination ; la 355.4 que
la destination se choisit aux choix. La question de case existe (125, `location:…`) : lui donner un **filtre de
lieux** écrit dans l'artefact (`namedCondition` sur la destination — l'ajout CardAst de Moonfall), puis :

- **Call to Battle** : le second Move est accompli **par l'adversaire** (411.1) sur une unité **qu'il choisit en
  résolution** (355.10.e : pas une cible) vers **la destination du premier** (notée sur l'item) ;
- **Maduli** : la destination choisie entre dans une comparaison **entre deux montants dérivés** (sa Might contre la
  somme des Might ennemies au lieu choisi — `DerivedAmount` ×2, un comparateur `stat_ref` / `stat_ref`), lue à
  l'activation (377.2.b) ; « I can't be readied » : la `PassivePermission` d'interdiction de Ready (415) ;
- **Moonfall** : le lieu choisi, un Move optionnel « up to one » vers lui, un modificateur collectif.

## 2. La contrainte entre deux choix (355.5, 355.16, 811.1.d.2.a)

**Smoke and Mirrors** (et Resonating Strike, VEN 195, le même aveu) : la seconde cible est contrainte **par la
première** (« at a different location ») — un champ CardAst (la Location d'un rang antérieur, exclue ou exigée), une
borne `TargetRequirement` qui lit le choix antérieur (355.16, `boundRank()` 182), puis **l'échange simultané de
deux Locations** (la 433 de la 168 échange deux caractéristiques ; ici deux lieux — Zed, VEN 198, échange aussi).
Jouée depuis la face cachée, la 811.1.d.2.a cite la carte : la première au lieu caché, la seconde ailleurs.

## 3. Le choix enregistré — nommer (763, 763.1, 355.1)

**The List** : « As you play this, name a tag » est un **choix de l'étape 2** (355.1), pas un déclencheur de pose ;
son vocabulaire est **tous les tags** (763.1 : un tag qui existe sur une carte ou un jeton — `TagVocabulary`, 113),
mémorisé sur l'instance (schéma : `namedTag`), relu par l'activée comme filtre de cible. `Fallen Feline` (VEN 199,
nommer un **sort**, 762) et `Ivern, Friend to All` (185, `gainedTags`) sont ses voisins : écrire « nommer dans un
vocabulaire » pour X vocabulaire (tags, noms de cartes).

## 4. Les arrêts en résolution (383.3.a.3, 392, 390.5.c)

- **Deceiver** : UN coût optionnel **composé** en résolution (« discard 1 and exhaust me ») — la grammaire l'écrit en
  deux pas ; `ResolutionCost` (117) sait le oui / non et les ressources, pas une **défausse** (qui demande une
  désignation en main : un arrêt de plus, le modèle de l'arrêt `predict`) ; « there » est écrit `self` (grammaire) ;
  puis la Reflection copie **une autre unité du lieu** (la copie de la 181, `CopyOf`, avec une désignation en
  résolution — `Mirror Image` l'a eue par la 186).
- **Iascylla** : une **capacité retardée** (390.2) qui s'arrête pour son « you may » (383.3.a.3) — l'arrêt est clefé
  par l'instance d'un item, qu'une retardée n'a pas (392 : relire ce qu'une Delayed Ability est quand elle part) ;
  « this battlefield » noté à l'inscription (390.5.c). **Une identité d'item pour une capacité retardée** (schéma)
  : c'est le chantier le plus cher de la task ; `Sanction` et `Tornado Warrior` (VEN 195, 198 : « at end of
  turn ») et `Astral Heron` (195, une remise retardée) en profiteront.

## Ce qui existe (fichiers)

- la question de case (125), `location:…`, le Move optionnel ; `EachSeatMayInstruction` (171), l'action par siège (185) ;
- `DerivedAmount` (101, 121, 180), `PassivePermission` / `PassiveRestriction` (166, 171) ;
- `boundRank()` (182), `$awayFromSource` (183), l'échange 433 (168) ;
- `TagVocabulary` (113), `gainedTags` (185), `OptionChoiceShape` (148) ;
- `ResolutionCost` (117), l'arrêt `predict` et la reprise marquée (189), `CopyOf` (181) ;
- `DelayedInstruction` (160), `TriggerListener`, la capacité liée d'Ashe (185).

## Tranches

- **T1 — la destination choisie** : le filtre de lieux dans l'artefact et la question ; Moonfall, Call to Battle,
  Maduli.
- **T2 — la contrainte entre deux choix et le nom** : Smoke and Mirrors (avec Resonating Strike si le même code la
  porte — la constater, VEN), The List.
- **T3 — les arrêts** : Deceiver, Iascylla.
- **T4 — la mesure** : couverture globale ET par Set ; Lux / Garen identique attendu (série de référence) ;
  `Leblanc Tempo Primer` / Garen (Deceiver), `Vex Champion Deck` / Garen (Iascylla) ; parties scénarisées pour les
  autres ; 0 gel.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, playbooks ; le relevé d'UNL
  restant pour la 193.

## Sortie attendue

−7 textes UNL (9 impressions) : UNL ~18 → ~9. Schéma attendu (le tag nommé ; l'identité d'une capacité retardée)
— un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue et un coût déjà nommé.
