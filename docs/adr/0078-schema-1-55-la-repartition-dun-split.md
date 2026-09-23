# ADR 0078 — Schéma 1.55 — la répartition d'un SPLIT est un dixième arrêt (355.14.e)

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°4 de la task-145, option A, confirmé d'avance le 2026-09-22 — « a partout »)
**Task** : `docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md`

## Contexte

```
355.14.a. If a card specifies that an amount of damage may be split among some number of Units,
          then each Unit chosen is Targeted.
355.14.b. The Targets are chosen when the spell or ability is finalized on the chain.
355.14.c. A number of Targets can only be chosen up to, and not exceeding, the initial amount of
          damage available when the spell is played.
355.14.e. The choice of how much damage is divided across the split is not decided until the
          resolution of the spell or ability.
355.14.f. Each Target must receive a valid amount of damage.
355.14.g. Valid damage is a positive integer amount, greater than or equal to 1 damage.
715.3.    If the Deal action Splits damage, then the Bonus Damage applies to the amount of Damage
          that will be Split.
```

`Volibear, Furious` (ogn-041-298, ogn-041a-298) — « *When I attack, deal 5 damage split among any
number of enemy units here.* » — était refusé sous `deal_damage:determiner:any`. Le split a **deux
moitiés** : la **désignation** (355.14.b/c) est un « *up to N* » que la task-132 sait déjà lire
(`TargetRequirement::$maximum`), la **répartition** (355.14.e) est une question neuve, posée en
RÉSOLUTION. La task-119 l'avait nommée pour `Alpha Strike` (`deal_damage.distribution`).

## Décision

**⚖️ n°4 (option A) — la répartition est un DIXIÈME arrêt.** `Boardgame::SCHEMA_VERSION` passe de
**1.54 à 1.55**, et `SuspensionStage` gagne **`split`** (règle 355.14.e) :

| Ce que l'arrêt porte | Où |
|---|---|
| le montant restant à répartir, Bonus Damage de la 715.3 compris | `suspended.remaining` |
| les parts déjà données | `ChainItem::$choices`, clefs `split:{rang}:{instance}` (opaque, 355.15) |
| la question | une attente `choice` d'une FORME de plus : `{stepIndex, source, remaining, candidates[{instanceId, cardId, name, min, max}]}` |
| la réponse | `split:{rang}:{instance}:{montant}`, une cible à la fois |

**Chaque cible reçoit au moins 1** (355.14.f/g), donc un montant qui en priverait une autre n'est
jamais offert ; **la dernière prend le reste** sans qu'on le lui demande (355.10.d.2), et la
répartition entière est infligée d'un coup — la 340.1 n'ouvre aucune fenêtre entre deux réponses.
**Une seule cible ne pose aucune question** : elle prend tout.

**La politique CPU est l'aveu `first_legal_target`** : un dégât à chaque cible, le reste à la
première — la plus grosse part que la première désignée puisse recevoir. Ce n'est pas une
stratégie ([ADR 0065](0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

**L'option B — répartir uniformément sans demander — est refusée** : la 355.14.e fait de la
répartition une décision du contrôleur.

## Ce qu'un payload 1.54 signifie

**« *Aucune répartition n'est en cours.* »** C'est la lecture **EXACTE** et non un défaut : le
compilateur refusait `deal_damage:determiner:any` et `deal_damage.distribution`, donc aucune carte ne
pouvait ouvrir un split. La relecture **LÈVE** sur une valeur de `stage` inconnue
(`SuspensionStage::from()`), la stance des 1.30, 1.31, 1.34, 1.37 et 1.44.

## Ce qui NE monte PAS avec elle

**La désignation ne gagne rien** : le « *any number* » est relu en « *up to N* » à la compilation,
N étant le montant imprimé (355.14.c), par le lecteur de la task-132. **La 715.3 ne fait pas grandir
N** — le Bonus s'ajoute au montant RÉPARTI, jamais au nombre de cibles désignables : le moteur offre
moins que la règle, jamais plus. **Plus de cibles que de dégâts (355.14.h) n'a aucun occupant** : un
montant constant fait désigner au plus N cibles.

**`Alpha Strike` reste dehors sous `deal_damage.distribution`** : son montant est DÉRIVÉ (« *equal to
its Might* »), donc son N ne se connaît qu'en résolution, là où la 355.14.c le demande à la
finalisation — et la grammaire l'écrit sur un `each`.

## Conséquences

- `EffectStep::$splitsItsAmount` marque le pas ; `EffectExecutor::execute()` s'y arrête dès que deux
  cibles au moins sont désignées ;
- `PlayCard` ouvre l'arrêt (`#ouvrir-le-split`) et reçoit les parts (`assignSplit()`, `#repartir`) ;
- `RiftboundSplitChoice` est le lecteur unique de l'offre, du `detail`, de la vue CPU et de la
  réponse ; une entrée d'offre porte `splitInstanceId` et non `instanceId`, parce qu'aucun geste de
  carte ne la sert ;
- `ResolvedSeatProfile` gagne `split`, la cinquième politique hors de `policyFor()` sous le genre
  `choice` ;
- la porte navigateur n'existe pas et est consignée
  (`src/Plugin/Riftbound/.agent/plateau.md#repartir-un-split-au-navigateur`).

## Origine

Rédigé pour la task-145, ⚖️ n°4 (option A), confirmé d'avance par Raulnet le 2026-09-22.
