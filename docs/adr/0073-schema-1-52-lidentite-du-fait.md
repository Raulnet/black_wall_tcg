# ADR 0073 — Schéma 1.52 — l'IDENTITÉ d'un fait, portée jusqu'à la résolution (411.1, 383.4.a)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-16
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-138, option A, confirmé d'avance le 2026-09-16)
**Task** : `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`

## Contexte

```
411.1.      Game Actions may be the responsibility of up to one player. The player that performs
            the Game Action is responsible for it.
411.4.      If an ability triggers when "you" do something, it triggers when a Game Action that
            you are responsible for occurs.
383.4.a.    … the object that the event happened to …
392.        Delayed Abilities … are executed … regardless of whether the source of the Delayed
            Ability is still on the board or not.
359.3.e.14.a. … if the referenced object is no longer available, the instruction is ignored.
```

Trois familles de cartes lisent, **à la résolution**, quelque chose que le fait déclencheur savait et
que rien ne portait jusque-là.

**Le SIÈGE du fait.** « *When a player plays a spell, **they** may give a unit **they control here**
+1 [M]* » (`Abandoned Hall`, `Star Spring`, `The Dreaming Tree`, `Valley of Idols` — quatre
Battlefields). Le contrôleur d'un Battlefield est qui le TIENT (190.2), et le fait vient d'en face
une fois sur deux ; or `PendingTrigger::$seatIndex` porte le **contrôleur**, dont la 383.3.d a besoin
pour l'ordre. Le pronom nomme donc un siège que ni le contrôleur ni un rang ne disent.

**L'OBJET du fait.** « *When a unit you control becomes [Mighty], you may pay [Order] to ready
**it*** » (`Fiora, Worthy` ×2), « *When you buff a friendly unit, … ready **it*** » (`Mistfall`),
« *When a player plays a unit here, they may pay [1] to [Buff] **it*** » (`Valley of Idols`). Le
pronom n'ouvre aucune question de la 355.8 — l'objet est déjà connu quand la capacité part —, mais
`boundToStep()` ne résout qu'un RANG de pas antérieur et le sujet d'un déclencheur n'est le choix
d'aucun rang.

**L'objet qu'une RETARDÉE vise.** « *Take control of an enemy unit … **Lose control of that unit**
and recall it at end of turn* » (`Hostile Takeover`) : une capacité retardée se **recompile seule**
depuis sa recette, donc ses `bindings` partent vides. `DelayedAbility::$boundToInstanceId` (1.39)
existe et dit ce que le DÉCLENCHEUR **surveille** ; l'y ranger ferait lire `ending_step_started`
comme « concerne cette unité », c'est-à-dire une capacité qui ne partirait **jamais**.

La task-137 avait mesuré et ARRÊTÉ le premier point en nommant précisément ce qu'il faudrait
(`src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#un-fait-de-nimporte-quel-siege`).

## Décision

**⚖️ n°1 (option A) — UN schéma pour les trois porteurs, et une seule montée.**
`Boardgame::SCHEMA_VERSION` passe de **1.51 à 1.52**, et trois champs entrent :

| Porteur | Champ | Ce qu'il dit | Règle |
|---|---|---|---|
| `PendingTrigger`, `ChainItem` | `eventSeat: ?int` | le siège qui a accompli l'action qui a produit le fait | 411.1 |
| `PendingTrigger`, `ChainItem` | `eventInstanceId: ?string` | l'objet auquel le fait est arrivé — la source du cri, ou le participant que le sujet a retenu | 383.4.a |
| `DelayedAbility` | `targetInstanceId: ?string` | l'objet que l'effet retardé **VISE**, résolu à l'inscription depuis la table de la 355.15 | 359.3.e.14 |

**L'option B — deux montées (1.52 pour les items, 1.53 pour la retardée)** est refusée parce que les
trois champs répondent à **une seule question** — « ce que le fait ÉTAIT, une fois le fait passé » —
et qu'un ADR par champ aurait raconté trois fois le même raisonnement. Une version dit ce qu'un
payload peut PORTER, et ce qu'il peut porter change ici d'un seul coup.

**Une capacité RETARDÉE réemploie la MÊME clef d'item** : son `eventInstanceId` porte ce que son
entrée visait. Un item n'a qu'un « objet venu du dehors », donc un second champ aurait été deux
façons de dire la même chose à deux lecteurs.

**C'est la forme que la charge utile de la 1.42 a prise pour les FAITS**
([ADR 0059](0059-schema-1-42-la-charge-utile-dun-fait.md)), appliquée à l'**identité** — et les deux
ne se rangent pas ensemble : `EventFacts` est un vocabulaire **fermé** de six clefs qui portent des
NOMBRES mesurés, dont la relecture **LÈVE** sur une clef inconnue. « Qui » et « quoi » ne sont pas
des mesures, ce sont les deux coordonnées du fait lui-même, et un siège n'a pas de nom de clef.

## Ce qu'un payload 1.51 signifie

**« *Aucun item ne porte l'identité de son fait.* »** C'est la lecture **EXACTE** et non un défaut,
et c'est mesurable dans le code d'avant : **aucune capacité ne la lisait**. `MATCHABLE_ROLES` ne
contenait pas `any_player` (les quatre Battlefields étaient refusés sous `role:any_player`),
`EffectStep` n'avait ni `onEventObject` ni `byPlayerOfEvent` (les trois « *… to ready it* » étaient
refusés sous `ready:determiner:self`), et `DelayedInstruction` n'avait pas `appliesToStep`
(`Hostile Takeover` était refusée sous `delayed:applied:lose_control:binding:outer`).

**Un plateau MONTÉ À LA MAIN ne pouvait pas le porter non plus** : les trois clefs n'existaient dans
aucun `jsonSerialize()`, donc aucun test ne pouvait en écrire une.

## Ce qui NE monte PAS avec elle

**`EventFacts` ne gagne aucune clef**, pour la raison ci-dessus.

**Rien de la CIBLE ni du COÛT n'est stocké** : un « *… to ready it* » ne fige aucune désignation —
l'objet se relit sur l'item —, et le coût de base optionnel d'une capacité se **recompile** (la
stance des 1.31, 1.34 et 1.37).

**L'objet qu'un fait nommait N'EST PAS EFFACÉ quand il quitte le plateau**, et c'est ce qui décide
de la forme de la LÈVE. La relecture refuse un `eventInstanceId` qui n'est **pas un identifiant**
— une valeur posée qui ne désignerait rien, ni maintenant ni jamais — et **ne vérifie pas
l'appartenance au Board** : un objet nommé par un fait peut légitimement l'avoir quitté entre le
fait et la résolution (une unité tuée dans la fenêtre de la 338.1, un token qui cesse d'exister,
179), et la 359.3.e.14.a en fait une instruction **ignorée**. Un contrôle d'appartenance ferait donc
lever sur un état parfaitement légal.

## Conséquences

- `RiftboundEffectCompiler::MATCHABLE_ROLES` gagne `any_player` (383.4) : il ne compare **aucun**
  siège, la même réponse que `none` pour une autre raison — l'un ne nomme aucun joueur, l'autre les
  nomme tous ;
- `EffectStep` gagne deux drapeaux, `onEventObject` (383.4.a — le TROISIÈME antécédent d'un « *it* »,
  après le rang lié et le rang propre, et **exclusif** du premier) et `byPlayerOfEvent` (411.1 — la
  QUATRIÈME façon de nommer un responsable, comptée avec les trois autres par « *up to ONE
  player* ») ;
- la question d'un coût de base **optionnel** (383.3.a) suit le responsable de ce qu'il débloque, et
  le paiement suit la question : « *they may pay [1]* » est posé au siège du fait et payé de SON
  pool, jamais de celui du Battlefield ;
- `RiftboundTriggerDetector::matches()` rend la **LISTE** des objets retenus au lieu de leur compte,
  ce qui laisse chaque départ nommer le sien (383.1, « une fois par objet ») ;
- `DelayedInstruction` gagne `appliesToStep`, résolu à l'inscription au seul instant où la table de
  la 355.15 est encore là — une capacité retardée ne pourrait plus le lire ensuite (392).
