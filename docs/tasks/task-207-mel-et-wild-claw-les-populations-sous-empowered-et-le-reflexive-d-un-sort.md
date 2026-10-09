# Task 207 — Mel et Wild Claw : les populations sous `[Empowered]`, et le Reflexive posé par un sort

**Cadrée le 2026-10-08**, plan 31. Les regroupements n°4 et n°2 de la 201, réunis parce qu'ils sont tous deux **du
moteur sans grammaire** et courts : deux textes VEN, trois impressions. Règles du plan inchangées.

## Le fait

| Carte | Set / rang | Refus | Laissé par | Ce qui manque |
|---|---|---|---|---|
| Mel, Newly Awakened ×2 (`ven-069`, `ven-069a`) | VEN 69 | `unsupported_ability: static:empowered:target:each` | 196 (écart n°3) | deux populations sous `[Empowered]` sans lecteur |
| Wild Claw (`ven-089-166`) | VEN 89 | `targeting_effect: empower:determiner:self` | 197 (écart n°3), 199 | un Reflexive Trigger posé par un SORT |

> **Mel, Newly Awakened** — *When you play me, draw 1. / [Empower] [3] / [Empowered] Your spells and abilities can't be
> countered. If a spell or ability you control would give -[M] to a unit it chooses, it gives an additional -1 [M].*
>
> **Wild Claw** — *Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play
> it, reducing its Energy cost by [5]. Recycle the rest. Then you may do this: Empower it.*

## Les pièces

1. **Mel, première phrase — « *can't be countered* »** sur une population (« *your spells and abilities* ») : une
   `PassivePermission` de plus, relue par `Counter::perform()` (425.1) sous la condition de la source (`is_empowered`,
   l'enveloppe de la 195 / 199 `EmpoweredAbility::targetsAPopulation`). Le contre est alors **ignoré** (359.3.e.6), pas
   refusé à l'offre : on peut toujours jouer le contre, il ne fait rien — le dire au journal.
2. **Mel, seconde phrase — l'amplificateur de -[M]** : « *would give -[M] … gives an additional -1 [M]* » est un
   Replacement (369.1, 370.1.b) sur **l'application d'un modificateur de Might négatif** par un item que Mel contrôle, à
   une unité **qu'il choisit** (355.9 — pas une population : « *a unit it chooses* »). Le site unique : là où un
   `might_modifier` négatif s'applique (`LayersResolver` / `ActiveEffect::$amount`) — un amplificateur lu au moment de
   poser l'effet, pour X source, X montant. Deux Mel : -2 (372 — deux Replacements du même contrôleur, chacun
   s'applique ; nommer l'ordre).
3. **Wild Claw — le Reflexive posé par un sort** : « *Then you may do this: Empower it* » est un Reflexive Trigger
   (387.1, 388.1) ; la 199 l'écrit depuis une DÉCLENCHÉE (`OptionalEffectNode.reflexive`,
   `ReflexiveTriggerInstruction::$always`), et ce moteur ne pose un Reflexive que depuis un rang de capacité d'une carte
   du Board. Un sort résolu n'a pas de rang : **relire le rang sur un sort** (l'item de Chain porte son texte ; le
   Reflexive est posé par l'item, sa source est la carte du sort — qui part au Trash par `LeaveChain`, 202 : le
   Reflexive doit survivre à sa source, comme tout Reflexive, 388.1). « *it* » = l'unité ou le gear joué au pas
   précédent (`StepBinding`), `Empower` au déterminant `self` levé pour un binding.

## Ce qui existe (fichiers)

- `EmpoweredAbility`, `targetsAPopulation()` (199), l'enveloppe `[Empowered]` (195, 200) ;
- `Counter::perform()` (425), `PassivePermission` et ses lecteurs ;
- `LayersResolver`, `ActiveEffect::$amount`, le snapshotting (92), les modificateurs de Might ;
- `TrashReplacement` (202 — le modèle d'un Replacement lu en UN site) ;
- `OptionalEffectNode.reflexive`, `ReflexiveTriggerInstruction` (199), `RiftboundTriggerDetector`, `LeaveChain` (202) ;
- `Empower`, `empowerments` (200), `StepBinding`.

## Tranches

- **T1 — Mel** : la permission au contre, l'amplificateur, leurs tests (un contre ignoré sous Mel Empowered ; -2 lu -3 ;
  deux Mel ; Mel non Empowered : rien).
- **T2 — Wild Claw** : le Reflexive posé par un sort, son test (le top 5, un gear banni et joué à -[5], Recycle,
  la question « Empower it ? », oui → Empowered).
- **T3 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — les listes Mel) ; Lux / Garen
  identique ; 0 gel.
- **T4 — la documentation**, playbooks rejoués, le relevé des restantes.

## Sortie attendue

−3 VEN. Aucun schéma attendu. Aucun ⚖️.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-207"></a>
### Le relevé d'entrée — `main` `f02f5157`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **242 / 1000 / 125** (dont 4 déclencheurs inertes, 2 instructions
inertes) ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 53 · 229 · 6**, **VEN 39 · 194 · 4**, RAD 12 · 50 · 115
(Set partiel, non touché). **10 impressions refusées sur les cinq Sets publiés** — les trois de la task sous leur nom :

| Carte | Refus d'entrée |
|---|---|
| `ven-069-166`, `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` · `static:empowered:target:each` |
| `ven-089-166` Wild Claw | `targeting_effect` · `empower:determiner:self` |

Les 7 autres sont celles du [relevé de sortie](#releve-207), inchangées : `unl-050-219` Iascylla, `unl-086-219` Zilean,
`unl-139-219` Bone Skewer, `unl-199-219` / `unl-235-219` / `unl-235-star-219` Deceiver, `ven-040-166` Decree of Focus.
