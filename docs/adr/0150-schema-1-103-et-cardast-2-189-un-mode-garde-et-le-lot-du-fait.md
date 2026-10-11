# ADR 0150 — Schéma 1.103 et CardAst 2.189 — un mode gardé, le lot du fait et la case de la source

**Date** : 2026-10-11
**Statut** : acceptée
**Décideur** : la task-227 (première du plan 33), sur quatre ⚖️ tranchés par Raulnet au lancement, tous en A — le n°2
précisé : « *le mode dont la condition est fausse n'est pas sélectionnable mais reste servi, pour que l'écran l'affiche
grisé (pour la cohérence)* » ; le n°3 : « *si une ou plusieurs unités attaquent ici, tu peux donner +2 à UNE de ces
unités* » (numérotation RUP5).
**Task** : `docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md`

## Contexte

```
355.3.       For Spells and Abilities with a bulleted list of modes to choose from, make the appropriate choices now.
383.4.e.     Attack Triggers are Triggered Abilities that trigger when a Unit or Player gains the Attacker designation
             for the first time during a combat.
383.4.e.2.a. These triggers will only have their condition checked once per combat […]
190.4.a.     If a player controls Units at a Battlefield, outside of Combat, they maintain Control of that Battlefield
             for as long as they have Units at that Battlefield.
190.5.       Control is a constant state.
```

Trois lectures que le code porte changent : une option de mode qui dit QUAND elle existe (`Demon Shade`), un
déclencheur dont le sujet est un GROUPE et dont l'effet désigne « *one of them* » (`Demacian Standard`), et « *this
battlefield* » dit par un gear déployé (`Resource Extractor`, `Bushwhack Trap`). La deuxième demande qu'un item porte
une donnée que rien du plateau ne redérive : les objets du fait qui l'a fait partir.

## Décision

**CardAst 2.189** :

- `ChoiceEffectNode.modeConditions` — une entrée par mode, la condition sous laquelle CE mode peut être choisi (355.3),
  `null` pour un mode libre ; « *if there are no open battlefields* » est une existence NIÉE de case ouverte ;
- « *one or more X* » écrit `at_least 1` (il écrivait `a`, un seul objet) ; sous un tel déclencheur, « *one of them* »
  est un `fromAmong` vers `trigger_subject`, une désignation obligatoire ;
- le `NamedConditionId` `controls_my_battlefield` — « *you [or an ally] control this battlefield* » —, dont l'`of`
  nomme le JOUEUR (`controller`, `self_or_teammate`) et dont la case est celle de la source ; il n'est plus une
  existence de la source.

**Schéma d'état 1.103** : la clef d'identité `eventLot` (`chain.items[]`, `pendingTriggers[]`) — les objets d'un même
ACTE qu'un écouteur de groupe a fait partir, au moins deux ; un lot d'un objet est l'objet du fait (`eventInstanceId`).
Un acte est ce qu'un point d'émission déclare (`EmittedEvent::$act`, transitoire) ; aujourd'hui seule la passe de
désignations du Cleanup en déclare un, et un fait sans acte est le sien.

**Un mode dont la condition est fausse reste servi** dans `awaiting.detail.modes[]`, `selectable: false` et sa `reason`,
hors des actions offertes ; le choisir est refusé (`422`, `action_not_offered`, 355.3). La question se pose même quand
un seul mode reste sélectionnable ; un siège CPU y répond `only_legal_action`.

**« *Or an ally* » est réduit au contrôleur** : le moteur est Duel seul.

## Conséquences

- Les cinq impressions entrent : 261 / 1107 / 14 → 263 / 1110 / 9, RAD 28 · 150 · 14 → 30 · 153 · 9 (les trois gears
  sont « exécutables sans effet », leur texte étant des capacités).
- Les onze impressions « *one or more* » déjà jouables (discard, recycle, stun, mort) écrivent `at_least 1` et restent
  jouables : leurs faits ne déclarent aucun acte, donc elles partent comme avant, une fois par fait.
- Les cinq Battlefields « *while you control this battlefield* » écrivent `controls_my_battlefield` et gardent le même
  prédicat (`ThisBattlefieldIsControlled`), qui lit désormais aussi la case d'un objet posé.
- Une désignation d'Attacker porte le Battlefield du Combat (`EventFact::At`), que « *attack here* » compare à la case de
  la source.

## Corps

Voir le dossier de la task, sections `## Livrée` (`#ecarts-227`) et `## Mesures` : la décision y est écrite carte par
carte, avec le relevé d'entrée et de sortie.

## Origine

`docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md`, tranches T1 à T6.
