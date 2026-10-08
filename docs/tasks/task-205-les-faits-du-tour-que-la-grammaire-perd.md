# Task 205 — Les faits du tour que la grammaire perd

**Cadrée le 2026-10-08**, plan 31. Le regroupement n°3 de la 201 : trois textes sur deux Sets lisent **un fait du tour**
(un sort joué, une capacité activée, un coût payé) et la grammaire en perd un morceau — un « *another* », un sujet à deux
natures, une condition liée en avant. Le lecteur est le même (`EventOccurredConditionShape`, le registre du tour) ; ce
sont trois tranches de CardAst qui le nourrissent, et une seule monte un schéma. Règles du plan inchangées.

## Le fait

| Carte | Set / rang | Refus | Laissé par | Ce que la grammaire perd |
|---|---|---|---|---|
| Crumbling Sands (`ven-039-166`) | VEN 39 | `unsupported_node: conditional:event_occurred:card_played` | 195 (écart n°2) | « *another* » — le sort contré ne doit pas compter |
| Curator of the Sands (`ven-145`, `ven-192`, `ven-192-star`) | VEN 145 / 192 ×2 | `unsupported_trigger: filter:none` | 200 (écart n°2) | le sujet « *a unit, gear, or activated ability with Energy cost [7] or more* » |
| Undying Loyalty (`unl-168-219`) | UNL 168 | `unsupported_node: cost_modifier:condition:unrecorded` | 191 (écart n°3) | la condition porte sur la cible d'un pas POSTÉRIEUR |

> **Crumbling Sands** — *[Reaction] / Counter a spell if an opponent has played another spell this turn.*
>
> **Curator of the Sands** — *When you play a unit, gear, or activated ability with Energy cost [7] or more, you may
> exhaust me to ready up to 2 runes.*
>
> **Undying Loyalty** — *This costs [2] less if you choose a Bird, Cat, Dog, or Poro. / Play a unit with cost no more
> than [2] and no more than [A] from your trash, ignoring its cost.*

## Les pièces

1. **Crumbling Sands** — « *another spell* » : un sort sur la Chain est **finalisé** (419.4.b), donc le sort que
   Crumbling Sands contre a bien été « joué ce tour » ; sans l'exclusion, la carte jouerait FAUSSE (elle se contrerait
   elle-même sur n'importe quel sort). CardAst : un `excludes` du fait `event_occurred:card_played` pointant **la cible
   du `counter`** (une liaison que la grammaire n'a pas aujourd'hui — la poser, pour X instruction qui désigne) ; moteur :
   le filtre d'exclusion au registre du tour (`#le-registre-du-tour`), par identité d'item.
2. **Curator of the Sands** — un sujet à deux natures : une **carte jouée** (coût imprimé, 206) ou une **capacité
   activée** (coût de base, 206.1). La grammaire doit écrire la disjonction (deux déclencheurs sous un même « *you may* »,
   ou un déclencheur à deux sujets) ; le moteur doit porter sur le fait `ability_activated` le **coût de base** de la
   capacité — un `EventFact` de plus, **un schéma d'état** (le fait est stocké dans le registre du tour du payload). Le
   seuil « *[7] or more* » lit le coût imprimé / de base, jamais le total payé (356.4 : une remise ne change pas le coût
   imprimé) — le dire dans le docblock.
3. **Undying Loyalty** — « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro* » : la remise porte sur **la
   cible d'un pas postérieur** (356.4.b : les remises se lisent à l'étape 3, APRÈS le choix de l'étape 2). CardAst : un
   nœud de condition **lié en avant** (la condition d'un `cost_modifier` pointe le pas « *play a unit … from your trash* »
   qui désigne) ; moteur : la remise lue **avec l'item** (ses cibles déjà choisies, 355.9 — la stance de `$choosesOneOf`
   de la 201, `#selon-ses-cibles`). L'origine Trash au coût ignoré existe (198 `withDesignatedOrigin()`, 202).

## Ce qui existe (fichiers)

- `EventOccurredConditionShape`, le registre du tour (`turn_history`, `ability_activated` 377.2.a, `card_played`),
  `UseRestrictionNode` à deux conditions (199) ;
- `CostModifier::$choosesOneOf` (201), `CostResolver::totalForAbility()` ; `RiftboundActivation`, `ActivationCosts` ;
- `Counter::perform()` (425), les cibles d'un item (182) ;
- `withDesignatedOrigin()` (198), `AlternatePlayCost`, « ignoring its cost » (Bone Skewer attend la même chose — 208) ;
- la table des versions d'état ; dernier schéma au lancement (la task-204 en a monté un : relever).

## Tranches

- **T1 — Crumbling Sands** : la liaison `excludes` dans la grammaire, le filtre au registre, son test (un sort contré
  qui est le SEUL sort adverse du tour : rien ; un second sort : contre).
- **T2 — Curator of the Sands** : la disjonction, l'`EventFact` de coût de base, **le schéma et son ADR**, son test
  (une activée à [7], une carte à [7], une carte à [6] remisée de [1] vers [7] payés — ne déclenche pas).
- **T3 — Undying Loyalty** : le nœud lié en avant, la remise lue avec l'item, son test (une cible Poro : [0] ; une autre :
  [2]).
- **T4 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — Curator est une Legend : les
  listes Nasus) ; Lux / Garen identique ; 0 gel.
- **T5 — la documentation**, playbooks rejoués, le relevé des restantes.

## Sortie attendue

−5 (VEN −4, UNL −1). **Un schéma d'état** (l'`EventFact` de coût de base) et son ADR. Aucun ⚖️.
