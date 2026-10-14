# ADR 0155 — CardAst 2.194 — un acte d'épuisement, le Move simultané et le Channel remplacé, sans schéma d'état

**Date** : 2026-10-15
**Statut** : acceptée
**Décideur** : la task-232 (troisième et dernière du plan 34), sur trois ⚖️ tranchés par Raulnet (2026-10-15) — n°1 A, n°2
C précisé, n°3 A ; numérotation RUP5.
**Task** : `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`

## Contexte

```
144.3.       Players may perform multiple Units' standard move simultaneously. This is treated as one game action
             performed on multiple Units.
144.3.c.     The Costs of Exhausting the Units are also paid Simultaneously.
370.1.a.2.   An event can occur simultaneously with other events only when those events are all the result of the
             same Game Action or change in state occurring.
383.3.e.2.a. During finalization of the Triggered Ability, the player who controls the Triggered Ability may choose to
             perform it.
431.4.a.     A player Channels two Runes during the Channel Phase on their turn.
431.4.b.     Players may also Channel runes when Game Effects direct them to do so.
```

Trois impressions de Radiance butaient sur deux GESTES du moteur qui ne savaient rien de leur contexte : `Exhaust::apply()`
ne disait pas combien d'objets le même acte épuisait, et `Channel::fromRuneDeck()` ne demandait à personne s'il devait être
remplacé. `Seraphine, Inspiring` (×2) attendait en plus le Standard Move simultané, écarté depuis la task-02, et un « *Once
each turn … you may* » refusé (`use_restriction:optional`).

## Décision

**CardAst 2.194** : le verbe actif « *you exhaust* » → `unit_exhausted`, la restriction `act` de la pioche élargie à
l'épuisement (« *N or more … at the same time* »), le sujet à `at_least N` ; la `ReplacedAmountValueNode` (« *that many* »)
dans un `replacement` sur `channel` du contrôleur, remplacé par la séquence imprimée (`that many`, puis N runes épuisées).

**Le moteur** : un acte d'épuisement porte sa taille sur son DERNIER cri (`EventFact::ActSize`, déjà écrite pour la pioche),
pour les seuls objets du siège qui agit (`Exhaust` `#un-acte`, `#le-siege-qui-agit`) — le Move simultané, une instruction
`each`, la remise de `Starry-Eyed Songstress`. Le Standard Move simultané (144.3, ⚖️ n°1 en A) est offert par destination,
le groupe maximal, sous l'identifiant `moves:{id},{id}…:{location}` ; il paie en un acte, taxe une fois (`Gravity Field`)
ou par unité au-delà de la première (`Mageseeker Investigator`), et aucun siège CPU ne le choisit. L'usage d'une déclenchée
bornée à « *you may* » s'inscrit à l'acceptation (383.3.e.2.a). Le CPU répond au « *you may draw N* » nu par
`draws_unless_burn_out` (⚖️ n°2, le premier cas de l'ADR 0158). Tout Channel du contrôleur passe par `Channel::forSeat()`,
point d'interception unique : la Wyvern ajoute N runes épuisées, les dernières du lot (⚖️ n°3 en A).

**Aucun schéma d'état ne monte** (1.107 reste libre), nommé au relevé d'entrée : l'identifiant d'action est un contrat de
l'offre, la taille d'acte voyage dans une clef de fait existante, l'usage à l'acceptation dans `usedAbilities` (1.69), et
la question « *you may* » ne mémorise rien de l'acte.

## Conséquences

- Radiance n'a plus qu'une refusée, `Neeko, Blending In` (task-221).
- Le CPU joue désormais les « *you may draw N* » nus de tout le corpus (il les déclinait tous), sauf Burn Out.
- Seul le groupe maximal par destination est offert ; un Move de plusieurs unités par EFFET reste N instructions, et
  « *at the same time* » n'y est jamais dû — écarts nommés.
- Sandstone Chimera puis Seraphic Wyvern : l'ordre que la 372.1 laisse au joueur est fixé, nommé.

## Corps

Voir le dossier de la task, sections `## Mesures` (`#ecarts-232`) et `## Journal des .agent`.

## Origine

`docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`, tranches T1 à T6.
