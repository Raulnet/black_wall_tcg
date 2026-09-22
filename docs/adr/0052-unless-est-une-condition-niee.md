# ADR 0052 — « *unless* » est une condition NIÉE, et le schéma CardAst ne monte pas

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-89 (option A), tranché d'avance ; la version du schéma est tranchée par la règle
**Task** : `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`

## Contexte

Deux cartes du corpus écrivent l'EXCEPTION d'une restriction de permission et la perdaient
entièrement :

> `Akali, Silent` (ven-038-166 / ven-038a-166) — « *I can't be chosen by enemy spells and
> abilities **unless I'm in combat**.* »
>
> `Sacred Protector` (ven-129-166) — « *I don't deal combat damage **unless I'm at a
> battlefield with exactly one other unit you control**.* »

`PermissionModifierParser` connaît trois trailers (`here`, une durée, un compte) et jetait celui-ci
**sans le tarifer** : les deux artefacts portaient `condition: null`, c'est-à-dire le nœud
**identique au byte près** à celui de `Ruin Runner` (sfd-105-221), dont la restriction n'a
réellement aucune exception. Un moteur qui lirait ces nœuds appliquerait la restriction en
permanence — PLUS que la carte, ce que `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` interdit — et rien dans
l'artefact ne dirait que la clause a été perdue. C'est le piège que `docs/CARDAST.md` § 2 décrit :
structurellement valide, sémantiquement faux, invisible aux trois rapports.

## Décision

**« *unless X* » est lu comme « *while NOT X* »** : la clause qui suit le mot est parsée par le
**même** `InEffectConditionParser` que la forme de tête « *While X,* » et posée dans le **même**
`StaticAbilityNode.condition`, enveloppée dans un `LogicalConditionNode` `op: not`.

**Le schéma CardAst NE MONTE PAS** (il reste `2.157`), et c'est ce que l'option A prévoyait
explicitement (« *un `negated: true` sur la condition, **ou la forme `logical: not` si elle
existe*** ») : elle existe — `LogicalConditionNode` déclare `and | or | not` depuis longtemps, et
`KeywordAbilityResolver` l'écrit déjà pour « *Use only if not [Empowered]* ». Aucun champ, aucune
valeur, aucune sorte de nœud n'est ajoutée ; ce qui change est **ce que trois artefacts portent**,
pas ce qu'un artefact peut porter. C'est la stance de l'[ADR 0024](0024-la-task-30-ne-fait-pas-monter-la-version.md)
lue depuis l'autre bout — une version dit ce qu'un payload peut PORTER.

## Conséquences

- **Le refus naît avec la lecture.** Une clause que la condition grammaire ne sait pas placer
  reste un `UnresolvedConditionNode` **dans** le `not`, jamais un `null` : `Sacred Protector`
  porte donc une ligne de `report-unresolved` en `section: rules_text`, la première depuis que ce
  rapport y est à zéro. **C'est le résultat, pas un défaut** — un aveu qu'un lecteur peut refuser
  par son nom remplace un silence qu'aucun lecteur ne pouvait voir ;
- **`is_at_battlefield` cesse d'être un préfixe.** `InEffectConditionParser::tryParseSelfStateClause`
  comparait `['at','a','battlefield zone']` en préfixe et aurait répondu `is_at_battlefield` à
  « *at a battlefield **with exactly one other unit you control*** » — TRUE là où la carte dit
  faux, c'est-à-dire une restriction LEVÉE que la carte garde. La comparaison est exacte ; les 15
  cartes qui écrivent la forme nue finissent exactement là et ne bougent pas ;
- **la lecture est bornée au chemin des PERMISSIONS**, et c'est délibéré : le même mot traîne
  derrière un grant coordonné sur `Ambessa, The Wolf` (ven-084-166, « *I have +3 [M] and can't be
  dealt damage unless I'm in combat* »), où l'exception ne qualifie que la seconde moitié —
  l'attacher à toute la capacité rendrait le +3 [M] conditionnel, une seconde fausseté dans
  l'autre sens. Cette carte reste tarifée par `ModifierGrantParser::trailingClause` ;
- **mesuré** : **3 artefacts sur 1 180** diffèrent, `report-unparsed` reste à zéro,
  `riftbound:effects:coverage` est **identique** (56 / 322 / 802) — une grammaire qui dit PLUS ne
  fait pas jouer le moteur davantage.

## Corps

*(la décision est écrite ci-dessus ; il n'y a pas de texte antérieur à recopier — le ⚖️ n°1 est
tranché dans le dossier de la task-89 et son option A est reprise mot pour mot ci-dessus.)*

## Origine

Rédigé pour la task-89, tranche 1.
